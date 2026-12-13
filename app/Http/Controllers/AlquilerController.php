<?php

namespace App\Http\Controllers;

use App\Models\Alquiler;
use App\Models\Cliente;
use App\Models\CompanySetting;
use App\Models\Cobro;
use App\Models\Pelicula;
use App\Models\PromotionRedemption;
use App\Models\Sala;
use App\Models\Venta;
use App\Models\VentaDetalle;
use App\Support\ClienteLookupCache;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\CajaGuard;
use App\Support\EstadoRecursos;
use App\Support\ClientLoyaltyService;
use App\Support\PromotionCodeEngine;
use App\Support\TicketCode;
use App\Support\TicketPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AlquilerController extends Controller
{
    private const CONSUMO_PENDIENTE = 'Este servicio tiene productos pendientes de cobro. Cóbralos o elimínalos desde Ventas antes de borrarlo.';

    public function index(Request $request)
    {
        $this->requireAnyPermission(['services.view']);

        $busqueda = trim((string) $request->query('q', ''));
        $estado = $request->query('estado');
        $estado = in_array($estado, ['pendiente', 'pagado', 'cancelado'], true) ? $estado : null;

        $query = Alquiler::with(['pelicula', 'sala', 'clienteRegistro'])
            ->when($busqueda !== '', function ($q) use ($busqueda) {
                $like = '%' . $busqueda . '%';
                $q->where(function ($sub) use ($busqueda, $like) {
                    $sub->where('cliente', 'like', $like)
                        ->orWhereHas('pelicula', fn ($p) => $p->where('titulo', 'like', $like))
                        ->orWhereHas('sala', fn ($s) => $s->where('nombre', 'like', $like));

                    if (ctype_digit($busqueda)) {
                        $sub->orWhere('id', (int) $busqueda);
                    }
                });
            });

        // Conteos por estado respetando la búsqueda actual (para los chips de filtro)
        $conteos = (clone $query)->reorder()
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        // Productos cargados a cada servicio, para el contador del carrito y la columna de cobro
        $ventasActivas = fn ($q) => $q->where('estado', '!=', 'cancelado');

        $alquileres = $query
            ->withSum(['ventas as consumo_total' => $ventasActivas], 'total')
            ->addSelect(['consumo_unidades' => VentaDetalle::query()
                ->selectRaw('COALESCE(SUM(venta_detalle.cantidad), 0)')
                ->join('ventas', 'ventas.id', '=', 'venta_detalle.venta_id')
                ->whereColumn('ventas.alquiler_id', 'alquileres.id')
                ->where('ventas.estado', '!=', 'cancelado')])
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $hoy = Alquiler::whereDate('created_at', Carbon::today());
        $resumenHoy = [
            'servicios' => (clone $hoy)->count(),
            'en_curso' => Alquiler::where('estado', 'pendiente')->count(),
            'pagados' => (clone $hoy)->where('estado', 'pagado')->count(),
            'ingresos' => (float) (clone $hoy)->where('estado', 'pagado')->sum('precio')
                + (float) Venta::where('estado', 'pagado')
                    ->whereHas('alquiler', fn ($q) => $q->where('estado', 'pagado')->whereDate('created_at', Carbon::today()))
                    ->sum('total'),
        ];

        $cajaAbiertaUsuario = CajaGuard::cajaAbierta();

        return view('alquileres.index', compact('alquileres', 'cajaAbiertaUsuario', 'busqueda', 'estado', 'conteos', 'resumenHoy'));
    }

    public function productosSubtotal($id): JsonResponse
    {
        abort_unless($this->userCanAny(['services.view', 'sales.view']), 403);

        try {
            $alquiler = Alquiler::with('productos')->find($id);

            if (! $alquiler) {
                return response()->json(['success' => false, 'error' => 'Alquiler no encontrado.'], 404);
            }

            $subtotal = 0;
            $items = [];

            $ventasPendientes = Venta::with(['detalles.producto'])
                ->where('alquiler_id', $id)
                ->where('estado', 'pendiente')
                ->get();

            if ($ventasPendientes->isNotEmpty()) {
                foreach ($ventasPendientes as $venta) {
                    foreach ($venta->detalles as $detalle) {
                        $cantidad = (float) ($detalle->cantidad ?? 0);
                        $precioUnit = (float) ($detalle->precio_unitario ?? 0);
                        $line = (float) ($detalle->subtotal ?? ($cantidad * $precioUnit));

                        $subtotal += $line;
                        $items[] = [
                            'id' => $detalle->id,
                            'nombre' => $detalle->producto->nombre ?? $detalle->nombre_producto ?? 'Producto',
                            'cantidad' => $cantidad,
                            'precio' => $precioUnit,
                            'line_total' => $line,
                            'source' => 'venta_detalle',
                            'venta_id' => $venta->id,
                        ];
                    }

                    // El cobro usa el total de la venta: sin esta línea el modal mostraría más de lo que se cobra
                    if ((float) $venta->descuento_monto > 0) {
                        $subtotal -= (float) $venta->descuento_monto;
                        $items[] = [
                            'id' => $venta->id,
                            'nombre' => 'Descuento' . ($venta->descuento_codigo ? ' ' . $venta->descuento_codigo : ''),
                            'cantidad' => 0,
                            'precio' => 0,
                            'line_total' => -1 * (float) $venta->descuento_monto,
                            'source' => 'venta_descuento',
                            'venta_id' => $venta->id,
                        ];
                    }
                }

                return response()->json([
                    'success' => true,
                    'subtotal' => (float) $subtotal,
                    'items' => $items,
                    'source' => 'venta_detalle',
                ]);
            }

            if ($alquiler->productos && $alquiler->productos->count() > 0) {
                foreach ($alquiler->productos as $producto) {
                    $cantidad = (float) ($producto->pivot->cantidad ?? ($producto->cantidad ?? 1));
                    $precioUnit = (float) ($producto->pivot->precio_unitario ?? ($producto->precio ?? 0));
                    $line = (float) ($producto->pivot->total ?? ($cantidad * $precioUnit));

                    $subtotal += $line;
                    $items[] = [
                        'id' => $producto->id,
                        'nombre' => $producto->nombre ?? $producto->titulo ?? $producto->name ?? 'Producto',
                        'cantidad' => $cantidad,
                        'precio' => $precioUnit,
                        'line_total' => $line,
                        'source' => 'pivot',
                    ];
                }

                return response()->json([
                    'success' => true,
                    'subtotal' => (float) $subtotal,
                    'items' => $items,
                    'source' => 'pivot',
                ]);
            }

            return response()->json([
                'success' => true,
                'subtotal' => 0.0,
                'items' => [],
                'source' => 'none',
            ]);
        } catch (\Exception $e) {
            Log::error('productosSubtotal error: ' . $e->getMessage());

            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function create(Request $request)
    {
        $this->requireAnyPermission(['services.create']);

        if ($bloqueo = CajaGuard::bloquearSiNoEstaAbierta(request(), 'Debes aperturar caja antes de registrar un servicio.')) {
            return $bloqueo;
        }

        $peliculas = Pelicula::where('estado', 'disponible')->get();
        $salas = Sala::where('estado', 'disponible')->get();
        $clientes = Cliente::all();
        $clientesDni = Cliente::query()
            ->whereNotNull('dni')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->pluck('dni');
        $clientesQuickSearch = Cliente::query()
            ->select(['id', 'dni', 'nombre_completo', 'nombre', 'telefono', 'fecha_nacimiento'])
            ->orderByDesc('updated_at')
            ->limit(80)
            ->get();
        $selectedClienteId = $request->filled('cliente_id')
            ? $request->integer('cliente_id')
            : (int) session()->getOldInput('cliente_id');
        $selectedCliente = $selectedClienteId > 0 ? Cliente::find($selectedClienteId) : null;
        $selectedClienteLoyalty = ClientLoyaltyService::status($selectedCliente);

        return view('alquileres.create', compact(
            'peliculas',
            'salas',
            'clientes',
            'clientesDni',
            'clientesQuickSearch',
            'selectedCliente',
            'selectedClienteLoyalty'
        ));
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['services.create']);
        $isApi = $this->isApiRequest($request);

        if ($bloqueo = CajaGuard::bloquearSiNoEstaAbierta($request, 'Debes aperturar caja antes de registrar un servicio.')) {
            return $bloqueo;
        }

        $request->validate([
            'pelicula_id' => 'required|exists:peliculas,id',
            'sala_id' => 'required|exists:salas,id',
            'cliente' => 'required|string|max:255',
            'cliente_id' => 'nullable|exists:clientes,id',
            'cliente_dni' => 'nullable|digits:8',
            'hora_entrada' => 'required|date_format:H:i',
            'hora_salida' => 'required|date_format:H:i|different:hora_entrada',
            'precio' => 'required|numeric|min:0',
            'promotion_code' => 'nullable|string|max:30',
            'promotion_base_amount' => 'nullable|numeric|min:0',
            'is_cumple' => 'sometimes|boolean',
            'use_loyalty_reward' => 'sometimes|boolean',
        ], [
            'hora_salida.different' => 'La hora de salida no puede ser igual a la hora de entrada.',
        ]);

        $pelicula = Pelicula::findOrFail($request->pelicula_id);
        $sala = Sala::findOrFail($request->sala_id);

        if ($pelicula->estado !== 'disponible') {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Esta pelicula no esta disponible para alquiler.',
                ], 422);
            }

            return redirect()->route('alquileres.create')
                ->withInput()
                ->withErrors(['pelicula_id' => 'Esta pelicula no esta disponible para alquiler.']);
        }

        if ($this->salaOcupadaEnHorario($sala->id, $request->hora_entrada, $request->hora_salida)) {
            if ($isApi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Esta sala ya esta ocupada en ese horario.',
                ], 422);
            }

            return redirect()->route('alquileres.create')
                ->withInput()
                ->withErrors(['sala_id' => 'Esta sala ya esta ocupada en ese horario.']);
        }

        $data = $request->only([
            'pelicula_id',
            'sala_id',
            'cliente',
            'hora_entrada',
            'hora_salida',
            'precio',
        ]);
        $data['user_id'] = auth()->id();
        $data['cliente_id'] = $this->resolveClienteId(
            $request->input('cliente_dni'),
            $request->input('cliente'),
            $request->input('cliente_id')
        );
        $cliente = $data['cliente_id'] ? Cliente::find($data['cliente_id']) : null;
        $promotionPreview = null;

        if ($request->boolean('is_cumple') && filled($request->input('promotion_code'))) {
            return $this->promotionValidationFailure(
                $isApi,
                'No puedes combinar una cortesía de cumpleaños con un código promocional.'
            );
        }

        if ($request->boolean('use_loyalty_reward') && $request->boolean('is_cumple')) {
            return $this->promotionValidationFailure(
                $isApi,
                'No puedes combinar la visita gratis por fidelizacion con la cortesia de cumpleanos.'
            );
        }

        if ($request->boolean('use_loyalty_reward') && filled($request->input('promotion_code'))) {
            return $this->promotionValidationFailure(
                $isApi,
                'No puedes combinar la visita gratis por fidelización con un código promocional.'
            );
        }

        if ($request->boolean('use_loyalty_reward')) {
            if (! $cliente) {
                return $this->promotionValidationFailure(
                    $isApi,
                    'Para usar la visita gratis debes seleccionar un cliente guardado en tu base local.'
                );
            }

            $loyaltyStatus = ClientLoyaltyService::status($cliente);

            if (! $loyaltyStatus['can_redeem']) {
                return $this->promotionValidationFailure(
                    $isApi,
                    'Este cliente aun no tiene una visita gratis disponible. ' . $loyaltyStatus['summary']
                );
            }

            $data['precio_original'] = round((float) $request->input('promotion_base_amount', $request->input('precio')), 2);
            $data['promotion_code_id'] = null;
            $data['descuento_monto'] = 0;
            $data['descuento_codigo'] = null;
            $data['precio'] = 0;
            $data['is_cumple'] = 0;
            $data['is_loyalty_reward'] = 1;
            $data['estado'] = $data['estado'] ?? 'pendiente';
            $data['metodo_pago'] = 'fidelizacion';
        } elseif ($request->boolean('is_cumple')) {
            $data['precio_original'] = round((float) $request->input('promotion_base_amount', $request->input('precio')), 2);
            $data['promotion_code_id'] = null;
            $data['descuento_monto'] = 0;
            $data['descuento_codigo'] = null;
            $data['precio'] = 0;
            $data['is_cumple'] = 1;
            $data['is_loyalty_reward'] = 0;
            $data['estado'] = 'pagado';
            $data['metodo_pago'] = 'cumple';
        } else {
            $data['precio_original'] = round((float) $request->input('promotion_base_amount', $request->input('precio')), 2);
            $data['promotion_code_id'] = null;
            $data['descuento_monto'] = 0;
            $data['descuento_codigo'] = null;
            $data['is_cumple'] = 0;
            $data['is_loyalty_reward'] = 0;
            $data['estado'] = $data['estado'] ?? 'pendiente';

            if (filled($request->input('promotion_code'))) {
                try {
                    $promotionPreview = PromotionCodeEngine::preview(
                        $request->input('promotion_code'),
                        'services',
                        (float) $data['precio_original'],
                        $cliente,
                        $request->input('cliente_dni')
                    );
                } catch (\DomainException $exception) {
                    return $this->promotionValidationFailure($isApi, $exception->getMessage());
                }

                $data['promotion_code_id'] = $promotionPreview['promotion']->id;
                $data['precio_original'] = $promotionPreview['original_amount'];
                $data['descuento_monto'] = $promotionPreview['discount_amount'];
                $data['descuento_codigo'] = $promotionPreview['promotion']->code;
                $data['precio'] = $promotionPreview['final_amount'];
            }
        }

        $alquiler = Alquiler::create($data);

        if ($promotionPreview) {
            PromotionCodeEngine::consume($promotionPreview['promotion'], [
                'cliente_id' => $cliente?->id,
                'alquiler_id' => $alquiler->id,
                'used_by' => auth()->id(),
                'customer_name' => $alquiler->cliente,
                'customer_dni' => $request->input('cliente_dni') ?: $cliente?->dni,
                'applies_to' => 'services',
                'original_amount' => $promotionPreview['original_amount'],
                'discount_amount' => $promotionPreview['discount_amount'],
                'final_amount' => $promotionPreview['final_amount'],
            ]);
        }

        if ($alquiler->is_cumple) {
            Cobro::create([
                'alquiler_id' => $alquiler->id,
                'monto' => 0,
                'user_id' => auth()->id(),
                'fecha_cobro' => Carbon::now('America/Lima')->toDateTimeString(),
            ]);
        }

        $pelicula->estado = 'alquilada';
        $pelicula->save();

        $sala->estado = 'ocupado';
        $sala->save();

        AuditLogger::log(
            'services.created',
            $alquiler,
            [
                'alquiler_id' => $alquiler->id,
                'cliente' => $alquiler->cliente,
                'precio' => (float) $alquiler->precio,
                'fidelizacion' => (bool) $alquiler->is_loyalty_reward,
                'responsable_id' => auth()->id(),
            ],
            'Registro un nuevo servicio.'
        );

        if ($isApi) {
            return response()->json([
                'success' => true,
                'message' => 'Servicio registrado correctamente.',
                'data' => $this->mapRentalForApi($alquiler->fresh(['pelicula:id,titulo', 'sala:id,tipo'])),
            ], 201);
        }

        return redirect()->route('alquileres.index')->with('success', 'Alquiler registrado correctamente.');
    }

    public function apiStore(Request $request)
    {
        $request->headers->set('Accept', 'application/json');

        return $this->store($request);
    }

    public function eliminarConCodigo(Request $request, $id)
    {
        if (! $this->userCan('services.delete')) {
            return response()->json(['error' => 'No tienes permiso para eliminar.'], 403);
        }

        $request->validate([
            'codigo_admin' => 'required|string',
        ]);

        $user = $request->user();

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return response()->json(['error' => AdminCodeGuard::errorMessage()], 401);
        }

        $alquiler = Alquiler::find($id);
        if (! $alquiler) {
            return response()->json(['error' => 'Alquiler no encontrado.'], 404);
        }

        if ($alquiler->tieneConsumoPendiente()) {
            return response()->json(['error' => self::CONSUMO_PENDIENTE], 422);
        }

        AuditLogger::log(
            'services.deleted',
            $alquiler,
            [
                'alquiler_id' => $alquiler->id,
                'cliente' => $alquiler->cliente,
            ],
            'Elimino un servicio.'
        );
        $this->borrarYLiberar($alquiler);
        Log::info("Alquiler {$id} eliminado por user_id={$user->id}");

        return response()->json(['success' => 'Alquiler eliminado correctamente.']);
    }

    public function show($id)
    {
        $this->requireAnyPermission(['services.view']);

        $alquiler = Alquiler::with([
            'pelicula',
            'sala',
            'clienteRegistro',
            'promotionCode',
            'registradoPor',
            'cobros.registradoPor',
            'ventas.detalles.producto',
        ])->findOrFail($id);
        $alquiler->created_at = Carbon::parse($alquiler->created_at)->timezone('America/Lima');

        return view('alquileres.show', compact('alquiler'));
    }

    public function liberar(Request $request, $id)
    {
        $this->requireAnyPermission(['services.edit', 'services.charge']);

        $alquiler = Alquiler::with(['pelicula', 'sala'])->find($id);

        if (! $alquiler) {
            return response()->json(['error' => 'Alquiler no encontrado.'], 404);
        }

        if ($alquiler->estado === 'pagado') {
            return response()->json(['error' => 'Este servicio ya fue pagado y liberado.'], 400);
        }

        try {
            DB::beginTransaction();

            $alquiler->estado = 'cancelado';
            $alquiler->metodo_pago = $alquiler->metodo_pago ?: 'cancelado';
            $alquiler->save();

            EstadoRecursos::pelicula($alquiler->pelicula_id);
            EstadoRecursos::sala($alquiler->sala_id);

            DB::commit();

            AuditLogger::log(
                'services.released',
                $alquiler,
                [
                    'alquiler_id' => $alquiler->id,
                    'cliente' => $alquiler->cliente,
                    'responsable_id' => optional($request->user())->id,
                ],
                'Libero una sala desde el detalle del servicio.'
            );

            $mensaje = 'Sala liberada correctamente.'
                . ($alquiler->tieneConsumoPendiente() ? ' Sus productos siguen pendientes: cóbralos desde Ventas.' : '');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => $mensaje,
                    'estado' => 'cancelado',
                ]);
            }

            return redirect()->route('alquileres.show', $alquiler)->with('success', $mensaje);
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::error('Error al liberar sala: ' . $exception->getMessage(), ['exception' => $exception]);

            if ($request->expectsJson()) {
                return response()->json(['error' => 'No se pudo liberar la sala.'], 500);
            }

            return back()->withErrors(['error' => 'No se pudo liberar la sala.']);
        }
    }

    public function edit($id)
    {
        $this->requireAnyPermission(['services.edit']);

        $alquiler = Alquiler::with(['pelicula', 'sala', 'clienteRegistro'])->findOrFail($id);
        $peliculas = Pelicula::where('estado', 'disponible')
            ->orWhere('id', $alquiler->pelicula_id)
            ->orderBy('titulo')
            ->get();
        $salas = Sala::orderBy('nombre')->get();
        $registradoPor = $alquiler->user_id ? \App\Models\User::find($alquiler->user_id) : null;

        return view('alquileres.edit', compact('alquiler', 'peliculas', 'salas', 'registradoPor'));
    }

    public function update(Request $request, $id)
    {
        $this->requireAnyPermission(['services.edit']);

        $alquiler = Alquiler::findOrFail($id);

        $request->validate([
            'pelicula_id' => 'required|exists:peliculas,id',
            'sala_id' => 'required|exists:salas,id',
            'cliente' => 'required|string|max:255',
            'cliente_id' => 'nullable|exists:clientes,id',
            'cliente_dni' => 'nullable|digits:8',
            'hora_entrada' => 'required|date_format:H:i',
            'hora_salida' => 'required|date_format:H:i|different:hora_entrada',
            'precio' => 'required|numeric|min:0',
            'promotion_code' => 'nullable|string|max:30',
            'promotion_base_amount' => 'nullable|numeric|min:0',
            'is_cumple' => 'sometimes|boolean',
            'use_loyalty_reward' => 'sometimes|boolean',
        ], [
            'hora_salida.different' => 'La hora de salida no puede ser igual a la hora de entrada.',
        ]);

        // Solo validar choque de horario si cambió la sala o el horario
        $horarioCambio = (int) $request->sala_id !== (int) $alquiler->sala_id
            || $request->hora_entrada !== substr((string) $alquiler->hora_entrada, 0, 5)
            || $request->hora_salida !== substr((string) $alquiler->hora_salida, 0, 5);

        if ($horarioCambio) {
            if ($this->salaOcupadaEnHorario((int) $request->sala_id, $request->hora_entrada, $request->hora_salida, $alquiler->id)) {
                return back()
                    ->withInput()
                    ->withErrors(['hora_entrada' => 'La sala seleccionada ya está ocupada en ese horario.']);
            }
        }

        $data = $request->only([
            'pelicula_id',
            'sala_id',
            'cliente',
            'hora_entrada',
            'hora_salida',
            'precio',
        ]);
        $data['cliente_id'] = $this->resolveClienteId(
            $request->input('cliente_dni'),
            $request->input('cliente'),
            $request->input('cliente_id')
        );
        $cliente = $data['cliente_id'] ? Cliente::find($data['cliente_id']) : null;
        $promotionPreview = null;

        if ($request->boolean('is_cumple') && filled($request->input('promotion_code'))) {
            return back()
                ->withInput()
                ->withErrors(['promotion_code' => 'No puedes combinar una cortesía de cumpleaños con un código promocional.']);
        }

        if ($request->boolean('use_loyalty_reward') && $request->boolean('is_cumple')) {
            return back()
                ->withInput()
                ->withErrors(['use_loyalty_reward' => 'No puedes combinar la visita gratis por fidelizacion con la cortesia de cumpleanos.']);
        }

        if ($request->boolean('use_loyalty_reward') && filled($request->input('promotion_code'))) {
            return back()
                ->withInput()
                ->withErrors(['promotion_code' => 'No puedes combinar la visita gratis por fidelización con un código promocional.']);
        }

        if ($request->boolean('use_loyalty_reward')) {
            if (! $cliente) {
                return back()
                    ->withInput()
                    ->withErrors(['use_loyalty_reward' => 'Para usar la visita gratis debes seleccionar un cliente guardado en tu base local.']);
            }

            $loyaltyStatus = ClientLoyaltyService::status($cliente);
            $sameRewardContext = (bool) $alquiler->is_loyalty_reward
                && (int) $alquiler->cliente_id === (int) $cliente->id;

            if (! $loyaltyStatus['can_redeem'] && ! $sameRewardContext) {
                return back()
                    ->withInput()
                    ->withErrors(['use_loyalty_reward' => 'Este cliente aun no tiene una visita gratis disponible. ' . $loyaltyStatus['summary']]);
            }

            $data['precio_original'] = round((float) $request->input('promotion_base_amount', $request->input('precio')), 2);
            $data['promotion_code_id'] = null;
            $data['descuento_monto'] = 0;
            $data['descuento_codigo'] = null;
            $data['precio'] = 0;
            $data['is_cumple'] = 0;
            $data['is_loyalty_reward'] = 1;
            $data['estado'] = $sameRewardContext ? ($alquiler->estado ?: 'pendiente') : 'pendiente';
            $data['metodo_pago'] = 'fidelizacion';
        } elseif ($request->boolean('is_cumple')) {
            $data['precio_original'] = round((float) $request->input('promotion_base_amount', $request->input('precio')), 2);
            $data['promotion_code_id'] = null;
            $data['descuento_monto'] = 0;
            $data['descuento_codigo'] = null;
            $data['precio'] = 0;
            $data['is_cumple'] = 1;
            $data['is_loyalty_reward'] = 0;
            $data['estado'] = 'pagado';
            $data['metodo_pago'] = $data['metodo_pago'] ?? 'cumple';
        } else {
            $data['precio_original'] = round((float) $request->input('promotion_base_amount', $request->input('precio')), 2);
            $data['promotion_code_id'] = null;
            $data['descuento_monto'] = 0;
            $data['descuento_codigo'] = null;
            $data['is_cumple'] = 0;
            $data['is_loyalty_reward'] = 0;

            // Conservar el descuento ya aplicado si no se cambió el precio ni se envió otro código
            $conservarDescuento = ! filled($request->input('promotion_code'))
                && $alquiler->descuento_codigo
                && round((float) $data['precio'], 2) === round((float) $alquiler->precio, 2);

            if ($conservarDescuento) {
                $data['promotion_code_id'] = $alquiler->promotion_code_id;
                $data['precio_original'] = $alquiler->precio_original;
                $data['descuento_monto'] = $alquiler->descuento_monto;
                $data['descuento_codigo'] = $alquiler->descuento_codigo;
            }

            if (filled($request->input('promotion_code'))) {
                try {
                    $promotionPreview = PromotionCodeEngine::preview(
                        $request->input('promotion_code'),
                        'services',
                        (float) $data['precio_original'],
                        $cliente,
                        $request->input('cliente_dni')
                    );
                } catch (\DomainException $exception) {
                    return back()
                        ->withInput()
                        ->withErrors(['promotion_code' => $exception->getMessage()]);
                }

                $data['promotion_code_id'] = $promotionPreview['promotion']->id;
                $data['precio_original'] = $promotionPreview['original_amount'];
                $data['descuento_monto'] = $promotionPreview['discount_amount'];
                $data['descuento_codigo'] = $promotionPreview['promotion']->code;
                $data['precio'] = $promotionPreview['final_amount'];
            }
        }

        $salaAnterior = (int) $alquiler->sala_id;
        $peliculaAnterior = (int) $alquiler->pelicula_id;
        $eraCumple = (bool) $alquiler->is_cumple;

        $alquiler->update($data);

        // Al cambiar de sala o película, la anterior se libera y la nueva pasa a estar en uso.
        // Los cumpleaños quedan fuera: siguen en uso, aunque pagados, hasta que se finalizan.
        if (! $eraCumple && ! $alquiler->is_cumple) {
            if ($salaAnterior !== (int) $alquiler->sala_id) {
                EstadoRecursos::sala($salaAnterior);
                EstadoRecursos::sala($alquiler->sala_id);
            }

            if ($peliculaAnterior !== (int) $alquiler->pelicula_id) {
                EstadoRecursos::pelicula($peliculaAnterior);
                EstadoRecursos::pelicula($alquiler->pelicula_id);
            }
        }

        AuditLogger::log(
            'services.updated',
            $alquiler,
            [
                'alquiler_id' => $alquiler->id,
                'cliente' => $alquiler->cliente,
                'sala_anterior' => $salaAnterior,
                'sala_nueva' => (int) $alquiler->sala_id,
                'pelicula_anterior' => $peliculaAnterior,
                'pelicula_nueva' => (int) $alquiler->pelicula_id,
                'precio' => (float) $alquiler->precio,
                'responsable_id' => auth()->id(),
            ],
            'Editó un servicio.'
        );

        if ($promotionPreview) {
            $alreadyRedeemed = PromotionRedemption::where('alquiler_id', $alquiler->id)
                ->where('promotion_code_id', $promotionPreview['promotion']->id)
                ->exists();

            if (! $alreadyRedeemed) {
                PromotionCodeEngine::consume($promotionPreview['promotion'], [
                    'cliente_id' => $cliente?->id,
                    'alquiler_id' => $alquiler->id,
                    'used_by' => auth()->id(),
                    'customer_name' => $alquiler->cliente,
                    'customer_dni' => $request->input('cliente_dni') ?: $cliente?->dni,
                    'applies_to' => 'services',
                    'original_amount' => $promotionPreview['original_amount'],
                    'discount_amount' => $promotionPreview['discount_amount'],
                    'final_amount' => $promotionPreview['final_amount'],
                ]);
            }
        }

        if ($alquiler->is_cumple && ! $alquiler->cobros()->exists()) {
            Cobro::create([
                'alquiler_id' => $alquiler->id,
                'monto' => 0,
                'user_id' => auth()->id(),
                'fecha_cobro' => Carbon::now('America/Lima')->toDateTimeString(),
            ]);
        }

        return redirect()->route('alquileres.index')
            ->with('success', 'Alquiler actualizado correctamente.');
    }

    public function destroy($id)
    {
        $this->requireAnyPermission(['services.delete']);

        // La ruta llama {alquilere} al parámetro: con Alquiler $alquiler llegaba un modelo vacío y no se borraba nada
        $alquiler = Alquiler::findOrFail($id);

        request()->validate([
            'codigo_admin' => 'required|string',
        ]);

        if (! AdminCodeGuard::validate(request('codigo_admin'))) {
            return redirect()->route('alquileres.index')
                ->with('error', AdminCodeGuard::errorMessage());
        }

        if ($alquiler->tieneConsumoPendiente()) {
            return redirect()->route('alquileres.index')->with('error', self::CONSUMO_PENDIENTE);
        }

        AuditLogger::log(
            'services.deleted',
            $alquiler,
            [
                'alquiler_id' => $alquiler->id,
                'cliente' => $alquiler->cliente,
            ],
            'Elimino un servicio.'
        );
        $this->borrarYLiberar($alquiler);

        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('alquileres.index')->with('success', 'Alquiler eliminado');
    }

    /** Borra el servicio y deja disponibles la sala y la película si nadie más las usa. */
    private function borrarYLiberar(Alquiler $alquiler): void
    {
        $salaId = $alquiler->sala_id;
        $peliculaId = $alquiler->pelicula_id;
        $alquiler->delete();

        EstadoRecursos::pelicula($peliculaId);
        EstadoRecursos::sala($salaId);
    }

    public function cobrar(Request $request, $id)
    {
        $this->requireAnyPermission(['services.charge']);

        Log::info('Cobro iniciado para alquiler id=' . $id, $request->all());

        $metodo_pago = $request->input('metodo_pago');
        $monto = $request->input('monto', null);

        $alquiler = Alquiler::with(['pelicula', 'sala'])->find($id);

        if (! $alquiler) {
            return response()->json(['mensaje' => 'Alquiler no encontrado'], 404);
        }

        $usuarioActualId = (int) auth()->id();
        $responsableCajaId = (int) $alquiler->user_id;
        $esPropietarioDelAlquiler = $responsableCajaId === $usuarioActualId;
        $esSuperAdmin = (bool) auth()->user()?->hasRole('super-admin');

        if (! $esPropietarioDelAlquiler && ! $esSuperAdmin) {
            $mensaje = 'Solo el usuario que registró el alquiler puede cobrarlo.';

            if ($request->expectsJson()) {
                return response()->json(['mensaje' => $mensaje], 403);
            }

            return redirect()
                ->back()
                ->withErrors(['cobro' => $mensaje]);
        }

        if ($esSuperAdmin && ! $esPropietarioDelAlquiler) {
            if (! CajaGuard::cajaAbierta($responsableCajaId)) {
                $mensaje = 'El cajero responsable del alquiler debe tener su caja abierta para registrar este cobro.';

                if ($request->expectsJson()) {
                    return response()->json(['mensaje' => $mensaje], 423);
                }

                return redirect()
                    ->back()
                ->withErrors(['cobro' => $mensaje]);
            }
        } elseif (! CajaGuard::cajaAbierta($usuarioActualId)) {
            $mensaje = 'Debes aperturar caja antes de cobrar un servicio.';

            if ($request->expectsJson()) {
                    return response()->json(['mensaje' => $mensaje], 423);
            }

            return redirect()
                ->route('caja.apertura')
                ->with('error', );
        }

        if ($alquiler->estado === 'cancelado') {
            return response()->json(['mensaje' => 'Este servicio está cancelado: no se puede cobrar.'], 422);
        }

        if (! empty($alquiler->is_cumple) && $alquiler->is_cumple) {
            return response()->json(['mensaje' => 'Alquiler de cumpleanos: gratuito (ya registrado).'], 200);
        }

        $ventasPendientes = Venta::where('alquiler_id', $alquiler->id)
            ->where('estado', 'pendiente')
            ->get();

        $productosTotal = (float) $ventasPendientes->sum('total');
        // Si el servicio ya se pagó solo quedan sus productos: no se vuelve a cobrar la sala
        $totalCobrar = ($alquiler->estado === 'pagado' ? 0 : (float) $alquiler->precio) + $productosTotal;

        if (! empty($alquiler->is_loyalty_reward) && $alquiler->is_loyalty_reward && $totalCobrar <= 0) {
            try {
                DB::beginTransaction();

                if (! $alquiler->cobros()->exists()) {
                    Cobro::create([
                        'alquiler_id' => $alquiler->id,
                        'monto' => 0,
                        'vuelto' => 0,
                        'user_id' => $responsableCajaId,
                        'fecha_cobro' => Carbon::now('America/Lima')->toDateTimeString(),
                    ]);
                }

                $alquiler->estado = 'pagado';
                $alquiler->metodo_pago = 'fidelizacion';
                $alquiler->save();

                EstadoRecursos::pelicula($alquiler->pelicula_id);
                EstadoRecursos::sala($alquiler->sala_id);

                DB::commit();

                AuditLogger::log(
                    'services.completed',
                    $alquiler,
                    [
                        'alquiler_id' => $alquiler->id,
                        'cliente' => $alquiler->cliente,
                        'metodo_pago' => 'fidelizacion',
                        'responsable_id' => auth()->id(),
                        'caja_responsable_id' => $responsableCajaId,
                    ],
                    'Finalizo un servicio gratis por fidelizacion.'
                );

                return response()->json([
                    'mensaje' => 'Servicio finalizado sin costo por fidelizacion.',
                    'total_cobrado' => 0,
                    'productos_total' => 0,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Error al finalizar servicio por fidelizacion: ' . $e->getMessage(), ['exception' => $e]);

                return response()->json(['mensaje' => 'Error al finalizar el servicio por fidelizacion'], 500);
            }
        }

        if ($alquiler->estado === 'pagado' && $productosTotal <= 0) {
            return response()->json(['mensaje' => 'Este alquiler ya fue cobrado'], 400);
        }

        if ($metodo_pago === 'efectivo') {
            if (is_null($monto) || $monto === '') {
                return response()->json(['mensaje' => 'Monto no recibido'], 400);
            }
            if ($monto < $totalCobrar) {
                return response()->json(['mensaje' => 'Monto insuficiente'], 400);
            }
        } else {
            $monto = $totalCobrar;
        }

        $vuelto = max(0, (float) $monto - $totalCobrar);

        session(['metodo_pago_pdf' => $metodo_pago]);

        try {
            DB::beginTransaction();

            // Cobro esperado en caja: el Yape que llegó al celular queda unido a este servicio
            $yape = null;
            if ($metodo_pago === 'yape' && $request->filled('yape_id')) {
                $yape = \App\Models\YapeRecibido::reservar((int) $request->input('yape_id'), $totalCobrar);
                if (is_string($yape)) {
                    DB::rollBack();

                    return response()->json(['mensaje' => $yape, 'yape_no_disponible' => true], 409);
                }
            }

            $cobro = Cobro::create([
                'alquiler_id' => $alquiler->id,
                'monto' => $monto,
                'vuelto' => $vuelto,
                'user_id' => $responsableCajaId,
                'fecha_cobro' => Carbon::now('America/Lima')->toDateTimeString(),
            ]);

            $alquiler->estado = 'pagado';
            $alquiler->metodo_pago = $metodo_pago;
            $alquiler->save();

            foreach ($ventasPendientes as $venta) {
                $venta->monto_pagado = $venta->total;
                $venta->vuelto = 0;
                $venta->metodo_pago = $metodo_pago;
                $venta->charged_by = auth()->id();
                $venta->estado = 'pagado';
                $venta->save();
            }

            $yape?->enlazar($alquiler->id, null);

            EstadoRecursos::pelicula($alquiler->pelicula_id);
            EstadoRecursos::sala($alquiler->sala_id);

            DB::commit();

            AuditLogger::log(
                'services.charged',
                $alquiler,
                [
                    'alquiler_id' => $alquiler->id,
                    'cliente' => $alquiler->cliente,
                    'monto' => (float) $totalCobrar,
                    'metodo_pago' => $metodo_pago,
                    'yape_id' => $yape?->id,
                    'responsable_id' => auth()->id(),
                    'caja_responsable_id' => $responsableCajaId,
                ],
                'Cobro un servicio.'
            );

            return response()->json([
                'mensaje' => 'Pago realizado con exito',
                'yape' => $yape?->datosEspera(),
                'cobro' => $cobro,
                'total_cobrado' => $totalCobrar,
                'productos_total' => $productosTotal,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al procesar el cobro: ' . $e->getMessage(), ['exception' => $e]);

            return response()->json(['mensaje' => 'Error al procesar el cobro'], 500);
        }
    }

    public function finalizarCumple(Request $request, $id)
    {
        $this->requireAnyPermission(['services.charge']);

        $alquiler = Alquiler::with(['pelicula', 'sala'])->find($id);

        if (! $alquiler) {
            return response()->json(['error' => 'Alquiler no encontrado.'], 404);
        }

        if (empty($alquiler->is_cumple)) {
            return response()->json(['error' => 'Esta accion solo aplica para servicios de cumpleanos.'], 400);
        }

        if ($alquiler->estado === 'cancelado') {
            return response()->json(['error' => 'Este servicio está cancelado: no se puede finalizar.'], 422);
        }

        try {
            DB::beginTransaction();

            $alquiler->estado = 'pagado';
            $alquiler->metodo_pago = $alquiler->metodo_pago ?: 'cumple';
            $alquiler->save();

            EstadoRecursos::pelicula($alquiler->pelicula_id);
            EstadoRecursos::sala($alquiler->sala_id);

            DB::commit();

            Log::info("Servicio de cumpleanos {$id} finalizado por user_id=" . optional($request->user())->id);

            AuditLogger::log(
                'services.completed',
                $alquiler,
                [
                    'alquiler_id' => $alquiler->id,
                    'cliente' => $alquiler->cliente,
                    'responsable_id' => optional($request->user())->id,
                ],
                'Finalizo un servicio de cumpleanos.'
            );

            return response()->json(['success' => 'Servicio de cumpleanos finalizado correctamente.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al finalizar servicio de cumpleanos: ' . $e->getMessage(), ['exception' => $e]);

            return response()->json(['error' => 'Error al finalizar el servicio.'], 500);
        }
    }

    public function generarPDF($id)
    {
        $this->requireAnyPermission(['services.view']);

        $alquiler = Alquiler::with('pelicula', 'sala', 'ventas.detalles.producto')->findOrFail($id);
        $codigo = TicketCode::forAlquiler($alquiler);

        $metodoPago = session('metodo_pago_pdf', 'efectivo');

        $qrData = CompanySetting::current()->display_name . "\n";
        $qrData .= 'Ticket: #' . $alquiler->id . "\n";
        $qrData .= 'Cliente: ' . $alquiler->cliente . "\n";
        $qrData .= 'Pelicula: ' . ($alquiler->pelicula->titulo ?? '---') . "\n";
        $qrData .= 'Sala: ' . ($alquiler->sala->nombre ?? '---') . "\n";
        $qrData .= 'Horario: ' . $alquiler->hora_entrada . ' - ' . $alquiler->hora_salida . "\n";
        $qrData .= 'Codigo: ' . $codigo . "\n";
        $qrData .= 'Precio: S/ ' . number_format($alquiler->precio, 2);

        if (! empty($alquiler->is_cumple) && $alquiler->is_cumple) {
            $qrData .= ' (GRATIS CUMPLEANOS)';
        }

        $qrSrc = TicketPdf::qr($qrData);

        $pdf = TicketPdf::crear('alquileres.ticket_pdf', compact('alquiler', 'qrSrc', 'codigo', 'metodoPago'), 600);

        session()->forget('metodo_pago_pdf');

        return $pdf->stream("ticket_alquiler_{$alquiler->id}.pdf");
    }

    public function generarTicket($id)
    {
        $this->requireAnyPermission(['services.view']);

        $alquiler = Alquiler::findOrFail($id);

        $pdf = Pdf::loadView('alquileres.ticket', compact('alquiler'))
            ->setPaper([0, 0, 226.500, 600], 'portrait');

        return $pdf->stream("ticket_alquiler_{$alquiler->id}.pdf");
    }

    /** Excel con diseño de los servicios; con ?desde=&hasta= (Y-m-d) se limita a ese rango. */
    public function exportExcel(Request $request)
    {
        $this->requireAnyPermission(['services.view']);

        $fecha = function (?string $valor) {
            try {
                return filled($valor) ? Carbon::parse($valor) : null;
            } catch (\Throwable) {
                return null;
            }
        };
        $desde = $fecha($request->query('desde'))?->startOfDay();
        $hasta = $fecha($request->query('hasta'))?->endOfDay();

        $alquileres = Alquiler::with(['pelicula:id,titulo', 'sala:id,nombre,tipo'])
            ->when($desde, fn ($q) => $q->where('created_at', '>=', $desde))
            ->when($hasta, fn ($q) => $q->where('created_at', '<=', $hasta))
            ->orderBy('id')
            ->get();

        $metodos = ['efectivo' => 'Efectivo', 'yape' => 'Yape', 'plin' => 'Plin', 'tarjeta' => 'Tarjeta', 'transferencia' => 'Transferencia', 'cumple' => 'Cortesía'];
        $estados = ['pendiente' => 'En curso', 'finalizado' => 'Finalizado', 'pagado' => 'Pagado', 'cancelado' => 'Cancelado'];

        $filas = $alquileres->map(function (Alquiler $a) use ($metodos, $estados) {
            $sala = (string) ($a->sala->nombre ?? '');
            $metodo = $a->is_cumple ? 'Cortesía (cumpleaños)' : ($metodos[$a->metodo_pago] ?? ucfirst((string) $a->metodo_pago));

            return [
                $a->id,
                $a->created_at,
                $a->pelicula->titulo ?? 'Sin película',
                mb_strtoupper((string) $a->cliente),
                $sala === '' ? '—' : (is_numeric($sala) ? 'Sala ' . $sala : $sala),
                $a->hora_entrada,
                $a->hora_salida,
                $metodo ?: '—',
                $estados[$a->estado] ?? ucfirst((string) $a->estado),
                (float) $a->descuento_monto > 0 ? $a->descuento_monto : null,
                $a->is_cumple ? 0 : $a->precio,
            ];
        });

        $rango = $desde || $hasta
            ? 'Del ' . ($desde?->format('d/m/Y') ?? 'inicio') . ' al ' . ($hasta?->format('d/m/Y') ?? 'hoy')
            : 'Todos los servicios';

        return \App\Support\ExcelConDiseno::nuevo('Reporte de servicios', $rango)
            ->columnas([
                ['titulo' => 'N.º', 'tipo' => 'entero', 'ancho' => 8],
                ['titulo' => 'Fecha', 'tipo' => 'fecha', 'ancho' => 12],
                ['titulo' => 'Película', 'ancho' => 38],
                ['titulo' => 'Cliente', 'ancho' => 30],
                ['titulo' => 'Sala', 'ancho' => 11],
                ['titulo' => 'Entrada', 'tipo' => 'hora', 'ancho' => 11],
                ['titulo' => 'Salida', 'tipo' => 'hora', 'ancho' => 11],
                ['titulo' => 'Método de pago', 'ancho' => 20],
                ['titulo' => 'Estado', 'ancho' => 12],
                ['titulo' => 'Descuento', 'tipo' => 'soles', 'ancho' => 12, 'total' => true],
                ['titulo' => 'Precio', 'tipo' => 'soles', 'ancho' => 13, 'total' => true],
            ])
            ->filas($filas)
            ->descargar('servicios_' . now('America/Lima')->format('Ymd_Hi') . '.xlsx');
    }

    public function apiIndex(Request $request)
    {
        $this->requireAnyPermission(['services.view']);

        $query = Alquiler::with(['pelicula:id,titulo', 'sala:id,tipo'])
            ->orderBy('id', 'desc');

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('cliente')) {
            $query->where('cliente', 'like', '%' . $request->input('cliente') . '%');
        }

        if ($request->filled('pelicula_id')) {
            $query->where('pelicula_id', $request->integer('pelicula_id'));
        }

        $alquileres = $query->paginate($this->porPagina($request, 10));

        return response()->json([
            'success' => true,
            'data' => $alquileres->getCollection()->map(fn (Alquiler $alquiler) => $this->mapRentalForApi($alquiler))->values(),
            'meta' => [
                'current_page' => $alquileres->currentPage(),
                'last_page' => $alquileres->lastPage(),
                'per_page' => $alquileres->perPage(),
                'total' => $alquileres->total(),
            ],
        ]);
    }

    public function apiShow(Alquiler $alquiler)
    {
        $this->requireAnyPermission(['services.view']);

        return response()->json([
            'success' => true,
            'data' => $this->mapRentalForApi($alquiler->load(['pelicula:id,titulo', 'sala:id,tipo'])),
        ]);
    }

    /**
     * Revisa si otro servicio en curso ocupa la sala en ese horario.
     * Soporta funciones que cruzan la medianoche (ej. 23:00 → 01:00).
     */
    private function salaOcupadaEnHorario(int $salaId, string $entrada, string $salida, ?int $excluirId = null): bool
    {
        $aRango = function (string $inicio, string $fin): array {
            $ini = Carbon::parse($inicio);
            $ini = $ini->hour * 60 + $ini->minute;
            $fin = Carbon::parse($fin);
            $fin = $fin->hour * 60 + $fin->minute;

            return [$ini, $fin <= $ini ? $fin + 1440 : $fin];
        };

        [$ini, $fin] = $aRango($entrada, $salida);

        return Alquiler::where('sala_id', $salaId)
            ->where('estado', 'pendiente')
            ->when($excluirId, fn ($q) => $q->whereKeyNot($excluirId))
            ->get(['hora_entrada', 'hora_salida'])
            ->contains(function ($otro) use ($aRango, $ini, $fin) {
                [$oIni, $oFin] = $aRango((string) $otro->hora_entrada, (string) $otro->hora_salida);

                // Comparar también desplazando un día para cubrir cruces de medianoche
                foreach ([-1440, 0, 1440] as $desfase) {
                    if ($ini < $oFin + $desfase && $fin > $oIni + $desfase) {
                        return true;
                    }
                }

                return false;
            });
    }

    private function resolveClienteId(?string $dni, ?string $nombreCompleto, ?string $clienteId = null): ?int
    {
        if (filled($dni) && filled($nombreCompleto)) {
            $cliente = ClienteLookupCache::storeFromLookup((string) $dni, (string) $nombreCompleto);

            return $cliente->id;
        }

        if (filled($clienteId)) {
            return (int) $clienteId;
        }

        return null;
    }

    private function mapRentalForApi(Alquiler $alquiler): array
    {
        return [
            'id' => $alquiler->id,
            'pelicula_id' => $alquiler->pelicula_id,
            'pelicula' => $alquiler->pelicula->titulo ?? 'Desconocido',
            'sala_id' => $alquiler->sala_id,
            'sala' => $alquiler->sala->tipo ?? 'Desconocido',
            'cliente_id' => $alquiler->cliente_id,
            'cliente' => $alquiler->cliente,
            'precio' => (float) $alquiler->precio,
            'precio_original' => (float) ($alquiler->precio_original ?? $alquiler->precio),
            'descuento_monto' => (float) ($alquiler->descuento_monto ?? 0),
            'descuento_codigo' => $alquiler->descuento_codigo,
            'metodo_pago' => $alquiler->metodo_pago,
            'is_cumple' => (bool) $alquiler->is_cumple,
            'is_loyalty_reward' => (bool) $alquiler->is_loyalty_reward,
            'hora_entrada' => $alquiler->hora_entrada,
            'hora_salida' => $alquiler->hora_salida,
            'estado' => $alquiler->estado,
            'created_at' => optional($alquiler->created_at)->toISOString(),
            'updated_at' => optional($alquiler->updated_at)->toISOString(),
        ];
    }

    private function promotionValidationFailure(bool $isApi, string $message)
    {
        if ($isApi) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 422);
        }

        return back()
            ->withInput()
            ->withErrors(['promotion_code' => $message]);
    }

}

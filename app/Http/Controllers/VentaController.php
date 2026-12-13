<?php

namespace App\Http\Controllers;

use App\Models\Alquiler;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaDetalle;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\CajaGuard;
use App\Support\MovimientoStockLogger;
use App\Support\PromotionCodeEngine;
use App\Support\RangoFechas;
use App\Support\TicketCode;
use App\Support\TicketPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Support\ExcelConDiseno;

class VentaController extends Controller
{
    public function apiIndex(Request $request)
    {
        $this->requireAnyPermission(['sales.view']);

        $query = Venta::with(['detalles.producto', 'alquiler'])
            ->latest('id');

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('alquiler_id')) {
            $query->where('alquiler_id', $request->integer('alquiler_id'));
        }

        $ventas = $query->paginate($this->porPagina($request, 10));

        return response()->json([
            'success' => true,
            'data' => $ventas->getCollection()->map(fn (Venta $venta) => $this->mapSaleForApi($venta))->values(),
            'meta' => [
                'current_page' => $ventas->currentPage(),
                'last_page' => $ventas->lastPage(),
                'per_page' => $ventas->perPage(),
                'total' => $ventas->total(),
            ],
        ]);
    }

    public function apiShow(Venta $venta)
    {
        $this->requireAnyPermission(['sales.view']);

        return response()->json([
            'success' => true,
            'data' => $this->mapSaleForApi($venta->load(['detalles.producto', 'alquiler'])),
        ]);
    }

    public function indexDetalle(Request $request)
    {
        $this->requireAnyPermission(['sales.view']);

        $filtros = $this->filtrosListado($request);
        $base = $this->consultaListado($filtros);

        $resumen = (clone $base)
            ->selectRaw("COUNT(*) as cantidad,
                COALESCE(SUM(CASE WHEN estado = 'pagado' THEN total ELSE 0 END), 0) as cobrado,
                COALESCE(SUM(CASE WHEN estado = 'pagado' THEN 1 ELSE 0 END), 0) as pagadas,
                COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN total ELSE 0 END), 0) as por_cobrar,
                COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END), 0) as pendientes")
            ->toBase()
            ->first();

        $ventas = (clone $base)
            ->with(['detalles.producto', 'alquiler', 'registradoPor'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Una venta sin cobrar no debe quedar oculta solo porque es anterior al periodo elegido
        $pendientesGlobal = Venta::where('estado', 'pendiente')
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(total), 0) as total')
            ->toBase()
            ->first();

        return view('ventas.ventatotal', [
            'ventas' => $ventas,
            'resumen' => $resumen,
            'pendientesGlobal' => $pendientesGlobal,
            'filtros' => $filtros,
            'consulta' => $this->parametrosListado($filtros),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $this->requireAnyPermission(['sales.view']);

        $filas = $this->consultaListado($this->filtrosListado($request))
            ->with(['detalles.producto', 'alquiler', 'registradoPor', 'cobradoPor'])
            ->latest('id')
            ->get()
            ->map(fn (Venta $venta) => [
                'ID' => $venta->id,
                'Fecha' => $venta->created_at?->format('d/m/Y H:i'),
                'Cliente' => $venta->alquiler->cliente ?? 'Venta directa',
                'Productos' => $venta->detalles
                    ->map(fn (VentaDetalle $d) => $d->cantidad . ' x ' . ($d->producto->nombre ?? 'Producto eliminado'))
                    ->implode(', '),
                'Estado' => ucfirst((string) $venta->estado),
                'Método' => ucfirst((string) ($venta->metodo_pago ?: $venta->alquiler?->metodo_pago)),
                'Total' => (float) $venta->total,
                'Registró' => $venta->registradoPor?->name ?? 'Sin registrar',
                'Cobró' => $venta->cobradoPor?->name ?? '',
            ]);

        return ExcelConDiseno::desdeFilas('Reporte de ventas', null, $filas, [
            'ID' => 'entero',
            'Fecha' => 'fechahora',
            'Total' => 'soles',
            'Productos' => ['ancho' => 50],
        ])->descargar('ventas_' . now('America/Lima')->format('Ymd_His') . '.xlsx');
    }

    private function filtrosListado(Request $request): array
    {
        $estado = (string) $request->input('estado');
        $tipo = (string) $request->input('tipo');

        return RangoFechas::desdeRequest($request) + [
            'estado' => in_array($estado, ['pagado', 'pendiente'], true) ? $estado : '',
            'tipo' => in_array($tipo, ['directa', 'servicio'], true) ? $tipo : '',
            'buscar' => trim((string) $request->input('buscar')),
        ];
    }

    private function parametrosListado(array $filtros): array
    {
        return array_filter([
            'desde' => $filtros['desde']?->toDateString(),
            'hasta' => $filtros['hasta']?->toDateString(),
            'rango' => $filtros['todo'] ? 'todo' : null,
            'estado' => $filtros['estado'] ?: null,
            'tipo' => $filtros['tipo'] ?: null,
            'buscar' => $filtros['buscar'] ?: null,
        ]);
    }

    private function consultaListado(array $filtros): Builder
    {
        $buscar = $filtros['buscar'];

        return Venta::query()
            ->when($filtros['desde'], fn ($q, $desde) => $q->where('created_at', '>=', $desde->copy()->startOfDay()->toDateTimeString()))
            ->when($filtros['hasta'], fn ($q, $hasta) => $q->where('created_at', '<=', $hasta->copy()->endOfDay()->toDateTimeString()))
            ->when($filtros['estado'], fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['tipo'] === 'directa', fn ($q) => $q->whereNull('alquiler_id'))
            ->when($filtros['tipo'] === 'servicio', fn ($q) => $q->whereNotNull('alquiler_id'))
            // Agrupado: un orWhere suelto se saltaría los filtros de fecha y estado
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w
                ->when(ctype_digit($buscar), fn ($x) => $x->where('id', (int) $buscar))
                ->orWhereHas('alquiler', fn ($a) => $a->where('cliente', 'like', '%' . $buscar . '%'))
                ->orWhereHas('detalles.producto', fn ($p) => $p->where('nombre', 'like', '%' . $buscar . '%'))));
    }

    public function subtotalByCliente($clienteId)
    {
        $productosTotal = (float) DB::table('ventas')
            ->join('venta_detalle', 'ventas.id', '=', 'venta_detalle.venta_id')
            ->join('alquileres', 'ventas.alquiler_id', '=', 'alquileres.id')
            ->where('alquileres.cliente_id', $clienteId)
            ->where('ventas.estado', 'pendiente')
            ->sum('venta_detalle.subtotal');

        $venta = DB::table('ventas')
            ->join('alquileres', 'ventas.alquiler_id', '=', 'alquileres.id')
            ->where('alquileres.cliente_id', $clienteId)
            ->where('estado', 'pendiente')
            ->orderByDesc('ventas.id')
            ->select('ventas.id')
            ->first();

        return response()->json([
            'success' => true,
            'productos_total' => round($productosTotal, 2),
            'venta_id' => $venta->id ?? null,
        ]);
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['sales.create']);

        if ($bloqueo = CajaGuard::bloquearSiNoEstaAbierta($request, 'Debes aperturar caja antes de registrar una venta.')) {
            return $bloqueo;
        }

        // Una venta directa se cobra en el momento, y recibir dinero exige poder cobrar
        if ((! $request->filled('alquiler_id') || (float) $request->input('monto_pagado', 0) > 0) && ! auth()->user()->can('sales.charge')) {
            return response()->json([
                'success' => false,
                'error' => 'Tu cuenta no puede cobrar: elige un servicio para cargar la venta.',
            ], 403);
        }

        try {
            Log::info('Iniciando registro de venta...', $request->all());

            $request->validate([
                'alquiler_id' => 'nullable|exists:alquileres,id',
                'productos' => 'required|array',
                'productos.*.id' => 'required|integer|exists:productos,id',
                'productos.*.cantidad' => 'required|integer|min:1',
                'monto_pagado' => 'required_without:alquiler_id|nullable|numeric|min:0',
                'promotion_code' => 'nullable|string|max:30',
                'metodo_pago' => 'required_without:alquiler_id|nullable|string|in:efectivo,yape,plin',
                'yape_id' => 'nullable|integer',
            ], [
                'monto_pagado.required_without' => 'Indica el monto recibido de la venta directa.',
                'metodo_pago.required_without' => 'Indica el método de pago de la venta directa.',
                'alquiler_id.exists' => 'El servicio seleccionado ya no existe.',
                'productos.required' => 'Agrega al menos un producto al carrito.',
                'productos.*.id.exists' => 'Uno de los productos ya no existe. Actualiza la página.',
                'productos.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
            ]);

            // Sin servicio es una venta directa: no hay cliente registrado
            $alquiler = $request->filled('alquiler_id')
                ? Alquiler::with('clienteRegistro')->findOrFail($request->alquiler_id)
                : null;

            if ($alquiler?->estado === 'cancelado') {
                return response()->json([
                    'success' => false,
                    'error' => 'Ese servicio está cancelado: no se le pueden cargar productos.',
                ], 422);
            }

            // Unificar líneas repetidas del mismo producto: antes cada línea se validaba contra
            // el stock completo y se podía vender más de lo disponible.
            $lineas = collect($request->productos)
                ->groupBy(fn ($p) => (int) $p['id'])
                ->map(fn ($grupo, $id) => ['id' => (int) $id, 'cantidad' => (int) $grupo->sum('cantidad')])
                ->values();

            $totalVenta = 0;
            foreach ($lineas as $linea) {
                $productoModel = Producto::findOrFail($linea['id']);

                if ($productoModel->stock < $linea['cantidad']) {
                    return response()->json([
                        'success' => false,
                        'error' => "Stock insuficiente para {$productoModel->nombre}: quedan {$productoModel->stock}.",
                    ], 400);
                }

                $totalVenta += $linea['cantidad'] * $productoModel->precio;
            }

            $promotionPreview = null;
            if (filled($request->input('promotion_code'))) {
                $promotionPreview = PromotionCodeEngine::preview(
                    $request->input('promotion_code'),
                    'sales',
                    (float) $totalVenta,
                    $alquiler?->clienteRegistro,
                    $alquiler?->clienteRegistro?->dni
                );
            }

            $totalFinal = $promotionPreview['final_amount'] ?? round((float) $totalVenta, 2);
            $montoPagado = $request->monto_pagado ?? 0;
            $vuelto = $montoPagado - $totalFinal;

            if (! $alquiler && $montoPagado < $totalFinal) {
                return response()->json([
                    'success' => false,
                    'error' => 'El monto recibido no cubre el total de la venta.',
                ], 422);
            }

            $venta = DB::transaction(function () use ($request, $lineas, $montoPagado, $totalVenta, $totalFinal, $vuelto, $promotionPreview, $alquiler) {
                // Bloquear las filas de los productos y revalidar el stock dentro de la transacción,
                // para que dos ventas simultáneas no dejen el stock en negativo.
                $bloqueados = Producto::whereIn('id', $lineas->pluck('id'))->lockForUpdate()->get()->keyBy('id');
                foreach ($lineas as $linea) {
                    $productoBloqueado = $bloqueados->get($linea['id']);
                    if (! $productoBloqueado || $productoBloqueado->stock < $linea['cantidad']) {
                        throw new \DomainException('Stock insuficiente para ' . ($productoBloqueado->nombre ?? 'un producto') . ': otra venta lo acaba de usar. Actualiza la página.');
                    }
                }

                // Venta directa pagada con un Yape que llegó al celular de caja: se reserva para que no se use dos veces
                $yape = null;
                if (! $alquiler && $request->input('metodo_pago') === 'yape' && $request->filled('yape_id')) {
                    $yape = \App\Models\YapeRecibido::reservar((int) $request->input('yape_id'), (float) $totalFinal);
                    if (is_string($yape)) {
                        throw new \App\Exceptions\YapeNoDisponible($yape);
                    }
                }

                $venta = Venta::create([
                    'alquiler_id' => $alquiler?->id,
                    'promotion_code_id' => $promotionPreview['promotion']->id ?? null,
                    'monto_pagado' => $montoPagado,
                    'vuelto' => $vuelto >= 0 ? $vuelto : 0,
                    'total' => $totalFinal,
                    'total_original' => $promotionPreview['original_amount'] ?? round((float) $totalVenta, 2),
                    'descuento_monto' => $promotionPreview['discount_amount'] ?? 0,
                    'descuento_codigo' => $promotionPreview['promotion']->code ?? null,
                    'metodo_pago' => $montoPagado > 0 ? $request->input('metodo_pago', 'efectivo') : null,
                    'user_id' => auth()->id(),
                    'charged_by' => $montoPagado >= $totalFinal ? auth()->id() : null,
                    'estado' => $montoPagado >= $totalFinal ? 'pagado' : 'pendiente',
                ]);

                Log::info("Venta creada: ID {$venta->id}");

                foreach ($lineas as $producto) {
                    $productoModel = $bloqueados->get($producto['id']);
                    $precioUnitario = $productoModel->precio;
                    $cantidad = $producto['cantidad'];
                    $subtotal = $precioUnitario * $cantidad;
                    $stockAnterior = (int) $productoModel->stock;
                    $stockNuevo = $stockAnterior - $cantidad;

                    VentaDetalle::create([
                        'venta_id' => $venta->id,
                        'producto_id' => $productoModel->id,
                        'cantidad' => $cantidad,
                        'precio_unitario' => $precioUnitario,
                        'subtotal' => $subtotal,
                    ]);

                    $productoModel->stock = $stockNuevo;
                    $productoModel->save();

                    MovimientoStockLogger::registrar($productoModel, [
                        'tipo' => 'salida_venta',
                        'origen' => 'venta',
                        'cantidad' => $cantidad * -1,
                        'stock_anterior' => $stockAnterior,
                        'stock_nuevo' => $stockNuevo,
                        'motivo' => 'Salida por venta de productos.',
                        'detalle' => 'Venta #' . $venta->id . ' registrada desde punto de venta.',
                        'referencia_tipo' => Venta::class,
                        'referencia_id' => $venta->id,
                    ]);
                }

                if ($promotionPreview) {
                    PromotionCodeEngine::consume($promotionPreview['promotion'], [
                        'cliente_id' => $alquiler?->clienteRegistro?->id,
                        'venta_id' => $venta->id,
                        'used_by' => auth()->id(),
                        'customer_name' => $alquiler?->cliente ?? 'Venta directa',
                        'customer_dni' => $alquiler?->clienteRegistro?->dni,
                        'applies_to' => 'sales',
                        'original_amount' => $promotionPreview['original_amount'],
                        'discount_amount' => $promotionPreview['discount_amount'],
                        'final_amount' => $promotionPreview['final_amount'],
                    ]);
                }

                $yape?->enlazar(null, $venta->id);

                AuditLogger::log(
                    'sales.created',
                    $venta,
                    [
                        'venta_id' => $venta->id,
                        'total' => (float) $venta->total,
                        'estado' => $venta->estado,
                        'responsable_id' => auth()->id(),
                        'yape_id' => $yape?->id,
                    ],
                    'Registró una venta de productos.'
                );

                return $venta;
            });

            Log::info("Venta finalizada correctamente: Venta ID {$venta->id}");

            return response()->json([
                'success' => true,
                'message' => $venta->estado === 'pagado' ? 'Venta registrada y cobrada.' : 'Venta registrada sin cobro.',
                'venta_id' => $venta->id,
                'estado' => $venta->estado,
                'vuelto' => (float) $venta->vuelto,
                'ticket_url' => route('ventas.ticket-pdf', $venta->id),
                // Stock actualizado para refrescar la pantalla sin recargar
                'stock' => Producto::whereIn('id', $lineas->pluck('id'))->pluck('stock', 'id'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => collect($e->errors())->flatten()->first() ?: 'Revisa los datos de la venta.',
            ], 422);
        } catch (\App\Exceptions\YapeNoDisponible $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage(), 'yape_no_disponible' => true], 409);
        } catch (\Exception $e) {
            Log::error('Error en store(): ' . $e->getMessage(), [
                'linea' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            $status = $e instanceof \DomainException ? 422 : 500;

            return response()->json([
                'success' => false,
                'error' => 'Error al registrar la venta: ' . $e->getMessage(),
            ], $status);
        }
    }

    public function cobrar(Request $request, $id)
    {
        $this->requireAnyPermission(['sales.charge']);

        if ($bloqueo = CajaGuard::bloquearSiNoEstaAbierta($request, 'Debes aperturar caja antes de cobrar una venta.')) {
            return $bloqueo;
        }

        try {
            $venta = Venta::findOrFail($id);

            $request->validate([
                'monto_pagado' => 'required|numeric|min:0',
                'metodo_pago' => 'required|string|in:efectivo,yape,plin',
            ]);

            // Sin esto, cobrar otra vez reescribía el pago original y lo atribuía a otra persona
            if ($venta->estado === 'pagado') {
                return response()->json([
                    'success' => false,
                    'error' => 'Esta venta ya está cobrada.',
                ], 409);
            }

            $total = (float) $venta->total;

            if ($request->monto_pagado < $total) {
                return response()->json([
                    'success' => false,
                    'error' => 'El monto recibido no cubre el total de la venta.',
                ], 400);
            }

            \Illuminate\Support\Facades\DB::beginTransaction();

            // Cobro esperado en caja: el Yape que llegó al celular queda unido a esta venta
            $yape = null;
            if ($request->metodo_pago === 'yape' && $request->filled('yape_id')) {
                $yape = \App\Models\YapeRecibido::reservar((int) $request->input('yape_id'), $total);
                if (is_string($yape)) {
                    \Illuminate\Support\Facades\DB::rollBack();

                    return response()->json(['success' => false, 'error' => $yape, 'yape_no_disponible' => true], 409);
                }
            }

            $venta->monto_pagado = $request->monto_pagado;
            $venta->vuelto = $request->monto_pagado - $total;
            $venta->metodo_pago = $request->metodo_pago;
            $venta->charged_by = auth()->id();
            $venta->estado = 'pagado';
            $venta->save();

            $yape?->enlazar(null, $venta->id);

            \Illuminate\Support\Facades\DB::commit();

            AuditLogger::log(
                'sales.charged',
                $venta,
                [
                    'venta_id' => $venta->id,
                    'total' => (float) $venta->total,
                    'metodo_pago' => $venta->metodo_pago,
                    'yape_id' => $yape?->id,
                    'responsable_id' => auth()->id(),
                ],
                'Cobró una venta pendiente.'
            );

            return response()->json([
                'success' => true,
                'message' => 'Venta cobrada correctamente.',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => collect($e->errors())->flatten()->first() ?: 'Revisa los datos del cobro.',
            ], 422);
        } catch (\Exception $e) {
            if (\Illuminate\Support\Facades\DB::transactionLevel() > 0) {
                \Illuminate\Support\Facades\DB::rollBack();
            }
            Log::error('Error al cobrar la venta: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'error' => 'No se pudo cobrar la venta. Inténtalo de nuevo.',
            ], 500);
        }
    }

    public function crear()
    {
        $this->requireAnyPermission(['sales.create']);

        if ($bloqueo = CajaGuard::bloquearSiNoEstaAbierta(request(), 'Debes aperturar caja antes de vender productos.')) {
            return $bloqueo;
        }

        // Antes se listaba todo el historial de servicios. Ahora: los que están en sala
        // y los de los últimos 7 días (para cargar consumos olvidados), sin cancelados.
        $alquileres = Alquiler::with(['pelicula:id,titulo', 'sala:id,nombre,tipo', 'clienteRegistro:id,dni,nombre_completo,nombre'])
            ->where(function ($q) {
                $q->where('estado', 'pendiente')
                    ->orWhere(fn ($r) => $r->where('estado', 'pagado')->where('created_at', '>=', now()->subDays(7)));
            })
            ->orderByRaw("CASE WHEN estado = 'pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->limit(80)
            ->get();
        $productos = Producto::with('categoria')->orderByDesc('stock')->orderBy('nombre')->get();

        // Al venir del carrito de un servicio, la venta queda lista para cargarse a ese servicio
        $servicioInicial = $alquileres->firstWhere('id', (int) request('alquiler'))?->id;

        return view('ventas.crear', compact('alquileres', 'productos', 'servicioInicial'));
    }

    public function destroy($id)
    {
        $this->requireAnyPermission(['sales.delete']);

        $request = request();
        if (! AdminCodeGuard::validate($request->input('codigo_admin'))) {
            if ($request->expectsJson()) {
                return response()->json(['error' => AdminCodeGuard::errorMessage()], 401);
            }

            return redirect()->route('ventas.index')->withErrors(['error' => AdminCodeGuard::errorMessage()]);
        }

        $this->eliminarVenta(Venta::with('detalles.producto')->findOrFail($id));

        return redirect()->route('ventas.index')->with('success', 'Venta eliminada correctamente.');
    }

    public function eliminarConCodigo(Request $request, $id)
    {
        $this->requireAnyPermission(['sales.delete']);

        $request->validate([
            'codigo_admin' => 'required|string',
        ]);

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return response()->json(['error' => AdminCodeGuard::errorMessage()], 401);
        }

        $venta = Venta::with('detalles.producto')->find($id);
        if (! $venta) {
            return response()->json(['error' => 'Venta no encontrada.'], 404);
        }

        $this->eliminarVenta($venta);
        Log::info("Venta {$id} eliminada por user_id=" . $request->user()->id);

        return response()->json(['success' => 'Venta eliminada correctamente.']);
    }

    /**
     * Quita la venta y devuelve sus productos al inventario: el stock se descuenta al registrarla.
     */
    private function eliminarVenta(Venta $venta): void
    {
        DB::transaction(function () use ($venta) {
            foreach ($venta->detalles as $detalle) {
                $producto = Producto::whereKey($detalle->producto_id)->lockForUpdate()->first();

                if (! $producto) {
                    continue;
                }

                $stockAnterior = (int) $producto->stock;
                $stockNuevo = $stockAnterior + (int) $detalle->cantidad;
                $producto->stock = $stockNuevo;
                $producto->save();

                MovimientoStockLogger::registrar($producto, [
                    'tipo' => 'entrada_manual',
                    'origen' => 'reversion_eliminacion_venta',
                    'cantidad' => (int) $detalle->cantidad,
                    'stock_anterior' => $stockAnterior,
                    'stock_nuevo' => $stockNuevo,
                    'motivo' => 'Reposición por eliminación de venta.',
                    'detalle' => 'Devolución automática de la venta #' . $venta->id . '.',
                    'referencia_tipo' => Venta::class,
                    'referencia_id' => $venta->id,
                ]);
            }

            AuditLogger::log(
                'sales.deleted',
                $venta,
                [
                    'venta_id' => $venta->id,
                    'total' => $venta->total,
                ],
                'Eliminó una venta y devolvió sus productos al inventario.'
            );

            $venta->detalles()->delete();
            $venta->delete();
        });
    }

    public function show($id)
    {
        $this->requireAnyPermission(['sales.view']);

        $venta = Venta::with(['detalles.producto', 'alquiler.pelicula', 'alquiler.sala', 'registradoPor', 'cobradoPor'])->findOrFail($id);

        return view('ventas.show', compact('venta'));
    }

    public function ticketPdf($id)
    {
        $this->requireAnyPermission(['sales.view']);

        $venta = Venta::with(['detalles.producto', 'alquiler'])->findOrFail($id);
        $codigoTicket = TicketCode::forVenta($venta);

        $qrData = "CODIGO: {$codigoTicket} - TOTAL: S/" . number_format((float) $venta->total, 2);

        $qrSrc = TicketPdf::qr($qrData);

        $pdf = TicketPdf::crear('ventas.ticket-pdf', compact('venta', 'qrSrc', 'codigoTicket'), 600);

        return $pdf->stream("ticket_venta_{$venta->id}.pdf");
    }

    private function mapSaleForApi(Venta $venta): array
    {
        return [
            'id' => $venta->id,
            'alquiler_id' => $venta->alquiler_id,
            'cliente' => $venta->alquiler->cliente ?? null,
            'total' => (float) $venta->total,
            'total_original' => (float) ($venta->total_original ?? $venta->total),
            'descuento_monto' => (float) ($venta->descuento_monto ?? 0),
            'descuento_codigo' => $venta->descuento_codigo,
            'monto_pagado' => (float) ($venta->monto_pagado ?? 0),
            'vuelto' => (float) ($venta->vuelto ?? 0),
            'metodo_pago' => $venta->metodo_pago,
            'estado' => $venta->estado,
            'detalles' => $venta->detalles->map(function (VentaDetalle $detalle) {
                return [
                    'producto_id' => $detalle->producto_id,
                    'producto' => $detalle->producto->nombre ?? $detalle->nombre_producto ?? 'Producto',
                    'cantidad' => (int) $detalle->cantidad,
                    'precio_unitario' => (float) $detalle->precio_unitario,
                    'subtotal' => (float) $detalle->subtotal,
                ];
            })->values(),
            'created_at' => optional($venta->created_at)->toISOString(),
            'updated_at' => optional($venta->updated_at)->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Alquiler;
use App\Models\Cliente;
use App\Models\Venta;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\ClientLoyaltyService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    protected const READ_PERMISSIONS = ['clients.view', 'services.view', 'sales.view', 'reports.view', 'supervision.view'];
    protected const WRITE_PERMISSIONS = ['clients.create', 'clients.edit', 'services.create', 'sales.create'];
    protected const REPORT_PERMISSIONS = ['clients.report', 'reports.view', 'supervision.view'];
    protected const DELETE_PERMISSIONS = ['clients.delete', 'users.edit'];

    public function index(Request $request)
    {
        $this->requireAnyPermission(self::READ_PERMISSIONS);

        $search = trim((string) $request->input('search'));
        // Un solo filtro rápido; se aceptan también los parámetros antiguos ?cumple= y ?duplicados=1
        $filtro = (string) $request->input('filtro', $request->boolean('duplicados') ? 'duplicados' : match ($request->input('cumple')) {
            'hoy' => 'cumple_hoy',
            'mes' => 'cumple_mes',
            default => 'todos',
        });
        if (! in_array($filtro, ['todos', 'nuevos', 'cumple_hoy', 'cumple_mes', 'frecuentes', 'inactivos', 'duplicados'], true)) {
            $filtro = 'todos';
        }
        $cumpleFiltro = match ($filtro) { 'cumple_hoy' => 'hoy', 'cumple_mes' => 'mes', default => 'todos' };
        $soloDuplicados = $filtro === 'duplicados';
        $month = now('America/Lima')->month;

        $clientes = $this->consultaClientes($search, $filtro)
            ->paginate(12)
            ->withQueryString();

        $clientes->getCollection()->transform(fn (Cliente $cliente) => $this->decorarCliente($cliente));

        $stats = $this->estadisticasClientes();

        $topClientes = Cliente::query()
            ->withCount('alquileres as servicios_total')
            ->whereHas('alquileres')
            ->orderByDesc('servicios_total')
            ->limit(6)
            ->get();

        $cumpleanerosMes = Cliente::query()
            ->whereMonth('fecha_nacimiento', $month)
            ->get()
            ->sortBy(fn (Cliente $cliente) => (int) $cliente->fecha_nacimiento?->format('d'))
            ->take(10)
            ->values();

        $duplicateGroups = $this->duplicateGroups()->take(8);

        return view('clientes.index', compact(
            'clientes',
            'stats',
            'search',
            'filtro',
            'cumpleFiltro',
            'soloDuplicados',
            'topClientes',
            'cumpleanerosMes',
            'duplicateGroups'
        ));
    }

    /** Lista filtrada de clientes con sus visitas; la usan la web y la app. */
    protected function consultaClientes(string $search, string $filtro)
    {
        $month = now('America/Lima')->month;
        $day = now('America/Lima')->day;
        $cumpleFiltro = match ($filtro) { 'cumple_hoy' => 'hoy', 'cumple_mes' => 'mes', default => 'todos' };
        $soloDuplicados = $filtro === 'duplicados';
        $duplicateIds = $soloDuplicados ? $this->duplicateMemberIds() : collect();

        return Cliente::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('dni', 'like', '%' . $search . '%')
                        ->orWhere('nombre_completo', 'like', '%' . $search . '%')
                        ->orWhere('nombre', 'like', '%' . $search . '%')
                        ->orWhere('telefono', 'like', '%' . $search . '%');
                });
            })
            ->when($cumpleFiltro === 'hoy', function ($query) use ($month, $day) {
                $query->whereMonth('fecha_nacimiento', $month)->whereDay('fecha_nacimiento', $day);
            })
            ->when($cumpleFiltro === 'mes', function ($query) use ($month) {
                $query->whereMonth('fecha_nacimiento', $month);
            })
            ->when($filtro === 'nuevos', fn ($query) => $query->where('created_at', '>=', now('America/Lima')->startOfMonth()))
            ->when($filtro === 'frecuentes', fn ($query) => $query->has('alquileres', '>=', 3))
            ->when($filtro === 'inactivos', fn ($query) => $query->whereDoesntHave('alquileres', fn ($q) => $q->where('created_at', '>=', now('America/Lima')->subDays(90))))
            ->when($soloDuplicados, function ($query) use ($duplicateIds) {
                $query->whereIn('id', $duplicateIds->isEmpty() ? [0] : $duplicateIds->all());
            })
            ->withCount([
                'alquileres as servicios_registrados_count',
                'alquileres as servicios_pendientes_count' => fn ($query) => $query->where('estado', 'pendiente'),
            ])
            ->withMax('alquileres as ultima_visita_at', 'created_at')
            ->orderByDesc('ultima_visita_at')
            ->orderBy('nombre_completo');
    }

    /** Fidelidad, frecuencia e inactividad de un cliente de la lista. */
    protected function decorarCliente(Cliente $cliente): Cliente
    {
            $cliente->loyalty_status = ClientLoyaltyService::status($cliente);
            $ultimaVisita = $cliente->ultima_visita_at ? Carbon::parse($cliente->ultima_visita_at)->timezone('America/Lima') : null;
            $cliente->es_frecuente = (int) $cliente->servicios_registrados_count >= 3;
            $cliente->ultima_visita_humana = $ultimaVisita?->diffForHumans();
            $cliente->dias_sin_visita = $ultimaVisita ? $ultimaVisita->diffInDays(now('America/Lima')) : null;
            $cliente->es_inactivo = ! $ultimaVisita || $cliente->dias_sin_visita >= 90;

            return $cliente;
    }

    /** Cifras de las tarjetas de la lista de clientes. */
    protected function estadisticasClientes(): array
    {
        $month = now('America/Lima')->month;
        $day = now('America/Lima')->day;

        return [
            'total' => Cliente::count(),
            'nuevos_mes' => Cliente::whereYear('created_at', now('America/Lima')->year)
                ->whereMonth('created_at', $month)
                ->count(),
            'cumple_hoy' => Cliente::whereMonth('fecha_nacimiento', $month)->whereDay('fecha_nacimiento', $day)->count(),
            'cumple_mes' => Cliente::whereMonth('fecha_nacimiento', $month)->count(),
            'frecuentes' => Cliente::has('alquileres', '>=', 3)->count(),
            'inactivos' => Cliente::query()
                ->whereDoesntHave('alquileres', function ($query) {
                    $query->where('created_at', '>=', now('America/Lima')->subDays(90));
                })
                ->count(),
            'duplicados' => $this->duplicateGroups()->count(),
        ];
    }

    public function show(Cliente $cliente)
    {
        $this->requireAnyPermission(self::READ_PERMISSIONS);

        $rentalsQuery = $this->rentalsQueryFor($cliente);
        $salesQuery = $this->salesQueryFor($cliente);

        $alquileres = (clone $rentalsQuery)
            ->with(['pelicula', 'sala', 'registradoPor'])
            ->latest('id')
            ->paginate(8, ['*'], 'servicios_page');

        $ventas = (clone $salesQuery)
            ->with(['detalles.producto', 'alquiler.pelicula'])
            ->latest('id')
            ->paginate(8, ['*'], 'ventas_page');

        $metrics = $this->metricasCliente($cliente);
        $topProductos = $this->productosFavoritos($cliente);

        $openRentals = (clone $rentalsQuery)
            ->with(['pelicula', 'sala'])
            ->where('estado', 'pendiente')
            ->latest('id')
            ->limit(5)
            ->get();

        $possibleDuplicates = $this->possibleDuplicatesFor($cliente);
        $loyaltyStatus = ClientLoyaltyService::status($cliente);

        return view('clientes.show', compact(
            'cliente',
            'alquileres',
            'ventas',
            'metrics',
            'loyaltyStatus',
            'topProductos',
            'openRentals',
            'possibleDuplicates'
        ));
    }

    /** Visitas, compras y gasto de un cliente. */
    protected function metricasCliente(Cliente $cliente): array
    {
        $rentalsQuery = $this->rentalsQueryFor($cliente);
        $salesQuery = $this->salesQueryFor($cliente);

        $serviciosPagados = (clone $rentalsQuery)->where('estado', 'pagado')->count();
        $gastoServicios = (clone $rentalsQuery)->where('estado', 'pagado')->sum('precio');
        $gastoProductos = (clone $salesQuery)->where('estado', 'pagado')->sum('total');
        $totalServicios = (clone $rentalsQuery)->count();
        $ultimaVisita = (clone $rentalsQuery)->max('created_at');
        $totalVentas = (clone $salesQuery)->count();
        $productosComprados = (clone $salesQuery)
            ->join('venta_detalle', 'ventas.id', '=', 'venta_detalle.venta_id')
            ->sum('venta_detalle.cantidad');

        return [
            'total_servicios' => $totalServicios,
            'servicios_pagados' => $serviciosPagados,
            'servicios_pendientes' => (clone $rentalsQuery)->where('estado', 'pendiente')->count(),
            'total_ventas' => $totalVentas,
            'productos_comprados' => (int) $productosComprados,
            'gasto_servicios' => (float) $gastoServicios,
            'gasto_productos' => (float) $gastoProductos,
            'gasto_total' => (float) $gastoServicios + (float) $gastoProductos,
            'ultima_visita' => $ultimaVisita ? Carbon::parse($ultimaVisita) : null,
            'ticket_promedio' => $serviciosPagados > 0 ? round($gastoServicios / $serviciosPagados, 2) : 0,
        ];
    }

    /** Productos que más compra el cliente. */
    protected function productosFavoritos(Cliente $cliente)
    {
        return DB::table('venta_detalle')
            ->join('ventas', 'venta_detalle.venta_id', '=', 'ventas.id')
            ->join('alquileres', 'ventas.alquiler_id', '=', 'alquileres.id')
            ->join('productos', 'venta_detalle.producto_id', '=', 'productos.id')
            ->where('alquileres.cliente_id', $cliente->id)
            ->selectRaw('productos.nombre, SUM(venta_detalle.cantidad) as cantidad_total, SUM(venta_detalle.subtotal) as total')
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('cantidad_total')
            ->limit(8)
            ->get();
    }

    public function create()
    {
        $this->requireAnyPermission(self::WRITE_PERMISSIONS);

        return view('clientes.create');
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(self::WRITE_PERMISSIONS);

        $validated = $this->validateCliente($request);

        $cliente = new Cliente();
        $this->fillCliente($cliente, $validated);
        $cliente->save();

        AuditLogger::log(
            'clients.created',
            $cliente,
            [
                'cliente_id' => $cliente->id,
                'dni' => $cliente->dni,
            ],
            'Creo una ficha de cliente.'
        );

        return redirect()->route('clientes.show', $cliente)
            ->with('success', 'Cliente registrado correctamente.');
    }

    public function edit(Cliente $cliente)
    {
        $this->requireAnyPermission(self::WRITE_PERMISSIONS);

        return view('clientes.edit', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente)
    {
        $this->requireAnyPermission(self::WRITE_PERMISSIONS);

        $validated = $this->validateCliente($request, $cliente);
        $this->fillCliente($cliente, $validated);
        $cliente->save();

        AuditLogger::log(
            'clients.updated',
            $cliente,
            [
                'cliente_id' => $cliente->id,
                'dni' => $cliente->dni,
            ],
            'Actualizo una ficha de cliente.'
        );

        return redirect()->route('clientes.show', $cliente)
            ->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(Request $request, Cliente $cliente)
    {
        $this->requireAnyPermission(self::DELETE_PERMISSIONS);

        $validated = $request->validate([
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ], [
            'codigo_admin.required' => 'Ingresa el código admin.',
            'observacion_seguridad.required' => 'Escribe el motivo de la eliminación.',
            'observacion_seguridad.min' => 'El motivo debe tener al menos 8 caracteres.',
        ]);

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return back()->with('error', AdminCodeGuard::errorMessage());
        }

        AuditLogger::log(
            'clients.deleted',
            $cliente,
            [
                'cliente_id' => $cliente->id,
                'dni' => $cliente->dni,
                'observacion_seguridad' => $validated['observacion_seguridad'],
            ],
            'Elimino una ficha de cliente.'
        );

        $cliente->delete();

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente eliminado correctamente.');
    }

    public function search(Request $request): JsonResponse
    {
        $this->requireAnyPermission(self::READ_PERMISSIONS);

        $term = trim((string) ($request->input('q') ?: $request->input('term')));

        $clientes = Cliente::query()
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($subQuery) use ($term) {
                    $subQuery
                        ->where('dni', 'like', '%' . $term . '%')
                        ->orWhere('nombre_completo', 'like', '%' . $term . '%')
                        ->orWhere('nombre', 'like', '%' . $term . '%')
                        ->orWhere('telefono', 'like', '%' . $term . '%');
                });
            })
            ->orderBy('nombre_completo')
            ->limit($request->integer('limit', 20))
            ->get();

        return response()->json([
            'success' => true,
            'data' => $clientes->map(function (Cliente $cliente) use ($request) {
                return [
                    'id' => $cliente->id,
                    'dni' => $cliente->dni,
                    'nombre_completo' => $cliente->nombre_completo ?: $cliente->nombre,
                    'telefono' => $cliente->telefono,
                    'fecha_nacimiento' => optional($cliente->fecha_nacimiento)->format('d/m/Y'),
                    'loyalty' => ClientLoyaltyService::status($cliente),
                    'whatsapp_url' => $this->whatsappUrl($cliente->telefono),
                    'open_rentals' => $request->boolean('with_rentals')
                        ? $this->openRentalsForCustomer($cliente)
                        : [],
                ];
            })->values(),
        ]);
    }

    public function report(Request $request)
    {
        $this->requireAnyPermission(self::REPORT_PERMISSIONS);

        return view('clientes.report', $this->datosReporteClientes());
    }

    /** Ranking, cifras, cumpleaños del mes y duplicados; los usan la web y la app. */
    protected function datosReporteClientes(): array
    {
        $month = now('America/Lima')->month;
        $clientes = Cliente::query()
            ->withCount(['alquileres as servicios_total', 'alquileres as servicios_pendientes' => fn ($query) => $query->enCurso()])
            ->withMax('alquileres as ultima_visita_at', 'created_at')
            ->orderByDesc('servicios_total')
            ->limit(15)
            ->get()
            ->map(function (Cliente $cliente) {
                $salesTotal = $this->salesQueryFor($cliente)->where('estado', 'pagado')->sum('total');
                $servicesTotal = $this->rentalsQueryFor($cliente)->where('estado', 'pagado')->sum('precio');

                return [
                    'cliente' => $cliente,
                    'servicios_total' => $cliente->servicios_total,
                    'servicios_pendientes' => $cliente->servicios_pendientes,
                    'ventas_total' => $this->salesQueryFor($cliente)->count(),
                    'gasto_total' => (float) $salesTotal + (float) $servicesTotal,
                    'ultima_visita_at' => $cliente->ultima_visita_at ? Carbon::parse($cliente->ultima_visita_at) : null,
                ];
            });

        $summary = [
            'total' => Cliente::count(),
            'nuevos_mes' => Cliente::where('created_at', '>=', now('America/Lima')->startOfMonth())->count(),
            'cumple_mes' => Cliente::whereMonth('fecha_nacimiento', $month)->count(),
            'cumple_hoy' => Cliente::whereMonth('fecha_nacimiento', $month)->whereDay('fecha_nacimiento', now('America/Lima')->day)->count(),
            'duplicados' => $this->duplicateGroups()->count(),
            // Mismo criterio que el filtro "Inactivos" de la lista de clientes
            'clientes_inactivos' => Cliente::query()
                ->whereDoesntHave('alquileres', function ($query) {
                    $query->where('created_at', '>=', now('America/Lima')->subDays(90));
                })
                ->count(),
        ];

        return [
            'ranking' => $clientes,
            'summary' => $summary,
            // Se ordena por día en PHP para que funcione con cualquier base de datos
            'cumpleanerosMes' => Cliente::whereMonth('fecha_nacimiento', $month)
                ->get()
                ->sortBy(fn (Cliente $cliente) => (int) $cliente->fecha_nacimiento?->format('d'))
                ->take(15)
                ->values(),
            'duplicateGroups' => $this->duplicateGroups()->take(10),
        ];
    }

    public function merge(Request $request, Cliente $cliente)
    {
        $this->requireAnyPermission(self::DELETE_PERMISSIONS);

        $validated = $request->validate([
            'target_client_id' => ['required', 'integer', Rule::exists('clientes', 'id')],
            'codigo_admin' => 'required|string',
            'observacion_seguridad' => 'required|string|min:8|max:255',
        ], [
            'codigo_admin.required' => 'Ingresa el código admin.',
            'observacion_seguridad.required' => 'Escribe el motivo de la fusión.',
            'observacion_seguridad.min' => 'El motivo debe tener al menos 8 caracteres.',
        ]);

        if ((int) $validated['target_client_id'] === (int) $cliente->id) {
            return back()->withErrors([
                'target_client_id' => 'Debes elegir una ficha distinta para fusionar.',
            ]);
        }

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return back()->with('error', AdminCodeGuard::errorMessage());
        }

        $target = Cliente::findOrFail($validated['target_client_id']);
        $this->fusionarClientes($cliente, $target, $validated['observacion_seguridad']);

        return redirect()->route('clientes.show', $target)
            ->with('success', 'Clientes fusionados correctamente.');
    }

    /** Pasa servicios, cupones y datos de [$cliente] a [$target] y borra la ficha origen. */
    protected function fusionarClientes(Cliente $cliente, Cliente $target, string $observacion): void
    {
        DB::transaction(function () use ($cliente, $target) {
            Alquiler::query()
                ->where('cliente_id', $cliente->id)
                ->update([
                    'cliente_id' => $target->id,
                    'cliente' => $target->nombre_completo ?: $target->nombre,
                ]);

            // Promociones y canjes también pasan a la ficha que queda
            DB::table('promotion_codes')->where('target_cliente_id', $cliente->id)->update(['target_cliente_id' => $target->id]);
            DB::table('promotion_redemptions')->where('cliente_id', $cliente->id)->update(['cliente_id' => $target->id]);

            // La ficha origen se borra antes de copiar sus datos: DNI y correo son únicos
            $origen = $cliente->replicate();
            $cliente->delete();
            $cliente = $origen;

            $target->forceFill([
                'dni' => $target->dni ?: $cliente->dni,
                'telefono' => $target->telefono ?: $cliente->telefono,
                'email' => $this->isPlaceholderEmail($target->email) && ! $this->isPlaceholderEmail($cliente->email)
                    ? $cliente->email
                    : $target->email,
                'fecha_nacimiento' => $target->fecha_nacimiento ?: $cliente->fecha_nacimiento,
                'nombre' => $target->nombre ?: $cliente->nombre,
                'nombre_completo' => $target->nombre_completo ?: $cliente->nombre_completo ?: $cliente->nombre,
            ])->save();
        });

        AuditLogger::log(
            'clients.merged',
            $target,
            [
                'source_client_id' => $cliente->id,
                'target_client_id' => $target->id,
                'observacion_seguridad' => $observacion,
            ],
            'Fusiono dos fichas de cliente.'
        );
    }

    protected function validateCliente(Request $request, ?Cliente $cliente = null): array
    {
        // Limpieza previa: espacios repetidos, teléfono solo con dígitos y correo en minúsculas
        $request->merge([
            'dni' => preg_replace('/\D+/', '', (string) $request->input('dni')) ?: null,
            'nombre_completo' => mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $request->input('nombre_completo'))), 'UTF-8'),
            'telefono' => preg_replace('/[^\d+]/', '', (string) $request->input('telefono')) ?: null,
            'email' => strtolower(trim((string) $request->input('email'))) ?: null,
        ]);

        return $request->validate([
            'dni' => [
                'nullable',
                'digits:8',
                Rule::unique('clientes', 'dni')->ignore($cliente?->id),
            ],
            'nombre_completo' => 'required|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('clientes', 'email')->ignore($cliente?->id),
            ],
            'telefono' => ['nullable', 'regex:/^\+?\d{6,15}$/'],
            'fecha_nacimiento' => 'nullable|date|after:1900-01-01|before_or_equal:today',
        ], [
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'dni.unique' => 'Ya hay un cliente con ese DNI.',
            'nombre_completo.required' => 'Escribe el nombre del cliente.',
            'email.email' => 'El correo no tiene un formato válido.',
            'email.unique' => 'Ese correo ya lo usa otro cliente.',
            'telefono.regex' => 'El teléfono debe tener entre 6 y 15 dígitos.',
            'fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',
            'fecha_nacimiento.after' => 'La fecha de nacimiento no es válida.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ]);
    }

    protected function fillCliente(Cliente $cliente, array $validated): void
    {
        $nombreCompleto = trim((string) $validated['nombre_completo']);
        $cliente->dni = $validated['dni'] ?? null;
        $cliente->nombre = $nombreCompleto;
        $cliente->nombre_completo = $nombreCompleto;
        $cliente->telefono = $validated['telefono'] ?? null;
        $cliente->email = filled($validated['email'] ?? null)
            ? trim((string) $validated['email'])
            : ($cliente->email ?: $this->placeholderEmail($validated['dni'] ?? null));
        $cliente->fecha_nacimiento = $validated['fecha_nacimiento'] ?? null;
        $cliente->fuente_dni = filled($cliente->dni) ? ($cliente->fuente_dni ?: 'manual') : $cliente->fuente_dni;
    }

    private function placeholderEmail(?string $dni = null): string
    {
        $suffix = $dni ?: Str::lower((string) Str::uuid());

        return 'cliente-' . $suffix . '@cliente.local';
    }

    protected function rentalsQueryFor(Cliente $cliente)
    {
        return Alquiler::query()->where('cliente_id', $cliente->id);
    }

    protected function salesQueryFor(Cliente $cliente)
    {
        return Venta::query()->whereHas('alquiler', function ($query) use ($cliente) {
            $query->where('cliente_id', $cliente->id);
        });
    }

    protected function duplicateGroups(): Collection
    {
        $groups = collect();

        $dniGroups = Cliente::query()
            ->select('dni')
            ->whereNotNull('dni')
            ->groupBy('dni')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('dni');

        foreach ($dniGroups as $dni) {
            $members = Cliente::where('dni', $dni)->orderBy('created_at')->get();
            $groups->push([
                'type' => 'dni',
                'label' => 'DNI ' . $dni,
                'members' => $members,
            ]);
        }

        $nameGroups = Cliente::query()
            ->select('nombre_completo')
            ->whereNotNull('nombre_completo')
            ->groupBy('nombre_completo')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('nombre_completo');

        foreach ($nameGroups as $name) {
            $members = Cliente::where('nombre_completo', $name)->orderBy('created_at')->get();
            $existingIds = $groups->flatMap(fn ($group) => $group['members']->pluck('id'))->all();

            if ($members->pluck('id')->intersect($existingIds)->isNotEmpty()) {
                continue;
            }

            $groups->push([
                'type' => 'nombre',
                'label' => 'Nombre ' . $name,
                'members' => $members,
            ]);
        }

        return $groups->values();
    }

    protected function duplicateMemberIds(): Collection
    {
        return $this->duplicateGroups()
            ->flatMap(fn ($group) => $group['members']->pluck('id'))
            ->unique()
            ->values();
    }

    protected function possibleDuplicatesFor(Cliente $cliente): Collection
    {
        return Cliente::query()
            ->whereKeyNot($cliente->id)
            ->where(function ($query) use ($cliente) {
                if (filled($cliente->dni)) {
                    $query->orWhere('dni', $cliente->dni);
                }

                if (filled($cliente->nombre_completo)) {
                    $query->orWhere('nombre_completo', $cliente->nombre_completo);
                }
            })
            ->orderBy('created_at')
            ->get();
    }

    protected function whatsappUrl(?string $phone): ?string
    {
        if (! filled($phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (! str_starts_with($digits, '51')) {
            $digits = '51' . $digits;
        }

        return 'https://wa.me/' . $digits;
    }

    private function openRentalsForCustomer(Cliente $cliente): array
    {
        return $this->rentalsQueryFor($cliente)
            ->with(['pelicula:id,titulo', 'sala:id,nombre'])
            ->enCurso()
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (Alquiler $alquiler) {
                return [
                    'id' => $alquiler->id,
                    'label' => 'Servicio #' . $alquiler->id . ' - ' . $alquiler->cliente,
                    'sala' => $alquiler->sala?->nombre,
                    'pelicula' => $alquiler->pelicula?->titulo,
                    'estado' => $alquiler->estado,
                ];
            })
            ->values()
            ->all();
    }

    private function isPlaceholderEmail(?string $email): bool
    {
        return filled($email) && str_ends_with((string) $email, '@cliente.local');
    }
}

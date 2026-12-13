<?php

namespace App\Http\Controllers;

use App\Models\Alquiler;
use App\Models\AccessLog;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Pelicula;
use App\Models\Producto;
use App\Models\Sala;
use App\Models\User;
use App\Models\Venta;
use App\Support\RoleCatalog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (! $this->userCanAny(['reports.view'])) {
            return redirect()->route('dashboard.personal');
        }

        // Rango de fechas: válido, en orden y de como máximo un año
        $parseFecha = function ($valor, Carbon $defecto) {
            try {
                return $valor ? Carbon::parse($valor) : $defecto;
            } catch (\Throwable $e) {
                return $defecto;
            }
        };
        $start = $parseFecha($request->input('startDate'), now()->subDays(6))->startOfDay();
        $end = $parseFecha($request->input('endDate'), now())->endOfDay();
        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }
        if ($end->gt(now()->endOfDay())) {
            $end = now()->endOfDay();
        }
        if ($start->diffInDays($end) > 366) {
            $start = $end->copy()->subDays(366)->startOfDay();
        }
        $startDate = $start->format('Y-m-d');
        $endDate = $end->format('Y-m-d');
        $today = Carbon::today();

        $totalPeliculas = Pelicula::count();
        $totalAlquileres = Alquiler::count();
        $totalSalas = Sala::count();
        // Ocupada = con un servicio en curso (el campo estado de la sala puede quedar desfasado)
        $salasOcupadas = Sala::whereHas('alquileres', fn ($q) => $q->where('estado', 'pendiente'))->count();
        $salasEnMantenimiento = Sala::where('estado', 'mantenimiento')->count();
        $salasDisponibles = max(0, $totalSalas - $salasOcupadas - $salasEnMantenimiento);
        // Avisar solo cuando realmente queda poca capacidad (antes: siempre que hubiera menos de 5 libres)
        $alertaSalas = $totalSalas > 0 && ($salasDisponibles === 0 || $salasDisponibles / $totalSalas < 0.25);

        // Servicios cobrados: se usa EXISTS para no duplicar el precio si un servicio tiene más de un cobro
        $serviciosCobrados = fn () => Alquiler::query()->whereExists(
            fn ($q) => $q->select(DB::raw(1))->from('cobros')->whereColumn('cobros.alquiler_id', 'alquileres.id')
        );

        // El rendimiento del dashboard se imputa al día en que se prestó/registró
        // el servicio. La fecha de cobro se conserva para caja y auditoría.
        $ingresosPorDia = $serviciosCobrados()
            ->selectRaw('DATE(created_at) as fecha, COALESCE(SUM(precio), 0) as total')
            ->whereBetween('created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->groupBy('fecha')
            ->orderBy('fecha', 'ASC')
            ->toBase()
            ->get();

        $period = [];
        for ($date = $start->copy()->startOfDay(); $date->lte($end->copy()->startOfDay()); $date->addDay()) {
            $period[] = $date->format('Y-m-d');
        }

        $mapIngresos = $ingresosPorDia->pluck('total', 'fecha')->toArray();
        $fechas = [];
        $montos = [];
        foreach ($period as $day) {
            $fechas[] = $day;
            $montos[] = isset($mapIngresos[$day]) ? (float) $mapIngresos[$day] : 0.0;
        }

        $ventasProductosPorDia = Venta::selectRaw('DATE(created_at) as fecha, COALESCE(SUM(total),0) as total')
            ->where('estado', 'pagado')
            ->whereBetween('created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->groupBy('fecha')
            ->orderBy('fecha', 'ASC')
            ->get();

        $mapVentasProductos = $ventasProductosPorDia->pluck('total', 'fecha')->toArray();
        $fechasProductos = [];
        $montosProductos = [];
        foreach ($period as $day) {
            $fechasProductos[] = $day;
            $montosProductos[] = isset($mapVentasProductos[$day]) ? (float) $mapVentasProductos[$day] : 0.0;
        }

        $topPeliculas = DB::table('alquileres')
            ->join('peliculas', 'alquileres.pelicula_id', '=', 'peliculas.id')
            ->select('peliculas.titulo as nombre', DB::raw('COUNT(alquileres.id) as total'))
            ->whereBetween('alquileres.created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->groupBy('peliculas.id', 'peliculas.titulo')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $ultimosCobros = DB::table('cobros')
            ->join('alquileres', 'cobros.alquiler_id', '=', 'alquileres.id')
            ->join('peliculas', 'alquileres.pelicula_id', '=', 'peliculas.id')
            ->select('cobros.fecha_cobro', 'peliculas.titulo', 'cobros.monto', 'alquileres.cliente', 'alquileres.id as alquiler_id')
            ->whereBetween('cobros.fecha_cobro', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->orderByDesc('cobros.fecha_cobro')
            ->limit(6)
            ->get();

        $ingresosDiariosPeliculas = (float) $serviciosCobrados()->whereDate('created_at', $today)->sum('precio');
        $ingresosDiariosProductos = (float) Venta::where('estado', 'pagado')->whereDate('created_at', $today)->sum('total');

        $ventasAlquiler = (float) $serviciosCobrados()
            ->whereBetween('created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->sum('precio');

        $ventasProductos = (float) Venta::where('estado', 'pagado')
            ->whereBetween('created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->sum('total');

        $ventasTotales = $ventasAlquiler + $ventasProductos;
        $ingresosTotalesHoy = $ingresosDiariosPeliculas + $ingresosDiariosProductos;

        // Comparaciones: hoy vs. ayer y periodo vs. periodo anterior de igual duración
        $ayer = $today->copy()->subDay();
        $ingresosAyer = (float) $serviciosCobrados()->whereDate('created_at', $ayer)->sum('precio')
            + (float) Venta::where('estado', 'pagado')->whereDate('created_at', $ayer)->sum('total');
        $diasPeriodo = $start->diffInDays($end) + 1;
        $prevStart = $start->copy()->subDays((int) $diasPeriodo);
        $prevEnd = $start->copy()->subSecond();
        $ventasPeriodoAnterior = (float) $serviciosCobrados()->whereBetween('created_at', [$prevStart, $prevEnd])->sum('precio')
            + (float) Venta::where('estado', 'pagado')->whereBetween('created_at', [$prevStart, $prevEnd])->sum('total');
        $variacion = fn (float $actual, float $anterior) => $anterior > 0 ? round(($actual - $anterior) / $anterior * 100) : null;
        $comparativas = [
            'hoy_vs_ayer' => $variacion($ingresosTotalesHoy, $ingresosAyer),
            'ingresos_ayer' => $ingresosAyer,
            'periodo_vs_anterior' => $variacion($ventasTotales, $ventasPeriodoAnterior),
            'periodo_anterior' => $ventasPeriodoAnterior,
            'dias' => (int) $diasPeriodo,
        ];

        // Operación en este momento
        $serviciosEnCurso = Alquiler::where('estado', 'pendiente')->count();
        $serviciosHoy = Alquiler::whereDate('created_at', $today)->where('estado', '!=', 'cancelado')->count();
        $porCobrar = [
            'servicios' => (float) Alquiler::where('estado', 'pendiente')->where('is_cumple', false)->sum('precio'),
            'ventas' => (float) Venta::where('estado', 'pendiente')->sum('total'),
            'ventas_count' => Venta::where('estado', 'pendiente')->count(),
        ];
        $porCobrar['total'] = $porCobrar['servicios'] + $porCobrar['ventas'];
        $roleNames = auth()->user()->getRoleNames()->all();
        $roleSummary = [
            'principal' => RoleCatalog::displayRoleName(RoleCatalog::primaryRoleNameFor($roleNames) ?? 'personal'),
            'extra' => RoleCatalog::extraRoleNamesFor($roleNames),
            'permisos' => auth()->user()->getAllPermissions()->pluck('name')->unique()->count(),
        ];
        $quickActions = $this->buildQuickActions();
        $stockBajoCount = Producto::where('stock', '<', 5)->count();
        $productosVencidos = Producto::whereDate('fecha_vencimiento', '<', $today)->where('stock', '>', 0)->count();
        $cajaAbierta = Caja::abierta()->exists();
        $usuariosBloqueados = User::bloqueados()->count();
        $fallidos24h = AccessLog::where('event', 'login.failed')
            ->where('happened_at', '>=', now('America/Lima')->subDay()->toDateTimeString())
            ->count();
        $totalClientes = Cliente::count();
        $cumpleHoyClientes = Cliente::whereMonth('fecha_nacimiento', now('America/Lima')->month)
            ->whereDay('fecha_nacimiento', now('America/Lima')->day)
            ->count();
        $clientesFrecuentes = Cliente::withCount('alquileres')
            ->whereHas('alquileres')
            ->orderByDesc('alquileres_count')
            ->limit(5)
            ->get();
        $clientesInactivos = Cliente::query()
            ->whereDoesntHave('alquileres', function ($query) {
                $query->where('created_at', '>=', now('America/Lima')->subDays(60));
            })
            ->count();
        // Ingresos del periodo por método de pago (servicios y productos juntos)
        $rangoTexto = [$start->toDateTimeString(), $end->toDateTimeString()];
        $porMetodo = collect();
        $serviciosCobrados()->whereBetween('created_at', $rangoTexto)
            ->selectRaw("COALESCE(NULLIF(metodo_pago, ''), 'sin_registrar') as metodo, SUM(precio) as total")
            ->groupBy('metodo')->toBase()->get()
            ->each(function ($fila) use ($porMetodo) { $porMetodo[$fila->metodo] = ($porMetodo[$fila->metodo] ?? 0) + (float) $fila->total; });
        Venta::query()->where('ventas.estado', 'pagado')->whereBetween('ventas.created_at', $rangoTexto)
            ->leftJoin('alquileres', 'alquileres.id', '=', 'ventas.alquiler_id')
            ->selectRaw("COALESCE(NULLIF(ventas.metodo_pago, ''), NULLIF(alquileres.metodo_pago, ''), 'sin_registrar') as metodo, SUM(ventas.total) as total")
            ->groupBy('metodo')->toBase()->get()
            ->each(function ($fila) use ($porMetodo) { $porMetodo[$fila->metodo] = ($porMetodo[$fila->metodo] ?? 0) + (float) $fila->total; });
        $nombresMetodo = ReporteController::METODOS + ['sin_registrar' => 'Sin registrar'];
        $ingresosPorMetodo = $porMetodo->filter(fn ($total) => $total > 0)->sortDesc()
            ->map(fn ($total, $clave) => ['metodo' => $nombresMetodo[$clave] ?? ucfirst((string) $clave), 'total' => round($total, 2)])
            ->values();

        // Servicios atendidos por día (sin cancelados) y operaciones cobradas para el ticket promedio
        $mapServiciosDia = Alquiler::query()->where('estado', '!=', 'cancelado')->whereBetween('created_at', $rangoTexto)
            ->selectRaw('DATE(created_at) as fecha, COUNT(*) as total')->groupBy('fecha')->toBase()->get()
            ->pluck('total', 'fecha')->toArray();
        $serviciosPorDia = array_map(fn ($dia) => (int) ($mapServiciosDia[$dia] ?? 0), $period);
        $operacionesPeriodo = $serviciosCobrados()->whereBetween('created_at', $rangoTexto)->count()
            + Venta::where('estado', 'pagado')->whereBetween('created_at', $rangoTexto)->count();
        $ticketPromedio = $operacionesPeriodo > 0 ? $ventasTotales / $operacionesPeriodo : 0;

        // Embudo de clientes: registrados → vinieron en 60 días → volvieron (2 o más visitas)
        $embudoClientes = [
            ['etiqueta' => 'Registrados', 'valor' => $totalClientes],
            ['etiqueta' => 'Vinieron en 60 días', 'valor' => max(0, $totalClientes - $clientesInactivos)],
            ['etiqueta' => 'Volvieron (2+ visitas)', 'valor' => Cliente::has('alquileres', '>=', 2)->count()],
            ['etiqueta' => 'Frecuentes (5+ visitas)', 'valor' => Cliente::has('alquileres', '>=', 5)->count()],
        ];

        $operationalHighlights = [
            [
                'label' => 'Caja actual',
                'value' => $cajaAbierta ? 'Abierta' : 'Cerrada',
                'detail' => $cajaAbierta ? 'Hay turno operativo activo.' : 'No hay caja abierta: no se puede vender ni cobrar.',
                'tone' => $cajaAbierta ? 'success' : 'warning',
                'icon' => 'fas fa-cash-register',
                'url' => route($cajaAbierta ? 'caja.cierre' : 'caja.apertura'),
            ],
            [
                'label' => 'Ventas por cobrar',
                'value' => $porCobrar['ventas_count'],
                'detail' => 'S/ ' . number_format($porCobrar['ventas'], 2) . ' en productos pendientes.',
                'tone' => $porCobrar['ventas_count'] > 0 ? 'warning' : 'success',
                'icon' => 'fas fa-hand-holding-usd',
                'url' => route('ventas.index'),
            ],
            [
                'label' => 'Stock bajo',
                'value' => $stockBajoCount,
                'detail' => $productosVencidos > 0 ? "{$productosVencidos} producto(s) vencido(s) con stock." : 'Productos por debajo del umbral de reposición.',
                'tone' => $stockBajoCount > 0 || $productosVencidos > 0 ? 'danger' : 'success',
                'icon' => 'fas fa-box-open',
                'url' => route('productos.index', $productosVencidos > 0 ? ['vencimiento' => 'vencidos'] : ['stock' => 'bajo']),
            ],
            [
                'label' => 'Usuarios bloqueados',
                'value' => $usuariosBloqueados,
                'detail' => $fallidos24h > 0 ? "{$fallidos24h} intento(s) fallido(s) en 24 h." : 'Sin intentos fallidos en 24 h.',
                'tone' => $usuariosBloqueados > 0 ? 'warning' : ($fallidos24h > 0 ? 'info' : 'success'),
                'icon' => 'fas fa-user-lock',
                'url' => route('usuarios.index', ['filtro' => 'bloqueados']),
            ],
        ];
        $customerHighlights = [
            [
                'label' => 'Clientes registrados',
                'value' => $totalClientes,
                'detail' => 'Base local lista para reutilizar DNI y datos.',
            ],
            [
                'label' => 'Cumpleaños hoy',
                'value' => $cumpleHoyClientes,
                'detail' => 'Clientes con posible cortesia o promo del dia.',
            ],
            [
                'label' => 'Inactivos 60 dias',
                'value' => $clientesInactivos,
                'detail' => 'Oportunidad para campañas o seguimiento.',
            ],
        ];

        return view('dashboard', compact(
            'totalPeliculas',
            'totalAlquileres',
            'totalSalas',
            'salasDisponibles',
            'alertaSalas',
            'salasEnMantenimiento',
            'serviciosEnCurso',
            'serviciosHoy',
            'porCobrar',
            'comparativas',
            'fechas',
            'montos',
            'topPeliculas',
            'ultimosCobros',
            'startDate',
            'endDate',
            'ventasAlquiler',
            'ventasProductos',
            'ventasTotales',
            'ingresosDiariosPeliculas',
            'ingresosDiariosProductos',
            'ingresosTotalesHoy',
            'fechasProductos',
            'montosProductos',
            'roleSummary',
            'quickActions',
            'operationalHighlights',
            'customerHighlights',
            'clientesFrecuentes',
            'salasOcupadas',
            'ingresosPorMetodo',
            'serviciosPorDia',
            'operacionesPeriodo',
            'ticketPromedio',
            'embudoClientes'
        ));
    }

    private function buildQuickActions(): array
    {
        $actions = [];

        if ($this->userCan('services.create')) {
            $actions[] = [
                'label' => 'Nuevo servicio',
                'url' => route('alquileres.create'),
                'icon' => 'fas fa-concierge-bell',
                'tone' => 'teal',
            ];
        }

        if ($this->userCan('sales.create')) {
            $actions[] = [
                'label' => 'Venta en mostrador',
                'url' => route('ventas.crear'),
                'icon' => 'fas fa-shopping-basket',
                'tone' => 'green',
            ];
        }

        if ($this->userCan('cash.open') || $this->userCan('cash.view')) {
            $actions[] = [
                'label' => 'Caja',
                'url' => route('caja.apertura'),
                'icon' => 'fas fa-cash-register',
                'tone' => 'orange',
            ];
        }

        if ($this->userCan('clients.view')) {
            $actions[] = [
                'label' => 'Clientes',
                'url' => route('clientes.index'),
                'icon' => 'fas fa-address-book',
                'tone' => 'indigo',
            ];
        }

        if ($this->userCan('reports.view')) {
            $actions[] = [
                'label' => 'Reporte diario',
                'url' => route('caja.reporte-diario'),
                'icon' => 'fas fa-file-invoice-dollar',
                'tone' => 'teal',
            ];
        }

        $actions[] = [
            'label' => 'Buscador global',
            'url' => route('global-search.index'),
            'icon' => 'fas fa-search',
            'tone' => 'slate',
        ];

        return $actions;
    }

    public function ingresosDiarios(Request $request)
    {
        abort_unless($this->userCanAny(['reports.view']), 403);

        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');

        if (! $startDate || ! $endDate) {
            return response()->json(['success' => false, 'message' => 'Fechas no validas'], 400);
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        // El reporte diario sigue la fecha del servicio, no el momento del cobro.
        $rows = DB::table('cobros')
            ->join('alquileres', 'cobros.alquiler_id', '=', 'alquileres.id')
            ->select(DB::raw('DATE(alquileres.created_at) as fecha'), DB::raw('COALESCE(SUM(alquileres.precio),0) as total'))
            ->whereBetween('alquileres.created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->groupBy('fecha')
            ->orderBy('fecha', 'ASC')
            ->get();

        $period = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $period[] = $date->format('Y-m-d');
        }

        $map = $rows->pluck('total', 'fecha')->toArray();
        $fechas = [];
        $montos = [];
        foreach ($period as $day) {
            $fechas[] = $day;
            $montos[] = isset($map[$day]) ? (float) $map[$day] : 0.0;
        }

        return response()->json(['success' => true, 'fechas' => $fechas, 'montos' => $montos]);
    }

    public function ingresosProductos(Request $request)
    {
        abort_unless($this->userCanAny(['reports.view']), 403);

        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');

        if (! $startDate || ! $endDate) {
            return response()->json(['success' => false, 'message' => 'Fechas no validas'], 400);
        }

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $rows = Venta::select(DB::raw('DATE(created_at) as fecha'), DB::raw('COALESCE(SUM(total),0) as total'))
            ->where('estado', 'pagado')
            ->whereBetween('created_at', [$start->toDateTimeString(), $end->toDateTimeString()])
            ->groupBy('fecha')
            ->orderBy('fecha', 'ASC')
            ->get();

        $period = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $period[] = $date->format('Y-m-d');
        }

        $map = $rows->pluck('total', 'fecha')->toArray();
        $fechas = [];
        $montos = [];
        foreach ($period as $day) {
            $fechas[] = $day;
            $montos[] = isset($map[$day]) ? (float) $map[$day] : 0.0;
        }

        return response()->json(['success' => true, 'fechas' => $fechas, 'montos' => $montos]);
    }

    public function ingresosDiariosPeliculas()
    {
        abort_unless($this->userCanAny(['reports.view']), 403);

        $today = Carbon::today();

        $totalHoy = DB::table('cobros')
            ->join('alquileres', 'cobros.alquiler_id', '=', 'alquileres.id')
            ->whereDate('alquileres.created_at', $today)
            ->sum('alquileres.precio');

        return response()->json([
            'success' => true,
            'fecha' => $today->toDateString(),
            'totalPeliculasHoy' => (float) $totalHoy,
        ]);
    }

    public function ingresosDiariosProductos()
    {
        abort_unless($this->userCanAny(['reports.view']), 403);

        $today = Carbon::today();
        $totalHoy = Venta::where('estado', 'pagado')
            ->whereDate('created_at', $today)
            ->sum('total');

        return response()->json([
            'success' => true,
            'fecha' => $today->toDateString(),
            'totalProductosHoy' => (float) $totalHoy,
        ]);
    }

    public function getCobros()
    {
        abort_unless($this->userCanAny(['reports.view']), 403);

        $ultimosCobros = DB::table('cobros')
            ->join('alquileres', 'cobros.alquiler_id', '=', 'alquileres.id')
            ->join('peliculas', 'alquileres.pelicula_id', '=', 'peliculas.id')
            ->select('cobros.fecha_cobro', 'peliculas.titulo', 'cobros.monto')
            ->orderByDesc('cobros.fecha_cobro')
            ->limit(3)
            ->get();

        return response()->json(['success' => true, 'data' => $ultimosCobros]);
    }
}

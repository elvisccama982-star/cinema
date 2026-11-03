<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\Alquiler;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Pelicula;
use App\Models\Producto;
use App\Models\Venta;
use App\Support\RoleCatalog;

class DashboardPersonalController extends Controller
{
    private const STOCK_BAJO = 5;

    public function index()
    {
        $this->requireAnyPermission(['services.view', 'sales.view', 'products.view', 'movies.view']);

        $user = auth()->user();
        $ahora = now('America/Lima');
        $inicioDia = $ahora->copy()->startOfDay()->toDateTimeString();

        $totalPeliculas = Pelicula::count();
        $totalProductos = Producto::count();
        $totalClientes = Cliente::count();
        $serviciosPendientes = Alquiler::enCurso()->count();
        $ventasPendientes = Venta::where('estado', 'pendiente')->count();
        $stockBajo = Producto::where('stock', '<', self::STOCK_BAJO)->where('stock', '>', 0)->count();
        $agotados = Producto::where('stock', '<=', 0)->count();
        $cajaAbierta = Caja::with('usuarioApertura')->abiertaParaUsuario()->latest('fecha_apertura')->first();
        $cumpleHoyClientes = Cliente::whereMonth('fecha_nacimiento', $ahora->month)
            ->whereDay('fecha_nacimiento', $ahora->day)
            ->count();
        $fallidos24h = AccessLog::where('event', 'login.failed')
            ->where('happened_at', '>=', $ahora->copy()->subDay()->toDateTimeString())
            ->count();

        // Lo que el usuario registró hoy.
        $misVentasHoy = Venta::where('user_id', $user->id)->where('created_at', '>=', $inicioDia);
        $misServiciosHoy = Alquiler::where('user_id', $user->id)->where('created_at', '>=', $inicioDia);
        $hoy = [
            'ventas' => (clone $misVentasHoy)->count(),
            'ventas_monto' => (float) (clone $misVentasHoy)->where('estado', 'pagado')->sum('total'),
            'servicios' => (clone $misServiciosHoy)->count(),
            'servicios_monto' => (float) (clone $misServiciosHoy)->where('estado', 'pagado')->sum('precio'),
        ];
        $hoy['monto'] = $hoy['ventas_monto'] + $hoy['servicios_monto'];

        $actividad = $this->actividadReciente($user->id);

        $roleNames = $user->getRoleNames()->all();
        $roleSummary = [
            'principal' => RoleCatalog::displayRoleName(RoleCatalog::primaryRoleNameFor($roleNames) ?? 'personal'),
            'extra' => RoleCatalog::extraRoleNamesFor($roleNames),
        ];

        $hora = (int) $ahora->format('G');
        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

        $quickActions = [];

        if ($this->userCan('services.create')) {
            $quickActions[] = ['label' => 'Registrar servicio', 'hint' => 'Sala, película y cliente', 'url' => route('alquileres.create'), 'icon' => 'fas fa-concierge-bell', 'tone' => 'primary'];
        }

        if ($this->userCan('sales.create')) {
            $quickActions[] = ['label' => 'Venta rápida', 'hint' => 'Punto de venta', 'url' => route('ventas.crear'), 'icon' => 'fas fa-shopping-cart', 'tone' => 'success'];
        }

        if ($this->userCan('cash.open') || $this->userCan('cash.view')) {
            $quickActions[] = $cajaAbierta && $this->userCan('cash.close')
                ? ['label' => 'Cerrar caja', 'hint' => 'Arqueo y cierre del turno', 'url' => route('caja.cierre'), 'icon' => 'fas fa-cash-register', 'tone' => 'warning']
                : ['label' => 'Caja', 'hint' => $cajaAbierta ? 'Turno en curso' : 'Aperturar turno', 'url' => route('caja.apertura'), 'icon' => 'fas fa-cash-register', 'tone' => 'warning'];
        }

        if ($this->userCan('clients.view')) {
            $quickActions[] = ['label' => 'Clientes', 'hint' => 'Buscar o registrar', 'url' => route('clientes.index'), 'icon' => 'fas fa-address-book', 'tone' => 'info'];
        }

        if ($this->userCan('services.view')) {
            $quickActions[] = ['label' => 'Servicios', 'hint' => 'Salas en uso y cobros', 'url' => route('alquileres.index'), 'icon' => 'fas fa-film', 'tone' => 'primary'];
        }

        $quickActions[] = ['label' => 'Buscador global', 'hint' => 'Clientes, ventas, películas', 'url' => route('global-search.index'), 'icon' => 'fas fa-search', 'tone' => 'muted'];

        // Pendientes ordenados por urgencia; solo se muestran los que aplican al usuario.
        $pendientes = [];

        if (! $cajaAbierta && $this->userCan('cash.open')) {
            $pendientes[] = ['tone' => 'danger', 'icon' => 'fas fa-lock', 'title' => 'Tu caja está cerrada', 'text' => 'Apertura tu turno para poder vender y cobrar.', 'url' => route('caja.apertura'), 'cta' => 'Aperturar'];
        }

        if ($serviciosPendientes > 0 && $this->userCan('services.view')) {
            $pendientes[] = ['tone' => 'warning', 'icon' => 'fas fa-hourglass-half', 'title' => $serviciosPendientes . ' ' . ($serviciosPendientes === 1 ? 'servicio por cobrar' : 'servicios por cobrar'), 'text' => 'Hay salas activas esperando cierre.', 'url' => route('alquileres.index'), 'cta' => 'Ver servicios'];
        }

        if ($ventasPendientes > 0 && $this->userCan('sales.view')) {
            $pendientes[] = ['tone' => 'warning', 'icon' => 'fas fa-receipt', 'title' => $ventasPendientes . ' ' . ($ventasPendientes === 1 ? 'venta pendiente' : 'ventas pendientes'), 'text' => 'Ventas registradas sin cobro completo.', 'url' => route('ventas.index'), 'cta' => 'Ver ventas'];
        }

        if (($stockBajo > 0 || $agotados > 0) && $this->userCan('products.view')) {
            $partes = array_filter([
                $agotados > 0 ? $agotados . ' ' . ($agotados === 1 ? 'agotado' : 'agotados') : null,
                $stockBajo > 0 ? $stockBajo . ' con stock bajo' : null,
            ]);
            $pendientes[] = ['tone' => $agotados > 0 ? 'danger' : 'info', 'icon' => 'fas fa-box-open', 'title' => 'Inventario: ' . implode(' · ', $partes), 'text' => 'Revisa y repón antes de que falten en venta.', 'url' => route('productos.index', ['stock' => $agotados > 0 ? 'agotado' : 'bajo']), 'cta' => 'Ver productos'];
        }

        if ($cumpleHoyClientes > 0 && $this->userCan('clients.view')) {
            $pendientes[] = ['tone' => 'success', 'icon' => 'fas fa-birthday-cake', 'title' => $cumpleHoyClientes . ' ' . ($cumpleHoyClientes === 1 ? 'cliente cumple' : 'clientes cumplen') . ' años hoy', 'text' => 'Buen momento para ofrecer una promoción.', 'url' => route('clientes.index', ['cumple' => 'hoy']), 'cta' => 'Ver clientes'];
        }

        if ($fallidos24h > 0 && $this->userCan('audit.view')) {
            $pendientes[] = ['tone' => 'info', 'icon' => 'fas fa-shield-alt', 'title' => $fallidos24h . ' ' . ($fallidos24h === 1 ? 'intento fallido' : 'intentos fallidos') . ' de acceso', 'text' => 'Registrados en las últimas 24 horas.', 'url' => route('access-logs.index'), 'cta' => 'Revisar'];
        }

        return view('acceso.dashboardper', compact(
            'user',
            'saludo',
            'ahora',
            'totalPeliculas',
            'totalProductos',
            'totalClientes',
            'serviciosPendientes',
            'ventasPendientes',
            'stockBajo',
            'agotados',
            'cumpleHoyClientes',
            'cajaAbierta',
            'hoy',
            'actividad',
            'pendientes',
            'roleSummary',
            'quickActions'
        ));
    }

    /**
     * Últimos movimientos registrados por el usuario (ventas y servicios), del más reciente al más antiguo.
     */
    private function actividadReciente(int $userId)
    {
        $ventas = $this->userCan('sales.view')
            ? Venta::where('user_id', $userId)->latest('id')->limit(6)->get()->map(fn (Venta $venta) => [
                'tipo' => 'Venta',
                'icon' => 'fas fa-shopping-cart',
                'detalle' => 'Venta #' . $venta->id,
                'monto' => (float) $venta->total,
                'estado' => $venta->estado,
                'fecha' => $venta->created_at,
                'url' => route('ventas.show', $venta),
            ])
            : collect();

        $servicios = $this->userCan('services.view')
            ? Alquiler::with(['pelicula:id,titulo', 'sala:id,nombre'])->where('user_id', $userId)->latest('id')->limit(6)->get()->map(fn (Alquiler $alquiler) => [
                'tipo' => 'Servicio',
                'icon' => 'fas fa-film',
                'detalle' => trim(($alquiler->pelicula->titulo ?? 'Servicio #' . $alquiler->id) . ($alquiler->sala ? ' · ' . $alquiler->sala->nombre : '')),
                'monto' => (float) $alquiler->precio,
                'estado' => $alquiler->estado,
                'fecha' => $alquiler->created_at,
                'url' => route('alquileres.show', $alquiler),
            ])
            : collect();

        return $ventas->concat($servicios)->sortByDesc('fecha')->take(6)->values();
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\OperationalAlertsMail;
use App\Models\Alquiler;
use App\Models\AuditLog;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\MailDelivery;
use App\Support\MailConfigurationGuard;
use App\Support\PdfBranding;
use App\Support\RangoFechas;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Support\ExcelConDiseno;

class SupervisionController extends Controller
{
    public const LOW_STOCK_THRESHOLD = 5;

    public const EXPIRY_SOON_DAYS = 10;

    public const CASH_OPEN_HOURS_THRESHOLD = 8;

    private const HIGH_PERMISSION_THRESHOLD = 12;

    private const INACTIVE_DAYS_THRESHOLD = 30;

    public function panel()
    {
        $this->requireAnyPermission(['supervision.view']);

        return view('supervision.panel', $this->datosPanel());
    }

    /** Cajas abiertas, ingresos de hoy, servicios en curso y alertas; los usan la web y la app. */
    protected function datosPanel(): array
    {
        $now = now('America/Lima');
        $today = $now->copy()->startOfDay();
        $rangoHoy = [$today->toDateTimeString(), $now->toDateTimeString()];

        // Cada usuario abre su propia caja: se muestran todas, cada una con sus propios ingresos.
        $cajaController = app(CajaController::class);
        $cajasAbiertas = Caja::with('usuarioApertura')
            ->abierta()
            ->oldest('fecha_apertura')
            ->get()
            ->map(function (Caja $caja) use ($cajaController, $now) {
                $resumen = $cajaController->resumenEnVivo($caja);
                $horas = (int) $resumen['desde']->diffInHours($now);

                return (object) [
                    'caja' => $caja,
                    'resumen' => $resumen,
                    'duracion' => $this->duracionEnHoras($horas),
                    'extendida' => $horas >= self::CASH_OPEN_HOURS_THRESHOLD,
                ];
            });

        // Mismo criterio que el cierre de caja: lo cobrado neto de vuelto, más las ventas
        // directas. Las ventas cargadas a un servicio ya están dentro de su cobro.
        $cobrosHoy = Cobro::whereBetween('fecha_cobro', $rangoHoy);
        $ventasHoy = Venta::whereNull('alquiler_id')->where('estado', 'pagado')->whereBetween('updated_at', $rangoHoy);
        $cobrosHoyMonto = (float) (clone $cobrosHoy)
            ->selectRaw('COALESCE(SUM(monto - COALESCE(vuelto, 0)), 0) as total')
            ->value('total');

        $serviciosActivos = Alquiler::with(['pelicula', 'sala', 'registradoPor'])
            ->where('estado', 'pendiente')
            ->latest()
            ->take(8)
            ->get();

        $alertas = $this->buildOperationalAlerts();
        $resumenAlertas = $this->buildAlertSummary($alertas);

        $alertasDestacadas = [
            [
                'titulo' => 'Productos vencidos',
                'cantidad' => $resumenAlertas['vencidos'],
                'descripcion' => 'Retíralos de la venta.',
                'color' => 'red',
                'icono' => 'bi-x-octagon-fill',
                'ancla' => '#al-vencidos',
            ],
            [
                'titulo' => 'Cajas extendidas',
                'cantidad' => $resumenAlertas['caja_extensa'],
                'descripcion' => 'Abiertas ' . self::CASH_OPEN_HOURS_THRESHOLD . ' horas o más.',
                'color' => 'indigo',
                'icono' => 'bi-clock-history',
                'ancla' => '#al-caja',
            ],
            [
                'titulo' => 'Stock bajo',
                'cantidad' => $resumenAlertas['stock_bajo'],
                'descripcion' => 'Menos de ' . self::LOW_STOCK_THRESHOLD . ' unidades.',
                'color' => 'orange',
                'icono' => 'bi-box-seam-fill',
                'ancla' => '#al-stock',
            ],
            [
                'titulo' => 'Por vencer',
                'cantidad' => $resumenAlertas['por_vencer'],
                'descripcion' => 'En los próximos ' . self::EXPIRY_SOON_DAYS . ' días.',
                'color' => 'yellow',
                'icono' => 'bi-hourglass-split',
                'ancla' => '#al-vencer',
            ],
            [
                'titulo' => 'Permisos altos',
                'cantidad' => $resumenAlertas['permisos_altos'],
                'descripcion' => 'Cuentas con acceso elevado.',
                'color' => 'purple',
                'icono' => 'bi-shield-fill-exclamation',
                'ancla' => '#al-permisos',
            ],
            [
                'titulo' => 'Usuarios inactivos',
                'cantidad' => $resumenAlertas['inactivos'],
                'descripcion' => 'Más de ' . self::INACTIVE_DAYS_THRESHOLD . ' días sin ingresar.',
                'color' => 'gray',
                'icono' => 'bi-person-fill-slash',
                'ancla' => '#al-inactivos',
            ],
        ];

        return [
            'cajasAbiertas' => $cajasAbiertas,
            'ingresosHoy' => $cobrosHoyMonto + (float) (clone $ventasHoy)->sum('total'),
            'cobrosHoyCantidad' => (clone $cobrosHoy)->count(),
            'ventasHoyCantidad' => (clone $ventasHoy)->count(),
            'serviciosActivos' => $serviciosActivos,
            'serviciosActivosCantidad' => Alquiler::where('estado', 'pendiente')->count(),
            'alertasDestacadas' => $alertasDestacadas,
            // Las mismas que cuenta el aviso del menú lateral
            'alertasActivas' => $resumenAlertas['vencidos'] + $resumenAlertas['caja_extensa'] + $resumenAlertas['stock_bajo'] + $resumenAlertas['por_vencer'],
            'actividadReciente' => auth()->user()?->can('audit.view')
                ? AuditLog::with('actor')->latest()->take(7)->get()
                : collect(),
        ];
    }

    public function alertas()
    {
        $this->requireAnyPermission(['supervision.view']);

        $alertas = $this->buildOperationalAlerts();
        $resumen = $this->buildAlertSummary($alertas);

        return view('supervision.alertas', [
            'alertas' => $alertas,
            'resumen' => $resumen,
            'stockThreshold' => self::LOW_STOCK_THRESHOLD,
            'expiryDays' => self::EXPIRY_SOON_DAYS,
            'cashHoursThreshold' => self::CASH_OPEN_HOURS_THRESHOLD,
            'inactiveDays' => self::INACTIVE_DAYS_THRESHOLD,
            'highPermissionThreshold' => self::HIGH_PERMISSION_THRESHOLD,
        ]);
    }

    public function responsables(Request $request)
    {
        $this->requireAnyPermission(['reports.view', 'supervision.view']);

        return view('supervision.responsables', $this->resolveResponsablesPayload($request));
    }

    public function exportResponsablesExcel(Request $request)
    {
        $this->requireAnyPermission(['reports.view', 'supervision.view']);

        $payload = $this->resolveResponsablesPayload($request);
        $rows = collect();
        $fila = fn ($modulo, $persona, $cantidad, $monto, $detalle) => [
            'Módulo' => $modulo,
            'Responsable' => $persona->responsable,
            'Correo' => $persona->correo ?? '',
            'Cantidad' => (int) $cantidad,
            // Números reales: con texto como "1,000.00" Excel no podría sumarlos
            'Monto' => round((float) $monto, 2),
            'Detalle' => $detalle,
        ];

        foreach ($payload['ventasPorResponsable'] as $persona) {
            $rows->push($fila('Ventas', $persona, $persona->cantidad_ventas, $persona->total_vendido, 'Pagado: S/ ' . number_format((float) $persona->total_pagado, 2) . ' | Pendientes: ' . $persona->pendientes));
        }

        foreach ($payload['cobrosPorResponsable'] as $persona) {
            $rows->push($fila('Cobros', $persona, $persona->cantidad_cobros, $persona->total_cobrado, 'Vuelto entregado: S/ ' . number_format((float) $persona->vuelto_entregado, 2)));
        }

        foreach ($payload['serviciosPorResponsable'] as $persona) {
            $rows->push($fila('Servicios', $persona, $persona->cantidad_servicios, $persona->total_servicios, 'Cortesías: ' . $persona->servicios_cortesia . ' | Cancelados: ' . $persona->servicios_cancelados));
        }

        foreach ($payload['cajaPorResponsable'] as $persona) {
            $rows->push($fila('Caja', $persona, $persona->aperturas + $persona->cierres, $persona->total_ingresos, 'Aperturas: ' . $persona->aperturas . ' | Cierres: ' . $persona->cierres . ' | Diferencia: S/ ' . number_format((float) $persona->diferencia_total, 2)));
        }

        return ExcelConDiseno::desdeFilas('Responsables por módulo', null, $rows, [
            'Cantidad' => ['tipo' => 'entero', 'total' => true],
            'Monto' => 'soles',
        ])->descargar('responsables_' . now('America/Lima')->format('Ymd_His') . '.xlsx');
    }

    public function exportResponsablesPdf(Request $request)
    {
        $this->requireAnyPermission(['reports.view', 'supervision.view']);

        $payload = $this->resolveResponsablesPayload($request);
        $filtros = $payload['filtros'];
        $periodo = $filtros['desde'] || $filtros['hasta']
            ? 'Del ' . ($filtros['desde']?->format('d/m/Y') ?? 'inicio') . ' al ' . ($filtros['hasta']?->format('d/m/Y') ?? 'hoy')
            : 'Todo el historial';
        $persona = $payload['usuarioSeleccionado'] ? ' · ' . $payload['usuarioSeleccionado']->name : '';

        $branding = PdfBranding::report('Reporte por responsable', $periodo . $persona, [
            ['label' => 'Cobrado por servicios', 'value' => 'S/ ' . number_format((float) $payload['resumen']['cobros_monto'], 2)],
            ['label' => 'Ventas pagadas', 'value' => 'S/ ' . number_format((float) $payload['resumen']['ventas_pagado'], 2)],
            ['label' => 'Servicios', 'value' => (string) $payload['resumen']['servicios_cantidad']],
            ['label' => 'Diferencia en cierres', 'value' => 'S/ ' . number_format((float) $payload['resumen']['diferencia_caja'], 2)],
        ]);

        $pdf = Pdf::loadView('supervision.responsables-pdf', $payload + ['branding' => $branding])->setPaper('a4', 'landscape');

        return $pdf->stream('responsables_' . now('America/Lima')->format('Ymd_His') . '.pdf');
    }

    public function enviarResumenAlertas(Request $request)
    {
        $this->requireAnyPermission(['supervision.view']);

        $validated = $request->validate([
            'destinatario' => 'required|email',
            'codigo_admin' => 'required|string',
            'observacion' => 'nullable|string|min:8|max:255',
        ], [], [
            'destinatario' => 'correo de destino',
            'codigo_admin' => 'código admin',
            'observacion' => 'nota',
        ]);

        // El formulario vuelve abierto y con lo escrito, salvo el código
        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return back()->withInput($request->except('codigo_admin'))->with('error', AdminCodeGuard::errorMessage());
        }

        if ($error = MailConfigurationGuard::errorMessage()) {
            return back()->withInput($request->except('codigo_admin'))->with('error', $error);
        }

        $alertas = $this->buildOperationalAlerts();
        $resumen = $this->buildAlertSummary($alertas);

        try {
            MailDelivery::send(
                $validated['destinatario'],
                new OperationalAlertsMail(
                    $resumen,
                    $alertas,
                    $validated['observacion'] ?? null,
                    auth()->user()->name ?? 'Sistema'
                ),
                [
                    'action' => 'supervision.alerts_emailed',
                ]
            );
        } catch (\Throwable $exception) {
            return back()->withInput($request->except('codigo_admin'))->with('error', MailDelivery::motivo($exception));
        }

        AuditLogger::log(
            'supervision.alerts_emailed',
            null,
            [
                'destinatario' => $validated['destinatario'],
                'observacion' => $validated['observacion'] ?? null,
            ],
            'Envió el resumen de alertas operativas por correo.'
        );

        return back()->with('success', 'Resumen de alertas enviado correctamente a ' . $validated['destinatario'] . '.');
    }

    protected function resolveResponsablesPayload(Request $request): array
    {
        $filtros = RangoFechas::desdeRequest($request) + ['user_id' => $request->integer('user_id') ?: null];
        $userId = $filtros['user_id'];
        $consulta = array_filter([
            'desde' => $filtros['desde']?->toDateString(),
            'hasta' => $filtros['hasta']?->toDateString(),
            'rango' => $filtros['todo'] ? 'todo' : null,
            'user_id' => $userId,
        ]);

        $enPeriodo = function ($query, string $columna) use ($filtros) {
            return $query
                ->when($filtros['desde'], fn ($q, $desde) => $q->where($columna, '>=', $desde->copy()->startOfDay()->toDateTimeString()))
                ->when($filtros['hasta'], fn ($q, $hasta) => $q->where($columna, '<=', $hasta->copy()->endOfDay()->toDateTimeString()));
        };

        $usuarios = User::orderBy('name')->get(['id', 'name', 'email']);
        $usuarioSeleccionado = $userId ? $usuarios->firstWhere('id', $userId) : null;

        $ventasPorResponsable = $enPeriodo(Venta::query(), 'ventas.created_at')
            ->leftJoin('users', 'ventas.user_id', '=', 'users.id')
            ->when($userId, fn ($query) => $query->where('ventas.user_id', $userId))
            ->selectRaw("
                ventas.user_id,
                COALESCE(users.name, 'Sin registrar') as responsable,
                users.email as correo,
                COUNT(*) as cantidad_ventas,
                COALESCE(SUM(ventas.total), 0) as total_vendido,
                COALESCE(SUM(CASE WHEN ventas.estado = 'pagado' THEN ventas.total ELSE 0 END), 0) as total_pagado,
                SUM(CASE WHEN ventas.estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes
            ")
            ->groupBy('ventas.user_id', 'users.name', 'users.email')
            ->orderByDesc('total_vendido')
            ->get();

        $cobrosPorResponsable = $enPeriodo(Cobro::query(), 'cobros.fecha_cobro')
            ->leftJoin('users', 'cobros.user_id', '=', 'users.id')
            ->when($userId, fn ($query) => $query->where('cobros.user_id', $userId))
            ->selectRaw("
                cobros.user_id,
                COALESCE(users.name, 'Sin registrar') as responsable,
                users.email as correo,
                COUNT(*) as cantidad_cobros,
                COALESCE(SUM(cobros.monto - COALESCE(cobros.vuelto, 0)), 0) as total_cobrado,
                COALESCE(SUM(cobros.vuelto), 0) as vuelto_entregado
            ")
            ->groupBy('cobros.user_id', 'users.name', 'users.email')
            ->orderByDesc('total_cobrado')
            ->get();

        // Las cortesías y los cancelados se cuentan aparte: no son dinero del responsable
        $esCortesia = "(alquileres.is_cumple = 1 OR alquileres.metodo_pago = 'cumple')";
        $serviciosPorResponsable = $enPeriodo(Alquiler::query(), 'alquileres.created_at')
            ->leftJoin('users', 'alquileres.user_id', '=', 'users.id')
            ->when($userId, fn ($query) => $query->where('alquileres.user_id', $userId))
            ->selectRaw("
                alquileres.user_id,
                COALESCE(users.name, 'Sin registrar') as responsable,
                users.email as correo,
                SUM(CASE WHEN alquileres.estado <> 'cancelado' THEN 1 ELSE 0 END) as cantidad_servicios,
                COALESCE(SUM(CASE WHEN alquileres.estado <> 'cancelado' AND NOT {$esCortesia} THEN alquileres.precio ELSE 0 END), 0) as total_servicios,
                SUM(CASE WHEN alquileres.estado = 'pagado' THEN 1 ELSE 0 END) as servicios_pagados,
                SUM(CASE WHEN alquileres.estado <> 'cancelado' AND {$esCortesia} THEN 1 ELSE 0 END) as servicios_cortesia,
                SUM(CASE WHEN alquileres.estado = 'cancelado' THEN 1 ELSE 0 END) as servicios_cancelados
            ")
            ->groupBy('alquileres.user_id', 'users.name', 'users.email')
            ->orderByDesc('cantidad_servicios')
            ->get();

        $aperturasCaja = $enPeriodo(Caja::query(), 'cajas.fecha_apertura')
            ->leftJoin('users', 'cajas.user_id', '=', 'users.id')
            ->when($userId, fn ($query) => $query->where('cajas.user_id', $userId))
            ->selectRaw("
                cajas.user_id as responsable_id,
                COALESCE(users.name, 'Sin registrar') as responsable,
                users.email as correo,
                COUNT(*) as aperturas,
                COALESCE(SUM(cajas.monto_apertura), 0) as monto_apertura,
                0 as cierres,
                0 as total_ingresos,
                0 as diferencia_total
            ")
            ->groupBy('cajas.user_id', 'users.name', 'users.email')
            ->get();

        $cierresCaja = $enPeriodo(Caja::query(), 'cajas.fecha_cierre')
            ->leftJoin('users', 'cajas.closed_by', '=', 'users.id')
            ->whereNotNull('cajas.closed_by')
            ->when($userId, fn ($query) => $query->where('cajas.closed_by', $userId))
            ->selectRaw("
                cajas.closed_by as responsable_id,
                COALESCE(users.name, 'Sin registrar') as responsable,
                users.email as correo,
                0 as aperturas,
                0 as monto_apertura,
                COUNT(*) as cierres,
                COALESCE(SUM(cajas.total_ingresos), 0) as total_ingresos,
                COALESCE(SUM(cajas.diferencia), 0) as diferencia_total
            ")
            ->groupBy('cajas.closed_by', 'users.name', 'users.email')
            ->get();

        $cajaPorResponsable = $aperturasCaja
            ->concat($cierresCaja)
            ->groupBy(fn ($item) => $item->responsable_id !== null ? 'user-' . $item->responsable_id : 'sin-responsable')
            ->map(function ($items) {
                $first = $items->first();

                return (object) [
                    'responsable_id' => $first->responsable_id,
                    'responsable' => $first->responsable,
                    'correo' => $first->correo,
                    'aperturas' => $items->sum('aperturas'),
                    'cierres' => $items->sum('cierres'),
                    'monto_apertura' => $items->sum('monto_apertura'),
                    'total_ingresos' => $items->sum('total_ingresos'),
                    'diferencia_total' => $items->sum('diferencia_total'),
                ];
            })
            ->sortByDesc(fn ($item) => $item->aperturas + $item->cierres)
            ->values();

        $resumen = [
            'ventas_monto' => $ventasPorResponsable->sum('total_vendido'),
            'ventas_pagado' => $ventasPorResponsable->sum('total_pagado'),
            'ventas_cantidad' => (int) $ventasPorResponsable->sum('cantidad_ventas'),
            'cobros_monto' => $cobrosPorResponsable->sum('total_cobrado'),
            'cobros_cantidad' => (int) $cobrosPorResponsable->sum('cantidad_cobros'),
            'servicios_cantidad' => (int) $serviciosPorResponsable->sum('cantidad_servicios'),
            'cajas_gestionadas' => (int) $cajaPorResponsable->sum(fn ($item) => $item->aperturas + $item->cierres),
            'diferencia_caja' => $cajaPorResponsable->sum('diferencia_total'),
        ];

        $movimientosUsuario = collect();
        if ($usuarioSeleccionado) {
            $movimientosUsuario = $enPeriodo(AuditLog::query(), 'created_at')
                ->where('actor_id', $usuarioSeleccionado->id)
                ->latest()
                ->take(12)
                ->get();
        }

        return [
            'filtros' => $filtros,
            'consulta' => $consulta,
            'usuarios' => $usuarios,
            'usuarioSeleccionado' => $usuarioSeleccionado,
            'ventasPorResponsable' => $ventasPorResponsable,
            'cobrosPorResponsable' => $cobrosPorResponsable,
            'serviciosPorResponsable' => $serviciosPorResponsable,
            'cajaPorResponsable' => $cajaPorResponsable,
            'haySinResponsable' => $ventasPorResponsable->concat($cobrosPorResponsable)->concat($serviciosPorResponsable)
                ->contains(fn ($fila) => $fila->user_id === null),
            'resumen' => $resumen,
            'movimientosUsuario' => $movimientosUsuario,
        ];
    }

    protected function buildAlertSummary(array $alertas): array
    {
        return [
            'stock_bajo' => $alertas['productos_stock_bajo']->count(),
            'por_vencer' => $alertas['productos_por_vencer']->count(),
            'vencidos' => $alertas['productos_vencidos']->count(),
            'caja_extensa' => $alertas['cajas_extensas']->count(),
            'permisos_altos' => $alertas['usuarios_permisos_altos']->count(),
            'inactivos' => $alertas['usuarios_inactivos']->count(),
        ];
    }

    protected function buildOperationalAlerts(): array
    {
        $today = now('America/Lima')->startOfDay();
        $expiryLimit = $today->copy()->addDays(self::EXPIRY_SOON_DAYS);

        $productosStockBajo = Producto::query()
            ->with('categoria')
            ->where('stock', '<', self::LOW_STOCK_THRESHOLD)
            ->orderBy('stock')
            ->orderBy('nombre')
            ->get();

        $productosPorVencer = Producto::query()
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', $today->toDateString())
            ->whereDate('fecha_vencimiento', '<=', $expiryLimit->toDateString())
            ->orderBy('fecha_vencimiento')
            ->get();

        $productosVencidos = Producto::query()
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<', $today->toDateString())
            ->orderBy('fecha_vencimiento')
            ->get();

        $cajasExtensas = Caja::with('usuarioApertura')
            ->abierta()
            ->oldest('fecha_apertura')
            ->get()
            ->map(function (Caja $caja) {
                $desde = Carbon::parse($caja->fecha_apertura)->timezone('America/Lima');
                $horas = (int) $desde->diffInHours(now('America/Lima'));

                return (object) [
                    'ticket' => $caja->id,
                    'usuario' => $caja->usuarioApertura->name ?? 'Usuario',
                    'desde' => $desde,
                    'horas_abierta' => $horas,
                    'duracion' => $this->duracionEnHoras($horas),
                    'monto_apertura' => (float) $caja->monto_apertura,
                ];
            })
            ->filter(fn ($caja) => $caja->horas_abierta >= self::CASH_OPEN_HOURS_THRESHOLD)
            ->values();

        $usuariosConPermisosAltos = User::with(['roles.permissions', 'permissions'])
            ->where('activo', true)
            ->get()
            ->map(function (User $user) {
                $permissionsCount = $user->getAllPermissions()->pluck('name')->unique()->count();
                $motivos = [];

                if ($user->hasAnyRole(['super-admin', 'admin'])) {
                    $motivos[] = 'Rol privilegiado';
                }

                if ($permissionsCount >= self::HIGH_PERMISSION_THRESHOLD) {
                    $motivos[] = $permissionsCount . ' permisos efectivos';
                }

                return (object) [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->getRoleNames()->implode(', ') ?: 'Sin rol',
                    'permissions_count' => $permissionsCount,
                    'motivos' => $motivos,
                ];
            })
            ->filter(fn ($user) => ! empty($user->motivos))
            ->sortByDesc('permissions_count')
            ->values();

        $usuariosInactivos = User::query()
            ->where('activo', true)
            ->whereNotNull('last_login_at')
            ->where('last_login_at', '<', now('America/Lima')->subDays(self::INACTIVE_DAYS_THRESHOLD))
            ->orderBy('last_login_at')
            ->get()
            ->map(function (User $user) {
                return (object) [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'last_login_at' => $user->last_login_at,
                    'dias_sin_ingresar' => (int) $user->last_login_at->diffInDays(now('America/Lima')),
                ];
            });

        $usuariosSinHistorial = User::query()
            ->where('activo', true)
            ->whereNull('last_login_at')
            ->orderBy('name')
            ->get();

        return [
            'productos_stock_bajo' => $productosStockBajo,
            'productos_por_vencer' => $productosPorVencer,
            'productos_vencidos' => $productosVencidos,
            'cajas_extensas' => $cajasExtensas,
            'usuarios_permisos_altos' => $usuariosConPermisosAltos,
            'usuarios_inactivos' => $usuariosInactivos,
            'usuarios_sin_historial' => $usuariosSinHistorial,
        ];
    }

    private function duracionEnHoras(int $horas): string
    {
        return $horas >= 24 ? intdiv($horas, 24) . ' d ' . ($horas % 24) . ' h' : $horas . ' h';
    }
}

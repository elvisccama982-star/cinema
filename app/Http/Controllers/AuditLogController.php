<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use App\Support\ExcelConDiseno;

class AuditLogController extends Controller
{
    /**
     * Módulos: nombre, icono y color.
     */
    public const MODULOS = [
        'auth' => ['Sesiones', 'fa-sign-in-alt', 'blue'],
        'mobile-auth' => ['App móvil', 'fa-mobile-alt', 'teal'],
        'users' => ['Usuarios', 'fa-user-cog', 'indigo'],
        'roles' => ['Roles', 'fa-id-badge', 'purple'],
        'security' => ['Seguridad', 'fa-shield-alt', 'red'],
        'services' => ['Servicios', 'fa-film', 'blue'],
        'sales' => ['Ventas', 'fa-shopping-bag', 'orange'],
        'cash' => ['Caja', 'fa-cash-register', 'green'],
        'products' => ['Productos', 'fa-box', 'orange'],
        'movies' => ['Películas', 'fa-video', 'pink'],
        'clients' => ['Clientes', 'fa-address-book', 'teal'],
        'promotions' => ['Promociones', 'fa-tags', 'pink'],
        'company' => ['Empresa', 'fa-building', 'indigo'],
        'branches' => ['Sucursales', 'fa-store', 'blue'],
    ];

    /**
     * Acciones conocidas en lenguaje claro.
     */
    public const ACCIONES = [
        'auth.login' => 'Inició sesión',
        'auth.logout' => 'Cerró sesión',
        'auth.locked' => 'Cuenta bloqueada por intentos fallidos',
        'auth.password.changed' => 'Cambió su clave',
        'mobile-auth.login' => 'Inició sesión en la app',
        'mobile-auth.logout' => 'Cerró sesión en la app',
        'users.created' => 'Creó un usuario',
        'users.updated' => 'Editó un usuario',
        'users.deleted' => 'Eliminó un usuario',
        'users.status.updated' => 'Activó o desactivó un usuario',
        'users.permissions.updated' => 'Cambió permisos de un usuario',
        'users.unlocked' => 'Desbloqueó un usuario',
        'users.password_reset' => 'Restableció la clave de un usuario',
        'users.credentials_emailed' => 'Envió credenciales por correo',
        'company.updated' => 'Editó los datos de la empresa',
        'branches.created' => 'Creó una sucursal',
        'branches.updated' => 'Editó una sucursal',
        'branches.deleted' => 'Eliminó una sucursal',
        'roles.created' => 'Creó un rol',
        'roles.updated' => 'Editó un rol',
        'roles.deleted' => 'Eliminó un rol',
        'security.admin_code.updated' => 'Cambió el código admin',
        'auth.two_factor.enabled' => 'Activó Google Authenticator',
        'auth.two_factor.disabled' => 'Desactivó Google Authenticator',
        'auth.two_factor.removed' => 'Quitó Google Authenticator de una cuenta',
        'auth.two_factor.recovery_regenerated' => 'Generó códigos de recuperación',
        'security.admin_code.locked' => 'Bloqueó el código admin por intentos fallidos',
        'services.created' => 'Registró un servicio',
        'services.updated' => 'Editó un servicio',
        'services.charged' => 'Cobró un servicio',
        'services.completed' => 'Finalizó un servicio',
        'services.deleted' => 'Eliminó un servicio',
        'sales.created' => 'Registró una venta',
        'sales.deleted' => 'Eliminó una venta',
        'cash.opened' => 'Abrió caja',
        'cash.closed' => 'Cerró caja',
        'cash.daily_report_emailed' => 'Envió el reporte diario',
        'products.stock_adjusted' => 'Ajustó stock',
        'products.stock_edited' => 'Cambió stock al editar',
        'products.deleted' => 'Eliminó un producto',
        'products.category.created' => 'Creó una categoría de productos',
        'products.category.updated' => 'Editó una categoría de productos',
        'products.category.deleted' => 'Eliminó una categoría de productos',
        'movies.updated' => 'Editó una película',
        'movies.deleted' => 'Eliminó una película',
        'movies.imported' => 'Importó películas',
        'movies.formats_unified' => 'Unificó el formato de las películas',
        'clients.created' => 'Creó un cliente',
        'clients.updated' => 'Editó un cliente',
        'clients.deleted' => 'Eliminó un cliente',
        'clients.merged' => 'Fusionó dos clientes',
        'promotions.created' => 'Creó una promoción',
        'promotions.updated' => 'Editó una promoción',
        'promotions.deleted' => 'Eliminó una promoción',
    ];

    /** Nombres legibles para las claves de metadata más comunes. */
    private const CLAVES = [
        'ip' => 'IP', 'email' => 'Correo', 'username' => 'Usuario', 'monto' => 'Monto', 'metodo_pago' => 'Método de pago',
        'cliente' => 'Cliente', 'alquiler_id' => 'Servicio #', 'producto_id' => 'Producto #', 'cliente_id' => 'Cliente #', 'user_id' => 'Usuario #',
        'stock_anterior' => 'Stock anterior', 'stock_nuevo' => 'Stock nuevo', 'cantidad' => 'Cantidad', 'tipo' => 'Tipo',
        'before_roles' => 'Roles antes', 'after_roles' => 'Roles después', 'before_direct_permissions' => 'Permisos antes',
        'after_direct_permissions' => 'Permisos después', 'target_user_id' => 'Usuario afectado #', 'target_user_email' => 'Correo afectado',
        'responsable_id' => 'Responsable #', 'observacion_seguridad' => 'Motivo', 'motivo' => 'Motivo', 'dni' => 'DNI', 'total' => 'Total',
    ];

    /** Patrones de acciones sensibles (se resaltan y se pueden filtrar). */
    private const SENSIBLES = ['%.deleted', '%.merged', 'security.%', 'roles.%', 'users.permissions.%', 'users.password_reset', 'auth.locked', 'products.stock_%'];

    /** Claves de metadata que nunca se muestran. */
    private const OCULTAS = '/(password|codigo_admin|admin_code|token|secret|clave)|^code$/i';

    public function index(Request $request)
    {
        $this->requireAnyPermission(['audit.view']);

        $filtros = $this->filtros($request);
        $base = $this->query($filtros);

        $logs = (clone $base)->with('actor:id,name,email,foto')->latest()->latest('id')->paginate(30)->withQueryString();
        $logs->getCollection()->transform(fn (AuditLog $log) => $this->presentar($log));

        // Actividad diaria del rango (o de los últimos 14 días si no hay rango)
        $desdeGrafico = $filtros['desde'] ?? now('America/Lima')->subDays(13)->startOfDay();
        $hastaGrafico = $filtros['hasta'] ?? now('America/Lima')->endOfDay();
        if ($desdeGrafico->diffInDays($hastaGrafico) > 60) {
            $desdeGrafico = $hastaGrafico->copy()->subDays(59)->startOfDay();
        }
        $porDia = (clone $base)->whereBetween('created_at', [$desdeGrafico, $hastaGrafico])
            ->selectRaw('DATE(created_at) as dia, COUNT(*) as total, SUM(' . $this->sqlSensible() . ') as sensibles')
            ->groupBy('dia')->toBase()->get()->keyBy('dia');
        $actividad = [];
        for ($d = $desdeGrafico->copy(); $d->lte($hastaGrafico); $d->addDay()) {
            $fila = $porDia->get($d->toDateString());
            $actividad[] = ['dia' => $d->copy(), 'total' => (int) ($fila->total ?? 0), 'sensibles' => (int) ($fila->sensibles ?? 0)];
        }

        $resumen = [
            'total' => (clone $base)->count(),
            'hoy' => (clone $base)->whereDate('created_at', now('America/Lima')->toDateString())->count(),
            'sensibles' => (clone $base)->whereRaw($this->sqlSensible() . ' = 1')->count(),
            'usuarios' => (clone $base)->whereNotNull('actor_id')->distinct()->count('actor_id'),
        ];

        $topUsuarios = (clone $base)->whereNotNull('actor_id')
            ->selectRaw('actor_id, COUNT(*) as total')->groupBy('actor_id')->orderByDesc('total')->limit(5)
            ->with('actor:id,name,email')->get();

        $porModulo = (clone $base)->selectRaw("SUBSTRING_INDEX(action, '.', 1) as modulo, COUNT(*) as total")
            ->groupBy('modulo')->orderByDesc('total')->toBase()->get();

        $modulosDisponibles = AuditLog::query()->selectRaw("DISTINCT SUBSTRING_INDEX(action, '.', 1) as modulo")
            ->orderBy('modulo')->pluck('modulo');
        $usuarios = User::query()->whereIn('id', AuditLog::query()->whereNotNull('actor_id')->distinct()->select('actor_id'))
            ->orderBy('name')->get(['id', 'name']);

        return view('audit-logs.index', [
            'logs' => $logs,
            'filtros' => $filtros,
            'resumen' => $resumen,
            'actividad' => $actividad,
            'topUsuarios' => $topUsuarios,
            'porModulo' => $porModulo,
            'modulosDisponibles' => $modulosDisponibles,
            'usuarios' => $usuarios,
            'modulos' => self::MODULOS,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $this->requireAnyPermission(['audit.view']);

        $filtros = $this->filtros($request);
        $filas = $this->query($filtros)->with('actor:id,name,email')->latest()->latest('id')->limit(5000)->get()
            ->map(function (AuditLog $log) {
                $log = $this->presentar($log);

                return [
                    'Fecha' => $log->created_at->timezone('America/Lima')->format('d/m/Y H:i:s'),
                    'Módulo' => $log->modulo_nombre,
                    'Acción' => $log->accion_texto,
                    'Código' => $log->action,
                    'Sensible' => $log->es_sensible ? 'Sí' : 'No',
                    'Usuario' => $log->actor->name ?? 'Sistema',
                    'Elemento' => $log->subject_label ?? '',
                    'Detalle' => $log->description ?? '',
                    'IP' => $log->ip ?? '',
                    'Datos' => collect($log->datos)->map(fn ($v, $k) => "$k: $v")->implode(' | '),
                ];
            });

        return ExcelConDiseno::desdeFilas('Auditoría del sistema', $filas->count() >= 5000 ? 'Últimos 5000 registros' : null, $filas, ['Fecha' => 'fechahora', 'Datos' => ['ancho' => 60]])
            ->descargar('auditoria_' . now('America/Lima')->format('Ymd_His') . '.xlsx');
    }

    protected function filtros(Request $request): array
    {
        $fecha = function ($valor, bool $fin) {
            try {
                return $valor ? ($fin ? Carbon::parse($valor, 'America/Lima')->endOfDay() : Carbon::parse($valor, 'America/Lima')->startOfDay()) : null;
            } catch (\Throwable $e) {
                return null;
            }
        };
        $desde = $fecha($request->input('desde'), false);
        $hasta = $fecha($request->input('hasta'), true);
        if ($desde && $hasta && $hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }

        // Compatibilidad con el filtro anterior ?action_type=
        $modulo = (string) $request->input('modulo', $request->input('action_type', ''));

        return [
            'search' => trim((string) $request->input('search')),
            'modulo' => preg_match('/^[a-z\-_]+$/', $modulo) ? $modulo : '',
            'usuario' => $request->integer('usuario') ?: null,
            'sensibles' => $request->boolean('sensibles'),
            'desde' => $desde,
            'hasta' => $hasta,
        ];
    }

    protected function query(array $f): Builder
    {
        return AuditLog::query()
            ->when($f['search'] !== '', function ($q) use ($f) {
                $s = $f['search'];
                // También busca por el texto en español de la acción
                $codigos = collect(self::ACCIONES)->filter(fn ($t) => mb_stripos($t, $s) !== false)->keys();
                $q->where(function ($b) use ($s, $codigos) {
                    $b->where('action', 'like', "%$s%")
                        ->orWhere(fn ($l) => $l->where('subject_label', 'like', "%$s%")->where(fn ($t) => $t->whereNull('subject_type')->orWhere('subject_type', '!=', \App\Models\AdminCode::class)))
                        ->orWhere('description', 'like', "%$s%")
                        ->orWhereIn('action', $codigos)
                        ->orWhereHas('actor', fn ($a) => $a->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
                });
            })
            ->when($f['modulo'] !== '', fn ($q) => $q->where('action', 'like', $f['modulo'] . '.%'))
            ->when($f['usuario'], fn ($q) => $q->where('actor_id', $f['usuario']))
            ->when($f['sensibles'], fn ($q) => $q->whereRaw($this->sqlSensible() . ' = 1'))
            ->when($f['desde'], fn ($q) => $q->where('created_at', '>=', $f['desde']))
            ->when($f['hasta'], fn ($q) => $q->where('created_at', '<=', $f['hasta']));
    }

    protected function sqlSensible(): string
    {
        $condiciones = collect(self::SENSIBLES)->map(fn ($p) => "action LIKE '" . $p . "'")->implode(' OR ');

        return "CASE WHEN ($condiciones) THEN 1 ELSE 0 END";
    }

    /**
     * Agrega al registro sus textos legibles y la metadata ya filtrada.
     */
    protected function presentar(AuditLog $log): AuditLog
    {
        // Registros antiguos guardaron el código admin como etiqueta: no se muestra
        if ($log->subject_type === \App\Models\AdminCode::class) {
            $log->subject_label = 'Código admin';
        }

        $modulo = explode('.', (string) $log->action)[0];
        [$nombreModulo, $icono, $color] = self::MODULOS[$modulo] ?? [ucfirst($modulo), 'fa-circle', 'gray'];

        $log->modulo = $modulo;
        $log->modulo_nombre = $nombreModulo;
        $log->icono = $icono;
        $log->color = $color;
        $log->accion_texto = self::ACCIONES[$log->action] ?? ucfirst(str_replace(['.', '_', '-'], ' ', (string) $log->action));
        $log->es_sensible = collect(self::SENSIBLES)->contains(fn ($p) => fnmatch(str_replace('%', '*', $p), (string) $log->action));

        $datos = [];
        foreach ((array) $log->metadata as $clave => $valor) {
            if (preg_match(self::OCULTAS, (string) $clave)) {
                $valor = '••••••';
            } elseif (is_bool($valor)) {
                $valor = $valor ? 'Sí' : 'No';
            } elseif (is_array($valor)) {
                $valor = array_is_list($valor) && collect($valor)->every(fn ($v) => is_scalar($v))
                    ? ($valor ? implode(', ', $valor) : 'ninguno')
                    : json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif ($valor === null || $valor === '') {
                continue;
            }
            $datos[self::CLAVES[$clave] ?? ucfirst(str_replace('_', ' ', (string) $clave))] = (string) $valor;
        }
        $log->ip = $log->metadata['ip'] ?? null;
        $log->datos = $datos;

        return $log;
    }
}

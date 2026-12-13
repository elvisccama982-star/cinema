<?php

namespace App\Http\Controllers;

use App\Mail\AccessHistoryReportMail;
use App\Models\AccessLog;
use App\Models\User;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\MailDelivery;
use App\Support\MailConfigurationGuard;
use App\Support\PdfBranding;
use App\Support\RangoFechas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use App\Support\ExcelConDiseno;

class AccessLogController extends Controller
{
    private const EVENTOS = [
        'login.success' => 'Inició sesión',
        'login.failed' => 'Intento fallido',
        'login.blocked' => 'Intento con cuenta bloqueada',
        'login.rejected' => 'Intento con cuenta inactiva',
        'logout' => 'Cerró sesión',
        'session.revoked.inactive' => 'Sesión cerrada por inactividad',
        'account.locked' => 'Cuenta bloqueada',
        'account.unlocked' => 'Cuenta desbloqueada',
        'login.two_factor.failed' => 'Código de verificación incorrecto',
        'account.two_factor.enabled' => 'Activó Google Authenticator',
        'account.two_factor.disabled' => 'Google Authenticator desactivado',
        'account.activated' => 'Cuenta activada',
        'account.deactivated' => 'Cuenta desactivada',
        'account.deleted' => 'Cuenta eliminada',
        'password.reset' => 'Clave restablecida',
        'mobile.login.success' => 'Inició sesión en la app',
        'mobile.login.failed' => 'Intento fallido en la app',
        'mobile.login.blocked' => 'Intento en la app con cuenta bloqueada',
        'mobile.login.rejected' => 'Intento en la app con cuenta inactiva',
        'mobile.logout' => 'Cerró sesión en la app',
        'mobile.logout_all' => 'Cerró todas sus sesiones en la app',
        'mobile.account.locked' => 'Cuenta bloqueada desde la app',
        'mobile.password.changed' => 'Cambió su clave en la app',
        'mobile.token.revoked' => 'Acceso móvil revocado',
    ];

    protected const GRUPOS = [
        'ingresos' => ['login.success', 'mobile.login.success'],
        'fallidos' => ['login.failed', 'login.two_factor.failed', 'login.rejected', 'mobile.login.failed', 'mobile.login.rejected'],
        'bloqueos' => ['account.locked', 'login.blocked', 'mobile.account.locked', 'mobile.login.blocked'],
        'cierres' => ['logout', 'mobile.logout', 'mobile.logout_all', 'session.revoked.inactive'],
    ];

    protected const ESTADOS = ['success' => 'Correcto', 'warning' => 'Advertencia', 'danger' => 'Crítico', 'info' => 'Información'];

    // Un correo con miles de filas suele ser rechazado; el historial completo está en el Excel
    private const MAXIMO_EN_CORREO = 200;

    public function index(Request $request)
    {
        $this->requireAnyPermission(['users.view', 'audit.view']);

        $filtros = $this->filtros($request);

        $logs = $this->consulta($filtros)
            ->with(['user', 'actor'])
            ->orderByDesc('happened_at')
            ->orderByDesc('id')
            ->paginate(18)
            ->withQueryString();

        $logs->getCollection()->transform(fn (AccessLog $log) => $this->presentar($log));

        return view('access-logs.index', [
            'logs' => $logs,
            'usuarios' => User::orderBy('name')->get(['id', 'name', 'email']),
            'eventos' => AccessLog::query()->select('event')->distinct()->pluck('event')
                ->mapWithKeys(fn ($evento) => [$evento => $this->nombreEvento($evento)])
                ->sort(),
            'estados' => self::ESTADOS,
            'filtros' => $filtros,
            'consulta' => $this->parametros($filtros),
            'resumen' => $this->resumen($filtros),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $this->requireAnyPermission(['users.view', 'audit.view']);

        $filtros = $this->filtros($request);
        $filas = collect($this->filasReporte($filtros))->map(fn (array $fila) => [
            'Fecha' => $fila['fecha'],
            'Evento' => $fila['evento'],
            'Usuario' => $fila['usuario'],
            'Correo' => $fila['correo'],
            'Realizado por' => $fila['actor'],
            'IP' => $fila['ip'],
            'Dispositivo' => $fila['dispositivo'],
            'Estado' => $fila['estado'],
            'Detalle' => $fila['detalle'],
        ]);

        return ExcelConDiseno::desdeFilas('Historial de accesos', null, $filas, ['Fecha' => 'fechahora'])
            ->descargar('historial_accesos_' . now('America/Lima')->format('Ymd_His') . '.xlsx');
    }

    public function exportPdf(Request $request)
    {
        $this->requireAnyPermission(['users.view', 'audit.view']);

        $filtros = $this->filtros($request);
        $resumen = $this->resumen($filtros);

        $branding = PdfBranding::report('Historial de accesos', $this->textoPeriodo($filtros), [
            ['label' => 'Eventos', 'value' => (string) $resumen['eventos']],
            ['label' => 'Ingresos', 'value' => (string) $resumen['ingresos']],
            ['label' => 'Fallidos', 'value' => (string) $resumen['fallidos']],
            ['label' => 'Bloqueos', 'value' => (string) $resumen['bloqueos']],
            ['label' => 'Cierres', 'value' => (string) $resumen['cierres']],
        ]);

        $pdf = Pdf::loadView('access-logs.report-pdf', [
            'branding' => $branding,
            'rows' => $this->filasReporte($filtros),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('historial_accesos_' . now('America/Lima')->format('Ymd_His') . '.pdf');
    }

    public function sendEmail(Request $request)
    {
        $this->requireAnyPermission(['users.view', 'audit.view']);

        $validated = $request->validate([
            'destinatario' => 'required|email',
            'codigo_admin' => 'required|string',
            'observacion' => 'nullable|string|min:8|max:255',
        ], [], [
            'destinatario' => 'correo de destino',
            'codigo_admin' => 'código admin',
            'observacion' => 'nota',
        ]);

        $volver = fn (string $mensaje) => back()->withInput($request->except('codigo_admin'))->with('error', $mensaje);

        if (! AdminCodeGuard::validate($validated['codigo_admin'])) {
            return $volver(AdminCodeGuard::errorMessage());
        }

        if ($error = MailConfigurationGuard::errorMessage()) {
            return $volver($error);
        }

        $filtros = $this->filtros($request);
        $resumen = $this->resumen($filtros) + ['total_filtrado' => $this->consulta($filtros)->count()];

        try {
            MailDelivery::send(
                $validated['destinatario'],
                new AccessHistoryReportMail(
                    $resumen,
                    $this->filasReporte($filtros, self::MAXIMO_EN_CORREO),
                    $this->textoPeriodo($filtros),
                    $validated['observacion'] ?? null,
                    auth()->user()->name ?? 'Sistema'
                ),
                [
                    'action' => 'access_logs.emailed',
                    'range_label' => $this->textoPeriodo($filtros),
                ]
            );
        } catch (\Throwable $exception) {
            return $volver(MailDelivery::motivo($exception));
        }

        AuditLogger::log(
            'access_logs.emailed',
            null,
            [
                'destinatario' => $validated['destinatario'],
                'observacion' => $validated['observacion'] ?? null,
                'filtros' => $this->parametros($filtros),
                'total_eventos' => $resumen['eventos'],
            ],
            'Envió el historial de accesos por correo.'
        );

        return back()->with('success', 'Historial de accesos enviado a ' . $validated['destinatario'] . '.');
    }

    protected function filtros(Request $request): array
    {
        $grupo = (string) $request->input('grupo');
        $estado = (string) $request->input('status');

        return RangoFechas::desdeRequest($request) + [
            'user_id' => $request->integer('user_id') ?: null,
            'event' => trim((string) $request->input('event')),
            'status' => array_key_exists($estado, self::ESTADOS) ? $estado : '',
            'grupo' => array_key_exists($grupo, self::GRUPOS) ? $grupo : '',
        ];
    }

    private function parametros(array $filtros): array
    {
        return array_filter([
            'desde' => $filtros['desde']?->toDateString(),
            'hasta' => $filtros['hasta']?->toDateString(),
            'rango' => $filtros['todo'] ? 'todo' : null,
            'user_id' => $filtros['user_id'],
            'event' => $filtros['event'] ?: null,
            'status' => $filtros['status'] ?: null,
            'grupo' => $filtros['grupo'] ?: null,
        ]);
    }

    protected function consulta(array $filtros, bool $conGrupo = true): Builder
    {
        return AccessLog::query()
            ->when($filtros['desde'], fn ($q, $desde) => $q->where('happened_at', '>=', $desde->copy()->startOfDay()->toDateTimeString()))
            ->when($filtros['hasta'], fn ($q, $hasta) => $q->where('happened_at', '<=', $hasta->copy()->endOfDay()->toDateTimeString()))
            ->when($filtros['user_id'], fn ($q, $id) => $q->where('user_id', $id))
            ->when($filtros['event'], fn ($q, $evento) => $q->where('event', $evento))
            ->when($filtros['status'], fn ($q, $estado) => $q->where('status', $estado))
            ->when($conGrupo && $filtros['grupo'], fn ($q) => $q->whereIn('event', self::GRUPOS[$filtros['grupo']]));
    }

    /**
     * Los totales no dependen del grupo elegido: así se puede pasar de uno a otro.
     */
    protected function resumen(array $filtros): array
    {
        $base = $this->consulta($filtros, false);

        $resumen = ['eventos' => (clone $base)->count()];
        foreach (self::GRUPOS as $grupo => $eventos) {
            $resumen[$grupo] = (clone $base)->whereIn('event', $eventos)->count();
        }

        return $resumen;
    }

    private function filasReporte(array $filtros, ?int $limite = null): array
    {
        return $this->consulta($filtros)
            ->with(['user', 'actor'])
            ->orderByDesc('happened_at')
            ->orderByDesc('id')
            ->when($limite, fn ($q) => $q->limit($limite))
            ->get()
            ->map(function (AccessLog $log) {
                $this->presentar($log);

                return [
                    'fecha' => $log->fecha_lima?->format('d/m/Y h:i A') ?? '-',
                    'evento' => $log->evento_texto,
                    'usuario' => $log->user->name ?? 'Sin usuario',
                    'actor' => $log->actor_texto ?? '-',
                    'correo' => $log->email ?? '-',
                    'ip' => $log->ip_address ?? '-',
                    'dispositivo' => $log->dispositivo ?? '-',
                    'estado' => self::ESTADOS[$log->status] ?? 'Información',
                    'detalle' => $log->detalle ?? '-',
                ];
            })
            ->all();
    }

    protected function presentar(AccessLog $log): AccessLog
    {
        $log->fecha_lima = $log->happened_at?->copy()->timezone('America/Lima');
        $log->evento_texto = $this->nombreEvento((string) $log->event);
        $log->detalle = $this->detalle($log->metadata ?? []);
        $log->dispositivo = $this->dispositivo($log->user_agent);
        // Quién lo hizo solo aporta si fue otra persona, como un administrador
        $log->actor_texto = $log->actor && $log->actor_id !== $log->user_id ? $log->actor->name : null;

        return $log;
    }

    protected function nombreEvento(string $evento): string
    {
        return self::EVENTOS[$evento] ?? ucfirst(str_replace(['.', '_', '-'], ' ', $evento));
    }

    private function detalle(array $metadata): ?string
    {
        $partes = array_filter([
            filled($metadata['reason'] ?? null) ? (string) $metadata['reason'] : null,
            (int) ($metadata['failed_login_attempts'] ?? 0) > 0 ? 'Intento ' . (int) $metadata['failed_login_attempts'] : null,
        ]);

        return $partes ? implode(' · ', $partes) : null;
    }

    private function dispositivo(?string $agente): ?string
    {
        if (blank($agente)) {
            return null;
        }

        $navegador = match (true) {
            str_contains($agente, 'Edg') => 'Edge',
            str_contains($agente, 'OPR') => 'Opera',
            str_contains($agente, 'Chrome') => 'Chrome',
            str_contains($agente, 'Firefox') => 'Firefox',
            str_contains($agente, 'Safari') => 'Safari',
            str_contains($agente, 'okhttp'), str_contains($agente, 'Dart') => 'App móvil',
            default => null,
        };

        $sistema = match (true) {
            str_contains($agente, 'Android') => 'Android',
            str_contains($agente, 'iPhone'), str_contains($agente, 'iPad') => 'iOS',
            str_contains($agente, 'Windows') => 'Windows',
            str_contains($agente, 'Mac OS') => 'Mac',
            str_contains($agente, 'Linux') => 'Linux',
            default => null,
        };

        return implode(' · ', array_filter([$navegador, $sistema])) ?: 'Desconocido';
    }

    private function textoPeriodo(array $filtros): string
    {
        if (! $filtros['desde'] && ! $filtros['hasta']) {
            return 'Todo el historial';
        }

        return ($filtros['desde']?->format('d/m/Y') ?? 'Inicio') . ' al ' . ($filtros['hasta']?->format('d/m/Y') ?? 'hoy');
    }
}

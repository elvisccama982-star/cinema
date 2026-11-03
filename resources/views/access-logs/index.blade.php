@extends('layouts.admin')

@section('title', 'Historial de accesos')

@section('content')
@php
    $hoy = now('America/Lima');
    $sinPeriodo = array_diff_key($consulta, array_flip(['desde', 'hasta', 'rango']));
    $sinGrupo = array_diff_key($consulta, ['grupo' => 1]);
    $presets = [
        'Hoy' => ['desde' => $hoy->toDateString(), 'hasta' => $hoy->toDateString()],
        '7 días' => ['desde' => $hoy->copy()->subDays(6)->toDateString(), 'hasta' => $hoy->toDateString()],
        '30 días' => ['desde' => $hoy->copy()->subDays(29)->toDateString(), 'hasta' => $hoy->toDateString()],
        'Todo' => ['rango' => 'todo'],
    ];
    $presetActivo = function (array $preset) use ($filtros) {
        if (isset($preset['rango'])) {
            return $filtros['todo'] && ! $filtros['desde'] && ! $filtros['hasta'];
        }

        return $filtros['desde']?->toDateString() === $preset['desde'] && $filtros['hasta']?->toDateString() === $preset['hasta'];
    };
    $tarjetas = [
        ['', 'Eventos', $resumen['eventos'], 'blue', 'bi-list-ul'],
        ['ingresos', 'Ingresos', $resumen['ingresos'], 'green', 'bi-box-arrow-in-right'],
        ['fallidos', 'Fallidos', $resumen['fallidos'], 'red', 'bi-x-octagon-fill'],
        ['bloqueos', 'Bloqueos', $resumen['bloqueos'], 'orange', 'bi-lock-fill'],
        ['cierres', 'Cierres', $resumen['cierres'], 'indigo', 'bi-box-arrow-right'],
    ];
    $tono = ['success' => 'green', 'warning' => 'orange', 'danger' => 'red'];
    $hayOtrosFiltros = $filtros['user_id'] || $filtros['event'] || $filtros['status'] || $filtros['grupo'];
    $periodo = array_filter(['desde' => $filtros['desde']?->toDateString(), 'hasta' => $filtros['hasta']?->toDateString(), 'rango' => $filtros['todo'] ? 'todo' : null]);
    $abrirCorreo = session('error') || $errors->hasAny(['destinatario', 'codigo_admin', 'observacion']);
@endphp

<div class="ha">
    <header class="ha-head">
        <div>
            <span class="ha-head__eyebrow"><i class="bi bi-shield-lock-fill"></i> Seguridad</span>
            <h1 class="ha-head__title">Historial de accesos</h1>
            <p class="ha-head__sub">Quién entró, los intentos fallidos, los bloqueos y los cierres de sesión.</p>
        </div>
        <div class="ha-head__actions">
            <a href="{{ route('access-logs.excel', $consulta) }}" class="ha-btn ha-btn--green"><i class="fas fa-file-excel"></i> Excel</a>
            <a href="{{ route('access-logs.pdf', $consulta) }}" target="_blank" rel="noopener" class="ha-btn ha-btn--red"><i class="fas fa-file-pdf"></i> PDF</a>
            <button type="button" class="ha-btn ha-btn--tinted" data-toggle="modal" data-target="#haCorreo"><i class="bi bi-envelope-fill"></i> Enviar</button>
        </div>
    </header>

    @if (session('success'))
        <div class="ha-flash" role="status"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
    @endif

    {{-- Resumen: cada tarjeta filtra la lista --}}
    <nav class="ha-stats" aria-label="Filtrar por tipo de evento">
        @foreach ($tarjetas as [$grupo, $nombre, $valor, $color, $icono])
            <a href="{{ route('access-logs.index', $grupo ? array_merge($sinGrupo, ['grupo' => $grupo]) : $sinGrupo) }}"
               class="ha-stat {{ $filtros['grupo'] === $grupo ? 'is-active' : '' }}" @if ($filtros['grupo'] === $grupo) aria-current="true" @endif>
                <span class="ha-sq ha-sq--{{ $valor === 0 ? 'gray' : $color }}"><i class="bi {{ $icono }}"></i></span>
                <strong>{{ number_format($valor) }}</strong>
                <small>{{ $nombre }}</small>
            </a>
        @endforeach
    </nav>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('access-logs.index') }}" class="ha-card ha-filters" id="haFiltros">
        <nav class="ha-presets" aria-label="Periodo">
            @foreach ($presets as $nombre => $preset)
                <a href="{{ route('access-logs.index', array_merge($sinPeriodo, $preset)) }}" class="ha-preset {{ $presetActivo($preset) ? 'is-active' : '' }}" @if ($presetActivo($preset)) aria-current="true" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>
        <div class="ha-filters__row">
            <input type="date" name="desde" value="{{ $filtros['desde']?->toDateString() }}" max="{{ $hoy->toDateString() }}" class="ha-control" aria-label="Desde" data-auto>
            <input type="date" name="hasta" value="{{ $filtros['hasta']?->toDateString() }}" max="{{ $hoy->toDateString() }}" class="ha-control" aria-label="Hasta" data-auto>
            <select name="user_id" class="ha-control ha-control--wide" aria-label="Usuario" data-auto>
                <option value="">Todos los usuarios</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected($filtros['user_id'] === $usuario->id)>{{ $usuario->name }} · {{ $usuario->email }}</option>
                @endforeach
            </select>
            <select name="event" class="ha-control" aria-label="Evento" data-auto>
                <option value="">Todos los eventos</option>
                @foreach ($eventos as $clave => $nombre)
                    <option value="{{ $clave }}" @selected($filtros['event'] === $clave)>{{ $nombre }}</option>
                @endforeach
            </select>
            <select name="status" class="ha-control" aria-label="Estado" data-auto>
                <option value="">Todos los estados</option>
                @foreach ($estados as $clave => $nombre)
                    <option value="{{ $clave }}" @selected($filtros['status'] === $clave)>{{ $nombre }}</option>
                @endforeach
            </select>
            @if ($filtros['todo'])
                <input type="hidden" name="rango" value="todo">
            @endif
            @if ($filtros['grupo'])
                <input type="hidden" name="grupo" value="{{ $filtros['grupo'] }}">
            @endif
            @if ($hayOtrosFiltros)
                <a href="{{ route('access-logs.index', $periodo) }}" class="ha-clear">Quitar filtros</a>
            @endif
        </div>
    </form>

    {{-- Lista --}}
    <section class="ha-card">
        @if ($logs->isEmpty())
            <div class="ha-empty">
                <span class="ha-sq ha-sq--gray"><i class="bi bi-inbox-fill"></i></span>
                <h2>Sin eventos en este periodo</h2>
                <p>Prueba con otro rango de fechas o quita los filtros.</p>
                <a href="{{ route('access-logs.index', ['rango' => 'todo']) }}" class="ha-btn ha-btn--tinted">Ver todo el historial</a>
            </div>
        @else
            <div class="ha-table-wrap">
                <table class="ha-table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Evento</th>
                            <th>Usuario</th>
                            <th class="ha-col-origin">Origen</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="ha-nowrap">
                                    <strong>{{ $log->fecha_lima?->format('d/m/Y') ?? '—' }}</strong>
                                    <small>{{ $log->fecha_lima?->format('h:i A') }}</small>
                                </td>
                                <td class="ha-col-event">
                                    <strong>{{ $log->evento_texto }}</strong>
                                    @if ($log->detalle)<small>{{ $log->detalle }}</small>@endif
                                    @if ($log->actor_texto)<small>Por {{ $log->actor_texto }}</small>@endif
                                </td>
                                <td class="ha-col-user">
                                    <strong>{{ $log->user->name ?? 'Sin usuario' }}</strong>
                                    @if ($log->email)<small>{{ $log->email }}</small>@endif
                                </td>
                                <td class="ha-col-origin">
                                    @if ($log->ip_address)<code>{{ $log->ip_address }}</code>@else<span class="ha-muted">—</span>@endif
                                    @if ($log->dispositivo)<small>{{ $log->dispositivo }}</small>@endif
                                </td>
                                <td><span class="ha-pill ha-pill--{{ $tono[$log->status] ?? 'gray' }}">{{ $estados[$log->status] ?? 'Información' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="ha-pages">{{ $logs->links('pagination::bootstrap-4') }}</div>
            @endif
        @endif
    </section>
</div>

{{-- Enviar por correo --}}
<div class="modal fade" id="haCorreo" tabindex="-1" role="dialog" aria-labelledby="haCorreoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('access-logs.email') }}" class="modal-content">
            @csrf
            @foreach ($consulta as $clave => $valor)
                <input type="hidden" name="{{ $clave }}" value="{{ $valor }}">
            @endforeach
            <div class="modal-header">
                <h5 class="modal-title" id="haCorreoTitulo">Enviar historial por correo</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="ha-mail-note">Se enviarán {{ number_format($logs->total()) }} {{ $logs->total() === 1 ? 'evento' : 'eventos' }} con los filtros actuales. Si son más de 200, el correo incluirá los más recientes.</p>
                @if ($abrirCorreo)
                    <div class="ha-form-error" role="alert"><i class="bi bi-exclamation-circle-fill"></i> <span>{{ session('error') ?: $errors->first() }}</span></div>
                @endif
                <div class="form-group">
                    <label for="haDestino">Correo de destino</label>
                    <input type="email" id="haDestino" name="destinatario" value="{{ old('destinatario') }}" class="form-control" placeholder="correo@dominio.com" autocomplete="email" required list="destinos-correo" autocomplete="off">
                        @include('emails.partials.destinos', ['accion' => 'access_logs.emailed'])
                </div>
                <div class="form-group">
                    <label for="haObservacion">Nota (opcional)</label>
                    <input type="text" id="haObservacion" name="observacion" value="{{ old('observacion') }}" class="form-control" placeholder="Ej. Reporte de seguridad semanal" minlength="8" maxlength="255">
                </div>
                <div class="form-group mb-0">
                    <label for="haCodigo">Código admin</label>
                    <input type="password" id="haCodigo" name="codigo_admin" class="form-control" autocomplete="new-password" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Enviar</button>
            </div>
        </form>
    </div>
</div>
@stop

@push('css')
<style>
    .ha { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }
    .ha-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .ha-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .ha-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .ha-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }
    .ha-head__actions { display: flex; gap: 8px; }

    body.hp-app-shell .hp-main .ha-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    body.hp-app-shell .hp-main .ha-btn--green { background: rgba(52, 199, 89, .14) !important; color: #248a3d !important; }
    body.hp-app-shell .hp-main .ha-btn--red { background: rgba(255, 59, 48, .12) !important; color: #d70015 !important; }
    body.hp-app-shell .hp-main .ha-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .ha-btn--green { color: #30d158 !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .ha-btn--red { color: #ff6961 !important; }

    .ha-flash { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(52, 199, 89, .14); color: #248a3d; font-size: 14px; font-weight: 600; }
    html[data-hp-theme="dark"] .ha-flash { color: #30d158; }

    .ha-card { overflow: hidden; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }

    /* Resumen */
    .ha-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .ha-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); column-gap: 12px; align-items: center; padding: 13px 14px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); text-decoration: none !important; transition: transform .15s ease; }
    .ha-stat:hover { transform: translateY(-1px); }
    .ha-stat.is-active { box-shadow: 0 0 0 2px var(--hp-primary); }
    .ha-stat .ha-sq { grid-row: span 2; }
    .ha-stat strong { color: var(--hp-ink); font-size: 22px; font-weight: 700; line-height: 1.15; font-variant-numeric: tabular-nums; }
    .ha-stat small { color: var(--hp-muted); font-size: 12.5px; }
    .ha-sq { flex: none; display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; color: #fff; font-size: 15px; }
    .ha-sq--blue { background: var(--ios-blue, #007aff); }
    .ha-sq--green { background: var(--ios-green, #34c759); }
    .ha-sq--red { background: var(--ios-red, #ff3b30); }
    .ha-sq--orange { background: var(--ios-orange, #ff9500); }
    .ha-sq--indigo { background: var(--ios-indigo, #5856d6); }
    .ha-sq--gray { background: #8e8e93; }

    /* Filtros */
    .ha-filters { display: grid; gap: 12px; margin-bottom: 14px; padding: 14px; overflow: visible; }
    .ha-presets { display: inline-flex; justify-self: start; max-width: 100%; padding: 2px; border-radius: 10px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .ha-preset { padding: 5px 14px; border-radius: 8px; color: var(--hp-ink) !important; font-size: 13.5px; font-weight: 500; text-decoration: none !important; white-space: nowrap; }
    .ha-preset.is-active { background: var(--hp-surface); font-weight: 600; box-shadow: 0 1px 3px rgba(0, 0, 0, .14); }
    html[data-hp-theme="dark"] .ha-preset.is-active { background: rgba(120, 120, 128, .4); }
    .ha-filters__row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    body.hp-app-shell .hp-main .ha-control { width: auto; max-width: 240px; height: 40px; padding: 0 12px; border: 0; border-radius: 12px; background-color: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; box-shadow: none; }
    body.hp-app-shell .hp-main .ha-control:focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    body.hp-app-shell .hp-main .ha-control--wide { flex: 0 1 300px; max-width: 300px; min-width: 0; }
    .ha-clear { color: var(--hp-primary) !important; font-size: 13.5px; font-weight: 600; white-space: nowrap; }

    /* Lista */
    .ha-table-wrap { overflow-x: auto; }
    .ha-table { width: 100%; border-collapse: collapse; }
    .ha-table th { padding: 11px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12.5px; font-weight: 600; text-align: left; white-space: nowrap; }
    .ha-table td { padding: 9px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 14px; vertical-align: middle; }
    .ha-table tbody tr:last-child td { border-bottom: 0; }
    .ha-table tbody tr:hover td { background: rgba(var(--hp-primary-rgb), .05); }
    .ha-table td strong { display: block; font-weight: 600; }
    .ha-table td small { display: block; color: var(--hp-muted); font-size: 12.5px; line-height: 1.3; overflow-wrap: anywhere; }
    .ha-table code { color: var(--hp-muted); font-size: 12.5px; }
    .ha-nowrap { white-space: nowrap; }
    .ha-muted { color: var(--hp-muted); }
    .ha-pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    .ha-pill--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .ha-pill--orange { background: rgba(255, 149, 0, .15); color: #b35c00; }
    .ha-pill--red { background: rgba(255, 59, 48, .12); color: #d70015; }
    .ha-pill--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .ha-pill--green { color: #30d158; }
    html[data-hp-theme="dark"] .ha-pill--orange { color: #ffb340; }
    html[data-hp-theme="dark"] .ha-pill--red { color: #ff6961; }
    .ha-pages { display: flex; justify-content: center; padding: 12px; border-top: 1px solid var(--hp-border); }
    .ha-pages .pagination { margin: 0; flex-wrap: wrap; justify-content: center; }
    .ha-empty { display: grid; justify-items: center; gap: 6px; padding: 44px 20px; text-align: center; }
    .ha-empty h2 { margin: 6px 0 0; color: var(--hp-ink); font-size: 17px; font-weight: 650; }
    .ha-empty p { margin: 0 0 8px; color: var(--hp-muted); font-size: 14px; }

    .ha-mail-note { margin: 0 0 14px; color: var(--hp-muted); font-size: 13.5px; }
    .ha-form-error { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 14px; padding: 10px 12px; border-radius: 12px; background: rgba(255, 59, 48, .12); color: #d70015; font-size: 13.5px; font-weight: 500; }
    html[data-hp-theme="dark"] .ha-form-error { color: #ff6961; }

    @media (max-width: 1099.98px) {
        .ha-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .ha-col-origin { display: none; }
    }
    @media (max-width: 767.98px) {
        .ha-head__title { font-size: 26px; }
        .ha-head__actions { flex-basis: 100%; }
        body.hp-app-shell .hp-main .ha-head__actions .ha-btn { flex: 1; padding: 0 8px; }
        .ha-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ha-stat { padding: 12px; column-gap: 9px; }
        .ha-stat strong { font-size: 18px; }
        .ha-stat .ha-sq { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
        .ha-presets { justify-self: stretch; }
        .ha-preset { flex: 1; text-align: center; }
        body.hp-app-shell .hp-main .ha-control { flex: 1 1 calc(50% - 4px); width: 0; max-width: none; }
        body.hp-app-shell .hp-main .ha-control--wide { flex-basis: 100%; max-width: none; }
        /* En el celular cada evento es una tarjeta */
        .ha-table thead { display: none; }
        .ha-table, .ha-table tbody { display: block; }
        .ha-table tr { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 3px 10px; padding: 12px 14px; border-bottom: 1px solid var(--hp-border); }
        .ha-table tbody tr:last-child { border-bottom: 0; }
        .ha-table td { display: block; padding: 0; border: 0; }
        .ha-table td.ha-col-origin { display: none; }
        .ha-table td.ha-col-event { grid-column: 1; grid-row: 1; }
        .ha-table td:last-child { grid-column: 2; grid-row: 1; }
        .ha-table td.ha-col-user { grid-column: 1 / -1; grid-row: 2; }
        .ha-table td.ha-nowrap { grid-column: 1 / -1; grid-row: 3; }
        .ha-table td.ha-nowrap strong, .ha-table td.ha-nowrap small { display: inline; color: var(--hp-muted); font-size: 12.5px; font-weight: 400; }
    }
    @media (prefers-reduced-motion: reduce) {
        .ha-stat { transition: none; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const form = document.getElementById('haFiltros');
        form.querySelectorAll('[data-auto]').forEach(function (campo) {
            campo.addEventListener('change', function () {
                const todo = form.querySelector('[name=rango]');
                if (todo && campo.type === 'date') todo.remove();
                form.requestSubmit();
            });
        });
        @if ($abrirCorreo)
            jQuery(function () { jQuery('#haCorreo').modal('show'); });
        @endif
    })();
</script>
@endpush

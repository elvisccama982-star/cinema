@extends('layouts.admin')

@section('title', 'Reportes por responsable')

@section('content')
@php
    $hoy = now('America/Lima');
    $dinero = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $sinPeriodo = array_diff_key($consulta, array_flip(['desde', 'hasta', 'rango']));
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
    $diferencia = (float) $resumen['diferencia_caja'];
    // Una misma persona puede tener varias cuentas: el correo las distingue
    $persona = function ($fila) {
        return $fila->correo ?? null;
    };
@endphp

<div class="rs">
    <header class="rs-head">
        <div>
            <span class="rs-head__eyebrow"><i class="bi bi-bar-chart-fill"></i> Reportes</span>
            <h1 class="rs-head__title">Por responsable</h1>
            <p class="rs-head__sub">Ventas, cobros, servicios y caja de cada persona.</p>
        </div>
        <div class="rs-head__actions">
            <a href="{{ route('reportes.responsables.excel', $consulta) }}" class="rs-btn rs-btn--green"><i class="fas fa-file-excel"></i> Excel</a>
            <a href="{{ route('reportes.responsables.pdf', $consulta) }}" target="_blank" rel="noopener" class="rs-btn rs-btn--red"><i class="fas fa-file-pdf"></i> PDF</a>
            @can('supervision.view')
                <a href="{{ route('supervision.panel') }}" class="rs-btn rs-btn--tinted"><i class="bi bi-binoculars-fill"></i> Panel</a>
            @endcan
        </div>
    </header>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('reportes.responsables') }}" class="rs-card rs-filters" id="rsFiltros">
        <nav class="rs-presets" aria-label="Periodo">
            @foreach ($presets as $nombre => $preset)
                <a href="{{ route('reportes.responsables', array_merge($sinPeriodo, $preset)) }}" class="rs-preset {{ $presetActivo($preset) ? 'is-active' : '' }}" @if ($presetActivo($preset)) aria-current="true" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>
        <div class="rs-filters__row">
            <input type="date" name="desde" value="{{ $filtros['desde']?->toDateString() }}" max="{{ $hoy->toDateString() }}" class="rs-control" aria-label="Desde" data-auto>
            <input type="date" name="hasta" value="{{ $filtros['hasta']?->toDateString() }}" max="{{ $hoy->toDateString() }}" class="rs-control" aria-label="Hasta" data-auto>
            <select name="user_id" class="rs-control rs-control--wide" aria-label="Responsable" data-auto>
                <option value="">Todos los responsables</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected($filtros['user_id'] === $usuario->id)>{{ $usuario->name }} · {{ $usuario->email }}</option>
                @endforeach
            </select>
            @if ($filtros['todo'])
                <input type="hidden" name="rango" value="todo">
            @endif
            @if ($filtros['user_id'])
                <a href="{{ route('reportes.responsables', array_diff_key($consulta, ['user_id' => 1])) }}" class="rs-clear">Ver todos</a>
            @endif
        </div>
    </form>

    {{-- Resumen --}}
    <section class="rs-stats" aria-label="Resumen">
        <div class="rs-stat">
            <span class="rs-sq rs-sq--blue"><i class="bi bi-cash-stack"></i></span>
            <strong>{{ $dinero($resumen['cobros_monto']) }}</strong>
            <small>Cobrado por servicios · {{ $resumen['cobros_cantidad'] }} {{ $resumen['cobros_cantidad'] === 1 ? 'cobro' : 'cobros' }}</small>
        </div>
        <div class="rs-stat">
            <span class="rs-sq rs-sq--green"><i class="bi bi-bag-check-fill"></i></span>
            <strong>{{ $dinero($resumen['ventas_pagado']) }}</strong>
            <small>Ventas pagadas · {{ $resumen['ventas_cantidad'] }} {{ $resumen['ventas_cantidad'] === 1 ? 'registrada' : 'registradas' }}</small>
        </div>
        <div class="rs-stat">
            <span class="rs-sq rs-sq--orange"><i class="bi bi-play-circle-fill"></i></span>
            <strong>{{ $resumen['servicios_cantidad'] }}</strong>
            <small>{{ $resumen['servicios_cantidad'] === 1 ? 'Servicio registrado' : 'Servicios registrados' }}</small>
        </div>
        <div class="rs-stat">
            <span class="rs-sq rs-sq--{{ $diferencia < 0 ? 'red' : 'gray' }}"><i class="bi bi-safe2-fill"></i></span>
            <strong class="{{ $diferencia < 0 ? 'rs-neg' : ($diferencia > 0 ? 'rs-pos' : '') }}">{{ $dinero($diferencia) }}</strong>
            <small>Diferencia en cierres · {{ $resumen['cajas_gestionadas'] }} {{ $resumen['cajas_gestionadas'] === 1 ? 'apertura o cierre' : 'aperturas y cierres' }}</small>
        </div>
    </section>

    @if ($haySinResponsable)
        <p class="rs-note"><i class="bi bi-info-circle-fill" aria-hidden="true"></i> "Sin registrar" agrupa operaciones antiguas guardadas sin responsable, o de usuarios ya eliminados.</p>
    @endif

    <div class="rs-grid">
        {{-- Ventas --}}
        <section class="rs-card">
            <header class="rs-card__head">
                <span class="rs-sq rs-sq--sm rs-sq--green"><i class="bi bi-bag-check-fill"></i></span>
                <div>
                    <h2>Ventas</h2>
                    <p>Quién las registró y cuánto falta cobrar.</p>
                </div>
            </header>
            <div class="rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>Responsable</th><th class="rs-num">Ventas</th><th class="rs-num">Pagado</th><th class="rs-num">Por cobrar</th></tr></thead>
                    <tbody>
                        @forelse ($ventasPorResponsable as $fila)
                            <tr>
                                <td class="rs-who"><strong>{{ $fila->responsable }}</strong>@if ($persona($fila))<small>{{ $persona($fila) }}</small>@endif</td>
                                <td class="rs-num">{{ $fila->cantidad_ventas }}</td>
                                <td class="rs-num">{{ $dinero($fila->total_pagado) }}</td>
                                <td class="rs-num {{ $fila->pendientes > 0 ? 'rs-neg' : 'rs-muted' }}">{{ $dinero((float) $fila->total_vendido - (float) $fila->total_pagado) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="rs-empty">Sin ventas en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Cobros --}}
        <section class="rs-card">
            <header class="rs-card__head">
                <span class="rs-sq rs-sq--sm rs-sq--blue"><i class="bi bi-cash-stack"></i></span>
                <div>
                    <h2>Cobros de servicios</h2>
                    <p>Lo que entró a caja, ya descontado el vuelto.</p>
                </div>
            </header>
            <div class="rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>Responsable</th><th class="rs-num">Cobros</th><th class="rs-num">Cobrado</th><th class="rs-num">Vuelto</th></tr></thead>
                    <tbody>
                        @forelse ($cobrosPorResponsable as $fila)
                            <tr>
                                <td class="rs-who"><strong>{{ $fila->responsable }}</strong>@if ($persona($fila))<small>{{ $persona($fila) }}</small>@endif</td>
                                <td class="rs-num">{{ $fila->cantidad_cobros }}</td>
                                <td class="rs-num">{{ $dinero($fila->total_cobrado) }}</td>
                                <td class="rs-num rs-muted">{{ $dinero($fila->vuelto_entregado) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="rs-empty">Sin cobros en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Servicios --}}
        <section class="rs-card">
            <header class="rs-card__head">
                <span class="rs-sq rs-sq--sm rs-sq--orange"><i class="bi bi-play-circle-fill"></i></span>
                <div>
                    <h2>Servicios</h2>
                    <p>El total no incluye cortesías ni cancelados.</p>
                </div>
            </header>
            <div class="rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>Responsable</th><th class="rs-num">Servicios</th><th class="rs-num">Total</th><th class="rs-num">Cortesías</th><th class="rs-num">Cancelados</th></tr></thead>
                    <tbody>
                        @forelse ($serviciosPorResponsable as $fila)
                            <tr>
                                <td class="rs-who"><strong>{{ $fila->responsable }}</strong>@if ($persona($fila))<small>{{ $persona($fila) }}</small>@endif</td>
                                <td class="rs-num">{{ $fila->cantidad_servicios }}</td>
                                <td class="rs-num">{{ $dinero($fila->total_servicios) }}</td>
                                <td class="rs-num {{ $fila->servicios_cortesia > 0 ? '' : 'rs-muted' }}">{{ $fila->servicios_cortesia }}</td>
                                <td class="rs-num {{ $fila->servicios_cancelados > 0 ? 'rs-neg' : 'rs-muted' }}">{{ $fila->servicios_cancelados }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="rs-empty">Sin servicios en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Caja --}}
        <section class="rs-card">
            <header class="rs-card__head">
                <span class="rs-sq rs-sq--sm rs-sq--indigo"><i class="bi bi-safe2-fill"></i></span>
                <div>
                    <h2>Caja</h2>
                    <p>Ingresos y diferencia de los cierres del periodo.</p>
                </div>
            </header>
            <div class="rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>Responsable</th><th class="rs-num">Aperturas</th><th class="rs-num">Cierres</th><th class="rs-num">Ingresos</th><th class="rs-num">Diferencia</th></tr></thead>
                    <tbody>
                        @forelse ($cajaPorResponsable as $fila)
                            @php $diff = (float) $fila->diferencia_total; @endphp
                            <tr>
                                <td class="rs-who"><strong>{{ $fila->responsable }}</strong>@if ($persona($fila))<small>{{ $persona($fila) }}</small>@endif</td>
                                <td class="rs-num">{{ $fila->aperturas }}</td>
                                <td class="rs-num">{{ $fila->cierres }}</td>
                                <td class="rs-num">{{ $dinero($fila->total_ingresos) }}</td>
                                <td class="rs-num {{ $diff < 0 ? 'rs-neg' : ($diff > 0 ? 'rs-pos' : 'rs-muted') }}">{{ $dinero($diff) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="rs-empty">Sin movimientos de caja en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Actividad --}}
    @if ($usuarioSeleccionado && auth()->user()?->can('audit.view'))
        <section class="rs-card rs-activity">
            <header class="rs-card__head">
                <span class="rs-sq rs-sq--sm rs-sq--gray"><i class="bi bi-clock-history"></i></span>
                <div>
                    <h2>Actividad de {{ $usuarioSeleccionado->name }}</h2>
                    <p>Últimas acciones de esta cuenta en el periodo.</p>
                </div>
            </header>
            <div class="rs-table-wrap">
                <table class="rs-table">
                    <thead><tr><th>Fecha</th><th>Acción</th><th>Sobre</th></tr></thead>
                    <tbody>
                        @forelse ($movimientosUsuario as $movimiento)
                            <tr>
                                <td class="rs-nowrap rs-muted">{{ $movimiento->created_at?->copy()->timezone('America/Lima')->format('d/m/Y h:i A') }}</td>
                                <td>{{ \App\Http\Controllers\AuditLogController::ACCIONES[$movimiento->action] ?? ucfirst(str_replace(['.', '_', '-'], ' ', (string) $movimiento->action)) }}</td>
                                <td class="rs-muted">{{ $movimiento->subject_label ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="rs-empty">Sin actividad en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@stop

@push('css')
<style>
    .rs { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }
    .rs-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .rs-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .rs-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .rs-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }
    .rs-head__actions { display: flex; gap: 8px; }

    body.hp-app-shell .hp-main .rs-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; }
    body.hp-app-shell .hp-main .rs-btn--green { background: rgba(52, 199, 89, .14) !important; color: #248a3d !important; }
    body.hp-app-shell .hp-main .rs-btn--red { background: rgba(255, 59, 48, .12) !important; color: #d70015 !important; }
    body.hp-app-shell .hp-main .rs-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .rs-btn--green { color: #30d158 !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .rs-btn--red { color: #ff6961 !important; }

    .rs-card { overflow: hidden; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }

    /* Filtros */
    .rs-filters { display: grid; gap: 12px; margin-bottom: 14px; padding: 14px; overflow: visible; }
    .rs-presets { display: inline-flex; justify-self: start; max-width: 100%; padding: 2px; border-radius: 10px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .rs-preset { padding: 5px 14px; border-radius: 8px; color: var(--hp-ink) !important; font-size: 13.5px; font-weight: 500; text-decoration: none !important; white-space: nowrap; }
    .rs-preset.is-active { background: var(--hp-surface); font-weight: 600; box-shadow: 0 1px 3px rgba(0, 0, 0, .14); }
    html[data-hp-theme="dark"] .rs-preset.is-active { background: rgba(120, 120, 128, .4); }
    .rs-filters__row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    body.hp-app-shell .hp-main .rs-control { width: auto; height: 40px; padding: 0 12px; border: 0; border-radius: 12px; background-color: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; box-shadow: none; }
    body.hp-app-shell .hp-main .rs-control:focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    body.hp-app-shell .hp-main .rs-control--wide { flex: 0 1 380px; min-width: 0; }
    .rs-clear { color: var(--hp-primary) !important; font-size: 13.5px; font-weight: 600; white-space: nowrap; }

    /* Resumen */
    .rs-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .rs-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); column-gap: 12px; align-items: center; padding: 14px 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .rs-stat .rs-sq { grid-row: span 2; }
    .rs-stat strong { color: var(--hp-ink); font-size: 22px; font-weight: 700; line-height: 1.15; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .rs-stat small { color: var(--hp-muted); font-size: 12.5px; line-height: 1.25; }
    .rs-stat strong.rs-neg { color: #d70015; }
    .rs-stat strong.rs-pos { color: #248a3d; }
    html[data-hp-theme="dark"] .rs-stat strong.rs-neg { color: #ff6961; }
    html[data-hp-theme="dark"] .rs-stat strong.rs-pos { color: #30d158; }
    .rs-sq { flex: none; display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; color: #fff; font-size: 15px; }
    .rs-sq--sm { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
    .rs-sq--green { background: var(--ios-green, #34c759); }
    .rs-sq--blue { background: var(--ios-blue, #007aff); }
    .rs-sq--orange { background: var(--ios-orange, #ff9500); }
    .rs-sq--indigo { background: var(--ios-indigo, #5856d6); }
    .rs-sq--red { background: var(--ios-red, #ff3b30); }
    .rs-sq--gray { background: #8e8e93; }

    .rs-note { display: flex; align-items: flex-start; gap: 7px; margin: 0 4px 12px; color: var(--hp-muted); font-size: 13px; }

    /* Tablas */
    .rs-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; align-items: start; }
    .rs-activity { margin-top: 14px; }
    .rs-card__head { display: flex; align-items: center; gap: 10px; padding: 14px 16px; border-bottom: 1px solid var(--hp-border); }
    .rs-card__head h2 { margin: 0; color: var(--hp-ink); font-size: 15.5px; font-weight: 650; }
    .rs-card__head p { margin: 1px 0 0; color: var(--hp-muted); font-size: 12.5px; }
    .rs-table-wrap { overflow-x: auto; }
    .rs-table { width: 100%; border-collapse: collapse; }
    .rs-table th { padding: 10px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12.5px; font-weight: 600; text-align: left; white-space: nowrap; }
    .rs-table td { padding: 9px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 14px; vertical-align: middle; }
    .rs-table tbody tr:last-child td { border-bottom: 0; }
    .rs-table tbody tr:hover td { background: rgba(var(--hp-primary-rgb), .05); }
    .rs-table .rs-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .rs-who { min-width: 150px; }
    .rs-who strong { display: block; font-weight: 600; font-size: 13.5px; }
    .rs-who small { display: block; color: var(--hp-muted); font-size: 12px; overflow-wrap: anywhere; }
    .rs-nowrap { white-space: nowrap; }
    .rs-table td.rs-muted { color: var(--hp-muted); }
    .rs-table td.rs-neg { color: #d70015; font-weight: 600; }
    .rs-table td.rs-pos { color: #248a3d; font-weight: 600; }
    html[data-hp-theme="dark"] .rs-table td.rs-neg { color: #ff6961; }
    html[data-hp-theme="dark"] .rs-table td.rs-pos { color: #30d158; }
    .rs-table td.rs-empty { padding: 24px 14px; color: var(--hp-muted); font-size: 13.5px; text-align: center; }

    /* Dos columnas solo si las cinco cifras de cada tabla caben sin desplazarse */
    @media (max-width: 1599.98px) {
        .rs-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 767.98px) {
        .rs-head__title { font-size: 26px; }
        .rs-head__actions { flex-basis: 100%; }
        body.hp-app-shell .hp-main .rs-head__actions .rs-btn { flex: 1; padding: 0 8px; }
        .rs-presets { justify-self: stretch; }
        .rs-preset { flex: 1; text-align: center; }
        body.hp-app-shell .hp-main .rs-control { flex: 1 1 calc(50% - 4px); width: 0; }
        body.hp-app-shell .hp-main .rs-control--wide { flex-basis: 100%; }
        .rs-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rs-stat { padding: 12px; column-gap: 9px; }
        .rs-stat strong { font-size: 17px; }
        .rs-stat .rs-sq { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
        .rs-table th, .rs-table td { padding-left: 10px; padding-right: 8px; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const form = document.getElementById('rsFiltros');
        form.querySelectorAll('[data-auto]').forEach(function (campo) {
            campo.addEventListener('change', function () {
                const todo = form.querySelector('[name=rango]');
                if (todo && campo.type === 'date') todo.remove();
                form.requestSubmit();
            });
        });
    })();
</script>
@endpush

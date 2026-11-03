@extends('layouts.admin')

@section('title', 'Panel supervisor')

@section('content')
@php
    $dinero = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $hora = fn ($valor) => $valor ? \Illuminate\Support\Carbon::parse($valor)->format('h:i A') : '—';
    $cantidadCajas = $cajasAbiertas->count();
    $iconoModulo = collect(\App\Http\Controllers\AuditLogController::MODULOS);
@endphp

<div class="pn">
    <header class="pn-head">
        <div>
            <span class="pn-head__eyebrow"><i class="bi bi-binoculars-fill"></i> Supervisión</span>
            <h1 class="pn-head__title">Panel supervisor</h1>
            <p class="pn-head__sub">Cómo va el día: caja, salas y lo que necesita tu atención.</p>
        </div>
        <div class="pn-head__actions">
            <a href="{{ route('supervision.alertas') }}" class="pn-btn pn-btn--orange"><i class="bi bi-bell-fill"></i> Alertas</a>
            <a href="{{ route('reportes.responsables') }}" class="pn-btn pn-btn--tinted"><i class="bi bi-bar-chart-fill"></i> Por responsable</a>
        </div>
    </header>

    {{-- Resumen --}}
    <section class="pn-stats" aria-label="Resumen del día">
        <div class="pn-stat">
            <span class="pn-sq pn-sq--green"><i class="bi bi-cash-stack"></i></span>
            <strong>{{ $dinero($ingresosHoy) }}</strong>
            <small>Ingresos de hoy · {{ $cobrosHoyCantidad }} {{ $cobrosHoyCantidad === 1 ? 'cobro' : 'cobros' }}, {{ $ventasHoyCantidad }} {{ $ventasHoyCantidad === 1 ? 'venta' : 'ventas' }}</small>
        </div>
        <a href="#pn-cajas" class="pn-stat pn-stat--link">
            <span class="pn-sq pn-sq--{{ $cantidadCajas ? 'blue' : 'gray' }}"><i class="bi bi-safe2-fill"></i></span>
            <strong>{{ $cantidadCajas }}</strong>
            <small>{{ $cantidadCajas === 1 ? 'Caja abierta' : 'Cajas abiertas' }}</small>
        </a>
        <a href="#pn-servicios" class="pn-stat pn-stat--link">
            <span class="pn-sq pn-sq--{{ $serviciosActivosCantidad ? 'purple' : 'gray' }}"><i class="bi bi-play-circle-fill"></i></span>
            <strong>{{ $serviciosActivosCantidad }}</strong>
            <small>{{ $serviciosActivosCantidad === 1 ? 'Servicio sin cobrar' : 'Servicios sin cobrar' }}</small>
        </a>
        <a href="{{ route('supervision.alertas') }}" class="pn-stat pn-stat--link">
            <span class="pn-sq pn-sq--{{ $alertasActivas ? 'red' : 'gray' }}"><i class="bi bi-exclamation-lg"></i></span>
            <strong>{{ $alertasActivas }}</strong>
            <small>{{ $alertasActivas === 1 ? 'Alerta activa' : 'Alertas activas' }}</small>
        </a>
    </section>

    <div class="pn-layout">
        <div class="pn-col">
            {{-- Cajas --}}
            <section class="pn-card" id="pn-cajas">
                <header class="pn-card__head">
                    <h2>Cajas abiertas</h2>
                    @can('cash.view')
                        <a href="{{ route('caja.reporte-diario') }}" class="pn-link">Reporte diario</a>
                    @endcan
                </header>
                @forelse ($cajasAbiertas as $item)
                    @php $r = $item->resumen; @endphp
                    <article class="pn-cash">
                        <div class="pn-cash__top">
                            <span class="pn-avatar">{{ mb_strtoupper(mb_substr($item->caja->usuarioApertura?->name ?? '?', 0, 1)) }}</span>
                            <div class="pn-cash__who">
                                <strong>{{ $item->caja->usuarioApertura?->name ?? 'Usuario eliminado' }}</strong>
                                <small>Abrió el {{ $r['desde']->format('d/m/Y h:i A') }} · {{ $item->duracion }}</small>
                            </div>
                            @if ($item->extendida)
                                <span class="pn-pill pn-pill--red"><i class="bi bi-clock-fill" aria-hidden="true"></i> Pendiente de cierre</span>
                            @else
                                <span class="pn-pill pn-pill--green">En turno</span>
                            @endif
                        </div>
                        <dl class="pn-cash__data">
                            <div><dt>Monto inicial</dt><dd>{{ $dinero($item->caja->monto_apertura) }}</dd></div>
                            <div><dt>Efectivo</dt><dd>{{ $dinero($r['ingresos_efectivo']) }}</dd></div>
                            <div><dt>Yape / Plin</dt><dd>{{ $dinero($r['ingresos_yape']) }}</dd></div>
                            @if ((float) $r['ingresos_otros'] + (float) $r['ingresos_sin_metodo'] > 0)
                                <div><dt>Otros</dt><dd>{{ $dinero((float) $r['ingresos_otros'] + (float) $r['ingresos_sin_metodo']) }}</dd></div>
                            @endif
                            <div class="is-strong"><dt>Total ingresos</dt><dd>{{ $dinero($r['total_ingresos']) }}</dd></div>
                            <div class="is-strong"><dt>Efectivo esperado en caja</dt><dd>{{ $dinero($r['saldo_esperado_efectivo']) }}</dd></div>
                        </dl>
                    </article>
                @empty
                    <p class="pn-empty"><i class="bi bi-lock-fill"></i> No hay ninguna caja abierta.</p>
                @endforelse
            </section>

            {{-- Servicios --}}
            <section class="pn-card" id="pn-servicios">
                <header class="pn-card__head">
                    <h2>Servicios sin cobrar</h2>
                    @can('services.view')
                        <a href="{{ route('alquileres.index') }}" class="pn-link">Ver servicios</a>
                    @endcan
                </header>
                @if ($serviciosActivos->isEmpty())
                    <p class="pn-empty"><i class="bi bi-check-circle-fill"></i> Ningún servicio pendiente de cobro.</p>
                @else
                    <div class="pn-table-wrap">
                        <table class="pn-table">
                            <thead>
                                <tr>
                                    <th>Cliente y película</th>
                                    <th>Sala</th>
                                    <th>Horario</th>
                                    <th class="pn-col-user">Registró</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($serviciosActivos as $servicio)
                                    <tr>
                                        <td>
                                            <strong>{{ $servicio->cliente ?: 'Sin nombre' }}</strong>
                                            <small>{{ $servicio->pelicula->titulo ?? 'Sin película' }}</small>
                                        </td>
                                        <td>{{ $servicio->sala->nombre ?? '—' }}</td>
                                        <td class="pn-nowrap">{{ $hora($servicio->hora_entrada) }} – {{ $hora($servicio->hora_salida) }}</td>
                                        <td class="pn-col-user">{{ $servicio->registradoPor?->name ?? 'Sin registrar' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($serviciosActivosCantidad > $serviciosActivos->count())
                        <p class="pn-more">Se muestran {{ $serviciosActivos->count() }} de {{ $serviciosActivosCantidad }}.</p>
                    @endif
                @endif
            </section>
        </div>

        <div class="pn-col">
            {{-- Alertas --}}
            <section class="pn-card">
                <header class="pn-card__head">
                    <h2>Para revisar</h2>
                    <a href="{{ route('supervision.alertas') }}" class="pn-link">Ver detalle</a>
                </header>
                <div class="pn-list">
                    @foreach ($alertasDestacadas as $alerta)
                        <a href="{{ route('supervision.alertas') }}{{ $alerta['ancla'] }}" class="pn-row">
                            <span class="pn-sq pn-sq--sm pn-sq--{{ $alerta['cantidad'] > 0 ? $alerta['color'] : 'gray' }}"><i class="bi {{ $alerta['icono'] }}" aria-hidden="true"></i></span>
                            <span class="pn-row__copy">
                                <strong>{{ $alerta['titulo'] }}</strong>
                                <small>{{ $alerta['descripcion'] }}</small>
                            </span>
                            @if ($alerta['cantidad'] > 0)
                                <span class="pn-count">{{ $alerta['cantidad'] }}</span>
                            @else
                                <i class="bi bi-check-circle-fill pn-ok" aria-label="Sin alertas"></i>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>

            {{-- Actividad --}}
            @can('audit.view')
                <section class="pn-card">
                    <header class="pn-card__head">
                        <h2>Actividad reciente</h2>
                        <a href="{{ route('audit-logs.index') }}" class="pn-link">Auditoría</a>
                    </header>
                    <div class="pn-list">
                        @forelse ($actividadReciente as $log)
                            @php $modulo = $iconoModulo->get(explode('.', (string) $log->action)[0]); @endphp
                            <div class="pn-row pn-row--static">
                                <span class="pn-dot pn-dot--{{ $modulo[2] ?? 'gray' }}" aria-hidden="true"></span>
                                <span class="pn-row__copy">
                                    <strong>{{ \App\Http\Controllers\AuditLogController::ACCIONES[$log->action] ?? ucfirst(str_replace(['.', '_', '-'], ' ', (string) $log->action)) }}</strong>
                                    <small>{{ $log->actor?->name ?? 'Sistema' }} · {{ $log->created_at?->copy()->timezone('America/Lima')->format('d/m h:i A') }}</small>
                                </span>
                            </div>
                        @empty
                            <p class="pn-empty">Sin actividad registrada.</p>
                        @endforelse
                    </div>
                </section>
            @endcan
        </div>
    </div>
</div>
@stop

@push('css')
<style>
    .pn { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }
    .pn-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .pn-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .pn-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .pn-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }
    .pn-head__actions { display: flex; flex-wrap: wrap; gap: 8px; }

    body.hp-app-shell .hp-main .pn-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; }
    body.hp-app-shell .hp-main .pn-btn--orange { background: rgba(255, 149, 0, .15) !important; color: #b35c00 !important; }
    body.hp-app-shell .hp-main .pn-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .pn-btn--orange { color: #ffb340 !important; }

    /* Resumen */
    .pn-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .pn-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); column-gap: 12px; align-items: center; padding: 14px 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); text-decoration: none !important; }
    .pn-stat .pn-sq { grid-row: span 2; }
    .pn-stat strong { color: var(--hp-ink); font-size: 22px; font-weight: 700; line-height: 1.15; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .pn-stat small { color: var(--hp-muted); font-size: 12.5px; line-height: 1.25; }
    .pn-stat--link { transition: transform .15s ease; }
    .pn-stat--link:hover { transform: translateY(-1px); }

    .pn-sq { flex: none; display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; color: #fff; font-size: 15px; }
    .pn-sq--sm { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
    .pn-sq--green { background: var(--ios-green, #34c759); }
    .pn-sq--blue { background: var(--ios-blue, #007aff); }
    .pn-sq--purple { background: var(--ios-purple, #af52de); }
    .pn-sq--red { background: var(--ios-red, #ff3b30); }
    .pn-sq--orange { background: var(--ios-orange, #ff9500); }
    .pn-sq--indigo { background: var(--ios-indigo, #5856d6); }
    .pn-sq--yellow { background: #e6a700; }
    .pn-sq--gray { background: #8e8e93; }

    /* Columnas */
    .pn-layout { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 14px; align-items: start; }
    .pn-col { display: grid; gap: 14px; min-width: 0; }
    .pn-card { overflow: hidden; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); scroll-margin-top: 90px; }
    .pn-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 18px; border-bottom: 1px solid var(--hp-border); }
    .pn-card__head h2 { margin: 0; color: var(--hp-ink); font-size: 16px; font-weight: 650; }
    .pn-link { flex: none; color: var(--hp-primary) !important; font-size: 13px; font-weight: 600; text-decoration: none !important; }
    .pn-link:hover { text-decoration: underline !important; }
    .pn-empty { display: flex; align-items: center; justify-content: center; gap: 7px; margin: 0; padding: 24px 14px; color: var(--hp-muted); font-size: 13.5px; text-align: center; }
    .pn-empty .bi-check-circle-fill { color: var(--ios-green, #34c759); }

    /* Caja */
    .pn-cash { padding: 14px 18px; }
    .pn-cash + .pn-cash { border-top: 1px solid var(--hp-border); }
    .pn-cash__top { display: flex; align-items: center; gap: 11px; margin-bottom: 10px; }
    .pn-avatar { flex: none; display: grid; place-items: center; width: 38px; height: 38px; border-radius: 50%; background: rgba(var(--hp-primary-rgb), .14); color: var(--hp-primary); font-size: 15px; font-weight: 700; }
    .pn-cash__who { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .pn-cash__who strong { color: var(--hp-ink); font-size: 14.5px; font-weight: 600; overflow-wrap: anywhere; }
    .pn-cash__who small { color: var(--hp-muted); font-size: 12.5px; }
    .pn-cash__data { margin: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 24px; }
    .pn-cash__data > div { display: flex; justify-content: space-between; gap: 12px; padding: 5px 0; border-bottom: 1px solid var(--hp-border); font-size: 13.5px; }
    .pn-cash__data dt { color: var(--hp-muted); font-weight: 400; }
    .pn-cash__data dd { margin: 0; color: var(--hp-ink); font-weight: 500; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .pn-cash__data .is-strong { border-bottom: 0; }
    .pn-cash__data .is-strong dt { color: var(--hp-ink); font-weight: 600; }
    .pn-cash__data .is-strong dd { font-weight: 700; }

    .pn-pill { flex: none; display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    .pn-pill--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .pn-pill--red { background: rgba(255, 59, 48, .12); color: #d70015; }
    html[data-hp-theme="dark"] .pn-pill--green { color: #30d158; }
    html[data-hp-theme="dark"] .pn-pill--red { color: #ff6961; }

    /* Listas */
    .pn-list { padding: 5px; }
    .pn-row { display: flex; align-items: center; gap: 11px; padding: 8px 10px; border-radius: 12px; color: inherit !important; text-decoration: none !important; }
    a.pn-row:hover { background: rgba(var(--hp-primary-rgb), .08); }
    .pn-row__copy { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .pn-row__copy strong { color: var(--hp-ink); font-size: 14px; font-weight: 600; }
    .pn-row__copy small { color: var(--hp-muted); font-size: 12.5px; line-height: 1.3; }
    .pn-count { flex: none; min-width: 26px; padding: 2px 8px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 13px; font-weight: 700; text-align: center; font-variant-numeric: tabular-nums; }
    .pn-ok { flex: none; color: var(--ios-green, #34c759); font-size: 16px; }
    .pn-dot { flex: none; width: 8px; height: 8px; margin: 0 4px; border-radius: 50%; background: #8e8e93; }
    .pn-dot--blue { background: var(--ios-blue, #007aff); }
    .pn-dot--teal { background: var(--ios-teal, #30b0c7); }
    .pn-dot--indigo { background: var(--ios-indigo, #5856d6); }
    .pn-dot--purple { background: var(--ios-purple, #af52de); }
    .pn-dot--red { background: var(--ios-red, #ff3b30); }
    .pn-dot--orange { background: var(--ios-orange, #ff9500); }
    .pn-dot--green { background: var(--ios-green, #34c759); }
    .pn-dot--pink { background: var(--ios-pink, #ff2d55); }

    /* Servicios */
    .pn-table-wrap { overflow-x: auto; }
    .pn-table { width: 100%; border-collapse: collapse; }
    .pn-table th { padding: 10px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12.5px; font-weight: 600; text-align: left; white-space: nowrap; }
    .pn-table td { padding: 9px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 14px; vertical-align: middle; }
    .pn-table tbody tr:last-child td { border-bottom: 0; }
    .pn-table td strong { display: block; font-weight: 600; }
    .pn-table td small { display: block; color: var(--hp-muted); font-size: 12.5px; }
    .pn-nowrap { white-space: nowrap; }
    .pn-more { margin: 0; padding: 8px 14px 12px; color: var(--hp-muted); font-size: 12.5px; }

    @media (max-width: 1099.98px) {
        .pn-layout { grid-template-columns: minmax(0, 1fr); }
        .pn-col-user { display: none; }
    }
    @media (max-width: 767.98px) {
        .pn-head__title { font-size: 26px; }
        .pn-head__actions { flex-basis: 100%; }
        body.hp-app-shell .hp-main .pn-head__actions .pn-btn { flex: 1; }
        .pn-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pn-stat { padding: 12px; column-gap: 9px; }
        .pn-stat strong { font-size: 18px; }
        .pn-stat .pn-sq { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
        .pn-cash__top { flex-wrap: wrap; }
        .pn-cash__who { flex-basis: calc(100% - 49px); }
        .pn-cash__data { grid-template-columns: minmax(0, 1fr); }
        .pn-cash__data .is-strong:first-of-type { border-top: 1px solid var(--hp-border); }
        .pn-table td, .pn-table th { padding-left: 12px; padding-right: 8px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .pn-stat--link { transition: none; }
    }
</style>
@endpush

@extends('layouts.admin')

@section('title', 'Reporte de ingresos')

@section('content')
@php
    $hoy = now('America/Lima');
    $desde = $filtros['desde'];
    $hasta = $filtros['hasta'];
    $q = array_filter(['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(), 'metodo' => $filtros['metodo']]);
    $presets = [
        'Hoy' => [$hoy->toDateString(), $hoy->toDateString()],
        'Ayer' => [$hoy->copy()->subDay()->toDateString(), $hoy->copy()->subDay()->toDateString()],
        '7 días' => [$hoy->copy()->subDays(6)->toDateString(), $hoy->toDateString()],
        'Este mes' => [$hoy->copy()->startOfMonth()->toDateString(), $hoy->toDateString()],
        'Mes pasado' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
    ];
    $metodoInfo = [
        'efectivo' => ['Efectivo', 'fa-money-bill-wave', 'green'],
        'yape' => ['Yape', 'fa-mobile-alt', 'purple'],
        'plin' => ['Plin', 'fa-mobile-alt', 'teal'],
        'tarjeta' => ['Tarjeta', 'fa-credit-card', 'blue'],
        'transferencia' => ['Transferencia', 'fa-university', 'indigo'],
        'cumple' => ['Cortesía', 'fa-birthday-cake', 'pink'],
        'sin_registrar' => ['Sin registrar', 'fa-question', 'gray'],
    ];
    $rangoTexto = $desde->isSameDay($hasta)
        ? ($desde->isSameDay($hoy) ? 'Hoy, ' : ($desde->isSameDay($hoy->copy()->subDay()) ? 'Ayer, ' : '')) . $desde->translatedFormat('l j \d\e F')
        : $desde->format('d/m/Y') . ' – ' . $hasta->format('d/m/Y');
    $pct = fn ($v) => $resumen['total'] > 0 ? round($v * 100 / $resumen['total']) : 0;
    $var = $resumen['variacion'];
@endphp

<div class="rp">
    <header class="rp-head">
        <div>
            <span class="rp-head__eyebrow">Reportes</span>
            <h1 class="rp-head__title">Ingresos</h1>
            <p class="rp-head__sub">{{ ucfirst($rangoTexto) }}@if($filtros['metodo']) · solo {{ $metodoInfo[$filtros['metodo']][0] ?? $filtros['metodo'] }}@endif</p>
        </div>
        <a href="{{ route('reporte.excel', $q) }}" class="rp-btn rp-btn--green"><i class="fas fa-file-excel"></i> Exportar Excel</a>
    </header>

    @if (session('error'))
        <div class="rp-toast"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif

    {{-- Filtros --}}
    <section class="rp-card rp-filters">
        <div class="rp-chips">
            @foreach ($presets as $texto => [$d, $h])
                <a href="{{ route('reporte.index', array_filter(['desde' => $d, 'hasta' => $h, 'metodo' => $filtros['metodo']])) }}"
                   class="rp-chip {{ $desde->toDateString() === $d && $hasta->toDateString() === $h ? 'is-active' : '' }}">{{ $texto }}</a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('reporte.index') }}" class="rp-form">
            <label class="rp-field"><span>Desde</span><input type="date" name="desde" value="{{ $desde->toDateString() }}" max="{{ $hoy->toDateString() }}"></label>
            <label class="rp-field"><span>Hasta</span><input type="date" name="hasta" value="{{ $hasta->toDateString() }}" max="{{ $hoy->toDateString() }}"></label>
            <label class="rp-field">
                <span>Método de pago</span>
                <select name="metodo">
                    <option value="">Todos</option>
                    @foreach ($metodos as $clave => $texto)
                        <option value="{{ $clave }}" @selected($filtros['metodo'] === $clave)>{{ $texto }}</option>
                    @endforeach
                    <option value="sin_registrar" @selected($filtros['metodo'] === 'sin_registrar')>Sin registrar</option>
                </select>
            </label>
            <button type="submit" class="rp-btn rp-btn--primary"><i class="fas fa-search"></i> Ver</button>
        </form>
    </section>

    {{-- Total destacado + desglose --}}
    <section class="rp-kpis">
        <div class="rp-total">
            <span class="rp-total__label">Total cobrado</span>
            <strong class="rp-total__value">S/ {{ number_format($resumen['total'], 2) }}</strong>
            <span class="rp-total__cmp">
                @if ($var !== null)
                    <span class="rp-trend {{ $var >= 0 ? 'is-up' : 'is-down' }}"><i class="fas fa-arrow-{{ $var >= 0 ? 'up' : 'down' }}"></i> {{ abs($var) }}%</span>
                    frente a S/ {{ number_format($resumen['anterior'], 2) }} {{ $resumen['dias'] === 1 ? 'el día anterior' : 'los ' . $resumen['dias'] . ' días anteriores' }}
                @else
                    Sin ingresos en el periodo anterior para comparar
                @endif
            </span>
            <div class="rp-split" aria-hidden="true">
                <i style="width: {{ $pct($resumen['servicios']) }}%"></i><i style="width: {{ $pct($resumen['productos']) }}%"></i>
            </div>
            <div class="rp-split__legend">
                <span><b class="dot dot--svc"></b> Servicios {{ $pct($resumen['servicios']) }}%</span>
                <span><b class="dot dot--prd"></b> Productos {{ $pct($resumen['productos']) }}%</span>
            </div>
        </div>
        <div class="rp-stat">
            <span class="rp-sq rp-sq--blue"><i class="fas fa-film"></i></span>
            <span class="rp-stat__value">S/ {{ number_format($resumen['servicios'], 2) }}</span>
            <span class="rp-stat__label">{{ $resumen['n_servicios'] }} {{ $resumen['n_servicios'] === 1 ? 'servicio' : 'servicios' }}</span>
        </div>
        <div class="rp-stat">
            <span class="rp-sq rp-sq--orange"><i class="fas fa-shopping-bag"></i></span>
            <span class="rp-stat__value">S/ {{ number_format($resumen['productos'], 2) }}</span>
            <span class="rp-stat__label">{{ $resumen['n_ventas'] }} {{ $resumen['n_ventas'] === 1 ? 'venta' : 'ventas' }} de productos</span>
        </div>
        <div class="rp-stat">
            <span class="rp-sq rp-sq--purple"><i class="fas fa-receipt"></i></span>
            <span class="rp-stat__value">S/ {{ number_format($resumen['promedio'], 2) }}</span>
            <span class="rp-stat__label">Ticket promedio</span>
        </div>
        <div class="rp-stat">
            <span class="rp-sq rp-sq--pink"><i class="fas fa-tags"></i></span>
            <span class="rp-stat__value">S/ {{ number_format($resumen['descuentos'], 2) }}</span>
            <span class="rp-stat__label">Descuentos · {{ $resumen['cortesias'] }} {{ $resumen['cortesias'] === 1 ? 'cortesía' : 'cortesías' }}</span>
        </div>
    </section>

    <div class="rp-grid">
        {{-- Gráfico --}}
        <section class="rp-card rp-chart">
            <header class="rp-card__head">
                <span class="rp-sq rp-sq--indigo"><i class="fas fa-chart-bar"></i></span>
                <div>
                    <h3>{{ $porHora ? 'Ingresos por hora' : 'Ingresos por día' }}</h3>
                    <p><b class="dot dot--svc"></b> Servicios &nbsp; <b class="dot dot--prd"></b> Productos</p>
                </div>
            </header>
            @if (count($grafico['labels']) > 0 && $resumen['total'] > 0)
                <div class="rp-chart__box"><canvas id="rpChart" aria-label="Ingresos del periodo"></canvas></div>
            @else
                <div class="rp-empty"><span class="rp-sq rp-sq--gray"><i class="fas fa-chart-bar"></i></span><p>Sin ingresos en este rango.</p></div>
            @endif
        </section>

        {{-- Métodos de pago --}}
        <section class="rp-card">
            <header class="rp-card__head">
                <span class="rp-sq rp-sq--green"><i class="fas fa-wallet"></i></span>
                <div><h3>Métodos de pago</h3><p>Cómo pagaron los clientes</p></div>
            </header>
            <div class="rp-list">
                @forelse ($porMetodo as $clave => $monto)
                    @php [$nombre, $icono, $color] = $metodoInfo[$clave] ?? [ucfirst($clave), 'fa-wallet', 'gray']; @endphp
                    <a href="{{ route('reporte.index', array_merge($q, ['metodo' => $clave])) }}" class="rp-row">
                        <span class="rp-sq rp-sq--sm rp-sq--{{ $color }}"><i class="fas {{ $icono }}"></i></span>
                        <div class="rp-row__body">
                            <div class="rp-row__line"><strong>{{ $nombre }}</strong><span>S/ {{ number_format($monto, 2) }}</span></div>
                            <div class="rp-bar"><i class="rp-bar--{{ $color }}" style="width: {{ max($pct($monto), $monto > 0 ? 2 : 0) }}%"></i></div>
                        </div>
                    </a>
                @empty
                    <div class="rp-empty"><p>Sin pagos en este rango.</p></div>
                @endforelse
            </div>
            @if ($filtros['metodo'])
                <a href="{{ route('reporte.index', array_merge($q, ['metodo' => null])) }}" class="rp-link">Ver todos los métodos</a>
            @endif
        </section>
    </div>

    <div class="rp-grid rp-grid--bottom">
        {{-- Movimientos --}}
        <section class="rp-card">
            <header class="rp-card__head">
                <span class="rp-sq rp-sq--blue"><i class="fas fa-list"></i></span>
                <div><h3>Movimientos</h3><p>{{ $movimientos->count() }} {{ $movimientos->count() === 1 ? 'operación' : 'operaciones' }}, de la más reciente a la más antigua</p></div>
            </header>
            <div class="rp-list rp-list--moves" id="rpMoves">
                @forelse ($movimientos as $i => $m)
                    @php [$nombre, , $color] = $metodoInfo[$m['metodo']] ?? [ucfirst($m['metodo']), '', 'gray']; @endphp
                    <a @if($m['url']) href="{{ $m['url'] }}" @endif class="rp-row {{ $i >= 12 ? 'is-extra' : '' }}">
                        <span class="rp-sq rp-sq--sm rp-sq--{{ $m['tipo'] === 'servicio' ? 'blue' : 'orange' }}"><i class="fas {{ $m['tipo'] === 'servicio' ? 'fa-film' : 'fa-shopping-bag' }}"></i></span>
                        <div class="rp-row__body">
                            <div class="rp-row__line">
                                <strong>{{ $m['titulo'] }}</strong>
                                <span>S/ {{ number_format($m['monto'], 2) }}</span>
                            </div>
                            <div class="rp-row__meta">
                                <small title="{{ $m['detalle'] }}">{{ $m['detalle'] ?: '—' }}</small>
                                <small class="rp-row__right">
                                    <span class="rp-tag rp-tag--{{ $color }}">{{ $nombre }}</span>
                                    {{ $desde->isSameDay($hasta) ? $m['fecha']->format('h:i A') : $m['fecha']->format('d/m h:i A') }}
                                </small>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="rp-empty">
                        <span class="rp-sq rp-sq--gray"><i class="fas fa-inbox"></i></span>
                        <p>No hubo ingresos en este rango{{ $filtros['metodo'] ? ' con ese método de pago' : '' }}.</p>
                    </div>
                @endforelse
            </div>
            @if ($movimientos->count() > 12)
                <button type="button" class="rp-link rp-link--btn" id="rpMore">Ver los {{ $movimientos->count() - 12 }} restantes</button>
            @endif
        </section>

        {{-- Productos más vendidos --}}
        <section class="rp-card">
            <header class="rp-card__head">
                <span class="rp-sq rp-sq--orange"><i class="fas fa-trophy"></i></span>
                <div><h3>Más vendidos</h3><p>Productos por unidades</p></div>
            </header>
            <div class="rp-list">
                @forelse ($topProductos as $i => $p)
                    <div class="rp-row">
                        <span class="rp-rank rp-rank--{{ $i + 1 }}">{{ $i + 1 }}</span>
                        <div class="rp-row__body">
                            <div class="rp-row__line"><strong>{{ $p->nombre ?? 'Producto eliminado' }}</strong><span>{{ (int) $p->unidades }} u.</span></div>
                            <small class="rp-muted">S/ {{ number_format($p->importe, 2) }}</small>
                        </div>
                    </div>
                @empty
                    <div class="rp-empty"><p>No se vendieron productos.</p></div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@stop

@section('css')
<style>
    .rp { max-width: 1320px; margin: 0 auto; padding: 4px 0 32px; }

    .rp-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 16px; }
    .rp-head__eyebrow { color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .rp-head__title { margin: 0; color: var(--hp-ink); font-size: 32px; font-weight: 700; letter-spacing: -.03em; }
    .rp-head__sub { margin: 2px 0 0; color: var(--hp-muted); font-size: 14px; }

    body.hp-app-shell .hp-main .rp-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    body.hp-app-shell .hp-main .rp-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .rp-btn--green { background: rgba(52, 199, 89, .14) !important; color: #248a3d !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .rp-btn--green { color: #30d158 !important; }
    .rp-toast { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(255, 59, 48, .12); color: #d70015; font-size: 14px; font-weight: 600; }

    .rp-sq { width: 34px; height: 34px; flex: 0 0 auto; display: inline-grid; place-items: center; border-radius: 10px; color: #fff; font-size: 15px; }
    .rp-sq--sm { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
    .rp-sq--blue, .rp-bar--blue { background: var(--ios-blue, #007aff); }
    .rp-sq--green, .rp-bar--green { background: var(--ios-green, #34c759); }
    .rp-sq--orange, .rp-bar--orange { background: var(--ios-orange, #ff9500); }
    .rp-sq--purple, .rp-bar--purple { background: var(--ios-purple, #af52de); }
    .rp-sq--pink, .rp-bar--pink { background: var(--ios-pink, #ff2d55); }
    .rp-sq--teal, .rp-bar--teal { background: var(--ios-teal, #30b0c7); }
    .rp-sq--indigo, .rp-bar--indigo { background: var(--ios-indigo, #5856d6); }
    .rp-sq--gray, .rp-bar--gray { background: #8e8e93; }

    .rp-card { border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .rp-card__head { display: flex; align-items: flex-start; gap: 12px; padding: 18px 20px 10px; }
    .rp-card__head h3 { margin: 0; color: var(--hp-ink); font-size: 17px; font-weight: 700; }
    .rp-card__head p { margin: 2px 0 0; color: var(--hp-muted); font-size: 13px; }
    .dot { display: inline-block; width: 8px; height: 8px; margin-right: 3px; border-radius: 50%; vertical-align: 1px; }
    .dot--svc { background: var(--hp-primary); }
    .dot--prd { background: var(--ios-orange, #ff9500); }

    /* Filtros */
    .rp-filters { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 16px; padding: 14px 16px; }
    .rp-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    body.hp-app-shell .hp-main .rp-chip { padding: 7px 14px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 13px; font-weight: 500; text-decoration: none; }
    body.hp-app-shell .hp-main .rp-chip.is-active { background: var(--hp-primary); color: #fff; }
    .rp-form { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 8px; }
    .rp-field { display: flex; flex-direction: column; gap: 4px; margin: 0; }
    .rp-field > span { padding-left: 4px; color: var(--hp-muted); font-size: 12px; font-weight: 500; }
    body.hp-app-shell .hp-main .rp-field :is(input, select) { box-sizing: border-box; height: 38px !important; min-height: 0 !important; padding: 0 12px !important; border: 0 !important; border-radius: 10px !important; background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink); font-size: 14px; font-weight: 400 !important; box-shadow: none; outline: 0; }

    /* KPIs */
    .rp-kpis { display: grid; grid-template-columns: minmax(0, 1.6fr) repeat(2, minmax(0, 1fr)); grid-template-rows: auto auto; gap: 12px; margin-bottom: 16px; }
    .rp-total { grid-row: span 2; display: flex; flex-direction: column; padding: 20px; border-radius: 20px; color: #fff;
        background: linear-gradient(135deg, var(--hp-primary), color-mix(in srgb, var(--hp-primary) 55%, #5856d6)); box-shadow: 0 12px 30px rgba(var(--hp-primary-rgb), .25); }
    .rp-total__label { font-size: 14px; font-weight: 600; opacity: .85; }
    .rp-total__value { margin: 2px 0 6px; font-size: 40px; font-weight: 700; letter-spacing: -.03em; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .rp-total__cmp { font-size: 13px; opacity: .9; }
    .rp-trend { display: inline-flex; align-items: center; gap: 4px; margin-right: 4px; padding: 2px 8px; border-radius: 999px; background: rgba(255, 255, 255, .22); font-weight: 700; }
    .rp-split { display: flex; height: 8px; margin-top: auto; padding-top: 0; border-radius: 99px; overflow: hidden; background: rgba(255, 255, 255, .2); }
    .rp-total .rp-split { margin-top: 22px; }
    .rp-split i:first-child { background: #fff; }
    .rp-split i:last-child { background: #ffcc00; }
    .rp-split__legend { display: flex; gap: 14px; margin-top: 8px; font-size: 12.5px; opacity: .9; }
    .rp-total .dot--svc { background: #fff; }
    .rp-total .dot--prd { background: #ffcc00; }
    .rp-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); grid-template-rows: auto auto; column-gap: 12px; align-items: center; padding: 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .rp-stat .rp-sq { grid-row: span 2; }
    .rp-stat__value { color: var(--hp-ink); font-size: 22px; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .rp-stat__label { color: var(--hp-muted); font-size: 13px; }

    /* Rejillas */
    .rp-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 16px; margin-bottom: 16px; align-items: start; }
    .rp-chart__box { position: relative; height: 270px; padding: 0 16px 16px; }

    .rp-list { padding: 0 8px 10px; }
    .rp-row { position: relative; display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 12px; text-decoration: none !important; color: inherit; }
    a.rp-row:hover { background: rgba(var(--hp-primary-rgb), .05); }
    .rp-row + .rp-row::before { content: ""; position: absolute; top: 0; left: 54px; right: 12px; border-top: 1px solid var(--hp-border); }
    .rp-row__body { flex: 1; min-width: 0; }
    .rp-row__line { display: flex; justify-content: space-between; gap: 10px; }
    .rp-row__line strong { color: var(--hp-ink); font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rp-row__line span { color: var(--hp-ink); font-size: 14px; font-weight: 600; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .rp-row__meta { display: flex; justify-content: space-between; gap: 10px; }
    .rp-row__meta small { min-width: 0; color: var(--hp-muted); font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rp-row__right { flex: 0 0 auto; display: inline-flex; align-items: center; gap: 6px; }
    .rp-muted { color: var(--hp-muted); font-size: 12.5px; }
    .rp-list--moves .is-extra { display: none; }
    .rp-list--moves.is-open .is-extra { display: flex; }

    .rp-bar { height: 6px; margin-top: 6px; border-radius: 99px; background: var(--ios-fill, rgba(120, 120, 128, .12)); overflow: hidden; }
    .rp-bar i { display: block; height: 100%; border-radius: inherit; }

    .rp-tag { padding: 1px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 600; }
    .rp-tag--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .rp-tag--purple { background: rgba(175, 82, 222, .14); color: #8944ab; }
    .rp-tag--teal { background: rgba(48, 176, 199, .15); color: #0e7d92; }
    .rp-tag--blue { background: rgba(0, 122, 255, .12); color: #0062cc; }
    .rp-tag--indigo { background: rgba(88, 86, 214, .14); color: #4b49b8; }
    .rp-tag--pink { background: rgba(255, 45, 85, .12); color: #d30f45; }
    .rp-tag--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .rp-tag:not(.rp-tag--gray) { filter: brightness(1.5); }

    .rp-rank { width: 30px; height: 30px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 13px; font-weight: 700; }
    .rp-rank--1 { background: #ffcc00; color: #fff; }
    .rp-rank--2 { background: #aeaeb2; color: #fff; }
    .rp-rank--3 { background: #d0915a; color: #fff; }

    body.hp-app-shell .hp-main .rp-link { display: block; width: calc(100% - 40px); margin: 0 20px 16px; padding: 9px; border: 0; border-radius: 12px; background: rgba(var(--hp-primary-rgb), .1); color: var(--hp-primary); font-size: 14px; font-weight: 600; text-align: center; text-decoration: none; }
    .rp-empty { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 30px 16px; text-align: center; }
    .rp-empty p { margin: 0; color: var(--hp-muted); font-size: 14px; }

    @media (max-width: 1199.98px) {
        .rp-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rp-total { grid-column: 1 / -1; grid-row: auto; }
    }
    @media (max-width: 991.98px) {
        .rp-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 575.98px) {
        .rp-head__title { font-size: 28px; }
        .rp-head .rp-btn { width: 100%; }
        .rp-form { width: 100%; }
        .rp-field { flex: 1 1 40%; }
        .rp-form .rp-btn { flex: 1 1 100%; }
        .rp-total__value { font-size: 34px; }
        .rp-kpis { gap: 8px; }
        .rp-stat { grid-template-columns: 1fr; padding: 12px; }
        .rp-stat .rp-sq { grid-row: auto; margin-bottom: 8px; }
        .rp-stat__value { font-size: 18px; }
        .rp-stat__label { font-size: 12px; }
        .rp-row__meta { flex-direction: column; gap: 2px; }
    }
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const mas = document.getElementById('rpMore');
    if (mas) {
        mas.addEventListener('click', function () {
            document.getElementById('rpMoves').classList.add('is-open');
            this.remove();
        });
    }

    const canvas = document.getElementById('rpChart');
    if (!canvas || !window.Chart) return;
    const css = getComputedStyle(document.documentElement);
    const accent = css.getPropertyValue('--hp-primary').trim() || '#007aff';
    const orange = css.getPropertyValue('--ios-orange').trim() || '#ff9500';
    const muted = css.getPropertyValue('--hp-muted').trim() || '#8e8e93';
    const grid = css.getPropertyValue('--hp-border').trim() || 'rgba(0,0,0,.08)';
    const datos = @json($grafico);
    const soles = function (v) { return 'S/ ' + Number(v).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: datos.labels,
            datasets: [
                { label: 'Servicios', data: datos.servicios, backgroundColor: accent, stack: 'i', borderRadius: 6, borderSkipped: false, maxBarThickness: 34 },
                { label: 'Productos', data: datos.productos, backgroundColor: orange, stack: 'i', borderRadius: 6, borderSkipped: false, maxBarThickness: 34 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (c) { return ' ' + c.dataset.label + ': ' + soles(c.parsed.y); },
                        footer: function (items) { return 'Total: ' + soles(items.reduce(function (s, i) { return s + i.parsed.y; }, 0)); }
                    }
                }
            },
            scales: {
                x: { stacked: true, grid: { display: false }, ticks: { color: muted, maxRotation: 0, autoSkipPadding: 8 } },
                y: { stacked: true, beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { color: muted, callback: function (v) { return 'S/ ' + v; } } }
            }
        }
    });
})();
</script>
@stop

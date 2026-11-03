@extends('layouts.admin')

@section('title', 'Inicio · ' . (config('app.name') === 'Laravel' ? 'CineEstación' : config('app.name')))

@php
    $tz = 'America/Lima';
    $ahora = now($tz);
    $hora = (int) $ahora->format('H');
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
    $nombreCorto = \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first();
    $nombreCorto = \Illuminate\Support\Str::title(mb_strtolower($nombreCorto));

    $money = fn ($v) => 'S/ ' . number_format((float) $v, 2);
    $hoyStr = now()->format('Y-m-d');
    $presets = [
        'Hoy' => [$hoyStr, $hoyStr],
        '7D' => [now()->subDays(6)->format('Y-m-d'), $hoyStr],
        '30D' => [now()->subDays(29)->format('Y-m-d'), $hoyStr],
        'Mes' => [now()->startOfMonth()->format('Y-m-d'), $hoyStr],
    ];
    $presetActivo = collect($presets)->search(fn ($r) => $r === [$startDate, $endDate]);

    $delta = function (?int $pct) {
        if ($pct === null) return null;
        return ['txt' => ($pct > 0 ? '+' : '') . $pct . '%', 'tone' => $pct > 0 ? 'pos' : ($pct < 0 ? 'neg' : 'neu')];
    };
    $vsAyer = $delta($comparativas['hoy_vs_ayer']);
    $vsPeriodo = $delta($comparativas['periodo_vs_anterior']);

    $todayIncome = max(0, (float) $ingresosTotalesHoy);
    $shareServicios = $todayIncome > 0 ? round($ingresosDiariosPeliculas / $todayIncome * 100) : 0;
    $maxRentals = max(1, (int) ($topPeliculas->max('total') ?? 1));
    $rango = \Carbon\Carbon::parse($startDate)->translatedFormat('d M') . ' – ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y');

    $atencion = collect($operationalHighlights)->map(function ($h) {
        $h['estado'] = match ($h['tone']) { 'success' => 'ok', 'info' => 'info', 'warning' => 'warn', default => 'crit' };
        return $h;
    });
    $pendientesAtencion = $atencion->whereIn('estado', ['warn', 'crit'])->count();
@endphp

@push('css')
<style>
    /* Dashboard — sobrio, tipográfico, basado en los tokens del tema (claro/oscuro) */
    .dsh { --gap: 16px; --r: 12px; max-width: 1440px; margin: 0 auto; padding: 24px 24px 40px; color: var(--hp-ink); font-feature-settings: 'tnum' 1, 'cv11' 1; }
    .dsh * { box-sizing: border-box; }
    .dsh a { color: inherit; text-decoration: none; }
    .dsh .num { font-variant-numeric: tabular-nums; letter-spacing: -.02em; }

    /* Encabezado */
    .dsh-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
    .dsh-date { color: var(--hp-muted); font-size: 12px; font-weight: 500; text-transform: capitalize; }
    .dsh-title { margin: 2px 0 0; font-size: 30px; font-weight: 700; letter-spacing: -.03em; }
    .dsh-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .dsh-btn { display: inline-flex; align-items: center; gap: 8px; height: 34px; padding: 0 12px; border: 1px solid var(--hp-border); border-radius: 8px; background: var(--hp-surface); font-size: 13px; font-weight: 550; color: var(--hp-ink) !important; transition: background .15s, border-color .15s; }
    .dsh-btn:hover { background: var(--hp-surface-2); }
    .dsh-btn i { font-size: 12px; color: var(--hp-muted); }
    .dsh-btn--primary { border-color: var(--hp-primary); background: var(--hp-primary); color: #fff !important; }
    .dsh-btn--primary i { color: inherit; opacity: .8; }
    .dsh-btn--primary:hover { background: var(--hp-ink); opacity: .9; }
    .dsh-kbd { padding: 1px 5px; border: 1px solid var(--hp-border); border-radius: 4px; font-size: 10px; color: var(--hp-muted); }

    .dsh-banner { display: flex; align-items: center; gap: 10px; margin-bottom: var(--gap); padding: 10px 14px; border: 1px solid rgba(var(--hp-warning-rgb), .35); border-radius: 10px; background: var(--hp-warning-soft); font-size: 13px; }
    .dsh-banner b { font-weight: 650; }
    .dsh-banner a { margin-left: auto; font-weight: 600; color: var(--hp-warning) !important; white-space: nowrap; }

    /* Paneles */
    .dsh-panel { border-radius: var(--r); background: var(--hp-surface); overflow: hidden; }
    .dsh-panel__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--hp-border); }
    .dsh-panel__title { margin: 0; font-size: 13px; font-weight: 650; }
    .dsh-panel__link { color: var(--hp-muted) !important; font-size: 12px; font-weight: 550; }
    .dsh-panel__link:hover { color: var(--hp-ink) !important; }

    /* KPIs: tarjetas iOS separadas, cada una con su icono de color */
    .dsh { --r: 18px; }
    .dsh-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: var(--gap); margin-bottom: var(--gap); }
    .dsh-kpi { position: relative; display: flex; flex-direction: column; gap: 6px; min-width: 0; padding: 16px 18px; border-radius: var(--r); background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 6px 20px rgba(0,0,0,.05)); transition: transform .12s; }
    html[data-hp-theme="dark"] .dsh-kpi { border: 1px solid var(--hp-border); }
    a.dsh-kpi:active { transform: scale(.98); }
    .dsh-kpi__icon { width: 34px; height: 34px; display: grid; place-items: center; margin-bottom: 6px; border-radius: 10px; color: #fff; font-size: 15px; }
    .dsh-kpi__icon--blue { background: var(--ios-blue, #007aff); }
    .dsh-kpi__icon--green { background: var(--ios-green, #34c759); }
    .dsh-kpi__icon--orange { background: var(--ios-orange, #ff9500); }
    .dsh-kpi__icon--purple { background: var(--ios-purple, #af52de); }
    .dsh-kpi__label { display: flex; align-items: center; justify-content: space-between; color: var(--hp-muted); font-size: 13px; font-weight: 500; }
    .dsh-kpi__value { font-size: 30px; font-weight: 700; line-height: 1.1; letter-spacing: -.025em; }
    .dsh-kpi__value small { margin-left: 2px; color: var(--hp-muted); font-size: 16px; font-weight: 500; }
    .dsh-kpi__foot { color: var(--hp-muted); font-size: 12px; }
    .dsh-kpi__bar { display: flex; height: 6px; overflow: hidden; border-radius: 3px; background: var(--ios-fill, #eee); gap: 2px; }
    .dsh-kpi__bar span { border-radius: 3px; }
    .dsh-kpi__bar span:first-child { background: var(--hp-primary); }
    .dsh-kpi__bar span:last-child { background: var(--ios-orange, #ff9500); }

    .dsh-delta { display: inline-flex; align-items: center; padding: 1px 6px; border-radius: 4px; font-size: 11px; font-weight: 650; }
    .dsh-delta--pos { background: var(--hp-success-soft); color: var(--hp-success); }
    .dsh-delta--neg { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .dsh-delta--neu { background: var(--hp-surface-2); color: var(--hp-muted); }

    .dsh-dot { display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: var(--hp-muted); }
    .dsh-dot--ok { background: var(--hp-success); }
    .dsh-dot--info { background: var(--hp-info); }
    .dsh-dot--warn { background: var(--hp-warning); }
    .dsh-dot--crit { background: var(--hp-danger); }

    /* Grilla principal */
    .dsh-main { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: var(--gap); margin-bottom: var(--gap); }

    .dsh-chart__top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 16px 16px 4px; }
    .dsh-chart__top > div:first-child { flex: 1 1 260px; min-width: 0; }
    .dsh-chart__total { font-size: 26px; font-weight: 650; line-height: 1.15; }
    .dsh-chart__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; margin-top: 6px; color: var(--hp-muted); font-size: 12px; }
    .dsh-legend { display: inline-flex; align-items: center; gap: 6px; }
    .dsh-legend i { width: 8px; height: 8px; border-radius: 2px; }
    .dsh-legend--svc i { background: var(--hp-primary); border-radius: 50%; }
    .dsh-legend--prd i { background: var(--ios-orange, #ff9500); border-radius: 50%; }

    .dsh-range { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }
    .dsh-seg { display: inline-flex; padding: 2px; border: 1px solid var(--hp-border); border-radius: 8px; background: var(--hp-surface-2); }
    .dsh-seg a { padding: 4px 10px; border-radius: 6px; color: var(--hp-muted) !important; font-size: 12px; font-weight: 600; }
    .dsh-seg a:hover { color: var(--hp-ink) !important; }
    .dsh-seg a.is-on { background: var(--hp-surface); color: var(--hp-ink) !important; box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
    .dsh-dates { display: flex; align-items: center; gap: 6px; color: var(--hp-muted); font-size: 12px; }
    .dsh-dates input { height: 28px; padding: 0 6px; border: 1px solid var(--hp-border); border-radius: 6px; background: var(--hp-surface); color: var(--hp-ink); font-size: 12px; }
    .dsh-dates button { height: 28px; padding: 0 10px; border: 1px solid var(--hp-border); border-radius: 6px; background: var(--hp-surface); color: var(--hp-ink); font-size: 12px; font-weight: 600; cursor: pointer; }
    .dsh-dates button:hover { background: var(--hp-surface-2); }
    .dsh-chart__canvas { position: relative; height: 280px; padding: 8px 12px 12px; }
    .dsh-empty { display: grid; place-items: center; height: 100%; color: var(--hp-muted); font-size: 13px; text-align: center; }

    /* Lista de atención */
    .dsh-list { margin: 0; padding: 4px 0; list-style: none; }
    .dsh-row { display: grid; grid-template-columns: 30px minmax(0, 1fr) auto 12px; align-items: center; gap: 12px; padding: 10px 16px; transition: background .15s; }
    .dsh-row__icon { width: 30px; height: 30px; display: grid; place-items: center; border-radius: 8px; color: #fff; font-size: 13px; }
    .dsh-row__icon--ok { background: var(--ios-green, #34c759); }
    .dsh-row__icon--info { background: var(--ios-blue, #007aff); }
    .dsh-row__icon--warn { background: var(--ios-orange, #ff9500); }
    .dsh-row__icon--crit { background: var(--ios-red, #ff3b30); }
    a.dsh-row:hover { background: var(--hp-surface-2); }
    .dsh-row__main { min-width: 0; }
    .dsh-row__title { display: block; font-size: 13px; font-weight: 550; }
    .dsh-row__sub { display: block; overflow: hidden; color: var(--hp-muted); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
    .dsh-row__value { font-size: 13px; font-weight: 650; text-align: right; }
    .dsh-row__chev { color: var(--hp-muted); font-size: 10px; opacity: .5; }
    .dsh-list li + li .dsh-row { position: relative; }
    .dsh-list li + li .dsh-row::before { content: ""; position: absolute; top: 0; right: 0; left: 58px; height: 1px; background: var(--hp-border); }

    /* Fila inferior */
    .dsh-bottom { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: var(--gap); }
    .dsh-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .dsh-table td { padding: 9px 16px; border-top: 1px solid var(--hp-border); vertical-align: middle; }
    .dsh-table tr:first-child td { border-top: 0; }
    .dsh-table .r { text-align: right; white-space: nowrap; font-weight: 600; }
    .dsh-table .m { color: var(--hp-muted); font-size: 12px; white-space: nowrap; }
    .dsh-table .t { max-width: 0; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dsh-table .t small { display: block; overflow: hidden; color: var(--hp-muted); font-size: 12px; text-overflow: ellipsis; }
    .dsh-rank { color: var(--hp-muted); font-size: 12px; width: 1%; }
    .dsh-spark { width: 72px; height: 4px; border-radius: 2px; background: var(--hp-surface-2); overflow: hidden; }
    .dsh-spark span { display: block; height: 100%; background: var(--hp-primary); border-radius: 2px; }
    .dsh-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .dsh-stat { padding: 14px 16px; border-left: 1px solid var(--hp-border); }
    .dsh-stat:first-child { border-left: 0; }
    .dsh-stat small { display: block; color: var(--hp-muted); font-size: 12px; }
    .dsh-stat strong { font-size: 20px; font-weight: 650; }
    .dsh-empty-row { padding: 28px 16px; color: var(--hp-muted); font-size: 13px; text-align: center; }

    @media (max-width: 1199.98px) {
        .dsh-main { grid-template-columns: minmax(0, 1fr); }
        .dsh-bottom { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .dsh { padding: 16px 14px 32px; }
        .dsh-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dsh-kpis { gap: 12px; }
        .dsh-kpi__value { font-size: 22px; }
        .dsh-bottom { grid-template-columns: minmax(0, 1fr); }
        .dsh-dates input { width: 120px; }
        .dsh-range { align-items: flex-start; }
    }
</style>
@endpush

@section('content')
<div class="dsh">
    <header class="dsh-head">
        <div>
            <div class="dsh-date">{{ $ahora->locale('es')->translatedFormat('l, d \d\e F') }}</div>
            <h1 class="dsh-title">{{ $saludo }}, {{ $nombreCorto }}</h1>
        </div>
        <div class="dsh-actions">
            <a href="{{ route('global-search.index') }}" class="dsh-btn"><i class="fas fa-search"></i> Buscar</a>
            @foreach (array_slice($quickActions, 1, 2) as $action)
                <a href="{{ $action['url'] }}" class="dsh-btn"><i class="{{ $action['icon'] }}"></i> {{ $action['label'] }}</a>
            @endforeach
            @if (! empty($quickActions))
                <a href="{{ $quickActions[0]['url'] }}" class="dsh-btn dsh-btn--primary"><i class="fas fa-plus"></i> {{ $quickActions[0]['label'] }}</a>
            @endif
        </div>
    </header>

    @if ($alertaSalas)
        <div class="dsh-banner" role="status">
            <span class="dsh-dot dsh-dot--warn"></span>
            <span>
                <b>{{ $salasDisponibles === 0 ? 'Sin salas libres.' : 'Capacidad limitada.' }}</b>
                {{ $salasDisponibles }} de {{ $totalSalas }} salas disponibles{{ $salasEnMantenimiento ? ", {$salasEnMantenimiento} en mantenimiento" : '' }}.
            </span>
            <a href="{{ route('salas.index') }}">Ver salas →</a>
        </div>
    @endif

    {{-- Indicadores del día --}}
    <section class="dsh-kpis" aria-label="Indicadores del día">
        <div class="dsh-kpi">
            <span class="dsh-kpi__icon dsh-kpi__icon--blue"><i class="fas fa-wallet"></i></span>
            <span class="dsh-kpi__label">Ingresos de hoy @if ($vsAyer)<span class="dsh-delta dsh-delta--{{ $vsAyer['tone'] }}" title="Frente a ayer">{{ $vsAyer['txt'] }}</span>@endif</span>
            <span class="dsh-kpi__value num">{{ $money($todayIncome) }}</span>
            <span class="dsh-kpi__bar" title="Servicios {{ $shareServicios }}% · Productos {{ 100 - $shareServicios }}%">
                <span style="width: {{ $todayIncome > 0 ? $shareServicios : 0 }}%"></span><span style="width: {{ $todayIncome > 0 ? 100 - $shareServicios : 0 }}%"></span>
            </span>
            <span class="dsh-kpi__foot num">Servicios {{ $money($ingresosDiariosPeliculas) }} · Productos {{ $money($ingresosDiariosProductos) }}</span>
        </div>
        <a href="{{ route('alquileres.index', ['estado' => 'pendiente']) }}" class="dsh-kpi">
            <span class="dsh-kpi__icon dsh-kpi__icon--green"><i class="fas fa-play"></i></span>
            <span class="dsh-kpi__label">En sala ahora @if ($serviciosEnCurso > 0)<span class="dsh-dot dsh-dot--ok" title="Hay funciones en curso"></span>@endif</span>
            <span class="dsh-kpi__value num">{{ $serviciosEnCurso }}</span>
            <span class="dsh-kpi__foot num">{{ $serviciosHoy }} {{ $serviciosHoy === 1 ? 'servicio' : 'servicios' }} hoy</span>
        </a>
        <a href="{{ route('salas.index') }}" class="dsh-kpi">
            <span class="dsh-kpi__icon dsh-kpi__icon--purple"><i class="fas fa-couch"></i></span>
            <span class="dsh-kpi__label">Salas libres</span>
            <span class="dsh-kpi__value num">{{ $salasDisponibles }}<small>/ {{ $totalSalas }}</small></span>
            <span class="dsh-kpi__foot">{{ $salasEnMantenimiento ? $salasEnMantenimiento . ' en mantenimiento' : 'Todas operativas' }}</span>
        </a>
        <a href="{{ route('ventas.index') }}" class="dsh-kpi">
            <span class="dsh-kpi__icon dsh-kpi__icon--orange"><i class="fas fa-hand-holding-usd"></i></span>
            <span class="dsh-kpi__label">Por cobrar @if ($porCobrar['total'] > 0)<span class="dsh-dot dsh-dot--warn"></span>@endif</span>
            <span class="dsh-kpi__value num">{{ $money($porCobrar['total']) }}</span>
            <span class="dsh-kpi__foot num">Servicios {{ $money($porCobrar['servicios']) }} · Productos {{ $money($porCobrar['ventas']) }}</span>
        </a>
    </section>

    <div class="dsh-main">
        {{-- Ingresos del periodo --}}
        <section class="dsh-panel" aria-label="Ingresos del periodo">
            <div class="dsh-panel__head">
                <h2 class="dsh-panel__title">Ingresos</h2>
                <span class="dsh-panel__link num">{{ $rango }}</span>
            </div>
            <div class="dsh-chart__top">
                <div>
                    <div class="dsh-chart__total num">{{ $money($ventasTotales) }}</div>
                    <div class="dsh-chart__meta num">
                        @if ($vsPeriodo)
                            <span><span class="dsh-delta dsh-delta--{{ $vsPeriodo['tone'] }}">{{ $vsPeriodo['txt'] }}</span> vs. {{ $comparativas['dias'] }} días previos</span>
                        @endif
                        <span class="dsh-legend dsh-legend--svc"><i></i> Servicios {{ $money($ventasAlquiler) }}</span>
                        <span class="dsh-legend dsh-legend--prd"><i></i> Productos {{ $money($ventasProductos) }}</span>
                    </div>
                </div>
                <div class="dsh-range">
                    <nav class="dsh-seg" aria-label="Rango rápido">
                        @foreach ($presets as $etiqueta => [$desde, $hasta])
                            <a href="{{ route('dashboard', ['startDate' => $desde, 'endDate' => $hasta]) }}" class="{{ $presetActivo === $etiqueta ? 'is-on' : '' }}">{{ $etiqueta }}</a>
                        @endforeach
                    </nav>
                    <form action="{{ route('dashboard') }}" method="GET" class="dsh-dates">
                        <input type="date" name="startDate" value="{{ $startDate }}" max="{{ $hoyStr }}" aria-label="Desde">
                        <span>–</span>
                        <input type="date" name="endDate" value="{{ $endDate }}" max="{{ $hoyStr }}" aria-label="Hasta">
                        <button type="submit">Aplicar</button>
                    </form>
                </div>
            </div>
            <div class="dsh-chart__canvas">
                <canvas id="revenueChart" role="img" aria-label="Ingresos diarios por servicios y productos"></canvas>
                <div id="revenueChartEmpty" class="dsh-empty" hidden>Sin ingresos en este periodo.</div>
            </div>
        </section>

        {{-- Requiere atención --}}
        <section class="dsh-panel" aria-label="Requiere atención">
            <div class="dsh-panel__head">
                <h2 class="dsh-panel__title">Requiere atención @if ($pendientesAtencion)<span class="dsh-delta dsh-delta--neg" style="margin-left:6px">{{ $pendientesAtencion }}</span>@endif</h2>
                <a href="{{ route('supervision.panel') }}" class="dsh-panel__link">Supervisión →</a>
            </div>
            <ul class="dsh-list">
                @foreach ($atencion as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="dsh-row">
                            <span class="dsh-row__icon dsh-row__icon--{{ $item['estado'] }}"><i class="{{ $item['icon'] }}" aria-hidden="true"></i></span>
                            <span class="dsh-row__main">
                                <span class="dsh-row__title">{{ $item['label'] }}</span>
                                <span class="dsh-row__sub">{{ $item['detail'] }}</span>
                            </span>
                            <span class="dsh-row__value num">{{ $item['value'] }}</span>
                            <i class="fas fa-chevron-right dsh-row__chev" aria-hidden="true"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="dsh-bottom">
        {{-- Películas más pedidas --}}
        <section class="dsh-panel" aria-label="Películas más solicitadas">
            <div class="dsh-panel__head">
                <h2 class="dsh-panel__title">Películas más pedidas</h2>
                <a href="{{ route('peliculas.index') }}" class="dsh-panel__link">Catálogo →</a>
            </div>
            @if ($topPeliculas->isEmpty())
                <div class="dsh-empty-row">Sin servicios en el periodo.</div>
            @else
                <table class="dsh-table">
                    @foreach ($topPeliculas as $i => $pelicula)
                        <tr>
                            <td class="dsh-rank num">{{ $i + 1 }}</td>
                            <td class="t" title="{{ $pelicula->nombre }}">{{ $pelicula->nombre }}</td>
                            <td><div class="dsh-spark"><span style="width: {{ round($pelicula->total / $maxRentals * 100) }}%"></span></div></td>
                            <td class="r num">{{ $pelicula->total }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </section>

        {{-- Últimos cobros --}}
        <section class="dsh-panel" aria-label="Últimos cobros">
            <div class="dsh-panel__head">
                <h2 class="dsh-panel__title">Últimos cobros</h2>
                <a href="{{ route('caja.reporte-diario') }}" class="dsh-panel__link">Reporte diario →</a>
            </div>
            @if ($ultimosCobros->isEmpty())
                <div class="dsh-empty-row">Sin cobros en el periodo.</div>
            @else
                <table class="dsh-table">
                    @foreach ($ultimosCobros as $cobro)
                        @php $f = \Carbon\Carbon::parse($cobro->fecha_cobro); @endphp
                        <tr>
                            <td class="m num" title="{{ $f->format('d/m/Y h:i A') }}">{{ $f->isToday() ? $f->format('h:i A') : $f->translatedFormat('d M') }}</td>
                            <td class="t">
                                <a href="{{ route('alquileres.show', $cobro->alquiler_id) }}" title="{{ $cobro->titulo }}">{{ $cobro->titulo }}</a>
                                <small>{{ $cobro->cliente }}</small>
                            </td>
                            <td class="r num">{{ $money($cobro->monto) }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </section>

        {{-- Clientes --}}
        <section class="dsh-panel" aria-label="Clientes">
            <div class="dsh-panel__head">
                <h2 class="dsh-panel__title">Clientes</h2>
                <a href="{{ route('clientes.index') }}" class="dsh-panel__link">Ver todos →</a>
            </div>
            <div class="dsh-stats">
                @foreach ($customerHighlights as $c)
                    <div class="dsh-stat" title="{{ $c['detail'] }}">
                        <small>{{ str_replace(['Clientes registrados', 'Inactivos 60 dias'], ['Registrados', 'Inactivos 60 d'], $c['label']) }}</small>
                        <strong class="num">{{ number_format($c['value']) }}</strong>
                    </div>
                @endforeach
            </div>
            @if ($clientesFrecuentes->isNotEmpty())
                <table class="dsh-table" style="border-top: 1px solid var(--hp-border)">
                    @foreach ($clientesFrecuentes->take(4) as $cliente)
                        <tr>
                            <td class="t">{{ $cliente->nombre_completo ?: $cliente->nombre }}<small>{{ $cliente->dni ? 'DNI ' . $cliente->dni : 'Sin DNI' }}</small></td>
                            <td class="r num">{{ $cliente->alquileres_count }} <span class="m">visitas</span></td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </section>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('revenueChart');
    const empty = document.getElementById('revenueChartEmpty');
    const labels = @json($fechas);
    const servicios = @json($montos);
    const productos = @json($montosProductos);
    let chart = null;

    const fmtDate = (d) => new Intl.DateTimeFormat('es-PE', { day: '2-digit', month: 'short' }).format(new Date(d + 'T12:00:00'));
    const fmtMoney = (v) => 'S/ ' + Number(v).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function render() {
        const hasData = [...servicios, ...productos].some((v) => Number(v) > 0);
        canvas.hidden = !hasData;
        empty.hidden = hasData;
        if (chart) { chart.destroy(); chart = null; }
        if (!hasData || typeof Chart === 'undefined') return;

        const css = getComputedStyle(document.documentElement);
        const ink = css.getPropertyValue('--hp-ink').trim();
        const accent = css.getPropertyValue('--hp-primary').trim();
        const orange = css.getPropertyValue('--ios-orange').trim() || '#ff9500';
        const muted = css.getPropertyValue('--hp-muted').trim();
        const border = css.getPropertyValue('--hp-border').trim();

        chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: labels.map(fmtDate),
                datasets: [
                    { label: 'Servicios', data: servicios, backgroundColor: accent, stack: 'ingresos', borderRadius: 6, borderSkipped: false, maxBarThickness: 28 },
                    { label: 'Productos', data: productos, backgroundColor: orange, stack: 'ingresos', borderRadius: 6, borderSkipped: false, maxBarThickness: 28 },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: ink,
                        titleColor: css.getPropertyValue('--hp-surface').trim(),
                        bodyColor: css.getPropertyValue('--hp-surface').trim(),
                        padding: 10,
                        cornerRadius: 6,
                        boxWidth: 8,
                        boxHeight: 8,
                        callbacks: {
                            label: (i) => ' ' + i.dataset.label + '  ' + fmtMoney(i.parsed.y),
                            footer: (items) => 'Total  ' + fmtMoney(items.reduce((s, i) => s + i.parsed.y, 0)),
                        },
                    },
                },
                scales: {
                    x: { stacked: true, grid: { display: false }, border: { color: border }, ticks: { color: muted, font: { size: 11 }, maxRotation: 0, autoSkipPadding: 12 } },
                    y: { stacked: true, beginAtZero: true, grid: { color: border, drawTicks: false }, border: { display: false }, ticks: { color: muted, font: { size: 11 }, padding: 8, maxTicksLimit: 5, callback: (v) => 'S/ ' + v } },
                },
            },
        });
    }

    render();
    // Re-dibujar al cambiar entre tema claro/oscuro
    new MutationObserver(render).observe(document.documentElement, { attributes: true, attributeFilter: ['data-hp-theme'] });
});
</script>
@endpush

@extends('layouts.admin')

@section('title', 'Inicio · ' . (config('app.name') === 'Laravel' ? 'CineEstación' : config('app.name')))

@php
    $tz = 'America/Lima';
    $ahora = now($tz);
    $hora = (int) $ahora->format('H');
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
    $nombreCorto = \Illuminate\Support\Str::title(mb_strtolower(\Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first()));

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
        return ['txt' => abs($pct) . '%', 'tone' => $pct > 0 ? 'pos' : ($pct < 0 ? 'neg' : 'neu'), 'icon' => $pct > 0 ? 'fa-arrow-up' : ($pct < 0 ? 'fa-arrow-down' : 'fa-minus')];
    };
    $vsAyer = $delta($comparativas['hoy_vs_ayer']);
    $vsPeriodo = $delta($comparativas['periodo_vs_anterior']);

    $todayIncome = max(0, (float) $ingresosTotalesHoy);
    $maxRentals = max(1, (int) ($topPeliculas->max('total') ?? 1));
    $rango = \Carbon\Carbon::parse($startDate)->translatedFormat('d M') . ' – ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y');
    $pctServicios = $ventasTotales > 0 ? round($ventasAlquiler / $ventasTotales * 100) : 0;

    $atencion = collect($operationalHighlights)->map(function ($h) {
        $h['estado'] = match ($h['tone']) { 'success' => 'ok', 'info' => 'info', 'warning' => 'warn', default => 'crit' };
        return $h;
    });
    $pendientesAtencion = $atencion->whereIn('estado', ['warn', 'crit'])->count();

    // Colores fijos por método (siempre el mismo color para el mismo método)
    $coloresMetodo = ['Efectivo' => 'var(--hp-primary)', 'Yape' => '#7c3aed', 'Plin' => '#0ea5e9', 'Tarjeta' => '#f59e0b', 'Transferencia' => '#ec4899', 'Cortesía' => '#94a3b8', 'Sin registrar' => '#cbd5e1'];
    $totalMetodos = max(0.01, (float) $ingresosPorMetodo->sum('total'));

    $embudoMax = max(1, (int) ($embudoClientes[0]['valor'] ?? 1));
    $retencion = ($embudoClientes[1]['valor'] ?? 0) > 0 ? round(($embudoClientes[2]['valor'] ?? 0) / $embudoClientes[0]['valor'] * 100, 1) : 0;
    $servicioPrincipal = $quickActions[0] ?? null;
@endphp

@push('css')
<style>
    /* Panel — tarjetas blancas, iconos en círculo y gráficos suaves; todo con los tokens del tema */
    .pnl { --gap: 18px; --r: 20px; max-width: 1480px; margin: 0 auto; padding: 22px 24px 40px; color: var(--hp-ink); }
    .pnl * { box-sizing: border-box; }
    .pnl a { color: inherit; text-decoration: none; }
    .pnl .num { font-variant-numeric: tabular-nums; letter-spacing: -.02em; }
    .pnl-soft { --soft: rgba(var(--hp-primary-rgb), .1); }

    /* Encabezado */
    .pnl-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 20px; }
    .pnl-head h1 { margin: 0; font-size: 28px; font-weight: 800; letter-spacing: -.03em; }
    .pnl-head p { margin: 2px 0 0; color: var(--hp-muted); font-size: 14px; }
    .pnl-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .pnl-seg { display: inline-flex; padding: 3px; border-radius: 12px; background: var(--hp-surface); box-shadow: 0 1px 3px rgba(15, 23, 42, .06); }
    .pnl-seg a { padding: 6px 12px; border-radius: 9px; color: var(--hp-muted) !important; font-size: 13px; font-weight: 600; }
    .pnl-seg a:hover { color: var(--hp-ink) !important; }
    .pnl-seg a.is-on { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary) !important; }
    .pnl-dates { display: flex; align-items: center; gap: 6px; height: 38px; padding: 0 6px 0 12px; border-radius: 12px; background: var(--hp-surface); box-shadow: 0 1px 3px rgba(15, 23, 42, .06); color: var(--hp-muted); font-size: 13px; }
    .pnl-dates i { color: var(--hp-primary); }
    .pnl-dates input { height: 28px; padding: 0 4px; border: 0; background: transparent; color: var(--hp-ink); font-size: 13px; }
    .pnl-dates button { height: 28px; padding: 0 10px; border: 0; border-radius: 8px; background: var(--hp-surface-2); color: var(--hp-ink); font-size: 12px; font-weight: 600; cursor: pointer; }
    .pnl-cta { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 16px; border-radius: 12px; background: linear-gradient(135deg, var(--hp-primary), var(--hp-primary-dark, var(--hp-primary))); color: #fff !important; font-size: 14px; font-weight: 700; box-shadow: 0 8px 20px rgba(var(--hp-primary-rgb), .3); }
    .pnl-cta:hover { filter: brightness(1.05); }

    .pnl-quick { display: flex; flex-wrap: wrap; gap: 8px; margin: -6px 0 18px; }
    .pnl-quick a { display: inline-flex; align-items: center; gap: 7px; height: 32px; padding: 0 12px; border-radius: 999px; background: var(--hp-surface); color: var(--hp-ink) !important; font-size: 13px; font-weight: 600; box-shadow: 0 1px 3px rgba(15, 23, 42, .06); }
    .pnl-quick a i { color: var(--hp-primary); font-size: 12px; }
    .pnl-quick a:hover { background: rgba(var(--hp-primary-rgb), .08); }

    .pnl-banner { display: flex; align-items: center; gap: 10px; margin-bottom: var(--gap); padding: 12px 16px; border-radius: 14px; background: var(--hp-warning-soft); font-size: 14px; }
    .pnl-banner i { color: var(--hp-warning); }
    .pnl-banner a { margin-left: auto; font-weight: 700; color: var(--hp-warning) !important; white-space: nowrap; }

    /* Tarjetas */
    .pnl-card { min-width: 0; border-radius: var(--r); background: var(--hp-surface); box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px rgba(15, 23, 42, .05); }
    html[data-hp-theme="dark"] .pnl-card { border: 1px solid var(--hp-border); box-shadow: none; }
    .pnl-card__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 20px 6px; }
    .pnl-card__title { margin: 0; font-size: 16px; font-weight: 750; letter-spacing: -.01em; }
    .pnl-card__link { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 9px; background: var(--hp-surface-2); color: var(--hp-muted) !important; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .pnl-card__link:hover { color: var(--hp-ink) !important; }
    .pnl-card__body { padding: 8px 20px 20px; }

    /* Indicadores */
    .pnl-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: var(--gap); margin-bottom: var(--gap); }
    .pnl-kpi { display: flex; align-items: center; gap: 16px; padding: 20px; transition: transform .15s; }
    a.pnl-kpi:hover { transform: translateY(-2px); }
    .pnl-kpi__icon { width: 56px; height: 56px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 50%; color: #fff; font-size: 21px; box-shadow: 0 10px 20px -6px var(--c); background: linear-gradient(135deg, color-mix(in srgb, var(--c) 78%, #fff), var(--c)); }
    .pnl-kpi__label { color: var(--hp-muted); font-size: 13px; font-weight: 600; }
    .pnl-kpi__value { margin: 2px 0 4px; font-size: 26px; font-weight: 800; line-height: 1.1; }
    .pnl-kpi__value small { color: var(--hp-muted); font-size: 15px; font-weight: 600; }
    .pnl-kpi__foot { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; color: var(--hp-muted); font-size: 12px; }
    .pnl-delta { display: inline-flex; align-items: center; gap: 4px; padding: 2px 7px; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
    .pnl-delta i { font-size: 9px; }
    .pnl-delta--pos { background: var(--hp-success-soft); color: var(--hp-success); }
    .pnl-delta--neg { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .pnl-delta--neu { background: var(--hp-surface-2); color: var(--hp-muted); }

    /* Grillas */
    .pnl-row { display: grid; gap: var(--gap); margin-bottom: var(--gap); }
    .pnl-row--main { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
    .pnl-row--three { grid-template-columns: repeat(3, minmax(0, 1fr)); }

    /* Rendimiento */
    .pnl-mini { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; padding: 6px 20px 0; }
    .pnl-mini div { padding: 10px 12px; border-radius: 14px; background: var(--hp-surface-2); }
    .pnl-mini small { display: flex; align-items: center; gap: 6px; color: var(--hp-muted); font-size: 12px; font-weight: 600; }
    .pnl-mini strong { display: block; margin-top: 2px; font-size: 18px; font-weight: 800; }
    .pnl-dot { width: 9px; height: 9px; flex: 0 0 auto; border-radius: 50%; background: var(--c, var(--hp-muted)); }
    .pnl-canvas { position: relative; height: 290px; padding: 10px 14px 16px; }
    .pnl-canvas--sm { height: 230px; }
    .pnl-empty { display: grid; place-items: center; height: 100%; color: var(--hp-muted); font-size: 13px; text-align: center; }

    /* Dona */
    .pnl-donut { position: relative; width: 190px; height: 190px; margin: 6px auto 14px; }
    .pnl-donut__center { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; pointer-events: none; }
    .pnl-donut__center strong { font-size: 20px; font-weight: 800; }
    .pnl-donut__center small { color: var(--hp-muted); font-size: 12px; }
    .pnl-legend { margin: 0; padding: 0; list-style: none; }
    .pnl-legend li { display: grid; grid-template-columns: 12px minmax(0, 1fr) auto 44px; align-items: center; gap: 10px; padding: 6px 0; font-size: 13px; }
    .pnl-legend li + li { border-top: 1px solid var(--hp-border); }
    .pnl-legend b { font-weight: 700; text-align: right; }
    .pnl-legend span:last-child { color: var(--hp-muted); text-align: right; }
    .pnl-tip { display: flex; align-items: center; gap: 12px; margin-top: 14px; padding: 12px 14px; border-radius: 14px; background: rgba(var(--hp-primary-rgb), .09); font-size: 13px; }
    .pnl-tip i { width: 34px; height: 34px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 10px; background: var(--hp-primary); color: #fff; }
    .pnl-tip b { color: var(--hp-primary); }

    /* Listas */
    .pnl-list { margin: 0; padding: 0 8px 10px; list-style: none; }
    .pnl-item { display: grid; grid-template-columns: 40px minmax(0, 1fr) auto; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 14px; transition: background .15s; }
    a.pnl-item:hover { background: var(--hp-surface-2); }
    .pnl-item__icon { width: 40px; height: 40px; display: grid; place-items: center; border-radius: 12px; font-size: 15px; }
    .pnl-item__icon--ok { background: var(--hp-success-soft); color: var(--hp-success); }
    .pnl-item__icon--info { background: var(--hp-info-soft, rgba(0, 122, 255, .12)); color: var(--hp-info); }
    .pnl-item__icon--warn { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .pnl-item__icon--crit { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .pnl-item__title { display: block; font-size: 14px; font-weight: 650; }
    .pnl-item__sub { display: block; overflow: hidden; color: var(--hp-muted); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
    .pnl-item__value { padding: 3px 10px; border-radius: 999px; background: var(--hp-surface-2); font-size: 13px; font-weight: 700; }

    .pnl-bars { margin: 0; padding: 4px 20px 18px; list-style: none; }
    .pnl-bars li { padding: 8px 0; }
    .pnl-bars__top { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 6px; font-size: 13px; }
    .pnl-bars__top span { overflow: hidden; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
    .pnl-bars__top b { color: var(--hp-muted); font-weight: 650; white-space: nowrap; }
    .pnl-bars__track { height: 8px; border-radius: 999px; background: var(--hp-surface-2); overflow: hidden; }
    .pnl-bars__track i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, color-mix(in srgb, var(--hp-primary) 55%, #fff), var(--hp-primary)); }

    /* Embudo */
    .pnl-funnel { display: grid; grid-template-columns: minmax(0, 1fr) 120px; gap: 14px; align-items: center; padding: 8px 20px 20px; }
    .pnl-funnel__steps { display: flex; flex-direction: column; align-items: center; gap: 4px; }
    .pnl-funnel__step { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 52px; padding: 6px 10px; color: #fff; text-align: center; clip-path: polygon(0 0, 100% 0, 92% 100%, 8% 100%); }
    .pnl-funnel__step strong { font-size: 16px; font-weight: 800; line-height: 1.1; }
    .pnl-funnel__step small { font-size: 11px; font-weight: 600; opacity: .9; }
    .pnl-funnel__side { padding: 14px 10px; border-radius: 16px; background: var(--hp-surface-2); text-align: center; }
    .pnl-funnel__side i { color: var(--hp-primary); font-size: 20px; }
    .pnl-funnel__side strong { display: block; margin-top: 6px; font-size: 24px; font-weight: 800; }
    .pnl-funnel__side small { color: var(--hp-muted); font-size: 12px; }

    /* Tabla */
    .pnl-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .pnl-table th { padding: 8px 20px; color: var(--hp-muted); font-size: 11.5px; font-weight: 700; text-align: left; text-transform: uppercase; letter-spacing: .04em; }
    .pnl-table td { padding: 10px 20px; border-top: 1px solid var(--hp-border); vertical-align: middle; }
    .pnl-table .r { text-align: right; white-space: nowrap; font-weight: 700; }
    .pnl-table .t { max-width: 0; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pnl-table .t a { font-weight: 650; }
    .pnl-table .t small { display: block; overflow: hidden; color: var(--hp-muted); font-size: 12px; text-overflow: ellipsis; }
    .pnl-table .m { color: var(--hp-muted); font-size: 12px; white-space: nowrap; }
    .pnl-empty-row { padding: 30px 20px; color: var(--hp-muted); font-size: 13px; text-align: center; }

    @media (max-width: 1279.98px) {
        .pnl-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pnl-row--main { grid-template-columns: minmax(0, 1fr); }
        .pnl-row--three { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .pnl { padding: 16px 14px 32px; --gap: 14px; }
        .pnl-head h1 { font-size: 23px; }
        .pnl-kpis, .pnl-row--three { grid-template-columns: minmax(0, 1fr); }
        .pnl-kpi { padding: 16px; }
        .pnl-kpi__icon { width: 48px; height: 48px; font-size: 18px; }
        .pnl-kpi__value { font-size: 22px; }
        .pnl-mini { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pnl-tools, .pnl-dates { width: 100%; }
        .pnl-dates input { flex: 1 1 0; min-width: 0; width: auto; }
        .pnl-funnel { grid-template-columns: minmax(0, 1fr); }
    }
</style>
@endpush

@section('content')
<div class="pnl">
    {{-- Encabezado --}}
    <header class="pnl-head">
        <div>
            <h1>{{ $saludo }}, {{ $nombreCorto }}</h1>
            <p>Ingresos, salas y clientes · <span class="num">{{ $rango }}</span></p>
        </div>
        <div class="pnl-tools">
            <nav class="pnl-seg" aria-label="Rango rápido">
                @foreach ($presets as $etiqueta => [$desde, $hasta])
                    <a href="{{ route('dashboard', ['startDate' => $desde, 'endDate' => $hasta]) }}" class="{{ $presetActivo === $etiqueta ? 'is-on' : '' }}">{{ $etiqueta }}</a>
                @endforeach
            </nav>
            <form action="{{ route('dashboard') }}" method="GET" class="pnl-dates">
                <i class="far fa-calendar" aria-hidden="true"></i>
                <input type="date" name="startDate" value="{{ $startDate }}" max="{{ $hoyStr }}" aria-label="Desde">
                <span>–</span>
                <input type="date" name="endDate" value="{{ $endDate }}" max="{{ $hoyStr }}" aria-label="Hasta">
                <button type="submit">Aplicar</button>
            </form>
            @if ($servicioPrincipal)
                <a href="{{ $servicioPrincipal['url'] }}" class="pnl-cta"><i class="fas fa-plus" aria-hidden="true"></i> {{ $servicioPrincipal['label'] }}</a>
            @endif
        </div>
    </header>

    @if (count($quickActions) > 1)
        <nav class="pnl-quick" aria-label="Accesos rápidos">
            @foreach (array_slice($quickActions, 1) as $action)
                <a href="{{ $action['url'] }}"><i class="{{ $action['icon'] }}" aria-hidden="true"></i> {{ $action['label'] }}</a>
            @endforeach
        </nav>
    @endif

    @if ($alertaSalas)
        <div class="pnl-banner" role="status">
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
            <span><b>{{ $salasDisponibles === 0 ? 'Sin salas libres.' : 'Capacidad limitada.' }}</b>
                {{ $salasDisponibles }} de {{ $totalSalas }} salas disponibles{{ $salasEnMantenimiento ? ", {$salasEnMantenimiento} en mantenimiento" : '' }}.</span>
            <a href="{{ route('salas.index') }}">Ver salas →</a>
        </div>
    @endif

    {{-- Indicadores --}}
    <section class="pnl-kpis" aria-label="Indicadores">
        <a href="{{ route('reporte.index') }}" class="pnl-card pnl-kpi">
            <span class="pnl-kpi__icon" style="--c: var(--hp-primary)"><i class="fas fa-wallet" aria-hidden="true"></i></span>
            <span>
                <span class="pnl-kpi__label">Ingresos del periodo</span>
                <div class="pnl-kpi__value num">{{ $money($ventasTotales) }}</div>
                <span class="pnl-kpi__foot">
                    @if ($vsPeriodo)<span class="pnl-delta pnl-delta--{{ $vsPeriodo['tone'] }}"><i class="fas {{ $vsPeriodo['icon'] }}"></i>{{ $vsPeriodo['txt'] }}</span> vs. {{ $comparativas['dias'] }} días previos @else {{ $comparativas['dias'] }} {{ $comparativas['dias'] === 1 ? 'día' : 'días' }} @endif
                </span>
            </span>
        </a>
        <a href="{{ route('caja.reporte-diario') }}" class="pnl-card pnl-kpi">
            <span class="pnl-kpi__icon" style="--c: #7c3aed"><i class="fas fa-coins" aria-hidden="true"></i></span>
            <span>
                <span class="pnl-kpi__label">Cobrado hoy</span>
                <div class="pnl-kpi__value num">{{ $money($todayIncome) }}</div>
                <span class="pnl-kpi__foot">
                    @if ($vsAyer)<span class="pnl-delta pnl-delta--{{ $vsAyer['tone'] }}"><i class="fas {{ $vsAyer['icon'] }}"></i>{{ $vsAyer['txt'] }}</span> vs. ayer @else Ayer sin ingresos @endif
                </span>
            </span>
        </a>
        <a href="{{ route('alquileres.index', ['estado' => 'pendiente']) }}" class="pnl-card pnl-kpi">
            <span class="pnl-kpi__icon" style="--c: #0ea5e9"><i class="fas fa-play" aria-hidden="true"></i></span>
            <span>
                <span class="pnl-kpi__label">En sala ahora</span>
                <div class="pnl-kpi__value num">{{ $serviciosEnCurso }} <small>· {{ $salasDisponibles }}/{{ $totalSalas }} libres</small></div>
                <span class="pnl-kpi__foot">{{ $serviciosHoy }} {{ $serviciosHoy === 1 ? 'servicio' : 'servicios' }} hoy</span>
            </span>
        </a>
        <a href="{{ route('ventas.index') }}" class="pnl-card pnl-kpi">
            <span class="pnl-kpi__icon" style="--c: #f59e0b"><i class="fas fa-hand-holding-usd" aria-hidden="true"></i></span>
            <span>
                <span class="pnl-kpi__label">Por cobrar</span>
                <div class="pnl-kpi__value num">{{ $money($porCobrar['total']) }}</div>
                <span class="pnl-kpi__foot">Servicios {{ $money($porCobrar['servicios']) }} · Productos {{ $money($porCobrar['ventas']) }}</span>
            </span>
        </a>
    </section>

    {{-- Rendimiento + métodos de pago --}}
    <div class="pnl-row pnl-row--main">
        <section class="pnl-card" aria-label="Rendimiento de ingresos">
            <div class="pnl-card__head">
                <h2 class="pnl-card__title">Rendimiento de ingresos</h2>
                <a href="{{ route('reporte.index', ['desde' => $startDate, 'hasta' => $endDate]) }}" class="pnl-card__link">Ver reporte <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="pnl-mini">
                <div><small><span class="pnl-dot" style="--c: var(--hp-ink)"></span> Total</small><strong class="num">{{ $money($ventasTotales) }}</strong></div>
                <div><small><span class="pnl-dot" style="--c: var(--hp-primary)"></span> Servicios</small><strong class="num">{{ $money($ventasAlquiler) }}</strong></div>
                <div><small><span class="pnl-dot" style="--c: #f59e0b"></span> Productos</small><strong class="num">{{ $money($ventasProductos) }}</strong></div>
                <div><small><span class="pnl-dot" style="--c: #7c3aed"></span> Ticket promedio</small><strong class="num">{{ $money($ticketPromedio) }}</strong></div>
            </div>
            <div class="pnl-canvas">
                <canvas id="graficoIngresos" role="img" aria-label="Ingresos diarios de servicios y productos"></canvas>
                <div id="graficoIngresosVacio" class="pnl-empty" hidden>Sin ingresos en este periodo.</div>
            </div>
        </section>

        <section class="pnl-card" aria-label="Ingresos por método de pago">
            <div class="pnl-card__head">
                <h2 class="pnl-card__title">Métodos de pago</h2>
                <span class="pnl-card__link num">{{ $operacionesPeriodo }} cobros</span>
            </div>
            <div class="pnl-card__body">
                @if ($ingresosPorMetodo->isEmpty())
                    <div class="pnl-empty-row">Sin cobros en el periodo.</div>
                @else
                    <div class="pnl-donut">
                        <canvas id="graficoMetodos" role="img" aria-label="Ingresos por método de pago"></canvas>
                        <div class="pnl-donut__center"><strong class="num">{{ $money($ventasTotales) }}</strong><small>Total</small></div>
                    </div>
                    <ul class="pnl-legend">
                        @foreach ($ingresosPorMetodo as $m)
                            <li>
                                <span class="pnl-dot" style="--c: {{ $coloresMetodo[$m['metodo']] ?? '#94a3b8' }}"></span>
                                <span>{{ $m['metodo'] }}</span>
                                <b class="num">{{ $money($m['total']) }}</b>
                                <span class="num">{{ round($m['total'] / $totalMetodos * 100) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="pnl-tip">
                    <i class="fas fa-film" aria-hidden="true"></i>
                    <span>Los servicios aportan <b>{{ $pctServicios }}%</b> de los ingresos; los productos, <b>{{ $ventasTotales > 0 ? 100 - $pctServicios : 0 }}%</b>.</span>
                </div>
            </div>
        </section>
    </div>

    {{-- Servicios por día, atención y películas --}}
    <div class="pnl-row pnl-row--three">
        <section class="pnl-card" aria-label="Servicios por día">
            <div class="pnl-card__head">
                <h2 class="pnl-card__title">Servicios por día</h2>
                <span class="pnl-card__link num">{{ array_sum($serviciosPorDia) }} en total</span>
            </div>
            <div class="pnl-canvas pnl-canvas--sm">
                <canvas id="graficoServicios" role="img" aria-label="Servicios atendidos por día"></canvas>
                <div id="graficoServiciosVacio" class="pnl-empty" hidden>Sin servicios en este periodo.</div>
            </div>
        </section>

        <section class="pnl-card" aria-label="Requiere atención">
            <div class="pnl-card__head">
                <h2 class="pnl-card__title">Requiere atención</h2>
                @if ($pendientesAtencion)
                    <span class="pnl-delta pnl-delta--neg">{{ $pendientesAtencion }} {{ $pendientesAtencion === 1 ? 'aviso' : 'avisos' }}</span>
                @else
                    <span class="pnl-delta pnl-delta--pos">Todo en orden</span>
                @endif
            </div>
            <ul class="pnl-list">
                @foreach ($atencion as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="pnl-item">
                            <span class="pnl-item__icon pnl-item__icon--{{ $item['estado'] }}"><i class="{{ $item['icon'] }}" aria-hidden="true"></i></span>
                            <span style="min-width: 0">
                                <span class="pnl-item__title">{{ $item['label'] }}</span>
                                <span class="pnl-item__sub">{{ $item['detail'] }}</span>
                            </span>
                            <span class="pnl-item__value num">{{ $item['value'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="pnl-card" aria-label="Películas más pedidas">
            <div class="pnl-card__head">
                <h2 class="pnl-card__title">Películas más pedidas</h2>
                <a href="{{ route('peliculas.index') }}" class="pnl-card__link">Catálogo <i class="fas fa-arrow-right"></i></a>
            </div>
            @if ($topPeliculas->isEmpty())
                <div class="pnl-empty-row">Sin servicios en el periodo.</div>
            @else
                <ol class="pnl-bars">
                    @foreach ($topPeliculas as $pelicula)
                        <li>
                            <div class="pnl-bars__top"><span title="{{ $pelicula->nombre }}">{{ $pelicula->nombre }}</span><b class="num">{{ $pelicula->total }} {{ $pelicula->total == 1 ? 'vez' : 'veces' }}</b></div>
                            <div class="pnl-bars__track"><i style="width: {{ max(4, round($pelicula->total / $maxRentals * 100)) }}%"></i></div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>

    {{-- Clientes, salas y cobros --}}
    <div class="pnl-row pnl-row--three">
        <section class="pnl-card" aria-label="Embudo de clientes">
            <div class="pnl-card__head">
                <h2 class="pnl-card__title">Embudo de clientes</h2>
                <a href="{{ route('clientes.index') }}" class="pnl-card__link">Clientes <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="pnl-funnel">
                <div class="pnl-funnel__steps">
                    @foreach ($embudoClientes as $i => $paso)
                        <div class="pnl-funnel__step" style="width: {{ 100 - $i * 17 }}%; background: color-mix(in srgb, var(--hp-primary) {{ 100 - $i * 16 }}%, #1e1b4b {{ $i * 6 }}%);" title="{{ $paso['etiqueta'] }}">
                            <strong class="num">{{ number_format($paso['valor']) }}</strong>
                            <small>{{ $paso['etiqueta'] }}</small>
                        </div>
                    @endforeach
                </div>
                <div class="pnl-funnel__side">
                    <i class="fas fa-redo" aria-hidden="true"></i>
                    <strong class="num">{{ $retencion }}%</strong>
                    <small>de los clientes volvió</small>
                </div>
            </div>
        </section>

        <section class="pnl-card" aria-label="Estado de las salas">
            <div class="pnl-card__head">
                <h2 class="pnl-card__title">Estado de las salas</h2>
                <a href="{{ route('salas.index') }}" class="pnl-card__link">Salas <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="pnl-card__body">
                <div class="pnl-donut">
                    <canvas id="graficoSalas" role="img" aria-label="Salas ocupadas, libres y en mantenimiento"></canvas>
                    <div class="pnl-donut__center"><strong class="num">{{ $totalSalas }}</strong><small>Salas</small></div>
                </div>
                <ul class="pnl-legend">
                    <li><span class="pnl-dot" style="--c: #0ea5e9"></span><span>Ocupadas</span><b class="num">{{ $salasOcupadas }}</b><span class="num">{{ $totalSalas ? round($salasOcupadas / $totalSalas * 100) : 0 }}%</span></li>
                    <li><span class="pnl-dot" style="--c: var(--hp-primary)"></span><span>Libres</span><b class="num">{{ $salasDisponibles }}</b><span class="num">{{ $totalSalas ? round($salasDisponibles / $totalSalas * 100) : 0 }}%</span></li>
                    <li><span class="pnl-dot" style="--c: #f59e0b"></span><span>Mantenimiento</span><b class="num">{{ $salasEnMantenimiento }}</b><span class="num">{{ $totalSalas ? round($salasEnMantenimiento / $totalSalas * 100) : 0 }}%</span></li>
                </ul>
            </div>
        </section>

        <section class="pnl-card" aria-label="Últimos cobros">
            <div class="pnl-card__head">
                <h2 class="pnl-card__title">Últimos cobros</h2>
                <a href="{{ route('caja.reporte-diario') }}" class="pnl-card__link">Reporte diario <i class="fas fa-arrow-right"></i></a>
            </div>
            @if ($ultimosCobros->isEmpty())
                <div class="pnl-empty-row">Sin cobros en el periodo.</div>
            @else
                <table class="pnl-table">
                    <thead><tr><th>Servicio</th><th class="r">Monto</th></tr></thead>
                    <tbody>
                        @foreach ($ultimosCobros as $cobro)
                            @php $f = \Carbon\Carbon::parse($cobro->fecha_cobro); @endphp
                            <tr>
                                <td class="t">
                                    <a href="{{ route('alquileres.show', $cobro->alquiler_id) }}" title="{{ $cobro->titulo }}">{{ $cobro->titulo }}</a>
                                    <small>{{ $cobro->cliente ?: 'Cliente' }} · {{ $f->isToday() ? $f->format('h:i A') : $f->translatedFormat('d M') }}</small>
                                </td>
                                <td class="r num">{{ $money($cobro->monto) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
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
    const fechas = @json($fechas);
    const servicios = @json($montos);
    const productos = @json($montosProductos);
    const serviciosDia = @json($serviciosPorDia);
    const metodos = @json($ingresosPorMetodo);
    const coloresMetodo = @json($coloresMetodo);
    const salas = [{{ (int) $salasOcupadas }}, {{ (int) $salasDisponibles }}, {{ (int) $salasEnMantenimiento }}];
    const graficos = [];

    const fmtFecha = (d) => new Intl.DateTimeFormat('es-PE', { day: '2-digit', month: 'short' }).format(new Date(d + 'T12:00:00'));
    const fmtSoles = (v) => 'S/ ' + Number(v).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function dibujar() {
        graficos.splice(0).forEach((g) => g.destroy());
        if (typeof Chart === 'undefined') return;

        const css = getComputedStyle(document.documentElement);
        const tono = (v, respaldo) => (css.getPropertyValue(v).trim() || respaldo);
        const primario = tono('--hp-primary', '#26b596');
        const tinta = tono('--hp-ink', '#111827');
        const tenue = tono('--hp-muted', '#6b7280');
        const borde = tono('--hp-border', '#e5e7eb');
        const fondo = tono('--hp-surface', '#ffffff');
        const naranja = '#f59e0b';
        const resolver = (c) => (c.startsWith('var(') ? primario : c);

        const tooltip = { backgroundColor: tinta, titleColor: fondo, bodyColor: fondo, padding: 10, cornerRadius: 10, boxWidth: 8, boxHeight: 8, usePointStyle: true };
        const ejes = (prefijo) => ({
            x: { grid: { display: false }, border: { display: false }, ticks: { color: tenue, font: { size: 11 }, maxRotation: 0, autoSkipPadding: 14 } },
            y: { beginAtZero: true, grid: { color: borde, drawTicks: false }, border: { display: false }, ticks: { color: tenue, font: { size: 11 }, padding: 8, maxTicksLimit: 5, precision: 0, callback: (v) => prefijo + v } },
        });
        const degradado = (canvas, color) => {
            const g = canvas.getContext('2d').createLinearGradient(0, 0, 0, canvas.clientHeight || 280);
            g.addColorStop(0, color + '55');
            g.addColorStop(1, color + '00');
            return g;
        };
        const hex = (c) => {
            if (c.startsWith('#') && c.length === 7) return c;
            const m = c.match(/\d+/g);
            return m ? '#' + m.slice(0, 3).map((n) => Number(n).toString(16).padStart(2, '0')).join('') : '#26b596';
        };

        // Ingresos: área con dos series
        const cIngresos = document.getElementById('graficoIngresos');
        const hayIngresos = [...servicios, ...productos].some((v) => Number(v) > 0);
        cIngresos.hidden = !hayIngresos;
        document.getElementById('graficoIngresosVacio').hidden = hayIngresos;
        if (hayIngresos) {
            const p = hex(primario);
            graficos.push(new Chart(cIngresos, {
                type: 'line',
                data: {
                    labels: fechas.map(fmtFecha),
                    datasets: [
                        { label: 'Servicios', data: servicios, borderColor: p, backgroundColor: degradado(cIngresos, p), fill: true, tension: .35, cubicInterpolationMode: 'monotone', borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5, pointBackgroundColor: p, pointBorderColor: fondo, pointBorderWidth: 2 },
                        { label: 'Productos', data: productos, borderColor: naranja, backgroundColor: degradado(cIngresos, naranja), fill: true, tension: .35, cubicInterpolationMode: 'monotone', borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5, pointBackgroundColor: naranja, pointBorderColor: fondo, pointBorderWidth: 2 },
                    ],
                },
                options: {
                    responsive: true, maintainAspectRatio: false, animation: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: { ...tooltip, callbacks: { label: (i) => ' ' + i.dataset.label + '  ' + fmtSoles(i.parsed.y), footer: (items) => 'Total  ' + fmtSoles(items.reduce((s, i) => s + i.parsed.y, 0)) } },
                    },
                    scales: ejes('S/ '),
                },
            }));
        }

        // Métodos de pago: dona
        const cMetodos = document.getElementById('graficoMetodos');
        if (cMetodos && metodos.length) {
            graficos.push(new Chart(cMetodos, {
                type: 'doughnut',
                data: { labels: metodos.map((m) => m.metodo), datasets: [{ data: metodos.map((m) => m.total), backgroundColor: metodos.map((m) => resolver(coloresMetodo[m.metodo] || '#94a3b8')), borderColor: fondo, borderWidth: 3, borderRadius: 4, hoverOffset: 4 }] },
                options: { responsive: true, maintainAspectRatio: false, animation: false, cutout: '74%', plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: { label: (i) => ' ' + i.label + '  ' + fmtSoles(i.parsed) } } } },
            }));
        }

        // Servicios por día: barras
        const cServicios = document.getElementById('graficoServicios');
        const hayServicios = serviciosDia.some((v) => v > 0);
        cServicios.hidden = !hayServicios;
        document.getElementById('graficoServiciosVacio').hidden = hayServicios;
        if (hayServicios) {
            const maximo = Math.max(...serviciosDia);
            graficos.push(new Chart(cServicios, {
                type: 'bar',
                data: { labels: fechas.map(fmtFecha), datasets: [{ label: 'Servicios', data: serviciosDia, backgroundColor: serviciosDia.map((v) => (v === maximo ? primario : hex(primario) + '66')), borderRadius: 6, borderSkipped: false, maxBarThickness: 26 }] },
                options: {
                    responsive: true, maintainAspectRatio: false, animation: false,
                    plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: { label: (i) => ' ' + i.parsed.y + (i.parsed.y === 1 ? ' servicio' : ' servicios') } } },
                    scales: ejes(''),
                },
            }));
        }

        // Salas: dona
        const cSalas = document.getElementById('graficoSalas');
        if (cSalas) {
            const haySalas = salas.some((v) => v > 0);
            graficos.push(new Chart(cSalas, {
                type: 'doughnut',
                data: { labels: ['Ocupadas', 'Libres', 'Mantenimiento'], datasets: [{ data: haySalas ? salas : [1], backgroundColor: haySalas ? ['#0ea5e9', primario, naranja] : [borde], borderColor: fondo, borderWidth: 3, borderRadius: 4 }] },
                options: { responsive: true, maintainAspectRatio: false, animation: false, cutout: '74%', plugins: { legend: { display: false }, tooltip: haySalas ? tooltip : { enabled: false } } },
            }));
        }
    }

    dibujar();
    // Volver a dibujar al cambiar entre tema claro y oscuro
    new MutationObserver(dibujar).observe(document.documentElement, { attributes: true, attributeFilter: ['data-hp-theme'] });
});
</script>
@endpush

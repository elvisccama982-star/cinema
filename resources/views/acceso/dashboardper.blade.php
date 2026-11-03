@extends('layouts.admin')

@section('title', 'Panel operativo')

@section('content')
<style>
    .op-shell { padding: 6px 4px 28px; display: grid; gap: 18px; }
    .op-card { background: var(--hp-surface); border: 1px solid var(--hp-border); border-radius: var(--hp-radius-lg); box-shadow: var(--hp-shadow); }
    .op-card__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px 0; }
    .op-card__head h2 { margin: 0; color: var(--hp-ink); font-size: 1rem; font-weight: 800; }
    .op-card__head a { font-size: .8rem; font-weight: 700; }
    .op-card__body { padding: 16px 22px 22px; }

    /* Cabecera */
    .op-hero { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; padding: 22px 24px; position: relative; overflow: hidden; }
    .op-hero::before { content: ''; position: absolute; inset: 0 auto 0 0; width: 4px; background: linear-gradient(180deg, var(--hp-primary), var(--hp-teal)); }
    .op-hero__eyebrow { color: var(--hp-primary); font-size: .7rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
    .op-hero h1 { margin: 4px 0 6px; color: var(--hp-ink); font-size: 1.6rem; font-weight: 800; letter-spacing: -.01em; }
    .op-hero p { margin: 0; color: var(--hp-muted); font-size: .9rem; }
    .op-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: var(--hp-accent-soft); color: var(--hp-primary); font-size: .74rem; font-weight: 700; }
    .op-chip--muted { background: var(--hp-surface-2); color: var(--hp-muted); }

    .op-cash { display: flex; align-items: center; gap: 14px; padding: 12px 14px 12px 12px; border: 1px solid var(--hp-border); border-radius: var(--hp-radius-md); background: var(--hp-surface-2); }
    .op-cash__icon { width: 42px; height: 42px; flex: 0 0 42px; display: grid; place-items: center; border-radius: 12px; font-size: 1rem; }
    .op-cash--open .op-cash__icon { background: var(--hp-success-soft); color: var(--hp-success); }
    .op-cash--closed .op-cash__icon { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .op-cash strong { display: block; color: var(--hp-ink); font-size: .92rem; }
    .op-cash small { color: var(--hp-muted); font-size: .76rem; }
    .op-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; background: var(--hp-primary); color: #fff !important; font-size: .8rem; font-weight: 700; white-space: nowrap; transition: background-color var(--hp-motion); }
    .op-btn:hover { background: var(--hp-primary-dark); }
    .op-btn--ghost { background: transparent; border: 1px solid var(--hp-border); color: var(--hp-ink) !important; }
    .op-btn--ghost:hover { background: var(--hp-accent-soft); border-color: var(--hp-primary); color: var(--hp-primary) !important; }

    /* Indicadores */
    .op-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .op-kpi { display: flex; flex-direction: column; gap: 10px; padding: 18px 20px; color: inherit !important; transition: transform var(--hp-motion), border-color var(--hp-motion); }
    a.op-kpi:hover { transform: translateY(-2px); border-color: rgba(var(--hp-primary-rgb), .45); }
    .op-kpi__top { display: flex; align-items: center; justify-content: space-between; color: var(--hp-muted); font-size: .8rem; font-weight: 700; }
    .op-kpi__icon { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 10px; font-size: .85rem; }
    .op-kpi__value { color: var(--hp-ink); font-size: 1.75rem; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; }
    .op-kpi__foot { color: var(--hp-muted); font-size: .76rem; }
    .op-kpi__foot b { color: var(--hp-ink); font-weight: 700; }

    .tone-primary { background: var(--hp-accent-soft); color: var(--hp-primary); }
    .tone-success { background: var(--hp-success-soft); color: var(--hp-success); }
    .tone-warning { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .tone-danger  { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .tone-info    { background: var(--hp-info-soft); color: var(--hp-info); }
    .tone-muted   { background: var(--hp-surface-2); color: var(--hp-muted); }

    /* Columnas */
    .op-columns { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 18px; align-items: start; }
    .op-stack { display: grid; gap: 18px; }

    .op-actions { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .op-action { display: flex; align-items: center; gap: 12px; padding: 14px; border: 1px solid var(--hp-border); border-radius: var(--hp-radius-md); background: var(--hp-surface); color: var(--hp-ink) !important; transition: border-color var(--hp-motion), background-color var(--hp-motion), transform var(--hp-motion); }
    .op-action:hover { border-color: rgba(var(--hp-primary-rgb), .5); background: var(--hp-surface-2); transform: translateY(-1px); }
    .op-action__icon { width: 40px; height: 40px; flex: 0 0 40px; display: grid; place-items: center; border-radius: 12px; }
    .op-action strong { display: block; font-size: .88rem; font-weight: 750; }
    .op-action small { display: block; color: var(--hp-muted); font-size: .74rem; }

    .op-todo { display: grid; gap: 10px; }
    .op-todo__item { display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: var(--hp-radius-md); background: var(--hp-surface-2); }
    .op-todo__icon { width: 36px; height: 36px; flex: 0 0 36px; display: grid; place-items: center; border-radius: 10px; font-size: .85rem; }
    .op-todo__text { flex: 1; min-width: 0; }
    .op-todo__text strong { display: block; color: var(--hp-ink); font-size: .85rem; }
    .op-todo__text small { color: var(--hp-muted); font-size: .74rem; }
    .op-todo__item a { font-size: .76rem; font-weight: 700; white-space: nowrap; }
    .op-empty { display: flex; align-items: center; gap: 12px; padding: 14px; border-radius: var(--hp-radius-md); background: var(--hp-success-soft); color: var(--hp-success); font-size: .85rem; font-weight: 700; }

    .op-feed { list-style: none; margin: 0; padding: 0; }
    .op-feed li + li { border-top: 1px solid var(--hp-border); }
    .op-feed a { display: flex; align-items: center; gap: 12px; padding: 11px 2px; color: var(--hp-ink) !important; }
    .op-feed a:hover .op-feed__title { color: var(--hp-primary); }
    .op-feed__icon { width: 34px; height: 34px; flex: 0 0 34px; display: grid; place-items: center; border-radius: 10px; font-size: .8rem; }
    .op-feed__main { flex: 1; min-width: 0; }
    .op-feed__title { display: block; overflow: hidden; font-size: .85rem; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
    .op-feed__main small { color: var(--hp-muted); font-size: .74rem; }
    .op-feed__amount { text-align: right; font-variant-numeric: tabular-nums; }
    .op-feed__amount strong { display: block; font-size: .85rem; }
    .op-status { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: .66rem; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; }

    .op-catalog { display: flex; flex-wrap: wrap; gap: 8px 22px; padding: 14px 22px; color: var(--hp-muted); font-size: .8rem; }
    .op-catalog b { color: var(--hp-ink); }
    .op-catalog i { color: var(--hp-primary); margin-right: 6px; }

    @media (max-width: 1199px) { .op-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 991px) { .op-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .op-columns { grid-template-columns: 1fr; } }
    @media (max-width: 575px) {
        .op-actions { grid-template-columns: 1fr; }
        .op-kpis { gap: 10px; }
        .op-kpi { padding: 14px; gap: 8px; }
        .op-kpi__value { font-size: 1.3rem; }
        .op-kpi__icon { display: none; }
        .op-hero { padding: 18px; } .op-hero h1 { font-size: 1.3rem; } .op-cash { width: 100%; }
    }
</style>

@php
    $nombre = \Illuminate\Support\Str::of($user->name)->lower()->title()->explode(' ')->first();
    $soles = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $estadoTone = fn ($estado) => $estado === 'pagado' ? 'tone-success' : 'tone-warning';
@endphp

<div class="op-shell">
    {{-- Saludo y estado de caja --}}
    <section class="op-card op-hero">
        <div>
            <span class="op-hero__eyebrow">{{ ucfirst($ahora->locale('es')->isoFormat('dddd D [de] MMMM')) }}</span>
            <h1>{{ $saludo }}, {{ $nombre }}</h1>
            <p>Esto es lo que pasa hoy en tu turno.</p>
            <div class="mt-2 d-flex flex-wrap" style="gap: 6px;">
                <span class="op-chip"><i class="fas fa-user-tag"></i>{{ $roleSummary['principal'] }}</span>
                @foreach ($roleSummary['extra'] as $extra)
                    <span class="op-chip op-chip--muted">{{ $extra }}</span>
                @endforeach
            </div>
        </div>

        <div class="op-cash {{ $cajaAbierta ? 'op-cash--open' : 'op-cash--closed' }}">
            <span class="op-cash__icon"><i class="fas {{ $cajaAbierta ? 'fa-cash-register' : 'fa-lock' }}"></i></span>
            <div>
                <strong>Caja {{ $cajaAbierta ? 'abierta' : 'cerrada' }}</strong>
                <small>
                    @if ($cajaAbierta)
                        Desde las {{ \Illuminate\Support\Carbon::parse($cajaAbierta->fecha_apertura)->format('H:i') }} · fondo {{ $soles($cajaAbierta->monto_apertura) }}
                    @else
                        Sin turno abierto
                    @endif
                </small>
            </div>
            @if (! $cajaAbierta)
                <a href="{{ route('caja.apertura') }}" class="op-btn"><i class="fas fa-unlock"></i>Aperturar</a>
            @elseif (auth()->user()->can('cash.close'))
                <a href="{{ route('caja.cierre') }}" class="op-btn op-btn--ghost">Cerrar caja</a>
            @endif
        </div>
    </section>

    {{-- Indicadores del día --}}
    <section class="op-kpis">
        <div class="op-card op-kpi">
            <div class="op-kpi__top">Cobrado hoy por ti <span class="op-kpi__icon tone-primary"><i class="fas fa-coins"></i></span></div>
            <div class="op-kpi__value">{{ $soles($hoy['monto']) }}</div>
            <div class="op-kpi__foot">Ventas <b>{{ $soles($hoy['ventas_monto']) }}</b> · Servicios <b>{{ $soles($hoy['servicios_monto']) }}</b></div>
        </div>
        <a href="{{ route('alquileres.index') }}" class="op-card op-kpi">
            <div class="op-kpi__top">Servicios hoy <span class="op-kpi__icon tone-info"><i class="fas fa-film"></i></span></div>
            <div class="op-kpi__value">{{ $hoy['servicios'] }}</div>
            <div class="op-kpi__foot">Registrados por ti</div>
        </a>
        <a href="{{ route('ventas.index') }}" class="op-card op-kpi">
            <div class="op-kpi__top">Ventas hoy <span class="op-kpi__icon tone-success"><i class="fas fa-shopping-cart"></i></span></div>
            <div class="op-kpi__value">{{ $hoy['ventas'] }}</div>
            <div class="op-kpi__foot">Registradas por ti</div>
        </a>
        <a href="{{ route('alquileres.index') }}" class="op-card op-kpi">
            <div class="op-kpi__top">Por cobrar <span class="op-kpi__icon {{ $serviciosPendientes + $ventasPendientes > 0 ? 'tone-warning' : 'tone-muted' }}"><i class="fas fa-hourglass-half"></i></span></div>
            <div class="op-kpi__value">{{ $serviciosPendientes + $ventasPendientes }}</div>
            <div class="op-kpi__foot"><b>{{ $serviciosPendientes }}</b> servicios · <b>{{ $ventasPendientes }}</b> ventas</div>
        </a>
    </section>

    <div class="op-columns">
        <div class="op-stack">
            {{-- Accesos rápidos --}}
            <section class="op-card">
                <div class="op-card__head"><h2>Accesos rápidos</h2></div>
                <div class="op-card__body">
                    <div class="op-actions">
                        @foreach ($quickActions as $action)
                            <a href="{{ $action['url'] }}" class="op-action">
                                <span class="op-action__icon tone-{{ $action['tone'] }}"><i class="{{ $action['icon'] }}"></i></span>
                                <span><strong>{{ $action['label'] }}</strong><small>{{ $action['hint'] }}</small></span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Actividad reciente --}}
            <section class="op-card">
                <div class="op-card__head">
                    <h2>Tu actividad reciente</h2>
                    @if (auth()->user()->can('sales.view'))
                        <a href="{{ route('ventas.index') }}">Ver todo</a>
                    @endif
                </div>
                <div class="op-card__body pt-2">
                    @if ($actividad->isEmpty())
                        <p class="text-muted mb-0 small">Aún no registraste ventas ni servicios.</p>
                    @else
                        <ul class="op-feed">
                            @foreach ($actividad as $item)
                                <li>
                                    <a href="{{ $item['url'] }}">
                                        <span class="op-feed__icon {{ $item['tipo'] === 'Venta' ? 'tone-success' : 'tone-info' }}"><i class="{{ $item['icon'] }}"></i></span>
                                        <span class="op-feed__main">
                                            <span class="op-feed__title">{{ $item['detalle'] }}</span>
                                            <small>{{ $item['tipo'] }} · {{ optional($item['fecha'])->locale('es')->diffForHumans() }}</small>
                                        </span>
                                        <span class="op-feed__amount">
                                            <strong>{{ $soles($item['monto']) }}</strong>
                                            <span class="op-status {{ $estadoTone($item['estado']) }}">{{ $item['estado'] }}</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        </div>

        {{-- Pendientes --}}
        <section class="op-card">
            <div class="op-card__head">
                <h2>Para atender</h2>
                @if (count($pendientes))
                    <span class="op-chip">{{ count($pendientes) }}</span>
                @endif
            </div>
            <div class="op-card__body">
                @if (count($pendientes))
                    <div class="op-todo">
                        @foreach ($pendientes as $pendiente)
                            <div class="op-todo__item">
                                <span class="op-todo__icon tone-{{ $pendiente['tone'] }}"><i class="{{ $pendiente['icon'] }}"></i></span>
                                <div class="op-todo__text">
                                    <strong>{{ $pendiente['title'] }}</strong>
                                    <small>{{ $pendiente['text'] }}</small>
                                </div>
                                <a href="{{ $pendiente['url'] }}">{{ $pendiente['cta'] }} <i class="fas fa-arrow-right ml-1"></i></a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="op-empty"><i class="fas fa-check-circle fa-lg"></i>Todo en orden. No hay nada urgente.</div>
                @endif
            </div>
        </section>
    </div>

    {{-- Resumen del catálogo --}}
    <section class="op-card op-catalog">
        <span><i class="fas fa-film"></i><b>{{ number_format($totalPeliculas) }}</b> películas</span>
        <span><i class="fas fa-box"></i><b>{{ number_format($totalProductos) }}</b> productos</span>
        <span><i class="fas fa-users"></i><b>{{ number_format($totalClientes) }}</b> clientes</span>
        <span><i class="fas fa-birthday-cake"></i><b>{{ $cumpleHoyClientes }}</b> cumpleaños hoy</span>
    </section>
</div>
@stop

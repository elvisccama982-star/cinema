@extends('layouts.admin')

@section('title', 'Venta #' . $venta->id)

@section('content')
@php
    $estado = $venta->estado;
    $tono = ['pagado' => 'green', 'pendiente' => 'orange', 'cancelado' => 'gray'][$estado] ?? 'gray';
    $textoEstado = ['pagado' => 'Pagada', 'pendiente' => 'Por cobrar', 'cancelado' => 'Cancelada'][$estado] ?? ucfirst((string) $estado);
    $metodo = $venta->metodo_pago ?: $venta->alquiler?->metodo_pago;
    $alquiler = $venta->alquiler;
    $sala = $alquiler?->sala?->nombre;
    $sala = $sala === null ? null : (is_numeric($sala) ? 'Sala ' . $sala : $sala);
@endphp

<div class="vs">
    <a href="{{ route('ventas.index') }}" class="vs-back"><i class="fas fa-chevron-left"></i> Ventas</a>

    <section class="vs-hero">
        <span class="vs-hero__label">Venta #{{ $venta->id }}</span>
        <strong class="vs-hero__total">S/ {{ number_format((float) $venta->total, 2) }}</strong>
        <span class="vs-tag vs-tag--{{ $tono }}">{{ $textoEstado }}</span>
        <small>{{ $venta->created_at?->translatedFormat('j \d\e F \d\e Y, h:i A') }}</small>
    </section>

    <h2 class="vs-section">Productos</h2>
    <div class="vs-group">
        @forelse ($venta->detalles as $detalle)
            <div class="vs-row">
                <span class="vs-qty">{{ $detalle->cantidad }}×</span>
                <span class="vs-row__name">{{ $detalle->producto?->nombre ?? 'Producto eliminado' }}</span>
                <strong>S/ {{ number_format((float) $detalle->subtotal, 2) }}</strong>
            </div>
        @empty
            <div class="vs-row vs-row--empty">Esta venta no tiene detalle.</div>
        @endforelse
    </div>

    <h2 class="vs-section">Pago</h2>
    <div class="vs-group">
        @if ((float) $venta->descuento_monto > 0)
            <div class="vs-row"><span class="vs-row__name">Subtotal</span><span>S/ {{ number_format((float) $venta->total_original, 2) }}</span></div>
            <div class="vs-row"><span class="vs-row__name">Descuento{{ $venta->descuento_codigo ? ' · ' . $venta->descuento_codigo : '' }}</span><span class="vs-green">− S/ {{ number_format((float) $venta->descuento_monto, 2) }}</span></div>
        @endif
        <div class="vs-row"><span class="vs-row__name">Método</span><span>{{ $metodo ? ucfirst($metodo) : 'Sin registrar' }}</span></div>
        @if ($venta->monto_pagado !== null)
            <div class="vs-row"><span class="vs-row__name">Recibido</span><span>S/ {{ number_format((float) $venta->monto_pagado, 2) }}</span></div>
            <div class="vs-row"><span class="vs-row__name">Vuelto</span><span>S/ {{ number_format((float) $venta->vuelto, 2) }}</span></div>
        @endif
        <div class="vs-row"><span class="vs-row__name">Registró</span><span>{{ $venta->registradoPor?->name ?? 'Sistema' }}</span></div>
        @if ($venta->cobradoPor)
            <div class="vs-row"><span class="vs-row__name">Cobró</span><span>{{ $venta->cobradoPor->name }}</span></div>
        @endif
    </div>

    @if ($alquiler)
        <h2 class="vs-section">Servicio asociado</h2>
        <div class="vs-group">
            <a href="{{ route('alquileres.show', $alquiler->id) }}" class="vs-row vs-row--link">
                <span class="vs-row__name">
                    <b>{{ $alquiler->pelicula?->titulo ?: 'Servicio #' . $alquiler->id }}</b>
                    <small>{{ collect([$sala, $alquiler->cliente])->filter()->implode(' · ') }}</small>
                </span>
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    @endif

    <div class="vs-actions">
        <a href="{{ route('ventas.ticket-pdf', $venta->id) }}" target="_blank" rel="noopener" class="vs-btn"><i class="fas fa-receipt"></i> Ver ticket</a>
    </div>
</div>
@stop

@section('css')
<style>
    .vs { max-width: 620px; margin: 0 auto; padding: 4px 0 32px; }
    body.hp-app-shell .hp-main .vs-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 12px; color: var(--hp-primary); font-size: 15px; font-weight: 500; text-decoration: none; }
    .vs-back i { font-size: 13px; }
    .vs-hero { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 24px 16px; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); text-align: center; }
    .vs-hero__label { color: var(--hp-muted); font-size: 14px; }
    .vs-hero__total { color: var(--hp-ink); font-size: 38px; font-weight: 700; letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
    .vs-hero small { color: var(--hp-muted); font-size: 13px; }
    .vs-tag { padding: 2px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; }
    .vs-tag--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .vs-tag--orange { background: rgba(255, 149, 0, .15); color: #c93400; }
    .vs-tag--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .vs-tag--green { color: #30d158; }
    html[data-hp-theme="dark"] .vs-tag--orange { color: #ff9f0a; }
    .vs-section { margin: 22px 16px 6px; color: var(--hp-muted); font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: .03em; }
    .vs-group { overflow: hidden; border-radius: 16px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .vs-row { display: flex; align-items: center; gap: 10px; min-height: 48px; padding: 10px 16px; color: var(--hp-ink); font-size: 15px; text-decoration: none !important; }
    .vs-row + .vs-row { border-top: 1px solid var(--hp-border); }
    .vs-row__name { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .vs-row__name small { color: var(--hp-muted); font-size: 12.5px; }
    .vs-row__name b { font-weight: 600; color: var(--hp-ink); }
    .vs-row strong, .vs-row > span:last-child { font-variant-numeric: tabular-nums; }
    .vs-row--empty { color: var(--hp-muted); justify-content: center; }
    .vs-row--link i { color: #c7c7cc; font-size: 12px; }
    .vs-row--link:hover { background: rgba(var(--hp-primary-rgb), .04); }
    .vs-qty { min-width: 32px; color: var(--hp-muted); font-weight: 600; font-variant-numeric: tabular-nums; }
    .vs-green { color: var(--ios-green, #34c759); }
    .vs-actions { display: flex; justify-content: center; margin-top: 22px; }
    body.hp-app-shell .hp-main .vs-btn { display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 22px; border-radius: 999px; background: var(--hp-primary); color: #fff; font-size: 15px; font-weight: 600; text-decoration: none; }
</style>
@stop

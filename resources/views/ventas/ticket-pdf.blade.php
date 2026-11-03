<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket</title>
    <style>
        body { font-family: monospace; font-size: 12px; padding: 10px; }
        h2 { text-align: center; margin: 0; }
        .line { border-top: 1px dashed #000; margin: 5px 0; }
        .center { text-align: center; }
        .qr { margin: 10px 0; }
        .qr img { width: 95px; height: 95px; }
    </style>
</head>
<body>
@php
    $clienteTexto = $venta->alquiler && $venta->alquiler->cliente
        ? $venta->alquiler->cliente
        : 'Venta directa';
@endphp

@include('pdf.partials.ticket-empresa')
<div class="line"></div>

<p><strong>Ticket:</strong> #{{ $venta->id }}</p>
<p><strong>Fecha:</strong> {{ $venta->created_at->format('d/m/Y H:i') }}</p>
<p><strong>Cliente:</strong> {{ $clienteTexto }}</p>

<div class="line"></div>
<p><strong>Productos:</strong></p>

@foreach($venta->detalles as $d)
    <p>- {{ $d->producto->nombre ?? 'Producto eliminado' }} x{{ $d->cantidad }} | S/ {{ number_format($d->subtotal, 2) }}</p>
@endforeach

<div class="line"></div>
@if ((float) $venta->descuento_monto > 0)
    <p><strong>Subtotal:</strong> S/ {{ number_format((float) $venta->total_original, 2) }}</p>
    <p><strong>Descuento{{ $venta->descuento_codigo ? ' (' . $venta->descuento_codigo . ')' : '' }}:</strong> - S/ {{ number_format((float) $venta->descuento_monto, 2) }}</p>
@endif
<p><strong>Total:</strong> S/ {{ number_format((float) $venta->total, 2) }}</p>
<p><strong>Estado:</strong> {{ ucfirst($venta->estado) }}</p>
<p><strong>Método de pago:</strong> {{ ucfirst((string) ($venta->metodo_pago ?: $venta->alquiler?->metodo_pago)) ?: '---' }}</p>
<p><strong>Código:</strong> {{ $codigoTicket }}</p>
<div class="line"></div>
@if ($qrSrc)
    <div class="qr center">
        <img src="{{ $qrSrc }}" alt="Código QR">
    </div>
    <p class="center">Escanea para validar</p>
@endif
<div class="line"></div>
<p class="center">Gracias por su compra</p>
</body>
</html>

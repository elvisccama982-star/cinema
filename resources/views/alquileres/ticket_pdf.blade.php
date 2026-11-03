<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket</title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: monospace;
            font-size: 13px;
            line-height: 1.5;
            padding: 10px;
            max-width: 250px;
            margin: 0 auto;
            color: #111;
            background: #fff;
        }
        h2, h4 { text-align: center; margin: 0; }
        h2 { font-size: 16px; letter-spacing: 1px; }
        h4 { font-size: 14px; margin-top: 5px; color: #d84315; }
        p { margin: 3px 0; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        .center { text-align: center; }
        .qr { text-align: center; margin-top: 10px; margin-bottom: 10px; }
        .qr img { width: 95px; height: 95px; }
        .cumple {
            background: #fff3e0;
            border: 1px dashed #ff9800;
            color: #bf360c;
            padding: 6px;
            border-radius: 4px;
            font-weight: bold;
            text-align: center;
            margin: 8px 0;
        }
        .footer { text-align: center; font-size: 12px; margin-top: 8px; }
    </style>
</head>
<body>
    @php
        $esCumple = ! empty($alquiler->is_cumple) || in_array(strtolower($alquiler->metodo_pago ?? ''), ['cumple', 'cumpleanos'], true);
        $hora = fn ($valor) => $valor ? \Illuminate\Support\Carbon::parse($valor)->format('h:i A') : '---';
    @endphp

    @include('pdf.partials.ticket-empresa')

    @if($esCumple)
        <h4>¡FELIZ CUMPLEAÑOS!</h4>
        <div class="cumple">
            Entrada <strong>GRATIS</strong> por cortesía de {{ \App\Models\CompanySetting::current()->display_name }}<br>
            Gracias por celebrar con nosotros
        </div>
    @endif

    <div class="line"></div>

    <p><strong>N.º de ticket:</strong> {{ $alquiler->id }}</p>
    {{-- La fecha del servicio, no la de impresión: una reimpresión debe mostrar el mismo ticket --}}
    <p><strong>Fecha:</strong> {{ $alquiler->created_at?->format('d/m/Y H:i') ?? '---' }}</p>
    <p><strong>Cliente:</strong> {{ mb_strtoupper((string) $alquiler->cliente) }}</p>
    <p><strong>Película:</strong> {{ mb_strtoupper($alquiler->pelicula->titulo ?? '---') }}</p>
    <p><strong>Sala:</strong> {{ $alquiler->sala ? mb_strtoupper($alquiler->sala->tipo . ' - ' . $alquiler->sala->nombre) : '---' }}</p>
    <p><strong>Entrada:</strong> {{ $hora($alquiler->hora_entrada) }}</p>
    <p><strong>Salida:</strong> {{ $hora($alquiler->hora_salida) }}</p>
    @if (! $esCumple && (float) $alquiler->descuento_monto > 0)
        <p><strong>Subtotal:</strong> S/ {{ number_format((float) $alquiler->precio_original, 2) }}</p>
        <p><strong>Descuento{{ $alquiler->descuento_codigo ? ' (' . $alquiler->descuento_codigo . ')' : '' }}:</strong> - S/ {{ number_format((float) $alquiler->descuento_monto, 2) }}</p>
    @endif
    <p><strong>Precio:</strong> S/ {{ number_format($esCumple ? 0 : (float) $alquiler->precio, 2) }}</p>
    @php $ventasTicket = $alquiler->ventas->where('estado', '!=', 'cancelado'); @endphp
    @if ($ventasTicket->isNotEmpty())
        <div class="line"></div>
        <p><strong>Productos:</strong></p>
        @foreach ($ventasTicket as $ventaTicket)
            @foreach ($ventaTicket->detalles as $detalleTicket)
                <p>- {{ $detalleTicket->producto->nombre ?? 'Producto' }} x{{ $detalleTicket->cantidad }} | S/ {{ number_format((float) $detalleTicket->subtotal, 2) }}</p>
            @endforeach
            @if ((float) $ventaTicket->descuento_monto > 0)
                <p>- Descuento{{ $ventaTicket->descuento_codigo ? ' (' . $ventaTicket->descuento_codigo . ')' : '' }} | - S/ {{ number_format((float) $ventaTicket->descuento_monto, 2) }}</p>
            @endif
        @endforeach
        <p><strong>Total:</strong> S/ {{ number_format(($esCumple ? 0 : (float) $alquiler->precio) + (float) $ventasTicket->sum('total'), 2) }}</p>
        <div class="line"></div>
    @endif
    <p><strong>Método de pago:</strong> {{ $esCumple ? 'Cortesía' : ucfirst($alquiler->metodo_pago ?? '---') }}</p>
    <p><strong>Estado:</strong> {{ ucfirst((string) $alquiler->estado) }}</p>
    <p><strong>Código:</strong> {{ $codigo }}</p>

    @if ($qrSrc)
        <div class="line"></div>
        <div class="qr">
            <img src="{{ $qrSrc }}" alt="Código QR">
        </div>
        <p class="center">{{ $esCumple ? 'Escanea para validar tu entrada especial' : 'Escanea para validar tu entrada' }}</p>
    @endif
    <div class="line"></div>
    <p class="footer">{{ $esCumple ? 'Disfruta tu día especial' : 'Gracias por su visita' }}</p>
</body>
</html>

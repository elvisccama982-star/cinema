<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket de Caja</title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: monospace;
            font-size: 12.5px;
            line-height: 1.45;
            padding: 10px;
            max-width: 250px;
            margin: 0 auto;
            color: #111;
            background: #fff;
        }
        h2, h4 { text-align: center; margin: 0; }
        h2 { font-size: 16px; letter-spacing: 1px; }
        h4 { font-size: 13px; margin-top: 4px; }
        p { margin: 3px 0; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        .center { text-align: center; }
        .right { float: right; text-align: right; }
        .row { clear: both; min-height: 16px; }
        .label { font-weight: bold; }
        .section-title {
            font-weight: bold;
            text-align: center;
            margin: 7px 0 4px;
        }
        .qr {
            text-align: center;
            margin: 9px 0;
        }
        .qr img {
            width: 95px;
            height: 95px;
        }
        .footer { text-align: center; font-size: 12px; margin-top: 8px; }
        .danger { color: #b91c1c; }
        .success { color: #15803d; }
    </style>
</head>
<body>
    @php
        $isClosed = $caja->estado === 'cerrada';
        $difference = (float) ($resumen['diferencia'] ?? 0);
        $differenceClass = $difference < 0 ? 'danger' : ($difference > 0 ? 'success' : '');
    @endphp

    @include('pdf.partials.ticket-empresa')
    <h4>{{ $isClosed ? 'CIERRE DE CAJA' : 'APERTURA DE CAJA' }}</h4>
    <div class="line"></div>

    <p><span class="label">N.º de ticket:</span> {{ $resumen['ticket_codigo'] }}</p>
    <p><span class="label">Emitido:</span> {{ now('America/Lima')->format('d/m/Y H:i') }}</p>
    <p><span class="label">Estado:</span> {{ mb_strtoupper((string) $caja->estado) }}</p>
    <p><span class="label">Responsable:</span> {{ mb_strtoupper($caja->usuarioApertura->name ?? 'USUARIO') }}</p>
    <p><span class="label">Apertura:</span> {{ optional($caja->fecha_apertura)->format('d/m/Y H:i') }}</p>
    <p><span class="label">Cierre:</span> {{ optional($caja->fecha_cierre)->format('d/m/Y H:i') ?: 'Pendiente' }}</p>
    <p><span class="label">Duración:</span> {{ $resumen['duracion_humana'] }}</p>

    <div class="line"></div>
    <div class="section-title">RESUMEN</div>

    <div class="row">
        <span>Monto apertura</span>
        <span class="right">S/ {{ number_format((float) $caja->monto_apertura, 2) }}</span>
    </div>
    <div class="row">
        <span>Ingresos efectivo</span>
        <span class="right">S/ {{ number_format((float) $resumen['ingresos_efectivo'], 2) }}</span>
    </div>
    <div class="row">
        <span>Ingresos Yape</span>
        <span class="right">S/ {{ number_format((float) $resumen['ingresos_yape'], 2) }}</span>
    </div>
    <div class="row">
        <span>Otros métodos</span>
        <span class="right">S/ {{ number_format((float) $resumen['ingresos_otros'], 2) }}</span>
    </div>
    <div class="row">
        <span>Sin método</span>
        <span class="right">S/ {{ number_format((float) $resumen['ingresos_sin_metodo'], 2) }}</span>
    </div>
    <div class="row">
        <span class="label">Total ingresos</span>
        <span class="right label">S/ {{ number_format((float) $resumen['total_ingresos'], 2) }}</span>
    </div>

    <div class="line"></div>
    <div class="section-title">CONTROL DE CAJA</div>

    <div class="row">
        <span>Efectivo esperado</span>
        <span class="right">S/ {{ number_format((float) $resumen['saldo_esperado_efectivo'], 2) }}</span>
    </div>
    <div class="row">
        <span>Monto contado</span>
        <span class="right">
            {{ $resumen['monto_contado'] !== null ? 'S/ ' . number_format((float) $resumen['monto_contado'], 2) : 'Pendiente' }}
        </span>
    </div>
    <div class="row">
        <span class="label">Diferencia</span>
        <span class="right label {{ $differenceClass }}">
            {{ $resumen['diferencia'] !== null ? 'S/ ' . number_format($difference, 2) : 'Pendiente' }}
        </span>
    </div>

    @if (($resumen['arqueo']['total'] ?? 0) > 0)
        <div class="line"></div>
        <div class="section-title">ARQUEO CONTADO</div>
        @foreach ($resumen['arqueo']['items'] as $item)
            @if ((float) ($item['subtotal'] ?? 0) > 0)
                <div class="row">
                    <span>{{ $item['label'] }}</span>
                    <span class="right">S/ {{ number_format((float) ($item['amount'] ?? $item['subtotal'] ?? 0), 2) }}</span>
                </div>
            @endif
        @endforeach
        <div class="row">
            <span class="label">Total arqueo</span>
            <span class="right label">S/ {{ number_format((float) ($resumen['arqueo']['total'] ?? 0), 2) }}</span>
        </div>
    @endif

    <div class="line"></div>
    <p><span class="label">Obs. apertura:</span> {{ $caja->observacion_apertura ?: 'Sin observaciones' }}</p>
    <p><span class="label">Obs. cierre:</span> {{ $caja->observacion_cierre ?: 'Sin observaciones' }}</p>
    <p><span class="label">Código:</span> {{ $resumen['ticket_codigo'] }}</p>

    @if ($qrSrc)
        <div class="line"></div>
        <div class="qr">
            <img src="{{ $qrSrc }}" alt="Código QR">
        </div>
        <p class="center">Escanea para validar el turno</p>
    @endif

    <div class="line"></div>
    <p class="footer">Gracias por su visita</p>
</body>
</html>

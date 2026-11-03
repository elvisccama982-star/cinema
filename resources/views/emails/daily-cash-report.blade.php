@php
    $soles = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $colorDiferencia = fn ($monto) => round((float) $monto, 2) < 0 ? '#c5281c' : (round((float) $monto, 2) > 0 ? '#a15c00' : '#1b7f3b');
    $signo = fn ($monto) => (round((float) $monto, 2) > 0 ? '+ ' : (round((float) $monto, 2) < 0 ? '- ' : '')) . 'S/ ' . number_format(abs((float) $monto), 2);
@endphp
@extends('emails.layouts.base', [
    'titulo' => 'Cuadre de caja',
    'subtitulo' => $reportDate,
    'preheader' => $estado['titulo'] . ' · Ingresos ' . $soles($summary['total_ingresos']),
    'enviadoPor' => $sentBy,
])

@section('contenido')
    @include('emails.partials.aviso', ['tono' => $estado['tono'], 'titulo' => $estado['titulo'], 'detalle' => $estado['detalle']])
    @include('emails.partials.nota', ['observacion' => $observacion])

    @include('emails.partials.cifras', ['cifras' => [
        ['Ingresos del día', $soles($summary['total_ingresos'])],
        ['Efectivo', $soles($summary['efectivo'])],
    ]])
    @include('emails.partials.cifras', ['cifras' => [
        ['Yape', $soles($summary['yape'])],
        ['Plin y otros', $soles($summary['otros'])],
    ]])

    <div style="margin:10px 0 8px;font-size:14px;font-weight:700;">
        {{ count($rows) === 1 ? '1 turno de caja' : count($rows) . ' turnos de caja' }}
    </div>

    @forelse ($rows as $row)
        @php $arqueada = $row['monto_contado'] !== null; @endphp
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:10px;border:1px solid #e5e5ea;border-radius:12px;">
            <tr>
                <td style="padding:12px 14px 8px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="font-size:14px;font-weight:700;">{{ $row['ticket_codigo'] }}</td>
                            <td align="right" style="color:{{ $arqueada ? $colorDiferencia($row['diferencia']) : '#1f5fa8' }};font-size:14px;font-weight:700;white-space:nowrap;">
                                {{ $arqueada ? (round((float) $row['diferencia'], 2) == 0 ? 'Cuadrada' : $signo($row['diferencia'])) : 'Sin arqueo' }}
                            </td>
                        </tr>
                    </table>
                    <div style="margin-top:2px;color:#6e6e73;font-size:12px;line-height:1.45;">
                        {{ $row['responsable_apertura'] }}@if ($row['responsable_cierre'] !== 'Pendiente' && $row['responsable_cierre'] !== $row['responsable_apertura']) → {{ $row['responsable_cierre'] }}@endif
                        <br>{{ $row['fecha_apertura'] }} → {{ $row['fecha_cierre'] }}
                    </div>
                </td>
            </tr>
            <tr>
                <td style="padding:0 14px 10px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                        @foreach ([
                            ['Monto de apertura', $soles($row['monto_apertura'])],
                            ['Ingresos del turno', $soles($row['total_ingresos'])],
                            ['Efectivo esperado', $soles($row['saldo_esperado_efectivo'])],
                            ['Efectivo contado', $arqueada ? $soles($row['monto_contado']) : 'Pendiente'],
                        ] as [$etiqueta, $valor])
                            <tr>
                                <td style="padding:5px 0;border-top:1px solid #f2f2f7;color:#6e6e73;">{{ $etiqueta }}</td>
                                <td align="right" style="padding:5px 0;border-top:1px solid #f2f2f7;font-weight:600;white-space:nowrap;">{{ $valor }}</td>
                            </tr>
                        @endforeach
                    </table>
                    @if (trim((string) $row['observacion_cierre']) !== '' && $row['observacion_cierre'] !== 'Sin observaciones')
                        <div style="margin-top:6px;color:#3a3a3c;font-size:12px;line-height:1.4;"><strong>Observación del cierre:</strong> {{ $row['observacion_cierre'] }}</div>
                    @endif
                </td>
            </tr>
        </table>
    @empty
        <div style="color:#6e6e73;font-size:13px;">No hubo turnos de caja en esta fecha.</div>
    @endforelse

    @if ($conAdjunto)
        <div style="margin-top:12px;color:#6e6e73;font-size:12px;">El reporte completo va adjunto en PDF.</div>
    @endif
@endsection

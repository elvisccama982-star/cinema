@php
    $soles = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $colorDiferencia = fn ($monto) => round((float) $monto, 2) < 0 ? '#b91c1c' : (round((float) $monto, 2) > 0 ? '#b45309' : '#15803d');
    $signo = fn ($monto) => (round((float) $monto, 2) > 0 ? '+ ' : (round((float) $monto, 2) < 0 ? '- ' : '')) . 'S/ ' . number_format(abs((float) $monto), 2);
@endphp
@extends('emails.layouts.base', [
    'etiqueta' => 'Reporte diario',
    'titulo' => 'Cuadre de caja',
    'subtitulo' => $reportDate,
    'preheader' => $estado['titulo'] . ' · Ingresos del día ' . $soles($summary['total_ingresos']),
    'enviadoPor' => $sentBy,
])

@section('contenido')
    @include('emails.partials.aviso', ['tono' => $estado['tono'], 'titulo' => $estado['titulo'], 'detalle' => $estado['detalle']])
    @include('emails.partials.nota', ['observacion' => $observacion])

    @include('emails.partials.seccion', ['titulo' => 'Resumen del día'])
    <div style="height:10px;line-height:10px;">&nbsp;</div>
    @include('emails.partials.cifras', ['cifras' => [
        ['Ingresos del día', $soles($summary['total_ingresos'])],
        ['Efectivo', $soles($summary['efectivo'])],
    ]])
    @include('emails.partials.cifras', ['cifras' => [
        ['Yape', $soles($summary['yape'])],
        ['Plin y otros', $soles($summary['otros'])],
    ]])

    @include('emails.partials.seccion', ['titulo' => 'Turnos de caja', 'cantidad' => count($rows) ?: null])
    <div style="height:10px;line-height:10px;">&nbsp;</div>

    @forelse ($rows as $row)
        @php $arqueada = $row['monto_contado'] !== null; @endphp
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:12px;border:1px solid #e5e7eb;border-radius:8px;">
            <tr>
                <td bgcolor="#f9fafb" style="padding:11px 14px;background:#f9fafb;border-bottom:1px solid #e5e7eb;border-radius:8px 8px 0 0;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="color:#111827;font-size:14px;font-weight:700;">Caja {{ $row['ticket_codigo'] }}</td>
                            <td align="right" style="color:{{ $arqueada ? $colorDiferencia($row['diferencia']) : '#1d4ed8' }};font-size:13px;font-weight:700;white-space:nowrap;">
                                {{ $arqueada ? (round((float) $row['diferencia'], 2) == 0 ? 'Cuadrada' : $signo($row['diferencia'])) : 'Sin arqueo' }}
                            </td>
                        </tr>
                    </table>
                    <div style="margin-top:3px;color:#6b7280;font-size:12px;line-height:1.5;">
                        {{ $row['responsable_apertura'] }}@if ($row['responsable_cierre'] !== 'Pendiente' && $row['responsable_cierre'] !== $row['responsable_apertura']) → {{ $row['responsable_cierre'] }}@endif
                        · {{ $row['fecha_apertura'] }} → {{ $row['fecha_cierre'] }}
                    </div>
                </td>
            </tr>
            <tr>
                <td style="padding:4px 14px 10px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;">
                        @foreach ([
                            ['Monto de apertura', $soles($row['monto_apertura'])],
                            ['Ingresos del turno', $soles($row['total_ingresos'])],
                            ['Efectivo esperado', $soles($row['saldo_esperado_efectivo'])],
                            ['Efectivo contado', $arqueada ? $soles($row['monto_contado']) : 'Pendiente'],
                        ] as $i => [$etiqueta, $valor])
                            <tr>
                                <td style="padding:6px 0;{{ $i ? 'border-top:1px solid #f0f1f3;' : '' }}color:#6b7280;">{{ $etiqueta }}</td>
                                <td align="right" style="padding:6px 0;{{ $i ? 'border-top:1px solid #f0f1f3;' : '' }}color:#111827;font-weight:600;white-space:nowrap;">{{ $valor }}</td>
                            </tr>
                        @endforeach
                    </table>
                    @if (trim((string) $row['observacion_cierre']) !== '' && $row['observacion_cierre'] !== 'Sin observaciones')
                        <div style="margin-top:6px;padding-top:8px;border-top:1px solid #f0f1f3;color:#374151;font-size:12px;line-height:1.45;"><strong>Observación del cierre:</strong> {{ $row['observacion_cierre'] }}</div>
                    @endif
                </td>
            </tr>
        </table>
    @empty
        <div style="color:#6b7280;font-size:13px;">No hubo turnos de caja en esta fecha.</div>
    @endforelse

    @if ($conAdjunto)
        <div style="margin-top:14px;color:#6b7280;font-size:12px;">El reporte completo va adjunto en PDF.</div>
    @endif
@endsection

@extends('emails.layouts.base', [
    'etiqueta' => 'Seguridad',
    'titulo' => 'Historial de accesos',
    'subtitulo' => $rangeLabel,
    'preheader' => $summary['eventos'] . ' eventos · ' . $summary['fallidos'] . ' intentos fallidos · ' . $summary['bloqueos'] . ' bloqueos',
    'enviadoPor' => $sentBy,
])

@section('contenido')
    @if ((int) $summary['bloqueos'] > 0 || (int) $summary['fallidos'] > 0)
        @include('emails.partials.aviso', [
            'tono' => (int) $summary['bloqueos'] > 0 ? 'mal' : 'alerta',
            'titulo' => $summary['fallidos'] . ' intentos fallidos y ' . $summary['bloqueos'] . ' bloqueos',
            'detalle' => 'Revisa si reconoces estos intentos.',
        ])
    @else
        @include('emails.partials.aviso', ['tono' => 'ok', 'titulo' => 'Sin intentos fallidos ni bloqueos'])
    @endif
    @include('emails.partials.nota', ['observacion' => $observacion])

    @include('emails.partials.cifras', ['cifras' => [
        ['Eventos', $summary['eventos']],
        ['Ingresos', $summary['ingresos']],
        ['Cierres', $summary['cierres']],
    ]])
    @include('emails.partials.cifras', ['cifras' => [
        ['Fallidos', $summary['fallidos'], (int) $summary['fallidos'] > 0 ? '#b45309' : '#15803d'],
        ['Bloqueos', $summary['bloqueos'], (int) $summary['bloqueos'] > 0 ? '#b91c1c' : '#15803d'],
    ]])

    @include('emails.partials.seccion', ['titulo' => 'Eventos recientes', 'cantidad' => count($rows) ?: null])
    @if ($summary['total_filtrado'] > count($rows))
        <div style="margin:6px 0;color:#6b7280;font-size:12px;">Se muestran los {{ count($rows) }} más recientes de {{ $summary['total_filtrado'] }}. El historial completo está en el sistema.</div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        @forelse ($rows as $row)
            <tr>
                <td style="padding:10px 0;border-bottom:1px solid #f0f1f3;font-size:13px;line-height:1.45;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="color:#111827;font-weight:700;">{{ $row['evento'] }}</td>
                            <td align="right" style="color:#6b7280;font-size:12px;white-space:nowrap;">{{ $row['fecha'] }}</td>
                        </tr>
                    </table>
                    <div style="color:#374151;">{{ $row['usuario'] }}@if (filled($row['correo'])) · {{ $row['correo'] }}@endif · {{ $row['estado'] }}</div>
                    @if (filled($row['detalle']))
                        <div style="color:#6b7280;font-size:12px;">{{ $row['detalle'] }}</div>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td style="padding:10px 0;color:#6b7280;font-size:13px;">No hay eventos para el periodo solicitado.</td>
            </tr>
        @endforelse
    </table>
@endsection

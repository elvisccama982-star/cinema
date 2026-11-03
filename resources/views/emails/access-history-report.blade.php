@extends('emails.layouts.base', [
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
        ['Fallidos', $summary['fallidos'], (int) $summary['fallidos'] > 0 ? '#a15c00' : '#1b7f3b'],
        ['Bloqueos', $summary['bloqueos'], (int) $summary['bloqueos'] > 0 ? '#c5281c' : '#1b7f3b'],
    ]])

    @if ($summary['total_filtrado'] > count($rows))
        <div style="margin:8px 0;color:#6e6e73;font-size:12px;">Se muestran los {{ count($rows) }} eventos más recientes. El historial completo está en el sistema.</div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;">
        @forelse ($rows as $row)
            <tr>
                <td style="padding:9px 0;border-top:1px solid #e5e5ea;font-size:13px;line-height:1.4;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="font-weight:700;">{{ $row['evento'] }}</td>
                            <td align="right" style="color:#6e6e73;font-size:12px;white-space:nowrap;">{{ $row['fecha'] }}</td>
                        </tr>
                    </table>
                    <div style="color:#3a3a3c;">{{ $row['usuario'] }}@if (filled($row['correo'])) · {{ $row['correo'] }}@endif · {{ $row['estado'] }}</div>
                    @if (filled($row['detalle']))
                        <div style="color:#6e6e73;font-size:12px;">{{ $row['detalle'] }}</div>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td style="padding:9px 0;color:#6e6e73;font-size:13px;">No hay eventos para el periodo solicitado.</td>
            </tr>
        @endforelse
    </table>
@endsection

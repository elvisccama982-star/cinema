{{-- $titulo, $items (textos) y $vacio: el texto cuando no hay nada que avisar --}}
@php
    $maximo = 15;
    $visibles = collect($items)->take($maximo);
    $resto = count($items) - $visibles->count();
@endphp
@include('emails.partials.seccion', ['titulo' => $titulo, 'cantidad' => count($items) ?: null])
@if ($visibles->isEmpty())
    <div style="margin-bottom:6px;color:#166534;font-size:13px;">&#10003; {{ $vacio }}</div>
@else
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        @foreach ($visibles as $item)
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid #f0f1f3;color:#374151;font-size:13px;line-height:1.45;">{{ $item }}</td>
            </tr>
        @endforeach
    </table>
    @if ($resto > 0)
        <div style="padding-top:7px;color:#6b7280;font-size:12px;">Y {{ $resto }} más. El detalle completo está en el sistema.</div>
    @endif
@endif

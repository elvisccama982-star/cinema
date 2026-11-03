{{-- $titulo, $items (textos) y $vacio: el texto cuando no hay nada que avisar --}}
@php
    $maximo = 15;
    $visibles = collect($items)->take($maximo);
    $resto = count($items) - $visibles->count();
@endphp
<div style="margin:16px 0 6px;color:#1c1c1e;font-size:14px;font-weight:700;">
    {{ $titulo }}@if (count($items)) <span style="color:#6e6e73;font-weight:500;">({{ count($items) }})</span>@endif
</div>
@if ($visibles->isEmpty())
    <div style="color:#1b7f3b;font-size:13px;">{{ $vacio }}</div>
@else
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        @foreach ($visibles as $item)
            <tr>
                <td style="padding:7px 0;border-top:1px solid #e5e5ea;font-size:13px;line-height:1.4;">{{ $item }}</td>
            </tr>
        @endforeach
    </table>
    @if ($resto > 0)
        <div style="padding-top:6px;color:#6e6e73;font-size:12px;">Y {{ $resto }} más. El detalle completo está en el sistema.</div>
    @endif
@endif

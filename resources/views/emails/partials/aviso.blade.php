@php
    [$fondo, $tinta] = [
        'ok' => ['#e8f8ee', '#1b7f3b'],
        'alerta' => ['#fff4e0', '#a15c00'],
        'mal' => ['#fdecea', '#c5281c'],
        'info' => ['#e9f1fb', '#1f5fa8'],
    ][$tono ?? 'info'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:16px;">
    <tr>
        <td style="padding:13px 15px;background:{{ $fondo }};border-radius:12px;color:{{ $tinta }};">
            <div style="font-size:16px;font-weight:700;line-height:1.3;">{{ $titulo }}</div>
            @if (! empty($detalle))
                <div style="margin-top:2px;font-size:13px;line-height:1.4;">{{ $detalle }}</div>
            @endif
        </td>
    </tr>
</table>

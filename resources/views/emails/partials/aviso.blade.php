@php
    [$fondo, $borde, $tinta] = [
        'ok' => ['#f0fdf4', '#16a34a', '#166534'],
        'alerta' => ['#fffbeb', '#d97706', '#92400e'],
        'mal' => ['#fef2f2', '#dc2626', '#991b1b'],
        'info' => ['#eff6ff', '#2563eb', '#1e40af'],
    ][$tono ?? 'info'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:18px;">
    <tr>
        <td bgcolor="{{ $fondo }}" style="padding:13px 16px;background:{{ $fondo }};border-left:4px solid {{ $borde }};border-radius:6px;">
            <div style="color:{{ $tinta }};font-size:15px;font-weight:700;line-height:1.35;">{{ $titulo }}</div>
            @if (! empty($detalle))
                <div style="margin-top:3px;color:#374151;font-size:13px;line-height:1.45;">{{ $detalle }}</div>
            @endif
        </td>
    </tr>
</table>

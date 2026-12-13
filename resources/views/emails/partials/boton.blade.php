{{-- Botón que se ve bien también en Outlook: $url y $texto --}}
@php
    $empresaBoton = \App\Models\CompanySetting::current();
    $colorBoton = preg_match('/^#[0-9a-f]{6}$/i', (string) $empresaBoton->primary_color) ? $empresaBoton->primary_color : '#138ba5';
@endphp
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 20px;">
    <tr>
        <td bgcolor="{{ $colorBoton }}" style="background:{{ $colorBoton }};border-radius:8px;">
            <a href="{{ $url }}" target="_blank" style="display:inline-block;padding:12px 26px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:8px;">{{ $texto }}</a>
        </td>
    </tr>
</table>

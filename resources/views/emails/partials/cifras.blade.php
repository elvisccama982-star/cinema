{{-- $cifras: filas de cifras [['etiqueta', 'valor', 'color opcional'], ...] --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:10px;">
    <tr>
        @foreach ($cifras as $indice => $cifra)
            <td width="{{ floor(100 / count($cifras)) }}%" valign="top" style="padding:0 0 0 {{ $indice ? '10px' : '0' }};">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="padding:11px 13px;border:1px solid #e5e7eb;border-radius:8px;">
                            <div style="color:#6b7280;font-size:10.5px;font-weight:600;letter-spacing:.05em;line-height:1.3;text-transform:uppercase;">{{ $cifra[0] }}</div>
                            <div style="margin-top:4px;color:{{ $cifra[2] ?? '#111827' }};font-size:17px;font-weight:700;line-height:1.2;white-space:nowrap;">{{ $cifra[1] }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        @endforeach
    </tr>
</table>

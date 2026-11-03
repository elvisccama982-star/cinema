{{-- $cifras: filas de cifras [['etiqueta', 'valor', 'color opcional'], ...] --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:8px;">
    <tr>
        @foreach ($cifras as $indice => $cifra)
            <td width="{{ floor(100 / count($cifras)) }}%" valign="top" style="padding:0 0 8px {{ $indice ? '8px' : '0' }};">
                <div style="padding:10px 11px;background:#f2f2f7;border-radius:10px;">
                    <div style="color:#6e6e73;font-size:11px;line-height:1.25;">{{ $cifra[0] }}</div>
                    <div style="margin-top:2px;color:{{ $cifra[2] ?? '#1c1c1e' }};font-size:15px;font-weight:700;line-height:1.25;white-space:nowrap;">{{ $cifra[1] }}</div>
                </div>
            </td>
        @endforeach
    </tr>
</table>

@if (filled($observacion ?? null))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:16px;">
        <tr>
            <td style="padding:10px 13px;border-left:3px solid #c7c7cc;color:#3a3a3c;font-size:13px;line-height:1.45;">
                <strong>Nota:</strong> {{ $observacion }}
            </td>
        </tr>
    </table>
@endif

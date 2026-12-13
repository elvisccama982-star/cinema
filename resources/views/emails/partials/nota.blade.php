@if (filled($observacion ?? null))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:18px;">
        <tr>
            <td bgcolor="#f9fafb" style="padding:11px 14px;background:#f9fafb;border:1px solid #eef0f3;border-radius:6px;color:#374151;font-size:13px;line-height:1.5;">
                <div style="margin-bottom:2px;color:#6b7280;font-size:10.5px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;">Observación</div>
                {{ $observacion }}
            </td>
        </tr>
    </table>
@endif

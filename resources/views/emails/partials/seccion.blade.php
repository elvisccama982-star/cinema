{{-- Encabezado de sección: $titulo y $cantidad opcional --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 4px;">
    <tr>
        <td style="padding-bottom:7px;border-bottom:1px solid #e5e7eb;color:#111827;font-size:13px;font-weight:700;letter-spacing:.02em;">
            {{ $titulo }}@if (! empty($cantidad)) <span style="color:#6b7280;font-weight:500;">· {{ $cantidad }}</span>@endif
        </td>
    </tr>
</table>

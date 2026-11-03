@php
    $empresa = \App\Models\CompanySetting::current();
    $colorMarca = preg_match('/^#[0-9a-f]{6}$/i', (string) $empresa->primary_color) ? $empresa->primary_color : '#138ba5';
    // Incrustado para que se vea fuera de esta red; la vista previa no tiene $message y usa la dirección normal
    $rutaLogo = $empresa->logo_absolute_path;
    $logo = isset($message) && $rutaLogo && is_file($rutaLogo) ? $message->embed($rutaLogo) : $empresa->logo_url;
    $contacto = collect([$empresa->phone, $empresa->email, $empresa->website])->filter()->implode(' · ');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $titulo }}</title>
</head>
<body style="margin:0;padding:0;background:#f2f2f7;font-family:-apple-system,'Segoe UI',Roboto,Arial,Helvetica,sans-serif;color:#1c1c1e;">
    {{-- Texto que los correos muestran junto al asunto en la bandeja --}}
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader ?? '' }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f2f7;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background:#ffffff;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="padding:22px 24px;background:{{ $colorMarca }};color:#ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    @if ($logo)
                                        <td width="52" valign="middle" style="padding-right:12px;">
                                            <img src="{{ $logo }}" alt="" width="44" height="44" style="display:block;width:44px;height:44px;border-radius:10px;background:#ffffff;object-fit:contain;">
                                        </td>
                                    @endif
                                    <td valign="middle" style="color:#ffffff;">
                                        <div style="font-size:12px;font-weight:600;opacity:.9;">{{ $empresa->display_name }}</div>
                                        <div style="margin-top:2px;font-size:20px;font-weight:700;line-height:1.25;">{{ $titulo }}</div>
                                        @if (! empty($subtitulo))
                                            <div style="margin-top:2px;font-size:13px;opacity:.92;">{{ $subtitulo }}</div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px 24px;font-size:14px;line-height:1.5;">
                            @yield('contenido')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:14px 24px 18px;border-top:1px solid #e5e5ea;color:#6e6e73;font-size:12px;line-height:1.5;">
                            @if (! empty($enviadoPor))
                                <div>Enviado por {{ $enviadoPor }} el {{ now('America/Lima')->format('d/m/Y \a \l\a\s h:i A') }}</div>
                            @endif
                            <div>{{ $empresa->display_name }}{{ $contacto ? ' · ' . $contacto : '' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

@php
    $empresa = \App\Models\CompanySetting::current();
    $colorMarca = preg_match('/^#[0-9a-f]{6}$/i', (string) $empresa->primary_color) ? $empresa->primary_color : '#138ba5';
    // Incrustado para que se vea fuera de esta red; la vista previa no tiene $message y usa la dirección normal
    $rutaLogo = $empresa->logo_absolute_path;
    $logo = isset($message) && $rutaLogo && is_file($rutaLogo) ? $message->embed($rutaLogo) : $empresa->logo_url;
    $inicial = mb_strtoupper(mb_substr((string) $empresa->display_name, 0, 1)) ?: 'C';
    // La razón social solo si se configuró de verdad: "Laravel" es el valor por defecto del framework
    $razonSocial = trim((string) $empresa->company_name);
    $legal = collect([
        $razonSocial !== '' && $razonSocial !== 'Laravel' && $razonSocial !== $empresa->display_name ? $razonSocial : null,
        filled($empresa->ruc) ? 'RUC ' . $empresa->ruc : null,
    ])->filter()->implode(' · ');
    $contacto = collect([$empresa->phone, $empresa->email, $empresa->website])->filter()->implode(' · ');
    $fuente = "'Segoe UI', -apple-system, Roboto, Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $titulo }}</title>
    <style>
        @media (max-width: 520px) {
            .correo-bloque { padding-left: 18px !important; padding-right: 18px !important; }
            .correo-titulo { font-size: 20px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#f4f5f7;font-family:{{ $fuente }};color:#1f2937;-webkit-text-size-adjust:100%;">
    {{-- Texto que la bandeja muestra junto al asunto; el relleno evita que se cuele el resto del correo --}}
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">{{ $preheader ?? '' }}{!! str_repeat('&#847;&zwnj;&nbsp;', 60) !!}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f4f5f7" style="background:#f4f5f7;">
        <tr>
            <td align="center" style="padding:28px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    {{-- Marca --}}
                    <tr>
                        <td class="correo-bloque" style="padding:0 4px 14px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="middle" style="padding-right:10px;">
                                        @if ($logo)
                                            <img src="{{ $logo }}" alt="{{ $empresa->display_name }}" width="36" height="36" style="display:block;width:36px;height:36px;border-radius:8px;border:0;object-fit:contain;background:#ffffff;">
                                        @else
                                            <div style="width:36px;height:36px;border-radius:8px;background:{{ $colorMarca }};color:#ffffff;font-size:17px;font-weight:700;line-height:36px;text-align:center;">{{ $inicial }}</div>
                                        @endif
                                    </td>
                                    <td valign="middle" style="font-size:15px;font-weight:700;color:#111827;">{{ $empresa->display_name }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Documento --}}
                    <tr>
                        <td bgcolor="#ffffff" style="background:#ffffff;border:1px solid #e5e7eb;border-top:4px solid {{ $colorMarca }};border-radius:10px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td class="correo-bloque" style="padding:26px 30px 6px;">
                                        @if (! empty($etiqueta))
                                            <div style="margin-bottom:6px;color:{{ $colorMarca }};font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">{{ $etiqueta }}</div>
                                        @endif
                                        <h1 class="correo-titulo" style="margin:0;color:#111827;font-size:22px;font-weight:700;line-height:1.3;">{{ $titulo }}</h1>
                                        @if (! empty($subtitulo))
                                            <div style="margin-top:4px;color:#6b7280;font-size:14px;">{{ $subtitulo }}</div>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="correo-bloque" style="padding:18px 30px 26px;font-size:14px;line-height:1.55;color:#1f2937;">
                                        @yield('contenido')
                                    </td>
                                </tr>
                                @if (! empty($enviadoPor))
                                    <tr>
                                        <td class="correo-bloque" bgcolor="#f9fafb" style="padding:13px 30px;background:#f9fafb;border-top:1px solid #eef0f3;border-radius:0 0 10px 10px;color:#6b7280;font-size:12px;">
                                            Generado por <strong style="color:#374151;">{{ $enviadoPor }}</strong> el {{ now('America/Lima')->format('d/m/Y') }} a las {{ now('America/Lima')->format('h:i A') }}
                                        </td>
                                    </tr>
                                @endif
                            </table>
                        </td>
                    </tr>

                    {{-- Pie --}}
                    <tr>
                        <td class="correo-bloque" align="center" style="padding:20px 16px 0;color:#9ca3af;font-size:12px;line-height:1.6;">
                            <div style="color:#6b7280;font-weight:600;">{{ $empresa->display_name }}</div>
                            @if ($legal !== '')<div>{{ $legal }}</div>@endif
                            @if (filled($empresa->address))<div>{{ $empresa->address }}</div>@endif
                            @if ($contacto !== '')<div>{{ $contacto }}</div>@endif
                            <div style="margin-top:8px;">Este es un correo automático del sistema. Por favor, no respondas a este mensaje.</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

@extends('emails.layouts.base', [
    'titulo' => 'Tu acceso al sistema',
    'subtitulo' => 'Clave temporal',
    'preheader' => 'Ingresa con tu clave temporal y cámbiala por una personal.',
])

@section('contenido')
    <p style="margin:0 0 12px;">Hola <strong>{{ $user->name }}</strong>, se generó una clave temporal para tu cuenta.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:16px;background:#f2f2f7;border-radius:12px;">
        <tr>
            <td style="padding:14px 16px;">
                <div style="color:#6e6e73;font-size:12px;">Usuario</div>
                <div style="font-size:15px;font-weight:700;">{{ $user->username ?: $user->email }}</div>
                <div style="margin-top:10px;color:#6e6e73;font-size:12px;">Clave temporal</div>
                <div style="font-family:Consolas,Menlo,monospace;font-size:20px;font-weight:700;letter-spacing:.04em;">{{ $temporaryPassword }}</div>
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin-bottom:16px;">
        <tr>
            <td style="background:#1c1c1e;border-radius:10px;">
                <a href="{{ $loginUrl }}" style="display:inline-block;padding:11px 22px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;">Ingresar al sistema</a>
            </td>
        </tr>
    </table>

    @include('emails.partials.aviso', [
        'tono' => 'info',
        'titulo' => 'Al ingresar deberás cambiarla',
        'detalle' => 'El sistema te pedirá crear una clave personal. No compartas este correo.',
    ])

    <p style="margin:0;color:#6e6e73;font-size:13px;">Si no esperabas este correo, avisa al administrador.</p>
@endsection

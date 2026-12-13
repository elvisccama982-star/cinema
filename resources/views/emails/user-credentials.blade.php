@php $empresaNombre = \App\Models\CompanySetting::current()->display_name; @endphp
@extends('emails.layouts.base', [
    'etiqueta' => 'Cuenta de usuario',
    'titulo' => 'Tus datos de acceso',
    'preheader' => 'Tu usuario y una clave temporal para ingresar a ' . $empresaNombre . '.',
])

@section('contenido')
    <p style="margin:0 0 6px;">Hola, <strong>{{ $user->name }}</strong>:</p>
    <p style="margin:0 0 18px;color:#374151;">Se generó una clave temporal para tu cuenta en el sistema de {{ $empresaNombre }}. Úsala solo para tu primer ingreso.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:20px;border:1px solid #e5e7eb;border-radius:8px;">
        <tr>
            <td style="padding:13px 16px;border-bottom:1px solid #f0f1f3;">
                <div style="color:#6b7280;font-size:10.5px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;">Usuario</div>
                <div style="margin-top:2px;color:#111827;font-size:15px;font-weight:700;">{{ $user->username ?: $user->email }}</div>
            </td>
        </tr>
        <tr>
            <td style="padding:13px 16px;">
                <div style="color:#6b7280;font-size:10.5px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;">Clave temporal</div>
                <div style="margin-top:2px;color:#111827;font-family:Consolas,Menlo,'Courier New',monospace;font-size:20px;font-weight:700;letter-spacing:.06em;">{{ $temporaryPassword }}</div>
            </td>
        </tr>
    </table>

    @include('emails.partials.boton', ['url' => $loginUrl, 'texto' => 'Ingresar al sistema'])

    @include('emails.partials.seccion', ['titulo' => 'Qué sigue'])
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 18px;font-size:13px;color:#374151;">
        @foreach (['Ingresa con tu usuario y la clave temporal.', 'El sistema te pedirá crear una clave personal.', 'Desde Mi perfil puedes activar Google Authenticator para más seguridad.'] as $n => $paso)
            <tr>
                <td width="26" valign="top" style="padding:4px 0;color:#9ca3af;font-weight:700;">{{ $n + 1 }}.</td>
                <td style="padding:4px 0;line-height:1.45;">{{ $paso }}</td>
            </tr>
        @endforeach
    </table>

    @include('emails.partials.aviso', [
        'tono' => 'info',
        'titulo' => 'Protege tu cuenta',
        'detalle' => 'Nadie del equipo te pedirá esta clave. Si no solicitaste este acceso, avisa al administrador.',
    ])
@endsection

@php $empresaNombre = \App\Models\CompanySetting::current()->display_name; @endphp
@extends('emails.layouts.base', [
    'etiqueta' => 'Seguridad de la cuenta',
    'titulo' => 'Restablece tu clave',
    'preheader' => 'Usa este enlace para crear una clave nueva. Vence en ' . $minutos . ' minutos.',
])

@section('contenido')
    <p style="margin:0 0 6px;">Hola, <strong>{{ $nombre }}</strong>:</p>
    <p style="margin:0 0 18px;color:#374151;">Recibimos una solicitud para restablecer la clave de tu cuenta en el sistema de {{ $empresaNombre }}. Para crear una nueva, usa el siguiente botón:</p>

    @include('emails.partials.boton', ['url' => $url, 'texto' => 'Crear una clave nueva'])

    <p style="margin:0 0 18px;color:#6b7280;font-size:13px;">El enlace vence en {{ $minutos }} minutos y solo se puede usar una vez.</p>

    @include('emails.partials.aviso', [
        'tono' => 'info',
        'titulo' => '¿No lo pediste tú?',
        'detalle' => 'Ignora este correo: tu clave actual seguirá funcionando. Si recibes varios sin pedirlos, avisa al administrador.',
    ])

    <div style="margin-top:6px;color:#9ca3af;font-size:12px;line-height:1.5;word-break:break-all;">
        Si el botón no funciona, copia este enlace en tu navegador:<br>
        <a href="{{ $url }}" style="color:#6b7280;">{{ $url }}</a>
    </div>
@endsection

Hola, {{ $nombre }}:

Recibimos una solicitud para restablecer la clave de tu cuenta en el sistema de {{ \App\Models\CompanySetting::current()->display_name }}.

Crea una clave nueva aquí:
{{ $url }}

El enlace vence en {{ $minutos }} minutos y solo se puede usar una vez.
Si no lo pediste, ignora este correo: tu clave actual seguirá funcionando.

--
{{ \App\Models\CompanySetting::current()->display_name }} · Correo automático, no respondas a este mensaje.

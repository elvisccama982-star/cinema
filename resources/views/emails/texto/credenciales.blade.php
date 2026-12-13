Hola, {{ $user->name }}:

Se generó una clave temporal para tu cuenta en el sistema de {{ \App\Models\CompanySetting::current()->display_name }}.

Usuario: {{ $user->username ?: $user->email }}
Clave temporal: {{ $temporaryPassword }}
Ingresar: {{ $loginUrl }}

Qué sigue:
1. Ingresa con tu usuario y la clave temporal.
2. El sistema te pedirá crear una clave personal.
3. Desde Mi perfil puedes activar Google Authenticator.

Nadie del equipo te pedirá esta clave. Si no solicitaste este acceso, avisa al administrador.

--
{{ \App\Models\CompanySetting::current()->display_name }} · Correo automático, no respondas a este mensaje.

Hola {{ $user->name }}, se generó una clave temporal para tu cuenta.

Usuario: {{ $user->username ?: $user->email }}
Clave temporal: {{ $temporaryPassword }}
Ingresar: {{ $loginUrl }}

Al ingresar deberás crear una clave personal. No compartas este correo.
Si no esperabas este correo, avisa al administrador.

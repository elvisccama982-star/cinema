<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Verificación | {{ \App\Models\CompanySetting::current()->display_name }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 16px; background: url('{{ asset('img/fondo.jpeg') }}') no-repeat center center fixed; background-size: cover; }
        .caja { width: 100%; max-width: 400px; padding: 36px 32px; border-radius: 20px; background: #fff; box-shadow: 0 10px 30px rgba(0, 0, 0, .1); text-align: center; }
        .icono { display: grid; place-items: center; width: 56px; height: 56px; margin: 0 auto 14px; border-radius: 16px; background: #e8f7ee; color: #27ae60; font-size: 24px; }
        h1 { margin-bottom: 6px; color: #1c1c1e; font-size: 20px; font-weight: 700; }
        p { color: #6e6e73; font-size: 14px; line-height: 1.45; }
        .error { margin-top: 14px; padding: 10px 12px; border-radius: 10px; background: #fdecea; color: #c5281c; font-size: 13px; font-weight: 500; }
        input { width: 100%; margin-top: 18px; padding: 12px; border: 1px solid #ccc; border-radius: 12px; outline: 0; color: #1c1c1e; font-size: 26px; font-weight: 700; letter-spacing: .3em; text-align: center; }
        input.es-recuperacion { font-size: 17px; letter-spacing: .08em; text-transform: uppercase; }
        input:focus { border-color: #27ae60; box-shadow: 0 0 0 3px rgba(39, 174, 96, .18); }
        button[type="submit"] { width: 100%; margin-top: 12px; padding: 12px; border: 0; border-radius: 10px; background: #27ae60; color: #fff; font-size: 16px; font-weight: 500; cursor: pointer; }
        button[type="submit"]:hover { background: #219150; }
        button[type="submit"]:disabled { opacity: .65; cursor: default; }
        .enlaces { display: flex; flex-direction: column; gap: 8px; margin-top: 16px; font-size: 13px; }
        .enlace { padding: 0; border: 0; background: none; color: #219150; font-size: 13px; font-weight: 500; text-decoration: none; cursor: pointer; }
        .enlace--suave { color: #6e6e73; }
    </style>
</head>
<body>
    <main class="caja">
        <div class="icono" aria-hidden="true"><i class="fas fa-shield-alt"></i></div>
        <h1>Verificación en dos pasos</h1>
        <p id="ayuda">Abre Google Authenticator y escribe el código de 6 dígitos.</p>

        @error('codigo')
            <div class="error" role="alert">{{ $message }}</div>
        @enderror

        <form action="{{ route('login.dos-pasos.verificar') }}" method="POST" id="formulario" autocomplete="off">
            @csrf
            <input type="text" name="codigo" id="codigo" inputmode="numeric" maxlength="6" placeholder="000000" aria-label="Código de verificación" aria-describedby="ayuda" autocomplete="one-time-code" required autofocus>
            <button type="submit" id="enviar">Verificar</button>
        </form>

        <div class="enlaces">
            <button type="button" class="enlace" id="cambiarModo">No tengo mi celular: usar un código de recuperación</button>
            <a href="{{ route('login') }}" class="enlace enlace--suave">Volver a iniciar sesión</a>
        </div>
    </main>

    <script>
        (function () {
            const campo = document.getElementById('codigo');
            const formulario = document.getElementById('formulario');
            const enviar = document.getElementById('enviar');
            const ayuda = document.getElementById('ayuda');
            const cambiar = document.getElementById('cambiarModo');
            let recuperacion = false;

            campo.addEventListener('input', () => {
                if (recuperacion) return;
                campo.value = campo.value.replace(/\D/g, '');
                if (campo.value.length === 6) formulario.requestSubmit();
            });

            cambiar.addEventListener('click', () => {
                recuperacion = !recuperacion;
                campo.value = '';
                campo.maxLength = recuperacion ? 20 : 6;
                campo.inputMode = recuperacion ? 'text' : 'numeric';
                campo.placeholder = recuperacion ? 'XXXXXX-XXXXXX' : '000000';
                campo.classList.toggle('es-recuperacion', recuperacion);
                ayuda.textContent = recuperacion ? 'Escribe uno de los códigos de recuperación que guardaste. Cada uno sirve una sola vez.' : 'Abre Google Authenticator y escribe el código de 6 dígitos.';
                cambiar.textContent = recuperacion ? 'Usar el código de la app' : 'No tengo mi celular: usar un código de recuperación';
                campo.focus();
            });

            formulario.addEventListener('submit', () => {
                enviar.disabled = true;
                enviar.textContent = 'Verificando…';
            });
        })();
    </script>
</body>
</html>

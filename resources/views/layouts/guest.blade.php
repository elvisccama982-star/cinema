<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Acceso' }} · CineEstación</title>
    <style>
        :root { color-scheme: light dark; --bg: #f2f2f7; --card: #fff; --ink: #1c1c1e; --muted: #6e6e73; --fill: rgba(120, 120, 128, .12); --accent: #138ba5; --red: #ff3b30; --green: #248a3d; }
        @media (prefers-color-scheme: dark) { :root { --bg: #000; --card: #1c1c1e; --ink: #f2f2f7; --muted: #98989d; --red: #ff453a; --green: #30d158; } }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 16px; background: var(--bg); color: var(--ink); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, sans-serif; }
        main { width: 100%; max-width: 400px; }
        .g-brand { display: flex; flex-direction: column; align-items: center; gap: 10px; margin-bottom: 18px; color: var(--ink); font-size: 15px; font-weight: 600; text-decoration: none; }
        .g-logo { width: 56px; height: 56px; display: grid; place-items: center; border-radius: 16px; background: var(--accent); color: #fff; }
        .g-logo svg { width: 28px; height: 28px; }
        .g-card { padding: 24px 20px 20px; border-radius: 22px; background: var(--card); box-shadow: 0 10px 40px rgba(0, 0, 0, .08); }
        h1 { margin: 0 0 6px; font-size: 22px; font-weight: 700; letter-spacing: -.02em; }
        .g-text { margin: 0 0 18px; color: var(--muted); font-size: 14.5px; line-height: 1.45; }
        .g-status { margin: 0 0 14px; padding: 10px 12px; border-radius: 12px; background: rgba(52, 199, 89, .14); color: var(--green); font-size: 14px; font-weight: 500; }
        label { display: block; margin: 0 0 12px; color: var(--muted); font-size: 13px; font-weight: 500; }
        input { display: block; width: 100%; height: 46px; margin-top: 5px; padding: 0 14px; border: 0; border-radius: 12px; outline: 0; background: var(--fill); color: var(--ink); font-size: 16px; }
        input:focus { box-shadow: 0 0 0 3px rgba(19, 139, 165, .3); }
        input[aria-invalid="true"] { box-shadow: 0 0 0 2px var(--red); }
        .g-error { display: block; margin-top: 5px; color: var(--red); font-size: 13px; font-weight: 500; }
        .g-btn { display: block; width: 100%; height: 46px; margin-top: 6px; border: 0; border-radius: 999px; background: var(--accent); color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; text-align: center; text-decoration: none; line-height: 46px; }
        .g-btn:disabled { opacity: .6; }
        .g-btn--plain { background: transparent; color: var(--accent); }
        .g-foot { margin-top: 14px; text-align: center; }
        .g-foot a { color: var(--accent); font-size: 14px; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <a href="{{ url('/') }}" class="g-brand">
            <span class="g-logo" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm0 3v2h2V7H4Zm14 0v2h2V7h-2ZM4 11v2h2v-2H4Zm14 0v2h2v-2h-2ZM4 15v2h2v-2H4Zm14 0v2h2v-2h-2ZM10 9v6l5-3-5-3Z"/></svg>
            </span>
            CineEstación
        </a>
        <div class="g-card">
            {{ $slot }}
        </div>
    </main>
    <script>
        // Evita enviar dos veces
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                setTimeout(function () { form.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; }); }, 0);
            });
        });
    </script>
</body>
</html>

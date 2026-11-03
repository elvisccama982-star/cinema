{{-- Independiente del panel: debe funcionar aunque falle la base de datos o la sesión. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · CineEstación</title>
    <style>
        :root { color-scheme: light dark; --bg: #f2f2f7; --card: #fff; --ink: #1c1c1e; --muted: #6e6e73; --accent: #007aff; }
        @media (prefers-color-scheme: dark) { :root { --bg: #000; --card: #1c1c1e; --ink: #f2f2f7; --muted: #98989d; } }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 16px; background: var(--bg); color: var(--ink); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, Roboto, sans-serif; }
        main { width: 100%; max-width: 420px; padding: 32px 24px; border-radius: 24px; background: var(--card); box-shadow: 0 10px 40px rgba(0, 0, 0, .08); text-align: center; }
        .code { display: inline-grid; place-items: center; width: 64px; height: 64px; margin-bottom: 16px; border-radius: 18px; background: @yield('color', '#007aff'); color: #fff; font-size: 22px; font-weight: 700; }
        h1 { margin: 0 0 8px; font-size: 22px; font-weight: 700; letter-spacing: -.02em; }
        p { margin: 0 0 22px; color: var(--muted); font-size: 15px; line-height: 1.45; }
        a { display: inline-block; padding: 11px 22px; border-radius: 999px; background: var(--accent); color: #fff; font-size: 15px; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Volver al inicio</a>
    </main>
</body>
</html>

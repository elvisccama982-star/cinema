<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-hp-theme="light" data-hp-accent="oceano">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'CineEstación'))</title>

    <script>
        (function () {
            try {
                const root = document.documentElement;
                const mode = localStorage.getItem('hp-theme') || localStorage.getItem('cinema-theme-mode') || 'light';
                const accent = localStorage.getItem('hp-accent') || localStorage.getItem('cinema-theme-accent') || 'oceano';
                const accents = ['morado', 'fucsia', 'oceano', 'esmeralda', 'azul', 'cielo', 'lima', 'ambar', 'naranja', 'rosa', 'elegante'];
                root.dataset.hpTheme = ['light', 'dark'].includes(mode) ? mode : 'light';
                root.dataset.hpAccent = accents.includes(accent) ? accent : 'oceano';
                root.dataset.cinemaTheme = root.dataset.hpTheme;
                root.dataset.cinemaAccent = root.dataset.hpAccent;
                // Se aplica antes de pintar para que el panel no salte al cargar
                if (localStorage.getItem('hp-sidebar-mode') === 'compact') { root.dataset.hpSidebar = 'compact'; }
            } catch (error) {
                // El panel funciona aunque el navegador bloquee localStorage.
            }
        }());
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/bs5-compat.css') }}?v={{ filemtime(public_path('css/bs5-compat.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}?v={{ filemtime(public_path('css/admin-theme.css')) }}">
    @stack('css')
    @yield('css')
    <link rel="stylesheet" href="{{ asset('css/hp-shell.css') }}?v={{ filemtime(public_path('css/hp-shell.css')) }}">
    {{-- Tema iOS común a todas las pantallas (va al final para unificar los estilos de cada vista) --}}
    <link rel="stylesheet" href="{{ asset('css/ui-ios.css') }}?v={{ filemtime(public_path('css/ui-ios.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui-modals.css') }}?v={{ filemtime(public_path('css/ui-modals.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui-sidebar.css') }}?v={{ filemtime(public_path('css/ui-sidebar.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui-select.css') }}?v={{ filemtime(public_path('css/ui-select.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/ui-cards.css') }}?v={{ filemtime(public_path('css/ui-cards.css')) }}">
</head>
<body class="hp-app-shell @yield('body_class')" data-session-status-url="{{ route('session.status') }}" data-login-url="{{ route('login') }}">
    <script>
        // Aplica el modo oscuro antes de pintar para evitar el destello blanco.
        if (document.documentElement.dataset.hpTheme === 'dark') { document.body.classList.add('dark-mode'); }
    </script>
    @php($hpMenu = config('cinema.menu', []))

    <div class="hp-shell">
        @include('layouts.partials.hp-sidebar', ['menu' => $hpMenu])

        <div class="hp-shell__main">
            @include('layouts.partials.hp-topbar')

            <main class="hp-main" id="hp-main">
                @php($hpContentHeader = trim((string) View::getSection('content_header')))
                @if($hpContentHeader !== '')
                    <div class="hp-content-header">
                        {!! $hpContentHeader !!}
                    </div>
                @endif

                <div class="hp-content">
                    @stack('content')
                    @yield('content')
                </div>
            </main>

            @hasSection('footer')
                <footer class="hp-footer">@yield('footer')</footer>
            @endif
        </div>
    </div>

    <button type="button" class="hp-sidebar-backdrop" data-hp-sidebar-close aria-label="Cerrar menú lateral"></button>

    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/bs5-compat.js') }}?v={{ filemtime(public_path('js/bs5-compat.js')) }}"></script>
    <script src="{{ asset('js/ui-modals.js') }}?v={{ filemtime(public_path('js/ui-modals.js')) }}"></script>
    <script src="{{ asset('js/ui-select.js') }}?v={{ filemtime(public_path('js/ui-select.js')) }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script>
        // Varias pantallas registran su inicialización aquí; se ejecuta cuando el DOM está listo.
        window.CodexLivePage = window.CodexLivePage || {
            register: function (name, init) {
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', init, { once: true });
                } else {
                    init();
                }
            }
        };

        // Confirmación común: <form data-confirm="¿Eliminar X?" data-confirm-danger="Eliminar">
        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!form.matches || !form.matches('form[data-confirm]') || form.dataset.confirmed) return;
            event.preventDefault();
            Swal.fire({
                title: form.dataset.confirm,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: form.dataset.confirmDanger || 'Confirmar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#ff3b30',
                reverseButtons: true
            }).then(function (r) {
                if (r.isConfirmed) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });
    </script>
    @stack('js')
    @yield('js')
    <script src="{{ asset('js/admin-theme.js') }}?v={{ filemtime(public_path('js/admin-theme.js')) }}"></script>
    <script src="{{ asset('js/ui-sidebar.js') }}?v={{ filemtime(public_path('js/ui-sidebar.js')) }}"></script>
</body>
</html>

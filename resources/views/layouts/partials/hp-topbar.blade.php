@php
    $tituloPantalla = trim(html_entity_decode(strip_tags($__env->yieldContent('title')), ENT_QUOTES, 'UTF-8'));
    $usuario = Auth::user();
    $verCaja = $usuario && $usuario->can('cash.open') || $usuario && $usuario->can('cash.close');
    $cajaAbierta = $verCaja && \App\Support\CajaGuard::cajaAbierta();
    $rolUsuario = $usuario
        ? \App\Support\RoleCatalog::primaryRoleNameFor($usuario->getRoleNames()->all())
        : null;
    $accentLabels = [
        'morado' => 'Morado', 'fucsia' => 'Fucsia', 'oceano' => 'Océano',
        'esmeralda' => 'Esmeralda', 'azul' => 'Azul', 'cielo' => 'Cielo',
        'lima' => 'Lima', 'ambar' => 'Ámbar', 'naranja' => 'Naranja',
        'rosa' => 'Rosa', 'elegante' => 'Elegante',
    ];
@endphp

<header class="hp-topbar">
    <div class="hp-topbar__left">
        <button type="button" class="hp-menu-toggle" data-hp-sidebar-toggle aria-label="Abrir menú de navegación" aria-controls="hp-sidebar" aria-expanded="false">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>

        @hasSection('content_top_nav_left')
            <div class="hp-topbar__context">
                @yield('content_top_nav_left')
            </div>
        @elseif ($tituloPantalla !== '')
            <div class="hp-topbar__titulo">{{ $tituloPantalla }}</div>
        @endif
    </div>

    <form action="{{ route('global-search.index') }}" method="GET" class="hp-topbar__buscar" role="search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" placeholder="Buscar clientes, películas, ventas…" aria-label="Buscar en el sistema" autocomplete="off">
    </form>

    <div class="hp-topbar__right">
        @if ($verCaja)
            <a href="{{ url($cajaAbierta ? 'caja/cierre' : 'caja/apertura') }}" class="hp-caja-chip {{ $cajaAbierta ? 'is-abierta' : '' }}" title="{{ $cajaAbierta ? 'Ir al cierre de caja' : 'Abrir caja' }}">
                <span class="hp-caja-chip__punto" aria-hidden="true"></span>{{ $cajaAbierta ? 'Caja abierta' : 'Caja cerrada' }}
            </a>
        @endif

        <span class="hp-reloj" id="hp-reloj" title="Hora de Lima">{{ now('America/Lima')->translatedFormat('D d M') }} · {{ now('America/Lima')->format('h:i A') }}</span>

        <span class="hp-topbar__separador" aria-hidden="true"></span>

        <details class="hp-popover hp-notifications" id="hp-notificaciones" data-url="{{ route('notificaciones.panel') }}">
            @include('layouts.partials.hp-notificaciones')
        </details>
        @can('cash.view')
            @include('layouts.partials.hp-aviso-yape')
        @endcan

        <details class="hp-popover hp-appearance">
            <summary class="hp-topbar__icon-button" aria-label="Cambiar apariencia" title="Apariencia">
                <i class="bi bi-palette" aria-hidden="true"></i>
                <span class="sr-only" id="hp-appearance-summary">Claro · Océano</span>
            </summary>
            <div class="hp-popover__panel hp-appearance__panel">
                <div class="hp-popover__heading">
                    <div><strong>Personaliza tu panel</strong><small>Elige modo y color principal</small></div>
                    <i class="bi bi-stars" aria-hidden="true"></i>
                </div>
                <div class="hp-appearance__section">
                    <span class="hp-appearance__label">Modo</span>
                    <div class="hp-appearance__modes">
                        <button type="button" class="hp-choice" data-theme-mode="light" aria-pressed="false"><i class="bi bi-sun-fill"></i> Claro</button>
                        <button type="button" class="hp-choice" data-theme-mode="dark" aria-pressed="false"><i class="bi bi-moon-stars-fill"></i> Oscuro</button>
                    </div>
                </div>
                <div class="hp-appearance__section">
                    <span class="hp-appearance__label">Color principal</span>
                    <div class="hp-appearance__colors">
                        @foreach ($accentLabels as $accentKey => $accentLabel)
                            <button type="button" class="hp-choice hp-choice--color" data-theme-accent="{{ $accentKey }}" aria-pressed="false">
                                <span class="hp-color-swatch hp-color-swatch--{{ $accentKey }}"></span>{{ $accentLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </details>


        @yield('content_top_nav_right')

        @if (Auth::user())
            <details class="hp-popover hp-user-menu">
                <summary class="hp-user-trigger">
                    <span class="hp-user-avatar">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                    <span><strong>{{ Auth::user()->name }}</strong><small>{{ $rolUsuario ? \App\Support\RoleCatalog::displayRoleName($rolUsuario) : 'Usuario' }}</small></span>
                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="hp-popover__panel hp-user-menu__panel">
                    <a href="{{ route('profile.edit') }}"><i class="bi bi-person-circle"></i> Mi perfil</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</button>
                    </form>
                </div>
            </details>
        @endif
    </div>
</header>

<script>
    (function () {
        const reloj = document.getElementById('hp-reloj');
        const dia = new Intl.DateTimeFormat('es-PE', { timeZone: 'America/Lima', weekday: 'short', day: '2-digit', month: 'short' });
        const hora = new Intl.DateTimeFormat('es-PE', { timeZone: 'America/Lima', hour: '2-digit', minute: '2-digit', hour12: true });
        const pintar = () => { reloj.textContent = dia.format(new Date()).replace(/[.,]/g, '') + ' · ' + hora.format(new Date()).replace(/\s*([ap])\.?\s*m\.?/i, (_, letra) => ' ' + letra.toUpperCase() + 'M'); };
        pintar();
        setInterval(pintar, 20000);

        // La campana se renueva sola; con el panel abierto no se toca para no moverlo mientras se lee
        const campana = document.getElementById('hp-notificaciones');
        setInterval(async () => {
            if (document.hidden || campana.open) return;
            try {
                const respuesta = await fetch(campana.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (respuesta.ok && !respuesta.redirected) campana.innerHTML = await respuesta.text();
            } catch (error) {
                // Sin conexión queda el último dato; se reintenta en la siguiente vuelta
            }
        }, 60000);
    })();
</script>

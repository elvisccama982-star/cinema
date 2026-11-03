@php
    $notifications = collect($appNotifications ?? []);
    $notificationCount = (int) ($appNotificationsCount ?? 0);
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
        @endif
    </div>

    <div class="hp-topbar__right">
        <details class="hp-popover hp-notifications">
            <summary class="hp-topbar__icon-button" aria-label="Ver notificaciones">
                <i class="bi bi-bell" aria-hidden="true"></i>
                @if ($notificationCount > 0)
                    <span class="hp-notification-count">{{ min($notificationCount, 99) }}</span>
                @endif
            </summary>
            <div class="hp-popover__panel hp-notifications__panel">
                <div class="hp-popover__heading">
                    <div><strong>{{ $notificationCount }} alertas activas</strong><small>Eventos importantes del sistema</small></div>
                    <i class="bi bi-bell" aria-hidden="true"></i>
                </div>
                <div class="hp-notifications__list">
                    @forelse ($notifications as $notification)
                        <a href="{{ $notification['url'] ?? '#' }}" class="hp-notification-item">
                            <span class="hp-notification-item__icon"><i class="{{ $notification['icon'] ?? 'bi bi-bell' }}" aria-hidden="true"></i></span>
                            <span><strong>{{ $notification['title'] ?? 'Notificación' }}</strong><small>{{ $notification['message'] ?? '' }}</small></span>
                            @if (!empty($notification['count']))<b>{{ $notification['count'] }}</b>@endif
                        </a>
                    @empty
                        <p class="hp-popover__empty">Sin alertas nuevas por ahora.</p>
                    @endforelse
                </div>
            </div>
        </details>

        <details class="hp-popover hp-appearance">
            <summary class="hp-appearance__trigger">
                <span class="hp-appearance__icon"><i class="bi bi-palette-fill" aria-hidden="true"></i></span>
                <span><strong>Apariencia</strong><small id="hp-appearance-summary">Claro · Océano</small></span>
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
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

        <span class="hp-company-chip"><i class="bi bi-building" aria-hidden="true"></i><span>Centro de operaciones</span></span>
        <span class="hp-date-chip"><i class="bi bi-calendar3" aria-hidden="true"></i>{{ now('America/Lima')->format('d/m/Y') }}</span>

        @yield('content_top_nav_right')

        @if (Auth::user())
            <details class="hp-popover hp-user-menu">
                <summary class="hp-user-trigger">
                    <span class="hp-user-avatar">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                    <span><strong>{{ Auth::user()->name }}</strong><small>Usuario del sistema</small></span>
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

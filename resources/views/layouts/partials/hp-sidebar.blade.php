@php
    $user = auth()->user();

    $canSeeMenuItem = static function (array $item) use ($user): bool {
        return empty($item['can']) || ($user && $user->can($item['can']));
    };

    // Solo se dibuja lo que este usuario puede ver; un título sin opciones debajo no aparece.
    $blocks = [];
    $pendingHeader = null;
    foreach ($menu as $item) {
        if (($item['type'] ?? null) === 'fullscreen-widget' || ! $canSeeMenuItem($item)) {
            continue;
        }
        if (! empty($item['header'])) {
            $pendingHeader = $item['header'];
            continue;
        }
        $children = collect($item['submenu'] ?? [])->filter($canSeeMenuItem)->values();
        if ($children->isEmpty() && empty($item['url'])) {
            continue;
        }
        if ($pendingHeader !== null) {
            $blocks[] = ['header' => $pendingHeader];
            $pendingHeader = null;
        }
        $blocks[] = array_merge($item, ['children' => $children]);
    }

    // La pantalla actual es la opción cuya dirección coincide de forma más específica:
    // en /ventas/crear se marca "Punto de venta" y no también "Ventas registradas".
    $currentPath = collect($blocks)
        ->flatMap(fn (array $block) => collect($block['children'] ?? [])->push($block)->pluck('url'))
        ->filter()
        ->map(fn ($url) => trim((string) $url, '/'))
        ->filter(fn ($path) => $path !== '' && (request()->is($path) || request()->is($path . '/*')))
        ->sortByDesc(fn ($path) => strlen($path))
        ->first();
    if ($currentPath === null && request()->is('dashboard-personal')) {
        $currentPath = 'dashboard';
    }
    $isCurrent = static fn (array $item): bool => $currentPath !== null && trim((string) ($item['url'] ?? ''), '/') === $currentPath;

    $userName = $user?->name ?? '';
    $userRole = $user ? optional($user->roles->first())->name : null;
    $userInitial = mb_strtoupper(mb_substr($userName, 0, 1));
@endphp

<aside class="hp-sidebar" id="hp-sidebar" aria-label="Navegación principal">
    <div class="hp-sidebar__brand">
        <a href="{{ url(config('cinema.dashboard_url', 'dashboard')) }}" class="hp-brand" aria-label="Ir al inicio de CineEstación">
            <span class="hp-brand__mark" aria-hidden="true"><i class="bi bi-film"></i></span>
            <span class="hp-brand__copy"><strong>CineEstación</strong><small>Gestión de cine privado</small></span>
        </a>
        <button type="button" class="hp-sidebar__close" data-hp-sidebar-close aria-label="Cerrar menú">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>

    @canany(['services.create', 'sales.create'])
        <div class="sb-quick">
            @can('services.create')
                <a href="{{ route('alquileres.create') }}" class="sb-quick__main" title="Nuevo servicio">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Nuevo servicio</span>
                </a>
            @endcan
            @can('sales.create')
                <a href="{{ route('ventas.crear') }}" class="sb-quick__alt" title="Punto de venta" aria-label="Punto de venta">
                    <i class="bi bi-cart-plus-fill" aria-hidden="true"></i>
                </a>
            @endcan
        </div>
    @endcanany

    <label class="sb-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" id="sbSearch" placeholder="Buscar en el menú" autocomplete="off" aria-label="Buscar en el menú">
        <kbd>Ctrl K</kbd>
    </label>

    <nav class="hp-sidebar__nav" id="sbNav" aria-label="Módulos del sistema">
        @foreach ($blocks as $block)
            @if (! empty($block['header']))
                <div class="hp-nav-heading">{{ $block['header'] }}</div>
                @continue
            @endif

            @php
                $children = $block['children'];
                $color = $block['color'] ?? 'accent';
            @endphp

            @if ($children->isNotEmpty())
                @php
                    $groupId = 'sb-' . \Illuminate\Support\Str::slug($block['text'] ?? 'grupo');
                    $groupActive = $children->contains($isCurrent);
                    $openNow = $groupActive;
                @endphp
                <div class="hp-nav-group {{ $groupActive ? 'is-active is-open' : '' }}" data-sb-group="{{ $groupId }}">
                    <button type="button" class="hp-nav-link hp-nav-link--parent" aria-expanded="{{ $openNow ? 'true' : 'false' }}" aria-controls="{{ $groupId }}" title="{{ $block['text'] ?? '' }}">
                        <span class="sb-ic sb-ic--{{ $color }}"><i class="{{ $block['icon'] ?? 'bi bi-circle-fill' }}" aria-hidden="true"></i></span>
                        <span class="hp-nav-link__label">{{ $block['text'] ?? '' }}</span>
                        @if (! empty($block['label']))
                            <span class="hp-menu-badge hp-menu-badge--{{ $block['label_color'] ?? 'primary' }}">{{ $block['label'] }}</span>
                        @endif
                        <i class="bi bi-chevron-right sb-chev" aria-hidden="true"></i>
                    </button>
                    <div class="hp-nav-submenu" id="{{ $groupId }}">
                        <div class="sb-sub">
                            <div class="sb-sub__title">{{ $block['text'] ?? '' }}</div>
                            @foreach ($children as $child)
                                @php $childCurrent = $isCurrent($child); @endphp
                                <a href="{{ url($child['url'] ?? '#') }}"
                                   class="hp-nav-link hp-nav-link--child {{ $childCurrent ? 'is-current' : '' }}"
                                   @if ($childCurrent) aria-current="page" @endif>
                                    <span class="hp-nav-link__label">{{ $child['text'] ?? '' }}</span>
                                    @if (! empty($child['label']))
                                        <span class="hp-menu-badge hp-menu-badge--{{ $child['label_color'] ?? 'primary' }}">{{ $child['label'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @else
                @php $blockCurrent = $isCurrent($block); @endphp
                <a href="{{ url($block['url']) }}"
                   class="hp-nav-link hp-nav-link--single {{ $blockCurrent ? 'is-current' : '' }}"
                   title="{{ $block['text'] ?? '' }}"
                   @if ($blockCurrent) aria-current="page" @endif>
                    <span class="sb-ic sb-ic--{{ $color }}"><i class="{{ $block['icon'] ?? 'bi bi-circle-fill' }}" aria-hidden="true"></i></span>
                    <span class="hp-nav-link__label">{{ $block['text'] ?? '' }}</span>
                    @if (! empty($block['label']))
                        <span class="hp-menu-badge hp-menu-badge--{{ $block['label_color'] ?? 'primary' }}">{{ $block['label'] }}</span>
                    @endif
                </a>
            @endif
        @endforeach
        <p class="sb-empty" id="sbEmpty" hidden>Sin resultados</p>
    </nav>

    {{-- Antes de pintar: grupos que el usuario dejó abiertos y posición del scroll --}}
    <script>
        (function () {
            var nav = document.getElementById('sbNav');
            try {
                JSON.parse(localStorage.getItem('hp-sidebar-groups') || '[]').forEach(function (id) {
                    var group = nav.querySelector('[data-sb-group="' + id + '"]');
                    if (group) {
                        group.classList.add('is-open');
                        group.firstElementChild.setAttribute('aria-expanded', 'true');
                    }
                });
                nav.scrollTop = parseInt(sessionStorage.getItem('hp-sidebar-scroll'), 10) || 0;
            } catch (error) {
                // Sin almacenamiento el menú funciona igual, solo no recuerda los grupos.
            }
        }());
    </script>

    {{-- Entrada de cine con la fecha de hoy --}}
    <div class="sb-ticket" aria-hidden="true">
        <span class="sb-ticket__stub"><b>{{ now()->format('d') }}</b><small>{{ \Illuminate\Support\Str::of(now()->locale('es')->translatedFormat('M'))->replace('.', '')->upper() }}</small></span>
        <span class="sb-ticket__body"><strong>Función de hoy</strong><small>Que sea una gran jornada</small></span>
    </div>

    @if ($user)
        <div class="sb-user">
            <a href="{{ route('profile.edit') }}" class="sb-user__link {{ request()->is('profile') ? 'is-current' : '' }}" title="Mi perfil">
                <span class="sb-user__avatar">
                    {{ $userInitial }}
                    @if ($user->foto)
                        <img src="{{ asset('storage/' . $user->foto) }}" alt="" onerror="this.remove()">
                    @endif
                </span>
                <span class="sb-user__copy">
                    <strong>{{ $userName }}</strong>
                    <small>{{ $userRole ? ucfirst($userRole) : 'Mi perfil' }}</small>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="sb-user__out" title="Cerrar sesión" aria-label="Cerrar sesión"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></button>
            </form>
        </div>
    @endif
</aside>

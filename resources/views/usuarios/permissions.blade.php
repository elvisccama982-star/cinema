@extends('layouts.admin')

@section('title', 'Permisos por usuario')

@section('content')
@php
    use App\Support\RoleCatalog;
    use App\Http\Controllers\AuditLogController;

    $hayFiltros = request()->filled('search') || request()->filled('rol') || request()->filled('estado');
    $volvio = $errors->any() || session('error');
    $primario = $volvio ? old('primary_role', $selectedPrimaryRole) : $selectedPrimaryRole;
    $extras = $volvio ? old('extra_roles', []) : $selectedExtraRoles;
    $directos = $volvio ? old('direct_permissions', []) : $selectedDirectPermissions;
    $total = collect($groupedPermissions)->flatten()->count();
    $sensibles = RoleCatalog::sensitivePermissions();
    $iconos = [
        'Usuarios' => ['bi-people-fill', 'indigo'], 'Roles' => ['bi-person-badge-fill', 'purple'], 'Clientes' => ['bi-person-heart', 'teal'],
        'Promociones' => ['bi-ticket-perforated-fill', 'pink'], 'Películas' => ['bi-film', 'purple'], 'Categorías' => ['bi-tags-fill', 'blue'],
        'Salas' => ['bi-door-open-fill', 'indigo'], 'Productos' => ['bi-box-seam-fill', 'orange'], 'Servicios' => ['bi-play-circle-fill', 'blue'],
        'Ventas' => ['bi-cart-fill', 'green'], 'Caja' => ['bi-cash-coin', 'green'], 'Reportes' => ['bi-bar-chart-fill', 'indigo'],
        'Supervisión' => ['bi-eye-fill', 'teal'], 'Código admin' => ['bi-key-fill', 'red'], 'Auditoría' => ['bi-shield-fill-check', 'red'],
    ];
@endphp

<div class="up">
    <header class="up-head">
        <div>
            <a href="{{ route('usuarios.index') }}" class="up-back"><i class="bi bi-chevron-left"></i> Usuarios</a>
            <h1 class="up-head__title">Permisos por usuario</h1>
            <p class="up-head__sub">Qué roles y permisos tiene cada persona.</p>
        </div>
    </header>

    @if (session('success'))
        <div class="up-flash" role="status"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
    @endif
    @if ($volvio)
        <div class="up-flash up-flash--error" role="alert"><i class="bi bi-exclamation-circle-fill"></i> {{ session('error') ?: $errors->first() }}</div>
    @endif

    <div class="up-layout">
        {{-- Usuarios --}}
        <aside class="up-side">
            <form method="GET" action="{{ route('usuarios.permissions.index') }}" class="up-card up-filters" id="upFiltros">
                <label class="up-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Buscar nombre o correo" autocomplete="off" aria-label="Buscar nombre o correo">
                </label>
                <div class="up-filters__row">
                    <select name="rol" class="up-control" aria-label="Rol" data-auto>
                        <option value="">Todos los roles</option>
                        @foreach ($roleFilters as $roleFilter)
                            <option value="{{ $roleFilter->name }}" @selected(request('rol') === $roleFilter->name)>{{ RoleCatalog::displayRoleName($roleFilter->name) }}</option>
                        @endforeach
                    </select>
                    <select name="estado" class="up-control" aria-label="Estado" data-auto>
                        <option value="">Todos</option>
                        <option value="activos" @selected(request('estado') === 'activos')>Activos</option>
                        <option value="inactivos" @selected(request('estado') === 'inactivos')>Inactivos</option>
                    </select>
                </div>
                @if ($hayFiltros)
                    <a href="{{ route('usuarios.permissions.index') }}" class="up-clear">Quitar filtros</a>
                @endif
            </form>

            <nav class="up-card up-users" aria-label="Usuarios">
                @forelse ($users as $user)
                    @php $actual = optional($selectedUser)->id === $user->id; @endphp
                    <a href="{{ route('usuarios.permissions.index', array_merge(request()->except('user'), ['user' => $user->id])) }}" class="up-user {{ $actual ? 'is-current' : '' }}" @if ($actual) aria-current="true" @endif>
                        <span class="up-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span class="up-user__copy">
                            <strong>{{ $user->name }}</strong>
                            <small>{{ $user->email }}</small>
                            <small class="up-user__roles">{{ $user->roles->map(fn ($r) => RoleCatalog::displayRoleName($r->name))->implode(', ') ?: 'Sin rol' }}</small>
                        </span>
                        @unless ($user->activo)
                            <span class="up-off">Inactivo</span>
                        @endunless
                    </a>
                @empty
                    <p class="up-empty">Ningún usuario coincide.</p>
                @endforelse
                @if ($users->hasPages())
                    <div class="up-pages">{{ $users->links('pagination::simple-bootstrap-4') }}</div>
                @endif
            </nav>
        </aside>

        {{-- Usuario elegido --}}
        <div class="up-main">
            @if ($selectedUser)
                <form action="{{ route('usuarios.permissions.update', $selectedUser) }}" method="POST" id="upForm" data-roles="{{ json_encode($rolePermissions) }}">
                    @csrf
                    @method('PUT')

                    <section class="up-card up-who">
                        <span class="up-avatar up-avatar--lg">{{ mb_strtoupper(mb_substr($selectedUser->name, 0, 1)) }}</span>
                        <div class="up-who__copy">
                            <h2>{{ $selectedUser->name }}</h2>
                            <p>{{ $selectedUser->email }}</p>
                        </div>
                        @can('users.edit')
                            <a href="{{ route('usuarios.edit', $selectedUser->id) }}" class="up-link">Editar ficha</a>
                        @endcan
                    </section>

                    @if ($esPropiaCuenta)
                        <p class="up-note"><i class="bi bi-info-circle-fill" aria-hidden="true"></i> Es tu propia cuenta: ten cuidado de no quitarte el acceso a esta pantalla.</p>
                    @endif

                    {{-- Roles --}}
                    <section class="up-card">
                        <header class="up-card__head">
                            <h3>Rol principal</h3>
                            <p>Define lo que la persona puede hacer.</p>
                        </header>
                        <div class="up-roles">
                            @foreach ($assignableRoles as $role)
                                <label class="up-role">
                                    <input type="radio" name="primary_role" value="{{ $role->name }}" class="primary-role-radio" @checked($primario === $role->name) required>
                                    <span class="up-role__box">
                                        <strong>{{ RoleCatalog::displayRoleName($role->name) }}</strong>
                                        <small>{{ $roleDescriptions[$role->name] ?? 'Rol personalizado.' }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <header class="up-card__head up-card__head--inner">
                            <h3>Roles adicionales</h3>
                            <p>Suman permisos sin reemplazar el rol principal.</p>
                        </header>
                        <div class="up-extras">
                            @foreach ($assignableRoles as $role)
                                <label class="up-chip">
                                    <input type="checkbox" name="extra_roles[]" value="{{ $role->name }}" class="extra-role-checkbox" @checked(in_array($role->name, $extras, true))>
                                    <span>{{ RoleCatalog::displayRoleName($role->name) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- Permisos --}}
                    <div class="up-tools">
                        <div>
                            <h3>Permisos</h3>
                            <p>Lo que viene de sus roles ya está incluido. Activa solo lo que quieras sumar a esta persona.</p>
                        </div>
                    </div>
                    <div class="up-perms">
                        @foreach ($groupedPermissions as $group => $permissions)
                            @php [$icono, $color] = $iconos[$group] ?? ['bi-circle-fill', 'blue']; @endphp
                            <section class="up-card up-group">
                                <header class="up-group__head">
                                    <span class="up-sq up-sq--{{ $color }}"><i class="bi {{ $icono }}" aria-hidden="true"></i></span>
                                    <h4>{{ $group }}</h4>
                                    <span class="up-group__count" data-up-count></span>
                                </header>
                                @foreach ($permissions as $permission)
                                    <label class="up-perm" data-up-perm="{{ $permission }}">
                                        <span class="up-perm__label">
                                            {{ RoleCatalog::permissionLabel($permission) }}
                                            @if (in_array($permission, $sensibles, true))<em>Sensible</em>@endif
                                        </span>
                                        <span class="up-perm__role"><i class="bi bi-check-lg" aria-hidden="true"></i> Por rol</span>
                                        <input type="checkbox" class="up-switch" name="direct_permissions[]" value="{{ $permission }}" @checked(in_array($permission, $directos, true))>
                                    </label>
                                @endforeach
                            </section>
                        @endforeach
                    </div>

                    {{-- Guardar --}}
                    <div class="up-bar">
                        <div class="up-bar__info" aria-live="polite">
                            <strong><span id="upTotal">{{ count(array_intersect($effectivePermissions, RoleCatalog::currentPermissions())) }}</span> de {{ $total }} permisos</strong>
                            <small><span id="upExtra">0</span> adicionales</small>
                        </div>
                        <input type="password" name="codigo_admin" class="up-code" placeholder="Código admin" aria-label="Código admin" autocomplete="new-password" required>
                        <button type="submit" class="up-btn up-btn--primary">Guardar</button>
                    </div>
                </form>

                {{-- Movimientos --}}
                <section class="up-card up-log">
                    <header class="up-card__head"><h3>Últimos cambios en esta cuenta</h3></header>
                    @if ($recentAuditLogs->isEmpty())
                        <p class="up-empty">Sin cambios registrados.</p>
                    @else
                        <div class="up-table-wrap">
                            <table class="up-table">
                                <thead><tr><th>Fecha</th><th>Acción</th><th>Realizado por</th></tr></thead>
                                <tbody>
                                    @foreach ($recentAuditLogs as $log)
                                        <tr>
                                            <td class="up-nowrap up-muted">{{ $log->created_at?->copy()->timezone('America/Lima')->format('d/m/Y h:i A') }}</td>
                                            <td>{{ AuditLogController::ACCIONES[$log->action] ?? ucfirst(str_replace(['.', '_', '-'], ' ', (string) $log->action)) }}</td>
                                            <td class="up-muted">{{ $log->actor?->name ?? 'Sistema' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @else
                <section class="up-card up-none">
                    <span class="up-sq up-sq--gray"><i class="bi bi-person-lines-fill"></i></span>
                    <p>Selecciona un usuario para ver sus permisos.</p>
                </section>
            @endif
        </div>
    </div>
</div>
@stop

@push('css')
<style>
    .up { max-width: 1400px; margin: 0 auto; padding: 4px 0 24px; }
    .up-head { margin-bottom: 18px; }
    .up-back { display: inline-flex; align-items: center; gap: 3px; color: var(--hp-primary) !important; font-size: 14px; font-weight: 500; text-decoration: none !important; }
    .up-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .up-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }

    .up-flash { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(52, 199, 89, .14); color: #248a3d; font-size: 14px; font-weight: 600; }
    .up-flash--error { background: rgba(255, 59, 48, .12); color: #d70015; }
    html[data-hp-theme="dark"] .up-flash { color: #30d158; }
    html[data-hp-theme="dark"] .up-flash--error { color: #ff6961; }

    .up-layout { display: grid; grid-template-columns: 320px minmax(0, 1fr); gap: 14px; align-items: start; }
    .up-side { position: sticky; top: 84px; display: grid; gap: 10px; min-width: 0; }
    .up-main { min-width: 0; }
    .up-main > form { display: grid; gap: 14px; }
    .up-log { margin-top: 14px; }

    .up-card { overflow: hidden; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .up-card__head { padding: 14px 16px 4px; }
    .up-card__head--inner { padding-top: 6px; }
    .up-card__head h3, .up-tools h3 { margin: 0; color: var(--hp-ink); font-size: 16px; font-weight: 650; }
    .up-card__head p, .up-tools p { margin: 1px 0 0; color: var(--hp-muted); font-size: 13px; }
    .up-tools { padding: 4px 4px 0; }

    /* Filtros */
    .up-filters { display: grid; gap: 8px; padding: 12px; overflow: visible; }
    .up-search { display: flex; align-items: center; gap: 8px; height: 38px; margin: 0; padding: 0 12px; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    body.hp-app-shell .hp-main .up-search input { flex: 1; min-width: 0; height: 100%; padding: 0; border: 0 !important; outline: 0; background: transparent !important; color: var(--hp-ink); font-size: 14px; box-shadow: none !important; }
    .up-filters__row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    body.hp-app-shell .hp-main .up-control { width: 100%; height: 38px; padding: 0 10px; border: 0; border-radius: 12px; background-color: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 13.5px; box-shadow: none; }
    body.hp-app-shell .hp-main .up-control:focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    .up-clear { color: var(--hp-primary) !important; font-size: 13px; font-weight: 600; }

    /* Lista de usuarios */
    .up-users { max-height: calc(100vh - 290px); min-height: 220px; overflow-y: auto; padding: 5px; scrollbar-width: thin; scrollbar-color: rgba(120, 120, 128, .45) transparent; }
    .up-user { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 12px; color: inherit !important; text-decoration: none !important; }
    .up-user:hover { background: rgba(var(--hp-primary-rgb), .08); }
    .up-user.is-current { background: rgba(var(--hp-primary-rgb), .14); }
    .up-user__copy { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .up-user__copy strong { color: var(--hp-ink); font-size: 13.5px; font-weight: 600; overflow-wrap: anywhere; }
    .up-user__copy small { color: var(--hp-muted); font-size: 12px; line-height: 1.3; overflow-wrap: anywhere; }
    .up-user__roles { color: var(--hp-primary) !important; }
    .up-off { flex: none; padding: 1px 7px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 11.5px; font-weight: 600; }
    .up-avatar { flex: none; display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%; background: rgba(var(--hp-primary-rgb), .14); color: var(--hp-primary); font-size: 14px; font-weight: 700; }
    .up-avatar--lg { width: 46px; height: 46px; font-size: 18px; }
    .up-empty { margin: 0; padding: 22px 12px; color: var(--hp-muted); font-size: 13.5px; text-align: center; }
    .up-pages { padding: 8px 8px 4px; }
    .up-pages .pagination { justify-content: space-between; margin: 0; }

    /* Persona */
    .up-who { display: flex; align-items: center; gap: 12px; padding: 14px 16px; }
    .up-who__copy { flex: 1; min-width: 0; }
    .up-who h2 { margin: 0; color: var(--hp-ink); font-size: 18px; font-weight: 700; overflow-wrap: anywhere; }
    .up-who p { margin: 0; color: var(--hp-muted); font-size: 13.5px; overflow-wrap: anywhere; }
    .up-link { flex: none; color: var(--hp-primary) !important; font-size: 13.5px; font-weight: 600; text-decoration: none !important; }
    .up-note { display: flex; align-items: flex-start; gap: 7px; margin: 0 4px; color: var(--hp-muted); font-size: 13px; }

    /* Roles */
    .up-roles { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 8px; padding: 10px 16px 14px; }
    .up-role { position: relative; margin: 0; cursor: pointer; }
    .up-role input { position: absolute; opacity: 0; pointer-events: none; }
    .up-role__box { display: block; height: 100%; padding: 9px 12px; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .1)); }
    .up-role__box strong { display: block; color: var(--hp-ink); font-size: 14px; font-weight: 600; }
    .up-role__box small { display: block; margin-top: 1px; color: var(--hp-muted); font-size: 12px; line-height: 1.3; font-weight: 400; }
    .up-role input:checked + .up-role__box { background: rgba(var(--hp-primary-rgb), .14); box-shadow: inset 0 0 0 2px var(--hp-primary); }
    .up-role input:focus-visible + .up-role__box { outline: 2px solid var(--hp-primary); outline-offset: 2px; }
    .up-extras { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 16px 16px; }
    .up-chip { position: relative; margin: 0; cursor: pointer; }
    .up-chip input { position: absolute; opacity: 0; pointer-events: none; }
    .up-chip span { display: inline-block; padding: 5px 12px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 13.5px; font-weight: 500; }
    .up-chip input:checked + span { background: var(--hp-primary); color: #fff; font-weight: 600; }
    .up-chip input:disabled + span { opacity: .4; cursor: not-allowed; }
    .up-chip input:focus-visible + span { outline: 2px solid var(--hp-primary); outline-offset: 2px; }

    /* Permisos */
    .up-perms { column-count: 2; column-gap: 14px; }
    .up-group { break-inside: avoid; margin-bottom: 14px; }
    .up-group__head { display: flex; align-items: center; gap: 10px; padding: 11px 14px; border-bottom: 1px solid var(--hp-border); }
    .up-group__head h4 { flex: 1; margin: 0; color: var(--hp-ink); font-size: 15px; font-weight: 650; }
    .up-group__count { color: var(--hp-muted); font-size: 12.5px; font-variant-numeric: tabular-nums; }
    .up-sq { flex: none; display: inline-grid; place-items: center; width: 30px; height: 30px; border-radius: 8px; color: #fff; font-size: 14px; }
    .up-sq--blue { background: var(--ios-blue, #007aff); }
    .up-sq--green { background: var(--ios-green, #34c759); }
    .up-sq--orange { background: var(--ios-orange, #ff9500); }
    .up-sq--purple { background: var(--ios-purple, #af52de); }
    .up-sq--pink { background: var(--ios-pink, #ff2d55); }
    .up-sq--teal { background: var(--ios-teal, #30b0c7); }
    .up-sq--indigo { background: var(--ios-indigo, #5856d6); }
    .up-sq--red { background: var(--ios-red, #ff3b30); }
    .up-sq--gray { background: #8e8e93; }
    .up-perm { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 42px; margin: 0; padding: 5px 14px; border-bottom: 1px solid var(--hp-border); cursor: pointer; }
    .up-perm:last-child { border-bottom: 0; }
    .up-perm__label { flex: 1; color: var(--hp-ink); font-size: 14px; font-weight: 500; }
    .up-perm__label em { margin-left: 6px; padding: 1px 7px; border-radius: 999px; background: rgba(255, 149, 0, .15); color: #c25e00; font-size: 11px; font-style: normal; font-weight: 600; }
    html[data-hp-theme="dark"] .up-perm__label em { color: #ffb340; }
    .up-perm__role { display: none; color: #248a3d; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    html[data-hp-theme="dark"] .up-perm__role { color: #30d158; }
    /* Lo que ya da el rol no se puede quitar aquí: la casilla sigue en el formulario, pero no se muestra */
    .up-perm.is-inherited { cursor: default; }
    .up-perm.is-inherited .up-perm__role { display: inline-block; }
    .up-perm.is-inherited .up-switch { display: none; }

    body.hp-app-shell .hp-main .up-switch { -webkit-appearance: none; appearance: none; position: relative; flex: none; width: 44px; height: 26px; margin: 0; border: 0; border-radius: 999px; background: rgba(120, 120, 128, .3); cursor: pointer; transition: background .18s ease; }
    body.hp-app-shell .hp-main .up-switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 22px; height: 22px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); transition: transform .18s ease; }
    body.hp-app-shell .hp-main .up-switch:checked { background: var(--ios-green, #34c759); }
    body.hp-app-shell .hp-main .up-switch:checked::after { transform: translateX(18px); }
    body.hp-app-shell .hp-main .up-switch:focus-visible { outline: 2px solid var(--hp-primary); outline-offset: 2px; }

    /* Barra de guardado */
    .up-bar { position: sticky; bottom: 12px; z-index: 20; display: flex; align-items: center; flex-wrap: wrap; gap: 10px; padding: 10px 12px 10px 18px; border: 1px solid var(--hp-border); border-radius: 18px; background: var(--hp-surface); box-shadow: 0 2px 6px rgba(0, 0, 0, .05), 0 12px 30px rgba(0, 0, 0, .12); }
    .up-bar__info { flex: 1 1 160px; min-width: 0; display: flex; flex-direction: column; }
    .up-bar__info strong { color: var(--hp-ink); font-size: 14px; font-weight: 650; font-variant-numeric: tabular-nums; }
    .up-bar__info small { color: var(--hp-muted); font-size: 12.5px; }
    body.hp-app-shell .hp-main .up-code { flex: 0 1 180px; min-width: 0; height: 38px; padding: 0 14px; border: 0; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; box-shadow: none; }
    body.hp-app-shell .hp-main .up-code:focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    body.hp-app-shell .hp-main .up-btn { display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 20px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; cursor: pointer; }
    body.hp-app-shell .hp-main .up-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }

    /* Movimientos */
    .up-table-wrap { overflow-x: auto; margin-top: 6px; }
    .up-table { width: 100%; border-collapse: collapse; }
    .up-table th { padding: 8px 16px; border-bottom: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12.5px; font-weight: 600; text-align: left; white-space: nowrap; }
    .up-table td { padding: 8px 16px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 13.5px; }
    .up-table tbody tr:last-child td { border-bottom: 0; }
    .up-table td.up-muted { color: var(--hp-muted); }
    .up-nowrap { white-space: nowrap; }
    .up-none { display: grid; justify-items: center; gap: 8px; padding: 44px 20px; color: var(--hp-muted); text-align: center; }
    .up-none p { margin: 0; font-size: 14px; }

    @media (max-width: 1299.98px) {
        .up-perms { column-count: 1; }
    }
    @media (max-width: 991.98px) {
        .up-layout { grid-template-columns: minmax(0, 1fr); }
        .up-side { position: static; }
        .up-users { max-height: 260px; }
    }
    @media (max-width: 767.98px) {
        .up-head__title { font-size: 26px; }
        .up-roles { grid-template-columns: minmax(0, 1fr); }
        .up-bar__info { flex-basis: 100%; }
        body.hp-app-shell .hp-main .up-code { flex: 1 1 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        body.hp-app-shell .hp-main .up-switch, body.hp-app-shell .hp-main .up-switch::after { transition: none; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const filtros = document.getElementById('upFiltros');
        filtros.querySelectorAll('[data-auto]').forEach(function (campo) {
            campo.addEventListener('change', function () { filtros.requestSubmit(); });
        });

        const form = document.getElementById('upForm');
        if (!form) return;

        const permisosPorRol = JSON.parse(form.dataset.roles || '{}');
        const radios = Array.from(form.querySelectorAll('.primary-role-radio'));
        const extras = Array.from(form.querySelectorAll('.extra-role-checkbox'));
        const filas = Array.from(form.querySelectorAll('[data-up-perm]'));
        const grupos = Array.from(form.querySelectorAll('.up-group'));

        function actualizar() {
            const principal = (radios.find(function (r) { return r.checked; }) || {}).value;

            // Un rol no puede ser principal y adicional a la vez
            extras.forEach(function (c) {
                c.disabled = c.value === principal;
                if (c.disabled) c.checked = false;
            });

            const roles = extras.filter(function (c) { return c.checked; }).map(function (c) { return c.value; }).concat(principal || []);
            const delRol = new Set();
            roles.forEach(function (r) { (permisosPorRol[r] || []).forEach(function (p) { delRol.add(p); }); });

            let efectivos = 0;
            let adicionales = 0;
            filas.forEach(function (fila) {
                const heredado = delRol.has(fila.dataset.upPerm);
                const casilla = fila.querySelector('.up-switch');
                fila.classList.toggle('is-inherited', heredado);
                if (heredado || casilla.checked) efectivos++;
                if (!heredado && casilla.checked) adicionales++;
            });
            grupos.forEach(function (grupo) {
                const propias = Array.from(grupo.querySelectorAll('[data-up-perm]'));
                const activas = propias.filter(function (f) { return f.classList.contains('is-inherited') || f.querySelector('.up-switch').checked; }).length;
                grupo.querySelector('[data-up-count]').textContent = activas + '/' + propias.length;
            });
            document.getElementById('upTotal').textContent = efectivos;
            document.getElementById('upExtra').textContent = adicionales;
        }

        // En una fila "Por rol" la casilla está oculta: un clic en la fila no debe cambiarla
        filas.forEach(function (fila) {
            fila.addEventListener('click', function (event) {
                if (fila.classList.contains('is-inherited')) event.preventDefault();
            });
        });

        form.addEventListener('change', actualizar);
        actualizar();
    })();
</script>
@endpush

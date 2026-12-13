@extends('layouts.admin')

@section('title', 'Permisos por usuario')

@section('content')
@php
    use App\Support\RoleCatalog;
    use App\Http\Controllers\AuditLogController;

    $hayFiltros = request()->filled('search') || request()->filled('rol') || request()->filled('estado');
    $volvio = $errors->any() || session('error');
    // Solo se usa lo enviado si hay datos enviados: un rechazo sin ellos no debe vaciar lo que ya tiene la cuenta
    $conEnvio = session()->hasOldInput('primary_role');
    $primario = $conEnvio ? old('primary_role', $selectedPrimaryRole) : $selectedPrimaryRole;
    $extras = $conEnvio ? old('extra_roles', []) : $selectedExtraRoles;
    $directos = $conEnvio ? old('direct_permissions', []) : $selectedDirectPermissions;
    $esSuperAdmin = $selectedUser?->hasRole('super-admin');
    $vigentes = $esSuperAdmin ? RoleCatalog::currentPermissions() : array_values(array_intersect($effectivePermissions, RoleCatalog::currentPermissions()));
    $nombresRoles = $assignableRoles->mapWithKeys(fn ($role) => [$role->name => RoleCatalog::displayRoleName($role->name)]);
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
            <p class="up-head__sub">Elige a una persona, su rol y lo que puede hacer en el sistema.</p>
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

            <div class="up-users__total">{{ $users->total() === 1 ? '1 usuario' : $users->total() . ' usuarios' }}</div>
            <nav class="up-card up-users" aria-label="Usuarios">
                @forelse ($users as $user)
                    @php $actual = optional($selectedUser)->id === $user->id; @endphp
                    <a href="{{ route('usuarios.permissions.index', array_merge(request()->except('user'), ['user' => $user->id])) }}#up-detalle" class="up-user {{ $actual ? 'is-current' : '' }}" @if ($actual) aria-current="true" @endif>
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
        <div class="up-main" id="up-detalle">
            @if ($selectedUser)
                <form action="{{ route('usuarios.permissions.update', $selectedUser) }}" method="POST" id="upForm" data-roles="{{ json_encode($rolePermissions) }}" data-nombres="{{ json_encode($nombresRoles) }}" data-roles-actuales="{{ json_encode($selectedUser->roles->pluck('name')->values()) }}" data-directos-actuales="{{ json_encode(array_values($selectedDirectPermissions)) }}" data-vigentes="{{ json_encode($vigentes) }}">
                    @csrf
                    @method('PUT')

                    <section class="up-card up-who">
                        <span class="up-avatar up-avatar--lg">{{ mb_strtoupper(mb_substr($selectedUser->name, 0, 1)) }}</span>
                        <div class="up-who__copy">
                            <h2>{{ $selectedUser->name }}</h2>
                            <p>{{ $selectedUser->email }}</p>
                            <div class="up-etiquetas">
                                <span class="up-etiqueta {{ $selectedUser->activo ? 'is-ok' : 'is-mal' }}">{{ $selectedUser->activo ? 'Activo' : 'Inactivo' }}</span>
                                @if ($selectedUser->estaBloqueado())
                                    <span class="up-etiqueta is-mal">Bloqueado</span>
                                @endif
                                <span class="up-etiqueta {{ $selectedUser->two_factor_confirmed_at ? 'is-ok' : '' }}"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i> {{ $selectedUser->two_factor_confirmed_at ? 'Con Google Authenticator' : 'Sin Google Authenticator' }}</span>
                                <span class="up-etiqueta">{{ $selectedUser->last_login_at ? 'Último ingreso ' . $selectedUser->last_login_at->diffForHumans() : 'Nunca ingresó' }}</span>
                            </div>
                        </div>
                        @can('users.edit')
                            <a href="{{ route('usuarios.edit', $selectedUser->id) }}" class="up-link">Editar ficha</a>
                        @endcan
                    </section>

                    @if ($soloLectura)
                        <p class="up-note"><i class="bi bi-lock-fill" aria-hidden="true"></i> Es tu propia cuenta: puedes ver tus permisos, pero solo otro administrador puede cambiarlos.</p>
                    @elseif ($esPropiaCuenta)
                        <p class="up-note"><i class="bi bi-info-circle-fill" aria-hidden="true"></i> Es tu propia cuenta: ten cuidado de no quitarte el acceso a esta pantalla.</p>
                    @endif

                    <p class="up-note up-note--alerta" id="upAvisoTotal" hidden><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Super admin tiene control total del sistema, incluidos usuarios, roles y el código admin.</p>

                    {{-- Roles --}}
                    <fieldset class="up-sin-borde" @disabled($soloLectura)>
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

                    </fieldset>

                    {{-- Permisos: la búsqueda queda fuera para que funcione también en solo lectura --}}
                    <div class="up-tools">
                        <div>
                            <h3>Permisos</h3>
                            <p>Lo que viene de sus roles ya está incluido. Activa solo lo que quieras sumar a esta persona.</p>
                        </div>
                        <div class="up-tools__filtros">
                            <label class="up-search up-search--permisos">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" id="upBuscarPermiso" placeholder="Buscar permiso" autocomplete="off" aria-label="Buscar permiso">
                            </label>
                            <div class="up-segmento" role="group" aria-label="Filtrar permisos">
                                <button type="button" class="is-activo" data-up-filtro="todos">Todos</button>
                                <button type="button" data-up-filtro="activos">Activos</button>
                                <button type="button" data-up-filtro="sensibles">Sensibles</button>
                            </div>
                        </div>
                    </div>
                    <fieldset class="up-sin-borde" @disabled($soloLectura)>
                    <div class="up-perms">
                        @foreach ($groupedPermissions as $group => $permissions)
                            @php [$icono, $color] = $iconos[$group] ?? ['bi-circle-fill', 'blue']; @endphp
                            <section class="up-card up-group" data-up-grupo="{{ $group }}">
                                <header class="up-group__head">
                                    <span class="up-sq up-sq--{{ $color }}"><i class="bi {{ $icono }}" aria-hidden="true"></i></span>
                                    <h4>{{ $group }}</h4>
                                    <span class="up-group__count" data-up-count></span>
                                </header>
                                @foreach ($permissions as $permission)
                                    <label class="up-perm" data-up-perm="{{ $permission }}" data-up-grupo-nombre="{{ $group }}" data-up-texto="{{ RoleCatalog::permissionLabel($permission) }}" data-up-sensible="{{ in_array($permission, $sensibles, true) ? 1 : 0 }}">
                                        <span class="up-perm__label">
                                            {{ RoleCatalog::permissionLabel($permission) }}
                                            @if (in_array($permission, $sensibles, true))<em>Sensible</em>@endif
                                        </span>
                                        <span class="up-perm__role"><i class="bi bi-check-lg" aria-hidden="true"></i> <span data-up-origen>Por rol</span></span>
                                        <input type="checkbox" class="up-switch" name="direct_permissions[]" value="{{ $permission }}" @checked(in_array($permission, $directos, true))>
                                    </label>
                                @endforeach
                            </section>
                        @endforeach
                    </div>
                    <p class="up-empty" id="upSinResultados" hidden>Ningún permiso coincide.</p>
                    </fieldset>

                    {{-- Guardar --}}
                    @unless ($soloLectura)
                        <div class="up-bar">
                            <div class="up-cambios" id="upCambios" hidden></div>
                            <div class="up-bar__info" aria-live="polite">
                                <strong><span id="upTotal">{{ count($vigentes) }}</span> de {{ $total }} permisos</strong>
                                <small id="upResumen">Sin cambios</small>
                            </div>
                            <button type="button" class="up-ver-cambios" id="upVerCambios" aria-expanded="false" aria-controls="upCambios" hidden>Ver cambios</button>
                            <input type="password" name="codigo_admin" class="up-code" placeholder="Código admin" aria-label="Código admin" autocomplete="new-password" required>
                            <button type="submit" class="up-btn up-btn--primary" id="upGuardar" disabled>Guardar</button>
                        </div>
                    @endunless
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
                                            <td>
                                                {{ AuditLogController::ACCIONES[$log->action] ?? ucfirst(str_replace(['.', '_', '-'], ' ', (string) $log->action)) }}
                                                @if ($log->action === 'users.permissions.updated')
                                                    @php
                                                        $datos = $log->metadata ?? [];
                                                        $rolesAntes = collect($datos['before_roles'] ?? [])->map(fn ($r) => RoleCatalog::displayRoleName($r))->implode(', ') ?: 'Sin rol';
                                                        $rolesDespues = collect($datos['after_roles'] ?? [])->map(fn ($r) => RoleCatalog::displayRoleName($r))->implode(', ') ?: 'Sin rol';
                                                        $sumados = count(array_diff($datos['after_direct_permissions'] ?? [], $datos['before_direct_permissions'] ?? []));
                                                        $quitados = count(array_diff($datos['before_direct_permissions'] ?? [], $datos['after_direct_permissions'] ?? []));
                                                    @endphp
                                                    <small class="up-log__detalle">
                                                        {{ $rolesAntes === $rolesDespues ? 'Roles sin cambios' : $rolesAntes . ' → ' . $rolesDespues }}
                                                        @if ($sumados || $quitados) · {{ $sumados }} permisos sumados, {{ $quitados }} quitados @endif
                                                    </small>
                                                @endif
                                            </td>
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
    .up-tools { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 10px; padding: 4px 4px 0; }
    .up-tools > div:first-child { flex: 1 1 260px; }
    .up-tools__filtros { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .up-search--permisos { flex: 1 1 170px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .up-segmento { display: inline-flex; gap: 2px; padding: 3px; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    body.hp-app-shell .hp-main .up-segmento button { height: 32px; padding: 0 12px; border: 0; border-radius: 9px; background: transparent; color: var(--hp-muted); font-size: 13px; font-weight: 600; box-shadow: none; cursor: pointer; }
    body.hp-app-shell .hp-main .up-segmento button.is-activo { background: var(--hp-surface); color: var(--hp-ink); box-shadow: 0 1px 3px rgba(0, 0, 0, .12); }
    .up-sin-borde { display: grid; gap: 14px; min-width: 0; margin: 0; padding: 0; border: 0; }
    .up-sin-borde:disabled .up-role, .up-sin-borde:disabled .up-chip, .up-sin-borde:disabled .up-perm { cursor: default; }
    .up-sin-borde:disabled .up-perms { opacity: .85; }
    .up-users__total { padding: 0 6px; color: var(--hp-muted); font-size: 12.5px; font-weight: 600; }
    .up-main { scroll-margin-top: 84px; }
    .up-etiquetas { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 7px; }
    .up-etiqueta { display: inline-flex; align-items: center; gap: 4px; padding: 2px 9px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 12px; font-weight: 600; }
    .up-etiqueta.is-ok { background: var(--hp-success-soft); color: var(--hp-success); }
    .up-etiqueta.is-mal { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .up-note--alerta { padding: 10px 12px; border-radius: 12px; background: var(--hp-warning-soft); color: var(--hp-warning); font-weight: 600; }
    .up-note[hidden] { display: none; }
    .up-log__detalle { display: block; color: var(--hp-muted); font-size: 12.5px; }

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
    .up-cambios { flex: 1 1 100%; order: -1; max-height: 34vh; overflow-y: auto; padding: 4px 6px 10px 0; border-bottom: 1px solid var(--hp-border); font-size: 13px; }
    .up-cambios[hidden] { display: none; }
    .up-cambios h5 { margin: 8px 0 3px; color: var(--hp-ink); font-size: 13px; font-weight: 700; }
    .up-cambios ul { margin: 0; padding-left: 18px; color: var(--hp-muted); }
    .up-cambios .is-suma { color: var(--hp-success); }
    .up-cambios .is-resta { color: var(--hp-danger); }
    body.hp-app-shell .hp-main .up-ver-cambios { flex: none; padding: 0; border: 0; background: none; color: var(--hp-primary); font-size: 13px; font-weight: 600; box-shadow: none; cursor: pointer; }
    body.hp-app-shell .hp-main .up-btn:disabled { opacity: .5; cursor: default; }
    .up-bar__info.is-pendiente small { color: var(--hp-warning); font-weight: 600; }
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
        const nombres = JSON.parse(form.dataset.nombres || '{}');
        const rolesActuales = JSON.parse(form.dataset.rolesActuales || '[]').sort();
        const directosActuales = JSON.parse(form.dataset.directosActuales || '[]').sort();
        const vigentes = new Set(JSON.parse(form.dataset.vigentes || '[]'));
        const guardar = document.getElementById('upGuardar');
        const resumen = document.getElementById('upResumen');
        const cambios = document.getElementById('upCambios');
        const verCambios = document.getElementById('upVerCambios');
        const buscarPermiso = document.getElementById('upBuscarPermiso');
        const sinResultados = document.getElementById('upSinResultados');
        const avisoTotal = document.getElementById('upAvisoTotal');
        let filtro = 'todos';
        let hayCambios = false;
        let enviando = false;

        const nombreRol = (rol) => nombres[rol] || rol;
        const iguales = (a, b) => a.length === b.length && a.every((valor, i) => valor === b[i]);

        function pintarCambios(rolesNuevos, sumados, quitados) {
            cambios.replaceChildren();
            const bloque = (titulo, textos, clase) => {
                if (!textos.length) return;
                const encabezado = document.createElement('h5');
                encabezado.textContent = titulo;
                const lista = document.createElement('ul');
                if (clase) lista.className = clase;
                textos.forEach((texto) => {
                    const fila = document.createElement('li');
                    fila.textContent = texto;
                    lista.append(fila);
                });
                cambios.append(encabezado, lista);
            };
            if (!iguales(rolesNuevos, rolesActuales)) {
                bloque('Roles', [(rolesActuales.map(nombreRol).join(', ') || 'Sin rol') + ' → ' + (rolesNuevos.map(nombreRol).join(', ') || 'Sin rol')]);
            }
            bloque('Podrá hacer también', sumados, 'is-suma');
            bloque('Ya no podrá', quitados, 'is-resta');
        }

        function aplicarFiltros() {
            const termino = (buscarPermiso.value || '').trim().toLowerCase();
            let visibles = 0;
            filas.forEach(function (fila) {
                const activa = fila.classList.contains('is-inherited') || fila.querySelector('.up-switch').checked;
                const coincide = (!termino || (fila.dataset.upTexto + ' ' + fila.dataset.upGrupoNombre).toLowerCase().includes(termino))
                    && (filtro !== 'activos' || activa)
                    && (filtro !== 'sensibles' || fila.dataset.upSensible === '1');
                fila.hidden = !coincide;
                if (coincide) visibles++;
            });
            grupos.forEach(function (grupo) {
                grupo.hidden = !grupo.querySelector('[data-up-perm]:not([hidden])');
            });
            sinResultados.hidden = visibles > 0;
        }

        function actualizar() {
            const principal = (radios.find(function (r) { return r.checked; }) || {}).value;

            // Un rol no puede ser principal y adicional a la vez
            extras.forEach(function (c) {
                c.disabled = c.value === principal;
                if (c.disabled) c.checked = false;
            });

            const roles = extras.filter(function (c) { return c.checked; }).map(function (c) { return c.value; }).concat(principal || []);
            const controlTotal = roles.includes('super-admin');
            const origen = {};
            roles.forEach(function (r) {
                (permisosPorRol[r] || []).forEach(function (p) { origen[p] = origen[p] || nombreRol(r); });
            });

            let efectivos = 0;
            let adicionales = 0;
            const sumados = [];
            const quitados = [];
            const directos = [];
            filas.forEach(function (fila) {
                const permiso = fila.dataset.upPerm;
                const heredado = controlTotal || Boolean(origen[permiso]);
                const casilla = fila.querySelector('.up-switch');
                const activo = heredado || casilla.checked;
                const texto = fila.dataset.upGrupoNombre + ': ' + fila.dataset.upTexto;
                fila.classList.toggle('is-inherited', heredado);
                fila.querySelector('[data-up-origen]').textContent = controlTotal ? 'Control total' : 'Por ' + (origen[permiso] || 'rol');
                if (casilla.checked) directos.push(permiso);
                if (activo) efectivos++;
                if (!heredado && casilla.checked) adicionales++;
                if (activo && !vigentes.has(permiso)) sumados.push(texto);
                if (!activo && vigentes.has(permiso)) quitados.push(texto);
            });

            if (avisoTotal) avisoTotal.hidden = !controlTotal || rolesActuales.includes('super-admin');
            grupos.forEach(function (grupo) {
                const propias = Array.from(grupo.querySelectorAll('[data-up-perm]'));
                const activas = propias.filter(function (f) { return f.classList.contains('is-inherited') || f.querySelector('.up-switch').checked; }).length;
                grupo.querySelector('[data-up-count]').textContent = activas + '/' + propias.length;
            });
            aplicarFiltros();

            // En solo lectura no hay barra de guardado
            if (!guardar) return;

            const rolesNuevos = roles.slice().sort();
            const rolesCambian = !iguales(rolesNuevos, rolesActuales);
            hayCambios = rolesCambian || !iguales(directos.slice().sort(), directosActuales);

            document.getElementById('upTotal').textContent = efectivos;
            guardar.disabled = !hayCambios;
            resumen.parentElement.classList.toggle('is-pendiente', hayCambios);

            const partes = [];
            if (rolesCambian) partes.push('cambia el rol');
            if (sumados.length) partes.push('+' + sumados.length + (sumados.length === 1 ? ' permiso' : ' permisos'));
            if (quitados.length) partes.push('−' + quitados.length + (quitados.length === 1 ? ' permiso' : ' permisos'));
            resumen.textContent = hayCambios
                ? 'Sin guardar: ' + (partes.join(', ') || 'cambian sus permisos propios')
                : (adicionales === 1 ? 'Sin cambios · 1 adicional' : 'Sin cambios · ' + adicionales + ' adicionales');

            pintarCambios(rolesNuevos, sumados, quitados);
            verCambios.hidden = !cambios.hasChildNodes();
            if (verCambios.hidden) {
                cambios.hidden = true;
                verCambios.setAttribute('aria-expanded', 'false');
                verCambios.textContent = 'Ver cambios';
            }
        }

        verCambios && verCambios.addEventListener('click', function () {
            cambios.hidden = !cambios.hidden;
            this.setAttribute('aria-expanded', String(!cambios.hidden));
            this.textContent = cambios.hidden ? 'Ver cambios' : 'Ocultar';
        });

        buscarPermiso.addEventListener('input', aplicarFiltros);
        // Enter en la búsqueda no debe enviar el formulario de permisos
        buscarPermiso.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') event.preventDefault();
        });
        form.querySelectorAll('[data-up-filtro]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                filtro = this.dataset.upFiltro;
                form.querySelectorAll('[data-up-filtro]').forEach((otro) => otro.classList.toggle('is-activo', otro === this));
                aplicarFiltros();
            });
        });

        window.addEventListener('beforeunload', function (event) {
            if (hayCambios && !enviando) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
        form.addEventListener('submit', function () {
            enviando = true;
            guardar.disabled = true;
            guardar.textContent = 'Guardando…';
        });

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

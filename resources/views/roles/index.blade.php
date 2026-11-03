@extends('layouts.admin')

@section('title', 'Roles y permisos')

@section('content')
@php
    use App\Support\RoleCatalog;

    $total = collect($groupedPermissions)->flatten()->count();
    $iconos = [
        'super-admin' => ['bi-shield-fill-check', 'red'],
        'admin' => ['bi-person-gear', 'indigo'],
        'supervisor' => ['bi-binoculars-fill', 'teal'],
        'cajero' => ['bi-cash-coin', 'green'],
        'catalogo' => ['bi-film', 'purple'],
        'almacen' => ['bi-box-seam-fill', 'orange'],
        'reportes' => ['bi-bar-chart-fill', 'blue'],
        'personal' => ['bi-person-fill', 'gray'],
    ];
    $personalRole = $roles->firstWhere('name', 'personal');
    $esSuperAdmin = auth()->user()?->hasRole('super-admin');
@endphp

<div class="ro">
    <header class="ro-head">
        <div>
            <span class="ro-head__eyebrow"><i class="bi bi-shield-lock-fill"></i> Seguridad</span>
            <h1 class="ro-head__title">Roles y permisos</h1>
            <p class="ro-head__sub">Qué puede ver o hacer cada tipo de usuario.</p>
        </div>
        <div class="ro-head__actions">
            @can('users.edit')
                <a href="{{ route('usuarios.permissions.index') }}" class="ro-btn ro-btn--tinted"><i class="bi bi-person-lines-fill"></i> Por usuario</a>
            @endcan
            @can('roles.create')
                <a href="{{ route('roles.create') }}" class="ro-btn ro-btn--primary"><i class="bi bi-plus-lg"></i> Nuevo rol</a>
            @endcan
        </div>
    </header>

    @if (session('success'))
        <div class="ro-flash" role="status"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
    @endif
    @if (session('error') || $errors->any())
        <div class="ro-flash ro-flash--error" role="alert"><i class="bi bi-exclamation-circle-fill"></i> {{ session('error') ?: $errors->first() }}</div>
    @endif

    <section class="ro-grid">
        @forelse ($roles as $role)
            @php
                $esBase = RoleCatalog::isSystemRole($role->name);
                $vigentes = array_intersect(RoleCatalog::normalizePermissions($role->permissions->pluck('name')->all()), RoleCatalog::currentPermissions());
                [$icono, $color] = $iconos[$role->name] ?? ['bi-person-badge-fill', 'blue'];
                $modulos = collect($groupedPermissions)
                    ->map(fn ($permisos, $grupo) => ['grupo' => $grupo, 'activos' => count(array_intersect($permisos, $vigentes)), 'total' => count($permisos)])
                    ->filter(fn ($modulo) => $modulo['activos'] > 0);
                $n = (int) $role->users_count;
                $nombre = RoleCatalog::displayRoleName($role->name);
            @endphp
            <article class="ro-card">
                <div class="ro-card__top">
                    <span class="ro-sq ro-sq--{{ $color }}"><i class="bi {{ $icono }}" aria-hidden="true"></i></span>
                    <div class="ro-card__title">
                        <h2>{{ $nombre }}</h2>
                        <span class="ro-pill">{{ $esBase ? 'Rol base' : 'Personalizado' }}</span>
                    </div>
                </div>
                <p class="ro-card__desc">{{ $roleDescriptions[$role->name] ?? 'Rol personalizado con permisos específicos.' }}</p>

                <div class="ro-meter" title="{{ count($vigentes) }} de {{ $total }} permisos">
                    <div class="ro-meter__text"><strong>{{ count($vigentes) }}</strong> de {{ $total }} permisos</div>
                    <div class="ro-meter__bar"><i style="width: {{ $total > 0 ? round(count($vigentes) * 100 / $total) : 0 }}%"></i></div>
                </div>

                <details class="ro-mods">
                    <summary>{{ $modulos->count() }} {{ $modulos->count() === 1 ? 'módulo' : 'módulos' }}</summary>
                    <ul>
                        @forelse ($modulos as $modulo)
                            <li><span>{{ $modulo['grupo'] }}</span><span>{{ $modulo['activos'] }}/{{ $modulo['total'] }}</span></li>
                        @empty
                            <li class="is-empty">Sin permisos asignados.</li>
                        @endforelse
                    </ul>
                </details>

                <div class="ro-card__foot">
                    @can('users.view')
                        <a href="{{ route('usuarios.index', ['rol' => $role->name]) }}" class="ro-users"><i class="bi bi-people-fill" aria-hidden="true"></i> {{ $n }} {{ $n === 1 ? 'usuario' : 'usuarios' }}</a>
                    @else
                        <span class="ro-users"><i class="bi bi-people-fill" aria-hidden="true"></i> {{ $n }} {{ $n === 1 ? 'usuario' : 'usuarios' }}</span>
                    @endcan
                    <div class="ro-actions">
                        @can('roles.edit')
                            @if ($role->name === 'personal' && $personalRole)
                                <button type="button" class="ro-link" data-toggle="modal" data-target="#personalRoleModal">Asignar</button>
                            @endif
                            @if ($role->name !== 'super-admin' || $esSuperAdmin)
                                <a href="{{ route('roles.edit', $role) }}" class="ro-link">Editar</a>
                            @endif
                        @endcan
                        @can('roles.delete')
                            @if (! $esBase)
                                @if ($n > 0)
                                    <span class="ro-icon ro-icon--off" title="Tiene usuarios: asígnales otro rol antes de eliminarlo"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
                                @else
                                    <button type="button" class="ro-icon ro-icon--danger js-role-delete" data-action="{{ route('roles.destroy', $role) }}" data-name="{{ $nombre }}" title="Eliminar" aria-label="Eliminar {{ $nombre }}"><i class="bi bi-trash3-fill" aria-hidden="true"></i></button>
                                @endif
                            @endif
                        @endcan
                    </div>
                </div>
            </article>
        @empty
            <div class="ro-empty">
                <span class="ro-sq ro-sq--gray"><i class="bi bi-shield-lock-fill"></i></span>
                <h2>Todavía no hay roles</h2>
                @can('roles.create')
                    <a href="{{ route('roles.create') }}" class="ro-btn ro-btn--primary">Crear el primero</a>
                @endcan
            </div>
        @endforelse
    </section>
</div>

{{-- Roles adicionales del personal --}}
@can('roles.edit')
    @if ($personalRole)
        <div class="modal fade" id="personalRoleModal" tabindex="-1" role="dialog" aria-labelledby="roPersonalTitulo" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <form action="{{ route('roles.personal-users.update', $personalRole) }}" method="POST" class="modal-content" id="personalRoleAssignmentForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title" id="roPersonalTitulo">Roles adicionales del personal</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @if ($personalUsers->isEmpty())
                            <p class="ro-modal-note">Todavía no hay usuarios con el rol Personal.</p>
                        @else
                            <div class="form-group">
                                <label for="personal_user_id">Usuario</label>
                                <select class="form-control" name="user_id" id="personal_user_id" required>
                                    @foreach ($personalUsers as $user)
                                        <option value="{{ $user->id }}"
                                                data-roles="{{ $user->roles->pluck('name')->reject(fn ($r) => $r === 'personal')->implode(',') }}"
                                                data-edit-url="{{ route('usuarios.permissions.index', ['user' => $user->id]) }}">{{ $user->name }} · {{ $user->email }}</option>
                                    @endforeach
                                </select>
                                <small class="ro-modal-note">Siempre conserva el rol Personal; aquí solo agregas o quitas otros.</small>
                            </div>
                            <div class="ro-role-list">
                                @forelse ($assignablePersonalRoles as $assignableRole)
                                    <label class="ro-role-row">
                                        <span>
                                            <strong>{{ RoleCatalog::displayRoleName($assignableRole->name) }}</strong>
                                            <small>{{ $roleDescriptions[$assignableRole->name] ?? 'Rol personalizado.' }}</small>
                                        </span>
                                        <input type="checkbox" name="roles[]" value="{{ $assignableRole->name }}" class="ro-switch personal-role-checkbox">
                                    </label>
                                @empty
                                    <p class="ro-modal-note">No hay roles adicionales disponibles.</p>
                                @endforelse
                            </div>
                            <div class="form-group mb-0 mt-3">
                                <label for="personal_codigo_admin">Código admin</label>
                                <input type="password" class="form-control" name="codigo_admin" id="personal_codigo_admin" autocomplete="new-password" required>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer ro-modal-foot">
                        @can('users.edit')
                            @if ($personalUsers->isNotEmpty())
                                <a href="{{ route('usuarios.permissions.index', ['user' => $personalUsers->first()->id]) }}" class="ro-foot-link" id="editSelectedPersonalUser">Ver todos sus permisos</a>
                            @endif
                        @endcan
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                        @if ($personalUsers->isNotEmpty())
                            <button type="submit" class="btn btn-primary">Guardar</button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif
@endcan

{{-- Eliminar --}}
@can('roles.delete')
    <div class="modal fade" id="deleteRoleModal" tabindex="-1" role="dialog" aria-labelledby="roEliminarTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form method="POST" class="modal-content" id="deleteRoleForm">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h5 class="modal-title" id="roEliminarTitulo">Eliminar rol</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="ro-delete-name" id="deleteRoleName"></p>
                    <p class="ro-modal-note">Esta acción no se puede deshacer.</p>
                    <div class="form-group mb-0">
                        <label for="deleteRoleAdminCode">Código admin</label>
                        <input type="password" id="deleteRoleAdminCode" name="codigo_admin" class="form-control" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Eliminar</button>
                </div>
            </form>
        </div>
    </div>
@endcan
@stop

@push('css')
<style>
    .ro { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }
    .ro-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .ro-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .ro-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .ro-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }
    .ro-head__actions { display: flex; flex-wrap: wrap; gap: 8px; }

    body.hp-app-shell .hp-main .ro-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; }
    body.hp-app-shell .hp-main .ro-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .ro-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }

    .ro-flash { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(52, 199, 89, .14); color: #248a3d; font-size: 14px; font-weight: 600; }
    .ro-flash--error { background: rgba(255, 59, 48, .12); color: #d70015; }
    html[data-hp-theme="dark"] .ro-flash { color: #30d158; }
    html[data-hp-theme="dark"] .ro-flash--error { color: #ff6961; }

    .ro-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 14px; align-items: start; }
    .ro-card { display: flex; flex-direction: column; padding: 16px; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .ro-card__top { display: flex; align-items: center; gap: 11px; }
    .ro-card__title { flex: 1; min-width: 0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 4px 8px; }
    .ro-card__title h2 { margin: 0; color: var(--hp-ink); font-size: 17px; font-weight: 700; letter-spacing: -.01em; overflow-wrap: anywhere; }
    .ro-pill { padding: 2px 9px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 12px; font-weight: 600; white-space: nowrap; }
    .ro-card__desc { margin: 10px 0 12px; color: var(--hp-muted); font-size: 13.5px; line-height: 1.4; }

    .ro-sq { flex: none; display: inline-grid; place-items: center; width: 38px; height: 38px; border-radius: 11px; color: #fff; font-size: 17px; }
    .ro-sq--blue { background: var(--ios-blue, #007aff); }
    .ro-sq--green { background: var(--ios-green, #34c759); }
    .ro-sq--orange { background: var(--ios-orange, #ff9500); }
    .ro-sq--purple { background: var(--ios-purple, #af52de); }
    .ro-sq--teal { background: var(--ios-teal, #30b0c7); }
    .ro-sq--indigo { background: var(--ios-indigo, #5856d6); }
    .ro-sq--red { background: var(--ios-red, #ff3b30); }
    .ro-sq--gray { background: #8e8e93; }

    .ro-meter__text { color: var(--hp-muted); font-size: 13px; }
    .ro-meter__text strong { color: var(--hp-ink); font-weight: 700; font-variant-numeric: tabular-nums; }
    .ro-meter__bar { height: 6px; margin-top: 5px; overflow: hidden; border-radius: 99px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .ro-meter__bar i { display: block; height: 100%; border-radius: inherit; background: var(--hp-primary); }

    .ro-mods { margin-top: 10px; }
    .ro-mods summary { color: var(--hp-primary); font-size: 13.5px; font-weight: 600; cursor: pointer; }
    .ro-mods ul { margin: 6px 0 0; padding: 0; list-style: none; }
    .ro-mods li { display: flex; justify-content: space-between; gap: 10px; padding: 4px 0; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 13px; }
    .ro-mods li:last-child { border-bottom: 0; }
    .ro-mods li span:last-child { color: var(--hp-muted); font-variant-numeric: tabular-nums; }
    .ro-mods li.is-empty { color: var(--hp-muted); }

    .ro-card__foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--hp-border); }
    .ro-users { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-muted) !important; font-size: 13.5px; text-decoration: none !important; white-space: nowrap; }
    a.ro-users:hover { color: var(--hp-primary) !important; }
    .ro-actions { display: flex; align-items: center; gap: 4px; }
    body.hp-app-shell .hp-main .ro-link { display: inline-flex; align-items: center; height: 30px; padding: 0 12px; border: 0; border-radius: 999px; background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary) !important; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; }
    body.hp-app-shell .hp-main .ro-icon { display: grid; place-items: center; width: 30px; height: 30px; padding: 0; border: 0; border-radius: 50%; background: transparent; color: var(--hp-muted); font-size: 13px; }
    body.hp-app-shell .hp-main .ro-icon--danger { cursor: pointer; }
    body.hp-app-shell .hp-main .ro-icon--danger:hover { background: rgba(255, 59, 48, .12); color: #ff3b30; }
    .ro-icon--off { cursor: help; }

    .ro-empty { grid-column: 1 / -1; display: grid; justify-items: center; gap: 8px; padding: 44px 20px; border-radius: 20px; background: var(--hp-surface); text-align: center; }
    .ro-empty h2 { margin: 0; color: var(--hp-ink); font-size: 17px; font-weight: 650; }

    /* Modales */
    .ro-modal-note { display: block; margin: 5px 0 0; color: var(--hp-muted); font-size: 13px; }
    .ro-delete-name { margin: 0; color: var(--hp-ink); font-size: 15px; font-weight: 600; }
    #deleteRoleForm .ro-modal-note { margin: 2px 0 14px; }
    .ro-role-list { max-height: 260px; overflow-y: auto; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .08)); scrollbar-width: thin; }
    .ro-role-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 0; padding: 9px 12px; border-bottom: 1px solid var(--hp-border); cursor: pointer; }
    .ro-role-row:last-child { border-bottom: 0; }
    .ro-role-row strong { display: block; color: var(--hp-ink); font-size: 14px; font-weight: 600; }
    .ro-role-row small { display: block; color: var(--hp-muted); font-size: 12.5px; line-height: 1.3; font-weight: 400; }
    body.hp-app-shell .modal .ro-switch { -webkit-appearance: none; appearance: none; position: relative; flex: none; width: 44px; height: 26px; margin: 0; border: 0; border-radius: 999px; background: rgba(120, 120, 128, .3); cursor: pointer; transition: background .18s ease; }
    body.hp-app-shell .modal .ro-switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 22px; height: 22px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); transition: transform .18s ease; }
    body.hp-app-shell .modal .ro-switch:checked { background: var(--ios-green, #34c759); }
    body.hp-app-shell .modal .ro-switch:checked::after { transform: translateX(18px); }
    .ro-modal-foot { flex-wrap: wrap; }
    .ro-foot-link { margin-right: auto; color: var(--hp-primary) !important; font-size: 13.5px; font-weight: 600; }

    @media (max-width: 767.98px) {
        .ro-head__title { font-size: 26px; }
        .ro-head__actions { flex-basis: 100%; }
        body.hp-app-shell .hp-main .ro-head__actions .ro-btn { flex: 1; }
        .ro-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (prefers-reduced-motion: reduce) {
        body.hp-app-shell .modal .ro-switch, body.hp-app-shell .modal .ro-switch::after { transition: none; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const formEliminar = document.getElementById('deleteRoleForm');
        document.addEventListener('click', function (event) {
            const boton = event.target.closest('.js-role-delete');
            if (!boton || !formEliminar) return;
            formEliminar.action = boton.dataset.action;
            document.getElementById('deleteRoleName').textContent = boton.dataset.name;
            document.getElementById('deleteRoleAdminCode').value = '';
            jQuery('#deleteRoleModal').modal('show');
        });

        const usuario = document.getElementById('personal_user_id');
        if (!usuario) return;
        const enlace = document.getElementById('editSelectedPersonalUser');
        const casillas = Array.from(document.querySelectorAll('.personal-role-checkbox'));

        function sincronizar() {
            const opcion = usuario.options[usuario.selectedIndex];
            const roles = (opcion.dataset.roles || '').split(',').filter(Boolean);
            casillas.forEach(function (c) { c.checked = roles.indexOf(c.value) !== -1; });
            if (enlace) enlace.href = opcion.dataset.editUrl;
        }
        usuario.addEventListener('change', sincronizar);
        sincronizar();
    })();
</script>
@endpush

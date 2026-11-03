@php
    use App\Support\RoleCatalog;

    $isSystemRole = $role->exists && RoleCatalog::isSystemRole($role->name);
    // Tras un error se respeta lo marcado, aunque se hayan desmarcado todos
    $marcados = $errors->any() ? old('permissions', []) : $selectedPermissions;
    $sensibles = RoleCatalog::sensitivePermissions();
    $total = collect($groupedPermissions)->flatten()->count();

    $iconos = [
        'Usuarios' => ['bi-people-fill', 'indigo'],
        'Roles' => ['bi-person-badge-fill', 'purple'],
        'Clientes' => ['bi-person-heart', 'teal'],
        'Promociones' => ['bi-ticket-perforated-fill', 'pink'],
        'Películas' => ['bi-film', 'purple'],
        'Categorías' => ['bi-tags-fill', 'blue'],
        'Salas' => ['bi-door-open-fill', 'indigo'],
        'Productos' => ['bi-box-seam-fill', 'orange'],
        'Servicios' => ['bi-play-circle-fill', 'blue'],
        'Ventas' => ['bi-cart-fill', 'green'],
        'Caja' => ['bi-cash-coin', 'green'],
        'Reportes' => ['bi-bar-chart-fill', 'indigo'],
        'Supervisión' => ['bi-eye-fill', 'teal'],
        'Código admin' => ['bi-key-fill', 'red'],
        'Auditoría' => ['bi-shield-fill-check', 'red'],
    ];
@endphp

@if ($errors->any())
    <div class="rf-errors" role="alert">
        <i class="bi bi-exclamation-circle-fill"></i>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Datos --}}
<section class="rf-card rf-data">
    <div class="rf-field">
        <label for="name">Nombre del rol</label>
        <input type="text" id="name" name="name" value="{{ old('name', $role->name) }}" class="@error('name') is-invalid @enderror"
               placeholder="Ej. Cajero nocturno" maxlength="60" autocomplete="off" {{ $isSystemRole ? 'readonly' : '' }} required>
        <small id="rfNameHint" data-hint="{{ $isSystemRole ? 'Es un rol base del sistema: puedes ajustar sus permisos, pero no su nombre.' : 'Se guarda en minúsculas y con guiones.' }}">
            {{ $isSystemRole ? 'Es un rol base del sistema: puedes ajustar sus permisos, pero no su nombre.' : 'Se guarda en minúsculas y con guiones.' }}
        </small>
    </div>

    @if (! empty($baseRoles))
        <div class="rf-field">
            <label for="rfBase">Partir de un rol existente <span>(opcional)</span></label>
            <select id="rfBase">
                <option value="">Empezar desde cero</option>
                @foreach ($baseRoles as $nombre => $permisosBase)
                    <option value="{{ implode(',', $permisosBase) }}">{{ RoleCatalog::displayRoleName($nombre) }} · {{ count($permisosBase) }} permisos</option>
                @endforeach
            </select>
            <small>Copia sus permisos para que solo ajustes las diferencias.</small>
        </div>
    @elseif ($role->exists && isset($roleDescriptions[$role->name]))
        <div class="rf-field">
            <span class="rf-label">Para qué sirve</span>
            <p class="rf-desc">{{ $roleDescriptions[$role->name] }}</p>
        </div>
    @endif
</section>

{{-- Herramientas --}}
<div class="rf-tools">
    <div class="rf-tools__title">
        <h2>Permisos</h2>
    </div>
    <label class="rf-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" id="rfSearch" placeholder="Buscar permiso o módulo" autocomplete="off" aria-label="Buscar permiso o módulo">
    </label>
    <div class="rf-tools__actions">
        <button type="button" class="rf-btn rf-btn--tinted" data-rf-all="1">Marcar todo</button>
        <button type="button" class="rf-btn rf-btn--plain" data-rf-all="0">Limpiar</button>
    </div>
</div>

{{-- Módulos --}}
<div class="rf-grid" id="rfGrid">
    @foreach ($groupedPermissions as $group => $permissions)
        @php [$icono, $color] = $iconos[$group] ?? ['bi-circle-fill', 'blue']; @endphp
        <section class="rf-card rf-group" data-rf-group="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($group)) }}">
            <header class="rf-group__head">
                <span class="rf-sq rf-sq--{{ $color }}"><i class="bi {{ $icono }}" aria-hidden="true"></i></span>
                <h3>{{ $group }}</h3>
                <span class="rf-group__count" data-rf-count></span>
                <button type="button" class="rf-group__all" data-rf-toggle aria-label="Marcar o quitar todo en {{ $group }}">Todo</button>
            </header>
            <div class="rf-group__rows">
                @foreach ($permissions as $permission)
                    @php $label = RoleCatalog::permissionLabel($permission); @endphp
                    <label class="rf-perm" data-rf-text="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($label)) }}">
                        <span class="rf-perm__label">
                            {{ $label }}
                            @if (in_array($permission, $sensibles, true))
                                <em>Sensible</em>
                            @endif
                        </span>
                        <input type="checkbox" class="rf-switch" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $marcados, true))>
                    </label>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
<p class="rf-empty" id="rfEmpty" hidden>Ningún permiso coincide con la búsqueda.</p>

{{-- Barra de guardado --}}
<div class="rf-bar">
    <div class="rf-bar__info" aria-live="polite">
        <strong><span id="rfCount">0</span> de {{ $total }} permisos</strong>
        <small id="rfWarn"></small>
    </div>
    <a href="{{ route('roles.index') }}" class="rf-btn rf-btn--plain">Cancelar</a>
    <button type="submit" class="rf-btn rf-btn--primary">{{ $submitLabel }}</button>
</div>

@push('css')
<style>
    .rf { max-width: 1400px; margin: 0 auto; padding: 4px 0 24px; }
    .rf-head { margin-bottom: 18px; }
    .rf-back { display: inline-flex; align-items: center; gap: 3px; color: var(--hp-primary) !important; font-size: 14px; font-weight: 500; text-decoration: none !important; }
    .rf-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .rf-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }

    .rf-card { border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }

    .rf-errors { display: flex; gap: 9px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(255, 59, 48, .12); color: #d70015; font-size: 14px; font-weight: 500; }
    .rf-errors ul { margin: 0; padding: 0; list-style: none; }
    html[data-hp-theme="dark"] .rf-errors { color: #ff6961; }

    /* Datos */
    .rf-data { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-bottom: 24px; padding: 18px; }
    .rf-field label, .rf-label { display: block; margin-bottom: 6px; color: var(--hp-ink); font-size: 14px; font-weight: 600; }
    .rf-field label span { color: var(--hp-muted); font-weight: 400; }
    .rf-field small { display: block; margin-top: 6px; color: var(--hp-muted); font-size: 12.5px; }
    .rf-field small.is-preview { color: var(--hp-primary); font-weight: 500; }
    .rf-desc { margin: 0; color: var(--hp-muted); font-size: 14px; }
    body.hp-app-shell .hp-main .rf-field input,
    body.hp-app-shell .hp-main .rf-field select { width: 100%; height: 44px; padding: 0 14px; border: 0; border-radius: 12px; background-color: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 15px; box-shadow: none; }
    body.hp-app-shell .hp-main .rf-field input:focus,
    body.hp-app-shell .hp-main .rf-field select:focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    body.hp-app-shell .hp-main .rf-field input.is-invalid { box-shadow: 0 0 0 2px rgba(255, 59, 48, .6); }
    body.hp-app-shell .hp-main .rf-field input[readonly] { color: var(--hp-muted); cursor: not-allowed; }

    /* Herramientas */
    .rf-tools { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; }
    .rf-tools__title { flex: 1 1 auto; }
    .rf-tools h2 { margin: 0 0 0 4px; color: var(--hp-ink); font-size: 19px; font-weight: 700; letter-spacing: -.01em; }
    .rf-tools__actions { display: flex; gap: 8px; }
    .rf-search { display: flex; align-items: center; gap: 8px; flex: 0 1 300px; height: 38px; margin: 0; padding: 0 12px; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    /* !important: el tema global pinta el fondo de todos los campos de búsqueda */
    body.hp-app-shell .hp-main .rf-search input { flex: 1; min-width: 0; height: 100%; padding: 0; border: 0 !important; outline: 0; background: transparent !important; color: var(--hp-ink); font-size: 14px; box-shadow: none !important; }

    body.hp-app-shell .hp-main .rf-btn { display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    body.hp-app-shell .hp-main .rf-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .rf-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    body.hp-app-shell .hp-main .rf-btn--plain { background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink) !important; }

    /* Módulos: columnas independientes para que las tarjetas no dejen huecos */
    .rf-grid { column-count: 3; column-gap: 14px; }
    .rf-group { break-inside: avoid; margin-bottom: 14px; overflow: hidden; }
    .rf-group[hidden] { display: none; }
    .rf-group__head { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-bottom: 1px solid var(--hp-border); }
    .rf-group__head h3 { flex: 1; min-width: 0; margin: 0; color: var(--hp-ink); font-size: 15px; font-weight: 650; }
    .rf-group__count { color: var(--hp-muted); font-size: 12.5px; font-variant-numeric: tabular-nums; }
    body.hp-app-shell .hp-main .rf-group__all { padding: 3px 10px; border: 0; border-radius: 999px; background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); font-size: 12.5px; font-weight: 600; cursor: pointer; }

    .rf-sq { flex: none; display: inline-grid; place-items: center; width: 30px; height: 30px; border-radius: 8px; color: #fff; font-size: 14px; }
    .rf-sq--blue { background: var(--ios-blue, #007aff); }
    .rf-sq--green { background: var(--ios-green, #34c759); }
    .rf-sq--orange { background: var(--ios-orange, #ff9500); }
    .rf-sq--purple { background: var(--ios-purple, #af52de); }
    .rf-sq--pink { background: var(--ios-pink, #ff2d55); }
    .rf-sq--teal { background: var(--ios-teal, #30b0c7); }
    .rf-sq--indigo { background: var(--ios-indigo, #5856d6); }
    .rf-sq--red { background: var(--ios-red, #ff3b30); }

    .rf-perm { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 44px; margin: 0; padding: 6px 14px; border-bottom: 1px solid var(--hp-border); cursor: pointer; }
    .rf-perm:last-child { border-bottom: 0; }
    .rf-perm:hover { background: rgba(var(--hp-primary-rgb), .05); }
    .rf-perm[hidden] { display: none; }
    .rf-perm__label { color: var(--hp-ink); font-size: 14px; font-weight: 500; }
    .rf-perm__label em { margin-left: 6px; padding: 1px 7px; border-radius: 999px; background: rgba(255, 149, 0, .15); color: #c25e00; font-size: 11px; font-style: normal; font-weight: 600; }
    html[data-hp-theme="dark"] .rf-perm__label em { color: #ffb340; }

    /* Interruptor tipo iOS */
    body.hp-app-shell .hp-main .rf-switch { -webkit-appearance: none; appearance: none; position: relative; flex: none; width: 44px; height: 26px; margin: 0; border: 0; border-radius: 999px; background: rgba(120, 120, 128, .3); cursor: pointer; transition: background .18s ease; }
    body.hp-app-shell .hp-main .rf-switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 22px; height: 22px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); transition: transform .18s ease; }
    body.hp-app-shell .hp-main .rf-switch:checked { background: var(--ios-green, #34c759); }
    body.hp-app-shell .hp-main .rf-switch:checked::after { transform: translateX(18px); }
    body.hp-app-shell .hp-main .rf-switch:focus-visible { outline: 2px solid var(--hp-primary); outline-offset: 2px; }

    .rf-empty { padding: 26px; color: var(--hp-muted); font-size: 14px; text-align: center; }

    /* Barra de guardado */
    .rf-bar { position: sticky; bottom: 12px; z-index: 20; display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin-top: 6px; padding: 10px 12px 10px 18px; border: 1px solid var(--hp-border); border-radius: 18px; background: var(--hp-surface); box-shadow: 0 2px 6px rgba(0, 0, 0, .05), 0 12px 30px rgba(0, 0, 0, .12); }
    .rf-bar__info { flex: 1 1 200px; min-width: 0; display: flex; flex-direction: column; }
    .rf-bar__info strong { color: var(--hp-ink); font-size: 14px; font-weight: 650; font-variant-numeric: tabular-nums; }
    .rf-bar__info small { color: var(--hp-muted); font-size: 12.5px; }
    .rf-bar__info small:empty { display: none; }

    @media (max-width: 1199.98px) { .rf-grid { column-count: 2; } }
    @media (max-width: 767.98px) {
        .rf-head__title { font-size: 26px; }
        .rf-data { grid-template-columns: minmax(0, 1fr); }
        .rf-grid { column-count: 1; }
        .rf-search { flex: 1 1 100%; order: 3; }
        .rf-bar .rf-btn { flex: 1; }
        .rf-bar__info { flex-basis: 100%; }
    }
    @media (prefers-reduced-motion: reduce) {
        body.hp-app-shell .hp-main .rf-switch, body.hp-app-shell .hp-main .rf-switch::after { transition: none; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const form = document.getElementById('rfForm');
        const checks = Array.from(form.querySelectorAll('.rf-switch'));
        const grupos = Array.from(form.querySelectorAll('[data-rf-group]'));
        const contador = document.getElementById('rfCount');
        const aviso = document.getElementById('rfWarn');
        const nombre = document.getElementById('name');
        const pista = document.getElementById('rfNameHint');
        const buscador = document.getElementById('rfSearch');
        const base = document.getElementById('rfBase');

        const normalizar = function (t) {
            return (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
        };

        function actualizar() {
            const marcados = checks.filter(function (c) { return c.checked; });
            contador.textContent = marcados.length;
            const sensibles = marcados.filter(function (c) { return c.closest('.rf-perm').querySelector('em'); }).length;
            aviso.textContent = marcados.length === 0
                ? 'Sin permisos, quien tenga este rol no podrá hacer nada.'
                : (sensibles > 0 ? sensibles + (sensibles === 1 ? ' permiso sensible' : ' permisos sensibles') : '');

            grupos.forEach(function (grupo) {
                const propios = Array.from(grupo.querySelectorAll('.rf-switch'));
                const activos = propios.filter(function (c) { return c.checked; }).length;
                grupo.querySelector('[data-rf-count]').textContent = activos + '/' + propios.length;
                grupo.querySelector('[data-rf-toggle]').textContent = activos === propios.length ? 'Quitar' : 'Todo';
            });
        }

        // Solo actúa sobre lo visible, para que se pueda marcar lo que se acaba de buscar
        function visibles(raiz) {
            return Array.from(raiz.querySelectorAll('.rf-perm:not([hidden]) .rf-switch'))
                .filter(function (c) { return !c.closest('[data-rf-group]').hidden; });
        }

        form.addEventListener('change', function (event) {
            if (event.target.classList.contains('rf-switch')) actualizar();
        });

        form.querySelectorAll('[data-rf-all]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                visibles(form).forEach(function (c) { c.checked = boton.dataset.rfAll === '1'; });
                actualizar();
            });
        });

        grupos.forEach(function (grupo) {
            grupo.querySelector('[data-rf-toggle]').addEventListener('click', function () {
                const propios = visibles(grupo);
                const todos = propios.every(function (c) { return c.checked; });
                propios.forEach(function (c) { c.checked = !todos; });
                actualizar();
            });
        });

        /* Buscador */
        function filtrar() {
            const q = normalizar(buscador.value);
            let hay = false;
            grupos.forEach(function (grupo) {
                const coincideGrupo = q !== '' && grupo.dataset.rfGroup.includes(q);
                let filas = 0;
                grupo.querySelectorAll('.rf-perm').forEach(function (fila) {
                    const ok = !q || coincideGrupo || fila.dataset.rfText.includes(q);
                    fila.hidden = !ok;
                    if (ok) filas++;
                });
                grupo.hidden = filas === 0;
                if (filas > 0) hay = true;
            });
            document.getElementById('rfEmpty').hidden = hay;
        }
        buscador.addEventListener('input', filtrar);
        // Enter en el buscador no debe enviar el formulario
        buscador.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') event.preventDefault();
        });

        /* Partir de un rol */
        if (base) {
            base.addEventListener('change', function () {
                const lista = base.value ? base.value.split(',') : [];
                checks.forEach(function (c) { c.checked = lista.indexOf(c.value) !== -1; });
                actualizar();
            });
        }

        /* Vista previa del nombre: el servidor aplica la misma regla */
        if (!nombre.readOnly) {
            const vistaPrevia = function () {
                const escrito = nombre.value;
                const final = normalizar(escrito).replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
                const distinto = final !== '' && final !== escrito;
                pista.textContent = distinto ? 'Se guardará como: ' + final : pista.dataset.hint;
                pista.classList.toggle('is-preview', distinto);
            };
            nombre.addEventListener('input', vistaPrevia);
            vistaPrevia();
        }

        actualizar();
    })();
</script>
@endpush

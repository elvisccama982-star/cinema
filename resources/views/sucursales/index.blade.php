@extends('layouts.admin')

@section('title', 'Sucursales')

@section('content')
@php
    $activas = $sucursales->where('active', true)->count();
    $asignados = (int) $sucursales->sum('users_count');
    $puedeEditar = auth()->user()?->can('users.edit');
    // Qué modal reabrir si la validación falló.
    $hayErrorForm = $errors->hasAny(['name', 'code', 'address', 'active']);
    $modoError = $hayErrorForm ? old('_modal', 'crear') : null;
    $idError = old('_id');
@endphp

<div class="cat">
    <header class="cat-head">
        <div>
            <span class="cat-head__eyebrow">Configuración</span>
            <h1 class="cat-head__title">Sucursales</h1>
            <p class="cat-head__sub">Los locales de tu negocio. Cada usuario pertenece a una sucursal.</p>
        </div>
        @if ($puedeEditar)
            <button type="button" class="cat-btn cat-btn--primary" data-su-abrir="crear"><i class="fas fa-plus"></i> Nueva sucursal</button>
        @endif
    </header>

    @if (session('success'))
        <div class="cat-toast cat-toast--ok" role="status"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if ($errors->has('sucursal'))
        <div class="cat-toast cat-toast--err" role="alert"><i class="fas fa-exclamation-circle"></i> {{ $errors->first('sucursal') }}</div>
    @endif

    <section class="cat-stats cat-stats--4">
        <div class="cat-stat">
            <span class="cat-sq cat-sq--blue"><i class="fas fa-store"></i></span>
            <span class="cat-stat__value">{{ $sucursales->count() }}</span>
            <span class="cat-stat__label">Sucursales</span>
        </div>
        <div class="cat-stat">
            <span class="cat-sq cat-sq--green"><i class="fas fa-check"></i></span>
            <span class="cat-stat__value">{{ $activas }}</span>
            <span class="cat-stat__label">Activas</span>
        </div>
        <div class="cat-stat">
            <span class="cat-sq cat-sq--purple"><i class="fas fa-users"></i></span>
            <span class="cat-stat__value">{{ $asignados }}</span>
            <span class="cat-stat__label">Usuarios asignados</span>
        </div>
        <div class="cat-stat">
            <span class="cat-sq cat-sq--{{ $usuariosSinSucursal > 0 ? 'orange' : 'gray' }}"><i class="fas fa-user-slash"></i></span>
            <span class="cat-stat__value">{{ $usuariosSinSucursal }}</span>
            <span class="cat-stat__label">Usuarios sin sucursal</span>
        </div>
    </section>

    <section class="cat-grid su-grid">
        @forelse ($sucursales as $sucursal)
            @php
                $n = (int) $sucursal->users_count;
                $esUltimaActiva = $sucursal->active && $activas === 1;
                $bloqueoEliminar = $n > 0
                    ? 'Tiene usuarios: asígnalos a otra sucursal antes de eliminarla'
                    : ($esUltimaActiva ? 'Debe quedar al menos una sucursal activa' : null);
            @endphp
            <article class="cat-card {{ $sucursal->active ? '' : 'su-card--off' }}">
                <div class="cat-card__top">
                    <span class="cat-sq cat-sq--lg cat-sq--{{ $sucursal->active ? 'blue' : 'gray' }}"><i class="fas fa-store"></i></span>
                    @if ($puedeEditar)
                        <div class="cat-card__actions">
                            <button type="button" class="cat-icon cat-icon--orange" data-su-abrir="editar"
                                    data-id="{{ $sucursal->id }}" data-url="{{ route('sucursales.update', $sucursal) }}"
                                    data-name="{{ $sucursal->name }}" data-code="{{ $sucursal->code }}" data-address="{{ $sucursal->address }}"
                                    data-active="{{ $sucursal->active ? 1 : 0 }}" data-users="{{ $n }}"
                                    title="Editar" aria-label="Editar {{ $sucursal->name }}"><i class="fas fa-pen"></i></button>
                            @if ($bloqueoEliminar)
                                <span class="cat-icon cat-icon--off" title="{{ $bloqueoEliminar }}"><i class="fas fa-lock"></i></span>
                            @else
                                <form action="{{ route('sucursales.destroy', $sucursal) }}" method="POST" data-confirm="¿Eliminar {{ $sucursal->name }}?" data-confirm-danger="Eliminar">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cat-icon cat-icon--red" title="Eliminar" aria-label="Eliminar {{ $sucursal->name }}"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>

                <h3 class="cat-card__name" title="{{ $sucursal->name }}">{{ $sucursal->name }}</h3>
                <p class="su-code"><code>{{ $sucursal->code }}</code></p>
                <p class="su-address {{ $sucursal->address ? '' : 'is-empty' }}">
                    <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                    <span>{{ $sucursal->address ?: 'Sin dirección' }}</span>
                </p>
                <div class="su-foot">
                    <span class="su-users"><strong>{{ $n }}</strong> {{ $n === 1 ? 'usuario' : 'usuarios' }}</span>
                    <span class="su-pill su-pill--{{ $sucursal->active ? 'on' : 'off' }}">{{ $sucursal->active ? 'Activa' : 'Inactiva' }}</span>
                </div>
            </article>
        @empty
            <div class="cat-empty">
                <span class="cat-sq cat-sq--lg cat-sq--gray"><i class="fas fa-store"></i></span>
                <strong>Todavía no hay sucursales</strong>
                <p>Crea la primera: cada usuario debe pertenecer a una sucursal.</p>
                @if ($puedeEditar)
                    <button type="button" class="cat-btn cat-btn--primary" data-su-abrir="crear"><i class="fas fa-plus"></i> Crear la primera</button>
                @endif
            </div>
        @endforelse
    </section>
</div>

@if ($puedeEditar)
<div class="modal fade" id="suModal" tabindex="-1" role="dialog" aria-labelledby="suTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('sucursales.store') }}" class="modal-content cat-modal su-form" id="suForm" data-store="{{ route('sucursales.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="suMetodo">
            <input type="hidden" name="_modal" value="crear" id="suModo">
            <input type="hidden" name="_id" value="" id="suId">

            <div class="cat-modal__head">
                <span class="cat-sq cat-sq--blue" id="suIcono"><i class="fas fa-plus"></i></span>
                <h2 id="suTitulo">Nueva sucursal</h2>
                <button type="button" class="cat-modal__close" data-dismiss="modal" aria-label="Cerrar"><i class="fas fa-times"></i></button>
            </div>
            <div class="cat-modal__body">
                <label class="cat-field">
                    <span>Nombre</span>
                    <input type="text" name="name" id="suNombre" maxlength="120" placeholder="Ej. Sede Norte" required autocomplete="off">
                </label>
                @error('name')<div class="cat-error">{{ $message }}</div>@enderror

                <label class="cat-field">
                    <span>Código</span>
                    <input type="text" name="code" id="suCodigo" maxlength="50" placeholder="sede-norte" autocomplete="off" spellcheck="false">
                </label>
                @error('code')<div class="cat-error">{{ $message }}</div>@else<p class="cat-hint">Identificador corto. Se completa solo a partir del nombre.</p>@enderror

                <label class="cat-field">
                    <span>Dirección</span>
                    <input type="text" name="address" id="suDireccion" maxlength="255" placeholder="Opcional" autocomplete="off">
                </label>
                @error('address')<div class="cat-error">{{ $message }}</div>@enderror

                <label class="cat-field su-switch-row">
                    <span>Activa</span>
                    <input type="checkbox" name="active" id="suActiva" value="1" class="su-switch">
                </label>
                @error('active')<div class="cat-error">{{ $message }}</div>@else<p class="cat-hint" id="suPista">Solo las sucursales activas se pueden asignar a usuarios nuevos.</p>@enderror
            </div>
            <div class="cat-modal__foot">
                <button type="button" class="cat-btn cat-btn--gray" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="cat-btn cat-btn--primary" id="suEnviar"><i class="fas fa-check"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>
@endif
@stop

@section('css')
@include('categorias.partials.estilos')
<style>
    .su-grid { grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); }
    .su-card--off { opacity: .72; }
    .su-code { margin: 2px 0 0; }
    .su-code code { padding: 1px 7px; border-radius: 6px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 12px; }
    .su-address { display: flex; gap: 6px; margin: 10px 0 14px; color: var(--hp-ink); font-size: 13.5px; overflow-wrap: anywhere; }
    .su-address i { flex: none; margin-top: 2px; color: var(--hp-muted); font-size: 12px; }
    .su-address.is-empty { color: var(--hp-muted); }
    .su-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: auto; padding-top: 10px; border-top: 1px solid var(--hp-border); }
    .su-users { color: var(--hp-muted); font-size: 13.5px; }
    .su-users strong { color: var(--hp-ink); font-weight: 700; font-variant-numeric: tabular-nums; }
    .su-pill { padding: 3px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; }
    .su-pill--on { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .su-pill--off { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .su-pill--on { color: #30d158; }

    /* El campo compartido escribe en mayúsculas: aquí los nombres se respetan */
    .su-form .cat-field { margin-top: 8px; }
    .su-form .cat-field:first-of-type { margin-top: 0; }
    .su-form .cat-field > span { flex: none; min-width: 74px; }
    body.hp-app-shell .su-form .cat-field input:not([type=checkbox]) { text-transform: none; }
    .su-switch-row { justify-content: space-between; cursor: pointer; }
    body.hp-app-shell .su-form .cat-field input.su-switch { -webkit-appearance: none; appearance: none; position: relative; flex: none; width: 44px; height: 26px; border-radius: 999px; background: rgba(120, 120, 128, .3) !important; cursor: pointer; transition: background .18s ease; }
    .su-switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 22px; height: 22px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); transition: transform .18s ease; }
    body.hp-app-shell .su-form .cat-field input.su-switch:checked { background: var(--ios-green, #34c759) !important; }
    .su-switch:checked::after { transform: translateX(18px); }
    .su-switch:focus-visible { outline: 2px solid var(--hp-primary); outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) {
        .su-switch, .su-switch::after { transition: none; }
    }
</style>
@stop

@section('js')
@if ($puedeEditar)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('suForm');
    const nombre = document.getElementById('suNombre');
    const codigo = document.getElementById('suCodigo');
    const direccion = document.getElementById('suDireccion');
    const activa = document.getElementById('suActiva');
    const pista = document.getElementById('suPista');
    const PISTA_BASE = 'Solo las sucursales activas se pueden asignar a usuarios nuevos.';
    let codigoAutomatico = true;
    let usuarios = 0;

    const slug = function (t) {
        return t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    };

    function pintarPista() {
        if (!pista) return;
        pista.textContent = !activa.checked && usuarios > 0
            ? 'Sus ' + usuarios + ' usuarios conservan su acceso; solo deja de ofrecerse para usuarios nuevos.'
            : PISTA_BASE;
    }

    function abrir(modo, datos) {
        const editar = modo === 'editar';
        form.action = editar ? datos.url : form.dataset.store;
        document.getElementById('suMetodo').value = editar ? 'PUT' : 'POST';
        document.getElementById('suModo').value = modo;
        document.getElementById('suId').value = editar ? datos.id : '';
        document.getElementById('suTitulo').textContent = editar ? 'Editar sucursal' : 'Nueva sucursal';
        const icono = document.getElementById('suIcono');
        icono.className = 'cat-sq ' + (editar ? 'cat-sq--orange' : 'cat-sq--blue');
        icono.innerHTML = '<i class="fas ' + (editar ? 'fa-pen' : 'fa-plus') + '"></i>';
        nombre.value = datos.name || '';
        codigo.value = datos.code || '';
        direccion.value = datos.address || '';
        activa.checked = datos.active !== false && datos.active !== '0' && datos.active !== 0;
        usuarios = Number(datos.users) || 0;
        // Al editar no se toca el código solo: otros datos pueden depender de él
        codigoAutomatico = !editar && !datos.code;
        pintarPista();
        jQuery('#suModal').modal('show');
    }

    jQuery('#suModal').on('shown.bs.modal', function () { nombre.focus(); nombre.select(); });
    jQuery('#suModal').on('hidden.bs.modal', function () {
        form.querySelectorAll('.cat-error').forEach(function (e) { e.remove(); });
    });

    document.querySelectorAll('[data-su-abrir]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            abrir(boton.dataset.suAbrir, boton.dataset);
        });
    });

    nombre.addEventListener('input', function () {
        if (codigoAutomatico) codigo.value = slug(nombre.value);
    });
    codigo.addEventListener('input', function () { codigoAutomatico = false; });
    activa.addEventListener('change', pintarPista);

    form.addEventListener('submit', function () {
        const boton = document.getElementById('suEnviar');
        boton.disabled = true;
        boton.style.opacity = .6;
    });

    // Reabre el modal si hubo un error, o lo abre desde un enlace (?nueva=1 / ?editar=ID)
    @if ($modoError === 'editar' && ctype_digit((string) $idError))
        abrir('editar', {
            id: @json($idError),
            url: @json(route('sucursales.update', (int) $idError)),
            name: @json(old('name')),
            code: @json(old('code')),
            address: @json(old('address')),
            active: @json((bool) old('active')),
        });
    @elseif ($modoError)
        abrir('crear', {
            name: @json(old('name')),
            code: @json(old('code')),
            address: @json(old('address')),
            active: @json((bool) old('active')),
        });
    @elseif (request('nueva'))
        abrir('crear', {});
    @elseif (request('editar'))
        (function () {
            const boton = document.querySelector('[data-su-abrir="editar"][data-id="' + @json((string) request('editar')) + '"]');
            if (boton) boton.click();
        })();
    @endif
});
</script>
@endif
@stop

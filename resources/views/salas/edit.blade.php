@extends('layouts.admin')

@section('title', 'Editar Sala')

@php
    $nombreSala = static fn ($nombre) => is_numeric($nombre) ? 'Sala ' . $nombre : $nombre;
    $tipoActual = old('tipo', $sala->tipo === 'VIP' ? 'VIP' : 'Normal');
    $estadoActual = old('estado', strtolower((string) $sala->estado) === 'mantenimiento' ? 'mantenimiento' : 'disponible');
    $activo = $sala->alquilerActivo;
@endphp

@push('css')
<link rel="icon" href="{{ asset('icons/sala.png') }}" type="image/x-icon">
<style>
    .se-page { max-width: 1120px; margin: 0 auto; padding: 8px 0 32px; }
    .se-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
    .se-eyebrow { margin: 0 0 4px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .se-title { margin: 0; color: var(--hp-ink); font-size: 30px; font-weight: 800; letter-spacing: -.02em; }
    .se-sub { margin: 4px 0 0; color: var(--hp-muted); font-size: 14px; }
    .se-back { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 12px; background: var(--hp-surface); box-shadow: inset 0 0 0 1px var(--hp-border); color: var(--hp-ink) !important; font-weight: 600; font-size: 14px; }
    .se-back:hover { background: var(--hp-surface-2); text-decoration: none; }

    .se-grid { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 20px; align-items: start; }
    .se-card { border-radius: 20px; background: var(--hp-surface); box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 10px 30px rgba(15, 23, 42, .06); }
    .se-section { padding: 22px 24px; border-bottom: 1px solid var(--hp-border); }
    .se-section:last-of-type { border-bottom: 0; }
    .se-section h2 { display: flex; align-items: center; gap: 10px; margin: 0 0 4px; color: var(--hp-ink); font-size: 16px; font-weight: 700; }
    .se-section h2 span { width: 26px; height: 26px; display: grid; place-items: center; border-radius: 8px; background: var(--hp-accent-soft); color: var(--hp-primary-dark); font-size: 13px; font-weight: 800; }
    .se-section > p { margin: 0 0 16px 36px; color: var(--hp-muted); font-size: 13px; }

    .se-fields { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 16px; }
    .se-field label { display: block; margin-bottom: 6px; color: var(--hp-ink); font-size: 13px; font-weight: 600; }
    .se-field small { display: block; margin-top: 6px; color: var(--hp-muted); font-size: 12px; }
    .se-input { position: relative; }
    .se-input > i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--hp-muted); font-size: 16px; pointer-events: none; }
    body.hp-app-shell .se-input input { width: 100%; height: 48px; padding: 0 14px 0 42px; border: 1px solid var(--hp-border); border-radius: 14px; background: var(--hp-surface-2); color: var(--hp-ink); font-size: 15px; font-weight: 600; transition: border-color .15s, box-shadow .15s, background .15s; }
    body.hp-app-shell .se-input input:focus { outline: 0; border-color: var(--hp-primary); background: var(--hp-surface); box-shadow: 0 0 0 4px rgba(var(--hp-primary-rgb), .14); }
    .se-input input.is-invalid { border-color: var(--hp-danger) !important; }

    .se-stepper { display: flex; align-items: center; height: 48px; border: 1px solid var(--hp-border); border-radius: 14px; background: var(--hp-surface-2); overflow: hidden; }
    .se-stepper:focus-within { border-color: var(--hp-primary); box-shadow: 0 0 0 4px rgba(var(--hp-primary-rgb), .14); }
    .se-stepper button { width: 46px; height: 100%; flex: 0 0 46px; border: 0; background: transparent; color: var(--hp-primary-dark); font-size: 18px; }
    .se-stepper button:hover { background: rgba(var(--hp-primary-rgb), .1); }
    body.hp-app-shell .se-stepper input { width: 100%; min-width: 0; height: 100%; border: 0; background: transparent; color: var(--hp-ink); font-size: 16px; font-weight: 700; text-align: center; -moz-appearance: textfield; }
    .se-stepper input:focus { outline: 0; }
    .se-stepper input::-webkit-outer-spin-button, .se-stepper input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

    .se-options { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .se-option { position: relative; display: flex; align-items: flex-start; gap: 12px; margin: 0; padding: 14px; border: 1.5px solid var(--hp-border); border-radius: 16px; background: var(--hp-surface); cursor: pointer; transition: border-color .15s, background .15s, box-shadow .15s; }
    .se-option input { position: absolute; opacity: 0; pointer-events: none; }
    .se-option:hover { border-color: rgba(var(--hp-primary-rgb), .45); }
    .se-option__icon { width: 40px; height: 40px; flex: 0 0 40px; display: grid; place-items: center; border-radius: 12px; background: var(--hp-surface-2); color: var(--hp-muted); font-size: 19px; transition: background .15s, color .15s; }
    .se-option strong { display: block; color: var(--hp-ink); font-size: 14.5px; font-weight: 700; }
    .se-option small { display: block; margin-top: 2px; color: var(--hp-muted); font-size: 12.5px; line-height: 1.35; }
    .se-option::after { content: ""; position: absolute; top: 14px; right: 14px; width: 18px; height: 18px; border: 2px solid var(--hp-border); border-radius: 50%; transition: all .15s; }
    .se-option:has(input:checked) { border-color: var(--hp-primary); background: var(--hp-accent-soft); box-shadow: 0 6px 18px rgba(var(--hp-primary-rgb), .14); }
    .se-option:has(input:checked) .se-option__icon { background: var(--hp-primary); color: #fff; }
    .se-option:has(input:checked)::after { border-color: var(--hp-primary); background: var(--hp-primary); box-shadow: inset 0 0 0 3px var(--hp-surface); }
    .se-option:has(input:focus-visible) { box-shadow: 0 0 0 4px rgba(var(--hp-primary-rgb), .2); }
    .se-option--vip:has(input:checked) .se-option__icon { background: linear-gradient(135deg, #f59e0b, #d97706); }
    .se-option--mant:has(input:checked) { border-color: var(--hp-warning); background: var(--hp-warning-soft); box-shadow: none; }
    .se-option--mant:has(input:checked) .se-option__icon { background: var(--hp-warning); }
    .se-option--mant:has(input:checked)::after { border-color: var(--hp-warning); background: var(--hp-warning); }

    .se-note { display: flex; gap: 10px; margin-top: 14px; padding: 12px 14px; border-radius: 14px; font-size: 13px; line-height: 1.45; }
    .se-note i { font-size: 16px; line-height: 1.3; }
    .se-note--live { background: var(--hp-info-soft); color: var(--hp-ink); }
    .se-note--live i { color: var(--hp-info); }
    .se-note--warn { background: var(--hp-warning-soft); color: var(--hp-ink); }
    .se-note--warn i { color: var(--hp-warning); }
    .se-errors { margin: 20px 24px 0; padding: 12px 14px; border-radius: 14px; background: var(--hp-danger-soft); color: var(--hp-danger); font-size: 13.5px; }
    .se-errors ul { margin: 4px 0 0; padding-left: 18px; }

    .se-footer { display: flex; justify-content: flex-end; gap: 10px; padding: 18px 24px; border-top: 1px solid var(--hp-border); }
    .se-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 46px; padding: 0 22px; border: 0; border-radius: 14px; font-size: 15px; font-weight: 700; }
    .se-btn--ghost { background: var(--hp-surface-2); color: var(--hp-ink) !important; }
    .se-btn--ghost:hover { text-decoration: none; filter: brightness(.97); }
    .se-btn--main { background: linear-gradient(135deg, var(--hp-primary), var(--hp-primary-dark)); color: #fff; box-shadow: 0 8px 20px rgba(var(--hp-primary-rgb), .3); }
    .se-btn--main:hover { filter: brightness(1.06); }
    .se-btn--main:disabled { opacity: .7; }

    /* Vista previa */
    .se-preview { overflow: hidden; }
    .se-screen { position: relative; padding: 22px 22px 20px; background: radial-gradient(120% 90% at 50% -20%, rgba(var(--hp-primary-rgb), .55), transparent 60%), linear-gradient(180deg, #151a26, #0b0e16); color: #fff; }
    .se-screen__bar { height: 8px; margin: 0 18% 18px; border-radius: 0 0 50% 50% / 0 0 100% 100%; background: linear-gradient(90deg, rgba(255,255,255,.15), rgba(255,255,255,.85), rgba(255,255,255,.15)); box-shadow: 0 8px 28px rgba(255, 255, 255, .35); }
    .se-seats { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; min-height: 42px; margin: 0 auto 18px; max-width: 260px; }
    .se-seat { width: 18px; height: 15px; border-radius: 5px 5px 3px 3px; background: rgba(255, 255, 255, .22); box-shadow: inset 0 -3px 0 rgba(0, 0, 0, .2); }
    .se-preview.is-vip .se-seat { background: linear-gradient(180deg, #fbbf24, #d97706); }
    .se-seats__more { align-self: center; color: rgba(255, 255, 255, .7); font-size: 12px; font-weight: 600; }
    .se-screen h3 { margin: 0; color: #fff; font-size: 24px; font-weight: 800; letter-spacing: -.01em; }
    .se-badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .se-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; background: rgba(255, 255, 255, .14); color: #fff; font-size: 12px; font-weight: 600; }
    .se-badge--vip { background: linear-gradient(135deg, #fbbf24, #d97706); color: #1c1206; }
    .se-badge--ok { background: rgba(52, 199, 89, .25); }
    .se-badge--busy { background: rgba(255, 149, 0, .3); }
    .se-badge--mant { background: rgba(255, 59, 48, .3); }
    .se-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .se-stat { padding: 16px 20px; border-top: 1px solid var(--hp-border); }
    .se-stat:nth-child(odd) { border-right: 1px solid var(--hp-border); }
    .se-stat small { display: block; color: var(--hp-muted); font-size: 12px; font-weight: 600; }
    .se-stat strong { display: block; margin-top: 2px; color: var(--hp-ink); font-size: 18px; font-weight: 800; }
    .se-preview__foot { padding: 12px 20px 16px; border-top: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12.5px; }

    @media (max-width: 991px) {
        .se-grid { grid-template-columns: 1fr; }
        .se-preview { order: -1; }
    }
    @media (max-width: 575px) {
        .se-title { font-size: 24px; }
        .se-fields, .se-options { grid-template-columns: 1fr; }
        .se-section { padding: 18px 16px; }
        .se-section > p { margin-left: 0; }
        .se-footer { flex-direction: column-reverse; padding: 16px; }
        .se-btn { width: 100%; }
    }
</style>
@endpush

@section('content_header')
@stop

@section('content')
<div class="se-page">
    <header class="se-head">
        <div>
            <p class="se-eyebrow">Películas y salas</p>
            <h1 class="se-title">Editar {{ $nombreSala($sala->nombre) }}</h1>
            <p class="se-sub">Cambia los datos, el tipo o deja la sala en mantenimiento.</p>
        </div>
        <a href="{{ route('salas.index') }}" class="se-back"><i class="bi bi-arrow-left"></i> Volver a salas</a>
    </header>

    <div class="se-grid">
        <form action="{{ route('salas.update', $sala) }}" method="POST" id="salaForm" class="se-card" novalidate>
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="se-errors" role="alert">
                    <strong><i class="bi bi-exclamation-circle mr-1"></i>No pudimos guardar los cambios.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="se-section">
                <h2><span>1</span>Datos de la sala</h2>
                <p>Así aparece en los servicios, tickets y reportes.</p>
                <div class="se-fields">
                    <div class="se-field">
                        <label for="nombre">Nombre</label>
                        <div class="se-input">
                            <i class="bi bi-door-open"></i>
                            <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $sala->nombre) }}" maxlength="255"
                                   placeholder="Ej: 5, VIP A" required class="@error('nombre') is-invalid @enderror">
                        </div>
                        <small>Si escribes solo un número, se mostrará como "Sala 5".</small>
                    </div>
                    <div class="se-field">
                        <label for="capacidad">Capacidad</label>
                        <div class="se-stepper">
                            <button type="button" data-step="-1" aria-label="Quitar un asiento"><i class="bi bi-dash-lg"></i></button>
                            <input type="number" id="capacidad" name="capacidad" value="{{ old('capacidad', $sala->capacidad) }}" min="1" max="500" inputmode="numeric" required>
                            <button type="button" data-step="1" aria-label="Agregar un asiento"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        <small>Personas que entran cómodas.</small>
                    </div>
                </div>
            </section>

            <section class="se-section">
                <h2><span>2</span>Tipo de sala</h2>
                <p>El tipo se muestra en la lista de salas y al registrar un servicio.</p>
                <div class="se-options">
                    <label class="se-option">
                        <input type="radio" name="tipo" value="Normal" @checked($tipoActual === 'Normal')>
                        <span class="se-option__icon"><i class="bi bi-display"></i></span>
                        <span><strong>Normal</strong><small>Sala estándar para cualquier función.</small></span>
                    </label>
                    <label class="se-option se-option--vip">
                        <input type="radio" name="tipo" value="VIP" @checked($tipoActual === 'VIP')>
                        <span class="se-option__icon"><i class="bi bi-gem"></i></span>
                        <span><strong>VIP</strong><small>Sala preferencial con mejor comodidad.</small></span>
                    </label>
                </div>
            </section>

            <section class="se-section">
                <h2><span>3</span>Disponibilidad</h2>
                <p>Libre u ocupada se marca sola según los servicios en curso.</p>
                <div class="se-options">
                    <label class="se-option">
                        <input type="radio" name="estado" value="disponible" @checked($estadoActual !== 'mantenimiento')>
                        <span class="se-option__icon"><i class="bi bi-check2-circle"></i></span>
                        <span><strong>En funcionamiento</strong><small>Se puede asignar a nuevos servicios.</small></span>
                    </label>
                    <label class="se-option se-option--mant">
                        <input type="radio" name="estado" value="mantenimiento" @checked($estadoActual === 'mantenimiento')>
                        <span class="se-option__icon"><i class="bi bi-tools"></i></span>
                        <span><strong>En mantenimiento</strong><small>No aparece para nuevos servicios.</small></span>
                    </label>
                </div>

                @if ($activo)
                    <div class="se-note se-note--live">
                        <i class="bi bi-broadcast"></i>
                        <div>
                            <strong>Ocupada ahora</strong> por
                            {{ $activo->clienteRegistro?->nombre_completo ?: $activo->cliente }}
                            @if ($activo->pelicula) · {{ $activo->pelicula->titulo }} @endif
                            · {{ \Illuminate\Support\Str::of($activo->hora_entrada)->substr(0, 5) }} – {{ \Illuminate\Support\Str::of($activo->hora_salida)->substr(0, 5) }}
                        </div>
                    </div>
                    <div class="se-note se-note--warn" id="avisoMantenimiento" @if ($estadoActual !== 'mantenimiento') hidden @endif>
                        <i class="bi bi-exclamation-triangle"></i>
                        <div>Hay un servicio en curso en esta sala. Ponla en mantenimiento cuando termine.</div>
                    </div>
                @endif
            </section>

            <div class="se-footer">
                <a href="{{ route('salas.index') }}" class="se-btn se-btn--ghost">Cancelar</a>
                <button type="submit" class="se-btn se-btn--main" id="salaGuardar"><i class="bi bi-check2"></i> Guardar cambios</button>
            </div>
        </form>

        <aside class="se-card se-preview {{ $tipoActual === 'VIP' ? 'is-vip' : '' }}" id="salaPreview" aria-label="Vista previa de la sala">
            <div class="se-screen">
                <div class="se-screen__bar" aria-hidden="true"></div>
                <div class="se-seats" id="previewSeats" aria-hidden="true"></div>
                <h3 id="previewNombre">{{ $nombreSala(old('nombre', $sala->nombre)) }}</h3>
                <div class="se-badges">
                    <span class="se-badge" id="previewTipo"></span>
                    <span class="se-badge" id="previewEstado"></span>
                    <span class="se-badge"><i class="bi bi-people-fill"></i><span id="previewCapacidad">{{ old('capacidad', $sala->capacidad) }}</span></span>
                </div>
            </div>
            <div class="se-stats">
                <div class="se-stat"><small>Servicios</small><strong>{{ number_format($resumen['servicios']) }}</strong></div>
                <div class="se-stat"><small>Ingresos cobrados</small><strong>S/ {{ number_format($resumen['ingresos'], 2) }}</strong></div>
                <div class="se-stat"><small>Último servicio</small><strong>{{ $resumen['ultimo'] ? \Illuminate\Support\Carbon::parse($resumen['ultimo'])->locale('es')->diffForHumans() : 'Sin servicios' }}</strong></div>
                <div class="se-stat"><small>Registrada</small><strong>{{ $sala->created_at?->format('d/m/Y') ?? '—' }}</strong></div>
            </div>
            <div class="se-preview__foot"><i class="bi bi-eye mr-1"></i>La vista previa cambia mientras editas.</div>
        </aside>
    </div>
</div>
@endsection

@section('js')
<script>
(function () {
    const form = document.getElementById('salaForm');
    const nombre = document.getElementById('nombre');
    const capacidad = document.getElementById('capacidad');
    const preview = document.getElementById('salaPreview');
    const ocupada = @json((bool) $activo);
    const avisoMantenimiento = document.getElementById('avisoMantenimiento');

    const valor = (name) => (form.querySelector('input[name="' + name + '"]:checked') || {}).value;
    const nombreVisible = (texto) => /^\d+$/.test(texto) ? 'Sala ' + texto : (texto || 'Sin nombre');

    function pintar() {
        const tipo = valor('tipo');
        const estado = valor('estado');
        const total = Math.max(0, Math.min(500, parseInt(capacidad.value, 10) || 0));

        document.getElementById('previewNombre').textContent = nombreVisible(nombre.value.trim());
        document.getElementById('previewCapacidad').textContent = total + (total === 1 ? ' persona' : ' personas');
        preview.classList.toggle('is-vip', tipo === 'VIP');

        const badgeTipo = document.getElementById('previewTipo');
        badgeTipo.className = 'se-badge' + (tipo === 'VIP' ? ' se-badge--vip' : '');
        badgeTipo.innerHTML = tipo === 'VIP' ? '<i class="bi bi-gem"></i>VIP' : '<i class="bi bi-display"></i>Normal';

        const badgeEstado = document.getElementById('previewEstado');
        if (estado === 'mantenimiento') {
            badgeEstado.className = 'se-badge se-badge--mant';
            badgeEstado.innerHTML = '<i class="bi bi-tools"></i>Mantenimiento';
        } else if (ocupada) {
            badgeEstado.className = 'se-badge se-badge--busy';
            badgeEstado.innerHTML = '<i class="bi bi-broadcast"></i>Ocupada';
        } else {
            badgeEstado.className = 'se-badge se-badge--ok';
            badgeEstado.innerHTML = '<i class="bi bi-check2-circle"></i>Libre';
        }
        if (avisoMantenimiento) avisoMantenimiento.hidden = estado !== 'mantenimiento';

        const asientos = document.getElementById('previewSeats');
        const visibles = Math.min(total, 24);
        let html = '';
        for (let i = 0; i < visibles; i++) html += '<span class="se-seat"></span>';
        if (total > visibles) html += '<span class="se-seats__more">+' + (total - visibles) + '</span>';
        asientos.innerHTML = html;
    }

    form.querySelectorAll('[data-step]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            const siguiente = (parseInt(capacidad.value, 10) || 0) + Number(boton.dataset.step);
            capacidad.value = Math.max(1, Math.min(500, siguiente));
            pintar();
        });
    });
    form.addEventListener('input', pintar);
    form.addEventListener('change', pintar);
    form.addEventListener('submit', function (event) {
        if (!nombre.value.trim() || !(parseInt(capacidad.value, 10) >= 1)) {
            event.preventDefault();
            (nombre.value.trim() ? capacidad : nombre).focus();
            if (window.Swal) Swal.fire({ icon: 'info', title: 'Faltan datos', text: 'Escribe el nombre y una capacidad de al menos 1 persona.' });
            return;
        }
        const boton = document.getElementById('salaGuardar');
        boton.disabled = true;
        boton.innerHTML = '<i class="bi bi-hourglass-split"></i> Guardando…';
    });
    pintar();
})();
</script>
@endsection

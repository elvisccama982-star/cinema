@php
    $cliente = $cliente ?? null;
    $editando = $cliente && $cliente->exists;
    $emailInterno = $editando && str_ends_with((string) $cliente->email, '@cliente.local');
    $nombreActual = old('nombre_completo', $cliente->nombre_completo ?? $cliente->nombre ?? '');
    $puedeBuscarDni = auth()->user()?->can('services.create');
@endphp

<div class="cf">
    @if ($errors->any())
        <div class="cf-toast"><i class="fas fa-exclamation-circle"></i>
            <span>Revisa {{ $errors->count() === 1 ? 'este dato' : 'estos datos' }}: {{ implode(' ', $errors->all()) }}</span>
        </div>
    @endif

    {{-- Vista previa de la ficha --}}
    <div class="cf-preview">
        <span class="cf-avatar" id="cfAvatar">{{ collect(preg_split('/\s+/', trim($nombreActual)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?' }}</span>
        <div>
            <strong id="cfPreviewName">{{ $nombreActual ?: 'Nuevo cliente' }}</strong>
            <small id="cfPreviewSub">{{ $editando ? 'Cliente desde ' . $cliente->created_at?->translatedFormat('F \d\e Y') : 'Completa los datos para crear la ficha' }}</small>
        </div>
    </div>

    <div id="cfDniAviso" class="cf-notice" hidden></div>

    {{-- Identidad --}}
    <h3 class="cf-section">Identidad</h3>
    <div class="cf-group">
        <label class="cf-field">
            <span class="cf-field__label"><i class="cf-ic cf-ic--blue fas fa-id-card"></i> DNI</span>
            <input type="text" name="dni" id="dni" value="{{ old('dni', $cliente->dni ?? '') }}" maxlength="8" inputmode="numeric" pattern="\d{8}" placeholder="8 dígitos" autocomplete="off" @error('dni') aria-invalid="true" @enderror>
            @if ($puedeBuscarDni && ! $editando)
                <button type="button" class="cf-mini-btn" id="cfBuscarDni" data-url="{{ route('dni.search') }}" disabled>Buscar</button>
            @endif
        </label>
        @error('dni')<div class="cf-error">{{ $message }}</div>@enderror
        <label class="cf-field">
            <span class="cf-field__label"><i class="cf-ic cf-ic--indigo fas fa-user"></i> Nombre</span>
            <input type="text" name="nombre_completo" id="nombre_completo" value="{{ $nombreActual }}" required maxlength="255" placeholder="Nombre completo" autocomplete="off" @error('nombre_completo') aria-invalid="true" @enderror>
        </label>
        @error('nombre_completo')<div class="cf-error">{{ $message }}</div>@enderror
        <label class="cf-field">
            <span class="cf-field__label"><i class="cf-ic cf-ic--pink fas fa-birthday-cake"></i> Nacimiento</span>
            <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" value="{{ old('fecha_nacimiento', optional($cliente->fecha_nacimiento ?? null)->format('Y-m-d')) }}" max="{{ now('America/Lima')->toDateString() }}" min="1900-01-02" @error('fecha_nacimiento') aria-invalid="true" @enderror>
        </label>
        @error('fecha_nacimiento')<div class="cf-error">{{ $message }}</div>@enderror
    </div>
    <p class="cf-hint" id="cfEdad">Con la fecha de nacimiento el sistema le ofrece su visita de cortesía el día de su cumpleaños.</p>

    {{-- Contacto --}}
    <h3 class="cf-section">Contacto</h3>
    <div class="cf-group">
        <label class="cf-field">
            <span class="cf-field__label"><i class="cf-ic cf-ic--green fab fa-whatsapp"></i> Teléfono</span>
            <input type="tel" name="telefono" id="telefono" value="{{ old('telefono', $cliente->telefono ?? '') }}" maxlength="20" inputmode="tel" placeholder="987 654 321" autocomplete="off" @error('telefono') aria-invalid="true" @enderror>
        </label>
        @error('telefono')<div class="cf-error">{{ $message }}</div>@enderror
        <label class="cf-field">
            <span class="cf-field__label"><i class="cf-ic cf-ic--orange fas fa-envelope"></i> Correo</span>
            <input type="email" name="email" id="email" value="{{ old('email', $emailInterno ? '' : ($cliente->email ?? '')) }}" maxlength="255" placeholder="Opcional" autocomplete="off" @error('email') aria-invalid="true" @enderror>
        </label>
        @error('email')<div class="cf-error">{{ $message }}</div>@enderror
    </div>
    <p class="cf-hint">Sin correo se usa uno interno para no perder el historial.</p>

    <div class="cf-actions">
        <a href="{{ $editando ? route('clientes.show', $cliente) : route('clientes.index') }}" class="cf-btn cf-btn--gray">Cancelar</a>
        <button type="submit" class="cf-btn cf-btn--primary" id="cfSubmit"><i class="fas fa-check"></i> {{ $submitLabel ?? 'Guardar cliente' }}</button>
    </div>
</div>

<style>
    .cf { max-width: 640px; margin: 0 auto; }
    .cf-toast { display: flex; gap: 10px; margin-bottom: 16px; padding: 12px 16px; border-radius: 14px; background: rgba(255, 59, 48, .12); color: #d70015; font-size: 14px; font-weight: 600; }
    .cf-toast i { margin-top: 3px; }

    .cf-preview { display: flex; align-items: center; gap: 14px; padding: 18px; border-radius: 20px; color: #fff;
        background: linear-gradient(135deg, var(--hp-primary), color-mix(in srgb, var(--hp-primary) 55%, #5856d6)); box-shadow: 0 12px 30px rgba(var(--hp-primary-rgb), .22); }
    .cf-avatar { width: 58px; height: 58px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 50%; background: rgba(255, 255, 255, .22); border: 2px solid rgba(255, 255, 255, .6); font-size: 21px; font-weight: 700; }
    .cf-preview div { min-width: 0; display: flex; flex-direction: column; }
    .cf-preview strong { font-size: 19px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cf-preview small { font-size: 13px; opacity: .85; }

    .cf-notice { display: flex; align-items: center; gap: 10px; margin-top: 14px; padding: 12px 14px; border-radius: 14px; font-size: 14px; }
    .cf-notice--info { background: rgba(0, 122, 255, .1); color: var(--hp-ink); }
    .cf-notice--ok { background: rgba(52, 199, 89, .12); color: var(--hp-ink); }
    .cf-notice--err { background: rgba(255, 149, 0, .14); color: var(--hp-ink); }
    body.hp-app-shell .hp-main .cf-notice a { margin-left: auto; color: var(--hp-primary); font-weight: 600; white-space: nowrap; text-decoration: none; }

    .cf-section { margin: 22px 16px 6px; color: var(--hp-muted); font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: .03em; }
    .cf-group { overflow: hidden; border-radius: 14px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cf-field { position: relative; display: flex; align-items: center; gap: 10px; min-height: 52px; margin: 0; padding: 0 14px; font-weight: 400; }
    .cf-field + .cf-field::before, .cf-error + .cf-field::before { content: ""; position: absolute; top: 0; left: 52px; right: 0; border-top: 1px solid var(--hp-border); }
    .cf-field__label { flex: 0 0 140px; display: flex; align-items: center; gap: 10px; color: var(--hp-ink); font-size: 15px; }
    .cf-ic { width: 28px; height: 28px; display: grid; place-items: center; border-radius: 8px; color: #fff; font-size: 13px; }
    .cf-ic--blue { background: var(--ios-blue, #007aff); }
    .cf-ic--indigo { background: var(--ios-indigo, #5856d6); }
    .cf-ic--pink { background: var(--ios-pink, #ff2d55); }
    .cf-ic--green { background: #25d366; font-size: 15px; }
    .cf-ic--orange { background: var(--ios-orange, #ff9500); }
    body.hp-app-shell .cf-field input { flex: 1; min-width: 0; height: 50px; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: transparent !important; box-shadow: none !important; color: var(--hp-ink); font-size: 15px; text-align: right; outline: 0; }
    body.hp-app-shell .cf-field input:focus { color: var(--hp-primary); }
    body.hp-app-shell .cf-field input[aria-invalid="true"] { color: var(--ios-red, #ff3b30); }
    body.hp-app-shell .cf-field #nombre_completo { text-transform: uppercase; }
    body.hp-app-shell .cf-field #nombre_completo::placeholder { text-transform: none; }
    body.hp-app-shell .hp-main .cf-mini-btn { flex: 0 0 auto; height: 30px; padding: 0 12px; border: 0; border-radius: 999px; background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); font-size: 13px; font-weight: 600; cursor: pointer; }
    body.hp-app-shell .hp-main .cf-mini-btn:disabled { opacity: .45; cursor: default; }
    .cf-error { padding: 0 14px 10px 52px; color: var(--ios-red, #ff3b30); font-size: 13px; font-weight: 500; }
    .cf-hint { margin: 8px 16px 0; color: var(--hp-muted); font-size: 12.5px; }

    .cf-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px; }
    body.hp-app-shell .hp-main .cf-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 44px; padding: 0 22px; border: 0; border-radius: 999px; font-size: 15px; font-weight: 600; text-decoration: none; cursor: pointer; }
    body.hp-app-shell .hp-main .cf-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .cf-btn--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink) !important; }

    @media (max-width: 575.98px) {
        .cf-field__label { flex-basis: 118px; font-size: 14px; }
        .cf-actions .cf-btn { flex: 1; }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const nombre = document.getElementById('nombre_completo');
    const dni = document.getElementById('dni');
    const nacimiento = document.getElementById('fecha_nacimiento');
    const telefono = document.getElementById('telefono');
    const avatar = document.getElementById('cfAvatar');
    const previewName = document.getElementById('cfPreviewName');
    const edad = document.getElementById('cfEdad');
    const aviso = document.getElementById('cfDniAviso');
    const buscar = document.getElementById('cfBuscarDni');
    const form = nombre.closest('form');
    const hintEdad = edad.textContent;

    function actualizarVista() {
        const texto = nombre.value.trim().replace(/\s+/g, ' ');
        previewName.textContent = texto ? texto.toUpperCase() : 'Nuevo cliente';
        avatar.textContent = texto ? texto.split(' ').slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') : '?';
    }

    function actualizarEdad() {
        if (!nacimiento.value) { edad.textContent = hintEdad; return; }
        const n = new Date(nacimiento.value + 'T00:00:00');
        const hoy = new Date();
        let anios = hoy.getFullYear() - n.getFullYear();
        const prox = new Date(hoy.getFullYear(), n.getMonth(), n.getDate());
        if (prox < new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate())) { anios--; prox.setFullYear(hoy.getFullYear() + 1); } else if (prox.getMonth() === hoy.getMonth() && prox.getDate() === hoy.getDate()) {
            edad.textContent = '🎂 Cumple ' + anios + ' años hoy: le toca su visita de cortesía.';
            return;
        }
        if (anios < 0 || anios > 120) { edad.textContent = 'Revisa la fecha de nacimiento.'; return; }
        const dias = Math.round((prox - new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate())) / 86400000);
        edad.textContent = anios + ' años · faltan ' + dias + (dias === 1 ? ' día' : ' días') + ' para su cumpleaños.';
    }

    function mostrarAviso(tipo, html) {
        aviso.className = 'cf-notice cf-notice--' + tipo;
        aviso.innerHTML = html;
        aviso.hidden = false;
    }
    const escapar = function (t) { const d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; };

    nombre.addEventListener('input', actualizarVista);
    nacimiento.addEventListener('change', actualizarEdad);
    dni.addEventListener('input', function () {
        this.value = this.value.replace(/\D+/g, '').slice(0, 8);
        if (buscar) buscar.disabled = this.value.length !== 8;
        aviso.hidden = true;
    });
    telefono.addEventListener('input', function () {
        this.value = this.value.replace(/[^\d+ ]/g, '');
    });
    actualizarEdad();
    if (buscar) buscar.disabled = dni.value.length !== 8;

    // Consulta el DNI: si ya tiene ficha, se avisa para no duplicarla
    if (buscar) {
        buscar.addEventListener('click', function () {
            buscar.disabled = true;
            buscar.textContent = 'Buscando…';
            fetch(buscar.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ dni: dni.value })
            }).then(function (r) { return r.json(); }).then(function (res) {
                const d = res.data || {};
                if (d.nombre_completo && !nombre.value.trim()) { nombre.value = d.nombre_completo; actualizarVista(); }
                if (d.fecha_nacimiento && !nacimiento.value) { nacimiento.value = String(d.fecha_nacimiento).slice(0, 10); actualizarEdad(); }
                if (d.cliente_id) {
                    mostrarAviso('info', '<i class="fas fa-info-circle"></i><span>Este DNI ya tiene ficha: <b>' + escapar(d.nombre_completo) + '</b>.</span><a href="{{ url('clientes') }}/' + encodeURIComponent(d.cliente_id) + '">Abrir ficha</a>');
                } else if (res.success) {
                    mostrarAviso('ok', '<i class="fas fa-check-circle"></i><span>Datos encontrados. Revisa y guarda.</span>');
                } else {
                    mostrarAviso('err', '<i class="fas fa-exclamation-triangle"></i><span>' + escapar(res.message || 'No se encontró el DNI. Puedes llenar los datos a mano.') + '</span>');
                }
            }).catch(function () {
                mostrarAviso('err', '<i class="fas fa-exclamation-triangle"></i><span>No se pudo consultar el DNI. Llena los datos a mano.</span>');
            }).finally(function () {
                buscar.textContent = 'Buscar';
                buscar.disabled = dni.value.length !== 8;
            });
        });
    }

    form.addEventListener('submit', function () {
        const btn = document.getElementById('cfSubmit');
        btn.disabled = true;
        btn.style.opacity = .6;
    });
});
</script>

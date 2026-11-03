@extends('layouts.admin')

@section('title', 'Empresa')

@section('content')
@php
    $color = old('primary_color', $companySetting->primary_color ?: '#16a34a');
    $colores = ['#16a34a', '#159fbe', '#2563eb', '#7c3aed', '#db2777', '#dc2626', '#ea580c', '#334155'];
    $quitarLogo = (bool) old('remove_logo');
    $logoActual = $quitarLogo ? null : $companySetting->logo_url;
@endphp

<div class="cp">
    <header class="cp-head">
        <span class="cp-head__eyebrow"><i class="bi bi-gear-fill"></i> Configuración</span>
        <h1 class="cp-head__title">Empresa</h1>
        <p class="cp-head__sub">Estos datos identifican a tu negocio en los reportes PDF y en el portal de clientes.</p>
    </header>

    @if (session('success'))
        <div class="cp-flash" role="status"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="cp-flash cp-flash--error" role="alert"><i class="bi bi-exclamation-circle-fill"></i> Revisa {{ $errors->count() === 1 ? 'el campo marcado' : 'los ' . $errors->count() . ' campos marcados' }}.</div>
    @endif

    <form action="{{ route('company-settings.update') }}" method="POST" enctype="multipart/form-data" id="cpForm">
        @csrf
        @method('PUT')

        <div class="cp-layout">
            <div class="cp-main">
                {{-- Identidad --}}
                <section class="cp-card">
                    <header class="cp-card__head">
                        <span class="cp-sq cp-sq--blue"><i class="bi bi-building-fill"></i></span>
                        <h2>Identidad</h2>
                    </header>
                    <div class="cp-fields">
                        <div class="cp-field">
                            <label for="company_name">Razón social</label>
                            <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $companySetting->company_name) }}" class="@error('company_name') is-invalid @enderror" maxlength="160" autocomplete="organization" required>
                            @error('company_name')<p class="cp-error">{{ $message }}</p>@else<small>El nombre legal de la empresa.</small>@enderror
                        </div>
                        <div class="cp-field">
                            <label for="trade_name">Nombre comercial <span>(opcional)</span></label>
                            <input id="trade_name" name="trade_name" type="text" value="{{ old('trade_name', $companySetting->trade_name) }}" class="@error('trade_name') is-invalid @enderror" maxlength="160">
                            @error('trade_name')<p class="cp-error">{{ $message }}</p>@else<small>Es el que se muestra en grande, si lo escribes.</small>@enderror
                        </div>
                        <div class="cp-field">
                            <label for="ruc">RUC <span>(opcional)</span></label>
                            <input id="ruc" name="ruc" type="text" value="{{ old('ruc', $companySetting->ruc) }}" class="@error('ruc') is-invalid @enderror" inputmode="numeric" maxlength="11" pattern="[0-9]{11}" title="11 dígitos" placeholder="11 dígitos">
                            @error('ruc')<p class="cp-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                {{-- Contacto --}}
                <section class="cp-card">
                    <header class="cp-card__head">
                        <span class="cp-sq cp-sq--green"><i class="bi bi-telephone-fill"></i></span>
                        <h2>Contacto</h2>
                    </header>
                    <div class="cp-fields">
                        <div class="cp-field">
                            <label for="phone">Teléfono</label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone', $companySetting->phone) }}" class="@error('phone') is-invalid @enderror" maxlength="20" placeholder="Ej. 987 654 321" autocomplete="tel">
                            @error('phone')<p class="cp-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="cp-field">
                            <label for="email">Correo</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $companySetting->email) }}" class="@error('email') is-invalid @enderror" maxlength="160" placeholder="contacto@tuempresa.com" autocomplete="email">
                            @error('email')<p class="cp-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="cp-field">
                            <label for="website">Sitio web</label>
                            <input id="website" name="website" type="text" value="{{ old('website', $companySetting->website) }}" class="@error('website') is-invalid @enderror" maxlength="160" placeholder="tuempresa.com" inputmode="url" autocomplete="url">
                            @error('website')<p class="cp-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="cp-field">
                            <label for="address">Dirección</label>
                            <input id="address" name="address" type="text" value="{{ old('address', $companySetting->address) }}" class="@error('address') is-invalid @enderror" maxlength="255" autocomplete="street-address">
                            @error('address')<p class="cp-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                {{-- Marca --}}
                <section class="cp-card">
                    <header class="cp-card__head">
                        <span class="cp-sq cp-sq--purple"><i class="bi bi-palette-fill"></i></span>
                        <h2>Marca en los PDF</h2>
                    </header>
                    <div class="cp-fields cp-fields--one">
                        <div class="cp-field">
                            <span class="cp-label">Logo</span>
                            <div class="cp-logo {{ $errors->has('logo') ? 'is-invalid' : '' }}" id="cpDrop">
                                <span class="cp-logo__thumb" id="cpLogoThumb">
                                    <i class="bi bi-image" aria-hidden="true"></i>
                                    @if ($logoActual)
                                        <img src="{{ $logoActual }}" alt="Logo actual" onerror="this.remove()">
                                    @endif
                                </span>
                                <div class="cp-logo__copy">
                                    <div class="cp-logo__actions">
                                        <label for="logo" class="cp-btn cp-btn--tinted" id="cpLogoPick">{{ $logoActual ? 'Cambiar logo' : 'Subir logo' }}</label>
                                        <button type="button" class="cp-btn cp-btn--danger" id="cpLogoRemove" @if (! $logoActual) hidden @endif>Quitar</button>
                                    </div>
                                    <small id="cpLogoHint" data-hint="JPG, PNG o WEBP de hasta 3 MB. También puedes arrastrarlo aquí.">JPG, PNG o WEBP de hasta 3 MB. También puedes arrastrarlo aquí.</small>
                                    @error('logo')<p class="cp-error">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" class="cp-visually-hidden">
                            <input type="hidden" name="remove_logo" id="remove_logo" value="{{ $quitarLogo ? 1 : 0 }}">
                        </div>

                        <div class="cp-field">
                            <label for="primary_color">Color principal</label>
                            <div class="cp-colors">
                                @foreach ($colores as $muestra)
                                    <button type="button" class="cp-swatch" style="--c: {{ $muestra }}" data-color="{{ $muestra }}" aria-label="Usar el color {{ $muestra }}"></button>
                                @endforeach
                                <label class="cp-picker" title="Elegir otro color">
                                    <input type="color" id="cpColorPicker" value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', (string) $color) ? $color : '#16a34a' }}" aria-label="Elegir otro color">
                                    <i class="bi bi-eyedropper" aria-hidden="true"></i>
                                </label>
                                <input id="primary_color" name="primary_color" type="text" value="{{ $color }}" class="cp-hex @error('primary_color') is-invalid @enderror" maxlength="7" placeholder="#16a34a" spellcheck="false">
                            </div>
                            @error('primary_color')<p class="cp-error">{{ $message }}</p>@else<small id="cpColorHint">Se usa en el nombre, las líneas y las cabeceras de las tablas.</small>@enderror
                        </div>

                        <div class="cp-field">
                            <label for="footer_note">Nota al pie <span id="cpFooterCount" class="cp-count"></span></label>
                            <textarea id="footer_note" name="footer_note" rows="2" class="@error('footer_note') is-invalid @enderror" maxlength="500" placeholder="Ej. Documento generado por el sistema.">{{ old('footer_note', $companySetting->footer_note) }}</textarea>
                            @error('footer_note')<p class="cp-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>
            </div>

            {{-- Vista previa --}}
            <aside class="cp-side">
                <section class="cp-card cp-preview">
                    <header class="cp-card__head">
                        <span class="cp-sq cp-sq--gray"><i class="bi bi-file-earmark-text-fill"></i></span>
                        <h2>Así se verá en un PDF</h2>
                    </header>
                    {{-- Siempre blanco, también en modo oscuro: representa una hoja impresa --}}
                    <div class="cp-paper" id="cpPaper" style="--pdf: {{ preg_match('/^#?[0-9a-fA-F]{6}$/', (string) $color) ? '#' . ltrim($color, '#') : '#16a34a' }}">
                        <div class="cp-paper__head">
                            <div class="cp-paper__brand">
                                <img id="cpPaperLogo" alt="" @if ($logoActual) src="{{ $logoActual }}" @else hidden @endif onerror="this.hidden = true">
                                <strong id="cpPaperName"></strong>
                                <small id="cpPaperMeta"></small>
                            </div>
                            <div class="cp-paper__title">
                                <b>Reporte</b>
                                <small>Ejemplo</small>
                            </div>
                        </div>
                        <div class="cp-paper__table">
                            <span></span><span></span><span></span>
                            <i></i><i></i><i></i>
                            <i></i><i></i><i></i>
                        </div>
                        <p class="cp-paper__foot" id="cpPaperFoot"></p>
                    </div>
                </section>
            </aside>
        </div>

        <div class="cp-bar">
            <span class="cp-bar__status" id="cpStatus" aria-live="polite">Sin cambios</span>
            <a href="{{ route('dashboard') }}" class="cp-btn cp-btn--plain">Cancelar</a>
            <button type="submit" class="cp-btn cp-btn--primary">Guardar</button>
        </div>
    </form>
</div>
@stop

@push('css')
<style>
    .cp { max-width: 1240px; margin: 0 auto; padding: 4px 0 24px; }
    .cp-head { margin-bottom: 18px; }
    .cp-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .cp-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .cp-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }

    .cp-flash { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(52, 199, 89, .14); color: #248a3d; font-size: 14px; font-weight: 600; }
    .cp-flash--error { background: rgba(255, 59, 48, .12); color: #d70015; }
    html[data-hp-theme="dark"] .cp-flash { color: #30d158; }
    html[data-hp-theme="dark"] .cp-flash--error { color: #ff6961; }

    .cp-layout { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 14px; align-items: start; }
    .cp-main { display: grid; gap: 14px; min-width: 0; }
    .cp-side { position: sticky; top: 84px; min-width: 0; }

    .cp-card { border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cp-card__head { display: flex; align-items: center; gap: 10px; padding: 14px 18px 0; }
    .cp-card__head h2 { margin: 0; color: var(--hp-ink); font-size: 16px; font-weight: 650; }
    .cp-sq { flex: none; display: inline-grid; place-items: center; width: 30px; height: 30px; border-radius: 8px; color: #fff; font-size: 14px; }
    .cp-sq--blue { background: var(--ios-blue, #007aff); }
    .cp-sq--green { background: var(--ios-green, #34c759); }
    .cp-sq--purple { background: var(--ios-purple, #af52de); }
    .cp-sq--gray { background: #8e8e93; }

    .cp-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; padding: 14px 18px 18px; }
    .cp-fields--one { grid-template-columns: minmax(0, 1fr); gap: 18px; }
    .cp-field { min-width: 0; }
    .cp-field > label, .cp-label { display: block; margin-bottom: 6px; color: var(--hp-ink); font-size: 14px; font-weight: 600; }
    .cp-field label > span { color: var(--hp-muted); font-weight: 400; }
    .cp-count { float: right; font-size: 12.5px; font-variant-numeric: tabular-nums; }
    .cp-field small { display: block; margin-top: 5px; color: var(--hp-muted); font-size: 12.5px; }
    .cp-field small.is-warn { color: #c25e00; font-weight: 500; }
    html[data-hp-theme="dark"] .cp-field small.is-warn { color: #ffb340; }
    .cp-error { margin: 5px 0 0; color: #d70015; font-size: 12.5px; font-weight: 500; }
    html[data-hp-theme="dark"] .cp-error { color: #ff6961; }

    body.hp-app-shell .hp-main .cp-field input:not([type=color]):not([type=file]),
    body.hp-app-shell .hp-main .cp-field textarea { display: block; width: 100%; padding: 0 14px; border: 0; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 15px; box-shadow: none; }
    body.hp-app-shell .hp-main .cp-field input:not([type=color]):not([type=file]) { height: 44px; }
    body.hp-app-shell .hp-main .cp-field textarea { min-height: 68px; padding: 10px 14px; line-height: 1.4; resize: vertical; }
    body.hp-app-shell .hp-main .cp-field :is(input, textarea):focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    body.hp-app-shell .hp-main .cp-field :is(input, textarea).is-invalid { box-shadow: 0 0 0 2px rgba(255, 59, 48, .6); }

    .cp-visually-hidden { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }

    /* Logo */
    .cp-logo { display: flex; align-items: center; gap: 14px; padding: 12px; border: 1.5px dashed var(--hp-border); border-radius: 16px; transition: border-color .15s ease, background .15s ease; }
    .cp-logo.is-over { border-color: var(--hp-primary); background: rgba(var(--hp-primary-rgb), .07); }
    .cp-logo.is-invalid { border-color: rgba(255, 59, 48, .6); }
    .cp-logo__thumb { position: relative; flex: none; display: grid; place-items: center; width: 72px; height: 72px; overflow: hidden; border-radius: 14px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 24px; }
    .cp-logo__thumb img { position: absolute; inset: 0; width: 100%; height: 100%; padding: 5px; object-fit: contain; background: #fff; }
    .cp-logo__copy { flex: 1; min-width: 0; }
    .cp-logo__actions { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 4px; }

    body.hp-app-shell .hp-main .cp-btn { display: inline-flex; align-items: center; justify-content: center; height: 38px; margin: 0; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    body.hp-app-shell .hp-main .cp-btn[hidden] { display: none; }
    body.hp-app-shell .hp-main .cp-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .cp-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    body.hp-app-shell .hp-main .cp-btn--plain { background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink) !important; }
    body.hp-app-shell .hp-main .cp-btn--danger { background: rgba(255, 59, 48, .12) !important; color: #d70015 !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .cp-btn--danger { color: #ff6961 !important; }
    #logo:focus-visible ~ * , #cpLogoPick:focus-visible { outline: 2px solid var(--hp-primary); outline-offset: 2px; }

    /* Color */
    .cp-colors { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    body.hp-app-shell .hp-main .cp-swatch { width: 32px; height: 32px; padding: 0; border: 0; border-radius: 50%; background: var(--c); cursor: pointer; }
    body.hp-app-shell .hp-main .cp-swatch.is-active { box-shadow: 0 0 0 2px var(--hp-surface), 0 0 0 4px var(--c); }
    .cp-picker { position: relative; display: grid; place-items: center; width: 32px; height: 32px; margin: 0; overflow: hidden; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; cursor: pointer; }
    .cp-picker input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
    body.hp-app-shell .hp-main .cp-field input.cp-hex { width: 104px; height: 36px; margin-left: 4px; padding: 0 10px; font-size: 14px; font-variant-numeric: tabular-nums; }

    /* Hoja de ejemplo */
    .cp-paper { --pdf: #16a34a; margin: 14px 18px 18px; padding: 16px; border-radius: 6px; background: #fff; color: #1f2937; box-shadow: 0 0 0 1px rgba(0, 0, 0, .08), 0 6px 18px rgba(0, 0, 0, .08); }
    .cp-paper__head { display: flex; justify-content: space-between; gap: 12px; padding-bottom: 10px; border-bottom: 2px solid var(--pdf); }
    .cp-paper__brand { min-width: 0; display: flex; flex-direction: column; align-items: flex-start; }
    .cp-paper__brand img { max-width: 62px; max-height: 42px; margin-bottom: 5px; object-fit: contain; }
    .cp-paper__brand strong { color: var(--pdf); font-size: 15px; font-weight: 800; line-height: 1.2; overflow-wrap: anywhere; }
    .cp-paper__brand small { margin-top: 3px; color: #6b7280; font-size: 9.5px; line-height: 1.4; white-space: pre-line; overflow-wrap: anywhere; }
    .cp-paper__title { flex: none; text-align: right; }
    .cp-paper__title b { display: block; color: #0f172a; font-size: 13px; font-weight: 800; text-transform: uppercase; }
    .cp-paper__title small { color: #64748b; font-size: 9.5px; }
    .cp-paper__table { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 1px; margin-top: 12px; }
    .cp-paper__table span { height: 16px; background: var(--pdf); }
    .cp-paper__table i { height: 14px; background: #eef1f5; }
    .cp-paper__foot { margin: 12px 0 0; padding-top: 7px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 9px; line-height: 1.4; overflow-wrap: anywhere; }
    .cp-paper__foot:empty { display: none; }

    /* Barra de guardado */
    .cp-bar { position: sticky; bottom: 12px; z-index: 20; display: flex; align-items: center; gap: 10px; margin-top: 14px; padding: 10px 12px 10px 18px; border: 1px solid var(--hp-border); border-radius: 18px; background: var(--hp-surface); box-shadow: 0 2px 6px rgba(0, 0, 0, .05), 0 12px 30px rgba(0, 0, 0, .12); }
    .cp-bar__status { flex: 1; min-width: 0; color: var(--hp-muted); font-size: 14px; }
    .cp-bar__status.is-dirty { color: #c25e00; font-weight: 600; }
    html[data-hp-theme="dark"] .cp-bar__status.is-dirty { color: #ffb340; }

    @media (max-width: 1099.98px) {
        .cp-layout { grid-template-columns: minmax(0, 1fr); }
        .cp-side { position: static; order: -1; }
    }
    @media (max-width: 767.98px) {
        .cp-head__title { font-size: 26px; }
        .cp-fields { grid-template-columns: minmax(0, 1fr); }
        .cp-bar { flex-wrap: wrap; }
        .cp-bar__status { flex-basis: 100%; }
        body.hp-app-shell .hp-main .cp-bar .cp-btn { flex: 1; }
    }
    @media (prefers-reduced-motion: reduce) {
        .cp-logo { transition: none; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const form = document.getElementById('cpForm');
        const $ = function (id) { return document.getElementById(id); };
        const valor = function (id) { return $(id).value.trim(); };
        const LOGO_MAXIMO = 3 * 1024 * 1024;
        const FORMATOS = ['image/png', 'image/jpeg', 'image/webp'];

        /* ── Vista previa: sigue la misma lógica que el encabezado de los PDF ── */
        function pintar() {
            const razon = valor('company_name');
            $('cpPaperName').textContent = valor('trade_name') || razon || 'Tu empresa';
            const contacto = [valor('phone') && 'Tel: ' + valor('phone'), valor('email')].filter(Boolean).join(' | ');
            $('cpPaperMeta').textContent = [
                razon,
                valor('ruc') && 'RUC: ' + valor('ruc'),
                valor('address'),
                contacto,
                valor('website'),
            ].filter(Boolean).join('\n');
            $('cpPaperFoot').textContent = valor('footer_note');
            $('cpFooterCount').textContent = $('footer_note').value.length + '/500';
        }

        /* ── Color ── */
        const hexValido = function (t) { return /^#?[0-9a-f]{6}$/i.test(t); };
        const conAlmohadilla = function (t) { return '#' + t.replace(/^#/, '').toLowerCase(); };
        // El texto de las cabeceras de tabla es blanco: en colores muy claros no se leería
        function esMuyClaro(hex) {
            const n = parseInt(hex.slice(1), 16);
            return (0.299 * (n >> 16 & 255) + 0.587 * (n >> 8 & 255) + 0.114 * (n & 255)) > 186;
        }
        function pintarColor() {
            const texto = valor('primary_color');
            const hint = $('cpColorHint');
            const ok = hexValido(texto);
            const hex = ok ? conAlmohadilla(texto) : null;
            if (ok) {
                $('cpPaper').style.setProperty('--pdf', hex);
                $('cpColorPicker').value = hex;
            }
            document.querySelectorAll('.cp-swatch').forEach(function (b) { b.classList.toggle('is-active', b.dataset.color === hex); });
            if (!hint) return;
            const claro = ok && esMuyClaro(hex);
            hint.classList.toggle('is-warn', claro || (!ok && texto !== ''));
            hint.textContent = !ok && texto !== '' ? 'Escríbelo como #16a34a.'
                : claro ? 'Es muy claro: el texto blanco de las tablas se leerá mal.'
                : 'Se usa en el nombre, las líneas y las cabeceras de las tablas.';
        }
        document.querySelectorAll('.cp-swatch').forEach(function (b) {
            b.addEventListener('click', function () {
                $('primary_color').value = b.dataset.color;
                pintarColor();
                marcarCambios();
            });
        });
        $('cpColorPicker').addEventListener('input', function () {
            $('primary_color').value = this.value;
            pintarColor();
            marcarCambios();
        });

        /* ── Logo ── */
        const input = $('logo');
        const thumb = $('cpLogoThumb');
        const pista = $('cpLogoHint');
        const quitar = $('cpLogoRemove');
        const escoger = $('cpLogoPick');
        let urlTemporal = null;

        function mostrarLogo(url) {
            let img = thumb.querySelector('img');
            if (url) {
                if (!img) {
                    img = document.createElement('img');
                    img.alt = 'Logo';
                    thumb.appendChild(img);
                }
                img.src = url;
                $('cpPaperLogo').src = url;
            } else if (img) {
                img.remove();
            }
            $('cpPaperLogo').hidden = !url;
            quitar.hidden = !url;
            escoger.textContent = url ? 'Cambiar logo' : 'Subir logo';
        }

        function avisar(texto) {
            pista.textContent = texto || pista.dataset.hint;
            pista.classList.toggle('is-warn', !!texto);
        }

        function alElegir(archivo) {
            if (!archivo) return;
            if (FORMATOS.indexOf(archivo.type) === -1) {
                input.value = '';
                return avisar('Ese formato no sirve: usa JPG, PNG o WEBP.');
            }
            if (archivo.size > LOGO_MAXIMO) {
                input.value = '';
                return avisar('La imagen pesa más de 3 MB.');
            }
            avisar('');
            if (urlTemporal) URL.revokeObjectURL(urlTemporal);
            urlTemporal = URL.createObjectURL(archivo);
            $('remove_logo').value = '0';
            mostrarLogo(urlTemporal);
            marcarCambios();
        }

        input.addEventListener('change', function () { alElegir(input.files[0]); });
        quitar.addEventListener('click', function () {
            input.value = '';
            $('remove_logo').value = '1';
            avisar('');
            mostrarLogo(null);
            marcarCambios();
        });

        const zona = $('cpDrop');
        ['dragenter', 'dragover'].forEach(function (tipo) {
            zona.addEventListener(tipo, function (event) { event.preventDefault(); zona.classList.add('is-over'); });
        });
        ['dragleave', 'drop'].forEach(function (tipo) {
            zona.addEventListener(tipo, function (event) { event.preventDefault(); zona.classList.remove('is-over'); });
        });
        zona.addEventListener('drop', function (event) {
            const archivos = event.dataTransfer.files;
            if (!archivos.length) return;
            input.files = archivos;
            alElegir(archivos[0]);
        });

        /* ── Cambios sin guardar ── */
        let sucio = false;
        let enviando = false;
        function marcarCambios() {
            sucio = true;
            const estado = $('cpStatus');
            estado.textContent = 'Cambios sin guardar';
            estado.classList.add('is-dirty');
        }
        form.addEventListener('input', function (event) {
            if (event.target.id === 'cpColorPicker') return;
            pintar();
            pintarColor();
            marcarCambios();
        });
        form.addEventListener('submit', function () { enviando = true; });
        window.addEventListener('beforeunload', function (event) {
            if (sucio && !enviando) event.preventDefault();
        });

        pintar();
        pintarColor();
    })();
</script>
@endpush

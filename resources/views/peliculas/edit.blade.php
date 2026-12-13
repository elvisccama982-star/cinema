@extends('layouts.admin')

@section('title', 'Editar película')

@section('content_header')

@stop

@section('content')
@php
    $mostrarEnEstrenos = session()->hasOldInput() ? (bool) old('mostrar_en_estrenos') : (bool) $pelicula->mostrar_en_estrenos;
    $formatos = collect(['BLU-RAY', 'DVD', '4K UHD']);
    $formatoActual = (string) old('formato', $pelicula->formato);
    if ($formatoActual !== '' && ! $formatos->contains($formatoActual)) {
        $formatos->push($formatoActual);
    }
    $vecesAlquilada = $pelicula->alquileres()->count();
    $estadoOperativo = $pelicula->estado_operativo;
    $posterActual = $pelicula->imagen_estreno ? $pelicula->imagen_estreno_url : null;
@endphp
<style>
    .ue { padding: 18px 24px 0; }
    .ue-cabecera { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
    .ue-volver { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 4px; color: var(--hp-muted) !important; font-size: .82rem; font-weight: 600; }
    .ue-volver:hover { color: var(--hp-primary) !important; text-decoration: none; }
    .ue-cabecera h1 { margin: 0; color: var(--hp-ink); font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; overflow-wrap: anywhere; }
    .ue-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 4px; color: var(--hp-muted); font-size: .84rem; }
    .ue-estado { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 999px; font-size: .74rem; font-weight: 700; }
    .ue-estado--disponible { background: var(--hp-success-soft); color: var(--hp-success); }
    .ue-estado--alquilada { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .ue-estado--proxima_a_estrenar { background: var(--hp-info-soft); color: var(--hp-info); }

    .ue-aviso { display: flex; gap: 10px; margin-bottom: 14px; padding: 12px 14px; border-radius: 12px; font-size: .86rem; font-weight: 500; }
    .ue-aviso ul { margin: 0; padding-left: 16px; }
    .ue-aviso--error { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .ue-aviso--info { background: var(--hp-warning-soft); color: var(--hp-warning); }

    .ue-rejilla { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 16px; align-items: start; }
    .ue-columna { display: grid; gap: 16px; min-width: 0; }
    .ue-lateral { position: sticky; top: 84px; }

    .ue-tarjeta { border: 1px solid var(--hp-border); border-radius: 16px; background: var(--hp-surface); box-shadow: var(--hp-shadow); }
    .ue-tarjeta__cabeza { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; border-bottom: 1px solid var(--hp-border); }
    .ue-tarjeta__cabeza h2 { margin: 0; color: var(--hp-ink); font-size: 1rem; font-weight: 800; }
    .ue-tarjeta__cuerpo { padding: 18px; }

    .ue-campos { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 14px; }
    .ue-campo { grid-column: span 2; min-width: 0; }
    .ue-campo--completo { grid-column: 1 / -1; }
    .ue-campo--mitad { grid-column: span 3; }
    .ue-etiqueta { display: block; margin-bottom: 5px; color: var(--hp-ink); font-size: .8rem; font-weight: 700; }
    .ue-ayuda { display: block; margin-top: 5px; color: var(--hp-muted); font-size: .76rem; }
    .ue .form-control { min-height: 42px; border: 1px solid var(--hp-border); border-radius: 10px; background: var(--hp-control-bg); color: var(--hp-ink); box-shadow: none; font-size: .9rem; }
    .ue .form-control:focus { border-color: var(--hp-primary); background: var(--hp-surface); box-shadow: var(--hp-focus); }
    .ue .form-control.is-invalid { border-color: var(--hp-danger); }
    .ue textarea.form-control { padding: 10px 12px; resize: vertical; }
    .ue input[type="file"].form-control { padding: 8px; }

    .ue-fila-titulo { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 5px; }
    .ue-fila-titulo .ue-etiqueta { margin: 0; }
    .ue-enlace-accion { display: inline-flex; align-items: center; gap: 6px; padding: 0; border: 0; background: none; color: var(--hp-primary); font-size: .78rem; font-weight: 700; cursor: pointer; }
    .ue-enlace-accion:hover { text-decoration: underline; }
    .ue-enlace-accion:disabled { opacity: .6; cursor: default; text-decoration: none; }

    .ue-interruptor { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; margin: 0; cursor: pointer; }
    .ue-interruptor strong { display: block; color: var(--hp-ink); font-size: .9rem; }
    .ue-interruptor small { color: var(--hp-muted); font-size: .78rem; font-weight: 400; }
    .ue-interruptor input { position: absolute; opacity: 0; }
    .ue-interruptor__pista { position: relative; flex: none; width: 46px; height: 28px; border-radius: 999px; background: var(--hp-border); transition: background-color 160ms; }
    .ue-interruptor__pista::after { content: ""; position: absolute; top: 2px; left: 2px; width: 24px; height: 24px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .25); transition: transform 160ms; }
    .ue-interruptor input:checked + .ue-interruptor__pista { background: var(--hp-primary); }
    .ue-interruptor input:checked + .ue-interruptor__pista::after { transform: translateX(18px); }
    .ue-interruptor input:focus-visible + .ue-interruptor__pista { outline: 2px solid var(--hp-primary); outline-offset: 2px; }

    .ue-estrenos { margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--hp-border); }
    .ue-separador { display: flex; align-items: center; gap: 10px; color: var(--hp-muted); font-size: .76rem; font-weight: 600; }
    .ue-separador::before, .ue-separador::after { content: ""; flex: 1; height: 1px; background: var(--hp-border); }
    .ue-boton { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 42px; padding: 0 16px; border: 1px solid var(--hp-border); border-radius: 10px; background: var(--hp-surface); color: var(--hp-ink); font-size: .86rem; font-weight: 700; cursor: pointer; }
    .ue-boton:hover { border-color: var(--hp-primary); color: var(--hp-primary); text-decoration: none; }
    .ue-boton:disabled { opacity: .6; cursor: default; }
    .ue-boton--ancho { width: 100%; }
    .ue-feedback { margin-top: 6px; font-size: .78rem; }
    .ue-feedback.is-muted { color: var(--hp-muted); }
    .ue-feedback.is-success { color: var(--hp-success); }
    .ue-feedback.is-warning { color: var(--hp-warning); }
    .ue-feedback.is-danger { color: var(--hp-danger); }

    .ue-sugerencias { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 10px; margin-top: 12px; }
    .ue-sugerencia { overflow: hidden; padding: 0; border: 1px solid var(--hp-border); border-radius: 12px; background: var(--hp-surface); color: var(--hp-ink); text-align: left; cursor: pointer; }
    .ue-sugerencia:hover, .ue-sugerencia.is-elegida { border-color: var(--hp-primary); box-shadow: 0 0 0 2px var(--hp-primary); }
    .ue-sugerencia img { display: block; width: 100%; aspect-ratio: 2 / 3; object-fit: cover; background: var(--hp-surface-2); }
    .ue-sugerencia span { display: block; overflow: hidden; padding: 6px 8px; font-size: .74rem; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }

    .ue-quitar { display: flex; align-items: center; gap: 8px; margin: 12px 0 0; color: var(--hp-danger); font-size: .84rem; font-weight: 600; cursor: pointer; }
    .ue-quitar input { width: 16px; height: 16px; accent-color: var(--hp-danger); }

    .ue-poster { position: relative; display: flex; align-items: center; justify-content: center; width: 100%; aspect-ratio: 2 / 3; max-height: min(420px, 56vh); overflow: hidden; border: 2px dashed var(--hp-border); border-radius: 14px; background: var(--hp-surface-2); outline: 0; cursor: pointer; }
    .ue-poster:hover, .ue-poster:focus-visible, .ue-poster.is-encima { border-color: var(--hp-primary); }
    .ue-poster.tiene-imagen { border-style: solid; }
    .ue-poster img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .ue-poster__vacio { padding: 16px; color: var(--hp-muted); font-size: .8rem; text-align: center; }
    .ue-poster__vacio i { display: block; margin-bottom: 8px; color: var(--hp-primary); font-size: 1.6rem; }
    .ue-poster__vacio strong { display: block; color: var(--hp-ink); font-size: .86rem; }
    .ue-vista__titulo { margin-top: 10px; color: var(--hp-ink); font-size: .92rem; font-weight: 800; overflow-wrap: anywhere; }
    .ue-vista__datos { color: var(--hp-muted); font-size: .78rem; }
    .ue-vista__enlaces { display: flex; gap: 12px; margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--hp-border); font-size: .78rem; font-weight: 600; }
    .ue-vista__enlaces a { color: var(--hp-primary) !important; }

    .ue-barra { position: sticky; z-index: 20; bottom: 0; display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin: 16px -24px 0; padding: 12px 24px; border-top: 1px solid var(--hp-border); background: color-mix(in srgb, var(--hp-surface) 94%, transparent); backdrop-filter: blur(12px); }
    .ue-barra__estado { margin-right: auto; color: var(--hp-muted); font-size: .82rem; }
    .ue-barra__estado.is-pendiente { color: var(--hp-warning); font-weight: 700; }
    body.hp-app-shell .hp-main .ue-guardar { min-height: 42px; padding: 0 22px; border: 0; border-radius: 10px; background: var(--hp-primary); color: #fff !important; font-size: .88rem; font-weight: 700; cursor: pointer; }
    body.hp-app-shell .hp-main .ue-guardar:hover { filter: brightness(.95); }
    body.hp-app-shell .hp-main .ue-guardar:disabled { opacity: .65; cursor: default; }

    @media (max-width: 1099.98px) {
        .ue-rejilla { grid-template-columns: 1fr; }
        .ue-lateral { position: static; order: -1; }
        .ue-poster { width: min(220px, 60%); margin: 0 auto; }
        .ue-vista__titulo, .ue-vista__datos { text-align: center; }
        .ue-vista__enlaces { justify-content: center; }
    }

    @media (max-width: 575.98px) {
        .ue { padding: 12px 12px 0; }
        .ue-campo, .ue-campo--mitad { grid-column: 1 / -1; }
        .ue-barra { margin: 14px -12px 0; padding: 10px 12px; }
        .ue-barra__estado { display: none; }
        .ue-barra > * { flex: 1; text-align: center; }
        body.hp-app-shell .hp-main .ue-guardar { flex: 1.4; padding: 0 10px; white-space: nowrap; }
    }

    @media (pointer: coarse) {
        .ue .form-control, .ue-boton, body.hp-app-shell .hp-main .ue-guardar { min-height: 46px; }
    }
</style>

<div class="ue">
    <form action="{{ route('peliculas.update', $pelicula) }}" method="POST" enctype="multipart/form-data" id="movieUpdateForm">
        @csrf
        @method('PUT')

        <div class="ue-cabecera">
            <div>
                <a href="{{ route('peliculas.index') }}" class="ue-volver"><i class="fas fa-arrow-left" aria-hidden="true"></i> Películas</a>
                <h1>{{ $pelicula->titulo }}</h1>
                <div class="ue-meta">
                    <span class="ue-estado ue-estado--{{ $estadoOperativo }}">{{ $estadoOperativo === 'alquilada' ? 'En función' : $pelicula->estado_operativo_label }}</span>
                    <span>#{{ $pelicula->id }} · {{ $vecesAlquilada === 1 ? 'Alquilada 1 vez' : 'Alquilada ' . $vecesAlquilada . ' veces' }}</span>
                </div>
            </div>
            <a href="{{ route('peliculas.show', $pelicula) }}" class="ue-boton"><i class="fas fa-eye" aria-hidden="true"></i> Ver detalle</a>
        </div>

        @if ($errors->any())
            <div class="ue-aviso ue-aviso--error" role="alert">
                <i class="fas fa-exclamation-circle mt-1" aria-hidden="true"></i>
                <div>
                    <strong>No se guardó. Revisa esto:</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            </div>
        @endif

        @if ($estadoOperativo === 'alquilada')
            <div class="ue-aviso ue-aviso--info" role="status">
                <i class="fas fa-play-circle mt-1" aria-hidden="true"></i>
                <div>Esta película está en función ahora mismo. Los cambios también se verán en ese servicio.</div>
            </div>
        @endif

        <div class="ue-rejilla">
            <div class="ue-columna">
                <section class="ue-tarjeta">
                    <div class="ue-tarjeta__cabeza"><h2>Datos de la película</h2></div>
                    <div class="ue-tarjeta__cuerpo">
                        <div class="ue-campos">
                            <div class="ue-campo ue-campo--completo">
                                <label for="titulo" class="ue-etiqueta">Título</label>
                                <input type="text" class="form-control @error('titulo') is-invalid @enderror" id="titulo" name="titulo" value="{{ old('titulo', $pelicula->titulo) }}" maxlength="255" required>
                            </div>

                            <div class="ue-campo">
                                <label for="duracion" class="ue-etiqueta">Duración en minutos</label>
                                <input type="number" min="1" max="1000" class="form-control @error('duracion') is-invalid @enderror" id="duracion" name="duracion" value="{{ old('duracion', $pelicula->duracion) }}" required>
                                <small class="ue-ayuda" id="duracionTexto" aria-live="polite"></small>
                            </div>

                            <div class="ue-campo">
                                <label for="formato" class="ue-etiqueta">Formato</label>
                                <select id="formato" name="formato" class="form-control @error('formato') is-invalid @enderror" required>
                                    @foreach ($formatos as $formato)
                                        <option value="{{ $formato }}" @selected($formatoActual === $formato)>{{ $formato }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="ue-campo">
                                <label for="categoria_id" class="ue-etiqueta">Categoría</label>
                                <select id="categoria_id" name="categoria_id" class="form-control @error('categoria_id') is-invalid @enderror" required>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}" @selected((string) old('categoria_id', $pelicula->categoria_id) === (string) $categoria->id)>{{ $categoria->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="ue-campo ue-campo--completo">
                                <div class="ue-fila-titulo">
                                    <label for="sinopsis" class="ue-etiqueta">Sinopsis</label>
                                    <button type="button" class="ue-enlace-accion" id="obtenerSinopsisBtn"><i class="fas fa-magic" aria-hidden="true"></i> <span>Buscar en TMDb</span></button>
                                </div>
                                <textarea id="sinopsis" name="sinopsis" rows="5" maxlength="5000" class="form-control @error('sinopsis') is-invalid @enderror" placeholder="Escribe la sinopsis o búscala con el título de la película.">{{ old('sinopsis', $pelicula->sinopsis) }}</textarea>
                                <div id="sinopsisFeedback" class="ue-feedback" role="status" hidden></div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="ue-tarjeta">
                    <div class="ue-tarjeta__cabeza"><h2>Estrenos y pantalla TV</h2></div>
                    <div class="ue-tarjeta__cuerpo">
                        <label class="ue-interruptor" for="mostrar_en_estrenos">
                            <span>
                                <strong>Mostrar en estrenos</strong>
                                <small>La película aparece para los clientes y en la pantalla TV. Necesita un póster.</small>
                            </span>
                            <input type="checkbox" id="mostrar_en_estrenos" name="mostrar_en_estrenos" value="1" @checked($mostrarEnEstrenos)>
                            <span class="ue-interruptor__pista" aria-hidden="true"></span>
                        </label>

                        <div id="estrenosFields" class="ue-estrenos" @unless ($mostrarEnEstrenos) hidden @endunless>
                            <div class="ue-campos">
                                <div class="ue-campo ue-campo--completo">
                                    <button type="button" class="ue-boton ue-boton--ancho" id="buscarPosterBtn"><i class="fas fa-search" aria-hidden="true"></i> <span>Buscar póster por título</span></button>
                                    <div id="posterSearchFeedback" class="ue-feedback" role="status" hidden></div>
                                    <div id="posterSuggestions" class="ue-sugerencias" hidden></div>
                                </div>

                                <div class="ue-campo ue-campo--completo ue-separador">o agrégalo tú</div>

                                <div class="ue-campo ue-campo--mitad">
                                    <label for="imagen_estreno" class="ue-etiqueta">Subir imagen</label>
                                    <input type="file" class="form-control @error('imagen_estreno') is-invalid @enderror" id="imagen_estreno" name="imagen_estreno" accept="image/png,image/jpeg,image/webp">
                                    <small class="ue-ayuda">JPG, PNG o WEBP, hasta 3 MB.</small>
                                </div>

                                <div class="ue-campo ue-campo--mitad">
                                    <label for="imagen_estreno_url" class="ue-etiqueta">Pegar enlace</label>
                                    <input type="url" class="form-control @error('imagen_estreno_url') is-invalid @enderror" id="imagen_estreno_url" name="imagen_estreno_url" value="{{ old('imagen_estreno_url') }}" placeholder="https://…">
                                    <small class="ue-ayuda">De una imagen o de la página donde aparece.</small>
                                </div>

                                <div class="ue-campo">
                                    <label for="orden_estreno" class="ue-etiqueta">Orden de aparición</label>
                                    <input type="number" min="1" max="999" class="form-control @error('orden_estreno') is-invalid @enderror" id="orden_estreno" name="orden_estreno" value="{{ old('orden_estreno', $pelicula->orden_estreno) }}" placeholder="1">
                                    <small class="ue-ayuda">El número menor sale primero.</small>
                                </div>
                            </div>

                            @if ($pelicula->imagen_estreno)
                                <label class="ue-quitar" for="eliminar_imagen_estreno">
                                    <input type="checkbox" id="eliminar_imagen_estreno" name="eliminar_imagen_estreno" value="1" @checked(old('eliminar_imagen_estreno'))>
                                    Quitar el póster actual
                                </label>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            <aside class="ue-lateral">
                <section class="ue-tarjeta">
                    <div class="ue-tarjeta__cuerpo">
                        <div id="estrenoDropZone" class="ue-poster {{ $posterActual ? 'tiene-imagen' : '' }}" tabindex="0" role="button" aria-label="Elegir póster: pulsa, arrastra una imagen o pégala con Ctrl+V">
                            <img src="{{ $posterActual }}" id="estrenoPreview" alt="" @unless ($posterActual) hidden @endunless>
                            <div id="estrenoPreviewEmpty" class="ue-poster__vacio" @if ($posterActual) hidden @endif>
                                <i class="fas fa-image" aria-hidden="true"></i>
                                <strong>Sin póster</strong>
                                Pulsa para elegirlo, arrástralo aquí o pégalo con Ctrl+V.
                            </div>
                        </div>
                        <div class="ue-vista__titulo" id="vistaTitulo">{{ old('titulo', $pelicula->titulo) }}</div>
                        <div class="ue-vista__datos" id="vistaDatos"></div>
                        <div class="ue-vista__enlaces">
                            <a href="{{ route('peliculas.estrenos') }}" target="_blank" rel="noopener">Ver estrenos</a>
                            <a href="{{ route('peliculas.estrenos-tv') }}" target="_blank" rel="noopener">Ver pantalla TV</a>
                        </div>
                    </div>
                </section>
            </aside>
        </div>

        <div class="ue-barra">
            <span class="ue-barra__estado" id="estadoCambios" role="status">Sin cambios</span>
            <a href="{{ route('peliculas.index') }}" class="ue-boton">Cancelar</a>
            <button type="submit" class="ue-guardar" id="btnSubmitForm">Guardar cambios</button>
        </div>
    </form>
</div>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('movieUpdateForm');
            const toggle = document.getElementById('mostrar_en_estrenos');
            const fields = document.getElementById('estrenosFields');
            const input = document.getElementById('imagen_estreno');
            const urlInput = document.getElementById('imagen_estreno_url');
            const preview = document.getElementById('estrenoPreview');
            const empty = document.getElementById('estrenoPreviewEmpty');
            const dropZone = document.getElementById('estrenoDropZone');
            const removeCheckbox = document.getElementById('eliminar_imagen_estreno');
            const titleInput = document.getElementById('titulo');
            const durationInput = document.getElementById('duracion');
            const durationText = document.getElementById('duracionTexto');
            const formatInput = document.getElementById('formato');
            const categoryInput = document.getElementById('categoria_id');
            const viewTitle = document.getElementById('vistaTitulo');
            const viewData = document.getElementById('vistaDatos');
            const searchButton = document.getElementById('buscarPosterBtn');
            const searchFeedback = document.getElementById('posterSearchFeedback');
            const searchSuggestions = document.getElementById('posterSuggestions');
            const synopsisInput = document.getElementById('sinopsis');
            const synopsisButton = document.getElementById('obtenerSinopsisBtn');
            const synopsisFeedback = document.getElementById('sinopsisFeedback');
            const changesState = document.getElementById('estadoCambios');
            const saveButton = document.getElementById('btnSubmitForm');
            const posterSearchUrl = @json(route('peliculas.poster-suggestions'));
            const originalPoster = @json($posterActual);
            let hasChanges = false;
            let isSaving = false;

            const markChanged = () => {
                hasChanges = true;
                changesState.textContent = 'Cambios sin guardar';
                changesState.classList.add('is-pendiente');
            };

            const syncFields = () => {
                fields.hidden = !toggle.checked;
            };

            // Lo que se ve al lado siempre coincide con lo que se va a guardar
            const syncSummary = () => {
                const minutes = parseInt(durationInput.value, 10) || 0;
                const hours = Math.floor(minutes / 60);
                const readable = minutes
                    ? [hours ? hours + ' h' : '', minutes % 60 ? (minutes % 60) + ' min' : ''].filter(Boolean).join(' ')
                    : '';

                durationText.textContent = readable ? 'Equivale a ' + readable : '';
                viewTitle.textContent = titleInput.value.trim() || 'Sin título';
                viewData.textContent = [readable, formatInput.value, categoryInput.options[categoryInput.selectedIndex]?.text.trim()].filter(Boolean).join(' · ');
            };

            const showPreviewFromSrc = (src) => {
                preview.hidden = !src;
                empty.hidden = !!src;
                dropZone.classList.toggle('tiene-imagen', !!src);

                if (src) {
                    preview.src = src;
                } else {
                    preview.removeAttribute('src');
                }
            };

            const syncPreview = (file) => {
                if (!file) {
                    showPreviewFromSrc(urlInput.value.trim() || (removeCheckbox?.checked ? null : originalPoster));
                    return;
                }

                const reader = new FileReader();
                reader.onload = (event) => showPreviewFromSrc(event.target.result);
                reader.readAsDataURL(file);
            };

            const useNewPoster = () => {
                if (removeCheckbox) removeCheckbox.checked = false;
                toggle.checked = true;
                syncFields();
                markChanged();
            };

            const setFileToInput = (file) => {
                if (!(file instanceof File) || !file.type.startsWith('image/')) {
                    return false;
                }

                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                input.files = dataTransfer.files;
                urlInput.value = '';
                useNewPoster();
                syncPreview(file);
                return true;
            };

            const extractUrlFromHtml = (html) => {
                const match = html.match(/<img[^>]+src=["']([^"']+)["']/i);
                return match ? match[1] : '';
            };

            const setUrlPreview = (url) => {
                const cleanUrl = (url || '').trim();
                if (!cleanUrl) {
                    return false;
                }

                input.value = '';
                urlInput.value = cleanUrl;
                useNewPoster();
                showPreviewFromSrc(cleanUrl);
                return true;
            };

            const setFeedback = (element, message, tone = 'muted') => {
                element.textContent = message;
                element.className = 'ue-feedback is-' + tone;
                element.hidden = !message;
            };

            const setButtonBusy = (button, busy, text) => {
                button.disabled = busy;
                button.querySelector('span').textContent = text;
                button.querySelector('i').className = busy ? 'fas fa-spinner fa-spin' : button.dataset.icon;
            };

            const clearPosterSuggestions = () => {
                searchSuggestions.replaceChildren();
                searchSuggestions.hidden = true;
            };

            const fetchPosterSuggestions = async (query) => {
                const response = await fetch(`${posterSearchUrl}?q=${encodeURIComponent(query)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const payload = await response.json();

                if (!response.ok) {
                    throw new Error(payload.message || 'No se pudieron obtener sugerencias.');
                }

                return payload.data || [];
            };

            const findBestSynopsisCandidate = (items, query) => {
                const normalizedQuery = (query || '').trim().toLowerCase();
                return items.find((item) => (item.overview || '').trim() !== '' && (item.title || '').trim().toLowerCase() === normalizedQuery)
                    || items.find((item) => (item.overview || '').trim() !== '')
                    || null;
            };

            const applySynopsis = (value) => {
                synopsisInput.value = (value || '').trim();
                markChanged();
            };

            const renderPosterSuggestions = (items) => {
                if (!items.length) {
                    clearPosterSuggestions();
                    setFeedback(searchFeedback, 'No encontré pósteres para ese título. Prueba con otro nombre.', 'warning');
                    return;
                }

                searchSuggestions.replaceChildren(...items.map((item) => {
                    const button = document.createElement('button');
                    const image = document.createElement('img');
                    const label = document.createElement('span');

                    button.type = 'button';
                    button.className = 'ue-sugerencia';
                    button.title = item.title || '';
                    image.src = item.thumbnail || item.image;
                    image.alt = '';
                    image.loading = 'lazy';
                    label.textContent = item.title || 'Póster';
                    button.append(image, label);

                    button.addEventListener('click', () => {
                        searchSuggestions.querySelectorAll('.is-elegida').forEach((other) => other.classList.remove('is-elegida'));
                        button.classList.add('is-elegida');
                        setUrlPreview(item.image || '');
                        setFeedback(searchFeedback, 'Póster elegido. Se aplicará al guardar.', 'success');

                        // Nunca pisa una sinopsis que ya está escrita
                        if (!synopsisInput.value.trim() && (item.overview || '').trim()) {
                            applySynopsis(item.overview);
                            setFeedback(synopsisFeedback, 'Sinopsis tomada del póster elegido.', 'success');
                        }
                    });

                    return button;
                }));
                searchSuggestions.hidden = false;
                setFeedback(searchFeedback, items.length === 1 ? 'Encontré 1 póster. Púlsalo para elegirlo.' : `Encontré ${items.length} pósteres. Pulsa uno para elegirlo.`, 'success');
            };

            const searchPosters = async () => {
                const query = titleInput.value.trim();
                if (!query) {
                    clearPosterSuggestions();
                    setFeedback(searchFeedback, 'Primero escribe el título de la película.', 'warning');
                    titleInput.focus();
                    return;
                }

                setButtonBusy(searchButton, true, 'Buscando…');
                clearPosterSuggestions();
                setFeedback(searchFeedback, '');

                try {
                    renderPosterSuggestions(await fetchPosterSuggestions(query));
                } catch (error) {
                    setFeedback(searchFeedback, error.message || 'No se pudo conectar con TMDb.', 'danger');
                } finally {
                    setButtonBusy(searchButton, false, 'Buscar póster por título');
                }
            };

            const fetchSynopsis = async () => {
                const query = titleInput.value.trim();
                if (!query) {
                    setFeedback(synopsisFeedback, 'Primero escribe el título de la película.', 'warning');
                    titleInput.focus();
                    return;
                }

                setButtonBusy(synopsisButton, true, 'Buscando…');
                setFeedback(synopsisFeedback, '');

                try {
                    const candidate = findBestSynopsisCandidate(await fetchPosterSuggestions(query), query);

                    if (!candidate) {
                        setFeedback(synopsisFeedback, 'TMDb no tiene una sinopsis en español para este título.', 'warning');
                        return;
                    }

                    if (synopsisInput.value.trim() && !window.confirm('¿Reemplazar la sinopsis que ya está escrita?')) {
                        return;
                    }

                    applySynopsis(candidate.overview);
                    setFeedback(synopsisFeedback, 'Sinopsis encontrada. Revísala antes de guardar.', 'success');
                } catch (error) {
                    setFeedback(synopsisFeedback, error.message || 'No se pudo obtener la sinopsis.', 'danger');
                } finally {
                    setButtonBusy(synopsisButton, false, 'Buscar en TMDb');
                }
            };

            [searchButton, synopsisButton].forEach((button) => {
                button.dataset.icon = button.querySelector('i').className;
            });

            toggle.addEventListener('change', syncFields);

            input.addEventListener('change', function () {
                if (this.files?.length) {
                    urlInput.value = '';
                    useNewPoster();
                }
                syncPreview(this.files?.[0] || null);
            });

            urlInput.addEventListener('input', function () {
                const value = this.value.trim();
                syncPreview(input.files?.[0] || null);

                if (value && removeCheckbox) {
                    removeCheckbox.checked = false;
                }
            });

            preview.addEventListener('error', () => showPreviewFromSrc(null));

            dropZone.addEventListener('click', () => input.click());
            dropZone.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    input.click();
                }
            });

            ['dragenter', 'dragover'].forEach((eventName) => {
                dropZone.addEventListener(eventName, (event) => {
                    event.preventDefault();
                    dropZone.classList.add('is-encima');
                });
            });

            ['dragleave', 'dragend', 'drop'].forEach((eventName) => {
                dropZone.addEventListener(eventName, (event) => {
                    event.preventDefault();
                    dropZone.classList.remove('is-encima');
                });
            });

            dropZone.addEventListener('drop', (event) => {
                const imageFile = Array.from(event.dataTransfer?.files || []).find((file) => file.type.startsWith('image/'));
                if (imageFile && setFileToInput(imageFile)) {
                    return;
                }

                const html = event.dataTransfer?.getData('text/html') || '';
                setUrlPreview(event.dataTransfer?.getData('text/uri-list') || event.dataTransfer?.getData('text/plain') || extractUrlFromHtml(html));
            });

            // Pegar funciona en toda la pantalla, salvo mientras se escribe en un campo
            document.addEventListener('paste', (event) => {
                const target = event.target;
                if (target !== dropZone && target?.matches?.('input, textarea, select')) {
                    return;
                }

                const imageFile = Array.from(event.clipboardData?.items || []).find((item) => item.type.startsWith('image/'))?.getAsFile();
                if (imageFile && setFileToInput(imageFile)) {
                    event.preventDefault();
                    return;
                }

                const pastedText = (event.clipboardData?.getData('text/plain') || '').trim();
                if (/^https?:\/\//i.test(pastedText)) {
                    event.preventDefault();
                    setUrlPreview(pastedText);
                }
            });

            searchButton.addEventListener('click', searchPosters);
            synopsisButton.addEventListener('click', fetchSynopsis);

            titleInput.addEventListener('input', () => {
                setFeedback(searchFeedback, '');
                setFeedback(synopsisFeedback, '');
                clearPosterSuggestions();
            });

            [titleInput, durationInput, formatInput, categoryInput].forEach((field) => field.addEventListener('input', syncSummary));
            form.addEventListener('input', markChanged);
            form.addEventListener('change', markChanged);

            removeCheckbox?.addEventListener('change', function () {
                if (this.checked) {
                    input.value = '';
                    urlInput.value = '';
                }
                syncPreview(null);
            });

            syncFields();
            syncSummary();
            syncPreview(null);

            // Avisa antes de salir sin guardar
            window.addEventListener('beforeunload', (event) => {
                if (hasChanges && !isSaving) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            form.addEventListener('submit', () => {
                isSaving = true;
                saveButton.disabled = true;
                saveButton.textContent = 'Guardando…';
            });
        });
    </script>
@stop

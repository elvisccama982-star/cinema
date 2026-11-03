@extends('layouts.admin')

@section('title', 'Editar película')

@section('content_header')

@stop

@section('content')
<style>
    /* Tipografía y Encabezado */
    .uc-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
    .uc-kicker { display: inline-flex; align-items: center; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #3b82f6; margin-bottom: 0.5rem; }
    .uc-title { font-size: 1.75rem; font-weight: 800; letter-spacing: -0.02em; color: var(--hp-ink); }
    .uc-subtitle { color: var(--hp-muted); font-size: 0.95rem; }
    .uc-back-btn { border-radius: 10px; font-weight: 600; border: 1px solid var(--hp-border); color: var(--hp-muted); background: var(--hp-surface); transition: all 0.2s; }
    .uc-back-btn:hover { background: var(--hp-surface-2); color: var(--hp-ink); border-color: var(--hp-border); }

    /* Layout principal */
    .uc-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(360px, 1fr); gap: 1.5rem; align-items: start; }
    .uc-stack { display: grid; gap: 1.5rem; }
    .sticky-column { position: sticky; top: 1.5rem; }

    /* Tarjetas base */
    .uc-card { border: none; border-radius: 16px; background: var(--hp-surface); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -2px rgba(0,0,0,0.025); overflow: hidden; border: 1px solid var(--hp-border); }
    .uc-card-head { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--hp-border); display: flex; justify-content: space-between; align-items: center; background: var(--hp-surface); }
    .uc-card-title { margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--hp-ink); display: flex; align-items: center; gap: 0.5rem; }
    .uc-card-subtitle { margin: 0.25rem 0 0; font-size: 0.85rem; color: var(--hp-muted); }
    .uc-card-body { padding: 1.5rem; }

    /* Formulario de datos */
    .form-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 1.25rem; }
    .form-col-12 { grid-column: span 12; }
    .form-col-6 { grid-column: span 6; }
    .form-col-4 { grid-column: span 4; }
    .form-col-3 { grid-column: span 3; }
    
    .u-label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--hp-muted); margin-bottom: 0.5rem; }
    .u-control { min-height: 46px; border-radius: 10px; border: 1px solid var(--hp-border); background-color: var(--hp-surface-2); font-size: 0.95rem; color: var(--hp-ink); transition: all 0.2s; box-shadow: none; }
    .u-control:focus { background-color: var(--hp-surface); border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.15); }
    textarea.u-control { min-height: auto; padding: 0.75rem; }
    .u-help { margin-top: 0.35rem; font-size: 0.75rem; color: var(--hp-muted); }

    /* Toggle Switch Personalizado */
    .custom-switch-lg { padding-left: 3rem; margin-bottom: 1rem; }
    .custom-switch-lg .custom-control-label::before { top: -0.1rem; left: -3rem; width: 2.5rem; height: 1.35rem; border-radius: 2rem; border-color: var(--hp-border); background-color: var(--hp-surface-2); }
    .custom-switch-lg .custom-control-label::after { top: 0.08rem; left: -2.8rem; width: 1rem; height: 1rem; border-radius: 50%; }
    .custom-switch-lg .custom-control-input:checked ~ .custom-control-label::before { background-color: #3b82f6; border-color: #3b82f6; }
    .custom-switch-lg .custom-control-input:checked ~ .custom-control-label::after { transform: translateX(1.15rem); }
    .custom-switch-lg .custom-control-label { font-weight: 700; color: var(--hp-ink); cursor: pointer; user-select: none; font-size: 1.05rem; }

    /* Botones y Acciones */
    .btn-action { display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 600; font-size: 0.85rem; padding: 0.5rem 1rem; border-radius: 8px; transition: all 0.2s; }
    .btn-tmdb { background: #f0f9ff; color: var(--hp-info); border: 1px solid #bae6fd; }
    .btn-tmdb:hover { background: var(--hp-info-soft); color: #075985; border-color: #7dd3fc; }
    
    .btn-save { min-height: 48px; border-radius: 12px; padding: 0 1.5rem; font-weight: 700; font-size: 0.95rem; display: inline-flex; align-items: center; gap: 0.5rem; background: #10b981; border: none; color: white; box-shadow: 0 4px 6px -1px rgba(16,185,129,0.3); width: 100%; justify-content: center; }
    .btn-save:hover { background: #059669; transform: translateY(-1px); box-shadow: 0 6px 8px -1px rgba(16,185,129,0.4); color: white; }

    /* Dropzone (Poster) */
    .poster-dropzone {
        border: 2px dashed var(--hp-border); border-radius: 16px; background: var(--hp-surface-2); overflow: hidden;
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        min-height: 460px; transition: all 0.2s ease; position: relative; cursor: pointer;
    }
    .poster-dropzone:hover, .poster-dropzone.border-success { border-color: #3b82f6; background: var(--hp-info-soft); }
    .poster-dropzone img { width: 100%; height: 100%; object-fit: cover; position: absolute; top: 0; left: 0; z-index: 10; border-radius: 14px; }
    .poster-dropzone .empty-state { z-index: 5; text-align: center; padding: 2rem; color: var(--hp-muted); }
    .poster-dropzone .empty-state i { color: var(--hp-muted); margin-bottom: 1rem; transition: transform 0.3s; }
    .poster-dropzone:hover .empty-state i { transform: scale(1.1); color: #3b82f6; }
    
    /* Sugerencias TMDb */
    .poster-suggestion-card { transition: all 0.2s; background: var(--hp-surface); }
    .poster-suggestion-card:hover { transform: translateY(-3px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); border-color: #3b82f6 !important; }
    
    /* Badges */
    .status-badge { display: inline-block; padding: 0.35rem 0.75rem; border-radius: 20px; font-size: 0.8rem; font-weight: 700; background: var(--hp-surface-2); color: var(--hp-muted); }
    .status-badge.active { background: var(--hp-success-soft); color: var(--hp-success); }

    /* Responsive */
    @media (max-width: 1024px) { 
        .uc-grid { grid-template-columns: 1fr; } 
        .sticky-column { position: static; } 
        .form-col-6, .form-col-4, .form-col-3 { grid-column: span 12; }
        .poster-dropzone { min-height: 500px; }
    }
    @media (min-width: 769px) and (max-width: 1024px) {
        .form-col-6 { grid-column: span 6; }
        .form-col-4 { grid-column: span 4; }
        .form-col-3 { grid-column: span 3; }
    }
</style>

<div class="container-fluid px-0">
    <form action="{{ route('peliculas.update', $pelicula) }}" method="POST" enctype="multipart/form-data" id="movieUpdateForm">
        @csrf
        @method('PUT')

        <div class="uc-grid">
            
            <!-- COLUMNA IZQUIERDA: Formularios -->
            <div class="uc-stack">
                
                <!-- Tarjeta 1: Ficha Técnica -->
                <div class="uc-card shadow-sm">
                    <div class="uc-card-head">
                        <div>
                            <h3 class="uc-card-title"><i class="fas fa-info-circle text-primary"></i> Ficha Técnica</h3>
                            <p class="uc-card-subtitle">Datos generales de la película y clasificación.</p>
                        </div>
                    </div>
                    
                    <div class="uc-card-body">
                        <div class="form-grid">
                            
                            <div class="form-col-6">
                                <label for="titulo" class="u-label">Título de la película</label>
                                <input type="text" class="form-control u-control @error('titulo') is-invalid @enderror" id="titulo" name="titulo" value="{{ old('titulo', $pelicula->titulo) }}" required>
                                @error('titulo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-col-3">
                                <label for="duracion" class="u-label">Duración (min)</label>
                                <input type="number" min="1" class="form-control u-control @error('duracion') is-invalid @enderror" id="duracion" name="duracion" value="{{ old('duracion', $pelicula->duracion) }}" required>
                                @error('duracion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-col-3">
                                <label for="orden_estreno" class="u-label">Orden (Estrenos)</label>
                                <input type="number" min="1" max="999" class="form-control u-control @error('orden_estreno') is-invalid @enderror" id="orden_estreno" name="orden_estreno" value="{{ old('orden_estreno', $pelicula->orden_estreno) }}" placeholder="1">
                                @error('orden_estreno')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-col-6">
                                <label for="formato" class="u-label">Formato</label>
                                <input type="text" class="form-control u-control @error('formato') is-invalid @enderror" id="formato" name="formato" value="{{ old('formato', $pelicula->formato) }}" placeholder="Ej. 2D Dob, 3D Sub" required>
                                @error('formato')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="form-col-6">
                                <label for="categoria_id" class="u-label">Categoría</label>
                                <select id="categoria_id" name="categoria_id" class="form-control u-control @error('categoria_id') is-invalid @enderror" required>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}" {{ (string) old('categoria_id', $pelicula->categoria_id) === (string) $categoria->id ? 'selected' : '' }}>
                                            {{ $categoria->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('categoria_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>


                            <div class="form-col-12 mt-2">
                                <div class="d-flex justify-content-between align-items-end mb-2">
                                    <label for="sinopsis" class="u-label mb-0">Sinopsis</label>
                                    <button type="button" class="btn btn-action btn-tmdb" id="obtenerSinopsisBtn">
                                        <i class="fas fa-magic"></i> Autocompletar con TMDb
                                    </button>
                                </div>
                                <textarea id="sinopsis" name="sinopsis" rows="5" class="form-control u-control @error('sinopsis') is-invalid @enderror" placeholder="Escribe la sinopsis o presiona el botón para buscarla automáticamente basándose en el título...">{{ old('sinopsis', $pelicula->sinopsis) }}</textarea>
                                @error('sinopsis')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div id="sinopsisFeedback" class="small text-muted mt-2 d-none"></div>
                            </div>
                            
                        </div>
                    </div>
                </div>

                <!-- Tarjeta 2: Configuración de Estrenos -->
                <div class="uc-card shadow-sm">
                    <div class="uc-card-head" style="background: var(--hp-surface-2);">
                        <div>
                            <h3 class="uc-card-title"><i class="fas fa-ticket-alt text-success"></i> Panel de Estrenos y Cartelera</h3>
                            <p class="uc-card-subtitle">Administra cómo se ve esta película de cara al público.</p>
                        </div>
                        <div>
                            <span class="status-badge {{ $pelicula->mostrar_en_estrenos ? 'active' : '' }}">
                                {{ $pelicula->mostrar_en_estrenos ? 'Activo en TV/Web' : 'Oculto' }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="uc-card-body">
                        <div class="custom-control custom-switch custom-switch-lg">
                            <input type="checkbox" class="custom-control-input" id="mostrar_en_estrenos" name="mostrar_en_estrenos" value="1" {{ old('mostrar_en_estrenos', $pelicula->mostrar_en_estrenos) ? 'checked' : '' }}>
                            <label class="custom-control-label" for="mostrar_en_estrenos">Mostrar película en la vista de estrenos</label>
                            <p class="u-help ml-2 mt-1">Activar esto permite que la película aparezca en las pantallas de clientes y en la web pública.</p>
                        </div>

                        <!-- Opciones dinámicas de póster -->
                        <div id="estrenosFields" class="{{ old('mostrar_en_estrenos', $pelicula->mostrar_en_estrenos) ? '' : 'd-none' }} mt-4 pt-3 border-top">
                            <div class="row">
                                <div class="col-md-7">
                                    <label for="imagen_estreno" class="u-label">Subir archivo de imagen (Póster)</label>
                                    <input type="file" class="form-control u-control p-2 @error('imagen_estreno') is-invalid @enderror" id="imagen_estreno" name="imagen_estreno" accept="image/png,image/jpeg,image/jpg,image/webp">
                                    @error('imagen_estreno')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

                                    <div class="mt-4">
                                        <label for="imagen_estreno_url" class="u-label">O importar desde un enlace (URL)</label>
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text bg-light border-right-0"><i class="fas fa-link text-muted"></i></span>
                                            </div>
                                            <input type="url" class="form-control u-control border-left-0 pl-0 @error('imagen_estreno_url') is-invalid @enderror" id="imagen_estreno_url" name="imagen_estreno_url" value="{{ old('imagen_estreno_url') }}" placeholder="https://ejemplo.com/poster.jpg">
                                        </div>
                                        <p class="u-help">Acepta enlace directo de imagen o la URL de una página para intentar extraerla.</p>
                                        @error('imagen_estreno_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    
                                    @if ($pelicula->imagen_estreno)
                                        <div class="custom-control custom-checkbox mt-4 p-3 bg-light rounded border">
                                            <input type="checkbox" class="custom-control-input" id="eliminar_imagen_estreno" name="eliminar_imagen_estreno" value="1">
                                            <label class="custom-control-label text-danger font-weight-bold" for="eliminar_imagen_estreno">Eliminar imagen actual del servidor</label>
                                        </div>
                                    @endif
                                </div>
                                
                                <div class="col-md-5 mt-4 mt-md-0 border-left pl-md-4">
                                    <label class="u-label">Buscador Inteligente</label>
                                    <p class="text-muted small mb-3">Deja que system busque el póster oficial por ti basándose en el título de la película.</p>
                                    <button type="button" class="btn btn-action btn-tmdb w-100 justify-content-center py-2" id="buscarPosterBtn" style="font-size: 0.95rem;">
                                        <i class="fas fa-search"></i> Buscar póster 
                                    </button>
                                    <div id="posterSearchFeedback" class="small text-muted mt-2 d-none text-center"></div>
                                </div>
                            </div>

                            <!-- Contenedor de Sugerencias -->
                            <div id="posterSuggestions" class="row mt-4 d-none"></div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- COLUMNA DERECHA: Vista Previa y Guardar -->
            <div class="sticky-column">
                <div class="uc-card shadow-sm mb-4">
                    <div class="uc-card-head">
                        <div>
                            <h3 class="uc-card-title"><i class="fas fa-eye text-primary"></i> Vista Previa</h3>
                        </div>
                    </div>
                    <div class="uc-card-body p-3">
                        <div id="estrenoDropZone" class="poster-dropzone" tabindex="0">
                            <!-- Imagen de previsualización -->
                            <img
                                src="{{ old('imagen_estreno') ? '' : ($pelicula->imagen_estreno_url ?? '') }}"
                                id="estrenoPreview"
                                alt="Poster Preview"
                                class="{{ $pelicula->imagen_estreno_url ? '' : 'd-none' }}"
                            >
                            <!-- Estado vacío -->
                            <div id="estrenoPreviewEmpty" class="empty-state {{ $pelicula->imagen_estreno_url ? 'd-none' : '' }}">
                                <i class="fas fa-cloud-upload-alt fa-3x"></i>
                                <h5 class="font-weight-bold text-dark mb-1">Arrastra el póster aquí</h5>
                                <p class="small mb-0">Puedes pegar (Ctrl+V) una imagen copiada, arrastrar un archivo, o soltar un enlace.</p>
                            </div>
                        </div>

                        <div class="bg-light rounded p-3 mt-3 small">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Ruta Clientes:</span>
                                <strong class="text-dark">/estrenos</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Ruta Pantalla TV:</span>
                                <strong class="text-dark">/estrenos-tv</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botón de Guardar -->
                <button type="submit" class="btn btn-save" id="btnSubmitForm">
                    <i class="fas fa-save fa-lg"></i> Guardar todos los cambios
                </button>
            </div>

        </div>
    </form>
</div>
@stop

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Referencias del DOM originales
            const toggle = document.getElementById('mostrar_en_estrenos');
            const fields = document.getElementById('estrenosFields');
            const input = document.getElementById('imagen_estreno');
            const urlInput = document.getElementById('imagen_estreno_url');
            const preview = document.getElementById('estrenoPreview');
            const empty = document.getElementById('estrenoPreviewEmpty');
            const dropZone = document.getElementById('estrenoDropZone');
            const removeCheckbox = document.getElementById('eliminar_imagen_estreno');
            const titleInput = document.getElementById('titulo');
            const searchButton = document.getElementById('buscarPosterBtn');
            const searchFeedback = document.getElementById('posterSearchFeedback');
            const searchSuggestions = document.getElementById('posterSuggestions');
            const synopsisInput = document.getElementById('sinopsis');
            const synopsisButton = document.getElementById('obtenerSinopsisBtn');
            const synopsisFeedback = document.getElementById('sinopsisFeedback');
            const posterSearchUrl = @json(route('peliculas.poster-suggestions'));

            // Funciones originales
            const syncFields = () => {
                fields.classList.toggle('d-none', !toggle.checked);
            };

            const showPreviewFromSrc = (src) => {
                if (!src) {
                    preview.classList.add('d-none');
                    preview.removeAttribute('src');
                    empty.classList.remove('d-none');
                    return;
                }

                preview.src = src;
                preview.classList.remove('d-none');
                empty.classList.add('d-none');
                if (removeCheckbox) {
                    removeCheckbox.checked = false;
                }
            };

            const syncPreview = (file) => {
                if (!file) {
                    if (!preview.getAttribute('src')) {
                        showPreviewFromSrc(null);
                    }
                    return;
                }

                const reader = new FileReader();
                reader.onload = (event) => {
                    showPreviewFromSrc(event.target.result);
                };
                reader.readAsDataURL(file);
            };

            const setFileToInput = (file) => {
                if (!(file instanceof File) || !file.type.startsWith('image/')) {
                    return false;
                }

                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                input.files = dataTransfer.files;
                urlInput.value = '';
                toggle.checked = true;
                syncFields();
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
                toggle.checked = true;
                syncFields();
                showPreviewFromSrc(cleanUrl);
                return true;
            };

            const highlightDropZone = (active) => {
                if (!dropZone) return;
                dropZone.classList.toggle('border-success', active);
            };

            const setSearchFeedback = (message, tone = 'muted') => {
                if (!searchFeedback) return;
                searchFeedback.textContent = message;
                searchFeedback.className = `small mt-2 text-${tone}`;
                searchFeedback.classList.toggle('d-none', !message);
            };

            const setSynopsisFeedback = (message, tone = 'muted') => {
                if (!synopsisFeedback) return;
                synopsisFeedback.textContent = message;
                synopsisFeedback.className = `small mt-2 text-${tone}`;
                synopsisFeedback.classList.toggle('d-none', !message);
            };

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            const clearPosterSuggestions = () => {
                if (!searchSuggestions) return;
                searchSuggestions.innerHTML = '';
                searchSuggestions.classList.add('d-none');
            };

            const fetchPosterSuggestions = async (query) => {
                const response = await fetch(`${posterSearchUrl}?q=${encodeURIComponent(query)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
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
                if (!synopsisInput) return;
                synopsisInput.value = (value || '').trim();
                synopsisInput.dispatchEvent(new Event('input', { bubbles: true }));
            };

            const renderPosterSuggestions = (items) => {
                if (!searchSuggestions) return;

                if (!items.length) {
                    clearPosterSuggestions();
                    setSearchFeedback('No encontré pósters para ese título. Prueba con otro nombre.', 'warning');
                    return;
                }

                // Diseño mejorado de las sugerencias
                searchSuggestions.innerHTML = items.map((item) => `
                    <div class="col-sm-6 col-md-4 mb-3">
                        <button
                            type="button"
                            class="btn btn-light border w-100 text-left h-100 p-0 poster-suggestion-card rounded-lg overflow-hidden"
                            data-image="${escapeHtml(item.image)}"
                            data-overview="${escapeHtml(item.overview || '')}"
                        >
                            <img src="${escapeHtml(item.thumbnail || item.image)}" alt="${escapeHtml(item.title)}" class="w-100 bg-secondary" style="height:200px;object-fit:cover;">
                            <div class="p-2">
                                <div class="font-weight-bold text-dark small text-truncate" title="${escapeHtml(item.title)}">${escapeHtml(item.title)}</div>
                                <div class="text-muted" style="font-size:0.7rem;">Fuente: ${escapeHtml(item.source || 'Web')}</div>
                            </div>
                        </button>
                    </div>
                `).join('');
                searchSuggestions.classList.remove('d-none');
                setSearchFeedback(`${items.length} póster(s) encontrados. Haz clic en uno para seleccionarlo.`, 'success');

                searchSuggestions.querySelectorAll('.poster-suggestion-card').forEach((button) => {
                    button.addEventListener('click', function () {
                        setUrlPreview(this.dataset.image || '');
                        if ((this.dataset.overview || '').trim() !== '') {
                            applySynopsis(this.dataset.overview);
                            setSynopsisFeedback('Sinopsis actualizada desde la sugerencia.', 'success');
                        }
                        setSearchFeedback('Póster seleccionado exitosamente.', 'success');
                    });
                });
            };

            const searchPosters = async () => {
                const query = titleInput?.value?.trim() || '';
                if (!query) {
                    clearPosterSuggestions();
                    setSearchFeedback('Escribe el título de la película arriba primero.', 'warning');
                    titleInput?.focus();
                    return;
                }

                searchButton.disabled = true;
                searchButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Buscando...';
                clearPosterSuggestions();
                setSearchFeedback(`Buscando en TMDb...`, 'muted');

                try {
                    renderPosterSuggestions(await fetchPosterSuggestions(query));
                } catch (error) {
                    clearPosterSuggestions();
                    setSearchFeedback(error.message || 'Error al conectar con TMDb.', 'danger');
                } finally {
                    searchButton.disabled = false;
                    searchButton.innerHTML = '<i class="fas fa-search"></i> Buscar póster en TMDb';
                }
            };

            const fetchSynopsis = async () => {
                const query = titleInput?.value?.trim() || '';
                if (!query) {
                    setSynopsisFeedback('Escribe el título de la película arriba primero.', 'warning');
                    titleInput?.focus();
                    return;
                }

                synopsisButton.disabled = true;
                synopsisButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                setSynopsisFeedback(`Buscando sinopsis...`, 'muted');

                try {
                    const items = await fetchPosterSuggestions(query);
                    const candidate = findBestSynopsisCandidate(items, query);

                    if (!candidate || !(candidate.overview || '').trim()) {
                        setSynopsisFeedback('TMDb no devolvió una sinopsis en español para este título.', 'warning');
                        return;
                    }

                    applySynopsis(candidate.overview);
                    setSynopsisFeedback(`¡Sinopsis autocompletada con éxito!`, 'success');
                } catch (error) {
                    setSynopsisFeedback(error.message || 'Error al obtener la sinopsis.', 'danger');
                } finally {
                    synopsisButton.disabled = false;
                    synopsisButton.innerHTML = '<i class="fas fa-magic"></i> Autocompletar con TMDb';
                }
            };

            // Event Listeners Originales
            toggle.addEventListener('change', syncFields);
            
            input.addEventListener('change', function () {
                syncPreview(this.files?.[0] || null);
            });

            urlInput.addEventListener('input', function () {
                const value = this.value.trim();
                if (!value || (!/\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i.test(value) && !value.startsWith('data:image/'))) {
                    if (!input.files?.length && !preview.getAttribute('src')) {
                        preview.classList.add('d-none');
                        empty.classList.remove('d-none');
                    }
                    return;
                }

                preview.src = value;
                preview.classList.remove('d-none');
                empty.classList.add('d-none');
                if (removeCheckbox) {
                    removeCheckbox.checked = false;
                }
            });

            ['dragenter', 'dragover'].forEach((eventName) => {
                dropZone?.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    highlightDropZone(true);
                });
            });

            ['dragleave', 'dragend', 'drop'].forEach((eventName) => {
                dropZone?.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    highlightDropZone(false);
                });
            });

            dropZone?.addEventListener('drop', function (event) {
                const files = Array.from(event.dataTransfer?.files || []);
                const imageFile = files.find((file) => file.type.startsWith('image/'));
                if (imageFile && setFileToInput(imageFile)) {
                    return;
                }

                const html = event.dataTransfer?.getData('text/html') || '';
                const uri = event.dataTransfer?.getData('text/uri-list') || event.dataTransfer?.getData('text/plain') || extractUrlFromHtml(html);
                setUrlPreview(uri);
            });

            dropZone?.addEventListener('paste', function (event) {
                const items = Array.from(event.clipboardData?.items || []);
                const imageItem = items.find((item) => item.type.startsWith('image/'));
                const imageFile = imageItem?.getAsFile();

                if (imageFile && setFileToInput(imageFile)) {
                    event.preventDefault();
                    return;
                }

                const pastedText = event.clipboardData?.getData('text/plain') || '';
                if (pastedText) {
                    event.preventDefault();
                    setUrlPreview(pastedText);
                }
            });

            searchButton?.addEventListener('click', searchPosters);
            synopsisButton?.addEventListener('click', fetchSynopsis);

            titleInput?.addEventListener('input', function () {
                setSearchFeedback('', 'muted');
                setSynopsisFeedback('', 'muted');
                clearPosterSuggestions();
            });

            removeCheckbox?.addEventListener('change', function () {
                if (!this.checked) return;
                showPreviewFromSrc(null);
            });

            syncFields();

            document.getElementById('movieUpdateForm').addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({
                    title: '¿Guardar cambios?',
                    text: 'Se actualizará la ficha de la película y su configuración de cartelera.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#10b981',
                    cancelButtonColor: '#94a3b8',
                    confirmButtonText: 'Sí, guardar',
                    cancelButtonText: 'Revisar de nuevo',
                    customClass: {
                        confirmButton: 'px-4 py-2 rounded-lg font-weight-bold',
                        cancelButton: 'px-4 py-2 rounded-lg font-weight-bold'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.submit();
                    }
                });
            });
        });
    </script>
@stop

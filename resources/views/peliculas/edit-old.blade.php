@extends('layouts.admin')

@section('title', 'Editar película')

@section('content_header')
<div class="dash-header">
    <div class="dash-header-text">
        <h1><i class="fas fa-edit mr-2" style="color: #2ecc71;"></i> Editar película</h1>
        <p>Actualiza la ficha técnica, sinopsis y controla la visibilidad en vitrina.</p>
    </div>
    <div class="dash-header-actions">
        <a href="{{ route('peliculas.index') }}" class="btn-dash-outline">
            <i class="fas fa-arrow-left"></i> Volver al listado
        </a>
    </div>
</div>
@stop

@section('content')
<style>
/* ── Variables Dashboard ── */
:root {
    --bg-body: #f4f6f9;
    --card-bg: #ffffff;
    --border-color: #e5e7eb;
    --text-main: #374151;
    --text-muted: #6b7280;
    --primary: #2ecc71; /* Verde vibrante similar a la imagen */
    --primary-hover: #27ae60;
    --danger: #ef4444;
}

body, .content-wrapper { background-color: var(--bg-body) !important; }

/* ── Encabezado ── */
.dash-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0 20px 0;
}
.dash-header h1 { font-size: 22px; font-weight: 700; color: #1f2937; margin: 0; }
.dash-header p { font-size: 13px; color: var(--text-muted); margin: 4px 0 0 0; }

/* ── Layout Grid ── */
.dash-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 360px;
    gap: 20px;
    align-items: start;
}
@media (max-width: 992px) {
    .dash-layout { grid-template-columns: 1fr; }
}

/* ── Tarjetas (Cards estilo Dashboard) ── */
.dash-card {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    margin-bottom: 20px;
    overflow: hidden;
}
.dash-card-header {
    padding: 16px 20px;
    border-bottom: 1px solid var(--border-color);
    background: #fafafa;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 15px;
    font-weight: 700;
    color: #1f2937;
}
.dash-card-body { padding: 20px; }

/* ── Formularios e Inputs ── */
.dash-form-group { margin-bottom: 16px; }
.dash-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-main);
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.dash-input {
    width: 100%;
    height: 42px;
    padding: 8px 14px;
    font-size: 14px;
    color: var(--text-main);
    background-color: #fff;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    transition: all 0.2s;
}
.dash-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(46, 204, 113, 0.15);
    outline: none;
}
textarea.dash-input { height: 100px; resize: vertical; padding-top: 10px; }
.dash-input.is-invalid { border-color: var(--danger); }

/* Fila de columnas (como el buscador de la imagen) */
.dash-row { display: grid; gap: 16px; }
.dash-row.c2 { grid-template-columns: 1fr 1fr; }
.dash-row.c3 { grid-template-columns: 1fr 1fr 1fr; }

/* ── Botones ── */
.btn-dash-primary {
    background-color: var(--primary);
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 0 20px;
    height: 42px;
    font-size: 14px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: background 0.2s;
}
.btn-dash-primary:hover { background-color: var(--primary-hover); color: #fff; }

.btn-dash-outline {
    background-color: #fff;
    color: var(--text-main);
    border: 1px solid #d1d5db;
    border-radius: 6px;
    padding: 0 16px;
    height: 42px;
    font-size: 14px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-dash-outline:hover { background-color: #f9fafb; color: var(--text-main); text-decoration: none; }

/* Botón pequeño con icono (como las acciones de tabla de la imagen) */
.btn-dash-icon {
    background-color: #e0f2fe;
    color: #0284c7;
    border: none;
    border-radius: 6px;
    height: 32px;
    padding: 0 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-dash-icon:hover { background-color: #bae6fd; }

/* ── Switch Toggle (Como el de "Solo duplicados") ── */
.dash-switch-wrapper {
    display: flex;
    align-items: center;
    gap: 10px;
}
.dash-switch { position: relative; width: 44px; height: 24px; }
.dash-switch input { opacity: 0; width: 0; height: 0; }
.dash-slider {
    position: absolute; cursor: pointer; inset: 0;
    background-color: #cbd5e1; border-radius: 34px; transition: .3s;
}
.dash-slider:before {
    position: absolute; content: ""; height: 18px; width: 18px;
    left: 3px; bottom: 3px; background-color: white;
    border-radius: 50%; transition: .3s;
}
input:checked + .dash-slider { background-color: var(--primary); }
input:checked + .dash-slider:before { transform: translateX(20px); }

/* ── Zona de Drop para Póster ── */
.dash-dropzone {
    width: 100%;
    height: 380px;
    border: 2px dashed #cbd5e1;
    border-radius: 8px;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.2s;
}
.dash-dropzone:hover, .dash-dropzone.drag-over { border-color: var(--primary); background: #f0fdf4; }
.dash-dropzone img { width: 100%; height: 100%; object-fit: cover; }
.dropzone-placeholder { text-align: center; padding: 20px; color: var(--text-muted); }
.dropzone-placeholder i { font-size: 36px; margin-bottom: 12px; color: #94a3b8; }
.dropzone-placeholder p { font-size: 13px; margin: 0; }

/* ── Sugerencias de TMDb ── */
.dash-suggestions {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-top: 15px;
}
.dash-sug-card {
    border: 1px solid var(--border-color);
    border-radius: 6px;
    overflow: hidden;
    cursor: pointer;
    transition: all 0.2s;
}
.dash-sug-card:hover { border-color: var(--primary); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); transform: translateY(-2px); }
.dash-sug-card img { width: 100%; height: 140px; object-fit: cover; }
.dash-sug-info { padding: 8px; text-align: center; font-size: 11px; font-weight: 600; color: var(--text-main); }

/* Errores y Feedback */
.invalid-feedback { font-size: 12px; color: var(--danger); margin-top: 4px; display: block; }
.dash-feedback { font-size: 12px; padding: 8px 12px; border-radius: 6px; margin-top: 10px; background: #f1f5f9; color: var(--text-muted); border: 1px solid var(--border-color); }
</style>

<form action="{{ route('peliculas.update', $pelicula) }}" method="POST" enctype="multipart/form-data" id="movieUpdateForm">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:15px; margin-bottom:20px; color:#dc2626; font-size:14px;">
            <i class="fas fa-exclamation-triangle mr-2"></i> Hay errores en el formulario. Por favor, revísalos antes de guardar.
        </div>
    @endif

    <div class="dash-layout">
        
        {{-- COLUMNA IZQUIERDA: Formulario Principal --}}
        <div>
            {{-- TARJETA: Información General --}}
            <div class="dash-card">
                <div class="dash-card-header">
                    <i class="fas fa-film text-gray-500"></i> Información General
                </div>
                <div class="dash-card-body">
                    <div class="dash-form-group">
                        <label class="dash-label">Título de la película</label>
                        <input type="text" id="titulo" name="titulo" class="dash-input @error('titulo') is-invalid @enderror"
                               value="{{ old('titulo', $pelicula->titulo) }}" required placeholder="Ej. Avengers: Endgame">
                        @error('titulo')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="dash-row c3">
                        <div class="dash-form-group">
                            <label class="dash-label">Duración (Min)</label>
                            <input type="number" id="duracion" name="duracion" min="1" class="dash-input @error('duracion') is-invalid @enderror"
                                   value="{{ old('duracion', $pelicula->duracion) }}" required>
                            @error('duracion')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="dash-form-group">
                            <label class="dash-label">Formato</label>
                            <input type="text" id="formato" name="formato" class="dash-input @error('formato') is-invalid @enderror"
                                   value="{{ old('formato', $pelicula->formato) }}" required placeholder="2D, 3D, DBOX">
                            @error('formato')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="dash-form-group">
                            <label class="dash-label">Categoría</label>
                            <select id="categoria_id" name="categoria_id" class="dash-input" required>
                                @foreach ($categorias as $categoria)
                                    <option value="{{ $categoria->id }}" {{ old('categoria_id', $pelicula->categoria_id) == $categoria->id ? 'selected' : '' }}>
                                        {{ $categoria->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="dash-form-group" style="margin-bottom: 0;">
                        <label class="dash-label">Estado en Sistema</label>
                        <select id="estado" name="estado" class="dash-input" style="width: 100%; max-width: 300px;" required>
                            <option value="disponible" {{ old('estado', $pelicula->estado) === 'disponible' ? 'selected' : '' }}>Disponible</option>
                            <option value="alquilada"  {{ old('estado', $pelicula->estado) === 'alquilada'  ? 'selected' : '' }}>Alquilada</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- TARJETA: Sinopsis e Integración --}}
            <div class="dash-card">
                <div class="dash-card-header">
                    <i class="fas fa-align-justify text-gray-500"></i> Sinopsis y Resumen
                </div>
                <div class="dash-card-body">
                    <div class="dash-form-group">
                        <textarea id="sinopsis" name="sinopsis" class="dash-input @error('sinopsis') is-invalid @enderror"
                                  placeholder="Escribe la sinopsis aquí...">{{ old('sinopsis', $pelicula->sinopsis) }}</textarea>
                        @error('sinopsis')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <button type="button" class="btn-dash-icon" id="obtenerSinopsisBtn">
                            <i class="fas fa-cloud-download-alt"></i> Autocompletar desde TMDb
                        </button>
                        <span id="sinopsisFeedback" style="font-size: 12px; color: var(--text-muted);"></span>
                    </div>
                </div>
            </div>

            {{-- TARJETA: Exhibición y Cartelera --}}
            <div class="dash-card">
                <div class="dash-card-header" style="justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-tv text-gray-500"></i> Cartelera de Estrenos
                    </div>
                    <div class="dash-switch-wrapper">
                        <span style="font-size: 13px; font-weight: 600; color: var(--text-main);">Mostrar</span>
                        <label class="dash-switch">
                            <input type="checkbox" id="mostrar_en_estrenos" name="mostrar_en_estrenos" value="1"
                                   {{ old('mostrar_en_estrenos', $pelicula->mostrar_en_estrenos) ? 'checked' : '' }}>
                            <span class="dash-slider"></span>
                        </label>
                    </div>
                </div>
                <div class="dash-card-body" id="estrenosFields" class="{{ old('mostrar_en_estrenos', $pelicula->mostrar_en_estrenos) ? '' : 'd-none' }}">
                    
                    <div class="dash-row c2">
                        <div class="dash-form-group">
                            <label class="dash-label">Orden de Visualización</label>
                            <input type="number" min="1" max="999" id="orden_estreno" name="orden_estreno"
                                   class="dash-input" value="{{ old('orden_estreno', $pelicula->orden_estreno) }}" placeholder="Ej. 1, 2, 3...">
                        </div>
                        <div class="dash-form-group">
                            <label class="dash-label">Pegar URL del Póster</label>
                            <input type="url" id="imagen_estreno_url" name="imagen_estreno_url" class="dash-input"
                                   value="{{ old('imagen_estreno_url') }}" placeholder="https://...">
                        </div>
                    </div>

                    <div class="dash-form-group" style="padding-top: 10px; border-top: 1px solid var(--border-color);">
                        <label class="dash-label">Buscar Póster Oficial (TMDb)</label>
                        <div style="display: flex; gap: 10px;">
                            <button type="button" class="btn-dash-primary" id="buscarPosterBtn" style="background-color: #0ea5e9;">
                                <i class="fas fa-search"></i> Buscar Imágenes
                            </button>
                        </div>
                        <div id="posterSearchFeedback" class="dash-feedback d-none"></div>
                        <div id="posterSuggestions" class="dash-suggestions d-none"></div>
                    </div>
                    
                    <input type="file" id="imagen_estreno" name="imagen_estreno" accept="image/png,image/jpeg,image/jpg,image/webp" style="display: none;">
                </div>
            </div>
        </div>

        {{-- COLUMNA DERECHA: Visualización del Póster --}}
        <div>
            <div class="dash-card" style="position: sticky; top: 20px;">
                <div class="dash-card-header">
                    <i class="fas fa-image text-gray-500"></i> Previsualización
                </div>
                <div class="dash-card-body">
                    
                    <div class="dash-dropzone" id="estrenoDropZone" tabindex="0">
                        <img src="{{ $pelicula->imagen_estreno_url ?? '' }}" id="estrenoPreview" 
                             class="{{ $pelicula->imagen_estreno_url ? '' : 'd-none' }}">
                        
                        <div id="estrenoPreviewEmpty" class="dropzone-placeholder {{ $pelicula->imagen_estreno_url ? 'd-none' : '' }}">
                            <i class="fas fa-file-upload"></i>
                            <p><strong>Haz clic aquí o arrastra una imagen</strong></p>
                            <p style="margin-top: 6px; color: #cbd5e1;">(También puedes pegar con Ctrl+V)</p>
                        </div>
                    </div>

                    @if ($pelicula->imagen_estreno)
                    <div style="margin-top: 15px; padding: 10px; background: #fee2e2; border-radius: 6px;">
                        <label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer; font-size:13px; color: #b91c1c; font-weight: 600;">
                            <input type="checkbox" id="eliminar_imagen_estreno" name="eliminar_imagen_estreno" value="1" style="width: 16px; height: 16px; accent-color: #ef4444;">
                            Remover imagen actual almacenada
                        </label>
                    </div>
                    @endif

                    <div style="margin-top: 25px; display: flex; flex-direction: column; gap: 10px;">
                        <button type="submit" class="btn-dash-primary" style="width: 100%;">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                        <a href="{{ route('peliculas.index') }}" class="btn-dash-outline" style="justify-content: center; width: 100%;">
                            Cancelar
                        </a>
                    </div>

                </div>
            </div>
        </div>

    </div>
</form>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle       = document.getElementById('mostrar_en_estrenos');
    const fields       = document.getElementById('estrenosFields');
    const input        = document.getElementById('imagen_estreno');
    const urlInput     = document.getElementById('imagen_estreno_url');
    const preview      = document.getElementById('estrenoPreview');
    const empty        = document.getElementById('estrenoPreviewEmpty');
    const dropZone     = document.getElementById('estrenoDropZone');
    const removeCb     = document.getElementById('eliminar_imagen_estreno');
    const titleInput   = document.getElementById('titulo');
    const searchBtn    = document.getElementById('buscarPosterBtn');
    const synopsisBtn  = document.getElementById('obtenerSinopsisBtn');
    const searchFb     = document.getElementById('posterSearchFeedback');
    const synopsisFb   = document.getElementById('sinopsisFeedback');
    const suggestions  = document.getElementById('posterSuggestions');
    const synopsisEl   = document.getElementById('sinopsis');
    const searchUrl    = @json(route('peliculas.poster-suggestions'));

    // Sincronizar campos de estreno con el switch
    function syncFields() {
        if(toggle.checked) {
            fields.style.display = 'block';
        } else {
            fields.style.display = 'none';
        }
    }

    // Funciones de vista previa y carga
    function showPreview(src) {
        if (!src) {
            preview.classList.add('d-none');
            preview.removeAttribute('src');
            empty.classList.remove('d-none');
            return;
        }
        preview.src = src;
        preview.classList.remove('d-none');
        empty.classList.add('d-none');
        if (removeCb) removeCb.checked = false;
    }

    function readFile(file) {
        if (!file) return;
        let r = new FileReader();
        r.onload = function(e) { showPreview(e.target.result); };
        r.readAsDataURL(file);
    }

    function setFile(file) {
        if (!(file instanceof File) || !file.type.startsWith('image/')) return false;
        let dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;
        urlInput.value = '';
        toggle.checked = true;
        syncFields();
        readFile(file);
        return true;
    }

    function setUrl(url) {
        let clean = (url || '').trim();
        if (!clean) return false;
        input.value = '';
        urlInput.value = clean;
        toggle.checked = true;
        syncFields();
        showPreview(clean);
        return true;
    }

    function extractImg(html) {
        let m = html.match(/<img[^>]+src=["']([^"']+)["']/i);
        return m ? m[1] : '';
    }

    // Feedback visual
    function setFb(el, msg, isError = false) {
        if (!el) return;
        if (!msg) { el.classList.add('d-none'); return; }
        el.textContent = msg;
        el.classList.remove('d-none');
        el.style.backgroundColor = isError ? '#fee2e2' : '#f0fdf4';
        el.style.color = isError ? '#b91c1c' : '#15803d';
        el.style.borderColor = isError ? '#fecaca' : '#bbf7d0';
    }

    function clearSuggestions() {
        if (!suggestions) return;
        suggestions.innerHTML = '';
        suggestions.classList.add('d-none');
    }

    function esc(v) {
        return String(v || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function renderSuggestions(items) {
        if (!items.length) {
            clearSuggestions();
            setFb(searchFb, 'No encontré pósters para ese título.', true);
            return;
        }
        suggestions.innerHTML = items.map(function(item) {
            return `<div class="dash-sug-card" data-image="${esc(item.image)}" data-overview="${esc(item.overview || '')}">
                        <img src="${esc(item.thumbnail || item.image)}" alt="${esc(item.title)}">
                        <div class="dash-sug-info">${esc(item.title)}</div>
                    </div>`;
        }).join('');
        suggestions.classList.remove('d-none');
        setFb(searchFb, `Selecciona una de las ${items.length} opciones haciendo clic.`);

        suggestions.querySelectorAll('.dash-sug-card').forEach(function(card) {
            card.addEventListener('click', function() {
                setUrl(this.dataset.image);
                if ((this.dataset.overview || '').trim()) {
                    synopsisEl.value = this.dataset.overview.trim();
                    synopsisFb.textContent = 'Sinopsis autocompletada.';
                    synopsisFb.style.color = '#15803d';
                }
                setFb(searchFb, 'Imagen aplicada. Guarda los cambios para finalizar.');
            });
        });
    }

    // Peticiones al backend TMDb
    async function fetchSuggestions(query) {
        let res = await fetch(searchUrl + '?q=' + encodeURIComponent(query), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        let payload = await res.json();
        if (!res.ok) throw new Error(payload.message || 'Error al buscar.');
        return payload.data || [];
    }

    async function searchPosters() {
        let q = (titleInput ? titleInput.value : '').trim();
        if (!q) { setFb(searchFb, 'Escribe el título de la película arriba.', true); return; }
        searchBtn.disabled = true;
        clearSuggestions();
        setFb(searchFb, 'Buscando en la base de datos...');
        try {
            renderSuggestions(await fetchSuggestions(q));
        } catch(err) {
            clearSuggestions();
            setFb(searchFb, err.message, true);
        } finally {
            searchBtn.disabled = false;
        }
    }

    async function fetchSynopsis() {
        let q = (titleInput ? titleInput.value : '').trim();
        if (!q) { 
            synopsisFb.textContent = 'Falta el título.';
            synopsisFb.style.color = '#ef4444';
            return; 
        }
        synopsisBtn.disabled = true;
        synopsisFb.textContent = 'Buscando...';
        synopsisFb.style.color = '#6b7280';
        try {
            let items = await fetchSuggestions(q);
            let best = items.find(i => (i.overview || '').trim() && i.title.toLowerCase() === q.toLowerCase()) || 
                       items.find(i => (i.overview || '').trim());
            if (!best) throw new Error('No hay sinopsis disponible.');
            synopsisEl.value = best.overview.trim();
            synopsisFb.textContent = 'Sinopsis importada exitosamente.';
            synopsisFb.style.color = '#15803d';
        } catch(err) {
            synopsisFb.textContent = err.message || 'No se encontró sinopsis.';
            synopsisFb.style.color = '#ef4444';
        } finally {
            synopsisBtn.disabled = false;
        }
    }

    // Eventos
    toggle.addEventListener('change', syncFields);
    input.addEventListener('change', function() { readFile(this.files && this.files[0] ? this.files[0] : null); });
    
    // Abrir input file al hacer clic en el dropzone
    dropZone.addEventListener('click', function(e) {
        if(e.target.tagName !== 'INPUT') {
            input.click();
        }
    });

    urlInput.addEventListener('input', function() {
        let v = this.value.trim();
        if (v && /\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i.test(v)) showPreview(v);
    });

    // Drag and Drop
    ['dragenter','dragover'].forEach(ev => {
        dropZone.addEventListener(ev, e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
    });
    ['dragleave','dragend','drop'].forEach(ev => {
        dropZone.addEventListener(ev, e => { e.preventDefault(); dropZone.classList.remove('drag-over'); });
    });

    dropZone.addEventListener('drop', function(e) {
        let files = Array.from(e.dataTransfer.files || []);
        let img = files.find(f => f.type.startsWith('image/'));
        if (img && setFile(img)) return;
        let html = e.dataTransfer.getData('text/html') || '';
        let uri  = e.dataTransfer.getData('text/uri-list') || e.dataTransfer.getData('text/plain') || extractImg(html);
        setUrl(uri);
    });

    // Paste event
    document.addEventListener('paste', function(e) {
        let items = Array.from(e.clipboardData.items || []);
        let imgItem = items.find(i => i.type.startsWith('image/'));
        if (imgItem && setFile(imgItem.getAsFile())) return;
        let text = e.clipboardData.getData('text/plain') || '';
        if (text && (e.target === dropZone || document.activeElement === document.body)) { 
            setUrl(text); 
        }
    });

    searchBtn && searchBtn.addEventListener('click', searchPosters);
    synopsisBtn && synopsisBtn.addEventListener('click', fetchSynopsis);

    titleInput && titleInput.addEventListener('input', function() {
        setFb(searchFb, '');
        synopsisFb.textContent = '';
        clearSuggestions();
    });

    removeCb && removeCb.addEventListener('change', function() {
        if (this.checked) showPreview(null);
    });

    syncFields();

    document.getElementById('movieUpdateForm').addEventListener('submit', function(e) {
        e.preventDefault();
        let form = this;
        Swal.fire({
            title: '¿Guardar película?',
            text: 'Verifica que la información y el póster sean correctos.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2ecc71',
            cancelButtonColor: '#9ca3af',
            confirmButtonText: 'Sí, guardar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
@stop

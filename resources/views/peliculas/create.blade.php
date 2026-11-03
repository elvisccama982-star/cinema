@extends('layouts.admin')

@section('title', 'Nueva pelicula')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-1">Registrar pelicula</h1>
            <p class="text-muted mb-0">Agrega la ficha de la pelicula y decide si debe salir en la vitrina de estrenos.</p>
        </div>
        <a href="{{ route('peliculas.index') }}" class="btn btn-outline-secondary mt-2 mt-md-0">
            <i class="fas fa-arrow-left mr-1"></i>Volver
        </a>
    </div>
@stop

@section('content')
    <form action="{{ route('peliculas.store') }}" method="POST" enctype="multipart/form-data" id="movieCreateForm">
        @csrf

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="titulo">Titulo</label>
                        <input type="text" class="form-control @error('titulo') is-invalid @enderror" id="titulo" name="titulo" value="{{ old('titulo') }}" required>
                        @error('titulo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group col-md-3">
                        <label for="horas">Horas</label>
                        <input type="number" min="0" class="form-control @error('horas') is-invalid @enderror" id="horas" name="horas" value="{{ old('horas', 0) }}" required>
                        @error('horas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group col-md-3">
                        <label for="minutos">Minutos</label>
                        <input type="number" min="0" max="59" class="form-control @error('minutos') is-invalid @enderror" id="minutos" name="minutos" value="{{ old('minutos', 0) }}" required>
                        @error('minutos')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="formato">Formato</label>
                        <select id="formato" name="formato" class="form-control @error('formato') is-invalid @enderror" required>
                            <option value="">Selecciona</option>
                            @foreach (['Blu-ray', 'DVD', '4K UHD'] as $formato)
                                <option value="{{ $formato }}" {{ old('formato') === $formato ? 'selected' : '' }}>{{ $formato }}</option>
                            @endforeach
                        </select>
                        @error('formato')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group col-md-4">
                        <label for="categoria_id">Categoria</label>
                        <select id="categoria_id" name="categoria_id" class="form-control @error('categoria_id') is-invalid @enderror" required>
                            <option value="">Selecciona</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}" {{ (string) old('categoria_id') === (string) $categoria->id ? 'selected' : '' }}>
                                    {{ $categoria->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('categoria_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                </div>

                <div class="form-group mb-0">
                    <label for="sinopsis">Sinopsis</label>
                    <textarea
                        id="sinopsis"
                        name="sinopsis"
                        rows="5"
                        class="form-control @error('sinopsis') is-invalid @enderror"
                        placeholder="Escribe una sinopsis o usa TMDb para obtenerla automaticamente."
                    >{{ old('sinopsis') }}</textarea>
                    @error('sinopsis')<div class="invalid-feedback">{{ $message }}</div>@enderror

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                        <button type="button" class="btn btn-outline-info btn-sm" id="obtenerSinopsisBtn">
                            <i class="fas fa-align-left mr-1"></i>Obtener sinopsis
                        </button>
                        <small class="text-muted">Busca la descripcion del titulo actual en TMDb y la coloca en este campo.</small>
                    </div>

                    <div id="sinopsisFeedback" class="small text-muted mt-2 d-none"></div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h3 class="card-title mb-0">Vitrina de estrenos</h3>
            </div>
            <div class="card-body p-4">
                <div class="form-group mb-3">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="mostrar_en_estrenos" name="mostrar_en_estrenos" value="1" {{ old('mostrar_en_estrenos') ? 'checked' : '' }}>
                        <label class="custom-control-label font-weight-bold" for="mostrar_en_estrenos">Mostrar en la vista de estrenos</label>
                    </div>
                    <small class="text-muted">Si la activas, la pelicula podra aparecer tanto en la vista para clientes como en la pantalla TV.</small>
                </div>

                    <div id="estrenosFields" class="{{ old('mostrar_en_estrenos') ? '' : 'd-none' }}">
                    <div class="form-row">
                        <div class="form-group col-md-7">
                            <label for="imagen_estreno">Poster / imagen</label>
                            <input type="file" class="form-control-file @error('imagen_estreno') is-invalid @enderror" id="imagen_estreno" name="imagen_estreno" accept="image/png,image/jpeg,image/jpg,image/webp">
                            @error('imagen_estreno')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-group col-md-5">
                            <label for="orden_estreno">Orden</label>
                            <input type="number" min="1" max="999" class="form-control @error('orden_estreno') is-invalid @enderror" id="orden_estreno" name="orden_estreno" value="{{ old('orden_estreno') }}" placeholder="1">
                            @error('orden_estreno')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="imagen_estreno_url">O pegar enlace</label>
                        <input type="url" class="form-control @error('imagen_estreno_url') is-invalid @enderror" id="imagen_estreno_url" name="imagen_estreno_url" value="{{ old('imagen_estreno_url') }}" placeholder="https://...">
                        <small class="text-muted">Puedes pegar la URL directa del poster o la URL de una pagina. El sistema intentara traer la imagen automaticamente.</small>
                        @error('imagen_estreno_url')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="buscarPosterBtn">
                                <i class="fas fa-search mr-1"></i>Buscar poster en TMDb
                            </button>
                            <small class="text-muted">TMDb te sugerira varias imagenes para elegir una.</small>
                        </div>

                        <div id="posterSearchFeedback" class="small text-muted mt-2 d-none"></div>
                        <div id="posterSuggestions" class="row mt-3 d-none"></div>
                    </div>

                    <div id="estrenoDropZone" class="border rounded bg-light d-flex align-items-center justify-content-center flex-column text-center px-3 py-4" style="min-height:240px; border-style:dashed !important; transition:all .2s ease;" tabindex="0">
                        <img src="" id="estrenoPreview" alt="Vista previa" class="d-none" style="max-width:100%;max-height:240px;object-fit:cover;">
                        <div id="estrenoPreviewEmpty" class="text-center text-muted p-4">
                            <i class="fas fa-image fa-2x mb-2"></i>
                            <div class="font-weight-bold">Arrastra aqui el poster desde otra pagina</div>
                            <div class="small mt-2">Tambien puedes pegar una imagen con Ctrl+V, subir un archivo o dejar un enlace.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mb-4">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-save mr-1"></i>Guardar pelicula
            </button>
        </div>
    </form>
@stop

@section('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggle = document.getElementById('mostrar_en_estrenos');
            const fields = document.getElementById('estrenosFields');
            const input = document.getElementById('imagen_estreno');
            const urlInput = document.getElementById('imagen_estreno_url');
            const preview = document.getElementById('estrenoPreview');
            const empty = document.getElementById('estrenoPreviewEmpty');
            const dropZone = document.getElementById('estrenoDropZone');
            const titleInput = document.getElementById('titulo');
            const searchButton = document.getElementById('buscarPosterBtn');
            const searchFeedback = document.getElementById('posterSearchFeedback');
            const searchSuggestions = document.getElementById('posterSuggestions');
            const synopsisInput = document.getElementById('sinopsis');
            const synopsisButton = document.getElementById('obtenerSinopsisBtn');
            const synopsisFeedback = document.getElementById('sinopsisFeedback');
            const posterSearchUrl = @json(route('peliculas.poster-suggestions'));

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
            };

            const syncPreview = (file) => {
                if (!file) {
                    showPreviewFromSrc(null);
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
                if (!dropZone) {
                    return;
                }

                dropZone.classList.toggle('border-success', active);
                dropZone.classList.toggle('bg-white', active);
            };

            const setSearchFeedback = (message, tone = 'muted') => {
                if (!searchFeedback) {
                    return;
                }

                searchFeedback.textContent = message;
                searchFeedback.className = `small mt-2 text-${tone}`;
                searchFeedback.classList.toggle('d-none', !message);
            };

            const setSynopsisFeedback = (message, tone = 'muted') => {
                if (!synopsisFeedback) {
                    return;
                }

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
                if (!searchSuggestions) {
                    return;
                }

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
                if (!synopsisInput) {
                    return;
                }

                synopsisInput.value = (value || '').trim();
                synopsisInput.dispatchEvent(new Event('input', { bubbles: true }));
            };

            const renderPosterSuggestions = (items) => {
                if (!searchSuggestions) {
                    return;
                }

                if (!items.length) {
                    clearPosterSuggestions();
                    setSearchFeedback('No encontre posters para ese titulo. Prueba afinando el nombre.', 'warning');
                    return;
                }

                searchSuggestions.innerHTML = items.map((item) => `
                    <div class="col-sm-6 col-lg-4 mb-3">
                        <button
                            type="button"
                            class="btn btn-light border w-100 text-left h-100 p-2 poster-suggestion-card"
                            data-image="${escapeHtml(item.image)}"
                            data-overview="${escapeHtml(item.overview || '')}"
                            style="border-radius:14px;"
                        >
                            <img src="${escapeHtml(item.thumbnail || item.image)}" alt="${escapeHtml(item.title)}" class="w-100 rounded mb-2" style="height:200px;object-fit:cover;">
                            <div class="font-weight-bold text-dark small">${escapeHtml(item.title)}</div>
                            <div class="text-muted small">${escapeHtml(item.subtitle || 'Poster sugerido')}</div>
                            <div class="small text-primary mt-1">Fuente: ${escapeHtml(item.source || 'Web')}</div>
                        </button>
                    </div>
                `).join('');
                searchSuggestions.classList.remove('d-none');
                setSearchFeedback(`${items.length} poster${items.length === 1 ? '' : 'es'} encontrado${items.length === 1 ? '' : 's'}. Haz clic en uno para usarlo.`, 'success');

                searchSuggestions.querySelectorAll('.poster-suggestion-card').forEach((button) => {
                    button.addEventListener('click', function () {
                        setUrlPreview(this.dataset.image || '');
                        if ((this.dataset.overview || '').trim() !== '') {
                            applySynopsis(this.dataset.overview);
                            setSynopsisFeedback('Sinopsis cargada desde la sugerencia seleccionada.', 'success');
                        }
                        setSearchFeedback('Poster seleccionado. Guarda la pelicula para descargarlo y dejarlo fijo.', 'success');
                    });
                });
            };

            const searchPosters = async () => {
                const query = titleInput?.value?.trim() || '';
                if (!query) {
                    clearPosterSuggestions();
                    setSearchFeedback('Primero escribe el titulo de la pelicula.', 'warning');
                    titleInput?.focus();
                    return;
                }

                searchButton.disabled = true;
                clearPosterSuggestions();
                    setSearchFeedback(`Buscando posters en TMDb para "${query}"...`, 'muted');

                try {
                    renderPosterSuggestions(await fetchPosterSuggestions(query));
                } catch (error) {
                    clearPosterSuggestions();
                    setSearchFeedback(error.message || 'No se pudieron cargar sugerencias en este momento.', 'danger');
                } finally {
                    searchButton.disabled = false;
                }
            };

            const fetchSynopsis = async () => {
                const query = titleInput?.value?.trim() || '';
                if (!query) {
                    setSynopsisFeedback('Primero escribe el titulo de la pelicula.', 'warning');
                    titleInput?.focus();
                    return;
                }

                synopsisButton.disabled = true;
                setSynopsisFeedback(`Buscando sinopsis en TMDb para "${query}"...`, 'muted');

                try {
                    const items = await fetchPosterSuggestions(query);
                    const candidate = findBestSynopsisCandidate(items, query);

                    if (!candidate || !(candidate.overview || '').trim()) {
                        setSynopsisFeedback('TMDb no devolvio una sinopsis disponible para ese titulo.', 'warning');
                        return;
                    }

                    applySynopsis(candidate.overview);
                    setSynopsisFeedback(`Sinopsis cargada desde TMDb para "${candidate.title}".`, 'success');
                } catch (error) {
                    setSynopsisFeedback(error.message || 'No se pudo obtener la sinopsis en este momento.', 'danger');
                } finally {
                    synopsisButton.disabled = false;
                }
            };

            toggle.addEventListener('change', syncFields);
            input.addEventListener('change', function () {
                syncPreview(this.files?.[0] || null);
            });

            urlInput.addEventListener('input', function () {
                const value = this.value.trim();
                if (!value || (!/\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i.test(value) && !value.startsWith('data:image/'))) {
                    if (!input.files?.length) {
                        syncPreview(null);
                    }
                    return;
                }

                preview.src = value;
                preview.classList.remove('d-none');
                empty.classList.add('d-none');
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

            syncFields();
        });
    </script>
@stop

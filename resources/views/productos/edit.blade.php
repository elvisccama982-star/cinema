@extends('layouts.admin')
@section('title', 'Editar Producto')

@push('css')
    <link rel="icon" href="{{ asset('icons/producto.png') }}" type="image/x-icon">
    <!-- Bootstrap 5 CSS -->
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-light: rgba(67, 97, 238, 0.1);
            --primary-dark: #3251da;
            --secondary-color: #3bc14a;
            --accent-color: #f72585;
            --danger-color: #e63946;
            --light-bg: #f8f9fa;
            --dark-text: #2d3748;
            --gray-text: #64748b;
            --border-radius: 12px;
            --input-radius: 8px;
            --box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
            --transition: all 0.3s ease;
        }
        
        body {
            background-color: var(--hp-surface-2);
            color: var(--dark-text);
        }
        
        .form-section {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 2.5rem;
            box-shadow: var(--box-shadow);
            border: none;
            margin-top: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .section-header {
            position: relative;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .section-header:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: linear-gradient(to right, var(--primary-color), var(--accent-color));
            border-radius: 2px;
        }
        
        .form-control, .input-group-text {
            padding: 0.7rem 1rem;
            border-radius: var(--input-radius);
            border: 1px solid var(--hp-border);
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        
        .input-group-text {
            background-color: #edf2f7;
            color: var(--gray-text);
            border-right: none;
        }
        
        .input-group .form-control {
            border-left: none;
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark-text);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        
        .form-text {
            color: var(--gray-text);
            font-size: 0.85rem;
        }
        
        /* Dropzone styling */
        .dropzone {
            border: 2px dashed var(--hp-border);
            border-radius: var(--input-radius);
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background-color: var(--hp-surface-2);
            min-height: 180px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        
        .dropzone:hover {
            border-color: var(--primary-color);
            background-color: var(--primary-light);
        }
        
        .dropzone.active {
            border-color: var(--primary-color);
            background-color: var(--primary-light);
        }
        
        .dropzone-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        /* Image preview */
        .img-preview {
            max-height: 220px;
            object-fit: contain;
            border-radius: var(--input-radius);
            transition: var(--transition);
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));
        }
        
        .current-image-container {
            position: relative;
            border-radius: var(--input-radius);
            overflow: hidden;
            background-color: var(--hp-surface-2);
            padding: 1rem;
            text-align: center;
            transition: var(--transition);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .current-image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            display: flex;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: var(--transition);
            border-radius: var(--input-radius);
        }
        
        .current-image-container:hover .current-image-overlay {
            opacity: 1;
        }
        
        /* Buttons */
        .btn {
            padding: 0.8rem 1.8rem;
            border-radius: var(--input-radius);
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-custom-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            color: white;
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.3);
        }
        
        .btn-custom-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(67, 97, 238, 0.4);
        }
        
        .btn-secondary {
            background: var(--hp-surface-2);
            border: none;
            color: var(--dark-text);
        }
        
        .btn-secondary:hover {
            background: #cbd5e1;
            color: var(--dark-text);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary-light);
            color: var(--primary-color);
        }
        
        /* Form check switch */
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .form-switch .form-check-input:focus {
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        
        /* Alerts */
        .alert {
            border-radius: var(--input-radius);
            border: none;
            padding: 1rem;
        }
        
        .alert-danger {
            background-color: var(--hp-danger-soft);
            color: var(--hp-danger);
        }
        
        .alert-success {
            background-color: var(--hp-success-soft);
            color: var(--hp-success);
        }
        
        .alert-warning {
            background-color: var(--hp-warning-soft);
            color: var(--hp-warning);
        }
        
        /* Animation for form appearance */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-section {
            animation: fadeInUp 0.5s ease-out;
        }
        
        /* Card float effect */
        .card-float {
            transition: var(--transition);
        }
        
        .card-float:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
        }
        
        /* Separator */
        .form-separator {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 1.5rem 0;
        }
        
        .form-separator::before,
        .form-separator::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid var(--hp-border);
        }
        
        .form-separator::before {
            margin-right: 1rem;
        }
        
        .form-separator::after {
            margin-left: 1rem;
        }
        
        /* Modal para vista completa de imagen */
        .modal-img-preview {
            max-height: 80vh;
            max-width: 100%;
            object-fit: contain;
        }
        .off-results-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-top: 16px;
        }
        .off-result-card {
            border: 1px solid #dbe4ff;
            border-radius: 12px;
            background: var(--hp-surface);
            overflow: hidden;
            cursor: pointer;
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
            text-align: left;
            padding: 0;
        }
        .off-result-card:hover {
            transform: translateY(-2px);
            border-color: var(--primary-color);
            box-shadow: 0 8px 24px rgba(67, 97, 238, 0.12);
        }
        .off-result-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            display: block;
            background: var(--hp-surface-2);
        }
        .off-result-body {
            padding: 10px 12px 12px;
        }
        .off-result-title {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--dark-text);
            margin-bottom: 4px;
        }
        .off-result-meta {
            font-size: 0.78rem;
            color: var(--gray-text);
            line-height: 1.35;
        }
        
        /* Mejora para organización en desktop */
        @media (min-width: 992px) {
            .form-layout {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
            
            .form-card {
                height: 100%;
                display: flex;
                flex-direction: column;
            }
            
            .form-card-body {
                flex: 1;
                display: flex;
                flex-direction: column;
            }
            
            .form-fields-container {
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }
        }
    </style>
@endpush

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Form Card -->
            <div class="form-section card-float">
                

                @if ($errors->any())
                    <div class="alert alert-danger mb-4" role="alert">
                        <div class="d-flex">
                            <div class="me-3">
                                <i class="fas fa-exclamation-circle fa-lg"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1">Por favor corrige los siguientes errores:</h5>
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                <form action="{{ route('productos.update', $producto->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="form-layout">
                        <!-- Información Básica -->
                        <div class="form-card card border-0 shadow-sm mb-4">
                            <div class="card-body p-4 form-card-body">
                                <h5 class="card-title mb-4 fw-bold text-primary">
                                    <i class="fas fa-info-circle me-2"></i>Información Básica
                                </h5>
                            
                                <div class="form-fields-container">
                                    <div class="form-group mb-4">
                                        <label for="codigo_barras" class="form-label">Código de Barras</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                            <input type="text" name="codigo_barras" id="codigo_barras" class="form-control"
                                                placeholder="Ingrese código de barras"
                                                value="{{ old('codigo_barras', $producto->codigo_barras) }}" inputmode="numeric" autocomplete="off">
                                            <button type="button" class="btn btn-outline-primary" id="buscarOpenFoodFactsBtn">
                                                <i class="fas fa-search me-1"></i> Buscar OFF
                                            </button>
                                        </div>
                                        <div class="form-text">Consulta Open Food Facts por código de barras para traer nombre e imagen.</div>
                                        <div id="openFoodFactsFeedback" class="small mt-2 d-none"></div>
                                    </div>

                                    <div class="form-group mb-4">
                                        <label for="nombre" class="form-label">Nombre del Producto</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                            <input type="text" name="nombre" id="nombre" class="form-control" 
                                                placeholder="Ingrese nombre del producto"
                                                value="{{ old('nombre', $producto->nombre) }}" required>
                                            <button type="button" class="btn btn-outline-info" id="buscarPorNombreBtn">
                                                <i class="fas fa-images me-1"></i> Imágenes
                                            </button>
                                        </div>
                                        <div class="form-text">Busca por nombre y elige una imagen sugerida.</div>
                                        <div id="openFoodFactsNameFeedback" class="small mt-2 d-none"></div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-4">
                                                <label for="precio" class="form-label">Precio (S/)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
                                                    <input type="number" name="precio" id="precio" class="form-control" 
                                                        placeholder="0.00" step="0.01" min="0" 
                                                        value="{{ old('precio', $producto->precio) }}" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-4">
                                                <label for="stock" class="form-label">Stock Disponible</label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-boxes"></i></span>
                                                    <input type="number" name="stock" id="stock" class="form-control" 
                                                        placeholder="Cantidad disponible" min="0" 
                                                        value="{{ old('stock', $producto->stock) }}" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
<div class="row mt-4">
    <div class="col-md-6 mb-3">
        <label for="categoria_id" class="form-label fw-bold text-primary">
            <i class="fas fa-tags me-1"></i> Categoría
        </label>
        <select name="categoria_id" id="categoria_id" class="form-control">
            <option value="">Sin categoría</option>
            @foreach($categorias as $categoria)
                <option value="{{ $categoria->id }}" {{ old('categoria_id', $producto->categoria_id) == $categoria->id ? 'selected' : '' }}>
                    {{ $categoria->nombre }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-6 mb-3">
        <label for="fecha_vencimiento" class="form-label fw-bold text-primary">
            <i class="fas fa-calendar-alt me-1"></i> Fecha de Vencimiento
        </label>
        <input type="date" name="fecha_vencimiento" id="fecha_vencimiento" class="form-control"
               value="{{ old('fecha_vencimiento', optional($producto->fecha_vencimiento)->format('Y-m-d')) }}">
    </div>
</div>

                                    <!-- Espacio para campos adicionales futuros -->
                                    <div class="mt-4">
                                        <!-- Puedes agregar más campos aquí en el futuro -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Imagen del Producto -->
                        <div class="form-card card border-0 shadow-sm mb-4">
                            <div class="card-body p-4 form-card-body">
                                <h5 class="card-title mb-4 fw-bold text-primary">
                                    <i class="fas fa-image me-2"></i>Imagen del Producto
                                </h5>
                            
                                <div class="form-fields-container">
                                    <div class="form-group mb-3">
                                        <label class="form-label">Imagen Actual</label>
                                        <div class="current-image-container mb-3">
                                            @if($producto->imagen)
                                                <img src="{{ asset('storage/' . $producto->imagen) }}" 
                                                    alt="{{ $producto->nombre }}" 
                                                    class="img-fluid img-preview">
                                                <div class="current-image-overlay">
                                                    <button type="button" class="btn btn-light btn-sm" 
                                                        data-bs-toggle="modal" data-bs-target="#imageModal">
                                                        <i class="fas fa-expand me-1"></i> Ver Completa
                                                    </button>
                                                </div>
                                            @else
                                                <div class="text-center py-5">
                                                    <i class="fas fa-image fa-3x text-muted mb-2 opacity-50"></i>
                                                    <p class="text-muted mb-0">No hay imagen disponible</p>
                                                </div>
                                            @endif
                                        </div>

                                        @if($producto->imagen)
                                        <div class="form-check form-switch mb-3">
                                            <input type="checkbox" name="eliminar_imagen" id="eliminar_imagen" 
                                                class="form-check-input" role="switch">
                                            <label for="eliminar_imagen" class="form-check-label">
                                                Eliminar imagen actual
                                            </label>
                                        </div>
                                        @endif

                                        <label class="form-label ">Nueva Imagen</label>
                                        <input type="hidden" name="imagen_open_food_facts_url" id="imagen_open_food_facts_url" value="{{ old('imagen_open_food_facts_url') }}">
                                        <div id="dropzone" class="dropzone">
                                            <i class="fas fa-cloud-upload-alt dropzone-icon"></i>
                                            <p class="mb-1">Arrastra y suelta tu imagen aquí</p>
                                            <p class="small text-muted mb-3">o haz clic para seleccionar</p>
                                            <input type="file" name="imagen" id="imagen" class="d-none" 
                                                accept="image/jpeg, image/png, image/jpg, image/webp">
                                            <button type="button" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-folder-open me-1"></i> Seleccionar Archivo
                                            </button>
                                        </div>
                                        <div id="image-preview-container" class="mt-3 text-center"></div>
                                        <div id="openFoodFactsResults" class="off-results-grid d-none"></div>
                                        <div class="form-text mt-2">
                                            <i class="fas fa-info-circle me-1"></i> Formatos aceptados: JPEG, PNG, JPG, WEBP (Máx. 2MB)
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4 pt-4 border-top">
                        <a href="{{ route('productos.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i> Cancelar
                        </a>
                        <button type="submit" class="btn btn-custom-primary">
                            <i class="fas fa-save me-2"></i> Actualizar Producto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal para ver imagen completa -->
@if($producto->imagen)
<div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title" id="imageModalLabel">{{ $producto->nombre }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-0 bg-dark">
                <img src="{{ asset('storage/' . $producto->imagen) }}" 
                    alt="{{ $producto->nombre }}" 
                    class="modal-img-preview">
            </div>
            <div class="modal-footer">
                <div class="d-flex justify-content-between w-100">
                    <span class="text-muted small">
                        <i class="fas fa-info-circle me-1"></i> Imagen del producto
                    </span>
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('js')
<!-- Bootstrap 5 JS -->
<!-- Script para drag and drop y vista previa -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('imagen');
    const previewContainer = document.getElementById('image-preview-container');
    const barcodeInput = document.getElementById('codigo_barras');
    const nameInput = document.getElementById('nombre');
    const lookupButton = document.getElementById('buscarOpenFoodFactsBtn');
    const lookupFeedback = document.getElementById('openFoodFactsFeedback');
    const nameSearchButton = document.getElementById('buscarPorNombreBtn');
    const nameSearchFeedback = document.getElementById('openFoodFactsNameFeedback');
    const offImageUrlInput = document.getElementById('imagen_open_food_facts_url');
    const offResults = document.getElementById('openFoodFactsResults');
    const offLookupUrl = @json(route('productos.open-food-facts.lookup'));
    const offSearchUrl = @json(route('productos.open-food-facts.search'));
    
    const setLookupFeedback = (message, tone = 'muted') => {
        if (!lookupFeedback) {
            return;
        }

        lookupFeedback.textContent = message;
        lookupFeedback.className = `small mt-2 text-${tone}`;
        lookupFeedback.classList.toggle('d-none', !message);
    };

    const setNameSearchFeedback = (message, tone = 'muted') => {
        if (!nameSearchFeedback) {
            return;
        }

        nameSearchFeedback.textContent = message;
        nameSearchFeedback.className = `small mt-2 text-${tone}`;
        nameSearchFeedback.classList.toggle('d-none', !message);
    };

    const normalizeBarcode = (value) => (value || '').replace(/\D+/g, '');
    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const eliminarCheckbox = document.getElementById('eliminar_imagen');

    const showRemotePreview = (imageUrl, label) => {
        if (!imageUrl) {
            return;
        }

        previewContainer.innerHTML = `
            <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-cloud-download-alt me-2"></i>
                    <div>
                        <strong>Imagen importada</strong> ${label || 'desde Open Food Facts'}.
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
            <img src="${imageUrl}" class="img-preview my-3 img-fluid" alt="Vista previa importada">
            <p class="small text-muted mb-0">
                La imagen se descargará al guardar los cambios.
            </p>
        `;
    };

    const clearNameResults = () => {
        if (!offResults) {
            return;
        }

        offResults.innerHTML = '';
        offResults.classList.add('d-none');
    };

    const applyOpenFoodFactsSelection = (product) => {
        if (product.codigo_barras) {
            barcodeInput.value = normalizeBarcode(product.codigo_barras);
        }

        if (product.nombre) {
            nameInput.value = product.nombre;
        }

        if (product.imagen_url) {
            offImageUrlInput.value = product.imagen_url;
            showRemotePreview(product.imagen_url, 'desde Open Food Facts');

            if (eliminarCheckbox) {
                eliminarCheckbox.checked = false;
                fileInput.disabled = false;
            }
        }

        setNameSearchFeedback('Imagen seleccionada. Guarda los cambios para descargarla y dejarla fija.', 'success');
    };

    const renderNameResults = (items) => {
        if (!offResults) {
            return;
        }

        if (!items.length) {
            clearNameResults();
            setNameSearchFeedback('No encontré imágenes para ese nombre.', 'warning');
            return;
        }

        offResults.innerHTML = items.map((item) => `
            <button
                type="button"
                class="off-result-card"
                data-barcode="${escapeHtml(item.codigo_barras || '')}"
                data-name="${escapeHtml(item.nombre || '')}"
                data-image="${escapeHtml(item.imagen_url || '')}"
            >
                <img src="${escapeHtml(item.imagen_url || '')}" alt="${escapeHtml(item.nombre || 'Producto')}">
                <div class="off-result-body">
                    <div class="off-result-title">${escapeHtml(item.nombre || 'Producto')}</div>
                    <div class="off-result-meta">
                        ${item.marca ? `Marca: ${escapeHtml(item.marca)}<br>` : ''}
                        ${item.codigo_barras ? `Código: ${escapeHtml(item.codigo_barras)}` : 'Sin código disponible'}
                    </div>
                </div>
            </button>
        `).join('');

        offResults.classList.remove('d-none');

        offResults.querySelectorAll('.off-result-card').forEach((card) => {
            card.addEventListener('click', function() {
                applyOpenFoodFactsSelection({
                    codigo_barras: this.dataset.barcode || '',
                    nombre: this.dataset.name || '',
                    imagen_url: this.dataset.image || '',
                });
            });
        });
    };
    
    // Click en el dropzone
    dropzone.addEventListener('click', function() {
        fileInput.click();
    });
    
    // Drag and drop events
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, unhighlight, false);
    });
    
    function highlight() {
        dropzone.classList.add('active');
    }
    
    function unhighlight() {
        dropzone.classList.remove('active');
    }
    
    // Handle dropped files
    dropzone.addEventListener('drop', handleDrop, false);
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        if (files.length) {
            fileInput.files = files;
            handleFiles(files);
        }
    }
    
    // Handle selected files
    fileInput.addEventListener('change', function() {
        if (this.files.length) {
            handleFiles(this.files);
        }
    });
    
    // Process files and show preview
    function handleFiles(files) {
        const file = files[0];
        
        // Validación de tipo de archivo
        const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            showAlert('error', 'Por favor, sube solo imágenes (JPEG, PNG, JPG, WEBP)');
            return;
        }
        
        // Validación de tamaño (2MB máximo)
        if (file.size > 2 * 1024 * 1024) {
            showAlert('error', 'La imagen no debe exceder los 2MB');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(event) {
            previewContainer.innerHTML = `
                <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle me-2"></i>
                        <div>
                            <strong>¡Imagen lista!</strong> Vista previa de la nueva imagen.
                        </div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
                <img src="${event.target.result}" class="img-preview my-3 img-fluid" alt="Vista previa">
                <p class="small text-muted mb-0">
                    <i class="fas fa-file-image me-1"></i> ${file.name} (${(file.size / 1024).toFixed(1)} KB)
                </p>
            `;
            offImageUrlInput.value = '';
            if (eliminarCheckbox) {
                eliminarCheckbox.checked = false;
                fileInput.disabled = false;
            }
        };
        reader.readAsDataURL(file);
    }
    
    function showAlert(type, message) {
        const alertClass = type === 'error' ? 'alert-danger' : 'alert-success';
        const icon = type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle';
        
        previewContainer.innerHTML = `
            <div class="alert ${alertClass} alert-dismissible fade show mt-3" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas ${icon} me-2"></i>
                    <strong>${message}</strong>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        `;
    }
    
    // Manejo del checkbox para eliminar imagen
    if (eliminarCheckbox) {
        eliminarCheckbox.addEventListener('change', function() {
            if (this.checked) {
                fileInput.disabled = true;
                fileInput.value = '';
                previewContainer.innerHTML = `
                    <div class="alert alert-warning mt-3">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <span>La imagen actual será eliminada al guardar los cambios.</span>
                        </div>
                    </div>
                `;
            } else {
                fileInput.disabled = false;
                previewContainer.innerHTML = '';
            }
        });
    }

    lookupButton?.addEventListener('click', async function() {
        const barcode = normalizeBarcode(barcodeInput?.value || '');
        if (!barcode) {
            setLookupFeedback('Ingresa primero un código de barras válido.', 'warning');
            barcodeInput?.focus();
            return;
        }

        lookupButton.disabled = true;
        setLookupFeedback(`Buscando ${barcode} en Open Food Facts...`, 'muted');

        try {
            const response = await fetch(`${offLookupUrl}?barcode=${encodeURIComponent(barcode)}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.message || 'No se pudo consultar Open Food Facts.');
            }

            const product = payload.data || {};
            barcodeInput.value = product.codigo_barras || barcode;

            if (product.nombre) {
                nameInput.value = product.nombre;
            }

            if (product.imagen_url) {
                offImageUrlInput.value = product.imagen_url;
                showRemotePreview(product.imagen_url, 'desde Open Food Facts');

                if (eliminarCheckbox) {
                    eliminarCheckbox.checked = false;
                    fileInput.disabled = false;
                }
            } else {
                offImageUrlInput.value = '';
            }

            const details = [product.nombre, product.marca].filter(Boolean).join(' - ');
            setLookupFeedback(details !== '' ? `Producto encontrado: ${details}` : 'Producto encontrado en Open Food Facts.', 'success');
        } catch (error) {
            setLookupFeedback(error.message || 'No se pudo consultar Open Food Facts.', 'danger');
        } finally {
            lookupButton.disabled = false;
        }
    });

    nameSearchButton?.addEventListener('click', async function() {
        const query = (nameInput?.value || '').trim();
        if (!query) {
            setNameSearchFeedback('Escribe primero el nombre del producto.', 'warning');
            nameInput?.focus();
            return;
        }

        nameSearchButton.disabled = true;
        clearNameResults();
        setNameSearchFeedback(`Buscando imágenes para "${query}"...`, 'muted');

        try {
            const response = await fetch(`${offSearchUrl}?q=${encodeURIComponent(query)}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const payload = await response.json();
            if (!response.ok) {
                throw new Error(payload.message || 'No se pudo buscar por nombre.');
            }

            renderNameResults(payload.data || []);
            setNameSearchFeedback(`${(payload.data || []).length} imagen${(payload.data || []).length === 1 ? '' : 'es'} encontrada${(payload.data || []).length === 1 ? '' : 's'}. Elige una.`, 'success');
        } catch (error) {
            clearNameResults();
            setNameSearchFeedback(error.message || 'No se pudo buscar por nombre en este momento.', 'danger');
        } finally {
            nameSearchButton.disabled = false;
        }
    });

    barcodeInput?.addEventListener('input', function() {
        this.value = normalizeBarcode(this.value);
    });

    nameInput?.addEventListener('input', function() {
        setNameSearchFeedback('', 'muted');
        clearNameResults();
    });
});
</script>
@endsection

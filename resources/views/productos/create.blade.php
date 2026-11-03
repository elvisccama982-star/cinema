@extends('layouts.admin')
@section('title', 'Agregar Producto')

@section('content_header')
<div class="ap-heading">
  
</div>
@stop

@section('content')
<style>
.ap-form { --ap-surface:#fff; --ap-line:#e2e8f0; --ap-line-strong:#cbd5e1; --ap-ink:#1a202c; --ap-muted:#64748b; --ap-green:#16a34a; --ap-green-soft:#f0fdf4; --ap-amber-soft:#fffbeb; --ap-red:#dc2626; --ap-red-soft:#fef2f2; }
.ap-heading { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:20px; }
.ap-heading h1 { margin:4px 0 5px; color:#f8fafc; font-size:26px; font-weight:800; letter-spacing:-.025em; }
.ap-heading p { margin:0; color:var(--hp-muted); font-size:13px; }
.ap-eyebrow { color:#4ade80; font-size:10px; font-weight:800; letter-spacing:.11em; text-transform:uppercase; }
.ap-back { min-height:40px; display:inline-flex; align-items:center; gap:7px; padding:0 14px; border:1px solid var(--hp-border); border-radius:9px; color:var(--hp-muted); background:var(--hp-surface); font-size:12px; font-weight:700; text-decoration:none !important; }
.ap-back:hover { color:var(--hp-success); border-color:#86efac; background:var(--hp-success-soft); }
.ap-layout { display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:20px; align-items:start; }
@media(max-width:992px){ .ap-layout{ grid-template-columns:1fr; } }

.ap-card { background:var(--ap-surface); border:1px solid var(--ap-line); border-radius:14px; padding:20px; margin-bottom:16px; box-shadow:0 1px 2px rgba(15,23,42,.04), 0 8px 22px rgba(15,23,42,.035); }
.ap-card-title { font-size:11px; font-weight:800; color:var(--ap-muted); text-transform:uppercase; letter-spacing:.09em; margin-bottom:16px; display:flex; align-items:center; gap:7px; }
.ap-card-title i { color:var(--ap-green); }

.ap-field { display:flex; flex-direction:column; gap:5px; margin-bottom:14px; }
.ap-field label { font-size:12px; font-weight:700; color:var(--hp-ink) !important; }
.ap-field small { font-size:11px; color:var(--ap-muted) !important; line-height:1.45; }
.ap-field-row { display:grid; gap:14px; }
.ap-field-row.c2 { grid-template-columns:1fr 1fr; }

.ap-ctrl {
    height:42px; width:100%; padding:0 12px;
    border:1px solid var(--ap-line-strong); border-radius:9px;
    font-size:13px; color:var(--ap-ink) !important; background:var(--hp-surface) !important;
    transition:border-color .15s, box-shadow .15s;
    appearance:none;
}
.ap-ctrl:focus { outline:none; border-color:var(--ap-green); box-shadow:0 0 0 3px rgba(22,163,74,.14); }
.ap-ctrl.is-invalid { border-color:var(--ap-red); }

/* Input with button */
.ap-input-group { display:flex; gap:6px; }
.ap-input-group .ap-ctrl { flex:1; }

/* Buttons */
.ap-btn {
    min-height:42px; padding:0 13px; border-radius:9px; font-size:12px; font-weight:700;
    border:1px solid #86efac; background:var(--ap-green-soft); color:var(--hp-success);
    display:inline-flex; align-items:center; gap:5px; cursor:pointer;
    transition:background .15s; white-space:nowrap; flex-shrink:0;
}
.ap-btn:hover { background:var(--hp-success-soft); border-color:#4ade80; }
.ap-btn:disabled { opacity:.5; cursor:not-allowed; }
.ap-btn.gray { border-color:var(--ap-line-strong); background:var(--hp-surface); color:var(--hp-muted); }
.ap-btn.gray:hover { background:var(--hp-surface-2); border-color:#94a3b8; }

/* Feedback */
.ap-feedback { font-size:11px; padding:8px 10px; border-radius:8px; margin-top:6px; }
.ap-feedback.muted   { color:var(--ap-muted); background:var(--hp-surface-2); }
.ap-feedback.success { color:var(--hp-success); background:var(--hp-success-soft); }
.ap-feedback.warning { color:var(--hp-warning); background:var(--ap-amber-soft); }
.ap-feedback.danger  { color:var(--hp-danger); background:var(--ap-red-soft); }

/* Drop zone */
.ap-dropzone {
    border:1px dashed #94a3b8; border-radius:12px; min-height:240px;
    display:flex; align-items:center; justify-content:center;
    flex-direction:column; text-align:center; overflow:hidden;
    background:var(--hp-surface-2); transition:border-color .2s, background .2s; cursor:pointer; position:relative;
}
.ap-dropzone.drag-over { border-color:var(--ap-green); background:var(--ap-green-soft); }
.ap-dropzone img { width:100%; height:240px; object-fit:contain; border-radius:11px; padding:10px; }
.ap-dropzone-empty { padding:1.5rem 1rem; }
.ap-dropzone-empty i { font-size:30px; color:var(--hp-muted); margin-bottom:10px; display:block; }
.ap-dropzone-empty p { font-size:12px; color:var(--ap-muted); margin:0; line-height:1.5; }
.ap-dropzone-empty .dz-hint { font-size:11px; color:var(--hp-muted); margin-top:5px; }

/* OFF Results */
.off-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:8px; margin-top:10px; }
.off-card { border:1px solid var(--ap-line); border-radius:10px; overflow:hidden; cursor:pointer; transition:border-color .15s, box-shadow .15s, transform .15s; background:var(--hp-surface); text-align:left; }
.off-card:hover { border-color:#4ade80; box-shadow:0 0 0 3px rgba(22,163,74,.12); transform:translateY(-1px); }
.off-card img { width:100%; height:110px; object-fit:cover; display:block; background:var(--hp-surface-2); }
.off-card .oc-body { padding:7px 9px; }
.off-card .oc-title { font-size:11px; font-weight:600; color:var(--hp-ink); margin-bottom:2px; }
.off-card .oc-sub { font-size:10px; color:var(--hp-muted); line-height:1.3; }

/* Footer */
.ap-footer { display:flex; justify-content:flex-end; gap:8px; padding-top:.4rem; margin-bottom:1rem; }
.btn-ap-cancel { min-height:42px; padding:0 16px; border-radius:9px; font-size:13px; font-weight:700; cursor:pointer; border:1px solid var(--ap-line-strong); background:var(--hp-surface); color:var(--hp-muted); text-decoration:none; display:inline-flex; align-items:center; gap:6px; transition:background .15s, border-color .15s; }
.btn-ap-cancel:hover { background:var(--hp-surface-2); border-color:#94a3b8; color:var(--hp-ink); text-decoration:none; }
.btn-ap-save { min-height:42px; padding:0 17px; border-radius:9px; font-size:13px; font-weight:800; cursor:pointer; border:1px solid var(--ap-green); background:var(--ap-green); color:#fff; display:inline-flex; align-items:center; gap:6px; transition:background .15s, transform .15s; }
.btn-ap-save:hover { background:#15803d; border-color:#15803d; transform:translateY(-1px); }

/* Price prefix */
.ap-prefix-wrap { display:flex; gap:0; }
.ap-prefix { height:42px; padding:0 11px; border:1px solid var(--ap-line-strong); border-right:none; border-radius:9px 0 0 9px; background:var(--hp-surface-2); font-size:12px; font-weight:800; color:var(--hp-muted); display:flex; align-items:center; }
.ap-prefix + .ap-ctrl { border-radius:0 9px 9px 0; }

.ap-error { background:var(--ap-red-soft); border:1px solid #fecaca; border-radius:9px; padding:11px 14px; margin-bottom:16px; font-size:13px; color:var(--hp-danger); }
body.dark-mode .ap-form .ap-field label { color:var(--hp-ink) !important; }
body.dark-mode .ap-form .ap-field small { color:var(--hp-muted) !important; }
body.dark-mode .ap-form .ap-ctrl { color:var(--hp-ink) !important; background:var(--hp-surface) !important; }
@media (max-width:575px) { .ap-heading { align-items:flex-start; flex-direction:column; } .ap-back { align-self:stretch; justify-content:center; } .ap-field-row.c2 { grid-template-columns:1fr; gap:0; } .ap-card { padding:16px; } }
</style>

<form class="ap-form" action="{{ route('productos.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="imagen_open_food_facts_url" id="imagen_open_food_facts_url" value="{{ old('imagen_open_food_facts_url') }}">

    @if ($errors->any())
        <div class="ap-error">
            <i class="fas fa-exclamation-circle mr-1"></i>
            @foreach ($errors->all() as $error) {{ $error }}@if(!$loop->last) · @endif @endforeach
        </div>
    @endif

    <div class="ap-layout">

        {{-- ── Columna principal ── --}}
        <div>

            {{-- Identificación --}}
            <div class="ap-card">
                <div class="ap-card-title"><i class="fas fa-barcode"></i> Identificación</div>

                <div class="ap-field">
                    <label for="codigo_barras">Código de barras</label>
                    <div class="ap-input-group">
                        <input type="text" id="codigo_barras" name="codigo_barras"
                               class="ap-ctrl" value="{{ old('codigo_barras') }}"
                               placeholder="Ej. 7622210449283" inputmode="numeric" autocomplete="off">
                        <button type="button" class="ap-btn" id="buscarOpenFoodFactsBtn">
                            <i class="fas fa-search"></i> Buscar OFF
                        </button>
                    </div>
                    <small>Consulta Open Food Facts para traer nombre e imagen automáticamente.</small>
                    <div id="openFoodFactsFeedback" class="ap-feedback muted d-none"></div>
                </div>

                <div class="ap-field" style="margin-bottom:0">
                    <label for="nombre">Nombre del producto</label>
                    <div class="ap-input-group">
                        <input type="text" id="nombre" name="nombre"
                               class="ap-ctrl @error('nombre') is-invalid @enderror"
                               value="{{ old('nombre') }}" required
                               placeholder="Ej. Coca Cola, Oreo, Inka Cola">
                        <button type="button" class="ap-btn gray" id="buscarPorNombreBtn">
                            <i class="fas fa-images"></i> Imágenes
                        </button>
                    </div>
                    @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div id="openFoodFactsNameFeedback" class="ap-feedback muted d-none"></div>
                </div>
            </div>

            {{-- Precios y stock --}}
            <div class="ap-card">
                <div class="ap-card-title"><i class="fas fa-tag"></i> Precios y stock</div>

                <div class="ap-field-row c2" style="margin-bottom:8px">
                    <div class="ap-field">
                        <label for="precio">Precio de venta</label>
                        <div class="ap-prefix-wrap">
                            <span class="ap-prefix">S/</span>
                            <input type="number" id="precio" name="precio" step="0.01"
                                   class="ap-ctrl @error('precio') is-invalid @enderror"
                                   value="{{ old('precio') }}" required placeholder="0.00">
                        </div>
                        @error('precio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="ap-field">
                        <label for="precio_compra">Precio de compra</label>
                        <div class="ap-prefix-wrap">
                            <span class="ap-prefix">S/</span>
                            <input type="number" id="precio_compra" name="precio_compra" step="0.01"
                                   class="ap-ctrl @error('precio_compra') is-invalid @enderror"
                                   value="{{ old('precio_compra') }}" placeholder="0.00">
                        </div>
                        @error('precio_compra')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="ap-field-row c2">
                    <div class="ap-field" style="margin-bottom:0">
                        <label for="stock">Stock disponible</label>
                        <input type="number" id="stock" name="stock"
                               class="ap-ctrl @error('stock') is-invalid @enderror"
                               value="{{ old('stock') }}" required placeholder="Cantidad">
                        @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="ap-field" style="margin-bottom:0">
                        <label for="stock_maximo">Stock máximo</label>
                        <input type="number" id="stock_maximo" name="stock_maximo"
                               class="ap-ctrl @error('stock_maximo') is-invalid @enderror"
                               value="{{ old('stock_maximo') }}" placeholder="Opcional">
                        @error('stock_maximo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- Clasificación --}}
            <div class="ap-card">
                <div class="ap-card-title"><i class="fas fa-layer-group"></i> Clasificación</div>

                <div class="ap-field-row c2">
                    <div class="ap-field">
                        <label for="categoria_id">Categoría</label>
                        <select id="categoria_id" name="categoria_id" class="ap-ctrl">
                            <option value="">Sin categoría</option>
                            @foreach($categorias as $categoria)
                                <option value="{{ $categoria->id }}"
                                    {{ old('categoria_id') == $categoria->id ? 'selected' : '' }}>
                                    {{ $categoria->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ap-field">
                        <label for="fecha_vencimiento">Fecha de vencimiento</label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento"
                               class="ap-ctrl" value="{{ old('fecha_vencimiento') }}">
                    </div>
                </div>
            </div>

        </div>

        {{-- ── Sidebar imagen ── --}}
        <div>
            <div class="ap-card">
                <div class="ap-card-title"><i class="fas fa-image"></i> Imagen del producto</div>

                <div class="ap-dropzone" id="uploadArea" tabindex="0">
                    <img src="" id="imagePreview" alt="Preview" class="d-none">
                    <div id="dropzoneEmpty" class="ap-dropzone-empty">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p><strong style="font-size:12px;color:var(--hp-muted);display:block;margin-bottom:3px">Arrastra la imagen aquí</strong>
                        o haz clic para seleccionar</p>
                        <p class="dz-hint">JPG, PNG, WEBP · Máx. 2 MB</p>
                    </div>
                    <input type="file" name="imagen" id="imagen" class="d-none" accept="image/*">
                </div>

                <div id="imageFileMeta" class="d-none" style="font-size:10px;color:var(--hp-muted);margin-top:6px;text-align:center"></div>

                <div id="offResults" class="off-grid d-none"></div>
            </div>
        </div>

    </div>

    <div class="ap-footer">
        <a href="{{ route('productos.index') }}" class="btn-ap-cancel">Cancelar</a>
        <button type="submit" class="btn-ap-save">
            <i class="fas fa-save"></i> Guardar producto
        </button>
    </div>
</form>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var uploadArea    = document.getElementById('uploadArea');
    var fileInput     = document.getElementById('imagen');
    var imgPreview    = document.getElementById('imagePreview');
    var dzEmpty       = document.getElementById('dropzoneEmpty');
    var fileMeta      = document.getElementById('imageFileMeta');
    var barcodeInput  = document.getElementById('codigo_barras');
    var nameInput     = document.getElementById('nombre');
    var lookupBtn     = document.getElementById('buscarOpenFoodFactsBtn');
    var nameBtn       = document.getElementById('buscarPorNombreBtn');
    var lookupFb      = document.getElementById('openFoodFactsFeedback');
    var nameFb        = document.getElementById('openFoodFactsNameFeedback');
    var offUrlInput   = document.getElementById('imagen_open_food_facts_url');
    var offResults    = document.getElementById('offResults');
    var offLookupUrl  = @json(route('productos.open-food-facts.lookup'));
    var offSearchUrl  = @json(route('productos.open-food-facts.search'));

    function setFb(el, msg, tone) {
        if (!el) return;
        if (!msg) { el.classList.add('d-none'); return; }
        el.textContent = msg;
        el.className = 'ap-feedback ' + (tone || 'muted');
    }

    function showPreview(src, meta) {
        imgPreview.src = src;
        imgPreview.classList.remove('d-none');
        dzEmpty.classList.add('d-none');
        if (meta) { fileMeta.textContent = meta; fileMeta.classList.remove('d-none'); }
        else fileMeta.classList.add('d-none');
    }

    function clearPreview() {
        imgPreview.classList.add('d-none');
        imgPreview.src = '';
        dzEmpty.classList.remove('d-none');
        fileMeta.classList.add('d-none');
    }

    function clearResults() {
        offResults.innerHTML = '';
        offResults.classList.add('d-none');
    }

    function esc(v) {
        return String(v||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function normalizeBarcode(v) { return (v||'').replace(/\D+/g,''); }

    function applyProduct(p) {
        if (p.codigo_barras) barcodeInput.value = normalizeBarcode(p.codigo_barras);
        if (p.nombre) nameInput.value = p.nombre;
        if (p.imagen_url) {
            offUrlInput.value = p.imagen_url;
            showPreview(p.imagen_url, '↓ Se descargará al guardar');
        }
        setFb(nameFb, 'Imagen seleccionada. Guarda para aplicarla.', 'success');
    }

    function renderResults(items) {
        if (!items.length) { clearResults(); setFb(nameFb, 'No encontré imágenes para ese nombre.', 'warning'); return; }
        offResults.innerHTML = items.map(function(item) {
            return '<div class="off-card" data-barcode="'+esc(item.codigo_barras||'')+'" data-name="'+esc(item.nombre||'')+'" data-image="'+esc(item.imagen_url||'')+'">' +
                '<img src="'+esc(item.imagen_url||'')+'" alt="'+esc(item.nombre||'')+'">' +
                '<div class="oc-body"><div class="oc-title">'+esc(item.nombre||'Producto')+'</div>' +
                '<div class="oc-sub">'+(item.marca?'Marca: '+esc(item.marca)+'<br>':'')+(item.codigo_barras?esc(item.codigo_barras):'Sin código')+'</div></div></div>';
        }).join('');
        offResults.classList.remove('d-none');
        offResults.querySelectorAll('.off-card').forEach(function(card) {
            card.addEventListener('click', function() {
                applyProduct({ codigo_barras: this.dataset.barcode, nombre: this.dataset.name, imagen_url: this.dataset.image });
                clearResults();
            });
        });
    }

    // File input
    uploadArea.addEventListener('click', function(e) {
        if (e.target !== fileInput) fileInput.click();
    });

    fileInput.addEventListener('change', function() {
        var file = this.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function(e) {
            showPreview(e.target.result, file.name + ' · ' + (file.size/1024).toFixed(1) + ' KB');
            offUrlInput.value = '';
        };
        reader.readAsDataURL(file);
    });

    ['dragenter','dragover'].forEach(function(ev) {
        uploadArea.addEventListener(ev, function(e) { e.preventDefault(); uploadArea.classList.add('drag-over'); });
    });
    ['dragleave','dragend','drop'].forEach(function(ev) {
        uploadArea.addEventListener(ev, function(e) { e.preventDefault(); uploadArea.classList.remove('drag-over'); });
    });
    uploadArea.addEventListener('drop', function(e) {
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });

    // Barcode lookup
    lookupBtn && lookupBtn.addEventListener('click', async function() {
        var barcode = normalizeBarcode(barcodeInput.value || '');
        if (!barcode) { setFb(lookupFb, 'Ingresa un código de barras primero.', 'warning'); return; }
        lookupBtn.disabled = true;
        setFb(lookupFb, 'Buscando ' + barcode + ' en Open Food Facts…', 'muted');
        try {
            var res = await fetch(offLookupUrl + '?barcode=' + encodeURIComponent(barcode), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var payload = await res.json();
            if (!res.ok) throw new Error(payload.message || 'Error al consultar.');
            var p = payload.data || {};
            barcodeInput.value = p.codigo_barras || barcode;
            if (p.nombre) nameInput.value = p.nombre;
            if (p.imagen_url) { offUrlInput.value = p.imagen_url; showPreview(p.imagen_url, '↓ Se descargará al guardar'); }
            var det = [p.nombre, p.marca].filter(Boolean).join(' — ');
            setFb(lookupFb, det ? 'Encontrado: ' + det : 'Producto encontrado en Open Food Facts.', 'success');
        } catch(err) {
            setFb(lookupFb, err.message || 'No se pudo consultar Open Food Facts.', 'danger');
        } finally {
            lookupBtn.disabled = false;
        }
    });

    // Name search
    nameBtn && nameBtn.addEventListener('click', async function() {
        var q = (nameInput.value || '').trim();
        if (!q) { setFb(nameFb, 'Escribe el nombre primero.', 'warning'); return; }
        nameBtn.disabled = true;
        clearResults();
        setFb(nameFb, 'Buscando imágenes para "' + q + '"…', 'muted');
        try {
            var res = await fetch(offSearchUrl + '?q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var payload = await res.json();
            if (!res.ok) throw new Error(payload.message || 'Error al buscar.');
            var items = payload.data || [];
            renderResults(items);
            if (items.length) setFb(nameFb, items.length + ' imagen' + (items.length>1?'es':'') + ' — elige una.', 'success');
        } catch(err) {
            clearResults();
            setFb(nameFb, err.message || 'No se pudo buscar por nombre.', 'danger');
        } finally {
            nameBtn.disabled = false;
        }
    });

    barcodeInput && barcodeInput.addEventListener('input', function() { this.value = normalizeBarcode(this.value); });
    nameInput && nameInput.addEventListener('input', function() { setFb(nameFb,'','muted'); clearResults(); });
});
</script>
@stop

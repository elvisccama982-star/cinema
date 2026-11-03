<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('catForm');
    const $modal = window.jQuery ? window.jQuery('#catModal') : null;

    function abrir(modo, datos) {
        if (!form || !$modal) return;
        const editar = modo === 'editar';
        form.action = editar ? datos.url : form.dataset.store;
        document.getElementById('catMethod').value = editar ? 'PUT' : 'POST';
        document.getElementById('catModo').value = modo;
        document.getElementById('catId').value = editar ? datos.id : '';
        document.getElementById('catNombre').value = datos.nombre || '';
        document.getElementById('catModalTitle').textContent = editar ? 'Editar categoría' : 'Nueva categoría';
        document.getElementById('catHint').textContent = editar ? form.dataset.hintEditar : form.dataset.hintCrear;
        const icono = document.getElementById('catModalIcon');
        icono.className = 'cat-sq ' + (editar ? 'cat-sq--orange' : 'cat-sq--blue');
        icono.innerHTML = '<i class="fas ' + (editar ? 'fa-pen' : 'fa-plus') + '"></i>';
        $modal.modal('show');
    }

    if ($modal) {
        $modal.on('shown.bs.modal', function () {
            const input = document.getElementById('catNombre');
            input.focus();
            input.select();
        });
        $modal.on('hidden.bs.modal', function () {
            form.querySelectorAll('.cat-error').forEach(function (e) { e.remove(); });
        });
    }

    document.querySelectorAll('[data-cat-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            abrir(this.dataset.catOpen, { id: this.dataset.id, url: this.dataset.url, nombre: this.dataset.name });
        });
    });

    // Evita doble envío
    if (form) {
        form.addEventListener('submit', function () {
            const btn = document.getElementById('catSubmit');
            btn.disabled = true;
            btn.style.opacity = .6;
        });
    }

    // Búsqueda instantánea
    const buscar = document.getElementById('cat-buscar');
    if (buscar) {
        const sinResultados = document.getElementById('cat-sin-resultados');
        const normalizar = function (t) { return t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim(); };
        buscar.addEventListener('input', function () {
            const q = normalizar(this.value);
            let visibles = 0;
            document.querySelectorAll('.cat-card').forEach(function (card) {
                const ok = !q || normalizar(card.dataset.nombre).includes(q);
                card.hidden = !ok;
                if (ok) visibles++;
            });
            sinResultados.hidden = visibles > 0;
        });
    }

    // Confirmación al eliminar
    document.querySelectorAll('.cat-delete').forEach(function (f) {
        f.addEventListener('submit', function (event) {
            event.preventDefault();
            Swal.fire({
                title: '¿Eliminar ' + f.dataset.name + '?',
                text: @json($textoEliminar),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ff3b30',
                confirmButtonText: 'Eliminar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true
            }).then(function (r) { if (r.isConfirmed) f.submit(); });
        });
    });

    // Reabre el modal correcto si hubo un error, o lo abre desde un enlace (?nueva=1 / ?editar=ID)
    @if ($modalConError === 'editar' && ctype_digit((string) old('_id')))
        abrir('editar', { id: @json(old('_id')), url: @json(route($rutaEditar, (int) old('_id'))), nombre: @json(old('nombre')) });
    @elseif ($modalConError)
        abrir('crear', { nombre: @json(old('nombre')) });
    @elseif (request('nueva'))
        abrir('crear', {});
    @elseif (request('editar'))
        (function () {
            const btn = document.querySelector('[data-cat-open="editar"][data-id="' + @json((string) request('editar')) + '"]');
            if (btn) btn.click();
        })();
    @endif
});
</script>

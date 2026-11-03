<div class="modal fade" id="catModal" tabindex="-1" role="dialog" aria-labelledby="catModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ $rutaGuardar }}" class="modal-content cat-modal" id="catForm"
              data-store="{{ $rutaGuardar }}" data-hint-crear="{{ $pistaCrear }}" data-hint-editar="{{ $pistaEditar }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="catMethod">
            <input type="hidden" name="_modal" value="crear" id="catModo">
            <input type="hidden" name="_id" value="" id="catId">

            <div class="cat-modal__head">
                <span class="cat-sq cat-sq--blue" id="catModalIcon"><i class="fas fa-plus"></i></span>
                <h2 id="catModalTitle">Nueva categoría</h2>
                <button type="button" class="cat-modal__close" data-dismiss="modal" aria-label="Cerrar"><i class="fas fa-times"></i></button>
            </div>
            <div class="cat-modal__body">
                <label class="cat-field">
                    <span>Nombre</span>
                    <input type="text" name="nombre" id="catNombre" maxlength="100" placeholder="{{ $ejemplo }}" required autocomplete="off">
                </label>
                @error('nombre')<div class="cat-error">{{ $message }}</div>@enderror
                <p class="cat-hint" id="catHint">{{ $pistaCrear }}</p>
            </div>
            <div class="cat-modal__foot">
                <button type="button" class="cat-btn cat-btn--gray" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="cat-btn cat-btn--primary" id="catSubmit"><i class="fas fa-check"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

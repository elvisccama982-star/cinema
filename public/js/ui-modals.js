/* Comportamiento común de los modales de toda la app. */
(function () {
    if (!window.jQuery) return;

    function preparar(modal) {
        modal.querySelectorAll('.close, .btn-close').forEach(function (btn) {
            if (!btn.getAttribute('aria-label')) btn.setAttribute('aria-label', 'Cerrar');
        });
    }

    // Foco en el primer campo al abrir, para escribir de inmediato
    jQuery(document).on('shown.bs.modal', '.modal', function () {
        preparar(this);
        if (this.contains(document.activeElement) && document.activeElement !== this) return;
        const campo = this.querySelector('.modal-body input:not([type=hidden]):not([type=radio]):not([type=checkbox]):not(:disabled):not([readonly]), .modal-body textarea:not(:disabled):not([readonly])');
        if (campo && window.innerWidth >= 576) campo.focus();
    });

    // Evita enviar dos veces (cobros, eliminaciones). Se escucha al final para
    // respetar a las pantallas que validan o envían por su cuenta (preventDefault).
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!form.closest || !form.closest('.modal') || form.target === '_blank') return;
        const boton = event.submitter || form.querySelector('[type=submit]');
        if (!boton) return;
        // En el siguiente ciclo: el navegador ya incluyó su name/value y los demás
        // manejadores (AJAX o validación propia) ya decidieron si cancelan el envío.
        setTimeout(function () {
            if (event.defaultPrevented) return;
            boton.disabled = true;
            boton.classList.add('is-sending');
            // Si la respuesta no cambia de página (una descarga), el botón vuelve a funcionar
            setTimeout(function () {
                boton.disabled = false;
                boton.classList.remove('is-sending');
            }, 10000);
        }, 0);
    });

    // Al volver con el botón "atrás" el formulario debe poder enviarse otra vez
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.modal .btn.is-sending').forEach(function (boton) {
            boton.disabled = false;
            boton.classList.remove('is-sending');
        });
    });
})();

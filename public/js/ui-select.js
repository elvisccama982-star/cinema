/* Lista desplegable moderna para los <select> de toda la app.
   El <select> real sigue siendo el control: conserva su valor, validación y eventos,
   así que las pantallas no cambian. Solo se reemplaza la lista que abre el navegador.
   En celulares se deja la lista nativa del sistema, que ya es cómoda al tacto. */
(function () {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    const BUSCADOR_DESDE = 8;
    const ALTO_MAXIMO = 320;

    let select = null;
    let pop = null;
    let lista = null;
    let buscador = null;
    let activo = null;
    let tecleado = '';
    let tecleadoHasta = 0;

    function admite(el) {
        return el instanceof HTMLSelectElement
            && !el.multiple
            && el.size <= 1
            && !el.matches(':disabled')
            && !el.hasAttribute('readonly')
            && !el.hasAttribute('data-native')
            && !el.classList.contains('select2-hidden-accessible');
    }

    const normalizar = function (t) {
        return (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    };

    /* ── Construcción ── */
    function fila(option) {
        const el = document.createElement('div');
        el.className = 'uis-opt';
        el.setAttribute('role', 'option');
        el.dataset.index = option.index;
        el.setAttribute('aria-selected', option.selected ? 'true' : 'false');
        if (option.selected) el.classList.add('is-selected');
        if (option.disabled) {
            el.classList.add('is-disabled');
            el.setAttribute('aria-disabled', 'true');
        }
        const texto = document.createElement('span');
        texto.className = 'uis-opt__text';
        texto.textContent = option.text;
        el.appendChild(texto);
        const check = document.createElement('i');
        check.className = 'bi bi-check-lg';
        check.setAttribute('aria-hidden', 'true');
        el.appendChild(check);
        return el;
    }

    function visible(option) {
        return !option.hidden && option.style.display !== 'none';
    }

    function construir() {
        Array.from(select.children).forEach(function (nodo) {
            if (nodo.tagName === 'OPTION') {
                if (visible(nodo)) lista.appendChild(fila(nodo));
                return;
            }
            if (nodo.tagName !== 'OPTGROUP') return;
            const opciones = Array.from(nodo.children).filter(visible);
            if (!opciones.length) return;
            const titulo = document.createElement('div');
            titulo.className = 'uis-group';
            titulo.textContent = nodo.label;
            lista.appendChild(titulo);
            opciones.forEach(function (option) {
                const el = fila(option);
                if (option.disabled || nodo.disabled) el.classList.add('is-disabled');
                lista.appendChild(el);
            });
        });
        const vacio = document.createElement('div');
        vacio.className = 'uis-empty';
        vacio.textContent = 'Sin resultados';
        vacio.hidden = lista.querySelector('.uis-opt') !== null;
        lista.appendChild(vacio);
    }

    /* ── Abrir y cerrar ── */
    function abrir(el) {
        cerrar();
        select = el;
        pop = document.createElement('div');
        pop.className = 'uis-pop';
        lista = document.createElement('div');
        lista.className = 'uis-list';
        lista.setAttribute('role', 'listbox');
        const nombre = el.getAttribute('aria-label') || (el.labels && el.labels[0] ? el.labels[0].textContent.trim() : '');
        if (nombre) lista.setAttribute('aria-label', nombre);
        construir();

        if (lista.querySelectorAll('.uis-opt').length > BUSCADOR_DESDE) {
            const caja = document.createElement('label');
            caja.className = 'uis-search';
            caja.innerHTML = '<i class="bi bi-search" aria-hidden="true"></i>';
            buscador = document.createElement('input');
            buscador.type = 'text';
            buscador.placeholder = 'Buscar';
            buscador.autocomplete = 'off';
            buscador.setAttribute('aria-label', 'Buscar opción');
            buscador.addEventListener('input', filtrar);
            caja.appendChild(buscador);
            pop.appendChild(caja);
        }
        pop.appendChild(lista);

        // Dentro de un modal debe colgar de él para no chocar con su control del foco
        (el.closest('.modal, .swal2-container') || document.body).appendChild(pop);

        pop.addEventListener('click', alHacerClic);
        pop.addEventListener('mouseover', alPasar);
        // Los menús de la pantalla no deben tomar esto como un clic fuera de ellos
        pop.addEventListener('mousedown', function (event) { event.stopPropagation(); });
        pop.addEventListener('click', function (event) { event.stopPropagation(); });

        colocar();
        marcar(lista.querySelector('.uis-opt.is-selected:not(.is-disabled)') || visibles()[0] || null, 'center');
        el.setAttribute('aria-expanded', 'true');
        el.classList.add('uis-is-open');
        (buscador || el).focus({ preventScroll: true });
        pop.classList.add('is-in');
    }

    function cerrar(devolverFoco) {
        if (!pop) return;
        const anterior = select;
        pop.remove();
        pop = lista = buscador = activo = select = null;
        anterior.setAttribute('aria-expanded', 'false');
        anterior.classList.remove('uis-is-open');
        if (devolverFoco) anterior.focus({ preventScroll: true });
    }

    function colocar() {
        const margen = 8;
        const caja = select.getBoundingClientRect();
        const anchoMax = Math.min(420, window.innerWidth - margen * 2);
        pop.style.left = '0px';
        pop.style.top = '0px';
        pop.style.minWidth = Math.min(caja.width, anchoMax) + 'px';
        pop.style.maxWidth = anchoMax + 'px';

        // Un contenedor con transform desplaza el origen de position: fixed
        const origen = pop.getBoundingClientRect();
        const extra = buscador ? buscador.parentElement.offsetHeight + 6 : 0;
        const abajo = window.innerHeight - caja.bottom - margen - 6;
        const arriba = caja.top - margen - 6;
        const natural = lista.scrollHeight + extra + 10;
        const haciaArriba = abajo < Math.min(natural, 220) && arriba > abajo;
        const alto = Math.min(natural, ALTO_MAXIMO + extra, haciaArriba ? arriba : abajo);

        lista.style.maxHeight = Math.max(80, alto - extra - 10) + 'px';
        const final = pop.getBoundingClientRect();
        const izquierda = Math.max(margen, Math.min(caja.left, window.innerWidth - final.width - margen));
        const superior = haciaArriba ? caja.top - 6 - final.height : caja.bottom + 6;
        pop.style.left = (izquierda - origen.left) + 'px';
        pop.style.top = (superior - origen.top) + 'px';
        pop.classList.toggle('is-up', haciaArriba);
    }

    /* ── Selección ── */
    function visibles() {
        return Array.from(lista.querySelectorAll('.uis-opt:not(.is-disabled):not([hidden])'));
    }

    function marcar(el, bloque) {
        if (activo) activo.classList.remove('is-active');
        activo = el;
        if (!el) return;
        el.classList.add('is-active');
        if (!bloque) return;
        // Sin scrollIntoView: no debe mover la página, solo la lista
        if (bloque === 'center') {
            lista.scrollTop = el.offsetTop - (lista.clientHeight - el.offsetHeight) / 2;
        } else if (el.offsetTop < lista.scrollTop) {
            lista.scrollTop = el.offsetTop - 4;
        } else if (el.offsetTop + el.offsetHeight > lista.scrollTop + lista.clientHeight) {
            lista.scrollTop = el.offsetTop + el.offsetHeight - lista.clientHeight + 4;
        }
    }

    function elegir(el) {
        const destino = select;
        const indice = Number(el.dataset.index);
        cerrar(true);
        if (destino.selectedIndex === indice) return;
        destino.selectedIndex = indice;
        destino.dispatchEvent(new Event('input', { bubbles: true }));
        destino.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function alHacerClic(event) {
        const el = event.target.closest('.uis-opt');
        if (el && !el.classList.contains('is-disabled')) elegir(el);
    }

    function alPasar(event) {
        const el = event.target.closest('.uis-opt');
        if (el && !el.classList.contains('is-disabled') && el !== activo) marcar(el);
    }

    function filtrar() {
        const q = normalizar(buscador.value);
        lista.querySelectorAll('.uis-opt').forEach(function (el) {
            el.hidden = q !== '' && !normalizar(el.textContent).includes(q);
        });
        lista.querySelectorAll('.uis-group').forEach(function (titulo) {
            let sig = titulo.nextElementSibling;
            let hay = false;
            while (sig && sig.classList.contains('uis-opt')) {
                if (!sig.hidden) hay = true;
                sig = sig.nextElementSibling;
            }
            titulo.hidden = !hay;
        });
        const opciones = visibles();
        lista.querySelector('.uis-empty').hidden = opciones.length > 0;
        marcar(opciones[0] || null, 'near');
    }

    function mover(paso) {
        const opciones = visibles();
        if (!opciones.length) return;
        const actual = opciones.indexOf(activo);
        const siguiente = actual === -1 ? 0 : Math.max(0, Math.min(opciones.length - 1, actual + paso));
        marcar(opciones[siguiente], 'near');
    }

    function buscarAlTeclear(letra) {
        const ahora = Date.now();
        tecleado = (ahora > tecleadoHasta ? '' : tecleado) + normalizar(letra);
        tecleadoHasta = ahora + 700;
        const hallada = visibles().find(function (el) { return normalizar(el.textContent).startsWith(tecleado); });
        if (hallada) marcar(hallada, 'near');
    }

    /* ── Ratón ── */
    document.addEventListener('mousedown', function (event) {
        if (event.button !== 0) return;
        if (pop && pop.contains(event.target)) {
            // El foco se queda donde está, salvo al escribir en el buscador
            if (event.target !== buscador) event.preventDefault();
            return;
        }
        const objetivo = event.target;
        if (pop && objetivo === select) {
            event.preventDefault();
            cerrar(true);
            return;
        }
        cerrar();
        if (admite(objetivo)) {
            event.preventDefault();
            abrir(objetivo);
        }
    }, true);

    /* ── Teclado ── */
    document.addEventListener('keydown', function (event) {
        if (!pop) {
            const abre = event.key === ' ' || event.key === 'F4'
                || (event.altKey && (event.key === 'ArrowDown' || event.key === 'ArrowUp'));
            if (abre && admite(event.target)) {
                event.preventDefault();
                abrir(event.target);
            }
            return;
        }

        const escribiendo = event.target === buscador;
        switch (event.key) {
            case 'Escape':
                event.preventDefault();
                event.stopPropagation();
                cerrar(true);
                return;
            case 'Tab':
                cerrar(true);
                return;
            case 'ArrowDown':
            case 'ArrowUp':
                event.preventDefault();
                mover(event.key === 'ArrowDown' ? 1 : -1);
                return;
            case 'PageDown':
            case 'PageUp':
                event.preventDefault();
                mover(event.key === 'PageDown' ? 6 : -6);
                return;
            case 'Enter':
                event.preventDefault();
                event.stopPropagation();
                if (activo) elegir(activo);
                return;
            case 'Home':
            case 'End':
                if (escribiendo) return;
                event.preventDefault();
                mover(event.key === 'End' ? Infinity : -Infinity);
                return;
            case ' ':
                if (escribiendo) return;
                event.preventDefault();
                if (activo) elegir(activo);
                return;
        }
        if (!escribiendo && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
            event.preventDefault();
            buscarAlTeclear(event.key);
        }
    }, true);

    /* ── La lista se cierra si lo que tiene debajo se mueve o desaparece ── */
    window.addEventListener('scroll', function (event) {
        if (pop && !pop.contains(event.target)) cerrar();
    }, true);
    window.addEventListener('resize', function () { cerrar(); });
    window.addEventListener('pagehide', function () { cerrar(); });
    window.addEventListener('blur', function () { cerrar(); });
    if (window.jQuery) {
        jQuery(document).on('hide.bs.modal', '.modal', function () { cerrar(); });
    }
})();

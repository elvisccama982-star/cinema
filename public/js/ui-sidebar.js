/* Panel lateral: grupos plegables, buscador (Ctrl+K) y modo compacto. */
(function () {
    const sidebar = document.getElementById('hp-sidebar');
    const nav = document.getElementById('sbNav');
    if (!sidebar || !nav) return;

    const root = document.documentElement;
    const grupos = Array.from(nav.querySelectorAll('[data-sb-group]'));
    const esEscritorio = function () { return window.matchMedia('(min-width: 992px)').matches; };
    const esCompacto = function () { return esEscritorio() && root.dataset.hpSidebar === 'compact'; };

    function guardar(clave, valor, almacen) {
        try { (almacen || localStorage).setItem(clave, valor); } catch (error) { /* preferencia opcional */ }
    }

    /* ── Grupos plegables ── */
    function recordarGrupos() {
        // El grupo de la pantalla actual se abre siempre: no hace falta recordarlo
        const abiertos = grupos
            .filter(function (g) { return g.classList.contains('is-open') && !g.classList.contains('is-active'); })
            .map(function (g) { return g.dataset.sbGroup; });
        guardar('hp-sidebar-groups', JSON.stringify(abiertos));
    }

    grupos.forEach(function (grupo) {
        const boton = grupo.querySelector('.hp-nav-link--parent');
        boton.addEventListener('click', function () {
            if (esCompacto()) {
                const yaAbierto = grupo.classList.contains('is-flyout');
                cerrarFlotantes();
                if (!yaAbierto) abrirFlotante(grupo);
                return;
            }
            const abierto = grupo.classList.toggle('is-open');
            boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            recordarGrupos();
        });

        grupo.addEventListener('mouseenter', function () {
            if (esCompacto()) { cerrarFlotantes(); abrirFlotante(grupo); }
        });
        grupo.addEventListener('mouseleave', function () {
            if (esCompacto()) grupo.classList.remove('is-flyout');
        });
    });

    /* ── Menú flotante del modo compacto ── */
    function abrirFlotante(grupo) {
        const caja = grupo.getBoundingClientRect();
        const alto = 44 + grupo.querySelectorAll('.hp-nav-link--child').length * 38;
        grupo.style.setProperty('--sb-fly-top', Math.max(8, Math.min(caja.top - 8, window.innerHeight - alto - 8)) + 'px');
        grupo.classList.add('is-flyout');
    }
    function cerrarFlotantes() {
        grupos.forEach(function (g) { g.classList.remove('is-flyout'); });
    }
    nav.addEventListener('scroll', cerrarFlotantes, { passive: true });
    document.addEventListener('click', function (event) {
        if (!sidebar.contains(event.target)) cerrarFlotantes();
    });

    /* ── Modo compacto: el botón de menú de la barra superior lo alterna en escritorio ── */
    const alternar = document.querySelector('[data-hp-sidebar-toggle]');
    if (alternar) {
        alternar.addEventListener('click', function () {
            if (!esEscritorio()) return;
            document.body.classList.remove('hp-sidebar-open');
            cerrarFlotantes();
            if (root.dataset.hpSidebar === 'compact') {
                delete root.dataset.hpSidebar;
                guardar('hp-sidebar-mode', 'full');
            } else {
                root.dataset.hpSidebar = 'compact';
                guardar('hp-sidebar-mode', 'compact');
            }
        });
    }

    /* ── Buscador ── */
    const buscador = document.getElementById('sbSearch');
    const sinResultados = document.getElementById('sbEmpty');
    const normalizar = function (t) {
        return (t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    };
    const textoDe = function (el) {
        const label = el.querySelector('.hp-nav-link__label');
        return normalizar(label ? label.textContent : '');
    };

    function filtrar() {
        const q = normalizar(buscador.value);
        sidebar.classList.toggle('is-searching', q !== '');
        let visibles = 0;

        nav.querySelectorAll('.hp-nav-link--single').forEach(function (el) {
            const ok = !q || textoDe(el).includes(q);
            el.toggleAttribute('data-sb-hidden', !ok);
            if (ok) visibles++;
        });

        grupos.forEach(function (grupo) {
            const nombre = textoDe(grupo.querySelector('.hp-nav-link--parent'));
            const coincideGrupo = q !== '' && nombre.includes(q);
            let hijos = 0;
            grupo.querySelectorAll('.hp-nav-link--child').forEach(function (el) {
                const ok = !q || coincideGrupo || textoDe(el).includes(q);
                el.toggleAttribute('data-sb-hidden', !ok);
                if (ok) hijos++;
            });
            grupo.toggleAttribute('data-sb-hidden', hijos === 0);
            visibles += hijos;
        });

        // Un título sin opciones visibles debajo se oculta
        nav.querySelectorAll('.hp-nav-heading').forEach(function (titulo) {
            let sig = titulo.nextElementSibling;
            let hay = false;
            while (sig && !sig.classList.contains('hp-nav-heading') && !sig.classList.contains('sb-empty')) {
                if (!sig.hasAttribute('data-sb-hidden')) hay = true;
                sig = sig.nextElementSibling;
            }
            titulo.toggleAttribute('data-sb-hidden', !hay);
        });

        sinResultados.hidden = visibles > 0;
    }

    function primerResultado() {
        return Array.from(nav.querySelectorAll('a.hp-nav-link')).find(function (a) {
            return !a.hasAttribute('data-sb-hidden') && !(a.closest('[data-sb-group]') || a).hasAttribute('data-sb-hidden');
        });
    }

    buscador.addEventListener('input', filtrar);
    buscador.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            const destino = primerResultado();
            if (destino && buscador.value.trim() !== '') window.location.href = destino.href;
        } else if (event.key === 'Escape') {
            event.stopPropagation();
            buscador.value = '';
            filtrar();
            buscador.blur();
        }
    });

    // Ctrl+K / Cmd+K abre el buscador desde cualquier pantalla
    document.addEventListener('keydown', function (event) {
        if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 'k') return;
        if (document.querySelector('.modal.show, .swal2-container')) return;
        event.preventDefault();
        if (esCompacto()) {
            delete root.dataset.hpSidebar;
            guardar('hp-sidebar-mode', 'full');
        }
        if (!esEscritorio()) document.body.classList.add('hp-sidebar-open');
        buscador.focus();
        buscador.select();
    });

    /* ── Scroll: se conserva entre páginas y la opción actual queda a la vista ── */
    window.addEventListener('pagehide', function () {
        guardar('hp-sidebar-scroll', String(nav.scrollTop), sessionStorage);
    });
    const actual = nav.querySelector('.is-current');
    if (actual) {
        const a = actual.getBoundingClientRect();
        const n = nav.getBoundingClientRect();
        if (a.top < n.top || a.bottom > n.bottom) actual.scrollIntoView({ block: 'center' });
    }
})();

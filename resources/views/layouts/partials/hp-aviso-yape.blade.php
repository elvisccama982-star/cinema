{{-- Aviso emergente cuando la app del celular de caja registra un Yape --}}
<div class="hp-yape-avisos" id="hp-yape-avisos" aria-live="polite"
     data-url="{{ route('yapes.nuevos') }}" data-lista="{{ route('yapes.index') }}"></div>

<style>
    .hp-yape-avisos { position: fixed; top: 74px; right: 18px; z-index: 2000; display: grid; gap: 10px; width: min(360px, calc(100vw - 24px)); pointer-events: none; }
    .hp-yape-aviso { position: relative; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 12px; padding: 14px 14px 14px 16px; border-radius: 18px; background: var(--hp-surface, #fff); box-shadow: 0 18px 40px rgba(15, 23, 42, .18), 0 2px 6px rgba(15, 23, 42, .08); color: var(--hp-ink); text-decoration: none !important; pointer-events: auto; cursor: pointer; overflow: hidden; animation: hpYapeEntra .35s cubic-bezier(.2, .9, .3, 1.2); }
    .hp-yape-aviso.is-saliendo { animation: hpYapeSale .25s ease-in forwards; }
    .hp-yape-aviso__icono { display: grid; place-items: center; width: 44px; height: 44px; border-radius: 14px; background: linear-gradient(135deg, #742284, #a13bb8); color: #fff; font-size: 20px; }
    .hp-yape-aviso__titulo { display: flex; justify-content: space-between; gap: 8px; color: var(--hp-muted); font-size: 12.5px; font-weight: 600; }
    .hp-yape-aviso__monto { display: block; color: var(--hp-success, #16a34a); font-size: 22px; font-weight: 800; line-height: 1.15; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .hp-yape-aviso__de { display: block; overflow: hidden; color: var(--hp-ink); font-size: 13.5px; white-space: nowrap; text-overflow: ellipsis; }
    .hp-yape-aviso__cerrar { align-self: start; display: grid; place-items: center; width: 26px; height: 26px; border: 0; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 13px; cursor: pointer; }
    .hp-yape-aviso__barra { position: absolute; left: 0; bottom: 0; height: 3px; background: #a13bb8; animation: hpYapeTiempo linear forwards; }
    .hp-yape-aviso:hover .hp-yape-aviso__barra { animation-play-state: paused; }
    @keyframes hpYapeEntra { from { opacity: 0; transform: translateX(40px) scale(.96); } to { opacity: 1; transform: none; } }
    @keyframes hpYapeSale { to { opacity: 0; transform: translateX(40px); } }
    @keyframes hpYapeTiempo { from { width: 100%; } to { width: 0; } }
    @media (max-width: 767.98px) { .hp-yape-avisos { top: 64px; right: 12px; } }
    @media (prefers-reduced-motion: reduce) { .hp-yape-aviso, .hp-yape-aviso.is-saliendo { animation: none; } }
</style>

<script>
    (function () {
        const caja = document.getElementById('hp-yape-avisos');
        if (!caja || !window.fetch) return;
        const CLAVE = 'hpYapeUltimo';
        const DURACION = 12000;
        let ultimo = parseInt(localStorage.getItem(CLAVE) || '', 10);

        // Un "ding" corto con el navegador, sin descargar archivos de sonido
        function sonar() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                const ctx = new Ctx();
                [[880, 0], [1318.5, 0.13]].forEach(function ([frecuencia, inicio]) {
                    const osc = ctx.createOscillator();
                    const vol = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = frecuencia;
                    vol.gain.setValueAtTime(0.0001, ctx.currentTime + inicio);
                    vol.gain.exponentialRampToValueAtTime(0.25, ctx.currentTime + inicio + 0.02);
                    vol.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + inicio + 0.45);
                    osc.connect(vol).connect(ctx.destination);
                    osc.start(ctx.currentTime + inicio);
                    osc.stop(ctx.currentTime + inicio + 0.5);
                });
                setTimeout(function () { ctx.close(); }, 1200);
            } catch (e) { /* El navegador bloquea el sonido hasta que se toque la página */ }
        }

        function texto(etiqueta, clase, contenido) {
            const el = document.createElement(etiqueta);
            el.className = clase;
            el.textContent = contenido;
            return el;
        }

        function cerrar(aviso) {
            if (aviso.classList.contains('is-saliendo')) return;
            aviso.classList.add('is-saliendo');
            setTimeout(function () { aviso.remove(); }, 260);
        }

        function mostrar(yape) {
            const aviso = document.createElement('a');
            aviso.className = 'hp-yape-aviso';
            aviso.href = caja.dataset.lista;
            aviso.setAttribute('role', 'status');

            const icono = document.createElement('span');
            icono.className = 'hp-yape-aviso__icono';
            icono.innerHTML = '<i class="fas fa-mobile-alt" aria-hidden="true"></i>';

            const cuerpo = document.createElement('span');
            const titulo = document.createElement('span');
            titulo.className = 'hp-yape-aviso__titulo';
            titulo.append(texto('span', '', 'Yape recibido'), texto('span', '', yape.hora));
            cuerpo.append(
                titulo,
                texto('strong', 'hp-yape-aviso__monto', yape.monto),
                texto('span', 'hp-yape-aviso__de', 'de ' + yape.remitente + (yape.codigo ? ' · cód. ' + yape.codigo : ''))
            );

            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'hp-yape-aviso__cerrar';
            boton.setAttribute('aria-label', 'Cerrar aviso');
            boton.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
            boton.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); cerrar(aviso); });

            const barra = document.createElement('i');
            barra.className = 'hp-yape-aviso__barra';
            barra.style.animationDuration = DURACION + 'ms';
            barra.addEventListener('animationend', function () { cerrar(aviso); });

            aviso.append(icono, cuerpo, boton, barra);
            caja.prepend(aviso);
            // Como máximo 3 a la vista
            Array.from(caja.children).slice(3).forEach(cerrar);
        }

        function refrescarCampana() {
            const campana = document.getElementById('hp-notificaciones');
            if (!campana || campana.open) return;
            fetch(campana.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.ok && !r.redirected ? r.text() : null; })
                .then(function (html) { if (html) campana.innerHTML = html; })
                .catch(function () {});
        }

        async function revisar() {
            const url = caja.dataset.url + (Number.isInteger(ultimo) ? '?despues=' + ultimo : '');
            try {
                const r = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!r.ok || r.redirected) return;
                const datos = await r.json();
                if (datos.yapes && datos.yapes.length) {
                    datos.yapes.forEach(mostrar);
                    sonar();
                    refrescarCampana();
                    // La pantalla "Yapes recibidos" escucha esto para ofrecer actualizar la lista
                    window.dispatchEvent(new CustomEvent('hp:yapes-nuevos', { detail: datos.yapes }));
                }
                ultimo = Math.max(Number.isInteger(ultimo) ? ultimo : 0, datos.ultimo_id || 0);
                localStorage.setItem(CLAVE, String(ultimo));
            } catch (e) { /* Sin conexión: se reintenta en la siguiente vuelta */ }
        }

        revisar();
        // Cada 8 s con la pestaña a la vista; en segundo plano, cada 30 s
        let espera = 0;
        setInterval(function () {
            espera += 8;
            if (document.hidden && espera < 30) return;
            espera = 0;
            revisar();
        }, 8000);
    })();
</script>

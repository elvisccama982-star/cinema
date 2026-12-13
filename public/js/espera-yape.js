/*
 * "Esperando el Yape…": al cobrar con Yape, la pantalla espera a que llegue al
 * celular de caja un Yape del mismo monto y entonces cobra sola.
 *
 * EsperaYape.iniciar({
 *   monto: 15,                       // total a cobrar
 *   url: '/yapes/esperar',           // devuelve { yape: {...} | null }
 *   alCobrar: async (yape) => ...,   // cobra con yape.id; lanza Error({ yapeNoDisponible }) si ya se usó
 *   alCobrarSinYape: async () => ..., // plan B si el celular no envía el aviso
 * })
 */
(function () {
    const CADA_MS = 2000;
    let actual = null;

    const estilos = `
    .ey-fondo { position: fixed; inset: 0; z-index: 2100; display: grid; place-items: center; padding: 16px; background: rgba(15, 23, 42, .55); backdrop-filter: blur(3px); animation: eyAparece .2s ease-out; }
    .ey-caja { width: min(400px, 100%); padding: 28px 24px 22px; border-radius: 26px; background: var(--hp-surface, #fff); color: var(--hp-ink, #0f172a); text-align: center; box-shadow: 0 30px 70px rgba(0, 0, 0, .3); }
    .ey-icono { position: relative; display: grid; place-items: center; width: 84px; height: 84px; margin: 0 auto 16px; border-radius: 26px; background: linear-gradient(135deg, #742284, #a13bb8); color: #fff; font-size: 36px; }
    .ey-icono::before, .ey-icono::after { content: ''; position: absolute; inset: 0; border-radius: inherit; border: 3px solid #a13bb8; animation: eyOnda 2s ease-out infinite; }
    .ey-icono::after { animation-delay: 1s; }
    .ey-caja.is-listo .ey-icono { background: linear-gradient(135deg, #16a34a, #22c55e); }
    .ey-caja.is-listo .ey-icono::before, .ey-caja.is-listo .ey-icono::after { display: none; }
    .ey-titulo { margin: 0; color: var(--hp-muted, #64748b); font-size: 14px; font-weight: 600; }
    .ey-monto { margin: 2px 0 6px; font-size: 40px; font-weight: 800; letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
    .ey-texto { margin: 0 auto; max-width: 300px; color: var(--hp-muted, #64748b); font-size: 14px; line-height: 1.45; }
    .ey-tiempo { display: inline-flex; align-items: center; gap: 8px; margin-top: 14px; padding: 6px 14px; border-radius: 999px; background: rgba(161, 59, 184, .1); color: #8a2fa0; font-size: 13px; font-weight: 600; font-variant-numeric: tabular-nums; }
    .ey-tiempo i { width: 8px; height: 8px; border-radius: 50%; background: currentColor; animation: eyLate 1s ease-in-out infinite; }
    .ey-pago { margin-top: 14px; padding: 12px 14px; border-radius: 16px; background: rgba(22, 163, 74, .1); color: #15803d; font-size: 14px; font-weight: 600; }
    .ey-error { margin-top: 12px; color: #dc2626; font-size: 13.5px; }
    .ey-acciones { display: grid; gap: 8px; margin-top: 20px; }
    .ey-btn { height: 44px; border: 0; border-radius: 999px; font-size: 14.5px; font-weight: 700; cursor: pointer; }
    .ey-btn--suave { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink, #0f172a); }
    .ey-btn--linea { background: transparent; color: var(--hp-muted, #64748b); font-weight: 600; }
    .ey-btn--alerta { background: rgba(245, 158, 11, .16); color: #b45309; }
    html[data-hp-theme="dark"] .ey-tiempo { color: #da8fff; }
    html[data-hp-theme="dark"] .ey-pago { color: #4ade80; }
    @keyframes eyAparece { from { opacity: 0; } }
    @keyframes eyOnda { from { transform: scale(1); opacity: .7; } to { transform: scale(1.55); opacity: 0; } }
    @keyframes eyLate { 50% { opacity: .3; } }
    @media (prefers-reduced-motion: reduce) { .ey-icono::before, .ey-icono::after, .ey-tiempo i { animation: none; } }`;

    function ponerEstilos() {
        if (document.getElementById('ey-estilos')) return;
        const s = document.createElement('style');
        s.id = 'ey-estilos';
        s.textContent = estilos;
        document.head.appendChild(s);
    }

    const dinero = (n) => 'S/ ' + Number(n).toFixed(2);

    function el(etiqueta, clase, texto) {
        const e = document.createElement(etiqueta);
        if (clase) e.className = clase;
        if (texto !== undefined) e.textContent = texto;
        return e;
    }

    function iniciar(op) {
        cerrar();
        ponerEstilos();

        const fondo = el('div', 'ey-fondo');
        fondo.setAttribute('role', 'dialog');
        fondo.setAttribute('aria-modal', 'true');
        fondo.setAttribute('aria-labelledby', 'ey-titulo');
        const caja = el('div', 'ey-caja');
        const icono = el('div', 'ey-icono');
        icono.innerHTML = '<i class="fas fa-mobile-alt" aria-hidden="true"></i>';
        const titulo = el('p', 'ey-titulo', 'Esperando el Yape…');
        titulo.id = 'ey-titulo';
        const monto = el('div', 'ey-monto', dinero(op.monto));
        const texto = el('p', 'ey-texto', 'Pide al cliente que yapee este monto exacto. El cobro se registra solo en cuanto llegue al celular de caja.');
        const tiempo = el('span', 'ey-tiempo');
        tiempo.append(el('i'), el('span', '', 'Buscando pago · 0:00'));
        const estado = el('div', '');
        estado.setAttribute('aria-live', 'polite');
        const acciones = el('div', 'ey-acciones');
        const sinYape = el('button', 'ey-btn ey-btn--suave', 'El aviso no llega: cobrar sin validar');
        const cancelar = el('button', 'ey-btn ey-btn--linea', 'Cancelar');
        sinYape.type = cancelar.type = 'button';
        acciones.append(sinYape, cancelar);
        caja.append(icono, titulo, monto, texto, tiempo, estado, acciones);
        fondo.appendChild(caja);
        document.body.appendChild(fondo);

        const inicio = Date.now();
        const espera = { activa: true, cobrando: false, temporizador: null, reloj: null, fondo };
        actual = espera;

        function mostrarEstado(clase, contenido) {
            estado.className = clase;
            estado.textContent = contenido;
        }

        espera.reloj = setInterval(function () {
            const s = Math.floor((Date.now() - inicio) / 1000);
            tiempo.lastChild.textContent = 'Buscando pago · ' + Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
        }, 1000);

        async function revisar() {
            if (!espera.activa || espera.cobrando) return;
            try {
                const r = await fetch(op.url + '?monto=' + encodeURIComponent(Number(op.monto).toFixed(2)), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (r.ok && !r.redirected) {
                    const datos = await r.json();
                    if (datos.yape && espera.activa) return cobrarCon(datos.yape);
                }
            } catch (e) { /* Sin conexión: se vuelve a intentar */ }
            if (espera.activa) espera.temporizador = setTimeout(revisar, CADA_MS);
        }

        async function cobrarCon(yape) {
            espera.cobrando = true;
            caja.classList.add('is-listo');
            icono.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i>';
            titulo.textContent = '¡Yape recibido!';
            tiempo.hidden = true;
            texto.hidden = true;
            mostrarEstado('ey-pago', 'de ' + yape.remitente + (yape.codigo ? ' · cód. ' + yape.codigo : '') + ' · ' + yape.hora + ' · Registrando cobro…');
            acciones.hidden = true;
            try {
                await op.alCobrar(yape);
                cerrar();
            } catch (error) {
                if (error && error.yapeNoDisponible) {
                    // Otro cajero usó ese Yape primero: se sigue esperando
                    caja.classList.remove('is-listo');
                    icono.innerHTML = '<i class="fas fa-mobile-alt" aria-hidden="true"></i>';
                    titulo.textContent = 'Esperando el Yape…';
                    tiempo.hidden = texto.hidden = acciones.hidden = false;
                    mostrarEstado('ey-error', 'Ese Yape ya se usó en otro cobro. Sigo esperando…');
                    espera.cobrando = false;
                    espera.temporizador = setTimeout(revisar, CADA_MS);
                    return;
                }
                titulo.textContent = 'No se pudo registrar el cobro';
                mostrarEstado('ey-error', (error && error.message) || 'Inténtalo de nuevo.');
                acciones.hidden = false;
                sinYape.hidden = true;
                cancelar.textContent = 'Cerrar';
                espera.activa = false;
            }
        }

        let confirmarSinYape = false;
        sinYape.addEventListener('click', async function () {
            if (!confirmarSinYape) {
                confirmarSinYape = true;
                sinYape.className = 'ey-btn ey-btn--alerta';
                sinYape.textContent = 'Sí, ya vi el pago en Yape: cobrar';
                mostrarEstado('ey-error', 'El cobro quedará como Yape sin validar. Podrás revisarlo en "Yapes recibidos".');
                return;
            }
            espera.activa = false;
            clearTimeout(espera.temporizador);
            sinYape.disabled = cancelar.disabled = true;
            sinYape.textContent = 'Registrando…';
            try {
                await op.alCobrarSinYape();
                cerrar();
            } catch (error) {
                mostrarEstado('ey-error', (error && error.message) || 'No se pudo registrar el cobro.');
                cancelar.disabled = false;
                cancelar.textContent = 'Cerrar';
            }
        });
        cancelar.addEventListener('click', function () { cerrar(); if (op.alCancelar) op.alCancelar(); });

        revisar();
        cancelar.focus();
    }

    function cerrar() {
        if (!actual) return;
        actual.activa = false;
        clearTimeout(actual.temporizador);
        clearInterval(actual.reloj);
        actual.fondo.remove();
        actual = null;
    }

    window.EsperaYape = { iniciar, cerrar };
})();

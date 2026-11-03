<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Estrenos TV | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #070b14;
            --panel: rgba(15, 23, 42, .82);
            --line: rgba(148, 163, 184, .18);
            --violet: #a78bfa;
            --cyan: #22d3ee;
            --green: #34d399;
            --text: #f8fafc;
            --muted: #94a3b8;
            --rotation: 10s;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body { height: 100%; }

        body {
            font-family: 'Outfit', sans-serif;
            color: var(--text);
            background: radial-gradient(circle at 80% 0%, rgba(34, 211, 238, .08), transparent 30%), linear-gradient(180deg, #0f172a, var(--bg));
            overflow: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* Ocultar el cursor en la TV cuando nadie lo usa */
        body.is-idle, body.is-idle * { cursor: none !important; }

        .shell {
            height: 100vh;
            max-width: 1920px;
            margin: 0 auto;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto;
            gap: 16px;
            padding: 18px 22px;
        }

        /* Encabezado */
        .hdr {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 18px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: var(--panel);
        }

        .brand { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .brand-mark {
            flex: 0 0 46px; width: 46px; height: 46px;
            display: grid; place-items: center;
            border-radius: 14px; color: #0b1020;
            background: linear-gradient(135deg, var(--violet), var(--cyan));
        }
        .brand-mark svg { width: 25px; height: 25px; }
        .brand h1 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(1.8rem, 2.6vw, 2.8rem);
            line-height: 1;
            letter-spacing: .08em;
            background: linear-gradient(135deg, var(--violet), var(--cyan));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .brand p { margin-top: 3px; color: var(--muted); font-size: .72rem; letter-spacing: .1em; text-transform: uppercase; }

        .hdr-tools { display: flex; align-items: center; gap: 10px; }
        .tool-btn {
            min-height: 38px; padding: 0 14px;
            display: inline-flex; align-items: center; gap: 7px;
            border: 1px solid var(--line); border-radius: 999px;
            background: rgba(255, 255, 255, .04); color: var(--muted);
            font: 600 .74rem 'Outfit', sans-serif; cursor: pointer;
            transition: color .2s, border-color .2s, opacity .4s;
        }
        .tool-btn:hover, .tool-btn:focus-visible { color: var(--text); border-color: rgba(34, 211, 238, .5); outline: none; }
        .tool-btn svg { width: 14px; height: 14px; }
        body.is-idle .tool-btn { opacity: 0; }

        .clock { text-align: right; }
        .clock-time { font-family: 'Bebas Neue', sans-serif; font-size: clamp(2rem, 2.8vw, 3rem); line-height: 1; letter-spacing: .04em; color: var(--text); font-variant-numeric: tabular-nums; }
        .clock-date { color: var(--muted); font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; }

        /* Cuerpo */
        .stage { display: grid; grid-template-columns: minmax(0, 1fr) minmax(300px, 25%); gap: 16px; min-height: 0; }

        .feature {
            position: relative;
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            align-items: center;
            gap: clamp(20px, 3vw, 48px);
            min-height: 0;
            padding: clamp(18px, 2.4vw, 40px);
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 24px;
            isolation: isolate;
        }

        /* Fondo: el mismo póster desenfocado, para no recortar el original */
        .feature-bg {
            position: absolute; inset: -40px; z-index: -2;
            background-size: cover; background-position: center;
            filter: blur(38px) saturate(1.2);
            transform: scale(1.1);
            transition: opacity .6s ease;
        }
        .feature::before {
            content: ''; position: absolute; inset: 0; z-index: -1;
            background: linear-gradient(90deg, rgba(7, 11, 20, .55), rgba(7, 11, 20, .88) 55%, rgba(7, 11, 20, .95));
        }

        .poster {
            height: min(100%, 78vh);
            max-height: calc(100vh - 230px);
            aspect-ratio: 2 / 3;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 30px 60px rgba(0, 0, 0, .55), 0 0 0 1px rgba(255, 255, 255, .08);
            background: #111827;
        }
        .poster img { width: 100%; height: 100%; object-fit: cover; display: block; transition: opacity .5s ease, transform .6s ease; }

        .info { min-width: 0; display: flex; flex-direction: column; gap: 16px; }
        .badges { display: flex; flex-wrap: wrap; gap: 8px; }
        .badge {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 6px 12px; border-radius: 999px;
            font-size: .72rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase;
            background: rgba(167, 139, 250, .18); border: 1px solid rgba(167, 139, 250, .42); color: #ddd6fe;
        }
        .badge--live { background: rgba(52, 211, 153, .16); border-color: rgba(52, 211, 153, .45); color: #a7f3d0; }
        .badge--live i { width: 8px; height: 8px; border-radius: 50%; background: var(--green); animation: pulse 1.6s infinite; }

        .info h2 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(3rem, 6vw, 7rem);
            line-height: .92;
            letter-spacing: .015em;
            overflow-wrap: anywhere;
            text-shadow: 0 4px 30px rgba(0, 0, 0, .5);
        }

        .tags { display: flex; flex-wrap: wrap; gap: 10px; }
        .tag {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 8px 14px; border-radius: 12px;
            background: rgba(15, 23, 42, .6); border: 1px solid rgba(255, 255, 255, .12);
            color: #e2e8f0; font-size: clamp(.85rem, 1vw, 1.05rem); font-weight: 600;
        }
        .tag small { color: var(--muted); font-weight: 500; }

        .synopsis {
            max-width: 62ch;
            color: #cbd5e1;
            font-size: clamp(.95rem, 1.15vw, 1.25rem);
            line-height: 1.55;
            display: -webkit-box;
            -webkit-line-clamp: 5;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .progress { display: flex; align-items: center; gap: 14px; margin-top: 6px; }
        .progress-bar { flex: 1; max-width: 420px; height: 5px; border-radius: 999px; background: rgba(255, 255, 255, .14); overflow: hidden; }
        .progress-fill { height: 100%; width: 100%; transform: scaleX(0); transform-origin: left; background: linear-gradient(90deg, var(--violet), var(--cyan)); }
        .progress-count { color: var(--muted); font-size: .85rem; font-weight: 700; font-variant-numeric: tabular-nums; }

        .fade-in { animation: fadeUp .6s ease both; }

        /* Lista lateral */
        .queue {
            display: flex; flex-direction: column; min-height: 0;
            padding: 14px; border: 1px solid var(--line); border-radius: 24px; background: var(--panel);
        }
        .queue-head { display: flex; align-items: flex-end; justify-content: space-between; padding: 4px 4px 12px; }
        .queue-head span { display: block; margin-bottom: 3px; color: var(--cyan); font-size: .68rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
        .queue-head h3 { font-size: 1.1rem; }
        .queue-head small { color: var(--muted); font-size: .75rem; }

        .queue-list { display: flex; flex-direction: column; gap: 10px; min-height: 0; overflow-y: auto; padding: 2px; scrollbar-width: none; scroll-behavior: smooth; }
        .queue-list::-webkit-scrollbar { display: none; }

        .item {
            position: relative;
            display: grid; grid-template-columns: 70px minmax(0, 1fr); gap: 12px; align-items: center;
            width: 100%; min-height: 104px; padding: 0; overflow: hidden;
            border: 1px solid rgba(148, 163, 184, .15); border-radius: 14px;
            background: rgba(30, 41, 59, .55); color: inherit; text-align: left; font: inherit; cursor: pointer;
            transition: border-color .3s, background .3s, opacity .3s;
        }
        .item img { width: 70px; height: 104px; object-fit: cover; display: block; }
        .item-copy { min-width: 0; padding-right: 12px; }
        .item-copy h4 { font-size: .98rem; font-weight: 700; line-height: 1.15; margin-bottom: 5px; overflow-wrap: anywhere; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .item-copy p { color: var(--muted); font-size: .74rem; }
        .item-live { display: inline-flex; align-items: center; gap: 5px; margin-top: 5px; color: var(--green); font-size: .68rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
        .item-live i { width: 6px; height: 6px; border-radius: 50%; background: var(--green); }
        .item:hover { border-color: rgba(34, 211, 238, .5); }
        .item:focus-visible { outline: 3px solid var(--cyan); outline-offset: 2px; }
        .item.is-active { border-color: var(--cyan); background: rgba(34, 211, 238, .1); box-shadow: 0 0 0 1px var(--cyan); }
        .item.is-active::after { content: 'AHORA'; position: absolute; top: 8px; right: 8px; padding: 2px 7px; border-radius: 6px; background: var(--cyan); color: #04121a; font-size: .6rem; font-weight: 800; letter-spacing: .1em; }

        /* Cinta inferior */
        .ticker { display: flex; align-items: center; height: 40px; overflow: hidden; border: 1px solid var(--line); border-radius: 12px; background: var(--panel); }
        .ticker-label { flex: 0 0 auto; height: 100%; display: flex; align-items: center; padding: 0 16px; background: linear-gradient(135deg, var(--violet), var(--cyan)); color: #04121a; font-size: .7rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
        .ticker-track { flex: 1; overflow: hidden; }
        .ticker-inner { display: flex; width: max-content; animation: ticker var(--ticker-duration, 40s) linear infinite; color: var(--muted); font-size: .92rem; white-space: nowrap; }
        .ticker-inner span { padding-right: 56px; }
        .ticker-inner b { color: #c4b5fd; font-weight: 700; }
        .ticker-inner em { font-style: normal; color: var(--cyan); margin: 0 8px; }

        .empty { grid-column: 1 / -1; display: grid; place-items: center; text-align: center; border: 1px dashed var(--line); border-radius: 24px; color: var(--muted); }
        .empty h2 { font-family: 'Bebas Neue', sans-serif; font-size: 3rem; color: var(--text); letter-spacing: .04em; }

        .offline { position: fixed; left: 50%; bottom: 70px; transform: translateX(-50%); padding: 8px 14px; border-radius: 999px; background: rgba(245, 158, 11, .16); border: 1px solid rgba(245, 158, 11, .4); color: #fcd34d; font-size: .78rem; font-weight: 700; }

        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }
        @keyframes ticker { from { transform: translateX(0); } to { transform: translateX(-50%); } }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

        /* Pantallas pequeñas (no TV): permitir scroll y apilar */
        @media (max-width: 1100px) {
            body { overflow: auto; }
            .shell { height: auto; min-height: 100vh; }
            .stage { grid-template-columns: 1fr; }
            .queue-list { flex-direction: row; overflow-x: auto; }
            .item { flex: 0 0 260px; }
        }
        @media (max-width: 720px) {
            .shell { padding: 12px; gap: 12px; }
            .hdr { flex-wrap: wrap; }
            .tool-btn span { display: none; }
            .feature { grid-template-columns: 1fr; justify-items: center; text-align: center; }
            .poster { height: auto; width: min(70vw, 280px); max-height: none; }
            .badges, .tags { justify-content: center; }
            .progress { justify-content: center; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>

@php
    $peliculasJs = $peliculas->values()->map(fn ($p) => [
        'titulo' => $p->titulo,
        'img' => $p->imagen_estreno_url,
        'formato' => $p->formato,
        'duracion' => $p->duracion ? $p->duracion_formato : null,
        'categoria' => $p->categoria?->nombre,
        'sinopsis' => \Illuminate\Support\Str::limit(trim((string) $p->sinopsis), 420),
        'enFuncion' => (bool) ($p->en_funcion ?? false),
    ]);
@endphp

<div class="shell">
    <header class="hdr">
        <div class="brand">
            <div class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.5h16v13H4z"/><path d="m8 5.5 2 4h4l2-4M8 18.5l2-4h4l2 4"/></svg>
            </div>
            <div>
                <h1>Estrenos en pantalla</h1>
                <p>Cartelera destacada de {{ config('app.name') === 'Laravel' ? 'CineEstación' : config('app.name') }}</p>
            </div>
        </div>
        <div class="hdr-tools">
            @if ($peliculas->count() > 1)
                <button type="button" class="tool-btn" id="rotation-toggle" aria-pressed="false">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                    <span>Pausar</span>
                </button>
            @endif
            <button type="button" class="tool-btn" id="fullscreen-toggle" title="Pantalla completa (F)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
                <span>Pantalla completa</span>
            </button>
            <div class="clock" aria-label="Hora actual">
                <div class="clock-time" id="clock">--:--</div>
                <div class="clock-date" id="clock-date"></div>
            </div>
        </div>
    </header>

    @if ($peliculas->isEmpty())
        <main class="stage">
            <div class="empty">
                <div>
                    <h2>Pronto nuevos estrenos</h2>
                    <p>Marca películas como estreno desde administración y sube su póster.</p>
                </div>
            </div>
        </main>
    @else
        <main class="stage">
            <article class="feature" aria-live="polite">
                <div class="feature-bg" id="feat-bg"></div>
                <div class="poster"><img id="feat-img" alt="" width="600" height="900"></div>
                <div class="info" id="feat-info">
                    <div class="badges" id="feat-badges"></div>
                    <h2 id="feat-title"></h2>
                    <div class="tags" id="feat-tags"></div>
                    <p class="synopsis" id="feat-synopsis"></p>
                    @if ($peliculas->count() > 1)
                        <div class="progress">
                            <div class="progress-bar"><div class="progress-fill" id="prog"></div></div>
                            <span class="progress-count" id="prog-count"></span>
                        </div>
                    @endif
                </div>
            </article>

            <aside class="queue" aria-label="Lista de estrenos">
                <div class="queue-head">
                    <div><span>Cartelera</span><h3>Estrenos</h3></div>
                    <small>{{ $peliculas->count() }} {{ $peliculas->count() === 1 ? 'título' : 'títulos' }}</small>
                </div>
                <div class="queue-list" id="queue">
                    @foreach ($peliculas as $peli)
                        <button type="button" class="item" data-index="{{ $loop->index }}" aria-label="Mostrar {{ $peli->titulo }}">
                            <img src="{{ $peli->imagen_estreno_url }}" alt="" loading="lazy" decoding="async" width="70" height="104">
                            <span class="item-copy">
                                <h4>{{ $peli->titulo }}</h4>
                                <p>{{ collect([$peli->formato, $peli->duracion ? $peli->duracion_formato : null, $peli->categoria?->nombre])->filter()->implode(' · ') }}</p>
                                @if ($peli->en_funcion)
                                    <span class="item-live"><i></i> En función</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </div>
            </aside>
        </main>
    @endif

    <div class="ticker" aria-hidden="true">
        <div class="ticker-label">En cartelera</div>
        <div class="ticker-track">
            <div class="ticker-inner" style="--ticker-duration: {{ max(20, $peliculas->count() * 8) }}s">
                @foreach (range(0, 1) as $_)
                    @forelse ($peliculas as $p)
                        <span>
                            <b>{{ $p->titulo }}</b>
                            @foreach (collect([$p->formato, $p->duracion ? $p->duracion_formato : null, $p->categoria?->nombre])->filter() as $dato)
                                <em>·</em>{{ $dato }}
                            @endforeach
                        </span>
                    @empty
                        <span>Próximamente nuevos estrenos</span>
                    @endforelse
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="offline" id="offline" hidden>Sin conexión · mostrando la última cartelera</div>

<script>
(() => {
    // Reloj
    const clock = document.getElementById('clock');
    const clockDate = document.getElementById('clock-date');
    function tick() {
        const now = new Date();
        clock.textContent = now.toLocaleTimeString('es-PE', { hour: 'numeric', minute: '2-digit', hour12: true }).replace(/\s?a\.?\s?m\.?/i, ' AM').replace(/\s?p\.?\s?m\.?/i, ' PM');
        clockDate.textContent = now.toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }
    tick();
    setInterval(tick, 1000 * 15);

    // Pantalla completa (botón o tecla F)
    const fsBtn = document.getElementById('fullscreen-toggle');
    const toggleFs = () => document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.();
    fsBtn?.addEventListener('click', toggleFs);
    document.addEventListener('keydown', (e) => { if (e.key === 'f' || e.key === 'F') toggleFs(); });

    // Ocultar cursor y controles tras 3 s sin movimiento
    let idleTimer;
    const wake = () => { document.body.classList.remove('is-idle'); clearTimeout(idleTimer); idleTimer = setTimeout(() => document.body.classList.add('is-idle'), 3000); };
    ['mousemove', 'keydown', 'touchstart'].forEach((ev) => document.addEventListener(ev, wake, { passive: true }));
    wake();

    // Evitar que la TV/PC apague la pantalla
    let wakeLock = null;
    const requestWakeLock = async () => { try { wakeLock = await navigator.wakeLock?.request('screen'); } catch (e) {} };
    requestWakeLock();
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') requestWakeLock(); });

    // Recargar la cartelera cada 10 min (solo si el servidor responde, para no dejar la TV en error)
    const offline = document.getElementById('offline');
    setInterval(async () => {
        try {
            const res = await fetch(location.href, { method: 'HEAD', cache: 'no-store' });
            if (res.ok) location.reload();
            else offline.hidden = false;
        } catch (e) {
            offline.hidden = false;
        }
    }, 10 * 60 * 1000);

    const peliculas = @json($peliculasJs);
    if (!peliculas.length) return;

    // Precargar pósters para que el cambio no parpadee
    peliculas.forEach((p) => { if (p.img) { const i = new Image(); i.src = p.img; } });

    const INTERVAL = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--rotation')) * 1000 || 10000;
    const featBg = document.getElementById('feat-bg');
    const featImg = document.getElementById('feat-img');
    const featInfo = document.getElementById('feat-info');
    const featBadges = document.getElementById('feat-badges');
    const featTitle = document.getElementById('feat-title');
    const featTags = document.getElementById('feat-tags');
    const featSyn = document.getElementById('feat-synopsis');
    const prog = document.getElementById('prog');
    const progCount = document.getElementById('prog-count');
    const items = document.querySelectorAll('.item');
    const rotationBtn = document.getElementById('rotation-toggle');

    let current = 0;
    let timer = null;
    let paused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const el = (tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; };

    function show(idx) {
        const p = peliculas[idx];

        featImg.style.opacity = '0';
        setTimeout(() => {
            featImg.onload = () => { featImg.style.opacity = '1'; };
            featImg.src = p.img || '';
            featImg.alt = 'Póster de ' + p.titulo;
            featBg.style.backgroundImage = p.img ? 'url("' + p.img + '")' : 'none';
            if (featImg.complete) featImg.style.opacity = '1';
        }, 250);

        featBadges.replaceChildren();
        if (p.enFuncion) {
            const live = el('span', 'badge badge--live');
            live.append(el('i'), document.createTextNode('En función ahora'));
            featBadges.append(live);
        }
        featBadges.append(el('span', 'badge', 'Estreno'));

        featTitle.textContent = p.titulo;

        featTags.replaceChildren();
        [['Formato', p.formato], ['Duración', p.duracion], ['Género', p.categoria]].forEach(([label, value]) => {
            if (!value) return;
            const tag = el('span', 'tag');
            tag.append(el('small', null, label), document.createTextNode(value));
            featTags.append(tag);
        });

        featSyn.textContent = p.sinopsis || '';
        featSyn.hidden = !p.sinopsis;

        // Reiniciar animación de entrada del texto
        featInfo.classList.remove('fade-in');
        void featInfo.offsetWidth;
        featInfo.classList.add('fade-in');

        items.forEach((item, i) => {
            const on = i === idx;
            item.classList.toggle('is-active', on);
            item.setAttribute('aria-current', on ? 'true' : 'false');
            if (on) item.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        });

        if (progCount) progCount.textContent = (idx + 1) + ' / ' + peliculas.length;
        if (prog) {
            prog.style.transition = 'none';
            prog.style.transform = 'scaleX(0)';
            if (!paused) {
                requestAnimationFrame(() => requestAnimationFrame(() => {
                    prog.style.transition = 'transform ' + INTERVAL + 'ms linear';
                    prog.style.transform = 'scaleX(1)';
                }));
            }
        }
    }

    function start() {
        clearInterval(timer);
        if (paused || peliculas.length < 2) return;
        timer = setInterval(() => { current = (current + 1) % peliculas.length; show(current); }, INTERVAL);
    }

    function syncRotationBtn() {
        if (!rotationBtn) return;
        rotationBtn.querySelector('span').textContent = paused ? 'Reanudar' : 'Pausar';
        rotationBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
        rotationBtn.querySelector('svg').innerHTML = paused ? '<path d="M8 5v14l11-7z"/>' : '<path d="M7 5h4v14H7zM13 5h4v14h-4z"/>';
    }

    rotationBtn?.addEventListener('click', () => { paused = !paused; syncRotationBtn(); show(current); start(); });
    items.forEach((item, i) => item.addEventListener('click', () => { current = i; show(i); start(); }));

    // Controles con flechas del control remoto / teclado
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { current = (current + 1) % peliculas.length; show(current); start(); }
        if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { current = (current - 1 + peliculas.length) % peliculas.length; show(current); start(); }
        if (e.key === ' ' && rotationBtn) { e.preventDefault(); rotationBtn.click(); }
    });

    syncRotationBtn();
    show(0);
    start();
})();
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estrenos | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            /* Paleta principal */
            --bg-deep: #0a0607;
            --bg-surface: rgba(28, 18, 19, 0.85);
            --bg-elevated: rgba(42, 28, 27, 0.92);
            --gold-primary: #e6b85c;
            --gold-gradient: linear-gradient(135deg, #f4d99e, #d4a04a, #b8863c);
            --gold-glow: 0 0 32px rgba(230, 184, 92, 0.25);
            --text-primary: #fff9f4;
            --text-secondary: #d9c7bc;
            --text-muted: #a8958a;
            --border-subtle: rgba(255, 228, 194, 0.15);
            --border-focus: rgba(230, 184, 92, 0.5);
            
            /* Efectos */
            --shadow-soft: 0 8px 32px rgba(0, 0, 0, 0.35);
            --shadow-elevated: 0 24px 64px rgba(0, 0, 0, 0.52);
            --shadow-glow: 0 0 0 1px rgba(230, 184, 92, 0.2), var(--shadow-soft);
            --blur-backdrop: blur(12px) saturate(1.1);
            
            /* Animaciones */
            --ease-elastic: cubic-bezier(0.34, 1.56, 0.64, 1);
            --ease-smooth: cubic-bezier(0.4, 0, 0.2, 1);
            --transition-fast: 180ms var(--ease-smooth);
            --transition-bounce: 320ms var(--ease-elastic);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        
        html { scroll-behavior: smooth; }
        
        body {
            min-height: 100vh;
            font-family: 'Outfit', system-ui, -apple-system, sans-serif;
            color: var(--text-primary);
            background:
                radial-gradient(1200px 600px at 10% -10%, rgba(230, 184, 92, 0.08), transparent 50%),
                radial-gradient(800px 400px at 90% 10%, rgba(184, 134, 60, 0.06), transparent 45%),
                linear-gradient(180deg, #1a1011 0%, #0f0a0b 40%, #0a0607 100%);
            background-attachment: fixed;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        /* === Layout Principal === */
        .page-shell {
            max-width: 1440px;
            margin: 0 auto;
            padding: 32px 24px 56px;
        }

        /* === Hero Section Mejorado === */
        .hero {
            position: relative;
            overflow: hidden;
            padding: 48px 40px;
            border-radius: 36px;
            background:
                radial-gradient(600px 200px at 20% 0%, rgba(230, 184, 92, 0.15), transparent 60%),
                linear-gradient(145deg, rgba(42, 28, 27, 0.95), rgba(28, 18, 19, 0.98)),
                var(--bg-surface);
            border: 1px solid var(--border-subtle);
            box-shadow: var(--shadow-elevated), var(--gold-glow);
            isolation: isolate;
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: -2px;
            background: linear-gradient(125deg, transparent 40%, rgba(230, 184, 92, 0.08) 55%, transparent 70%);
            border-radius: inherit;
            pointer-events: none;
            animation: shimmer 8s ease-in-out infinite;
        }

        @keyframes shimmer {
            0%, 100% { opacity: 0; transform: translateX(-100%); }
            50% { opacity: 1; transform: translateX(100%); }
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 720px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            background: rgba(230, 184, 92, 0.12);
            border: 1px solid var(--border-subtle);
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: var(--gold-primary);
            margin-bottom: 20px;
            animation: fadeInDown 0.6s var(--ease-smooth) both;
        }

        .eyebrow::before {
            content: "✨";
            font-size: 0.9rem;
        }

        .hero h1 {
            font-family: 'Bebas Neue', sans-serif;
            font-size: clamp(3.2rem, 9vw, 6.4rem);
            line-height: 0.88;
            letter-spacing: 0.03em;
            margin: 0 0 16px;
            background: linear-gradient(180deg, var(--text-primary), #d4a04a 65%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: fadeInUp 0.7s var(--ease-smooth) 0.1s both;
        }

        .hero p {
            color: var(--text-secondary);
            font-size: 1.1rem;
            max-width: 58ch;
            margin: 0 0 28px;
            animation: fadeInUp 0.7s var(--ease-smooth) 0.2s both;
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            animation: fadeInUp 0.7s var(--ease-smooth) 0.3s both;
        }

        /* === Botones Premium === */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 26px;
            border-radius: 99px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all var(--transition-fast);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            border: none;
        }

        .btn::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent 40%);
            opacity: 0;
            transition: opacity var(--transition-fast);
            border-radius: inherit;
        }

        .btn:hover::after { opacity: 1; }
        .btn:active { transform: scale(0.98); }

        .btn-primary {
            background: var(--gold-gradient);
            color: #2a1c1b;
            box-shadow: 0 4px 20px rgba(212, 160, 74, 0.35);
        }

        .btn-primary:hover {
            box-shadow: 0 8px 32px rgba(212, 160, 74, 0.55), var(--gold-glow);
            transform: translateY(-2px);
        }

        .btn-ghost {
            background: rgba(255, 255, 255, 0.06);
            color: var(--text-primary);
            border: 1px solid var(--border-subtle);
            backdrop-filter: var(--blur-backdrop);
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: var(--border-focus);
            transform: translateY(-2px);
        }

        .btn-count {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: rgba(230, 184, 92, 0.08);
            border: 1px solid var(--border-subtle);
            border-radius: 99px;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .btn-count::before {
            content: "🎬";
            font-size: 1.1rem;
        }

        /* === Sección de Grid === */
        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin: 52px 4px 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-subtle);
        }

        .section-head h2 {
            font-size: 1.85rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-head h2::after {
            content: "";
            width: 48px;
            height: 3px;
            background: var(--gold-gradient);
            border-radius: 2px;
        }

        .section-head span {
            color: var(--text-muted);
            font-size: 0.95rem;
            max-width: 420px;
            text-align: right;
        }

        /* === Grid de Posters === */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 24px;
            padding: 8px 4px;
        }

        /* === Tarjeta de Poster Premium === */
        .poster-card {
            position: relative;
            border-radius: 28px;
            overflow: hidden;
            background: var(--bg-elevated);
            border: 1px solid var(--border-subtle);
            box-shadow: var(--shadow-soft);
            aspect-ratio: 2/3;
            cursor: pointer;
            transition: all var(--transition-bounce);
            isolation: isolate;
        }

        .poster-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: var(--shadow-elevated), var(--gold-glow);
            border-color: var(--border-focus);
            z-index: 10;
        }

        .poster-card::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, transparent 40%, rgba(0,0,0,0.85) 85%, rgba(0,0,0,0.95) 100%);
            z-index: 2;
            opacity: 0.7;
            transition: opacity var(--transition-fast);
        }

        .poster-card:hover::before { opacity: 0.9; }

        .poster-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.4s var(--ease-smooth);
        }

        .poster-card:hover img { transform: scale(1.08); }

        /* Overlay de información */
        .poster-overlay {
            position: absolute;
            inset: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            z-index: 3;
            gap: 12px;
        }

        .poster-topline {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 14px;
            background: var(--gold-gradient);
            color: #2a1c1b;
            border-radius: 99px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            box-shadow: 0 2px 12px rgba(212, 160, 74, 0.3);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 2px 12px rgba(212, 160, 74, 0.3); }
            50% { box-shadow: 0 4px 20px rgba(212, 160, 74, 0.5); }
        }

        .order-pill {
            background: rgba(0, 0, 0, 0.45);
            color: var(--gold-primary);
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 0.75rem;
            font-weight: 600;
            border: 1px solid var(--border-subtle);
            backdrop-filter: blur(4px);
        }

        .poster-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-shadow: 0 2px 8px rgba(0,0,0,0.4);
        }

        .poster-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 12px;
            font-size: 0.82rem;
            color: var(--text-secondary);
        }

        .poster-meta span {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 0;
        }

        .poster-meta span::before {
            content: "•";
            color: var(--gold-primary);
            opacity: 0.7;
        }

        .poster-meta span:first-child::before { content: none; }

        /* === Estado Vacío Mejorado === */
        .empty-shell {
            border-radius: 32px;
            border: 2px dashed var(--border-subtle);
            background: rgba(255, 255, 255, 0.02);
            padding: 64px 32px;
            text-align: center;
            color: var(--text-muted);
            margin: 24px 0;
        }

        .empty-shell h3 {
            font-size: 1.4rem;
            color: var(--text-secondary);
            margin-bottom: 12px;
        }

        .empty-shell p {
            max-width: 480px;
            margin: 0 auto;
            font-size: 0.95rem;
        }

        .empty-icon {
            font-size: 3.5rem;
            margin-bottom: 20px;
            opacity: 0.6;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-12px); }
        }

        /* === Footer de Créditos === */
        .credits {
            margin-top: 36px;
            padding-top: 20px;
            border-top: 1px solid var(--border-subtle);
            color: var(--text-muted);
            font-size: 0.8rem;
            text-align: right;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 6px;
        }

        .credits a {
            color: var(--gold-primary);
            text-decoration: none;
            transition: color var(--transition-fast);
        }

        .credits a:hover { color: var(--gold-soft); }

        /* === Animaciones de Entrada === */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Animación escalonada para las tarjetas */
        .poster-card { animation: fadeInUp 0.5s var(--ease-smooth) both; }
        .poster-card:nth-child(1) { animation-delay: 0.1s; }
        .poster-card:nth-child(2) { animation-delay: 0.15s; }
        .poster-card:nth-child(3) { animation-delay: 0.2s; }
        .poster-card:nth-child(4) { animation-delay: 0.25s; }
        .poster-card:nth-child(5) { animation-delay: 0.3s; }
        .poster-card:nth-child(n+6) { animation-delay: 0.35s; }

        /* === Responsive Mejorado === */
        @media (max-width: 1024px) {
            .page-shell { padding: 24px 18px 44px; }
            .hero { padding: 36px 28px; }
            .grid { grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 20px; }
            .section-head { flex-direction: column; align-items: flex-start; gap: 8px; }
            .section-head span { text-align: left; }
        }

        @media (max-width: 640px) {
            .hero { padding: 28px 20px; border-radius: 28px; }
            .hero h1 { font-size: clamp(2.8rem, 12vw, 4.2rem); }
            .hero p { font-size: 1rem; }
            .hero-actions { flex-direction: column; align-items: flex-start; }
            .btn { width: 100%; justify-content: center; }
            .grid { grid-template-columns: repeat(2, 1fr); gap: 16px; }
            .poster-card { aspect-ratio: 2/3; min-height: 240px; }
            .poster-title { font-size: 0.95rem; }
            .section-head h2 { font-size: 1.5rem; }
            .empty-shell { padding: 48px 20px; }
        }

        /* === Accesibilidad === */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        .poster-card:focus-visible,
        .btn:focus-visible {
            outline: 2px solid var(--gold-primary);
            outline-offset: 3px;
        }

        /* === Skeleton Loading (opcional para JS) === */
        .skeleton {
            background: linear-gradient(90deg, rgba(255,255,255,0.04) 25%, rgba(255,255,255,0.08) 50%, rgba(255,255,255,0.04) 75%);
            background-size: 200% 100%;
            animation: loading 1.4s ease-in-out infinite;
            border-radius: inherit;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    </style>
</head>
<body>
    <div class="page-shell">
        <!-- Hero Section -->
        

        <!-- Sección de Grid -->
        <div class="section-head">
            <div>
                <h2>Poster Wall</h2>
            </div>
            
        </div>

        @if ($peliculas->isEmpty())
            <!-- Estado Vacío -->
            <div class="empty-shell" role="status">
                <div class="empty-icon">🎞️</div>
                <h3>Aún no hay estrenos cargados</h3>
                <p>Desde el panel de administración, marca películas como "estreno", sube sus pósters y aparecerán automáticamente en esta galería.</p>
            </div>
        @else
            <!-- Grid de Películas -->
            <section class="grid" aria-label="Galería de estrenos">
                @foreach ($peliculas as $pelicula)
                    <article class="poster-card" tabindex="0">
                        <img 
                            src="{{ $pelicula->imagen_estreno_url }}" 
                            alt="Póster de {{ $pelicula->titulo }}"
                            loading="lazy"
                            onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22200%22 height=%22300%22 viewBox=%220 0 200 300%22%3E%3Crect fill=%22%231a1011%22 width=%22200%22 height=%22300%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 fill=%22%23a8958a%22 font-family=%22sans-serif%22 font-size=%2214%22%3ESin imagen%3C/text%3E%3C/svg%3E'"
                        >
                        <div class="poster-overlay">
                            <div class="poster-topline">
                                <span class="badge" aria-label="Película de estreno">Estreno</span>
                                @if ($pelicula->orden_estreno)
                                    <span class="order-pill">#{{ $pelicula->orden_estreno }}</span>
                                @endif
                            </div>
                            <h3 class="poster-title">{{ $pelicula->titulo }}</h3>
                            <div class="poster-meta" aria-label="Información de la película">
                                <span>{{ $pelicula->duracion_formato }}</span>
                                <span>{{ $pelicula->formato }}</span>
                                <span>{{ $pelicula->categoria?->nombre ?? 'General' }}</span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif

        <!-- Footer de Créditos -->
        <div class="credits">
            <span>🎬</span>
            <span>Datos y pósters proporcionados por <a href="https://www.themoviedb.org" target="_blank" rel="noopener noreferrer">TMDb</a></span>
        </div>
    </div>

    {{-- Optional: Script para micro-interacciones --}}
    <script>
        // Efecto de hover suave en tarjetas para móviles
        document.querySelectorAll('.poster-card').forEach(card => {
            card.addEventListener('touchstart', function() {
                this.style.transform = 'translateY(-4px) scale(1.01)';
            }, { passive: true });
            card.addEventListener('touchend', function() {
                this.style.transform = '';
            });
        });

        // Lazy load mejorado con Intersection Observer (opcional)
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                            img.removeAttribute('data-src');
                            observer.unobserve(img);
                        }
                    }
                });
            }, { rootMargin: '100px' });

            document.querySelectorAll('img[loading="lazy"]').forEach(img => {
                if (!img.complete) observer.observe(img);
            });
        }
    </script>
</body>
</html>
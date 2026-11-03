@php
    $displayName = $company->display_name ?? config('app.name', 'Cinema');
    $visitasPagadas = (int) ($loyaltyStatus['paid_visits'] ?? 0);
    $visitasGratisUsadas = (int) ($loyaltyStatus['free_visits_used'] ?? 0);
    $visitasAcumuladas = $visitasPagadas + $visitasGratisUsadas;
    $requiredVisits = (int) ($loyaltyStatus['required_visits'] ?? 5);
    $progressPercent = $requiredVisits > 0
        ? min(100, (int) round(($visitasPagadas / $requiredVisits) * 100))
        : 0;
    $nextReward = (int) ($loyaltyStatus['visits_to_next_reward'] ?? $requiredVisits);
    $availableRewards = (int) ($loyaltyStatus['available_rewards'] ?? 0);
    $ultimaVisita = filled($cliente?->ultima_visita_at ?? null)
        ? \Carbon\Carbon::parse($cliente->ultima_visita_at)->translatedFormat('d M Y')
        : null;
    $initials = collect(explode(' ', trim($displayName)))->filter()->take(2)->map(fn ($item) => mb_strtoupper(mb_substr($item, 0, 1)))->implode('');
    $initials = $initials ?: 'CP';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal de cliente | {{ $displayName }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #F8FAFC;
            --surface: #FFFFFF;
            --text-main: #0F172A;
            --text-muted: #64748B;
            --border-light: #E2E8F0;
            --primary: #4F46E5;
            --primary-hover: #4338CA;
            --success: #10B981;
            --success-bg: #D1FAE5;
            --success-text: #065F46;
            --warning: #F59E0B;
            --danger: #EF4444;
            --radius-md: 12px;
            --radius-lg: 20px;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .portal-shell {
            width: min(1200px, 92%);
            margin: 2rem auto 4rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        /* Hero / Header */
        .portal-hero {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
        }

        .brand { display: flex; align-items: center; gap: 1.25rem; }
        .brand-mark {
            width: 56px; height: 56px;
            border-radius: var(--radius-md);
            background: linear-gradient(135deg, var(--primary), #818CF8);
            color: #fff;
            font-size: 1.25rem;
            font-weight: 800;
            display: grid;
            place-items: center;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.3);
        }
        .brand-mark img { width: 100%; height: 100%; object-fit: cover; }
        
        .brand-copy h1 { font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.25rem; }
        .brand-copy p { color: var(--text-muted); font-size: 0.95rem; max-width: 600px; }
        
        .hero-chip {
            background: #EEF2FF; color: var(--primary);
            padding: 0.5rem 1rem; border-radius: 99px;
            font-size: 0.85rem; font-weight: 600;
            border: 1px solid #E0E7FF;
        }

        /* Alerts */
        .alert { padding: 1rem 1.25rem; border-radius: var(--radius-md); font-weight: 500; font-size: 0.95rem; display: flex; align-items: center; gap: 0.75rem; }
        .alert-success { background: var(--success-bg); color: var(--success-text); border: 1px solid #A7F3D0; }
        .alert-error { background: #FEE2E2; color: #991B1B; border: 1px solid #FECACA; }

        /* Search Section */
        .search-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-light);
            text-align: center;
        }
        .search-card h2 { font-size: 1.5rem; font-weight: 800; margin-bottom: 0.5rem; }
        .search-card p { color: var(--text-muted); margin-bottom: 1.5rem; }
        
        .search-form {
            display: flex;
            max-width: 600px;
            margin: 0 auto;
            gap: 0.75rem;
        }
        .search-input {
            flex: 1;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-light);
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-main);
            transition: all 0.2s;
            background: var(--bg-color);
        }
        .search-field { flex: 1; min-width: 0; text-align: left; }
        .search-field label { display: block; margin-bottom: .35rem; color: var(--text-muted); font-size: .8rem; font-weight: 600; }
        .search-field .search-input { width: 100%; }
        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
            background: var(--surface);
        }
        .search-btn {
            padding: 0 2rem;
            border: none;
            border-radius: var(--radius-md);
            background: var(--primary);
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 6px rgba(79, 70, 229, 0.2);
        }
        .search-btn:hover { background: var(--primary-hover); transform: translateY(-1px); }

        /* Grid Layout */
        .portal-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
        }

        /* Cards */
        .card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .card-head {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #FDFDFE;
        }
        .card-head h3 { font-size: 1.15rem; font-weight: 700; }
        .card-head p { font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem; }
        .card-body { padding: 1.5rem; }

        /* Stats Grid */
        .stats-grid {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem;
        }
        .stat-box {
            padding: 1.25rem;
            border-radius: var(--radius-md);
            background: var(--bg-color);
            border: 1px solid var(--border-light);
            display: flex; flex-direction: column; justify-content: center;
        }
        .stat-box.highlight { background: #EEF2FF; border-color: #C7D2FE; }
        .stat-box.success { background: #ECFDF5; border-color: #A7F3D0; }
        
        .stat-label { font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: var(--text-muted); letter-spacing: 0.05em; margin-bottom: 0.5rem; }
        .stat-value { font-size: 2rem; font-weight: 800; color: var(--text-main); line-height: 1; }
        .stat-box.highlight .stat-value { color: var(--primary); }
        .stat-box.success .stat-value { color: var(--success); }
        .stat-sub { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem; }

        /* Progress Bar */
        .progress-box {
            margin-top: 1.5rem; padding: 1.25rem;
            border-radius: var(--radius-md);
            background: var(--surface);
            border: 1px solid var(--border-light);
        }
        .progress-top { display: flex; justify-content: space-between; font-size: 0.9rem; font-weight: 600; margin-bottom: 0.75rem; }
        .progress-track { height: 10px; border-radius: 99px; background: #E2E8F0; overflow: hidden; }
        .progress-fill { height: 100%; background: var(--success); border-radius: 99px; transition: width 1s ease-in-out; }
        .progress-note { font-size: 0.85rem; color: var(--text-muted); margin-top: 0.75rem; }

        /* Badges */
        .badge {
            padding: 0.35rem 0.75rem; border-radius: 99px; font-size: 0.75rem; font-weight: 700;
            background: #F1F5F9; color: var(--text-muted); border: 1px solid var(--border-light);
        }
        .badge-blue { background: #EEF2FF; color: var(--primary); border-color: #E0E7FF; }
        
        /* Promos */
        .section-label { display: flex; align-items: center; justify-content: space-between; margin: 1.5rem 0 1rem; }
        .section-label h4 { font-size: 1rem; font-weight: 700; color: var(--text-main); }
        .promos-grid { display: grid; gap: 1rem; }
        .promo-card {
            padding: 1.25rem; border-radius: var(--radius-md);
            border: 1px solid var(--border-light); background: var(--surface);
            transition: box-shadow 0.2s;
        }
        .promo-card:hover { box-shadow: var(--shadow-md); border-color: #CBD5E1; }
        .promo-card.personal { background: #F8FAFC; border-left: 4px solid var(--primary); }
        
        .promo-top { display: flex; justify-content: space-between; margin-bottom: 0.75rem; }
        .promo-code { font-family: monospace; background: #E2E8F0; padding: 0.25rem 0.5rem; border-radius: 6px; font-weight: 700; font-size: 0.85rem; color: var(--text-main); }
        .promo-name { font-size: 1.05rem; font-weight: 700; margin-bottom: 0.25rem; }
        .promo-desc { font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1rem; }
        .promo-meta { display: flex; justify-content: space-between; font-size: 0.8rem; font-weight: 600; color: var(--text-muted); padding-top: 1rem; border-top: 1px solid var(--border-light); }

        /* Sidebar: Client Detail */
        .client-card {
            background: var(--bg-color); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-light); margin-bottom: 1rem; text-align: center;
        }
        .client-avatar { width: 64px; height: 64px; border-radius: 50%; background: #E2E8F0; color: var(--text-muted); display: grid; place-items: center; font-size: 1.5rem; font-weight: 700; margin: 0 auto 0.75rem; }
        .client-name { font-weight: 800; font-size: 1.1rem; }
        .client-dni { font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem; font-family: monospace; }
        
        .detail-item {
            display: flex; justify-content: space-between; padding: 0.85rem 0; border-bottom: 1px solid var(--border-light); font-size: 0.9rem;
        }
        .detail-item:last-child { border-bottom: none; }
        .detail-label { color: var(--text-muted); font-weight: 500; }
        .detail-value { font-weight: 700; color: var(--text-main); }

        /* Empty States */
        .empty-state {
            padding: 3rem 1.5rem; text-align: center; background: var(--bg-color); border-radius: var(--radius-md); border: 1px dashed #CBD5E1;
        }
        .empty-state h4 { font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--text-main); }
        .empty-state p { color: var(--text-muted); font-size: 0.95rem; max-width: 400px; margin: 0 auto; }

        /* Helper List */
        .helper-list { padding-left: 1.5rem; color: var(--text-muted); font-size: 0.9rem; margin-top: 0.5rem; }
        .helper-list li { margin-bottom: 0.5rem; }

        /* Responsive */
        @media (max-width: 992px) {
            .portal-grid { grid-template-columns: 1fr; }
            .portal-hero { flex-direction: column; text-align: center; gap: 1.5rem; }
            .brand { flex-direction: column; }
        }
        @media (max-width: 640px) {
            .stats-grid { grid-template-columns: 1fr; }
            .search-form { flex-direction: column; }
            .search-btn { padding: 1rem; }
        }
    </style>
</head>
<body>
<main class="portal-shell">
    
    <!-- HEADER -->
  

    @if (session('success'))
        <div class="alert alert-success">
            <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            {{ session('success') }}
        </div>
    @endif

    <!-- BUSCADOR -->
    <section class="search-card">
        <h2>Consulta tu estado</h2>
        <p>Ingresa tu DNI y tu fecha de nacimiento para ver tus visitas, premios y beneficios.</p>
        <form action="{{ route('portal.cliente.consultar') }}" method="POST" class="search-form" autocomplete="off">
            @csrf
            <div class="search-field">
                <label for="portal-dni">DNI</label>
                <input type="text" id="portal-dni" name="dni" value="{{ $dni }}" class="search-input" inputmode="numeric" maxlength="8" pattern="\d{8}" placeholder="12345678" autocomplete="off" required>
            </div>
            <div class="search-field">
                <label for="portal-fecha">Fecha de nacimiento</label>
                <input type="date" id="portal-fecha" name="fecha_nacimiento" class="search-input" max="{{ now('America/Lima')->toDateString() }}" autocomplete="off" required>
            </div>
            <button type="submit" class="search-btn">Consultar</button>
        </form>
    </section>

    @if ($searchError)
        <div class="alert alert-error">
            <svg width="20" height="20" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
            {{ $searchError }}
        </div>
    @endif


    @if ($cliente)
        <section class="portal-grid">
            
            <!-- COLUMNA PRINCIPAL -->
            <div class="main-content" style="display: flex; flex-direction: column; gap: 1.5rem;">
                
                <!-- ESTADO DE VISITAS -->
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h3>Resumen de Visitas</h3>
                            <p>Progreso actual de tus cortesías y visitas totales.</p>
                        </div>
                        <span class="badge badge-blue">DNI {{ $cliente->dni }}</span>
                    </div>
                    <div class="card-body">
                        <div class="stats-grid">
                            <div class="stat-box">
                                <div class="stat-label">Acumuladas</div>
                                <div class="stat-value">{{ $visitasAcumuladas }}</div>
                                <div class="stat-sub">Pagadas + Canjes</div>
                            </div>
                            <div class="stat-box highlight">
                                <div class="stat-label">Pagadas Actuales</div>
                                <div class="stat-value">{{ $visitasPagadas }}</div>
                                <div class="stat-sub">Cuentan para premio</div>
                            </div>
                            <div class="stat-box success">
                                <div class="stat-label">Cortesías Disponibles</div>
                                <div class="stat-value">{{ $availableRewards }}</div>
                                <div class="stat-sub">{{ $availableRewards > 0 ? '¡Listas para usar!' : 'Sigue acumulando' }}</div>
                            </div>
                        </div>

                        <div class="progress-box">
                            <div class="progress-top">
                                <span>Avance hacia la siguiente cortesía</span>
                                <span>{{ $visitasPagadas }} / {{ $requiredVisits }}</span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill" style="width: {{ $progressPercent }}%;"></div>
                            </div>
                            <div class="progress-note">
                                @if ($availableRewards > 0)
                                    🎉 ¡Felicidades! Tienes una cortesía disponible.
                                @else
                                    Te faltan <strong>{{ $nextReward }}</strong> visita(s) para desbloquear tu próxima cortesía.
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PROMOCIONES -->
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h3>Mis Promociones</h3>
                            <p>Beneficios activos listos para ser aplicados.</p>
                        </div>
                        <span class="badge">{{ $promociones->count() }} Activas</span>
                    </div>
                    <div class="card-body">
                        @if ($promociones->isEmpty())
                            <div class="empty-state" style="padding: 2rem;">
                                <h4>Sin promociones por ahora</h4>
                                <p>Sigue visitándonos para desbloquear beneficios exclusivos.</p>
                            </div>
                        @else
                            @if ($personalPromociones->isNotEmpty())
                                <div class="section-label">
                                    <h4>Para ti</h4>
                                    <span class="badge badge-blue">Personalizadas</span>
                                </div>
                                <div class="promos-grid">
                                    @foreach ($personalPromociones as $promo)
                                        <article class="promo-card personal">
                                            <div class="promo-top">
                                                <span class="promo-code">{{ $promo['code'] }}</span>
                                                <span class="badge">Exclusiva</span>
                                            </div>
                                            <h5 class="promo-name">{{ $promo['name'] }}</h5>
                                            <div class="promo-desc">{{ $promo['description'] ?: 'Promoción especial vinculada a tu cuenta.' }}</div>
                                            <div class="promo-meta">
                                                <span style="color: var(--primary);">{{ $promo['discount_label'] }}</span>
                                                <span>{{ $promo['ends_at'] ? 'Vence ' . $promo['ends_at'] : 'Sin vencimiento' }}</span>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            @endif

                            @if ($generalPromociones->isNotEmpty())
                                <div class="section-label" style="margin-top: 2rem;">
                                    <h4>Promociones Generales</h4>
                                    <span class="badge">Para todos</span>
                                </div>
                                <div class="promos-grid">
                                    @foreach ($generalPromociones as $promo)
                                        <article class="promo-card">
                                            <div class="promo-top">
                                                <span class="promo-code">{{ $promo['code'] }}</span>
                                                <span class="badge">{{ ucfirst($promo['applies_to']) }}</span>
                                            </div>
                                            <h5 class="promo-name">{{ $promo['name'] }}</h5>
                                            <div class="promo-desc">{{ $promo['description'] ?: 'Promoción activa para clientes registrados.' }}</div>
                                            <div class="promo-meta">
                                                <span style="color: var(--text-main);">{{ $promo['discount_label'] }}</span>
                                                <span>{{ $promo['ends_at'] ? 'Vence ' . $promo['ends_at'] : 'Sin vencimiento' }}</span>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

            </div>

            <!-- SIDEBAR -->
            <aside style="display: flex; flex-direction: column; gap: 1.5rem;">
                
                <div class="card">
                    <div class="card-head">
                        <h3>Perfil de Cliente</h3>
                    </div>
                    <div class="card-body">
                        <div class="client-card">
                            <div class="client-avatar">
                                {{ mb_substr($cliente->nombre_completo ?: $cliente->nombre, 0, 1) }}
                            </div>
                            <div class="client-name">{{ $cliente->nombre_completo ?: $cliente->nombre }}</div>
                            <div class="client-dni">DNI: {{ $cliente->dni ?: 'Sin registro' }}</div>
                        </div>
                        
                        <div class="detail-item">
                            <span class="detail-label">Última visita</span>
                            <span class="detail-value">{{ $ultimaVisita ?: 'Sin registros' }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Promos Activas</span>
                            <span class="detail-value">{{ $promociones->count() }}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Siguiente Cortesía</span>
                            <span class="detail-value" style="color: {{ $availableRewards > 0 ? 'var(--success)' : 'inherit' }}">
                                {{ $availableRewards > 0 ? '¡Disponible!' : "Faltan $nextReward" }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <h3>¿Cómo funciona?</h3>
                    </div>
                    <div class="card-body">
                        <ul class="helper-list">
                            <li>Ingresa tu DNI y fecha de nacimiento para consultar tu estado.</li>
                            <li>Tus visitas pagadas se suman automáticamente al asistir.</li>
                            <li>Al llegar a la meta, tu siguiente visita será gratis.</li>
                            <li>Revisa esta página para no perderte promociones exclusivas.</li>
                        </ul>
                    </div>
                </div>

            </aside>
        </section>
    @elseif (! $searched)
        <!-- Estado inicial antes de buscar -->
        <div class="empty-state" style="max-width: 600px; margin: 0 auto; background: transparent; border: none;">
            <svg width="48" height="48" style="color: var(--border-light); margin-bottom: 1rem;" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 2a4 4 0 00-4 4v1H5a1 1 0 00-.994.89l-1 9A1 1 0 004 18h12a1 1 0 00.994-1.11l-1-9A1 1 0 0015 7h-1V6a4 4 0 00-4-4zm2 5V6a2 2 0 10-4 0v1h4zm-6 3a1 1 0 112 0 1 1 0 01-2 0zm7-1a1 1 0 100 2 1 1 0 000-2z" clip-rule="evenodd"></path></svg>
            <p style="color: var(--text-muted);">Pedimos tu fecha de nacimiento para proteger tus datos. Si es tu primera visita, regístrate en recepción.</p>
        </div>
    @endif
</main>
</body>
</html>

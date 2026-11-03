@extends('layouts.admin')

@section('title', 'Buscador Global')

@section('content')
@php
    $groups = [
        'clientes' => ['label' => 'Clientes', 'icon' => 'fas fa-id-card', 'tone' => '#0ea5e9'],
        'peliculas' => ['label' => 'Peliculas', 'icon' => 'fas fa-film', 'tone' => '#16a34a'],
        'productos' => ['label' => 'Productos', 'icon' => 'fas fa-box-open', 'tone' => '#f59e0b'],
        'servicios' => ['label' => 'Servicios', 'icon' => 'fas fa-handshake', 'tone' => '#6366f1'],
        'ventas' => ['label' => 'Ventas', 'icon' => 'fas fa-cash-register', 'tone' => '#ef4444'],
        'salas' => ['label' => 'Salas', 'icon' => 'fas fa-door-open', 'tone' => '#14b8a6'],
        'usuarios' => ['label' => 'Usuarios', 'icon' => 'fas fa-user', 'tone' => '#64748b'],
    ];

    $toneClasses = [
        'success' => 'search-badge-success',
        'warning' => 'search-badge-warning',
        'danger' => 'search-badge-danger',
        'info' => 'search-badge-info',
    ];
@endphp

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    body, .content-wrapper {
        background: #edf2f7 !important;
        font-family: 'Plus Jakarta Sans', sans-serif !important;
    }

    .search-shell {
        padding: 18px 12px 34px;
    }

    .search-header {
        background: var(--hp-surface);
        border: 1px solid var(--hp-border);
        border-radius: 8px;
        padding: 22px;
        margin-bottom: 14px;
    }

    .search-title {
        color: var(--hp-ink);
        font-size: 1.55rem;
        font-weight: 800;
        margin: 0;
    }

    .search-subtitle {
        color: var(--hp-muted);
        font-size: .9rem;
        margin: 5px 0 0;
    }

    .search-form {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 10px;
        margin-top: 18px;
    }

    .search-input-wrap {
        position: relative;
    }

    .search-input-wrap i {
        color: var(--hp-muted);
        left: 16px;
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
    }

    .search-input {
        border: 1px solid var(--hp-border);
        border-radius: 8px;
        color: var(--hp-ink);
        font-size: .98rem;
        font-weight: 600;
        height: 52px;
        outline: none;
        padding: 0 16px 0 44px;
        width: 100%;
    }

    .search-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
    }

    .search-btn {
        align-items: center;
        background: #0f172a;
        border: 0;
        border-radius: 8px;
        color: #fff;
        display: inline-flex;
        font-weight: 800;
        gap: 8px;
        height: 52px;
        justify-content: center;
        padding: 0 22px;
        white-space: nowrap;
    }

    .search-layout {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 14px;
    }

    .search-panel {
        background: var(--hp-surface);
        border: 1px solid var(--hp-border);
        border-radius: 8px;
        padding: 14px;
    }

    .module-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .module-chip {
        align-items: center;
        border: 1px solid var(--hp-border);
        border-radius: 8px;
        color: var(--hp-ink);
        display: flex;
        gap: 10px;
        justify-content: space-between;
        padding: 10px;
        text-decoration: none !important;
    }

    .module-chip:hover {
        background: var(--hp-surface-2);
        color: var(--hp-ink);
    }

    .module-left {
        align-items: center;
        display: flex;
        gap: 10px;
        min-width: 0;
    }

    .module-icon {
        align-items: center;
        border-radius: 8px;
        color: #fff;
        display: flex;
        height: 34px;
        justify-content: center;
        width: 34px;
    }

    .module-label {
        font-size: .84rem;
        font-weight: 800;
    }

    .module-count {
        background: var(--hp-surface-2);
        border-radius: 999px;
        color: var(--hp-ink);
        font-size: .78rem;
        font-weight: 800;
        min-width: 30px;
        padding: 3px 9px;
        text-align: center;
    }

    .search-summary {
        color: var(--hp-muted);
        font-size: .82rem;
        font-weight: 700;
        margin-bottom: 12px;
        text-transform: uppercase;
    }

    .top-results {
        display: grid;
        gap: 8px;
        margin-bottom: 14px;
    }

    .result-card {
        align-items: center;
        background: var(--hp-surface);
        border: 1px solid var(--hp-border);
        border-radius: 8px;
        color: inherit;
        display: grid;
        grid-template-columns: auto 1fr auto;
        gap: 12px;
        padding: 12px;
        text-decoration: none !important;
        transition: border-color .18s, box-shadow .18s, transform .14s;
    }

    .result-card:hover {
        border-color: #bfdbfe;
        box-shadow: 0 10px 24px rgba(15, 23, 42, .08);
        color: inherit;
        transform: translateY(-1px);
    }

    .result-icon {
        align-items: center;
        background: var(--hp-surface-2);
        border-radius: 8px;
        color: var(--hp-ink);
        display: flex;
        height: 42px;
        justify-content: center;
        width: 42px;
    }

    .result-title {
        color: var(--hp-ink);
        font-size: .94rem;
        font-weight: 800;
        line-height: 1.25;
        margin-bottom: 3px;
    }

    .result-subtitle {
        color: var(--hp-muted);
        font-size: .8rem;
        line-height: 1.35;
    }

    .result-meta {
        color: var(--hp-ink);
        font-size: .78rem;
        font-weight: 800;
        margin-top: 5px;
    }

    .search-badge {
        border-radius: 999px;
        font-size: .72rem;
        font-weight: 800;
        padding: 4px 9px;
        white-space: nowrap;
    }

    .search-badge-success { background: var(--hp-success-soft); color: var(--hp-success); }
    .search-badge-warning { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .search-badge-danger { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .search-badge-info { background: var(--hp-info-soft); color: var(--hp-info); }

    .group-section {
        scroll-margin-top: 80px;
    }

    .group-head {
        align-items: center;
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .group-title {
        align-items: center;
        color: var(--hp-ink);
        display: flex;
        font-size: .98rem;
        font-weight: 800;
        gap: 8px;
        margin: 0;
    }

    .group-results {
        display: grid;
        gap: 8px;
    }

    .empty-box {
        align-items: center;
        background: var(--hp-surface);
        border: 1px dashed var(--hp-border);
        border-radius: 8px;
        color: var(--hp-muted);
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 260px;
        padding: 28px;
        text-align: center;
    }

    .empty-box i {
        color: #2563eb;
        font-size: 2rem;
        margin-bottom: 12px;
    }

    /* ── Rediseño command center ── */
    .global-search-page {
        --search-primary: var(--hp-primary, #138ba5);
        --search-primary-dark: var(--hp-primary-dark, #0d6f85);
        --search-soft: var(--hp-accent-soft, #e5f6f8);
        --search-surface: var(--hp-surface, #fff);
        --search-surface-2: var(--hp-surface-2, #f8fafc);
        --search-ink: var(--hp-ink, #172033);
        --search-muted: var(--hp-muted, #7a8598);
        --search-border: var(--hp-border, #e2e8f0);
        max-width: 1760px;
        margin: 0 auto;
        padding-right: 0;
        padding-left: 0;
        font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }

    body.hp-app-shell,
    body.hp-app-shell .content-wrapper { background: var(--hp-body-bg, #f4f6f9) !important; }
    .global-search-page .search-header {
        position: relative;
        overflow: hidden;
        margin-bottom: 22px;
        padding: 28px 30px 30px;
        border: 0;
        border-radius: 22px;
        background: linear-gradient(135deg, var(--hp-sidebar-bg, #102e3b), var(--search-primary-dark));
        box-shadow: 0 16px 34px rgba(var(--hp-primary-rgb), .18);
    }
    .global-search-page .search-header::after {
        position: absolute;
        right: -50px;
        bottom: -100px;
        width: 260px;
        height: 260px;
        border: 38px solid rgba(255, 255, 255, .08);
        border-radius: 50%;
        content: '';
    }
    .global-search-page .search-title { position: relative; z-index: 1; color: #fff; font-size: 1.7rem; }
    .global-search-page .search-title .text-primary { color: #fff !important; }
    .global-search-page .search-subtitle { position: relative; z-index: 1; color: rgba(255,255,255,.76); }
    .global-search-page .search-form { position: relative; z-index: 1; margin-top: 22px; }
    .global-search-page .search-input-wrap { display: flex; align-items: center; border-radius: 13px; background: var(--hp-surface); box-shadow: 0 8px 18px rgba(15, 23, 42, .14); }
    .global-search-page .search-input-wrap i { color: var(--search-primary); }
    .global-search-page .search-input { height: 56px; border: 0; border-radius: 13px; font-size: .98rem; box-shadow: none; }
    .global-search-page .search-input:focus { border: 0; box-shadow: 0 0 0 4px rgba(255,255,255,.28); }
    .global-search-page .search-btn { height: 56px; border-radius: 13px; background: var(--hp-surface); color: var(--search-primary-dark); box-shadow: 0 8px 18px rgba(15, 23, 42, .14); }
    .global-search-page .search-btn:hover { background: var(--search-soft); color: var(--search-primary-dark); }
    .global-search-page .search-header > div:first-child > .module-count,
    .global-search-page .search-header .module-count { position: relative; z-index: 1; background: rgba(255,255,255,.16); color: #fff; }
    .global-search-page .search-layout { grid-template-columns: 250px minmax(0, 1fr); gap: 18px; }
    .global-search-page .search-panel { border-color: var(--search-border); border-radius: 18px; background: var(--search-surface); box-shadow: 0 10px 26px rgba(15, 23, 42, .045); }
    .global-search-page .search-summary { color: var(--search-muted); letter-spacing: .1em; }
    .global-search-page .module-chip { border-color: transparent; border-radius: 12px; background: var(--search-surface-2); color: var(--search-ink); }
    .global-search-page .module-chip:hover { border-color: rgba(var(--hp-primary-rgb), .24); background: var(--search-soft); color: var(--search-primary-dark); transform: translateX(2px); }
    .global-search-page .module-count { background: var(--search-soft); color: var(--search-primary-dark); }
    .global-search-page .group-title { color: var(--search-ink); }
    .global-search-page .result-card { border-color: var(--search-border); background: var(--search-surface); border-radius: 14px; }
    .global-search-page .result-card:hover { border-color: rgba(var(--hp-primary-rgb), .34); background: var(--search-surface-2); box-shadow: 0 12px 24px rgba(15, 23, 42, .08); }
    .global-search-page .result-icon { background: var(--search-soft); color: var(--search-primary); }
    .global-search-page .result-title { color: var(--search-ink); }
    .global-search-page .result-subtitle { color: var(--search-muted); }
    .global-search-page .result-meta { color: var(--search-ink); }
    .global-search-page .empty-box { min-height: 300px; border-color: var(--search-border); border-radius: 18px; background: var(--search-surface); color: var(--search-muted); box-shadow: 0 10px 26px rgba(15, 23, 42, .045); }
    .global-search-page .empty-box i { color: var(--search-primary); }
    html[data-hp-theme="dark"] .global-search-page .search-header { box-shadow: 0 0 0 1px rgba(255,255,255,.08); }
    html[data-hp-theme="dark"] .global-search-page .search-panel,
    html[data-hp-theme="dark"] .global-search-page .result-card,
    html[data-hp-theme="dark"] .global-search-page .empty-box { box-shadow: 0 0 0 1px var(--search-border); }

    @media (max-width: 980px) {
        .search-layout {
            grid-template-columns: 1fr;
        }

        .module-list {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 640px) {
        .search-shell {
            padding: 12px 4px 24px;
        }

        .search-form {
            grid-template-columns: 1fr;
        }

        .search-btn {
            width: 100%;
        }

        .module-list {
            grid-template-columns: 1fr;
        }

        .result-card {
            grid-template-columns: auto 1fr;
        }

        .search-badge {
            grid-column: 2;
            justify-self: start;
        }
    }
</style>

<div class="container-fluid search-shell global-search-page">
    <div class="search-header">
        <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:12px;">
            <div>
                <h1 class="search-title"><i class="fas fa-search mr-2 text-primary"></i>Buscador Global</h1>
        <p class="search-subtitle">Encuentra clientes, películas, productos, servicios, ventas, salas y usuarios desde un solo lugar.</p>
            </div>
            @if ($query !== '' && mb_strlen($query) >= 2)
                <div class="module-count" style="font-size:.9rem;min-width:48px;">{{ $total }}</div>
            @endif
        </div>

        <form method="GET" action="{{ route('global-search.index') }}" class="search-form">
            <div class="search-input-wrap">
                <i class="fas fa-search"></i>
                <input
                    type="search"
                    name="q"
                    class="search-input"
                    value="{{ $query }}"
                    placeholder="Cliente, DNI, pelicula, producto, sala, venta o servicio"
                    autofocus
                    autocomplete="off"
                >
            </div>
            <button type="submit" class="search-btn">
                <i class="fas fa-arrow-right"></i> Buscar
            </button>
        </form>
    </div>

    @if ($query === '')
        <div class="empty-box">
            <i class="fas fa-compass"></i>
            <div class="font-weight-bold mb-1">Empieza escribiendo una busqueda</div>
                    <div>Prueba con un DNI, nombre de cliente, título de película, producto o número de venta.</div>
        </div>
    @elseif (mb_strlen($query) < 2)
        <div class="empty-box">
            <i class="fas fa-keyboard"></i>
            <div class="font-weight-bold mb-1">Falta un poco mas</div>
                    <div>Escribe al menos 2 caracteres para mostrar resultados.</div>
        </div>
    @else
        <div class="search-layout">
            <aside class="search-panel">
                        <div class="search-summary">Módulos</div>
                <div class="module-list">
                    @foreach ($groups as $key => $group)
                        <a href="#group-{{ $key }}" class="module-chip">
                            <span class="module-left">
                                <span class="module-icon" style="background:{{ $group['tone'] }};">
                                    <i class="{{ $group['icon'] }}"></i>
                                </span>
                                <span class="module-label">{{ $group['label'] }}</span>
                            </span>
                            <span class="module-count">{{ $counts[$key] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>
            </aside>

            <main>
                @if ($total === 0)
                    <div class="empty-box">
                        <i class="fas fa-search-minus"></i>
                        <div class="font-weight-bold mb-1">No encontre coincidencias</div>
                        <div>Revisa el texto o prueba con una palabra mas corta.</div>
                    </div>
                @else
                    @if ($topResults->isNotEmpty())
                        <section class="search-panel mb-3">
                            <div class="group-head">
                                <h2 class="group-title"><i class="fas fa-bolt text-warning"></i>Coincidencias rapidas</h2>
                                <span class="text-muted small">{{ $topResults->count() }} sugerencias</span>
                            </div>
                            <div class="top-results">
                                @foreach ($topResults as $result)
                                    <a href="{{ $result['url'] }}" class="result-card">
                                        <div class="result-icon"><i class="{{ $result['icon'] }}"></i></div>
                                        <div>
                                            <div class="result-title">{{ $result['title'] }}</div>
                                            <div class="result-subtitle">{{ $result['subtitle'] }}</div>
                                            @if (!empty($result['meta']))
                                                <div class="result-meta">{{ $result['meta'] }}</div>
                                            @endif
                                        </div>
                                        <span class="search-badge {{ $toneClasses[$result['tone'] ?? 'info'] ?? 'search-badge-info' }}">
                                            {{ $result['badge'] ?? $groups[$result['group']]['label'] ?? 'Resultado' }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @foreach ($groups as $key => $group)
                        <section class="search-panel group-section mb-3" id="group-{{ $key }}">
                            <div class="group-head">
                                <h2 class="group-title">
                                    <span class="module-icon" style="background:{{ $group['tone'] }};height:30px;width:30px;">
                                        <i class="{{ $group['icon'] }}"></i>
                                    </span>
                                    {{ $group['label'] }}
                                </h2>
                                <span class="module-count">{{ $counts[$key] ?? 0 }}</span>
                            </div>

                            <div class="group-results">
                                @forelse ($results[$key] as $result)
                                    <a href="{{ $result['url'] }}" class="result-card">
                                        <div class="result-icon"><i class="{{ $result['icon'] }}"></i></div>
                                        <div>
                                            <div class="result-title">{{ $result['title'] }}</div>
                                            <div class="result-subtitle">{{ $result['subtitle'] }}</div>
                                            @if (!empty($result['meta']))
                                                <div class="result-meta">{{ $result['meta'] }}</div>
                                            @endif
                                        </div>
                                        <span class="search-badge {{ $toneClasses[$result['tone'] ?? 'info'] ?? 'search-badge-info' }}">
                                            {{ $result['badge'] ?? 'Resultado' }}
                                        </span>
                                    </a>
                                @empty
                                    <div class="text-muted small">Sin coincidencias en este modulo.</div>
                                @endforelse
                            </div>
                        </section>
                    @endforeach
                @endif
            </main>
        </div>
    @endif
</div>
@stop

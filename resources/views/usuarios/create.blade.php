@extends('layouts.admin')

@section('title', 'Crear usuario')

@section('content')
@php
    $defaultRole = old('role');
@endphp

<style>
    /* Tipografía y Encabezado */
    .uc-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
    .uc-kicker { display: inline-flex; align-items: center; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #10b981; margin-bottom: 0.5rem; }
    .uc-title { font-size: 1.75rem; font-weight: 800; letter-spacing: -0.02em; color: var(--hp-ink); }
    .uc-subtitle { color: var(--hp-muted); font-size: 0.95rem; }
    .uc-back-btn { border-radius: 10px; font-weight: 600; border: 1px solid var(--hp-border); color: var(--hp-muted); background: var(--hp-surface); transition: all 0.2s; }
    .uc-back-btn:hover { background: var(--hp-surface-2); color: var(--hp-ink); border-color: var(--hp-border); }

    /* Layout principal */
    .uc-grid { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(380px, 1fr); gap: 1.5rem; align-items: start; }
    .uc-stack { display: grid; gap: 1.5rem; }

    /* Tarjetas base */
    .uc-card { border: none; border-radius: 16px; background: var(--hp-surface); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -2px rgba(0,0,0,0.025); overflow: hidden; border: 1px solid var(--hp-border); }
    .uc-card-head { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--hp-border); display: flex; justify-content: space-between; align-items: center; background: var(--hp-surface); }
    .uc-card-title { margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--hp-ink); }
    .uc-card-subtitle { margin: 0.25rem 0 0; font-size: 0.85rem; color: var(--hp-muted); }
    .uc-card-body { padding: 1.5rem; }

    /* Buscador DNI Mejorado */
    .dni-panel { background: linear-gradient(145deg, #0f172a 0%, #1e293b 100%); position: relative; overflow: hidden; }
    .dni-panel::after { content: ''; position: absolute; top: 0; right: 0; width: 150px; height: 150px; background: radial-gradient(circle, rgba(16,185,129,0.15) 0%, transparent 70%); top: -50px; right: -50px; }
    .dni-panel .uc-card-head { background: transparent; border-bottom: 1px solid rgba(255,255,255,0.08); }
    .dni-panel .uc-card-title { color: #f8fafc; }
    .dni-panel .uc-card-subtitle { color: var(--hp-muted); }
    
    .dni-input-group { display: flex; gap: 0.75rem; margin-top: 0.5rem; }
    .dni-input { flex: 1; min-height: 48px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.2); background: rgba(255,255,255,0.05); color: #fff; padding: 0.75rem 1rem; font-size: 1.1rem; letter-spacing: 0.1em; font-weight: 600; transition: all 0.2s; }
    .dni-input:focus { background: rgba(255,255,255,0.1); border-color: #10b981; outline: none; box-shadow: 0 0 0 3px rgba(16,185,129,0.2); }
    .dni-input::placeholder { color: rgba(255,255,255,0.4); letter-spacing: normal; font-weight: 400; }
    .dni-search-btn { min-width: 130px; border: none; border-radius: 10px; background: #10b981; color: #fff; font-weight: 600; transition: all 0.2s; }
    .dni-search-btn:hover:not(:disabled) { background: #059669; transform: translateY(-1px); }
    .dni-search-btn:disabled { opacity: 0.7; cursor: not-allowed; }
    
    .dni-result { margin-top: 1rem; border-radius: 10px; padding: 1rem; display: none; align-items: center; gap: 0.75rem; font-size: 0.9rem; animation: fadeIn 0.3s ease; }
    .dni-result.show { display: flex; }
    .dni-result.success { background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.2); color: #34d399; }
    .dni-result.error { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.2); color: #f87171; }

    /* Formulario de datos */
    .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.25rem; }
    .form-grid .full { grid-column: 1 / -1; }
    .u-label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--hp-muted); margin-bottom: 0.5rem; }
    .u-control { min-height: 46px; border-radius: 10px; border: 1px solid var(--hp-border); background-color: var(--hp-surface-2); font-size: 0.95rem; color: var(--hp-ink); transition: all 0.2s; }
    .u-control:focus { background-color: var(--hp-surface); border-color: #10b981; box-shadow: 0 0 0 3px rgba(16,185,129,0.15); }
    .u-help { margin-top: 0.35rem; font-size: 0.75rem; color: var(--hp-muted); }

    /* Vista Previa Foto */
    .photo-upload-box { display: flex; align-items: center; gap: 1.25rem; padding: 1rem; background: var(--hp-surface-2); border: 1px dashed var(--hp-border); border-radius: 12px; transition: all 0.2s; }
    .photo-upload-box:hover { border-color: #94a3b8; }
    .photo-preview-container { flex-shrink: 0; width: 72px; height: 72px; border-radius: 50%; overflow: hidden; background: var(--hp-surface-2); border: 3px solid #fff; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); display: flex; align-items: center; justify-content: center; }
    .photo-preview-container img { width: 100%; height: 100%; object-fit: cover; display: none; }
    .photo-preview-container img.has-image { display: block; }
    .photo-preview-container .placeholder-icon { font-size: 1.75rem; color: var(--hp-muted); }
    .photo-actions { display: flex; flex-direction: column; gap: 0.35rem; }
    .btn-photo { cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.4rem 0.75rem; background: var(--hp-surface); border: 1px solid var(--hp-border); border-radius: 8px; font-size: 0.8rem; font-weight: 600; color: var(--hp-muted); transition: all 0.2s; margin: 0; }
    .btn-photo:hover { background: var(--hp-surface-2); color: var(--hp-ink); border-color: #94a3b8; }

    /* Toggle Switch Personalizado */
    .custom-switch-lg { padding-left: 3rem; margin-top: 0.5rem; }
    .custom-switch-lg .custom-control-label::before { top: -0.1rem; left: -3rem; width: 2.25rem; height: 1.25rem; border-radius: 2rem; border-color: var(--hp-border); background-color: var(--hp-surface-2); }
    .custom-switch-lg .custom-control-label::after { top: 0.05rem; left: -2.85rem; width: 0.95rem; height: 0.95rem; border-radius: 50%; }
    .custom-switch-lg .custom-control-input:checked ~ .custom-control-label::before { background-color: #10b981; border-color: #10b981; }
    .custom-switch-lg .custom-control-input:checked ~ .custom-control-label::after { transform: translateX(1rem); }
    .custom-switch-lg .custom-control-label { font-weight: 600; color: var(--hp-ink); cursor: pointer; user-select: none; }

    /* ROLES - NUEVO DISEÑO COMPACTO */
    .sticky-summary { position: sticky; top: 1.5rem; }
    select.u-control { cursor: pointer; }
    
    .role-desc-box { background: var(--hp-surface-2); border: 1px solid var(--hp-border); border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.85rem; color: var(--hp-muted); display: none; line-height: 1.4; animation: fadeIn 0.2s ease; }
    
    .extra-roles-grid { display: flex; flex-wrap: wrap; gap: 0.6rem; }
    
    .extra-role-pill { 
        border: 1px solid var(--hp-border); border-radius: 20px; padding: 0.4rem 0.9rem; font-size: 0.85rem; 
        color: var(--hp-muted); background: var(--hp-surface); cursor: pointer; transition: all 0.2s ease; 
        display: inline-flex; align-items: center; gap: 0.4rem; user-select: none; margin: 0;
    }
    .extra-role-pill:hover { border-color: #94a3b8; background: var(--hp-surface-2); }
    .extra-role-pill.active { background: #ecfdf5; border-color: #10b981; color: #059669; font-weight: 600; box-shadow: 0 2px 4px rgba(16,185,129,0.1); }
    .extra-role-pill .checkbox-icon { display: none; font-size: 0.75rem; }
    .extra-role-pill.active .checkbox-icon { display: inline-block; color: #10b981; }

    /* Botones de Acción */
    .actions-bar { display: flex; justify-content: flex-end; gap: 1rem; margin-top: 1.5rem; }
    .actions-bar .btn { min-height: 48px; border-radius: 12px; padding: 0 1.5rem; font-weight: 700; font-size: 0.95rem; display: inline-flex; align-items: center; gap: 0.5rem; }
    .btn-save { background: #10b981; border: none; color: white; box-shadow: 0 4px 6px -1px rgba(16,185,129,0.3); }
    .btn-save:hover { background: #059669; transform: translateY(-1px); box-shadow: 0 6px 8px -1px rgba(16,185,129,0.4); color: white; }

    @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }
    @media (max-width: 1024px) { .uc-grid { grid-template-columns: 1fr; } .sticky-summary { position: static; } }
    @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .dni-input-group { flex-direction: column; } .dni-search-btn { min-height: 48px; } }

    /* Acabado alineado con la tarjeta de Búsqueda global */
    .uc-page {
        --uc-primary: var(--hp-primary, #138ba5);
        --uc-primary-dark: var(--hp-primary-dark, #0d6f85);
        --uc-soft: var(--hp-accent-soft, #e5f6f8);
        --uc-surface: var(--hp-surface, #ffffff);
        --uc-surface-2: var(--hp-surface-2, #f8fafc);
        --uc-ink: var(--hp-ink, #172033);
        --uc-muted: var(--hp-muted, #7a8598);
        --uc-border: var(--hp-border, #e2e8f0);
        --uc-primary-rgb: var(--hp-primary-rgb, 19, 139, 165);
    }
    .uc-page .uc-card,
    .uc-page .uc-card-head { background: var(--uc-surface); border-color: var(--uc-border); }
    .uc-page .uc-card { border-radius: 18px; box-shadow: 0 10px 26px rgba(15, 23, 42, .055); }
    .uc-page .uc-card-head { padding: 1.05rem 1.25rem; }
    .uc-page .uc-card-title { color: var(--uc-ink); }
    .uc-page .uc-card-subtitle, .uc-page .u-help { color: var(--uc-muted); }
    .uc-page .u-label { color: var(--uc-ink); }
    .uc-page .u-control { border-color: var(--uc-border); background: var(--uc-surface-2); color: var(--uc-ink); }
    .uc-page .u-control:focus { border-color: var(--uc-primary); box-shadow: 0 0 0 3px rgba(var(--uc-primary-rgb), .14); background: var(--uc-surface); }
    .uc-page .uc-grid { grid-template-columns: minmax(0, 1.5fr) minmax(310px, .9fr); gap: 1.25rem; }
    .uc-page .uc-stack { gap: 1.25rem; }
    .uc-page .sticky-summary { display: grid; gap: .85rem; align-content: start; }
    .uc-page .sticky-summary .uc-card { margin-bottom: 0 !important; }
    .uc-page .sticky-summary .uc-card-head { background: linear-gradient(135deg, var(--uc-soft), var(--uc-surface)); }
    .uc-page .sticky-summary .uc-card-title { display: flex; align-items: center; gap: .55rem; }
    .uc-page .sticky-summary .uc-card-title i {
        display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px;
        margin: 0 !important; border-radius: 10px; background: var(--uc-primary); color: #fff; font-size: .78rem;
        box-shadow: 0 6px 12px rgba(var(--uc-primary-rgb), .18);
    }
    .uc-page .sticky-summary .uc-card-body { padding: 1.15rem 1.25rem; }
    .uc-page .sticky-summary hr { border-color: var(--uc-border) !important; margin: 1.15rem 0 !important; }
    .uc-page select.u-control:focus,
    .uc-page select.u-control:focus-visible { outline: none !important; outline-offset: 0; box-shadow: 0 0 0 3px rgba(var(--uc-primary-rgb), .12) !important; }
    .role-select-control { position: relative; }
    .role-select-native {
        position: absolute !important; width: 1px !important; height: 1px !important; padding: 0 !important;
        margin: -1px !important; overflow: hidden !important; clip: rect(0, 0, 0, 0) !important;
        white-space: nowrap !important; border: 0 !important; opacity: 0 !important; pointer-events: none !important;
    }
    .role-select-trigger {
        display: flex; align-items: center; justify-content: space-between; gap: .75rem; width: 100%; min-height: 46px;
        padding: .65rem .85rem  .65rem 1rem; border: 1px solid var(--uc-border); border-radius: 11px;
        background: var(--uc-surface-2); color: var(--uc-ink); font-size: .95rem; text-align: left; cursor: pointer;
        transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
    }
    .role-select-trigger:hover { border-color: rgba(var(--uc-primary-rgb), .42); background: var(--uc-surface); }
    .role-select-control.is-open .role-select-trigger,
    .role-select-trigger:focus-visible { outline: none; border-color: var(--uc-primary); box-shadow: 0 0 0 3px rgba(var(--uc-primary-rgb), .12); background: var(--uc-surface); }
    .role-select-trigger i { color: var(--uc-muted); font-size: .78rem; transition: transform .2s ease; }
    .role-select-control.is-open .role-select-trigger i { color: var(--uc-primary); transform: rotate(180deg); }
    .role-select-menu {
        position: absolute; z-index: 30; top: calc(100% + .4rem); left: 0; right: 0; max-height: 240px; overflow-y: auto;
        padding: .35rem; border: 1px solid var(--uc-border); border-radius: 13px; background: var(--uc-surface);
        box-shadow: 0 16px 32px rgba(15, 23, 42, .16); animation: fadeIn .16s ease;
    }
    .role-select-option {
        display: flex; align-items: center; justify-content: space-between; gap: .75rem; width: 100%; min-height: 38px;
        padding: .55rem .7rem; border: 0; border-radius: 9px; background: transparent; color: var(--uc-ink);
        font-size: .9rem; text-align: left; cursor: pointer; transition: background .15s ease, color .15s ease;
    }
    .role-select-option:hover, .role-select-option.is-selected { background: var(--uc-soft); color: var(--uc-primary-dark); }
    .role-select-option .fa-check { visibility: hidden; color: var(--uc-primary); font-size: .75rem; }
    .role-select-option.is-selected .fa-check { visibility: visible; }
    .role-select-option.is-placeholder { color: var(--uc-muted); cursor: default; }
    html[data-hp-theme="dark"] .role-select-menu { box-shadow: 0 0 0 1px var(--uc-border), 0 16px 32px rgba(0,0,0,.28); }
    .uc-header {
        position: relative; overflow: hidden; padding: .9rem 1.25rem; margin-bottom: 1rem;
        border: 1px solid rgba(var(--hp-primary-rgb, 19, 139, 165), .2); border-radius: 20px;
        background: linear-gradient(135deg, #172033 0%, #334155 100%);
        box-shadow: 0 16px 34px rgba(var(--hp-primary-rgb, 19, 139, 165), .16);
    }
    .uc-header::after {
        content: ''; position: absolute; width: 210px; height: 210px; right: -70px; top: -95px;
        border-radius: 50%; background: radial-gradient(circle, rgba(255,255,255,.2), transparent 68%);
    }
    .uc-header .uc-kicker, .uc-header .uc-title, .uc-header .uc-subtitle { position: relative; z-index: 1; }
    .uc-header .uc-kicker { color: rgba(255,255,255,.72); }
    .uc-header .uc-title { color: #fff !important; }
    .uc-header .uc-title { font-size: 1.45rem; }
    .uc-header .uc-subtitle { color: rgba(255,255,255,.76); }
    .uc-header .uc-back-btn { position: relative; z-index: 1; border-color: rgba(255,255,255,.22); background: rgba(255,255,255,.1); color: #fff; }
    .uc-header .uc-back-btn:hover { background: var(--hp-surface); color: var(--hp-primary-dark, #0d6f85); border-color: #fff; }
    /* Consulta DNI: tarjeta clara y compacta para mantener continuidad con el formulario. */
    body.hp-app-shell .dni-panel { background: linear-gradient(135deg, var(--hp-surface-2) 0%, var(--uc-soft) 100%) !important; border: 1px solid var(--uc-border) !important; }
    body.hp-app-shell .dni-panel .uc-card-head { background: transparent !important; border-color: var(--uc-border) !important; }
    body.hp-app-shell .dni-panel .uc-card-title { color: var(--uc-ink) !important; font-size: 1rem; }
    body.hp-app-shell .dni-panel .uc-card-subtitle { color: var(--uc-muted) !important; }
    body.hp-app-shell .dni-panel .uc-card-body { padding: 1rem 1.25rem; }
    body.hp-app-shell .dni-panel .dni-input { color: var(--uc-ink) !important; background: var(--hp-surface) !important; border: 1px solid var(--uc-border) !important; }
    body.hp-app-shell .dni-panel .dni-input::placeholder { color: var(--uc-muted) !important; }
    .uc-page .dni-search-btn, .uc-page .btn-save { background: var(--uc-primary); box-shadow: 0 8px 18px rgba(var(--uc-primary-rgb), .22); }
    .uc-page .dni-search-btn:hover:not(:disabled), .uc-page .btn-save:hover { background: var(--uc-primary-dark); }
    .uc-page .dni-input:focus { border-color: var(--uc-primary); box-shadow: 0 0 0 3px rgba(var(--uc-primary-rgb), .22); }
    .uc-page .photo-upload-box, .uc-page .role-desc-box { border-color: var(--uc-border); background: var(--uc-surface-2); }
    .uc-page .btn-photo { border-color: var(--uc-border); background: var(--uc-surface); color: var(--uc-ink); }
    .uc-page .btn-photo:hover { border-color: var(--uc-primary); background: var(--uc-soft); color: var(--uc-primary-dark); }
    .uc-page .extra-role-pill { min-height: 34px; border-color: var(--uc-border); background: var(--uc-surface); color: var(--uc-ink); }
    .uc-page .extra-role-pill:hover, .uc-page .extra-role-pill.active { border-color: var(--uc-primary); background: var(--uc-soft); color: var(--uc-primary-dark); }
    .uc-page .extra-role-pill.active .checkbox-icon { color: var(--uc-primary); }
    .uc-page .custom-switch-lg .custom-control-input:checked ~ .custom-control-label::before { background-color: var(--uc-primary); border-color: var(--uc-primary); }
    .uc-page .actions-bar { padding: .7rem; border: 1px solid var(--uc-border); border-radius: 16px; background: var(--uc-surface); box-shadow: 0 8px 20px rgba(15,23,42,.04); }
    .uc-page .actions-bar .btn-light { border-color: var(--uc-border) !important; background: var(--uc-surface-2); color: var(--uc-ink) !important; }
    .uc-page .actions-bar .btn-light:hover { background: var(--uc-soft); border-color: var(--uc-primary) !important; }
    body.hp-app-shell .hp-content-header .uc-title { color: #fff !important; }
    html[data-hp-theme="dark"] .uc-page .uc-card,
    html[data-hp-theme="dark"] .uc-page .uc-card-head,
    html[data-hp-theme="dark"] .uc-page .actions-bar { box-shadow: 0 0 0 1px var(--uc-border); }

    /* Tablet y celular: una sola columna (la regla de dos columnas de arriba ganaba siempre) */
    @media (max-width: 1024px) {
        .uc-page .uc-grid { grid-template-columns: minmax(0, 1fr); }
    }

    @media (max-width: 575.98px) {
        .uc-page .uc-grid, .uc-page .uc-stack { gap: .9rem; }
        .uc-page .uc-card-head { padding: .9rem 1rem; }
        .uc-page .uc-card-body, .uc-page .sticky-summary .uc-card-body, body.hp-app-shell .dni-panel .uc-card-body { padding: 1rem; }
        .uc-page .form-grid { gap: 1rem; }
        .uc-page .photo-upload-box { flex-wrap: wrap; }
        .uc-page .actions-bar { flex-direction: column-reverse; gap: .5rem; }
        .uc-page .actions-bar > * { width: 100%; justify-content: center; }
    }
</style>

<div class="container-fluid px-0 uc-page">
    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm" style="border-radius: 12px;">
            <i class="fas fa-exclamation-circle mr-2"></i> <strong>Corrige los campos marcados en rojo antes de continuar.</strong>
        </div>
    @endif

    <form action="{{ route('usuarios.store') }}" method="POST" enctype="multipart/form-data" class="uc-grid">
        @csrf
        <!-- Columna Izquierda: DNI y Formulario -->
        <div class="uc-stack">
            
            <div class="uc-card dni-panel shadow-sm">
                <div class="uc-card-head">
                    <div>
                        <h3 class="uc-card-title"><i class="fas fa-search mr-2"></i>Consulta rápida</h3>
                        <p class="uc-card-subtitle">Ingresa el DNI para autocompletar los datos personales.</p>
                    </div>
                </div>
                <div class="uc-card-body">
                    <div class="dni-input-group">
                        <input id="dni_lookup" type="text" class="dni-input" inputmode="numeric" maxlength="8" placeholder="Ej. 12345678" autocomplete="off">
                        <button type="button" id="dni_search_btn" class="dni-search-btn">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                    </div>
                    <div id="dni_result" class="dni-result">
                        <div class="icon"><i class="fas fa-info-circle"></i></div>
                        <div class="message" id="dni_result_text"></div>
                    </div>
                </div>
            </div>

            <div class="uc-card shadow-sm">
                <div class="uc-card-head">
                    <div>
                        <h3 class="uc-card-title">Datos de acceso</h3>
                        <p class="uc-card-subtitle">Información general y credenciales del usuario.</p>
                    </div>
                </div>

                <div class="uc-card-body">
                    <div class="form-grid">
                        
                        <div class="full">
                            <label for="name" class="u-label">Nombre completo</label>
                            <input id="name" name="name" type="text" class="form-control u-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Ej. Juan Pérez" required>
                            @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label for="username" class="u-label">Usuario</label>
                            <input id="username" name="username" type="text" class="form-control u-control @error('username') is-invalid @enderror" value="{{ old('username') }}" placeholder="ej: juanperez" required>
                            @error('username')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label for="email" class="u-label">Correo electrónico</label>
                            <input id="email" name="email" type="email" class="form-control u-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="correo@ejemplo.com" required>
                            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label for="password" class="u-label">Contraseña</label>
                            <input id="password" name="password" type="password" class="form-control u-control @error('password') is-invalid @enderror" required>
                            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="u-label">Confirmar contraseña</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control u-control" required>
                        </div>

                        <div class="full">
                            <label for="sucursal_id" class="u-label">Sucursal asignada</label>
                            <select id="sucursal_id" name="sucursal_id" class="form-control u-control @error('sucursal_id') is-invalid @enderror" required>
                                <option value="">Selecciona una sucursal...</option>
                                @foreach ($sucursales as $sucursal)
                                    <option value="{{ $sucursal->id }}" {{ (string) old('sucursal_id') === (string) $sucursal->id ? 'selected' : '' }}>
                                        {{ $sucursal->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('sucursal_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="full mt-2">
                            <label class="u-label">Fotografía (Opcional)</label>
                            <div class="photo-upload-box">
                                <div class="photo-preview-container">
                                    <i class="fas fa-user placeholder-icon" id="photo_placeholder"></i>
                                    <img id="photo_preview_img" src="" alt="Vista previa">
                                </div>
                                <div class="photo-actions">
                                    <input id="foto" name="foto" type="file" accept="image/*" class="d-none @error('foto') is-invalid @enderror">
                                    <label for="foto" class="btn-photo">
                                        <i class="fas fa-camera"></i> Seleccionar archivo
                                    </label>
                                    <div class="u-help">Formatos: JPG, PNG. Tamaño ideal: Cuadrado.</div>
                                </div>
                            </div>
                            @error('foto')<div class="invalid-feedback d-block mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="full mt-2">
                            <div class="custom-control custom-switch custom-switch-lg">
                                <input type="checkbox" class="custom-control-input" id="activo" name="activo" value="1" {{ old('activo', '1') ? 'checked' : '' }}>
                                <label class="custom-control-label" for="activo">Usuario activo y con acceso permitido</label>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>

        <!-- Columna Derecha: Roles Compactos (Sticky) -->
        <div class="sticky-summary">
            <div class="uc-card shadow-sm mb-4">
                <div class="uc-card-head">
                    <div>
                        <h3 class="uc-card-title"><i class="fas fa-user-tag mr-2"></i>Asignación de Roles</h3>
                        <p class="uc-card-subtitle">Define los permisos de forma rápida.</p>
                    </div>
                </div>
                <div class="uc-card-body">
                    
                    <!-- SELECT para el Rol Principal -->
                    <label for="role_select" class="u-label mb-2">Rol Principal (Requerido)</label>
                    <div class="role-select-control" id="role_select_control">
                        <button type="button" class="role-select-trigger" id="role_select_trigger" aria-haspopup="listbox" aria-expanded="false">
                            <span id="role_select_label">Selecciona un rol principal...</span>
                            <i class="fas fa-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div class="role-select-menu" id="role_select_menu" role="listbox" hidden>
                            <button type="button" class="role-select-option is-placeholder" data-value="" role="option" disabled>
                                Selecciona un rol principal...
                            </button>
                            @foreach ($roles as $role)
                                <button type="button" class="role-select-option" data-value="{{ $role->name }}" role="option">
                                    <span>{{ \App\Support\RoleCatalog::displayRoleName($role->name) }}</span>
                                    <i class="fas fa-check" aria-hidden="true"></i>
                                </button>
                            @endforeach
                        </div>
                        <select id="role_select" name="role" class="role-select-native @error('role') is-invalid @enderror" required>
                            <option value="" disabled {{ old('role') ? '' : 'selected' }}>Selecciona un rol principal...</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}"
                                        data-desc="{{ $roleDescriptions[$role->name] ?? 'Acceso estándar al sistema.' }}"
                                        {{ old('role') === $role->name ? 'selected' : '' }}>
                                    {{ \App\Support\RoleCatalog::displayRoleName($role->name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @error('role')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    
                    <!-- Caja de descripción dinámica -->
                    <div id="role_desc_container" class="role-desc-box mt-2">
                        <i class="fas fa-info-circle mr-1 text-primary"></i> <span id="role_desc_text"></span>
                    </div>

                    <hr style="border-color: var(--hp-border); margin: 1.5rem 0;">

                    <!-- PASTILLAS para Roles Adicionales -->
                    <label class="u-label mb-2">Roles Adicionales (Opcional)</label>
                    <div class="extra-roles-grid">
                        @foreach ($roles as $role)
                            <label class="extra-role-pill {{ in_array($role->name, old('extra_roles', []), true) ? 'active' : '' }}">
                                <input type="checkbox" name="extra_roles[]" value="{{ $role->name }}" class="d-none" {{ in_array($role->name, old('extra_roles', []), true) ? 'checked' : '' }}>
                                <i class="fas fa-check checkbox-icon"></i>
                                {{ \App\Support\RoleCatalog::displayRoleName($role->name) }}
                            </label>
                        @endforeach
                    </div>

                </div>
            </div>

            <!-- Botones Guardar/Cancelar -->
            <div class="actions-bar">
                <a href="{{ route('usuarios.index') }}" class="btn btn-light" style="border: 1px solid var(--hp-border); color: var(--hp-muted);">Cancelar</a>
                <button type="submit" class="btn btn-save">
                    <i class="fas fa-check-circle"></i> Guardar usuario
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        
        /* --- LÓGICA DE FOTO (VISTA PREVIA) --- */
        const photoInput = document.getElementById('foto');
        const photoPreviewImg = document.getElementById('photo_preview_img');
        const photoPlaceholder = document.getElementById('photo_placeholder');

        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    photoPreviewImg.src = event.target.result;
                    photoPreviewImg.classList.add('has-image');
                    photoPlaceholder.style.display = 'none';
                }
                reader.readAsDataURL(file);
            } else {
                photoPreviewImg.src = '';
                photoPreviewImg.classList.remove('has-image');
                photoPlaceholder.style.display = 'block';
            }
        });

        /* --- LÓGICA DE ROL PRINCIPAL (SELECT DINÁMICO) --- */
        const roleSelect = document.getElementById('role_select');
        const roleDescBox = document.getElementById('role_desc_container');
        const roleDescText = document.getElementById('role_desc_text');

        function updateRoleDescription() {
            const selectedOption = roleSelect.options[roleSelect.selectedIndex];
            if (selectedOption && selectedOption.value !== "") {
                roleDescText.textContent = selectedOption.getAttribute('data-desc');
                roleDescBox.style.display = 'block';
            } else {
                roleDescBox.style.display = 'none';
            }
        }
        
        // Escuchar cambios y ejecutar al inicio por si hay un "old('role')"
        roleSelect.addEventListener('change', updateRoleDescription);
        updateRoleDescription();

        /* --- SELECT VISUAL DE ROL PRINCIPAL --- */
        const roleSelectControl = document.getElementById('role_select_control');
        const roleSelectTrigger = document.getElementById('role_select_trigger');
        const roleSelectLabel = document.getElementById('role_select_label');
        const roleSelectMenu = document.getElementById('role_select_menu');
        const roleSelectOptions = roleSelectMenu ? roleSelectMenu.querySelectorAll('.role-select-option:not(.is-placeholder)') : [];

        function closeRoleMenu() {
            if (!roleSelectControl || !roleSelectMenu) return;
            roleSelectControl.classList.remove('is-open');
            roleSelectMenu.hidden = true;
            roleSelectTrigger.setAttribute('aria-expanded', 'false');
        }

        function syncRolePicker() {
            if (!roleSelectLabel || !roleSelectMenu) return;
            const selected = roleSelect.options[roleSelect.selectedIndex];
            roleSelectLabel.textContent = selected && selected.value ? selected.textContent.trim() : 'Selecciona un rol principal...';
            roleSelectOptions.forEach(option => {
                const isSelected = option.dataset.value === roleSelect.value;
                option.classList.toggle('is-selected', isSelected);
                option.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });
        }

        roleSelectTrigger?.addEventListener('click', function () {
            const willOpen = !roleSelectControl.classList.contains('is-open');
            roleSelectControl.classList.toggle('is-open', willOpen);
            roleSelectMenu.hidden = !willOpen;
            roleSelectTrigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });

        roleSelectOptions.forEach(option => {
            option.addEventListener('click', function () {
                roleSelect.value = this.dataset.value;
                roleSelect.dispatchEvent(new Event('change', { bubbles: true }));
                syncRolePicker();
                closeRoleMenu();
            });
        });

        document.addEventListener('click', function (event) {
            if (roleSelectControl && !roleSelectControl.contains(event.target)) closeRoleMenu();
        });

        roleSelect.addEventListener('change', syncRolePicker);
        syncRolePicker();


        /* --- LÓGICA DE ROLES ADICIONALES (PASTILLAS/PILLS) --- */
        const extraRoleCheckboxes = document.querySelectorAll('.extra-role-pill input[type="checkbox"]');
        extraRoleCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                if(this.checked) {
                    this.closest('.extra-role-pill').classList.add('active');
                } else {
                    this.closest('.extra-role-pill').classList.remove('active');
                }
            });
        });

        /* --- LÓGICA DE BÚSQUEDA DNI --- */
        const dniInput = document.getElementById('dni_lookup');
        const dniBtn = document.getElementById('dni_search_btn');
        const dniResult = document.getElementById('dni_result');
        const dniResultText = document.getElementById('dni_result_text');
        const nameInput = document.getElementById('name');
        const usernameInput = document.getElementById('username');
        const lookupUrl = @json(route('usuarios.dni.lookup'));

        function setResult(type, html) {
            if (!dniResult || !dniResultText) return;
            dniResult.className = 'dni-result show ' + type;
            dniResultText.innerHTML = html;
        }

        function clearResult() {
            if (!dniResult) return;
            dniResult.className = 'dni-result';
            dniResultText.innerHTML = '';
        }

        function normalizeUsername(fullName) {
            const parts = (fullName || '').trim().split(/\s+/).filter(Boolean);
            const first = parts[0] || '';
            const second = parts[1] || '';
            const base = (first + second).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '');
            return base || 'usuario';
        }

        async function searchDni() {
            const dni = (dniInput.value || '').trim();
            if (dni.length !== 8) {
                setResult('error', 'Ingresa un DNI válido de 8 dígitos.');
                return;
            }

            dniBtn.disabled = true;
            dniBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';
            clearResult();

            try {
                const response = await fetch(lookupUrl + '?dni=' + encodeURIComponent(dni), {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await response.json();

                if (!response.ok || !payload.success) {
                    setResult('error', payload.message || 'No se encontró información para este DNI.');
                    return;
                }

                const data = payload.data || {};
                if (data.nombre_completo) nameInput.value = data.nombre_completo;
                
                const suggestedUsername = data.username_sugerido || normalizeUsername(data.nombre_completo);
                usernameInput.value = suggestedUsername;

                setResult('success', '<strong>¡Encontrado!</strong> Los campos han sido autocompletados.');
            } catch (error) {
                setResult('error', 'Error de conexión. Completa los datos manualmente.');
            } finally {
                dniBtn.disabled = false;
                dniBtn.innerHTML = '<i class="fas fa-search"></i> Buscar';
            }
        }

        dniBtn.addEventListener('click', searchDni);
        dniInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); searchDni(); }
        });
        dniInput.addEventListener('input', function () {
            this.value = this.value.replace(/\D+/g, '').slice(0, 8);
            if (this.value.length < 8) clearResult();
        });
    });
</script>
@stop

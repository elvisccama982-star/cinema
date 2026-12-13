@extends('layouts.admin')

@section('title', 'Usuarios Registrados')

@section('css')
<style>
    :root {
        --primary-color: #4e73df;
        --primary-light: #e8f0fe;
        --text-muted: #858796;
        --text-dark: #3a3b45;
        --bg-light: #f8f9fc;
    }

    body {
        background-color: var(--bg-light);
        font-family: 'Nunito', sans-serif;
    }

    /* --- Estilo Tarjeta Principal --- */
    .card-modern {
        border: none;
        border-radius: 20px;
        box-shadow: 0 0 35px rgba(0, 0, 0, 0.03);
        background: white;
        margin-bottom: 30px;
    }

    .card-header-modern {
        padding: 25px 30px;
        background: white;
        border-bottom: 1px solid var(--hp-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-radius: 20px 20px 0 0;
    }

    .page-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-dark);
        margin: 0;
    }

    .page-subtitle {
        font-size: 0.9rem;
        color: var(--text-muted);
        margin-top: 5px;
    }

    /* --- Filtros visuales --- */
    .filters-container {
        padding: 15px 30px;
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        border-bottom: 1px dashed var(--hp-border);
    }

    .filter-pill {
        display: inline-flex;
        align-items: center;
        padding: 8px 16px;
        border-radius: 50px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid var(--hp-border);
        background: white;
        color: var(--text-muted);
        text-decoration: none !important;
    }

    .filter-pill:hover {
        background: var(--bg-light);
        border-color: #d1d3e2;
    }

    .filter-pill.active {
        background: var(--primary-light);
        color: var(--primary-color);
        border-color: var(--primary-light);
    }

    .filter-pill .badge-count {
        background: var(--primary-color);
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 10px;
        margin-left: 8px;
    }

    /* --- Tabla Minimalista --- */
    .table-responsive { padding: 0; }
    .table-modern { width: 100%; margin-bottom: 0; }
    
    .table-modern thead th {
        background-color: white;
        color: var(--text-muted);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        border-bottom: 2px solid var(--hp-border);
        padding: 20px 15px;
        border-top: none;
    }

    .table-modern tbody td {
        padding: 20px 15px;
        vertical-align: middle;
        color: var(--text-dark);
        border-bottom: 1px solid #f8f9fc;
        font-size: 0.95rem;
    }

    .table-modern tbody tr:hover { background-color: #fcfcfd; }

    /* --- Imagen de Perfil --- */
    .profile-image {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        object-fit: cover;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    .profile-image-placeholder {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        background-color: var(--primary-light);
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .profile-image-fallback {
        display: none;
    }

    /* --- BOTONES DE ACCIÓN VIVOS (Estilo Unificado) --- */
    .actions-cell {
        display: flex;
        gap: 10px; /* Un poco más separados para que luzcan */
        justify-content: center;
        align-items: center;
    }

    .btn-action-vivid {
        width: 35px;
        height: 35px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        color: white !important;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); /* Efecto rebote */
        cursor: pointer;
    }

    .btn-action-vivid:hover {
        transform: translateY(-3px) scale(1.1);
    }

    /* Color Específico: EDITAR (Amarillo) */
    .btn-edit-vivid {
        background-color: #f6c23e; 
        box-shadow: 0 4px 10px rgba(246, 194, 62, 0.3);
    }
    .btn-edit-vivid:hover {
        background-color: #dfa10d;
        box-shadow: 0 8px 15px rgba(246, 194, 62, 0.4);
    }

    /* Color Específico: ELIMINAR (Rojo) */
    .btn-delete-vivid {
        background-color: #e74a3b;
        box-shadow: 0 4px 10px rgba(231, 74, 59, 0.3);
    }
    .btn-delete-vivid:hover {
        background-color: #be2617;
        box-shadow: 0 8px 15px rgba(231, 74, 59, 0.4);
    }

    /* Color Específico: WHATSAPP (Verde) */
    .btn-whatsapp-vivid {
        background-color: #25D366;
        box-shadow: 0 4px 10px rgba(37, 211, 102, 0.3);
    }
    .btn-whatsapp-vivid:hover {
        background-color: #128C7E;
        box-shadow: 0 8px 15px rgba(37, 211, 102, 0.4);
    }

    /* --- Toggles --- */
    .toggle-switch {
        position: relative;
        display: inline-block;
        width: 40px;
        height: 22px;
    }
    
    .toggle-switch input { opacity: 0; width: 0; height: 0; }
    
    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: #e3e6f0;
        transition: .4s;
        border-radius: 34px;
    }
    
    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 16px;
        width: 16px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    input:checked + .toggle-slider {
        background-color: #25D366; /* Verde al activar */
    }
    
    input:checked + .toggle-slider:before {
        transform: translateX(18px);
    }

    .status-badge {
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .status-active { background-color: #d1e7dd; color: #0f5132; }
    .status-inactive { background-color: #f8d7da; color: #721c24; }
    .status-super { background-color: #e2d9f3; color: #6f42c1; }

    /* Modal Styling */
    .modal-content { border: none; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
    .modal-header { background: var(--primary-color); color: white; border-radius: 20px 20px 0 0; border: none; }
    .form-control { border-radius: 10px; padding: 12px; border: 1px solid var(--hp-border); }
    .form-control:focus { border-color: var(--primary-color); box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.15); }
    .template-tags span { border-radius: 30px; padding: 4px 10px; background: var(--primary-light); color: var(--primary-color); border: none; cursor: pointer;}
.template-tags span:hover { background-color: #d1d3e2; }

    .btn-view-vivid {
        background-color: #36b9cc;
        box-shadow: 0 4px 10px rgba(54, 185, 204, 0.3);
    }

    .btn-view-vivid:hover {
        background-color: #2c9faf;
        box-shadow: 0 8px 15px rgba(54, 185, 204, 0.4);
    }

    .btn-key-vivid {
        background-color: #0f766e;
        box-shadow: 0 4px 10px rgba(15, 118, 110, 0.3);
    }

    .btn-key-vivid:hover {
        background-color: #0b5f59;
        box-shadow: 0 8px 15px rgba(15, 118, 110, 0.4);
    }

    .btn-unlock-vivid {
        background-color: #7c3aed;
        box-shadow: 0 4px 10px rgba(124, 58, 237, 0.3);
    }

    .btn-unlock-vivid:hover {
        background-color: #6d28d9;
        box-shadow: 0 8px 15px rgba(124, 58, 237, 0.4);
    }

    .btn-email-vivid {
        background-color: #1d4ed8;
        box-shadow: 0 4px 10px rgba(29, 78, 216, 0.3);
    }

    .btn-email-vivid:hover {
        background-color: #1e40af;
        box-shadow: 0 8px 15px rgba(29, 78, 216, 0.4);
    }

    .btn-mobile-vivid {
        background-color: #ea580c;
        box-shadow: 0 4px 10px rgba(234, 88, 12, 0.3);
    }

    .btn-mobile-vivid:hover {
        background-color: #c2410c;
        box-shadow: 0 8px 15px rgba(234, 88, 12, 0.4);
    }

    .security-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        margin-top: 6px;
        margin-right: 6px;
    }

    .security-chip-warning {
        background: #fff7ed;
        color: #c2410c;
    }

    .security-chip-danger {
        background: var(--hp-danger-soft);
        color: var(--hp-danger);
    }

    .security-chip-muted {
        background: #eef2ff;
        color: #4338ca;
    }

    /* Capa visual moderna para gestión de usuarios. */
    .usuarios-page {
        max-width: 1580px;
        margin-inline: auto;
    }

    .usuarios-page .card-modern {
        overflow: hidden;
        border: 1px solid var(--hp-border) !important;
        border-radius: var(--hp-radius-lg) !important;
        background: var(--hp-surface) !important;
        box-shadow: var(--hp-shadow) !important;
    }

    .usuarios-page .card-header-modern {
        gap: 20px;
        padding: 22px 24px;
        border-bottom: 1px solid var(--hp-border);
        background: var(--hp-surface);
    }

    .usuarios-page .page-title {
        color: var(--hp-ink);
        font-size: 1.2rem;
        font-weight: 850;
        letter-spacing: -.02em;
    }

    .usuarios-page .page-title::before {
        content: '\f0c0';
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 31px;
        height: 31px;
        margin-right: 9px;
        border-radius: 10px;
        background: var(--hp-accent-soft);
        color: var(--hp-primary);
        font-family: 'Font Awesome 5 Free';
        font-size: .78rem;
        font-weight: 900;
        vertical-align: -3px;
    }

    .usuarios-page .page-subtitle { color: var(--hp-muted); font-size: .72rem; line-height: 1.5; }
    .usuarios-page .card-header-modern .btn { min-height: 35px; border-radius: 9px; font-size: .7rem; font-weight: 800; }
    .usuarios-page .card-header-modern .btn-primary { background: var(--hp-primary) !important; border-color: var(--hp-primary) !important; }
    .usuarios-page .card-header-modern .btn-outline-primary { color: var(--hp-primary) !important; border-color: rgba(var(--hp-primary-rgb), .28) !important; }

    .user-overview {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        padding: 18px 24px 2px;
    }

    .user-stat {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        padding: 14px 16px;
        border: 1px solid var(--hp-border);
        border-radius: 12px;
        background: var(--hp-surface-2);
    }

    .user-stat__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 30px;
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: var(--hp-accent-soft);
        color: var(--hp-primary);
        font-size: .72rem;
    }

    .user-stat__copy { min-width: 0; }
    .user-stat__label { display: block; overflow: hidden; color: var(--hp-muted); font-size: .61rem; font-weight: 750; text-overflow: ellipsis; white-space: nowrap; }
    .user-stat__value { display: block; margin-top: 2px; color: var(--hp-ink); font-size: .98rem; font-weight: 900; line-height: 1; font-variant-numeric: tabular-nums; }

    .usuarios-page .filters-container {
        gap: 9px;
        padding: 14px 24px;
        border-bottom: 1px solid var(--hp-border);
    }

    .usuarios-page .filters-container.pt-0 { padding-top: 9px; border-bottom: 0; }
    .usuarios-page .filter-pill { min-height: 31px; padding: 6px 10px; border: 1px solid var(--hp-border); border-radius: 8px; background: var(--hp-surface); color: var(--hp-muted); font-size: .65rem; font-weight: 750; }
    .usuarios-page .filter-pill:hover { border-color: rgba(var(--hp-primary-rgb), .28); background: var(--hp-accent-soft); color: var(--hp-primary); }
    .usuarios-page .filter-pill.active { border-color: rgba(var(--hp-primary-rgb), .22); background: var(--hp-accent-soft); color: var(--hp-primary); }
    .usuarios-page .filter-pill .badge-count { min-width: 18px; margin-left: 5px; padding: 3px 5px; background: var(--hp-surface); color: var(--hp-primary); font-size: .58rem; line-height: 1; }

    .usuarios-page .card-body > .alert { margin: 14px 24px !important; border: 1px solid transparent; border-radius: 10px !important; font-size: .74rem; }
    .usuarios-page .table-responsive { overflow-x: auto; }
    .usuarios-page .table-modern { min-width: 980px; }
    .usuarios-page .table-modern thead th { padding: 12px 14px; border-bottom: 1px solid var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); font-size: .6rem; letter-spacing: .08em; }
    .usuarios-page .table-modern tbody td { padding: 12px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: .74rem; }
    .usuarios-page .table-modern tbody tr { transition: background-color var(--hp-motion); }
    .usuarios-page .table-modern tbody tr:hover { background: var(--hp-accent-soft); }
    .usuarios-page .table-modern tbody tr:last-child td { border-bottom: 0; }
    .usuarios-page .table-modern td:nth-child(3) { min-width: 310px; }
    .usuarios-page .table-modern td:nth-child(4) { min-width: 120px; color: var(--hp-muted) !important; white-space: nowrap; }
    .usuarios-page .table-modern td:nth-child(6) { min-width: 230px; }
    .usuarios-page .table-modern td:nth-child(3) > div:first-child { color: var(--hp-ink) !important; font-size: .8rem !important; font-weight: 850 !important; }
    .usuarios-page .table-modern td:nth-child(3) > div:nth-child(2),
    .usuarios-page .table-modern td:nth-child(3) > div:nth-child(3),
    .usuarios-page .table-modern td:nth-child(3) > div:nth-child(4) { color: var(--hp-muted) !important; font-size: .66rem !important; }
    .usuarios-page .table-modern .badge-light { border-color: var(--hp-border) !important; background: var(--hp-surface-2) !important; color: var(--hp-muted) !important; font-size: .59rem; font-weight: 750; }
    .usuarios-page .profile-image,
    .usuarios-page .profile-image-placeholder { width: 38px; height: 38px; border-radius: 11px; }
    .usuarios-page .profile-image-placeholder { background: var(--hp-accent-soft); color: var(--hp-primary); font-size: .9rem; }

    .usuarios-page .status-badge { padding: 4px 8px; border-radius: 7px; font-size: .6rem; }
    .usuarios-page .status-active { background: var(--hp-success-soft); color: var(--hp-success); }
    .usuarios-page .status-inactive { background: var(--hp-surface-2); color: var(--hp-muted); }
    .usuarios-page .status-super { background: var(--hp-accent-soft); color: var(--hp-primary); }
    .usuarios-page .toggle-switch { width: 34px; height: 19px; }
    .usuarios-page .toggle-slider:before { width: 13px; height: 13px; bottom: 3px; left: 3px; }
    .usuarios-page input:checked + .toggle-slider { background: var(--hp-success); }
    .usuarios-page input:checked + .toggle-slider:before { transform: translateX(15px); }

    .usuarios-page .security-chip { margin-top: 4px; margin-right: 4px; padding: 3px 7px; border-radius: 7px; font-size: .58rem; }
    .usuarios-page .security-chip-warning { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .usuarios-page .security-chip-danger { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .usuarios-page .security-chip-muted { background: var(--hp-info-soft); color: var(--hp-info); }

    .usuarios-page .actions-cell { justify-content: flex-start; gap: 5px; flex-wrap: wrap; }
    .usuarios-page .btn-action-vivid { width: 30px; height: 30px; border: 1px solid var(--hp-border); border-radius: 8px; background: var(--hp-surface-2) !important; box-shadow: none !important; color: var(--hp-muted) !important; font-size: .68rem; transition: background-color var(--hp-motion), border-color var(--hp-motion), color var(--hp-motion), transform var(--hp-motion); }
    .usuarios-page .btn-action-vivid:hover { transform: translateY(-1px); border-color: rgba(var(--hp-primary-rgb), .28); background: var(--hp-accent-soft) !important; color: var(--hp-primary) !important; }
    .usuarios-page .btn-delete-vivid:hover { border-color: var(--hp-danger); background: var(--hp-danger-soft) !important; color: var(--hp-danger) !important; }

    .usuarios-page .card-body > .d-flex.justify-content-center { padding: 14px 24px 18px !important; border-top: 1px solid var(--hp-border); }
    .usuarios-page .pagination { margin: 0; gap: 4px; }
    .usuarios-page .pagination .page-link { min-width: 30px; height: 30px; border: 1px solid var(--hp-border); border-radius: 8px !important; background: var(--hp-surface); color: var(--hp-muted); font-size: .65rem; }
    .usuarios-page .pagination .page-item.active .page-link { border-color: var(--hp-primary); background: var(--hp-primary); color: #fff; }

    .usuarios-page .modal-content { overflow: hidden; border: 1px solid var(--hp-border); border-radius: 15px; background: var(--hp-surface); box-shadow: 0 22px 55px rgba(15, 23, 42, .18); }
    .usuarios-page .modal-header { padding: 15px 18px; border-bottom: 1px solid var(--hp-border); background: var(--hp-surface) !important; color: var(--hp-ink) !important; }
    .usuarios-page .modal-header .modal-title { color: var(--hp-ink); font-size: .88rem; }
    .usuarios-page .modal-body, .usuarios-page .modal-footer { background: var(--hp-surface); }
    .usuarios-page .modal-body { padding: 18px !important; }
    .usuarios-page .modal-footer { padding: 12px 18px; border-top: 1px solid var(--hp-border) !important; }
    .usuarios-page .modal .form-control { min-height: 38px; border-color: var(--hp-border); border-radius: 9px; background: var(--hp-control-bg); color: var(--hp-ink); font-size: .75rem; }

    @media (max-width: 767.98px) {
        .usuarios-page { padding-top: 10px !important; }
        .usuarios-page .card-header-modern { align-items: flex-start; flex-direction: column; padding: 17px; }
        .usuarios-page .card-header-modern > div:last-child { width: 100%; }
        .usuarios-page .card-header-modern > div:last-child .btn { flex: 1 1 auto; }
        .user-overview { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; padding: 14px 14px 2px; }
        .usuarios-page .filters-container { padding-inline: 14px; }
        .usuarios-page .card-body > .alert { margin-inline: 14px !important; }
        .usuarios-page .card-body > .d-flex.justify-content-center { padding-inline: 14px !important; }
    }

    @media (max-width: 420px) {
        .user-overview { grid-template-columns: 1fr; }
        .usuarios-page .card-header-modern > div:last-child { gap: 6px !important; }
        .usuarios-page .card-header-modern > div:last-child .btn { width: 100%; }
    }

    /* ===== Rediseño de la tabla de usuarios ===== */
    .usuarios-page a.user-stat { text-decoration: none !important; color: inherit; border: 1px solid transparent; transition: border-color var(--hp-motion), transform var(--hp-motion); }
    .usuarios-page a.user-stat:hover { border-color: rgba(var(--hp-primary-rgb), .35); transform: translateY(-1px); }
    .usuarios-page a.user-stat.is-active { border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    .usuarios-page .user-stat--success .user-stat__icon { background: var(--hp-success-soft) !important; color: var(--hp-success) !important; }
    .usuarios-page .user-stat--danger.needs-attention .user-stat__icon { background: var(--hp-danger-soft) !important; color: var(--hp-danger) !important; }
    .usuarios-page .user-stat--warning.needs-attention .user-stat__icon { background: var(--hp-warning-soft) !important; color: var(--hp-warning) !important; }
    .usuarios-page .user-stat--danger.needs-attention .user-stat__value { color: var(--hp-danger) !important; }

    .usuarios-page .users-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0 24px 16px; }
    .usuarios-page .users-search { flex: 1 1 320px; display: flex; align-items: center; gap: 9px; height: 42px; margin: 0; padding: 0 12px; border: 1px solid var(--hp-border); border-radius: 10px; background: var(--hp-surface); color: var(--hp-muted); }
    .usuarios-page .users-search:focus-within { border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    .usuarios-page .users-search input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--hp-ink); font-size: .84rem; }
    .usuarios-page .users-search__clear { color: var(--hp-muted); }
    .usuarios-page .users-search__clear:hover { color: var(--hp-danger); }
    .usuarios-page .users-filter-group { display: flex; flex-wrap: wrap; gap: 8px; }
    .usuarios-page .users-select { height: 42px; padding: 0 30px 0 12px; border: 1px solid var(--hp-border); border-radius: 10px; background-color: var(--hp-surface); color: var(--hp-ink); font-size: .8rem; font-weight: 600; }
    .usuarios-page .users-select:focus { outline: 0; border-color: var(--hp-primary); box-shadow: var(--hp-focus); }

    .usuarios-page .users-alert { display: flex; align-items: flex-start; gap: 10px; margin: 0 24px 16px; padding: 12px 14px; border-radius: 12px; font-size: .84rem; font-weight: 600; }
    .usuarios-page .users-alert i { margin-top: 2px; }
    .usuarios-page .users-alert--ok { background: var(--hp-success-soft); color: var(--hp-success); }
    .usuarios-page .users-alert--err { background: var(--hp-danger-soft); color: var(--hp-danger); }

    .usuarios-page .users-table { min-width: 940px; }
    .usuarios-page .users-table td, .usuarios-page .users-table th { vertical-align: middle; }
    /* Anula anchos mínimos de la tabla anterior (otra estructura de columnas) */
    .usuarios-page .table-modern.users-table td,
    .usuarios-page .table-modern.users-table th { min-width: 0 !important; }
    .usuarios-page .table-modern.users-table td:last-child,
    .usuarios-page .table-modern.users-table th:last-child { width: 1%; white-space: nowrap; }
    .usuarios-page .users-table .actions-cell { min-width: 0 !important; }
    .usuarios-page .users-table tr.is-inactive .user-cell { opacity: .6; }
    .usuarios-page .users-table tr.is-locked td:first-child { box-shadow: inset 3px 0 0 var(--hp-danger); }

    .usuarios-page .user-cell { display: flex; align-items: center; gap: 12px; min-width: 240px; }
    .usuarios-page .user-avatar { position: relative; flex: 0 0 42px; width: 42px; height: 42px; display: grid; place-items: center; overflow: hidden; border-radius: 50%; background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); font-size: .8rem; font-weight: 800; }
    .usuarios-page .user-avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .usuarios-page .user-cell__copy { display: flex; min-width: 0; flex-direction: column; }
    .usuarios-page .user-cell__copy strong { color: var(--hp-ink); font-size: .9rem; }
    .usuarios-page .user-cell__copy span, .usuarios-page .user-cell__copy small { color: var(--hp-muted); font-size: .76rem; overflow-wrap: anywhere; }
    .usuarios-page .user-you { margin-left: 4px; padding: 1px 7px; border-radius: 999px; background: var(--hp-accent-soft); color: var(--hp-primary) !important; font-size: .64rem !important; font-weight: 800; }

    .usuarios-page .user-roles, .usuarios-page .user-security { display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 5px; }
    .usuarios-page .role-chip { padding: 3px 9px; border: 1px solid var(--hp-border); border-radius: 999px; background: var(--hp-surface-2); color: var(--hp-ink); font-size: .7rem; font-weight: 700; }
    .usuarios-page .role-chip--super { border-color: rgba(var(--hp-primary-rgb), .35); background: var(--hp-accent-soft); color: var(--hp-primary); }
    .usuarios-page .role-chip--none { color: var(--hp-muted); font-style: italic; }
    .usuarios-page .user-meta { display: block; color: var(--hp-muted); font-size: .72rem; }
    .usuarios-page .user-meta i { width: 14px; }

    .usuarios-page .toggle-switch { margin: 0 auto 4px; }
    .usuarios-page .users-actions { display: flex; align-items: center; justify-content: flex-end; flex-wrap: nowrap; gap: 6px; }
    .usuarios-page .btn-more-vivid { background: var(--hp-surface-2) !important; color: var(--hp-ink) !important; border: 1px solid var(--hp-border) !important; }
    .usuarios-page .btn-unlock-pill { display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 12px; border: 0; border-radius: 9px; background: var(--hp-danger); color: #fff; font-size: .74rem; font-weight: 800; cursor: pointer; white-space: nowrap; }
    .usuarios-page .btn-unlock-pill:hover { filter: brightness(.95); }

    .usuarios-page .users-menu { min-width: 240px; padding: 6px; border: 1px solid var(--hp-border); border-radius: 12px; background: var(--hp-surface); box-shadow: 0 14px 34px rgba(15, 23, 42, .14); }
    .usuarios-page .users-menu form { margin: 0; }
    .usuarios-page .users-menu .dropdown-header { padding: 6px 10px 4px; color: var(--hp-muted); font-size: .66rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .usuarios-page .users-menu .dropdown-item { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 8px; color: var(--hp-ink); font-size: .8rem; font-weight: 600; cursor: pointer; }
    .usuarios-page .users-menu .dropdown-item i { width: 16px; color: var(--hp-muted); text-align: center; }
    .usuarios-page .users-menu .dropdown-item:hover { background: var(--hp-surface-2); }
    .usuarios-page .users-menu .dropdown-item.text-danger, .usuarios-page .users-menu .dropdown-item.text-danger i { color: var(--hp-danger) !important; }
    .usuarios-page .users-menu .dropdown-divider { border-color: var(--hp-border); }

    .usuarios-page .users-empty { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 40px 16px; color: var(--hp-muted); text-align: center; }
    .usuarios-page .users-empty i { font-size: 1.6rem; color: var(--hp-primary); opacity: .6; }
    .usuarios-page .users-empty strong { color: var(--hp-ink); }

    .usuarios-page .users-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 16px 24px 20px; color: var(--hp-muted); font-size: .78rem; }
    .usuarios-page .users-footer .pagination { margin: 0; }

    @media (max-width: 767.98px) {
        .usuarios-page .users-toolbar, .usuarios-page .users-alert { margin-left: 14px; margin-right: 14px; }
        .usuarios-page .users-filter-group, .usuarios-page .users-select { flex: 1 1 auto; width: 100%; }
        .usuarios-page .users-footer { justify-content: center; padding: 14px; }
    }
</style>
@stop

@section('content')
@php
    $puedeGestionarSeguridad = auth()->user()->hasAnyRole(['admin', 'super-admin']) && auth()->user()->can('users.edit');
    $baseParams = array_filter(['rol' => $rolSeleccionado, 'q' => $busqueda]);
    $stats = [
        ['filtro' => 'todos', 'icon' => 'fa-users', 'label' => 'Cuentas', 'value' => $totales['todos'] ?? 0, 'tone' => 'primary'],
        ['filtro' => 'activos', 'icon' => 'fa-user-check', 'label' => 'Con acceso', 'value' => $totales['activos'] ?? 0, 'tone' => 'success'],
        ['filtro' => 'bloqueados', 'icon' => 'fa-lock', 'label' => 'Bloqueadas', 'value' => $totales['bloqueados'] ?? 0, 'tone' => 'danger'],
        ['filtro' => 'cambio-clave', 'icon' => 'fa-key', 'label' => 'Cambio de clave', 'value' => $totales['cambio-clave'] ?? 0, 'tone' => 'warning'],
    ];
@endphp
<div class="container-fluid pt-4 usuarios-page">
    <div class="card card-modern">
        <div class="card-header-modern">
            <div>
                <h2 class="page-title">Gestión de usuarios</h2>
                <div class="page-subtitle">Cuentas, roles y estado de acceso al sistema.</div>
            </div>
            <div class="d-flex flex-wrap" style="gap: 10px;">
                @can('roles.view')
                    <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-user-shield mr-1"></i> Roles
                    </a>
                @endcan
                @can('users.edit')
                    <a href="{{ route('usuarios.permissions.index') }}" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-id-card-alt mr-1"></i> Permisos
                    </a>
                @endcan
                @can('users.create')
                    <a href="{{ route('usuarios.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-user-plus mr-1"></i> Nuevo usuario
                    </a>
                @endcan
            </div>
        </div>

        {{-- Resumen: cada tarjeta filtra la tabla --}}
        <div class="cc-grid cc-grid--en-tarjeta" aria-label="Resumen de usuarios">
            @foreach ($stats as $stat)
                <x-kpi-color
                    :color="$stat['tone']"
                    :icono="'fas ' . $stat['icon']"
                    :etiqueta="$stat['label']"
                    :valor="$stat['value']"
                    :href="route('usuarios.index', $stat['filtro'] === 'todos' ? $baseParams : array_merge($baseParams, ['filtro' => $stat['filtro']]))"
                    :enlace="$filtro === $stat['filtro'] ? 'Viendo' : 'Ver'"
                    :class="$filtro === $stat['filtro'] ? 'is-active' : ''" />
            @endforeach
        </div>

        {{-- Búsqueda + filtros --}}
        <form method="GET" action="{{ route('usuarios.index') }}" class="users-toolbar">
            @if ($filtro !== 'todos')<input type="hidden" name="filtro" value="{{ $filtro }}">@endif
            @if ($rolSeleccionado)<input type="hidden" name="rol" value="{{ $rolSeleccionado }}">@endif
            <label class="users-search">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ $busqueda }}" placeholder="Buscar por nombre, correo o usuario…" aria-label="Buscar usuarios" autocomplete="off">
                @if ($busqueda !== '')
                    <a href="{{ route('usuarios.index', array_filter(['filtro' => $filtro !== 'todos' ? $filtro : null, 'rol' => $rolSeleccionado])) }}" class="users-search__clear" title="Limpiar búsqueda"><i class="fas fa-times"></i></a>
                @endif
            </label>

            <div class="users-filter-group">
                <select class="users-select" aria-label="Estado" onchange="location.href=this.value">
                    @foreach (['todos' => 'Todos los estados', 'activos' => 'Activos', 'inactivos' => 'Inactivos', 'bloqueados' => 'Bloqueados', 'cambio-clave' => 'Cambio de clave', 'super-admins' => 'Super admins'] as $valor => $texto)
                        <option value="{{ route('usuarios.index', $valor === 'todos' ? $baseParams : array_merge($baseParams, ['filtro' => $valor])) }}" @selected($filtro === $valor)>
                            {{ $texto }} ({{ $totales[$valor] ?? 0 }})
                        </option>
                    @endforeach
                </select>
                <select class="users-select" aria-label="Rol" onchange="location.href=this.value">
                    <option value="{{ route('usuarios.index', array_filter(['filtro' => $filtro !== 'todos' ? $filtro : null, 'q' => $busqueda])) }}">Todos los roles</option>
                    @foreach ($rolesDisponibles as $roleItem)
                        <option value="{{ route('usuarios.index', array_filter(['filtro' => $filtro !== 'todos' ? $filtro : null, 'q' => $busqueda, 'rol' => $roleItem->name])) }}" @selected($rolSeleccionado === $roleItem->name)>
                            {{ \App\Support\RoleCatalog::displayRoleName($roleItem->name) }} ({{ $roleItem->users_count }})
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="card-body p-0">
            @if (session('success'))
                <div class="users-alert users-alert--ok" role="status"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="users-alert users-alert--err" role="alert"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="users-alert users-alert--err" role="alert"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
            @endif

            <div class="table-responsive">
                <table class="table table-modern users-table">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Rol y sucursal</th>
                            <th>Seguridad</th>
                            <th class="text-center">Acceso</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($usuarios as $usuario)
                            @php
                                $esSuperAdmin = $usuario->hasRole('super-admin');
                                $esYo = (int) $usuario->id === (int) auth()->id();
                                $iniciales = collect(preg_split('/\s+/', trim((string) $usuario->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
                                $ultimoAcceso = $usuario->last_login_at ? \Carbon\Carbon::parse($usuario->last_login_at) : null;
                            @endphp
                            <tr class="{{ $usuario->estaBloqueado() ? 'is-locked' : '' }} {{ ! $usuario->activo && ! $esSuperAdmin ? 'is-inactive' : '' }}">
                                <td>
                                    <div class="user-cell">
                                        <span class="user-avatar">
                                            @if ($usuario->foto)
                                                <img src="{{ $usuario->foto_url }}" alt="" onerror="this.remove()">
                                            @endif
                                            <span>{{ $iniciales }}</span>
                                        </span>
                                        <div class="user-cell__copy">
                                            <strong>{{ $usuario->name }} @if ($esYo)<span class="user-you">Tú</span>@endif</strong>
                                            <span>{{ $usuario->email }}</span>
                                            <small>@<span>{{ $usuario->username ?: 'sin usuario' }}</span> · #{{ $usuario->id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-roles">
                                        @forelse ($usuario->roles as $role)
                                            <span class="role-chip {{ $role->name === 'super-admin' ? 'role-chip--super' : '' }}">{{ \App\Support\RoleCatalog::displayRoleName($role->name) }}</span>
                                        @empty
                                            <span class="role-chip role-chip--none">Sin rol</span>
                                        @endforelse
                                    </div>
                                    <small class="user-meta"><i class="fas fa-store"></i> {{ $usuario->sucursal->name ?? 'Sin sucursal' }}</small>
                                </td>
                                <td>
                                    <div class="user-security">
                                        @if ($usuario->estaBloqueado())
                                            <span class="security-chip security-chip-danger"><i class="fas fa-lock"></i> Bloqueado</span>
                                        @elseif ((int) $usuario->failed_login_attempts > 0)
                                            <span class="security-chip security-chip-muted"><i class="fas fa-exclamation-circle"></i> {{ $usuario->failed_login_attempts }}/3 intentos</span>
                                        @endif
                                        @if ($usuario->force_password_change)
                                            <span class="security-chip security-chip-warning"><i class="fas fa-key"></i> Debe cambiar clave</span>
                                        @endif
                                        @if (($usuario->active_mobile_tokens_count ?? 0) > 0)
                                            <span class="security-chip security-chip-muted"><i class="fas fa-mobile-alt"></i> {{ $usuario->active_mobile_tokens_count }} en app</span>
                                        @endif
                                    </div>
                                    <small class="user-meta" title="{{ $ultimoAcceso ? $ultimoAcceso->format('d/m/Y h:i A') : '' }}">
                                        <i class="far fa-clock"></i>
                                        {{ $ultimoAcceso ? 'Último acceso ' . $ultimoAcceso->locale('es')->diffForHumans() : 'Nunca ingresó' }}
                                    </small>
                                </td>
                                <td class="text-center">
                                    @if ($esSuperAdmin)
                                        <span class="status-badge status-super" title="El acceso de un super admin no se puede desactivar">Super admin</span>
                                    @else
                                        <label class="toggle-switch" title="{{ $esYo ? 'No puedes desactivar tu propia cuenta' : 'Activar o desactivar acceso' }}">
                                            <input type="checkbox" id="switch-{{ $usuario->id }}" class="user-status-switch"
                                                   data-id="{{ $usuario->id }}" data-name="{{ $usuario->name }}"
                                                   @disabled(! auth()->user()->can('users.edit') || $esYo)
                                                   @checked($usuario->activo)
                                                   aria-label="Acceso de {{ $usuario->name }}">
                                            <span class="toggle-slider"></span>
                                        </label>
                                        <span class="toggle-status status-badge {{ $usuario->activo ? 'status-active' : 'status-inactive' }}">{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="actions-cell users-actions">
                                        @if ($usuario->estaBloqueado() && $puedeGestionarSeguridad)
                                            <form action="{{ route('usuarios.unlock', $usuario->id) }}" method="POST" class="d-inline unlock-user-form">
                                                @csrf
                                                <input type="hidden" name="codigo_admin" class="codigo-admin-input">
                                                <input type="hidden" name="observacion_seguridad" class="observacion-seguridad-input">
                                                <button type="button" class="btn-unlock-pill unlock-user-button" data-username="{{ $usuario->name }}">
                                                    <i class="fas fa-lock-open"></i> Desbloquear
                                                </button>
                                            </form>
                                        @endif

                                        @if ($usuario->two_factor_confirmed_at && $puedeGestionarSeguridad)
                                            <form action="{{ route('usuarios.quitar-dos-pasos', $usuario->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="codigo_admin" class="codigo-admin-input">
                                                <input type="hidden" name="observacion_seguridad" class="observacion-seguridad-input">
                                                <button type="button" class="btn-action-vivid btn-view-vivid quitar-dos-pasos-button" data-username="{{ $usuario->name }}" title="Quitar Google Authenticator" aria-label="Quitar Google Authenticator de {{ $usuario->name }}">
                                                    <i class="fas fa-shield-alt"></i>
                                                </button>
                                            </form>
                                        @endif

                                        @can('users.edit')
                                            <a href="{{ route('usuarios.edit', $usuario->id) }}" class="btn-action-vivid btn-edit-vivid" title="Editar" aria-label="Editar {{ $usuario->name }}">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="{{ route('usuarios.permissions.index', ['user' => $usuario->id]) }}" class="btn-action-vivid btn-view-vivid" title="Permisos" aria-label="Permisos de {{ $usuario->name }}">
                                                <i class="fas fa-user-shield"></i>
                                            </a>
                                        @endcan

                                        @if ($puedeGestionarSeguridad || (auth()->user()->can('users.delete') && ! $esSuperAdmin && ! $esYo))
                                            <div class="dropdown d-inline-block">
                                                <button type="button" class="btn-action-vivid btn-more-vivid" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Más acciones" aria-label="Más acciones para {{ $usuario->name }}">
                                                    <i class="fas fa-ellipsis-h"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right users-menu">
                                                    @if ($puedeGestionarSeguridad)
                                                        <h6 class="dropdown-header">Credenciales</h6>
                                                        <button type="button" class="dropdown-item send-credentials-button"
                                                                data-action="{{ route('usuarios.send-credentials', $usuario->id) }}"
                                                                data-username="{{ $usuario->name }}" data-useremail="{{ $usuario->email }}">
                                                            <i class="fas fa-envelope"></i> Enviar por correo
                                                        </button>
                                                        <button type="button" class="dropdown-item send-whatsapp-button"
                                                                data-toggle="modal" data-target="#whatsappModal"
                                                                data-action="{{ route('usuarios.send-credentials-whatsapp', $usuario->id) }}"
                                                                data-username="{{ $usuario->name }}" data-useremail="{{ $usuario->email }}"
                                                                data-userlogin="{{ $usuario->username ?: $usuario->email }}"
                                                                data-userdate="{{ $usuario->created_at->format('d/m/Y') }}">
                                                            <i class="fab fa-whatsapp"></i> Enviar por WhatsApp
                                                        </button>
                                                        <button type="button" class="dropdown-item reset-password-button"
                                                                data-action="{{ route('usuarios.reset-password', $usuario->id) }}"
                                                                data-username="{{ $usuario->name }}">
                                                            <i class="fas fa-key"></i> Asignar clave temporal
                                                        </button>
                                                        @if (($usuario->active_mobile_tokens_count ?? 0) > 0)
                                                            <form action="{{ route('usuarios.mobile-tokens.revoke', $usuario->id) }}" method="POST" class="revoke-mobile-form">
                                                                @csrf
                                                                <input type="hidden" name="codigo_admin" class="codigo-admin-input">
                                                                <input type="hidden" name="observacion_seguridad" class="observacion-seguridad-input">
                                                                <button type="button" class="dropdown-item revoke-mobile-button"
                                                                        data-username="{{ $usuario->name }}" data-mobile-count="{{ $usuario->active_mobile_tokens_count }}">
                                                                    <i class="fas fa-mobile-alt"></i> Cerrar sesiones de la app ({{ $usuario->active_mobile_tokens_count }})
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @endif
                                                    @can('users.delete')
                                                        @if (! $esSuperAdmin && ! $esYo)
                                                            <div class="dropdown-divider"></div>
                                                            <form action="{{ route('usuarios.destroy', $usuario->id) }}" method="POST">
                                                                @csrf
                                                                @method('DELETE')
                                                                <input type="hidden" name="codigo_admin" class="codigo-admin-input">
                                                                <input type="hidden" name="observacion_seguridad" class="observacion-seguridad-input">
                                                                <button type="button" class="dropdown-item text-danger delete-user-button" data-username="{{ $usuario->name }}">
                                                                    <i class="fas fa-trash-alt"></i> Eliminar usuario
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @endcan
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="users-empty">
                                        <i class="fas fa-user-slash"></i>
                                        <strong>{{ $busqueda !== '' ? 'Ningún usuario coincide con "' . $busqueda . '"' : 'No hay usuarios para este filtro' }}</strong>
                                        <a href="{{ route('usuarios.index') }}">Ver todos los usuarios</a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($usuarios->total() > 0)
                <div class="users-footer">
                    <span>Mostrando {{ $usuarios->firstItem() }}–{{ $usuarios->lastItem() }} de {{ $usuarios->total() }}</span>
                    {{ $usuarios->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
</div>

<div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title font-weight-bold">Confirmar eliminacion</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center p-4">
                <i class="fas fa-user-times fa-3x text-warning mb-3"></i>
                <p>Ingresa el codigo admin para eliminar este usuario.</p>
                <h5 id="deleteUserName" class="font-weight-bold mb-3"></h5>
                <input type="password" id="deleteUserAdminCode" class="form-control text-center rounded-pill" placeholder="Codigo admin">
                <textarea id="deleteUserObservation" class="form-control mt-3" rows="3" placeholder="Motivo u observacion de seguridad"></textarea>
                <p id="deleteUserError" class="text-danger mt-2 font-weight-bold"></p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="button" id="confirmDeleteUser" class="btn btn-danger">Si, eliminar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="resetPasswordModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="resetPasswordForm" method="POST">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, #0f766e 0%, #0f9b8e 100%);">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-key mr-2"></i>Resetear clave
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted mb-3">Define una nueva clave temporal para <strong id="resetPasswordUserName">usuario</strong>.</p>

                    <div class="form-group">
                        <label class="font-weight-bold">Clave temporal</label>
                        <input type="password" name="temporary_password" id="temporaryPassword" class="form-control" placeholder="Minimo 8 caracteres" required>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Confirmar clave temporal</label>
                        <input type="password" name="temporary_password_confirmation" id="temporaryPasswordConfirmation" class="form-control" placeholder="Repite la clave temporal" required>
                    </div>

                    <div class="form-group mt-3">
                        <label class="font-weight-bold">Codigo admin</label>
                        <input type="password" name="codigo_admin" id="resetPasswordAdminCode" class="form-control" placeholder="Codigo admin" required>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Observacion de seguridad</label>
                        <textarea name="observacion_seguridad" id="resetPasswordObservation" class="form-control" rows="3" placeholder="Motivo del reseteo" required></textarea>
                    </div>

                    <div class="alert alert-light border mt-3 mb-0">
                        El usuario quedara con cambio obligatorio de clave en su proximo ingreso.
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Guardar clave temporal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="sendCredentialsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form id="sendCredentialsForm" method="POST">
                @csrf
                <div class="modal-header" style="background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-envelope mr-2"></i>Enviar credencial por correo
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted mb-2">Se enviara una nueva clave temporal a <strong id="sendCredentialsUserName">usuario</strong>.</p>
                    <p class="text-muted mb-3">Correo destino: <strong id="sendCredentialsUserEmail">correo</strong></p>

                    <div class="alert alert-light border">
                        Esta accion reseteara la clave actual, desbloqueara la cuenta si estaba bloqueada y dejara cambio obligatorio al ingresar.
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Codigo admin</label>
                        <input type="password" name="codigo_admin" id="sendCredentialsAdminCode" class="form-control" placeholder="Codigo admin" required>
                    </div>

                    <div class="form-group mt-3 mb-0">
                        <label class="font-weight-bold">Observacion de seguridad</label>
                        <textarea name="observacion_seguridad" id="sendCredentialsObservation" class="form-control" rows="3" placeholder="Motivo del envio" required></textarea>
                    </div>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Enviar credencial</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="whatsappModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">
                    <i class="fab fa-whatsapp mr-2"></i> Enviar Credenciales
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <form id="whatsappForm">
                    @csrf
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Número de WhatsApp</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text border-0 bg-light font-weight-bold">+51</span>
                            </div>
                            <input type="text" class="form-control bg-light" id="phoneNumber" name="phone_number" placeholder="987654321" pattern="[0-9]{9}" maxlength="9" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Plantilla de mensaje</label>
                        <div class="template-tags mb-2">
                            <span onclick="insertTag('[Nombre]')" role="button"><i class="fas fa-plus-circle"></i> Nombre</span>
                            <span onclick="insertTag('[Usuario]')" role="button"><i class="fas fa-plus-circle"></i> Usuario</span>
                            <span onclick="insertTag('[Contrasena]')" role="button"><i class="fas fa-plus-circle"></i> Contrasena</span>
                            <span onclick="insertTag('[Fecha]')" role="button"><i class="fas fa-plus-circle"></i> Fecha</span>
                            <span onclick="insertTag('[Contraseña]')" role="button"><i class="fas fa-plus-circle"></i> Contraseña</span>
                        </div>
                        <textarea class="form-control" id="messageText" name="message" rows="8" style="background: var(--hp-surface-2);" required>Hola [Nombre],

Te damos la bienvenida a nuestro sistema. A continuación, te proporcionamos tus credenciales de acceso:

📌 Usuario: [Usuario]  
🔑 Contraseña : [Contraseña]  
📅 Fecha de registro: [Fecha]

¡Saludos!</textarea>
                    </div>

                    <div class="alert alert-light border">
                        Esta accion generara una nueva clave temporal y cerrara las sesiones moviles activas del usuario.
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold text-dark">Codigo admin</label>
                        <input type="password" class="form-control bg-light" id="whatsappAdminCode" name="codigo_admin" placeholder="Codigo admin" required>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark">Observacion de seguridad</label>
                        <textarea class="form-control bg-light" id="whatsappObservation" name="observacion_seguridad" rows="3" placeholder="Motivo del envio" minlength="8" required></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-dismiss="modal" style="border-radius: 20px; padding: 8px 20px;">Cancelar</button>
                <button type="button" class="btn btn-success" id="sendWhatsAppButton" onclick="enviarWhatsApp()" style="border-radius: 20px; padding: 8px 25px; background: #25D366; border: none;">
                    <i class="fab fa-whatsapp mr-1"></i> Enviar Mensaje
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const filtroActualUsuarios = @json($filtro ?? 'todos');
    let userDeleteForm = null;
    let resetPasswordForm = null;
    let sendCredentialsForm = null;

    // Escapa texto antes de insertarlo como HTML en los diálogos
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    const MIN_MOTIVO = 8;

    // Eliminar usuario (abre el modal con PIN y motivo)
    document.addEventListener('click', function (event) {
        const button = event.target.closest('.delete-user-button');
        if (!button) return;
        userDeleteForm = button.closest('form');
        document.getElementById('deleteUserName').textContent = button.dataset.username || '';
        document.getElementById('deleteUserAdminCode').value = '';
        document.getElementById('deleteUserObservation').value = '';
        document.getElementById('deleteUserError').textContent = '';
        $('#deleteUserModal').modal('show');
    });

    // Activar / desactivar acceso
    document.querySelectorAll('.user-status-switch').forEach((switchElement) => {
        switchElement.addEventListener('change', async function () {
            const id = this.dataset.id;
            const estado = this.checked ? 1 : 0;
            const statusElement = this.closest('td').querySelector('.toggle-status');

            if (!estado) {
                const confirmacion = await Swal.fire({
                    title: '¿Desactivar a ' + (this.dataset.name || 'este usuario') + '?',
                    text: 'No podrá ingresar y se cerrarán sus sesiones de la app móvil.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, desactivar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#dc4c5d',
                });
                if (!confirmacion.isConfirmed) {
                    this.checked = true;
                    return;
                }
            }

            this.disabled = true;
            try {
                const response = await fetch(`/usuarios/${id}/estado`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ activo: estado })
                });
                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'No se pudo cambiar el estado.');
                }

                statusElement.textContent = estado ? 'Activo' : 'Inactivo';
                statusElement.classList.toggle('status-active', !!estado);
                statusElement.classList.toggle('status-inactive', !estado);
                this.closest('tr').classList.toggle('is-inactive', !estado);

                Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000 })
                    .fire({ icon: 'success', title: data.message || (estado ? 'Usuario activado' : 'Usuario desactivado') });

                if ((filtroActualUsuarios === 'activos' && !estado) || (filtroActualUsuarios === 'inactivos' && estado)) {
                    setTimeout(() => window.location.reload(), 700);
                }
            } catch (error) {
                this.checked = !estado;
                Swal.fire('No se pudo cambiar', error.message, 'error');
            } finally {
                this.disabled = false;
            }
        });
    });

    function insertTag(tag) {
        var textarea = document.getElementById('messageText');
        var startPos = textarea.selectionStart;
        var endPos = textarea.selectionEnd;
        var currentText = textarea.value;
        textarea.value = currentText.substring(0, startPos) + tag + currentText.substring(endPos, currentText.length);
        textarea.selectionStart = startPos + tag.length;
        textarea.selectionEnd = startPos + tag.length;
        textarea.focus();
    }

    const whatsappForm = document.getElementById('whatsappForm');
    const whatsappMessageField = document.getElementById('messageText');
    const whatsappSendButton = document.getElementById('sendWhatsAppButton');
    const whatsappTemplate = `Hola [Nombre],

Te damos la bienvenida a [App].

Estas son tus credenciales temporales de acceso:
Usuario: [Usuario]
Contrasena: [Contrasena]
Fecha: [Fecha]
Acceso: [LoginURL]

Por seguridad, cambia tu clave al ingresar.`;

    $('#whatsappModal').on('show.bs.modal', function (event) {
        const button = $(event.relatedTarget);
        const userName = button.data('username');
        const userEmail = button.data('useremail');
        const userLogin = button.data('userlogin') || userEmail;
        const userDate = button.data('userdate');

        whatsappForm.dataset.action = button.data('action');
        document.getElementById('phoneNumber').value = '';
        document.getElementById('whatsappAdminCode').value = '';
        document.getElementById('whatsappObservation').value = '';
        whatsappMessageField.value = hydrateWhatsAppTemplate(userName, userLogin, userEmail, userDate);
    });

    function hydrateWhatsAppTemplate(userName, userLogin, userEmail, userDate) {
        return whatsappTemplate
            .replace(/\[Nombre\]/g, userName)
            .replace(/\[Usuario\]/g, userLogin)
            .replace(/\[Correo\]/g, userEmail)
            .replace(/\[Contrasena\]/g, '[Contrasena]')
            .replace(/\[ContraseÃ±a\]/g, '[Contrasena]')
            .replace(/\[Fecha\]/g, userDate)
            .replace(/\[LoginURL\]/g, @json(route('login')))
            .replace(/\[App\]/g, @json(config('app.name')));
    }

    async function enviarWhatsApp() {
        const phoneNumber = document.getElementById('phoneNumber').value.trim();
        const messageText = whatsappMessageField.value.trim();
        const adminCode = document.getElementById('whatsappAdminCode').value.trim();
        const observation = document.getElementById('whatsappObservation').value.trim();
        const action = whatsappForm.dataset.action;

        if (!phoneNumber || phoneNumber.length !== 9 || !/^\d+$/.test(phoneNumber)) {
            Swal.fire('Error', 'Por favor ingrese un numero valido de 9 digitos.', 'error');
            return;
        }

        if (!messageText) {
            Swal.fire('Error', 'Ingresa el mensaje que deseas enviar.', 'error');
            return;
        }

        if (!adminCode || !observation) {
            Swal.fire('Error', 'Ingresa codigo admin y observacion de seguridad.', 'error');
            return;
        }

        if (observation.length < 8) {
            Swal.fire('Error', 'La observacion de seguridad debe tener al menos 8 caracteres.', 'error');
            return;
        }

        if (!action) {
            Swal.fire('Error', 'No se encontro la ruta de envio para WhatsApp.', 'error');
            return;
        }

        whatsappSendButton.disabled = true;
        const originalButtonHtml = whatsappSendButton.innerHTML;
        whatsappSendButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Enviando...';

        try {
            const response = await fetch(action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    phone_number: phoneNumber,
                    message: messageText,
                    codigo_admin: adminCode,
                    observacion_seguridad: observation
                })
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationErrors = data.errors ? Object.values(data.errors).flat().join('\n') : '';
                throw new Error(validationErrors || data.message || 'No se pudo enviar la credencial por WhatsApp.');
            }

            $('#whatsappModal').modal('hide');
            Swal.fire({
                title: 'Solicitud aceptada',
                text: data.meta_status
                    ? `${data.message} ID: ${data.meta_message_id || 'sin ID'}.`
                    : (data.message || 'Meta acepto la solicitud de envio.'),
                icon: 'success'
            });
        } catch (error) {
            Swal.fire('Error', error.message || 'No se pudo completar el envio.', 'error');
        } finally {
            whatsappSendButton.disabled = false;
            whatsappSendButton.innerHTML = originalButtonHtml;
        }
    }

    document.getElementById('confirmDeleteUser').addEventListener('click', function () {
        const codigo = document.getElementById('deleteUserAdminCode').value.trim();
        const observacion = document.getElementById('deleteUserObservation').value.trim();

        if (!codigo) {
            document.getElementById('deleteUserError').textContent = 'Ingresa el codigo admin.';
            return;
        }

        if (observacion.length < MIN_MOTIVO) {
            document.getElementById('deleteUserError').textContent = 'El motivo debe tener al menos ' + MIN_MOTIVO + ' caracteres.';
            return;
        }

        if (!userDeleteForm) {
            document.getElementById('deleteUserError').textContent = 'No se encontro el formulario de eliminacion.';
            return;
        }

        userDeleteForm.querySelector('.codigo-admin-input').value = codigo;
        userDeleteForm.querySelector('.observacion-seguridad-input').value = observacion;
        userDeleteForm.submit();
    });

    document.querySelectorAll('.reset-password-button').forEach((button) => {
        button.addEventListener('click', function () {
            resetPasswordForm = document.getElementById('resetPasswordForm');
            resetPasswordForm.action = this.dataset.action;
            document.getElementById('resetPasswordUserName').textContent = this.dataset.username;
            document.getElementById('temporaryPassword').value = '';
            document.getElementById('temporaryPasswordConfirmation').value = '';
            document.getElementById('resetPasswordAdminCode').value = '';
            document.getElementById('resetPasswordObservation').value = '';
            $('#resetPasswordModal').modal('show');
        });
    });

    document.querySelectorAll('.send-credentials-button').forEach((button) => {
        button.addEventListener('click', function () {
            sendCredentialsForm = document.getElementById('sendCredentialsForm');
            sendCredentialsForm.action = this.dataset.action;
            document.getElementById('sendCredentialsUserName').textContent = this.dataset.username;
            document.getElementById('sendCredentialsUserEmail').textContent = this.dataset.useremail;
            document.getElementById('sendCredentialsAdminCode').value = '';
            document.getElementById('sendCredentialsObservation').value = '';
            $('#sendCredentialsModal').modal('show');
        });
    });

    document.querySelectorAll('.unlock-user-button').forEach((button) => {
        button.addEventListener('click', function () {
            const form = this.closest('form');
            const userName = this.dataset.username;

            Swal.fire({
                title: 'Desbloquear usuario',
                html: `
                    <p class="mb-3">Se reiniciaran los intentos fallidos de <strong>${escapeHtml(userName)}</strong>.</p>
                    <input type="password" id="unlockAdminCode" class="swal2-input" placeholder="Codigo admin">
                    <textarea id="unlockObservation" class="swal2-textarea" placeholder="Motivo del desbloqueo"></textarea>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Si, desbloquear',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const codigo = document.getElementById('unlockAdminCode').value.trim();
                    const observacion = document.getElementById('unlockObservation').value.trim();

                    if (!codigo || observacion.length < MIN_MOTIVO) {
                        Swal.showValidationMessage('Ingresa el código admin y un motivo de al menos ' + MIN_MOTIVO + ' caracteres.');
                        return false;
                    }

                    return { codigo, observacion };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.querySelector('.codigo-admin-input').value = result.value.codigo;
                    form.querySelector('.observacion-seguridad-input').value = result.value.observacion;
                    form.submit();
                }
            });
        });
    });

    document.querySelectorAll('.quitar-dos-pasos-button').forEach((button) => {
        button.addEventListener('click', function () {
            const form = this.closest('form');

            Swal.fire({
                title: 'Quitar Google Authenticator',
                html: `
                    <p class="mb-3"><strong>${escapeHtml(this.dataset.username)}</strong> podrá entrar solo con su clave. Úsalo si perdió su celular y sus códigos de recuperación.</p>
                    <input type="password" id="quitar2faCodigo" class="swal2-input" placeholder="Código admin" autocomplete="off">
                    <textarea id="quitar2faMotivo" class="swal2-textarea" placeholder="Motivo"></textarea>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, quitar',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const codigo = document.getElementById('quitar2faCodigo').value.trim();
                    const observacion = document.getElementById('quitar2faMotivo').value.trim();

                    if (!codigo || observacion.length < MIN_MOTIVO) {
                        Swal.showValidationMessage('Ingresa el código admin y un motivo de al menos ' + MIN_MOTIVO + ' caracteres.');
                        return false;
                    }

                    return { codigo, observacion };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.querySelector('.codigo-admin-input').value = result.value.codigo;
                    form.querySelector('.observacion-seguridad-input').value = result.value.observacion;
                    form.submit();
                }
            });
        });
    });

    document.querySelectorAll('.revoke-mobile-button').forEach((button) => {
        button.addEventListener('click', function () {
            const form = this.closest('form');
            const userName = this.dataset.username;
            const mobileCount = this.dataset.mobileCount || '0';

            Swal.fire({
                title: 'Bloquear acceso movil',
                html: `
                    <p class="mb-3">Se cerraran <strong>${escapeHtml(mobileCount)}</strong> sesiones moviles de <strong>${escapeHtml(userName)}</strong>.</p>
                    <input type="password" id="revokeMobileAdminCode" class="swal2-input" placeholder="Codigo admin">
                    <textarea id="revokeMobileObservation" class="swal2-textarea" placeholder="Motivo del bloqueo movil"></textarea>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Si, bloquear',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const codigo = document.getElementById('revokeMobileAdminCode').value.trim();
                    const observacion = document.getElementById('revokeMobileObservation').value.trim();

                    if (!codigo || observacion.length < MIN_MOTIVO) {
                        Swal.showValidationMessage('Ingresa el código admin y un motivo de al menos ' + MIN_MOTIVO + ' caracteres.');
                        return false;
                    }

                    return { codigo, observacion };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.querySelector('.codigo-admin-input').value = result.value.codigo;
                    form.querySelector('.observacion-seguridad-input').value = result.value.observacion;
                    form.submit();
                }
            });
        });
    });
</script>
@stop

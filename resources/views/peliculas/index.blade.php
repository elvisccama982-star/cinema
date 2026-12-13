@extends('layouts.admin')

@section('title', 'Películas')

@section('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        --primary-color: #4e73df;
        --primary-light: #e8f0fe;
        --text-muted: #858796;
        --text-dark: #3a3b45;
        --bg-light: #f8f9fc;
        --success-vivid: #1cc88a;
        --info-vivid: #36b9cc;
        --warning-vivid: #f6c23e;
        --danger-vivid: #e74a3b;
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
        padding: 20px 30px;
        background: white;
        border-bottom: 1px solid var(--hp-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-radius: 20px 20px 0 0;
        flex-wrap: wrap;
        gap: 15px;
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

    /* --- Botones de Cabecera --- */
    .header-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .btn-header {
        border-radius: 50px;
        padding: 8px 20px;
        font-weight: 600;
        font-size: 0.85rem;
        border: none;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }

    .btn-header-primary { background: var(--primary-color); color: white; }
    .btn-header-primary:hover { background: #2e59d9; color: white; transform: translateY(-2px); }

    .btn-header-excel { background: #1D6F42; color: white; }
    .btn-header-excel:hover { background: #145231; color: white; transform: translateY(-2px); }

    .btn-header-pdf { background: #c0392b; color: white; }
    .btn-header-pdf:hover { background: #a93226; color: white; transform: translateY(-2px); }
    
    .btn-header-import { background: #36b9cc; color: white; }
    .btn-header-import:hover { background: #2c9faf; color: white; transform: translateY(-2px); }

    /* --- Barra de Filtros --- */
    .filters-container {
        padding: 10px 30px;
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        border-bottom: 1px dashed var(--hp-border);
        align-items: center;
        background: #fafbfc;
    }

    .filter-input-group {
        display: flex;
        align-items: center;
        background: white;
        border: 1px solid var(--hp-border);
        border-radius: 50px;
        padding: 4px 15px;
        transition: all 0.2s;
    }

    .filter-input-group:focus-within {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
    }

    .filter-input-group i { color: var(--text-muted); margin-right: 10px; }
    
    .filter-select, .filter-input {
        border: none;
        outline: none;
        background: transparent;
        color: var(--text-dark);
        font-size: 0.9rem;
        padding: 5px 0;
    }

    /* --- Tabla Minimalista (Filas más juntas) --- */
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
        padding: 15px 10px; /* Reducido */
        border-top: none;
        text-align: center;
    }

    .table-modern tbody td {
        padding: 8px 10px; /* AQUI ESTA EL CAMBIO: Reducido de 20px a 8px */
        vertical-align: middle;
        color: var(--text-dark);
        border-bottom: 1px solid #f8f9fc;
        font-size: 0.9rem;
        text-align: center;
    }

    .table-modern tbody tr:hover { background-color: #fcfcfd; }

    /* --- Badges de Estado --- */
    .status-badge {
        padding: 4px 12px; /* Un poco más pequeño para filas compactas */
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-disponible { background-color: #d1e7dd; color: #1acc38; }
    .status-alquilada { background-color: #f8d7da; color: #721c24; }
    .status-mantenimiento { background-color: #e2e3e5; color: #383d41; }
    .status-proxima { background-color: #eee4ff; color: #6d28d9; }

    /* --- BOTONES DE ACCIÓN VIVOS (Vivid) --- */
    .actions-cell {
        display: flex;
        gap: 6px;
        justify-content: center;
        align-items: center;
    }

    .btn-action-vivid {
        width: 32px; /* Un poco más pequeños para filas compactas */
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        color: white !important;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        cursor: pointer;
        text-decoration: none;
        font-size: 0.9rem;
    }

    .btn-action-vivid:hover { transform: translateY(-3px) scale(1.1); }

    /* VER (Info/Cyan) */
    .btn-view-vivid {
        background-color: var(--info-vivid);
        box-shadow: 0 4px 10px rgba(54, 185, 204, 0.3);
    }
    .btn-view-vivid:hover { background-color: #2c9faf; box-shadow: 0 8px 15px rgba(54, 185, 204, 0.4); }

    /* EDITAR (Amarillo) */
    .btn-edit-vivid {
        background-color: var(--warning-vivid);
        box-shadow: 0 4px 10px rgba(246, 194, 62, 0.3);
    }
    .btn-edit-vivid:hover { background-color: #dfa10d; box-shadow: 0 8px 15px rgba(246, 194, 62, 0.4); }

    /* ELIMINAR (Rojo) */
    .btn-delete-vivid {
        background-color: var(--danger-vivid);
        box-shadow: 0 4px 10px rgba(231, 74, 59, 0.3);
    }
    .btn-delete-vivid:hover { background-color: #be2617; box-shadow: 0 8px 15px rgba(231, 74, 59, 0.4); }


    /* --- Modals Modernos --- */
    .modal-content { border: none; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); }
    .modal-header { border-bottom: 1px solid var(--hp-border); border-radius: 20px 20px 0 0; padding: 20px 30px; background: white; }
    .modal-title { font-weight: 700; color: var(--text-dark); font-size: 1.25rem; }
    .modal-body { padding: 30px; }
    .form-label { font-weight: 700; color: var(--text-dark); font-size: 0.9rem; margin-bottom: 8px; }
    .form-control, .form-select { border-radius: 10px; padding: 10px; border: 1px solid var(--hp-border); font-size: 0.95rem; }
    .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.15); }
    .input-group-text { border-radius: 10px 0 0 10px; border: 1px solid var(--hp-border); background: var(--hp-surface-2); }

    /* Catalog direction: a calm media library that uses shared admin tokens
       while preserving the existing filters, forms and actions. */
    body { background: var(--hp-body-bg) !important; color: var(--hp-ink) !important; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif !important; }
    .movies-page { --movies-radius: var(--hp-radius-md, 14px); color: var(--hp-ink) !important; }
    .movies-page-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; margin: 0 0 1.1rem; padding: 0 1px; }
    .movies-page-heading { min-width: 0; }
    .movies-page-eyebrow { display: inline-flex; align-items: center; gap: .38rem; color: var(--hp-primary); font-size: .68rem; font-weight: 800; letter-spacing: .12em; line-height: 1.2; text-transform: uppercase; }
    .movies-page-eyebrow i { font-size: .78rem; }
    .movies-page-heading h1 { margin: .22rem 0 .28rem; color: var(--hp-ink); font-size: 1.75rem; font-weight: 800; line-height: 1.08; letter-spacing: -.045em; }
    .movies-page-heading p { margin: 0; color: var(--hp-muted); font-size: .88rem; line-height: 1.5; }
    .movies-page-heading .catalog-count { margin-top: .7rem; }
    .movies-page-header .header-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .5rem; }
    .movies-page-header .btn-header { min-height: 42px; padding: .58rem .78rem; border: 1px solid transparent; border-radius: var(--hp-radius-sm, 9px); box-shadow: none; font-size: .78rem; font-weight: 750; transition: transform var(--hp-motion), background-color var(--hp-motion), border-color var(--hp-motion), color var(--hp-motion); }
    .movies-page-header .btn-header:hover { transform: translateY(-1px); }
    .movies-page-header .btn-header-primary { background: var(--hp-primary); border-color: var(--hp-primary); color: #fff; }
    .movies-page-header .btn-header-primary:hover { background: var(--hp-primary-dark); border-color: var(--hp-primary-dark); color: #fff; }
    .movies-page-header .btn-header-excel, .movies-page-header .btn-header-import { background: var(--hp-surface); border-color: var(--hp-border); color: var(--hp-ink); }
    .movies-page-header .btn-header-excel:hover, .movies-page-header .btn-header-import:hover { background: var(--hp-surface-2); border-color: var(--hp-primary); color: var(--hp-primary); }
    .movies-page-header .btn-header-pdf { background: var(--hp-danger-soft); border-color: transparent; color: var(--hp-danger); }
    .movies-page-header .btn-header-pdf:hover { background: var(--hp-danger); color: #fff; }
    .movies-page-header .btn-header i { font-size: .82rem; }
    .movies-page .card-modern { margin: 0 auto 1.25rem; border: 1px solid var(--hp-border) !important; border-radius: var(--hp-radius-lg, 18px) !important; background: var(--hp-surface) !important; box-shadow: var(--hp-shadow) !important; overflow: hidden; }
    .movies-page .card-header-modern { padding: 1.2rem 1.35rem; border-bottom: 1px solid var(--hp-border) !important; background: var(--hp-surface) !important; border-radius: 0 !important; }
    .movies-page .page-title { color: var(--hp-ink) !important; font-size: 1.5rem; font-weight: 800; letter-spacing: -.04em; }
    .movies-page .page-subtitle { color: var(--hp-muted) !important; font-size: .88rem; }
    .movies-page .catalog-count { display: inline-flex; align-items: center; gap: .35rem; margin-top: .75rem; padding: .32rem .58rem; border-radius: 999px; background: var(--hp-accent-soft); color: var(--hp-primary-dark); font-size: .7rem; font-weight: 800; }
    .movies-page .catalog-count i { font-size: .62rem; }
    .movies-page .header-actions { gap: .5rem; }
    .movies-page .btn-header { min-height: 40px; padding: .58rem .78rem; border: 1px solid transparent; border-radius: var(--hp-radius-sm, 9px); box-shadow: none; font-size: .78rem; font-weight: 750; transition: transform var(--hp-motion), background-color var(--hp-motion), border-color var(--hp-motion), color var(--hp-motion); }
    .movies-page .btn-header:hover { transform: translateY(-1px); }
    .movies-page .btn-header-primary { background: var(--hp-primary); border-color: var(--hp-primary); color: #fff; }
    .movies-page .btn-header-primary:hover { background: var(--hp-primary-dark); border-color: var(--hp-primary-dark); color: #fff; }
    .movies-page .btn-header-excel, .movies-page .btn-header-import { background: var(--hp-surface); border-color: var(--hp-border); color: var(--hp-ink); }
    .movies-page .btn-header-excel:hover, .movies-page .btn-header-import:hover { background: var(--hp-surface-2); border-color: var(--hp-primary); color: var(--hp-primary); }
    .movies-page .btn-header-pdf { background: var(--hp-danger-soft); border-color: transparent; color: var(--hp-danger); }
    .movies-page .btn-header-pdf:hover { background: var(--hp-danger); color: #fff; }
    .movies-page .btn-header i { font-size: .82rem; }
    .movies-card-toolbar { display: flex; align-items: center; justify-content: flex-end; gap: 1rem; padding: .85rem 1.35rem; border-bottom: 1px solid var(--hp-border); background: var(--hp-surface); }
    .movies-card-toolbar .header-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .5rem; }
    .movies-page .filters-container { display: grid; grid-template-columns: repeat(4, minmax(145px, auto)) minmax(220px, 1fr); gap: .65rem; padding: .85rem 1.35rem; border-bottom: 1px solid var(--hp-border) !important; background: var(--hp-surface-2) !important; }
    .movies-filter-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.35rem .78rem; border-bottom: 1px solid var(--hp-border); background: var(--hp-surface); }
    .movies-filter-title { display: flex; align-items: center; gap: .55rem; min-width: 0; }
    .movies-filter-title__icon { display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; flex: 0 0 30px; border-radius: 9px; background: var(--hp-accent-soft); color: var(--hp-primary); font-size: .72rem; }
    .movies-filter-title strong { display: block; color: var(--hp-ink); font-size: .78rem; font-weight: 800; }
    .movies-filter-title span { display: block; margin-top: .12rem; color: var(--hp-muted); font-size: .7rem; }
    .movies-filter-meta { display: flex; align-items: center; justify-content: flex-end; gap: .6rem; color: var(--hp-muted); font-size: .7rem; white-space: nowrap; }
    .movies-filter-meta__count { padding: .32rem .55rem; border: 1px solid var(--hp-border); border-radius: 999px; background: var(--hp-surface-2); font-weight: 750; }
    .movies-filter-clear { display: inline-flex; align-items: center; gap: .3rem; min-height: 34px; padding: .35rem .6rem; border: 1px solid var(--hp-border); border-radius: 8px; background: var(--hp-surface); color: var(--hp-primary); font-size: .7rem; font-weight: 800; text-decoration: none; }
    .movies-filter-clear:hover { border-color: var(--hp-primary); background: var(--hp-accent-soft); color: var(--hp-primary-dark); }
    .movies-page .filters-container > form { min-width: 0; }
    .movies-page .filter-input-group { min-height: 42px; width: 100%; padding: .35rem .7rem; border: 1px solid var(--hp-border); border-radius: var(--hp-radius-sm, 9px); background: var(--hp-surface); transition: border-color var(--hp-motion), box-shadow var(--hp-motion); }
    .movies-page .filter-input-group:focus-within { border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    .movies-page .filter-input-group i { margin-right: .5rem; color: var(--hp-muted); font-size: .78rem; }
    .movies-page .filter-select, .movies-page .filter-input { min-height: 34px; width: 100%; color: var(--hp-ink); font-size: .78rem; }
    .movies-page .filter-select option { background: var(--hp-surface); color: var(--hp-ink); }
    .movies-page .card-body { background: var(--hp-surface); }
    .movies-page .table-responsive { overflow-x: auto; }
    .movies-results-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .85rem 1.35rem; border-bottom: 1px solid var(--hp-border); background: var(--hp-surface); }
    .movies-results-toolbar__title { color: var(--hp-ink); font-size: .78rem; font-weight: 800; }
    .movies-results-toolbar__hint { margin-left: .45rem; color: var(--hp-muted); font-size: .7rem; font-weight: 500; }
    .movies-results-toolbar__range { color: var(--hp-muted); font-size: .7rem; font-variant-numeric: tabular-nums; }
    .movies-page .table-modern { min-width: 900px; }
    .movies-page .table-modern thead th { padding: .85rem .8rem; background: var(--hp-surface-2) !important; color: var(--hp-muted) !important; border-bottom: 1px solid var(--hp-border) !important; font-size: .66rem; font-weight: 800; letter-spacing: .11em; }
    .movies-page .table-modern tbody td { padding: .82rem .8rem; color: var(--hp-ink) !important; border-bottom: 1px solid var(--hp-border) !important; font-size: .82rem; }
    .movies-page .table-modern tbody tr { transition: background-color var(--hp-motion); }
    .movies-page .table-modern tbody tr:hover { background: var(--hp-accent-soft) !important; }
    .movies-page .table-modern thead th { position: sticky; top: 0; z-index: 1; }
    .movies-page .table-modern tbody td:first-child { color: var(--hp-muted) !important; font-variant-numeric: tabular-nums; }
    .movies-page .table-modern tbody td:nth-child(2) > div:first-child { color: var(--hp-ink); font-size: .86rem; font-weight: 750; }
    .movies-page .table-modern .text-muted { color: var(--hp-muted) !important; }
    .movies-page .table-modern .badge.bg-light { border-color: var(--hp-border) !important; background: var(--hp-surface-2) !important; color: var(--hp-muted) !important; font-size: .68rem; font-weight: 750; }
    .movies-page .status-badge { padding: .42em .68em; border-radius: 999px; font-size: .66rem; font-weight: 800; letter-spacing: .02em; }
    .movies-page .status-disponible { background: var(--hp-success-soft) !important; color: var(--hp-success) !important; }
    .movies-page .status-alquilada { background: var(--hp-danger-soft) !important; color: var(--hp-danger) !important; }
    .movies-page .status-mantenimiento { background: var(--hp-warning-soft) !important; color: var(--hp-maintenance) !important; }
    .movies-page .status-proxima { background: var(--hp-accent-soft) !important; color: var(--hp-primary-dark) !important; }
    .movies-page .table-modern .status-badge[style] { background: var(--hp-success-soft) !important; color: var(--hp-success) !important; }
    .movies-page .movies-empty { display: grid; place-items: center; min-height: 260px; padding: 2rem; text-align: center; }
    .movies-page .movies-empty__icon { display: inline-flex; align-items: center; justify-content: center; width: 54px; height: 54px; margin-bottom: .8rem; border-radius: 16px; background: var(--hp-accent-soft); color: var(--hp-primary); font-size: 1.15rem; }
    .movies-page .movies-empty strong { color: var(--hp-ink); font-size: .9rem; }
    .movies-page .movies-empty p { max-width: 360px; margin: .35rem auto 0; color: var(--hp-muted); font-size: .75rem; line-height: 1.5; }
    .movies-page .actions-cell { gap: .35rem; }
    .movies-page .btn-action-vivid { width: 34px; height: 34px; border: 1px solid transparent; border-radius: var(--hp-radius-sm, 9px); color: var(--hp-ink) !important; box-shadow: none !important; font-size: .78rem; transition: transform var(--hp-motion), background-color var(--hp-motion), color var(--hp-motion), border-color var(--hp-motion); }
    .movies-page .btn-action-vivid:hover { transform: translateY(-1px); }
    .movies-page .btn-view-vivid { background: var(--hp-accent-soft); color: var(--hp-primary) !important; }
    .movies-page .btn-view-vivid:hover { background: var(--hp-primary); color: #fff !important; }
    .movies-page .btn-edit-vivid { background: var(--hp-warning-soft); color: var(--hp-warning) !important; }
    .movies-page .btn-edit-vivid:hover { background: var(--hp-warning); color: #fff !important; }
    .movies-page .btn-delete-vivid { background: var(--hp-danger-soft); color: var(--hp-danger) !important; }
    .movies-page .btn-delete-vivid:hover { background: var(--hp-danger); color: #fff !important; }
    .movies-page .pagination { gap: .25rem; }
    .movies-page .pagination .page-link { min-width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--hp-radius-sm) !important; color: var(--hp-muted) !important; background: transparent; }
    .movies-page .pagination .page-link:hover { background: var(--hp-accent-soft); color: var(--hp-primary) !important; }
    .movies-page .pagination .page-item.active .page-link { background: var(--hp-primary) !important; color: #fff !important; box-shadow: 0 5px 12px rgba(var(--hp-primary-rgb), .2); }
    .movies-page .alert { margin: 1rem 1.25rem !important; border: 1px solid transparent; border-radius: var(--hp-radius-sm); }
    .movies-page .alert-success { background: var(--hp-success-soft); border-color: rgba(22, 163, 74, .16) !important; color: var(--hp-success); }
    .movies-page .alert-danger { background: var(--hp-danger-soft); border-color: rgba(220, 76, 93, .16) !important; color: var(--hp-danger); }
    .modal-content { border: 1px solid var(--hp-border); border-radius: var(--hp-radius-lg); background: var(--hp-surface); color: var(--hp-ink); box-shadow: 0 20px 55px rgba(15, 23, 42, .18); }
    .modal-header { border-bottom: 1px solid var(--hp-border) !important; background: var(--hp-surface) !important; }
    .modal-footer { border-top: 1px solid var(--hp-border) !important; }
    .modal-title, .form-label { color: var(--hp-ink) !important; }
    .form-control, .form-select { background: var(--hp-surface-2) !important; border-color: var(--hp-border) !important; color: var(--hp-ink) !important; }
    .form-control:focus, .form-select:focus { border-color: var(--hp-primary) !important; box-shadow: var(--hp-focus) !important; }
    .modal .btn-primary { background: var(--hp-primary); border-color: var(--hp-primary); }
    .modal .btn-primary:hover { background: var(--hp-primary-dark); border-color: var(--hp-primary-dark); }
    .modal .btn-success { background: var(--hp-success); border-color: var(--hp-success); }
    .modal .btn-danger { background: var(--hp-danger); border-color: var(--hp-danger); }
    .modal .btn-light { background: var(--hp-surface-2); border-color: var(--hp-border); color: var(--hp-ink); }
    .movie-create-modal { --movie-primary: var(--hp-primary, #e91e63); --movie-primary-dark: var(--hp-primary-dark, #c2185b); --movie-surface: var(--hp-surface, #fff); --movie-surface-2: var(--hp-surface-2, #f7f9fc); --movie-border: var(--hp-border, #dbe3ef); --movie-ink: var(--hp-ink, #182338); --movie-muted: var(--hp-muted, #65748b); }
    .movie-create-modal .modal-dialog { max-width: 840px; margin: 1rem auto; }
    .movie-create-modal .modal-content { overflow: hidden; border: 1px solid var(--movie-border); border-radius: 18px; box-shadow: 0 26px 70px rgba(15, 23, 42, .22); }
    .movie-create-modal .modal-header { display: flex; align-items: center; gap: .85rem; padding: 1.1rem 1.35rem; background: linear-gradient(135deg, color-mix(in srgb, var(--movie-primary) 10%, var(--movie-surface)), var(--movie-surface)) !important; }
    .movie-modal-heading { display: flex; align-items: center; min-width: 0; gap: .8rem; }
    .movie-modal-icon { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; flex: 0 0 44px; border-radius: 13px; background: var(--movie-primary); color: #fff; box-shadow: 0 9px 18px color-mix(in srgb, var(--movie-primary) 25%, transparent); }
    .movie-modal-icon i { font-size: 1rem; }
    .movie-create-modal .modal-title { margin: 0; color: var(--movie-ink) !important; font-size: 1.08rem; font-weight: 800; letter-spacing: -.02em; }
    .movie-modal-subtitle { margin: .2rem 0 0; color: var(--movie-muted); font-size: .77rem; line-height: 1.35; }
    .movie-modal-close { width: 42px; height: 42px; margin-left: auto; border: 1px solid var(--movie-border); border-radius: 11px; background-color: var(--movie-surface); opacity: 1; transition: border-color .18s ease, background-color .18s ease, color .18s ease; }
    .movie-modal-close:hover { background: var(--movie-surface-2); border-color: var(--movie-primary); }
    .movie-create-modal .modal-body { padding: 1.35rem; background: var(--movie-surface); }
    .movie-create-modal .movie-create-form { display: grid; gap: 1rem; }
    .movie-create-modal .row { --bs-gutter-x: .9rem; --bs-gutter-y: .9rem; }
    .movie-create-modal .form-label { display: inline-flex; align-items: center; gap: .25rem; margin-bottom: .42rem; color: var(--movie-ink) !important; font-size: .76rem; font-weight: 800; letter-spacing: .01em; }
    .movie-create-modal .form-control, .movie-create-modal .form-select { min-height: 44px; border: 1px solid var(--movie-border) !important; border-radius: 10px; background: var(--movie-surface-2) !important; color: var(--movie-ink) !important; font-size: .88rem; }
    .movie-create-modal .form-control::placeholder { color: color-mix(in srgb, var(--movie-muted) 72%, transparent); }
    .movie-create-modal .form-control:focus, .movie-create-modal .form-select:focus { border-color: var(--movie-primary) !important; box-shadow: 0 0 0 3px color-mix(in srgb, var(--movie-primary) 17%, transparent) !important; background: var(--movie-surface) !important; }
    .movie-create-modal .form-select option { background: var(--movie-surface); color: var(--movie-ink); }
    .movie-create-modal .duration-group { display: grid; grid-template-columns: minmax(0, 1fr) 38px minmax(0, 1fr) 48px; align-items: stretch; }
    .movie-create-modal .duration-group .form-control { min-width: 0; }
    .movie-create-modal .duration-unit { display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--movie-border); background: var(--movie-surface-2); color: var(--movie-muted); font-size: .75rem; font-weight: 800; }
    .movie-create-modal .duration-group .form-control:first-child { border-radius: 10px 0 0 10px; }
    .movie-create-modal .duration-group .duration-unit:first-of-type { border-left: 0; }
    .movie-create-modal .duration-group .form-control:nth-of-type(2) { border-left: 0 !important; border-radius: 0; }
    .movie-create-modal .duration-group .duration-unit:last-child { border-left: 0; border-radius: 0 10px 10px 0; }
    .movie-create-modal .estreno-toggle-row { display: flex; align-items: flex-start; gap: .7rem; padding: .78rem .85rem; border: 1px solid var(--movie-border); border-radius: 12px; background: var(--movie-surface-2); }
    .movie-create-modal .estreno-toggle-row .form-switch { margin: 0; padding-left: 2.45em; }
    .movie-create-modal .form-check-input { width: 2.05em; height: 1.15em; margin-left: -2.45em; border-color: var(--movie-border); cursor: pointer; }
    .movie-create-modal .form-check-input:checked { background-color: var(--movie-primary); border-color: var(--movie-primary); }
    .movie-create-modal .estreno-toggle-copy { min-width: 0; }
    .movie-create-modal .estreno-toggle-copy .form-check-label { color: var(--movie-ink); font-size: .8rem; font-weight: 800; }
    .movie-create-modal .estreno-toggle-copy small { display: block; margin-top: .2rem; color: var(--movie-muted) !important; font-size: .72rem; line-height: 1.45; }
    .movie-create-modal .estreno-fields > .row { margin: 0; padding: .9rem; border: 1px dashed var(--movie-border) !important; border-radius: 13px !important; background: var(--movie-surface-2) !important; }
    .movie-create-modal .estreno-fields { margin-top: .05rem; }
    .movie-create-modal .estreno-fields:not(.d-none) { animation: movieFieldsIn .18s ease-out; }
    .movie-create-modal .estreno-fields__heading { display: flex; align-items: center; gap: .5rem; margin-bottom: .8rem; color: var(--movie-ink); font-size: .8rem; font-weight: 800; }
    .movie-create-modal .estreno-fields__heading i { color: var(--movie-primary); }
    .movie-create-modal .estreno-fields__hint { margin: -.35rem 0 .85rem; color: var(--movie-muted); font-size: .72rem; line-height: 1.45; }
    .movie-create-modal .poster-search-row { display: flex; align-items: center; gap: .55rem; flex-wrap: wrap; margin-top: .7rem; }
    .movie-create-modal .poster-search-row .btn { min-height: 38px; border-radius: 9px; font-size: .74rem; font-weight: 800; }
    .movie-create-modal .poster-search-note { color: var(--movie-muted); font-size: .7rem; }
    .movie-create-modal #posterSearchFeedback { padding: .5rem .65rem; border-radius: 8px; background: var(--movie-surface); font-size: .72rem; }
    .movie-create-modal #posterSuggestions { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: .7rem; margin: .8rem 0 0 !important; }
    .movie-create-modal #posterSuggestions > div { min-width: 0; padding: 0 !important; margin: 0 !important; }
    .movie-create-modal .poster-suggestion-card { display: flex; flex-direction: column; width: 100%; min-height: 100%; padding: .55rem !important; border: 1px solid var(--movie-border) !important; border-radius: 12px !important; background: var(--movie-surface) !important; color: var(--movie-ink) !important; text-align: left; transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease; }
    .movie-create-modal .poster-suggestion-card:hover, .movie-create-modal .poster-suggestion-card:focus-visible { border-color: var(--movie-primary) !important; box-shadow: 0 8px 18px color-mix(in srgb, var(--movie-primary) 14%, transparent); transform: translateY(-1px); }
    .movie-create-modal .poster-suggestion-card img { width: 100%; height: 175px !important; aspect-ratio: 2 / 3; object-fit: cover; border-radius: 8px !important; background: var(--movie-surface-2); }
    .movie-create-modal .poster-suggestion-card__title { display: block; margin-top: .5rem; overflow: hidden; color: var(--movie-ink) !important; font-size: .75rem; font-weight: 800; text-overflow: ellipsis; white-space: nowrap; }
    .movie-create-modal .poster-suggestion-card__meta { display: flex; align-items: center; gap: .35rem; margin-top: .2rem; color: var(--movie-muted) !important; font-size: .65rem; }
    .movie-create-modal .poster-suggestion-card__source { margin-top: .3rem; color: var(--movie-primary) !important; font-size: .64rem; font-weight: 750; }
    .movie-create-modal .estreno-preview-zone { min-height: 170px !important; padding: 1rem !important; border: 1px dashed var(--movie-border) !important; border-radius: 12px !important; background: var(--movie-surface) !important; transition: border-color .18s ease, background-color .18s ease; }
    .movie-create-modal .estreno-preview-zone:focus-visible, .movie-create-modal .estreno-preview-zone:hover { border-color: var(--movie-primary) !important; background: var(--movie-surface-2) !important; outline: none; }
    .movie-create-modal .estreno-preview-zone.has-preview { min-height: 190px !important; border-style: solid !important; background: var(--movie-surface) !important; }
    .movie-create-modal .estreno-preview-zone img { max-height: 190px !important; width: auto; max-width: 100%; border-radius: 8px; object-fit: contain; }
    .movie-create-modal .estreno-preview-empty { color: var(--movie-muted); font-size: .74rem; }
    .movie-create-modal .estreno-preview-empty i { color: var(--movie-primary); }
    .movie-create-modal .modal-actions { display: flex; justify-content: flex-end; gap: .55rem; margin-top: .15rem; padding-top: 1rem; border-top: 1px solid var(--movie-border); }
    .movie-create-modal .modal-actions .btn { min-height: 42px; padding: .6rem .95rem; border-radius: 10px !important; font-size: .78rem; font-weight: 800; }
    .movie-create-modal .modal-actions .btn-primary { background: var(--movie-primary); border-color: var(--movie-primary); box-shadow: 0 8px 16px color-mix(in srgb, var(--movie-primary) 22%, transparent); }
    .movie-create-modal .modal-actions .btn-primary:hover { background: var(--movie-primary-dark); border-color: var(--movie-primary-dark); }
    .movie-create-modal .modal-actions .btn-light { background: var(--movie-surface-2); border-color: var(--movie-border); color: var(--movie-ink); }
    @keyframes movieFieldsIn { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
    @media (prefers-reduced-motion: reduce) { .movie-create-modal .estreno-fields:not(.d-none) { animation: none; } }
    @media (max-width: 575.98px) { .movie-create-modal .modal-dialog { margin: .45rem; } .movie-create-modal .modal-body, .movie-create-modal .modal-header { padding: 1rem; } .movie-create-modal .duration-group { grid-template-columns: minmax(0, 1fr) 32px minmax(0, 1fr) 42px; } .movie-create-modal .modal-actions { position: sticky; bottom: -1rem; margin-inline: -1rem; padding: .8rem 1rem 1rem; background: var(--movie-surface); } .movie-create-modal .modal-actions .btn { flex: 1; } }
    @media (max-width: 1100px) { .movies-page .filters-container { grid-template-columns: repeat(3, minmax(150px, 1fr)); } .movies-page .filters-container > form:last-child { grid-column: span 3; } }
    @media (max-width: 767.98px) { .movies-filter-header, .movies-results-toolbar { align-items: flex-start; flex-direction: column; } .movies-filter-meta { width: 100%; justify-content: space-between; } .movies-results-toolbar__range { align-self: flex-start; } }
    @media (max-width: 767.98px) { .movies-page { padding-top: 1rem !important; } .movies-card-toolbar { justify-content: stretch; padding: .75rem 1rem; } .movies-card-toolbar .header-actions { width: 100%; justify-content: flex-start; } .movies-card-toolbar .btn-header { flex: 1 1 auto; } .movies-page .card-header-modern { align-items: flex-start; flex-direction: column; padding: 1rem; } .movies-page .header-actions { width: 100%; } .movies-page .btn-header { flex: 1 1 auto; } .movies-page .filters-container { grid-template-columns: 1fr; padding: .9rem 1rem; } .movies-page .filters-container > form:last-child { grid-column: auto; } .movies-page .table-modern { min-width: 820px; } }


    /* ===== Rediseño del listado de películas ===== */
    .movies-page .mv-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; padding: 22px 24px 16px; }
    .movies-page .mv-title { margin: 0; color: var(--hp-ink); font-size: 1.35rem; font-weight: 800; }
    .movies-page .mv-sub { margin: 2px 0 0; color: var(--hp-muted); font-size: .82rem; }
    .movies-page .mv-head .header-actions { display: flex; flex-wrap: wrap; gap: 8px; }

    .movies-page .mv-menu { min-width: 170px; padding: 6px; border: 1px solid var(--hp-border); border-radius: 12px; background: var(--hp-surface); box-shadow: 0 14px 34px rgba(15, 23, 42, .14); }
    .movies-page .mv-menu .dropdown-item { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 8px; color: var(--hp-ink); font-size: .82rem; font-weight: 600; }
    .movies-page .mv-menu .dropdown-item:hover { background: var(--hp-surface-2); }
    .movies-page .mv-menu .fa-file-excel { color: var(--hp-success); }
    .movies-page .mv-menu .fa-file-pdf { color: var(--hp-danger); }

    .movies-page .mv-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin: 0 24px 16px; }
    .movies-page .mv-stat { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 1px solid var(--hp-border); border-radius: 14px; background: var(--hp-surface); color: inherit; text-decoration: none !important; transition: border-color var(--hp-motion), transform var(--hp-motion); }
    .movies-page .mv-stat:hover { border-color: rgba(var(--hp-primary-rgb), .4); transform: translateY(-1px); }
    .movies-page .mv-stat.is-active { border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    .movies-page .mv-stat__icon { flex: 0 0 40px; width: 40px; height: 40px; display: grid; place-items: center; border-radius: 11px; }
    .movies-page .mv-stat small { display: block; color: var(--hp-muted); font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .movies-page .mv-stat strong { display: block; color: var(--hp-ink); font-size: 1.3rem; font-weight: 800; line-height: 1.15; font-variant-numeric: tabular-nums; }
    .movies-page .mv-stat--primary .mv-stat__icon { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); }
    .movies-page .mv-stat--success .mv-stat__icon { background: var(--hp-success-soft); color: var(--hp-success); }
    .movies-page .mv-stat--warning .mv-stat__icon { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .movies-page .mv-stat--info .mv-stat__icon { background: var(--hp-info-soft); color: var(--hp-info); }

    .movies-page .mv-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0 24px 16px; }
    .movies-page .mv-search { flex: 1 1 280px; display: flex; align-items: center; gap: 9px; height: 42px; margin: 0; padding: 0 12px; border: 1px solid var(--hp-border); border-radius: 10px; background: var(--hp-surface); color: var(--hp-muted); }
    .movies-page .mv-search:focus-within { border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    .movies-page .mv-search input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; color: var(--hp-ink); font-size: .84rem; }
    .movies-page .mv-select { height: 42px; padding: 0 28px 0 12px; border: 1px solid var(--hp-border); border-radius: 10px; background-color: var(--hp-surface); color: var(--hp-ink); font-size: .8rem; font-weight: 600; }
    .movies-page .mv-select:focus { outline: 0; border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    .movies-page .mv-select--sm { height: 32px; margin-left: 10px; font-size: .74rem; }
    .movies-page .mv-clear { display: inline-flex; align-items: center; gap: 6px; height: 42px; padding: 0 12px; border-radius: 10px; color: var(--hp-danger) !important; font-size: .8rem; font-weight: 700; text-decoration: none !important; }
    .movies-page .mv-clear:hover { background: var(--hp-danger-soft); }

    .movies-page .mv-alert { display: flex; align-items: flex-start; gap: 10px; margin: 0 24px 16px; padding: 12px 14px; border-radius: 12px; font-size: .84rem; font-weight: 600; }
    .movies-page .mv-alert i { margin-top: 2px; }
    .movies-page .mv-alert ul { margin: 0; padding-left: 16px; }
    .movies-page .mv-alert--ok { background: var(--hp-success-soft); color: var(--hp-success); }
    .movies-page .mv-alert--err { background: var(--hp-danger-soft); color: var(--hp-danger); }

    .movies-page .table-modern.mv-table td, .movies-page .table-modern.mv-table th { min-width: 0 !important; vertical-align: middle; text-align: left; }
    .movies-page .table-modern.mv-table th.text-right { text-align: right; }
    .movies-page .table-modern.mv-table td:last-child, .movies-page .table-modern.mv-table th:last-child { width: 1%; white-space: nowrap; }
    .movies-page .mv-table tr.is-live td:first-child { box-shadow: inset 3px 0 0 var(--hp-warning); }
    .movies-page .mv-muted { color: var(--hp-muted) !important; font-size: .78rem; }

    .movies-page .mv-movie { display: flex; align-items: center; gap: 12px; min-width: 260px; }
    .movies-page .mv-poster { position: relative; flex: 0 0 38px; width: 38px; height: 54px; display: grid; place-items: center; overflow: hidden; border-radius: 7px; background: var(--hp-surface-2); border: 1px solid var(--hp-border); color: var(--hp-muted); font-size: .8rem; }
    .movies-page .mv-poster img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .movies-page .mv-movie__copy { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
    .movies-page .mv-movie__title { color: var(--hp-ink) !important; font-size: .88rem; font-weight: 800; text-decoration: none !important; overflow-wrap: anywhere; }
    .movies-page .mv-movie__title:hover { color: var(--hp-primary) !important; }
    .movies-page .mv-movie__copy small { color: var(--hp-muted); font-size: .72rem; }
    .movies-page .mv-format { padding: 1px 6px; border-radius: 5px; background: var(--hp-surface-2); border: 1px solid var(--hp-border); color: var(--hp-ink); font-weight: 700; }
    .movies-page .mv-live { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-warning) !important; font-weight: 700; }
    .movies-page .mv-live__dot { width: 7px; height: 7px; border-radius: 50%; background: var(--hp-warning); animation: mvPulse 1.6s infinite; }
    @keyframes mvPulse { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }

    .movies-page .mv-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: .7rem; font-weight: 800; white-space: nowrap; }
    .movies-page .mv-badge--disponible { background: var(--hp-success-soft); color: var(--hp-success); }
    .movies-page .mv-badge--alquilada { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .movies-page .mv-badge--proxima_a_estrenar { background: var(--hp-info-soft); color: var(--hp-info); }

    .movies-page .mv-actions { display: flex; justify-content: flex-end; gap: 6px; min-width: 0 !important; }
    .movies-page .mv-locked { opacity: .4; cursor: not-allowed; }

    .movies-page .mv-empty { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 40px 16px; color: var(--hp-muted); text-align: center; }
    .movies-page .mv-empty i { font-size: 1.6rem; color: var(--hp-primary); opacity: .6; }
    .movies-page .mv-empty strong { color: var(--hp-ink); }

    .movies-page .mv-solo-celular { display: none; }
    .movies-page .mv-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 24px 20px; }
    .movies-page .mv-footer__info { display: flex; align-items: center; color: var(--hp-muted); font-size: .78rem; }
    .movies-page .mv-footer__info strong { color: var(--hp-ink); margin: 0 3px; }
    .movies-page .mv-footer .pagination { margin: 0; }

    @media (max-width: 991.98px) {
        .movies-page .mv-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .movies-page .mv-head { padding: 16px 14px 12px; }
        .movies-page .mv-stats, .movies-page .mv-filters, .movies-page .mv-alert { margin-left: 14px; margin-right: 14px; }
        .movies-page .mv-select { flex: 1 1 140px; }
        .movies-page .mv-footer { justify-content: center; padding: 14px; }
        .movies-page .mv-movie { min-width: 0; }
        .movies-page .mv-solo-celular { display: block; }
        .movies-page .mv-table th:nth-child(2), .movies-page .mv-table td:nth-child(2),
        .movies-page .mv-table th:nth-child(3), .movies-page .mv-table td:nth-child(3),
        .movies-page .mv-table th:nth-child(4), .movies-page .mv-table td:nth-child(4),
        .movies-page .mv-table th:nth-child(5), .movies-page .mv-table td:nth-child(5) { display: none; }
        .movies-page .table-modern.mv-table { width: 100% !important; min-width: 0 !important; }
        .movies-page .mv-table td:first-child { padding-right: 4px !important; }
        .movies-page .mv-table td:last-child { padding-left: 4px !important; padding-right: 10px !important; }
        .movies-page .mv-actions { flex-wrap: nowrap; gap: 4px; }
        .movies-page .mv-movie__title { overflow-wrap: anywhere; }
        .movies-page .mv-filters { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .movies-page .mv-search { grid-column: 1 / -1; }
        .movies-page .mv-filters .mv-select { width: 100%; min-width: 0; }
        .movies-page .mv-clear { grid-column: 1 / -1; justify-content: center; }
        .movies-page .mv-stat small { font-size: .62rem; letter-spacing: 0; }
    }
    @media (prefers-reduced-motion: reduce) { .movies-page .mv-live__dot { animation: none; } }
</style>
@stop

@section('content')
@php
    $estadoActual = request('estado_filtro', $estadoFiltro ?? '');
    $busqueda = trim((string) request('search', ''));
    // Parámetros actuales sin el estado (para que las tarjetas cambien solo ese filtro)
    $paramsSinEstado = array_filter(request()->only(['categoria_id', 'formato', 'duracion_filtro', 'search', 'entries', 'orden']));
    $paramsExportar = array_filter(request()->only(['categoria_id', 'formato', 'duracion_filtro', 'search', 'estado_filtro', 'orden']));
    $hasMovieFilters = request()->filled('categoria_id') || request()->filled('formato') || request()->filled('estado_filtro') || request()->filled('duracion_filtro') || $busqueda !== '';
    $tarjetas = [
        '' => ['label' => 'Catálogo', 'icon' => 'fa-film', 'value' => $resumen['total'], 'tone' => 'primary'],
        'disponible' => ['label' => 'Disponibles', 'icon' => 'fa-check-circle', 'value' => $resumen['disponible'], 'tone' => 'success'],
        'alquilada' => ['label' => 'En función', 'icon' => 'fa-play-circle', 'value' => $resumen['alquilada'], 'tone' => 'warning'],
        'proxima_a_estrenar' => ['label' => 'En estrenos', 'icon' => 'fa-star', 'value' => $resumen['proxima_a_estrenar'], 'tone' => 'info'],
    ];
@endphp
<div class="container-fluid pt-4 movies-page">
    <div class="card card-modern">
        <div class="mv-head">
            <div>
                <h2 class="mv-title">Películas</h2>
                <p class="mv-sub">Catálogo, disponibilidad y cartelera de estrenos.</p>
            </div>
            <div class="header-actions">
                <a href="{{ route('peliculas.estrenos') }}" class="btn-header btn-header-import" target="_blank" rel="noopener" title="Vista para clientes">
                    <i class="fas fa-star"></i> <span class="d-none d-md-inline">Estrenos</span>
                </a>
                <a href="{{ route('peliculas.estrenos-tv') }}" class="btn-header btn-header-import" target="_blank" rel="noopener" title="Pantalla para TV">
                    <i class="fas fa-tv"></i> <span class="d-none d-md-inline">TV</span>
                </a>
                @can('movies.view')
                    <div class="dropdown d-inline-block">
                        <button type="button" class="btn-header btn-header-import" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-file-export"></i> <span class="d-none d-md-inline">Exportar</span> <i class="fas fa-chevron-down ml-1" style="font-size:.65rem"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right mv-menu">
                            <a class="dropdown-item" href="{{ route('peliculas.export-excel', $paramsExportar) }}"><i class="fas fa-file-excel"></i> Excel</a>
                            <a class="dropdown-item" href="{{ route('peliculas.export-pdf', $paramsExportar) }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf"></i> PDF</a>
                        </div>
                    </div>
                @endcan
                @can('movies.create')
                    <button class="btn-header btn-header-import" data-bs-toggle="modal" data-bs-target="#importModal">
                        <i class="fas fa-file-import"></i> <span class="d-none d-md-inline">Importar</span>
                    </button>
                    <button class="btn-header btn-header-primary" data-bs-toggle="modal" data-bs-target="#addMovieModal">
                        <i class="fas fa-plus-circle"></i> Nueva película
                    </button>
                @endcan
            </div>
        </div>

        {{-- Resumen: cada tarjeta filtra por estado --}}
        @php $coloresPelicula = ['primary' => 'indigo', 'success' => 'green', 'warning' => 'orange', 'info' => 'pink']; @endphp
        <div class="cc-grid cc-grid--en-tarjeta" aria-label="Resumen del catálogo">
            @foreach ($tarjetas as $valor => $t)
                <x-kpi-color
                    :color="$coloresPelicula[$t['tone']] ?? 'teal'"
                    :icono="'fas ' . $t['icon']"
                    :etiqueta="$t['label']"
                    :valor="number_format($t['value'])"
                    :href="route('peliculas.index', $valor === '' ? $paramsSinEstado : array_merge($paramsSinEstado, ['estado_filtro' => $valor]))"
                    :enlace="$estadoActual === $valor ? 'Viendo' : 'Filtrar'"
                    :class="$estadoActual === $valor ? 'is-active' : ''" />
            @endforeach
        </div>

        {{-- Un solo formulario para todos los filtros --}}
        <form action="{{ route('peliculas.index') }}" method="GET" class="mv-filters" id="mv-filters">
            @if ($estadoActual !== '')<input type="hidden" name="estado_filtro" value="{{ $estadoActual }}">@endif
            @if (request()->filled('entries'))<input type="hidden" name="entries" value="{{ $porPagina }}">@endif
            <label class="mv-search">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" name="search" id="search" value="{{ $busqueda }}" placeholder="Buscar película por título…" aria-label="Buscar película" autocomplete="off">
            </label>
            <select name="categoria_id" class="mv-select" aria-label="Categoría" onchange="this.form.submit()">
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>{{ $categoria->nombre }}</option>
                @endforeach
            </select>
            <select name="formato" class="mv-select" aria-label="Formato" onchange="this.form.submit()">
                <option value="">Todos los formatos</option>
                @foreach ($formatos as $formato)
                    <option value="{{ $formato }}" @selected(request('formato') === $formato)>{{ $formato }}</option>
                @endforeach
            </select>
            <select name="duracion_filtro" class="mv-select" aria-label="Duración" onchange="this.form.submit()">
                <option value="">Toda duración</option>
                <option value="corta" @selected(request('duracion_filtro') === 'corta')>Corta (&lt; 90 min)</option>
                <option value="media" @selected(request('duracion_filtro') === 'media')>Media (90–120 min)</option>
                <option value="larga" @selected(request('duracion_filtro') === 'larga')>Larga (&gt; 120 min)</option>
            </select>
            <select name="orden" class="mv-select" aria-label="Ordenar" onchange="this.form.submit()">
                <option value="">Más recientes</option>
                <option value="titulo" @selected($orden === 'titulo')>Título A-Z</option>
                <option value="populares" @selected($orden === 'populares')>Más alquiladas</option>
            </select>
            @if ($hasMovieFilters)
                <a href="{{ route('peliculas.index') }}" class="mv-clear" title="Quitar filtros"><i class="fas fa-times"></i> Limpiar</a>
            @endif
        </form>

        <div class="card-body p-0">
            @if (session('success'))
                <div class="mv-alert mv-alert--ok" role="status"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mv-alert mv-alert--err" role="alert"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="mv-alert mv-alert--err" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-modern mv-table">
                    <thead>
                        <tr>
                            <th>Película</th>
                            <th>Duración</th>
                            <th>Categoría</th>
                            <th>Alquileres</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($peliculas as $pelicula)
                            @php
                                $activo = $pelicula->alquilerActivo;
                                $estadoOp = $pelicula->estado_operativo;
                                $duracion = (int) $pelicula->duracion;
                                $textoDuracion = $duracion ? trim((intdiv($duracion, 60) ? intdiv($duracion, 60) . ' h ' : '') . ($duracion % 60 ? ($duracion % 60) . ' min' : '')) : '—';
                            @endphp
                            <tr class="{{ $activo ? 'is-live' : '' }}">
                                <td>
                                    <div class="mv-movie">
                                        <span class="mv-poster">
                                            @if ($pelicula->imagen_estreno)
                                                <img src="{{ $pelicula->imagen_estreno_url }}" alt="" loading="lazy" onerror="this.remove()">
                                            @endif
                                            <i class="fas fa-film"></i>
                                        </span>
                                        <div class="mv-movie__copy">
                                            <a href="{{ route('peliculas.show', $pelicula) }}" class="mv-movie__title">{{ $pelicula->titulo }}</a>
                                            <small>#{{ $pelicula->id }}@if ($pelicula->formato) · <span class="mv-format">{{ $pelicula->formato }}</span>@endif</small>
                                            <small class="mv-solo-celular">{{ $textoDuracion }} · {{ $pelicula->categoria?->nombre ?? 'Sin categoría' }}</small>
                                            <small class="mv-solo-celular">{{ $estadoOp === 'alquilada' ? 'En función' : $pelicula->estado_operativo_label }} · {{ $pelicula->alquileres_count === 1 ? '1 alquiler' : $pelicula->alquileres_count . ' alquileres' }}</small>
                                            @if ($activo)
                                                <small class="mv-live">
                                                    <span class="mv-live__dot"></span>
                                                    Sala {{ $activo->sala?->nombre ?? '—' }}
                                                    · {{ $activo->clienteRegistro?->nombre_completo ?: ($activo->clienteRegistro?->nombre ?: $activo->cliente) }}
                                                </small>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="mv-muted">{{ $textoDuracion }}</td>
                                <td>{{ $pelicula->categoria?->nombre ?? 'Sin categoría' }}</td>
                                <td class="mv-muted">{{ $pelicula->alquileres_count === 1 ? '1 vez' : $pelicula->alquileres_count . ' veces' }}</td>
                                <td>
                                    <span class="mv-badge mv-badge--{{ $estadoOp }}">
                                        <i class="fas {{ $estadoOp === 'alquilada' ? 'fa-play' : ($estadoOp === 'proxima_a_estrenar' ? 'fa-star' : 'fa-check') }}"></i>
                                        {{ $estadoOp === 'alquilada' ? 'En función' : $pelicula->estado_operativo_label }}
                                    </span>
                                    @if ($pelicula->mostrar_en_estrenos)
                                        <small class="mv-muted d-block mt-1" title="{{ $pelicula->imagen_estreno ? '' : 'Sin póster: no aparece en la pantalla de estrenos' }}">
                                            En cartelera{{ $pelicula->orden_estreno ? ' · #' . $pelicula->orden_estreno : '' }}
                                            @unless ($pelicula->imagen_estreno)<i class="fas fa-exclamation-triangle text-warning ml-1"></i>@endunless
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <div class="actions-cell mv-actions">
                                        <a href="{{ route('peliculas.show', $pelicula) }}" class="btn-action-vivid btn-view-vivid" title="Ver detalles" aria-label="Ver detalles de {{ $pelicula->titulo }}">
                                            <i class="fas fa-eye" aria-hidden="true"></i>
                                        </a>
                                        @can('movies.edit')
                                            <a href="{{ route('peliculas.edit', $pelicula) }}" class="btn-action-vivid btn-edit-vivid" title="Editar" aria-label="Editar {{ $pelicula->titulo }}">
                                                <i class="fas fa-edit" aria-hidden="true"></i>
                                            </a>
                                        @endcan
                                        @can('movies.delete')
                                            @if (($pelicula->alquileres_count ?? 0) > 0)
                                                <button type="button" disabled class="btn-action-vivid btn-delete-vivid mv-locked"
                                                        title="No se puede eliminar: tiene {{ $pelicula->alquileres_count }} servicio(s) registrados"
                                                        aria-label="Eliminar {{ $pelicula->titulo }} no disponible: tiene historial">
                                                    <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                                </button>
                                            @else
                                                <button type="button" class="btn-action-vivid btn-delete-vivid btnEliminar"
                                                        data-id="{{ $pelicula->id }}" data-name="{{ $pelicula->titulo }}"
                                                        title="Eliminar" aria-label="Eliminar {{ $pelicula->titulo }}">
                                                    <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="mv-empty">
                                        <i class="fas fa-film"></i>
                                        <strong>{{ $busqueda !== '' ? 'Ninguna película coincide con "' . $busqueda . '"' : 'No hay películas con estos filtros' }}</strong>
                                        @if ($hasMovieFilters)
                                            <a href="{{ route('peliculas.index') }}">Quitar filtros</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($peliculas->total() > 0)
                <div class="mv-footer">
                    <div class="mv-footer__info">
                        Mostrando <strong>{{ $peliculas->firstItem() }}–{{ $peliculas->lastItem() }}</strong> de <strong>{{ $peliculas->total() }}</strong>
                        <select class="mv-select mv-select--sm" aria-label="Películas por página"
                                onchange="const u=new URL(location.href);u.searchParams.set('entries',this.value);u.searchParams.delete('page');location.href=u">
                            @foreach ([10, 25, 50, 100] as $n)
                                <option value="{{ $n }}" @selected($porPagina === $n)>{{ $n }} por página</option>
                            @endforeach
                        </select>
                    </div>
                    {{ $peliculas->onEachSide(1)->links('pagination::bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
</div>

<div class="modal fade movie-create-modal" id="addMovieModal" tabindex="-1" aria-labelledby="addMovieModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header movie-modal-header">
                <div class="movie-modal-heading">
                    <div class="movie-modal-icon" aria-hidden="true">
                        <i class="fas fa-film"></i>
                    </div>
                    <div>
                        <h5 class="modal-title" id="addMovieModalTitle">Agregar Nueva Película</h5>
                        <p class="movie-modal-subtitle">Completa los datos principales para añadirla al catálogo.</p>
                    </div>
                </div>
                <button type="button" class="btn-close movie-modal-close" data-bs-dismiss="modal" aria-label="Cerrar formulario"></button>
            </div>
            
            <div class="modal-body">
                <form action="{{ route('peliculas.store') }}" method="POST" enctype="multipart/form-data" class="needs-validation movie-create-form" novalidate>
                    @csrf
                    
                    <div class="row g-4">
                        <div class="col-12">
                            <label for="titulo" class="form-label">Título de la Película <span class="text-danger">*</span></label>
                            <input type="text" name="titulo" id="titulo" value="{{ old('titulo') }}" class="form-control" placeholder="Ej: El Padrino" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Duración <span class="text-danger">*</span></label>
                            <div class="duration-group">
                                <input type="number" name="horas" id="horas" value="{{ old('horas') }}" class="form-control" placeholder="Horas" min="0" required>
                                <span class="duration-unit" aria-hidden="true">h</span>
                                <input type="number" name="minutos" id="minutos" value="{{ old('minutos') }}" class="form-control" placeholder="Min" min="0" max="59" required>
                                <span class="duration-unit" aria-hidden="true">min</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="formato" class="form-label">Formato <span class="text-danger">*</span></label>
                            <select name="formato" id="formato" class="form-select" required>
                                <option value="" @selected(! old('formato')) disabled>Seleccionar...</option>
                                @foreach (['BLU-RAY', 'DVD', '4K UHD'] as $opcionFormato)
                                    <option value="{{ $opcionFormato }}" @selected(old('formato') === $opcionFormato)>{{ $opcionFormato }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="categoria_id" class="form-label">Categoría <span class="text-danger">*</span></label>
                            <select name="categoria_id" id="categoria_id" class="form-select" required>
                                <option value="" @selected(! old('categoria_id')) disabled>Selecciona una categoría</option>
                                @foreach($categorias as $categoria)
                                    <option value="{{ $categoria->id }}" @selected((string) old('categoria_id') === (string) $categoria->id)>{{ $categoria->nombre }}</option>
                                @endforeach
                            </select>
                        </div>


                        <div class="col-12">
                            <div class="estreno-toggle-row">
                                <div class="form-check form-switch">
                                    <input class="form-check-input estreno-toggle" type="checkbox" role="switch" id="mostrar_en_estrenos" name="mostrar_en_estrenos" value="1" aria-controls="estrenoFields" aria-expanded="false">
                                </div>
                                <div class="estreno-toggle-copy">
                                    <label class="form-check-label" for="mostrar_en_estrenos">Mostrar en la vitrina de estrenos</label>
                                    <small>Activa esta opción para mostrar la película a clientes y en la pantalla TV.</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 estreno-fields d-none" id="estrenoFields" aria-hidden="true">
                            <div class="row g-4 align-items-start mt-1 rounded-3 p-3" style="background:#f8fbff;border:1px dashed #cfd8e3;">
                                <div class="col-12 estreno-fields__heading"><i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i> Configura la información del estreno</div>
                                <div class="col-12 estreno-fields__hint">Añade un póster para que la película se vea correctamente en la vitrina y en la pantalla TV.</div>
                                <div class="col-md-7">
                                    <label for="imagen_estreno" class="form-label">Póster / imagen de estreno <span class="text-danger">*</span></label>
                                    <input type="file" name="imagen_estreno" id="imagen_estreno" class="form-control" accept="image/png,image/jpeg,image/jpg,image/webp">
                                    <small class="text-muted">Ideal en formato vertical para que se vea mejor en la galería.</small>
                                </div>

                                <div class="col-md-5">
                                    <label for="orden_estreno" class="form-label">Orden de aparición</label>
                                    <input type="number" min="1" max="999" name="orden_estreno" id="orden_estreno" class="form-control" placeholder="1">
                                    <small class="text-muted">Menor número = aparece primero.</small>
                                </div>

                                <div class="col-12">
                                    <label for="imagen_estreno_url" class="form-label">O pegar enlace</label>
                                    <input type="url" name="imagen_estreno_url" id="imagen_estreno_url" class="form-control" placeholder="https://...">
                                    <small class="text-muted">Acepta el enlace directo de una imagen o una página de donde se pueda extraer el póster.</small>

                                    <div class="poster-search-row">
                                        <button type="button" class="btn btn-outline-primary btn-sm" id="buscarPosterBtn">
                                            <i class="fas fa-search me-1"></i> Buscar póster
                                        </button>
                                        <small class="poster-search-note">Busca por el título y elige una sugerencia.</small>
                                    </div>

                                    <div id="posterSearchFeedback" class="small text-muted mt-2 d-none"></div>
                                    <div id="posterSuggestions" class="row mt-3 d-none"></div>
                                </div>

                                <div class="col-12">
                                    <div id="estrenoDropZone" class="estreno-preview-zone d-flex align-items-center justify-content-center flex-column text-center" tabindex="0" aria-label="Zona de vista previa del póster">
                                        <img src="" alt="Vista previa del póster de estreno" id="estrenoPreview" class="d-none">
                                        <div id="estrenoPreviewEmpty" class="estreno-preview-empty text-center p-3">
                                            <i class="fas fa-image fa-2x mb-2"></i>
                                            <div class="fw-bold">Vista previa del póster</div>
                                            <div class="small mt-2">Arrastra una imagen, pégala con Ctrl+V o selecciona una sugerencia.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                
                    <div class="modal-actions">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 p-2 rounded-circle me-3 text-success">
                        <i class="fas fa-file-excel fs-4"></i>
                    </div>
                    <h5 class="modal-title">Importar Películas</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <div class="alert alert-light border d-flex align-items-start mb-4" role="alert" style="border-radius: 15px;">
                    <div class="me-3 mt-1 text-success">
                        <i class="fas fa-info-circle fs-4"></i>
                    </div>
                    <div>
                        <strong class="text-dark">Formato requerido:</strong>
                        <p class="mb-2 text-muted small">
                            El archivo debe tener estas columnas:
                            <code style="color: #e74a3b;">Título, Duración (minutos), Formato, Categoría</code>.
                            Las que ya existen o tengan datos incompletos no se importan, y te avisamos cuáles fueron.
                        </p>
                        <a href="{{ asset('plantillas/plantilla_peliculas.xlsx') }}" class="text-decoration-none fw-bold text-success">
                            <i class="fas fa-download me-1"></i> Descargar plantilla de ejemplo
                        </a>
                    </div>
                </div>
                
                <form action="{{ route('peliculas.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="mb-4 text-center p-5 rounded-3 bg-light position-relative" 
                         style="border: 2px dashed #cbd5e0; transition: all 0.3s ease;">
                        
                        <div class="mb-3">
                            <i class="fas fa-cloud-upload-alt fs-1 text-muted"></i>
                        </div>
                        
                        <h6 class="fw-bold text-dark">Sube tu archivo Excel aquí</h6>
                        <p class="text-muted small mb-4">Formatos aceptados: .xlsx y .csv</p>
                        
                        <label for="file" class="btn btn-outline-success rounded-pill px-4 py-2 fw-bold shadow-sm" style="cursor: pointer;">
                            <i class="fas fa-folder-open me-2"></i> Seleccionar Archivo
                        </label>
                        <input type="file" id="file" name="file" class="d-none" required accept=".xlsx,.csv" 
                               onchange="mostrarNombreArchivo(this)">
                        
                        <p id="fileName" class="mt-3 mb-0 text-muted fst-italic small">Ningún archivo seleccionado</p>
                    </div>
                    
                    <div class="d-flex justify-content-end border-top pt-4">
                        <button type="button" class="btn btn-light me-2" data-bs-dismiss="modal" 
                                style="border-radius: 50px; padding: 10px 25px; font-weight: 600;">
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-success shadow" 
                                style="border-radius: 50px; padding: 10px 30px; font-weight: 600; background-color: #1cc88a; border: none;">
                            <i class="fas fa-upload me-2"></i> Importar Datos
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEliminar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirmar eliminación</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center p-4">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <p>Escribe el código de administrador para eliminar:</p>
                <h5 id="peliculaNombre" class="font-weight-bold mb-3"></h5>
                <input type="password" id="codigo_admin" class="form-control text-center rounded-pill" placeholder="Código admin" autocomplete="off">
                <p id="mensajeError" class="text-danger mt-2 font-weight-bold"></p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="confirmarEliminar" class="btn btn-danger px-4 rounded-pill">Si, eliminar</button>
            </div>
        </div>
    </div>
</div>
@stop

@section('footer')
    <div class="text-center text-muted">
        <small>Sistema de Gestión de Películas © {{ date('Y') }}</small>
    </div>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const CSRF_TOKEN = '{{ csrf_token() }}';
    let peliculaEliminarId = null;
    let modalEliminar = null;

    // Función para mostrar nombre de archivo en modal Importar
    function mostrarNombreArchivo(input) {
        const fileNameElement = document.getElementById('fileName');
        if (input.files && input.files[0]) {
            fileNameElement.innerHTML = `<i class="fas fa-check-circle text-success me-1"></i> <strong>${input.files[0].name}</strong>`;
            fileNameElement.classList.remove('text-muted', 'fst-italic');
            fileNameElement.classList.add('text-dark');
        } else {
            fileNameElement.textContent = 'Ningún archivo seleccionado';
            fileNameElement.classList.add('text-muted', 'fst-italic');
        }
    }

    const initPeliculasIndex = function () {
        modalEliminar = new bootstrap.Modal(document.getElementById('modalEliminar'));
        const estrenoToggle = document.getElementById('mostrar_en_estrenos');
        const estrenoFields = document.querySelector('.estreno-fields');
        const horasInput = document.getElementById('horas');
        const minutosInput = document.getElementById('minutos');
        const estrenoInput = document.getElementById('imagen_estreno');
        const estrenoUrlInput = document.getElementById('imagen_estreno_url');
        const estrenoPreview = document.getElementById('estrenoPreview');
        const estrenoPreviewEmpty = document.getElementById('estrenoPreviewEmpty');
        const estrenoDropZone = document.getElementById('estrenoDropZone');
        const ordenEstrenoInput = document.getElementById('orden_estreno');
        const tituloInput = document.getElementById('titulo');
        const buscarPosterBtn = document.getElementById('buscarPosterBtn');
        const posterSearchFeedback = document.getElementById('posterSearchFeedback');
        const posterSuggestions = document.getElementById('posterSuggestions');
        const posterSearchUrl = @json(route('peliculas.poster-suggestions'));
        const posterDetailsUrl = @json(route('peliculas.poster-details'));

        const syncEstrenoFields = () => {
            if (!estrenoToggle || !estrenoFields) {
                return;
            }

            const isEnabled = estrenoToggle.checked;
            estrenoFields.classList.toggle('d-none', !isEnabled);
            estrenoFields.setAttribute('aria-hidden', String(!isEnabled));
            estrenoToggle.setAttribute('aria-expanded', String(isEnabled));
        };

        const showEstrenoPreviewFromSrc = (src) => {
            if (!estrenoPreview || !estrenoPreviewEmpty) {
                return;
            }

            if (!src) {
                estrenoPreview.classList.add('d-none');
                estrenoPreview.removeAttribute('src');
                estrenoPreviewEmpty.classList.remove('d-none');
                estrenoDropZone?.classList.remove('has-preview');
                return;
            }

            estrenoPreview.src = src;
            estrenoPreview.classList.remove('d-none');
            estrenoPreviewEmpty.classList.add('d-none');
            estrenoDropZone?.classList.add('has-preview');
        };

        const syncEstrenoPreview = (file) => {
            if (!estrenoPreview || !estrenoPreviewEmpty) {
                return;
            }

            if (!file) {
                showEstrenoPreviewFromSrc(null);
                return;
            }

            const reader = new FileReader();
            reader.onload = (event) => {
                showEstrenoPreviewFromSrc(event.target.result);
            };
            reader.readAsDataURL(file);
        };

        const setEstrenoFileToInput = (file) => {
            if (!(file instanceof File) || !file.type.startsWith('image/')) {
                return false;
            }

            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            estrenoInput.files = dataTransfer.files;
            if (estrenoUrlInput) {
                estrenoUrlInput.value = '';
            }
            if (estrenoToggle) {
                estrenoToggle.checked = true;
                syncEstrenoFields();
            }
            syncEstrenoPreview(file);
            return true;
        };

        const extractEstrenoUrlFromHtml = (html) => {
            const match = html.match(/<img[^>]+src=["']([^"']+)["']/i);
            return match ? match[1] : '';
        };

        const setEstrenoUrlPreview = (url) => {
            const cleanUrl = (url || '').trim();
            if (!cleanUrl) {
                return false;
            }

            if (estrenoInput) {
                estrenoInput.value = '';
            }
            if (estrenoUrlInput) {
                estrenoUrlInput.value = cleanUrl;
            }
            if (estrenoToggle) {
                estrenoToggle.checked = true;
                syncEstrenoFields();
            }
            showEstrenoPreviewFromSrc(cleanUrl);
            return true;
        };

        const highlightEstrenoDropZone = (active) => {
            if (!estrenoDropZone) {
                return;
            }

            estrenoDropZone.classList.toggle('border-success', active);
            estrenoDropZone.classList.toggle('bg-light', !active);
        };

        const setPosterSearchFeedback = (message, tone = 'muted') => {
            if (!posterSearchFeedback) {
                return;
            }

            posterSearchFeedback.textContent = message;
            posterSearchFeedback.className = `small mt-2 text-${tone}`;
            posterSearchFeedback.classList.toggle('d-none', !message);
        };

        const clearPosterSuggestions = () => {
            if (!posterSuggestions) {
                return;
            }

            posterSuggestions.innerHTML = '';
            posterSuggestions.classList.add('d-none');
        };

        const escapeHtml = (valor) => String(valor ?? '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

        const renderPosterSuggestions = (items) => {
            if (!posterSuggestions) {
                return;
            }

            if (!items.length) {
                clearPosterSuggestions();
                setPosterSearchFeedback('No encontré pósteres para ese título. Intenta con un nombre más corto o más preciso.', 'warning');
                return;
            }

            posterSuggestions.innerHTML = items.map((item) => `
                        <div>
                    <button
                        type="button"
                                class="btn poster-suggestion-card"
                        data-image="${escapeHtml(item.image)}"
                        data-tmdb-id="${escapeHtml(item.tmdb_id || '')}"
                    >
                                <img src="${escapeHtml(item.thumbnail || item.image)}" alt="Póster sugerido: ${escapeHtml(item.title)}" loading="lazy">
                                <span class="poster-suggestion-card__title">${escapeHtml(item.title)}</span>
                                <span class="poster-suggestion-card__meta">${escapeHtml(item.subtitle || 'Poster sugerido')}</span>
                                <span class="poster-suggestion-card__source">Fuente: ${escapeHtml(item.source || 'Web')}</span>
                    </button>
                </div>
            `).join('');
            posterSuggestions.classList.remove('d-none');
            setPosterSearchFeedback(`${items.length} poster${items.length === 1 ? '' : 'es'} encontrado${items.length === 1 ? '' : 's'}. Elige uno para cargarlo.`, 'success');

            posterSuggestions.querySelectorAll('.poster-suggestion-card').forEach((button) => {
                button.addEventListener('click', function () {
                    const selectedImage = this.dataset.image || '';
                    const selectedTmdbId = this.dataset.tmdbId || '';
                    setEstrenoUrlPreview(selectedImage);
                    setPosterSearchFeedback('Póster seleccionado. Consultando duración...', 'muted');

                    loadPosterRuntime(selectedTmdbId).then((runtimeLoaded) => {
                        setPosterSearchFeedback(
                            runtimeLoaded
                                ? `Póster seleccionado. Duración autocompletada: ${horasInput.value} h ${minutosInput.value} min.`
                                : 'Póster seleccionado. La duración no está disponible; puedes ingresarla manualmente.',
                            runtimeLoaded ? 'success' : 'warning'
                        );
                    });
                });
            });
        };

        const loadPosterRuntime = async (tmdbId) => {
            if (!tmdbId || !horasInput || !minutosInput) {
                return false;
            }

            try {
                const response = await fetch(`${posterDetailsUrl}?tmdb_id=${encodeURIComponent(tmdbId)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await response.json();

                if (!response.ok || !payload.success) {
                    throw new Error(payload.message || 'No se pudo consultar la duración.');
                }

                const runtime = Number(payload.data?.runtime || 0);
                if (!runtime) {
                    return false;
                }

                horasInput.value = Math.floor(runtime / 60);
                minutosInput.value = runtime % 60;
                return true;
            } catch (error) {
                console.warn('No se pudo autocompletar la duración desde TMDb.', error);
                return false;
            }
        };

        const searchPosters = async () => {
            const query = tituloInput?.value?.trim() || '';
            if (!query) {
                clearPosterSuggestions();
                setPosterSearchFeedback('Primero escribe el título de la película.', 'warning');
                tituloInput?.focus();
                return;
            }

            buscarPosterBtn.disabled = true;
            clearPosterSuggestions();
            setPosterSearchFeedback(`Buscando posters en TMDb para "${query}"...`, 'muted');

            try {
                const response = await fetch(`${posterSearchUrl}?q=${encodeURIComponent(query)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                const payload = await response.json();
                if (!response.ok) {
                    throw new Error(payload.message || 'No se pudieron obtener sugerencias.');
                }

                renderPosterSuggestions(payload.data || []);
            } catch (error) {
                clearPosterSuggestions();
                setPosterSearchFeedback(error.message || 'No se pudieron cargar sugerencias en este momento.', 'danger');
            } finally {
                buscarPosterBtn.disabled = false;
            }
        };

        syncEstrenoFields();
        estrenoToggle?.addEventListener('change', syncEstrenoFields);
        estrenoInput?.addEventListener('change', function () {
            syncEstrenoPreview(this.files?.[0] || null);
        });
        estrenoUrlInput?.addEventListener('input', function () {
            const value = this.value.trim();
            if (!value || (!/\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i.test(value) && !value.startsWith('data:image/'))) {
                if (!estrenoInput?.files?.length) {
                    syncEstrenoPreview(null);
                }
                return;
            }

            showEstrenoPreviewFromSrc(value);
        });

        ['dragenter', 'dragover'].forEach((eventName) => {
            estrenoDropZone?.addEventListener(eventName, function (event) {
                event.preventDefault();
                highlightEstrenoDropZone(true);
            });
        });

        ['dragleave', 'dragend', 'drop'].forEach((eventName) => {
            estrenoDropZone?.addEventListener(eventName, function (event) {
                event.preventDefault();
                highlightEstrenoDropZone(false);
            });
        });

        estrenoDropZone?.addEventListener('drop', function (event) {
            const files = Array.from(event.dataTransfer?.files || []);
            const imageFile = files.find((file) => file.type.startsWith('image/'));
            if (imageFile && setEstrenoFileToInput(imageFile)) {
                return;
            }

            const html = event.dataTransfer?.getData('text/html') || '';
            const uri = event.dataTransfer?.getData('text/uri-list') || event.dataTransfer?.getData('text/plain') || extractEstrenoUrlFromHtml(html);
            setEstrenoUrlPreview(uri);
        });

        estrenoDropZone?.addEventListener('paste', function (event) {
            const items = Array.from(event.clipboardData?.items || []);
            const imageItem = items.find((item) => item.type.startsWith('image/'));
            const imageFile = imageItem?.getAsFile();

            if (imageFile && setEstrenoFileToInput(imageFile)) {
                event.preventDefault();
                return;
            }

            const pastedText = event.clipboardData?.getData('text/plain') || '';
            if (pastedText) {
                event.preventDefault();
                setEstrenoUrlPreview(pastedText);
            }
        });

        buscarPosterBtn?.addEventListener('click', searchPosters);

        tituloInput?.addEventListener('input', function () {
            setPosterSearchFeedback('', 'muted');
            clearPosterSuggestions();
        });

        // Si el servidor rechazó el formulario, vuelve abierto y con lo escrito
        const volverConErrores = {{ $errors->hasAny(['titulo', 'horas', 'minutos', 'formato', 'categoria_id', 'imagen_estreno', 'imagen_estreno_url']) ? 'true' : 'false' }};
        let conservarFormulario = volverConErrores;

        $('#addMovieModal')
            .off('show.bs.modal.peliculasCategorias')
            .on('show.bs.modal.peliculasCategorias', function () {
                if (conservarFormulario) {
                    conservarFormulario = false;
                    return;
                }

                if (estrenoToggle) {
                    estrenoToggle.checked = false;
                }

                if (estrenoInput) {
                    estrenoInput.value = '';
                }

                if (ordenEstrenoInput) {
                    ordenEstrenoInput.value = '';
                }

                if (estrenoUrlInput) {
                    estrenoUrlInput.value = '';
                }

                syncEstrenoFields();
                syncEstrenoPreview(null);
                highlightEstrenoDropZone(false);
                clearPosterSuggestions();
                setPosterSearchFeedback('', 'muted');
            });

        $(document)
            .off('submit.peliculasDelete', '.delete-form')
            .on('submit.peliculasDelete', '.delete-form', function(e) {
                e.preventDefault();
                const form = this;
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "¡No podrás revertir esta acción!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e74a3b',
                    cancelButtonColor: '#858796',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            })
            .off('click.peliculasDelete', '.btnEliminar')
            .on('click.peliculasDelete', '.btnEliminar', function(e) {
                e.preventDefault();
                peliculaEliminarId = $(this).data('id');
                $('#peliculaNombre').text($(this).data('name') || '');
                $('#codigo_admin').val('');
                $('#mensajeError').text('');
                modalEliminar.show();
            });

        $('#confirmarEliminar')
            .off('click.peliculasDelete')
            .on('click.peliculasDelete', async function() {
                const codigo = $('#codigo_admin').val().trim();
                if (!codigo) {
                    $('#mensajeError').text('Ingresa el código.');
                    return;
                }

                try {
                    const res = await fetch(`/peliculas/${peliculaEliminarId}/eliminar`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ codigo_admin: codigo })
                    });

                    const data = await res.json();
                    if (!res.ok) {
                        $('#mensajeError').text(data.error || 'Error al eliminar.');
                        return;
                    }

                    modalEliminar.hide();
                    Swal.fire('Eliminado', data.success, 'success').then(() => location.reload());
                } catch (err) {
                    $('#mensajeError').text('No se pudo conectar. Inténtalo de nuevo.');
                }
            });

        if (volverConErrores) {
            new bootstrap.Modal(document.getElementById('addMovieModal')).show();
        }

        // Enter confirma la eliminación, como el botón
        $('#codigo_admin').off('keydown.peliculasDelete').on('keydown.peliculasDelete', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                $('#confirmarEliminar').trigger('click');
            }
        });

        // Fallback independiente para que el bloque de estreno se abra incluso
        // si la página se inicializa después de una navegación parcial.
        document.addEventListener('change', function (event) {
            if (event.target?.id !== 'mostrar_en_estrenos') {
                return;
            }

            const fields = document.getElementById('estrenoFields');
            if (!fields) {
                return;
            }

            const isEnabled = event.target.checked;
            fields.classList.toggle('d-none', !isEnabled);
            fields.setAttribute('aria-hidden', String(!isEnabled));
            event.target.setAttribute('aria-expanded', String(isEnabled));
        });
    };

    if (window.CodexLivePage && typeof window.CodexLivePage.register === 'function') {
        window.CodexLivePage.register('peliculas-index', initPeliculasIndex);
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPeliculasIndex, { once: true });
    } else {
        initPeliculasIndex();
    }
</script>
@stop

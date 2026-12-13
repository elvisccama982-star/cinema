@extends('layouts.admin')

@section('title', 'Gestión de Productos')

@section('css')
{{-- Animate.css y Fuentes --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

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
        --dark-vivid: #5a5c69;
        --kardex-vivid: #7c3aed;
        --stock-vivid: #0f766e;
    }

    body {
        background-color: var(--bg-light);
        font-family: 'Nunito', sans-serif;
    }

    /* --- Estilo Tarjeta Principal y Stats --- */
    .card-modern {
        border: none;
        border-radius: 20px;
        box-shadow: 0 0 35px rgba(0, 0, 0, 0.03);
        background: white;
        margin-bottom: 25px;
        transition: transform 0.2s;
    }

    /* Estilos específicos para las tarjetas de resumen (KPIs) */
    .card-stat {
        color: white;
        overflow: hidden;
        position: relative;
    }
    .card-stat:hover { transform: translateY(-5px); }
    .card-stat .card-body { padding: 20px 25px; }
    .card-stat h3 { font-weight: 800; font-size: 2.2rem; margin-bottom: 0; }
    .card-stat h6 { font-weight: 700; text-transform: uppercase; letter-spacing: 1px; font-size: 0.75rem; opacity: 0.9; }
    .card-stat .icon-bg { position: absolute; right: 15px; bottom: 15px; font-size: 3rem; opacity: 0.2; transform: rotate(-15deg); }

    .bg-gradient-primary-vivid { background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); }
    .bg-gradient-success-vivid { background: linear-gradient(135deg, #1cc88a 0%, #2dce89 100%); }
    .bg-gradient-warning-vivid { background: linear-gradient(135deg, #f6c23e 0%, #dda20a 100%); }
    .bg-gradient-danger-vivid { background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%); }

    /* --- Cabecera Moderna --- */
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

    .page-title { font-size: 1.5rem; font-weight: 700; color: var(--text-dark); margin: 0; }
    .page-subtitle { font-size: 0.9rem; color: var(--text-muted); margin-top: 5px; }

    /* --- Botones --- */
    .btn-header {
        border-radius: 50px;
        padding: 8px 25px;
        font-weight: 700;
        font-size: 0.85rem;
        border: none;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        text-decoration: none;
    }

    .btn-header-primary { background: var(--primary-color); color: white; }
    .btn-header-primary:hover { background: #2e59d9; color: white; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(78, 115, 223, 0.3); }

    .btn-header-outline { background: white; border: 1px solid var(--hp-border); color: var(--text-dark); }
    .btn-header-outline:hover { background: var(--hp-surface-2); color: var(--primary-color); transform: translateY(-2px); }

    /* --- Barra de Filtros --- */
    .filters-container {
        padding: 15px 30px;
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
        padding: 6px 20px;
        transition: all 0.2s;
        flex-grow: 1;
    }
    
    .filter-input-group:focus-within {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
    }
    .filter-input-group select, .filter-input-group input {
        border: none; outline: none; background: transparent; color: var(--text-dark); font-size: 0.9rem; width: 100%;
    }
    .filter-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-right: 10px; white-space: nowrap; }

    /* --- Tabla Minimalista --- */
    .table-modern { width: 100%; margin-bottom: 0; }
    .table-modern thead th {
        background-color: white;
        color: var(--text-muted);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 700;
        border-bottom: 2px solid var(--hp-border);
        padding: 15px 15px;
        border-top: none;
        vertical-align: middle;
    }
    .table-modern tbody td {
        padding: 12px 15px;
        vertical-align: middle;
        color: var(--text-dark);
        border-bottom: 1px solid #f8f9fc;
        font-size: 0.9rem;
    }
    .table-modern tbody tr:hover { background-color: #fcfcfd; }

    /* --- Componentes Visuales --- */
    .product-img-container {
        width: 45px; height: 45px;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        display: flex; align-items: center; justify-content: center;
        background: #f4f3ff;
    }
    .product-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .1);
    }
    .product-img-fallback {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #6d5dfc;
        font-size: 1rem;
    }
    
    .progress-thin { height: 6px; border-radius: 10px; background-color: #e9ecef; margin-top: 5px; }
    
    .badge-modern {
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-flex; align-items: center; gap: 5px;
    }
   /* --- Badges Sólidos y Vibrantes --- */
    .badge-modern {
        padding: 6px 15px;       /* Un poco más grande para mejor lectura */
        border-radius: 30px;     /* Bordes totalmente redondos */
        font-size: 0.75rem;
        font-weight: 700;        /* Letra gruesa */
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-flex; 
        align-items: center; 
        gap: 6px;
        color: white !important; /* Texto blanco para todos */
        border: none;
    }

    /* STOCK OK - El verde que pediste (#2dce89) */
    .badge-success-soft { 
        background-color: #2dce89; 
        box-shadow: 0 4px 10px rgba(45, 206, 137, 0.4); /* Sombra difusa verde */
    }

    /* STOCK BAJO - Amarillo/Naranja vibrante para igualar el tono */
    .badge-warning-soft { 
        background-color: #fb8c00; /* Naranja/Amarillo fuerte para que se lea bien el texto blanco */
        box-shadow: 0 4px 10px rgba(251, 140, 0, 0.4);  /* Sombra difusa amarilla */
    }

    /* AGOTADO - Rojo vibrante */
    .badge-danger-soft { 
        background-color: #f5365c; 
        box-shadow: 0 4px 10px rgba(245, 54, 92, 0.4); /* Sombra difusa roja */
    }

    .badge-secondary-soft {
        background-color: #eef2ff;
        color: #4338ca !important;
        border: 1px solid #c7d2fe;
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        line-height: 1;
        min-height: 30px;
    }

    /* --- Botones de Acción Vivid --- */
    .actions-cell { display: flex; gap: 8px; justify-content: flex-end; }
    .btn-action-vivid {
        width: 32px; height: 32px;
        border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        border: none; color: white !important;
        transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        cursor: pointer; font-size: 0.8rem;
    }
    .btn-action-vivid:hover { transform: translateY(-3px) scale(1.1); }
    
    .btn-view { background-color: var(--info-vivid); box-shadow: 0 4px 10px rgba(54, 185, 204, 0.3); }
    .btn-edit { background-color: var(--warning-vivid); box-shadow: 0 4px 10px rgba(246, 194, 62, 0.3); }
    .btn-delete { background-color: var(--danger-vivid); box-shadow: 0 4px 10px rgba(231, 74, 59, 0.3); }
    .btn-kardex { background-color: var(--kardex-vivid); box-shadow: 0 4px 10px rgba(124, 58, 237, 0.3); }
    .btn-stock { background-color: var(--stock-vivid); box-shadow: 0 4px 10px rgba(15, 118, 110, 0.3); }

    .stock-preview-card {
        border-radius: 14px;
        background: linear-gradient(135deg, var(--hp-info-soft) 0%, var(--hp-surface-2) 100%);
        border: 1px solid #dbeafe;
        padding: 16px;
    }

    .stock-preview-value {
        font-size: 2rem;
        font-weight: 800;
        color: var(--primary-color);
        line-height: 1;
    }

    /* --- Paginación --- */
    .pagination .page-link {
        border-radius: 50%; width: 35px; height: 35px;
        display: flex; align-items: center; justify-content: center;
        margin: 0 3px; border: none; color: var(--text-muted); font-weight: 700; font-size: 0.85rem;
    }
    .pagination .page-item.active .page-link {
        background-color: var(--primary-color);
        color: white;
        box-shadow: 0 2px 5px rgba(78, 115, 223, 0.3);
    }

    /* ── PRODUCT WORKSPACE: modern inventory layer ── */
    .productos-page {
        --primary-color: var(--hp-primary);
        --primary-light: var(--hp-accent-soft);
        --text-muted: var(--hp-muted);
        --text-dark: var(--hp-ink);
        --bg-light: var(--hp-body-bg);
        --success-vivid: var(--hp-success);
        --info-vivid: var(--hp-primary);
        --warning-vivid: var(--hp-warning);
        --danger-vivid: var(--hp-danger);
        --dark-vivid: var(--hp-muted);
        --kardex-vivid: var(--hp-primary);
        --stock-vivid: var(--hp-success);
        max-width: 1680px;
        margin-inline: auto;
        padding-top: 24px !important;
        padding-bottom: 32px;
        color: var(--hp-ink);
    }

    .productos-page .notification-container {
        margin-bottom: 18px !important;
    }

    .productos-page .notification-container .alert {
        border: 1px solid var(--hp-border) !important;
        border-left: 3px solid var(--hp-primary) !important;
        border-radius: 12px;
        background: var(--hp-surface) !important;
        color: var(--hp-ink) !important;
        box-shadow: 0 8px 22px rgba(15, 23, 42, .05) !important;
    }

    .productos-page .notification-container .alert-danger {
        border-left-color: var(--hp-danger) !important;
    }

    .product-overview {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin: 0 0 18px !important;
    }

    .product-overview > [class*="col-"] {
        width: auto;
        max-width: none;
        padding: 0;
    }

    .productos-page .product-overview .card-stat {
        min-height: 116px;
        margin: 0;
        overflow: hidden;
        color: var(--hp-ink) !important;
        background: var(--hp-surface) !important;
        border: 1px solid var(--hp-border);
        border-left: 1px solid var(--hp-border) !important;
        border-top: 3px solid var(--hp-primary);
        border-radius: 16px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .05);
        transition: transform 180ms ease, box-shadow 180ms ease, border-color 180ms ease;
    }

    .productos-page .product-overview .card-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(15, 23, 42, .08);
    }

    .productos-page .product-overview .card-stat:nth-child(2) { border-top-color: var(--hp-warning); }
    .productos-page .product-overview .card-stat:nth-child(3) { border-top-color: var(--hp-danger); }
    .productos-page .product-overview .card-stat:nth-child(4) { border-top-color: var(--hp-primary); }

    .productos-page .product-overview .card-stat .card-body {
        padding: 18px 20px;
    }

    .productos-page .product-overview .card-stat h6 {
        margin-bottom: 8px;
        color: var(--hp-muted) !important;
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .075em;
    }

    .productos-page .product-overview .card-stat h3 {
        color: var(--hp-ink) !important;
        font-size: 1.9rem;
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }

    .productos-page .product-overview .card-stat .icon-bg {
        right: 18px;
        bottom: 18px;
        color: var(--hp-primary) !important;
        opacity: .10;
        font-size: 2.65rem;
    }

    .productos-page .product-overview .card-stat:nth-child(2) .icon-bg { color: var(--hp-warning) !important; }
    .productos-page .product-overview .card-stat:nth-child(3) .icon-bg { color: var(--hp-danger) !important; }

    .productos-page > .product-shell {
        margin-bottom: 0;
        overflow: hidden;
        border: 1px solid var(--hp-border);
        border-radius: 18px;
        background: var(--hp-surface);
        box-shadow: 0 12px 30px rgba(15, 23, 42, .055);
    }

    .productos-page .product-shell .card-header-modern {
        padding: 21px 24px;
        border-bottom: 0;
        border-radius: 0;
        background: var(--hp-surface);
    }

    .productos-page .page-title {
        color: var(--hp-ink);
        font-size: 1.35rem;
        letter-spacing: -.02em;
    }

    .productos-page .page-subtitle {
        margin-bottom: 0;
        color: var(--hp-muted);
        font-size: .82rem;
    }

    .productos-page .card-header-modern > div:last-child {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px !important;
    }

    .productos-page .btn-header {
        min-height: 38px;
        padding: 8px 13px;
        border-radius: 10px;
        font-size: .76rem;
        box-shadow: none;
        transition: transform 160ms ease, background-color 160ms ease, border-color 160ms ease, color 160ms ease;
    }

    .productos-page .btn-header:hover {
        transform: translateY(-1px);
    }

    .productos-page .btn-header-primary {
        background: var(--hp-primary);
        color: #fff;
        box-shadow: 0 6px 14px rgba(var(--hp-primary-rgb), .18);
    }

    .productos-page .btn-header-primary:hover {
        background: var(--hp-primary-dark);
        color: #fff;
        box-shadow: 0 8px 18px rgba(var(--hp-primary-rgb), .24);
    }

    .productos-page .btn-header-outline {
        border: 1px solid var(--hp-border);
        background: var(--hp-surface-2);
        color: var(--hp-ink);
    }

    .productos-page .btn-header-outline:hover {
        border-color: rgba(var(--hp-primary-rgb), .35);
        background: var(--hp-accent-soft);
        color: var(--hp-primary-dark);
    }

    .productos-page .product-filters {
        padding: 15px 24px;
        border-bottom: 0;
        background: var(--hp-surface-2);
    }

    .productos-page .product-filters form {
        gap: 10px !important;
    }

    .productos-page .filter-input-group {
        min-height: 40px;
        padding: 5px 12px;
        border: 1px solid var(--hp-border);
        border-radius: 10px;
        background: var(--hp-surface);
        box-shadow: 0 1px 2px rgba(15, 23, 42, .02);
    }

    .productos-page .filter-input-group:focus-within {
        border-color: rgba(var(--hp-primary-rgb), .55);
        box-shadow: var(--hp-focus);
    }

    .productos-page .filter-input-group select,
    .productos-page .filter-input-group input {
        min-height: 28px;
        color: var(--hp-ink);
        font-size: .8rem;
    }

    .productos-page .filter-label {
        color: var(--hp-muted);
        font-size: .65rem;
        letter-spacing: .06em;
    }

    .productos-page .filter-input-group .fa-search,
    .productos-page .filter-input-group .fa-filter {
        color: var(--hp-muted) !important;
    }

    .productos-page .product-filters .btn-light {
        width: 36px;
        height: 36px;
        padding: 0;
        border: 1px solid var(--hp-border);
        background: var(--hp-surface) !important;
        color: var(--hp-danger) !important;
    }

    .productos-page .product-table-wrap {
        overflow-x: auto;
    }

    .productos-page .table-modern {
        min-width: 1050px;
        border-collapse: separate !important;
        border-spacing: 0 5px;
    }

    .productos-page .table-modern thead th {
        padding: 12px 14px;
        border: 0 !important;
        background: transparent;
        color: var(--hp-muted);
        font-size: .64rem;
        letter-spacing: .075em;
    }

    .productos-page .table-modern tbody td {
        padding: 14px;
        border: 0 !important;
        background: var(--hp-surface);
        color: var(--hp-ink);
        font-size: .82rem;
    }

    .productos-page .table-modern tbody tr td:first-child {
        border-radius: 12px 0 0 12px;
    }

    .productos-page .table-modern tbody tr td:last-child {
        border-radius: 0 12px 12px 0;
    }

    .productos-page .table-modern tbody tr {
        transition: background-color 150ms ease;
    }

    .productos-page .table-modern tbody tr:hover {
        background: color-mix(in srgb, var(--hp-accent-soft) 36%, transparent);
    }

    .productos-page .table-modern tbody tr:hover td {
        background: color-mix(in srgb, var(--hp-accent-soft) 42%, var(--hp-surface));
    }

    .productos-page .table-modern .text-dark,
    .productos-page .table-modern .font-weight-bold {
        color: var(--hp-ink) !important;
    }

    .productos-page .table-modern .text-muted,
    .productos-page .table-modern .small.text-muted {
        color: var(--hp-muted) !important;
    }

    .productos-page .product-img-container {
        width: 42px;
        height: 42px;
        margin-right: 12px !important;
        border: 1px solid var(--hp-border);
        border-radius: 11px;
        background: var(--hp-accent-soft);
        box-shadow: none;
    }

    .productos-page .product-img-fallback {
        color: var(--hp-primary);
    }

    .productos-page .badge-secondary-soft {
        min-height: 26px;
        padding: 5px 9px;
        border: 1px solid rgba(var(--hp-primary-rgb), .16);
        border-radius: 8px;
        background: var(--hp-accent-soft);
        color: var(--hp-primary-dark) !important;
        font-size: .68rem;
    }

    .productos-page .badge-modern {
        min-height: 26px;
        padding: 5px 9px;
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: .65rem;
        letter-spacing: .02em;
        box-shadow: none;
    }

    .productos-page .badge-success-soft {
        border-color: color-mix(in srgb, var(--hp-success) 22%, transparent);
        background: var(--hp-success-soft) !important;
        color: var(--hp-success) !important;
    }

    .productos-page .badge-warning-soft {
        border-color: rgba(var(--hp-warning-rgb), .22);
        background: var(--hp-warning-soft) !important;
        color: var(--hp-warning) !important;
    }

    .productos-page .badge-danger-soft {
        border-color: color-mix(in srgb, var(--hp-danger) 24%, transparent);
        background: var(--hp-danger-soft) !important;
        color: var(--hp-danger) !important;
    }

    .productos-page .progress-thin {
        height: 5px;
        margin-top: 6px;
        background: var(--hp-border);
    }

    .productos-page .progress-bar.bg-success { background: var(--hp-success) !important; }
    .productos-page .progress-bar.bg-warning { background: var(--hp-warning) !important; }
    .productos-page .progress-bar.bg-danger { background: var(--hp-danger) !important; }

    .productos-page .actions-cell {
        justify-content: flex-end;
        gap: 6px;
    }

    .productos-page .btn-action-vivid {
        width: 32px;
        height: 32px;
        flex: 0 0 auto;
        border: 1px solid var(--hp-border);
        border-radius: 9px;
        background: var(--hp-surface-2);
        color: var(--hp-muted) !important;
        box-shadow: none;
        transition: transform 160ms ease, background-color 160ms ease, border-color 160ms ease, color 160ms ease;
    }

    .productos-page .btn-action-vivid.btn-view,
    .productos-page .btn-action-vivid.btn-kardex {
        border-color: color-mix(in srgb, var(--hp-primary) 28%, var(--hp-border));
        background: var(--hp-accent-soft);
        color: var(--hp-primary) !important;
    }

    .productos-page .btn-action-vivid.btn-stock {
        border-color: color-mix(in srgb, var(--hp-success) 28%, var(--hp-border));
        background: var(--hp-success-soft);
        color: var(--hp-success) !important;
    }

    .productos-page .btn-action-vivid.btn-edit {
        width: 32px;
        min-width: 32px;
        padding: 0;
        border-color: var(--hp-primary);
        background: var(--hp-surface);
        color: var(--hp-primary) !important;
    }

    .productos-page .btn-action-vivid.btn-delete {
        border-color: var(--hp-border);
        background: var(--hp-surface-2);
        color: var(--hp-danger) !important;
    }

    .productos-page .btn-action-vivid:hover {
        transform: translateY(-1px);
        border-color: rgba(var(--hp-primary-rgb), .34);
        background: var(--hp-accent-soft);
        color: var(--hp-primary) !important;
        box-shadow: none;
    }

    .productos-page .btn-action-vivid.btn-view:hover,
    .productos-page .btn-action-vivid.btn-kardex:hover { background: var(--hp-primary); color: #fff !important; }
    .productos-page .btn-action-vivid.btn-stock:hover { background: var(--hp-success); color: #fff !important; }
    .productos-page .btn-action-vivid.btn-edit:hover { border-color: var(--hp-primary-dark); background: var(--hp-primary); color: #fff !important; }
    .productos-page .btn-action-vivid.btn-delete:hover { border-color: color-mix(in srgb, var(--hp-danger) 34%, transparent); background: var(--hp-danger-soft); color: var(--hp-danger) !important; }

    .productos-page .card-footer.product-pagination,
    .productos-page .product-pagination {
        padding: 14px 24px !important;
        border-top: 0 !important;
        background: var(--hp-surface) !important;
    }

    .productos-page .pagination .page-link {
        width: 32px;
        height: 32px;
        margin: 0 2px;
        border: 1px solid var(--hp-border);
        border-radius: 8px;
        background: var(--hp-surface);
        color: var(--hp-muted);
        font-size: .75rem;
    }

    .productos-page .pagination .page-item.active .page-link {
        border-color: var(--hp-primary);
        background: var(--hp-primary);
        color: #fff;
        box-shadow: 0 5px 12px rgba(var(--hp-primary-rgb), .2);
    }

    .productos-page .product-empty {
        padding: 54px 24px !important;
    }

    .productos-page .product-empty > div {
        opacity: 1;
    }

    .productos-page .product-empty .fa-box-open {
        margin-bottom: 14px !important;
        color: var(--hp-primary) !important;
        opacity: .38;
        font-size: 2.35rem;
    }

    .productos-page .product-empty h5 {
        color: var(--hp-ink) !important;
        font-size: 1rem;
    }

    #deleteModal .modal-content,
    #stockModal .modal-content {
        overflow: hidden;
        border: 1px solid var(--hp-border) !important;
        border-radius: 16px !important;
        background: var(--hp-surface);
        box-shadow: 0 20px 55px rgba(15, 23, 42, .18) !important;
    }

    #deleteModal .modal-header,
    #stockModal .modal-header {
        border-radius: 0 !important;
        background: var(--hp-primary) !important;
    }

    #deleteModal .modal-body,
    #stockModal .modal-body {
        background: var(--hp-surface) !important;
        color: var(--hp-ink);
    }

    #deleteModal .modal-footer,
    #stockModal .modal-footer {
        background: var(--hp-surface-2) !important;
        border-top: 1px solid var(--hp-border) !important;
    }

    .productos-page + #deleteModal .modal-header { background: var(--hp-danger) !important; }
    .productos-page + #deleteModal .modal-body .text-danger { color: var(--hp-danger) !important; }
    #stockModal .stock-preview-card { border: 1px solid var(--hp-border); background: var(--hp-accent-soft); }
    #stockModal .stock-preview-value { color: var(--hp-primary); }
    #stockModal button[type="submit"] { border-color: var(--hp-success) !important; background: var(--hp-success) !important; }

    @media (max-width: 1100px) {
        .product-overview { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 768px) {
        .productos-page { padding-top: 14px !important; padding-inline: 12px; }
        .product-overview { grid-template-columns: 1fr 1fr; gap: 12px; }
        .productos-page .product-overview .card-stat { min-height: 102px; }
        .productos-page .product-overview .card-stat .card-body { padding: 15px; }
        .productos-page .product-overview .card-stat h3 { font-size: 1.55rem; }
        .productos-page .product-shell .card-header-modern { align-items: flex-start; padding: 18px; }
        .productos-page .card-header-modern > div:last-child { width: 100%; }
        .productos-page .btn-header { flex: 1 1 auto; justify-content: center; }
        .productos-page .product-filters { padding: 12px; }
        .productos-page .product-filters form { align-items: stretch !important; }
        .productos-page .filter-input-group,
        .productos-page .filter-input-group[style] { max-width: none !important; width: 100%; }
        .productos-page .card-footer.product-pagination { align-items: flex-start !important; flex-direction: column; gap: 12px; }
        .productos-page .card-footer.product-pagination > div { padding: 0 !important; }
    }

    @media (max-width: 480px) {
        .product-overview { grid-template-columns: 1fr; }
        .productos-page .product-overview .card-stat { min-height: 92px; }
        .productos-page .card-header-modern > div:last-child { display: grid; grid-template-columns: 1fr 1fr; }
        .productos-page .card-header-modern > div:last-child .btn-header-primary { grid-column: 1 / -1; }
        .productos-page .page-title { font-size: 1.18rem; }
    }

    /* ===== Mejoras del listado de productos ===== */
    .productos-page .pd-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 20px; }
    .productos-page .pd-stat { display: flex; align-items: center; gap: 12px; padding: 16px; border: 1px solid var(--hp-border); border-radius: 14px; background: var(--hp-surface); color: inherit; text-decoration: none !important; box-shadow: var(--hp-shadow); transition: border-color var(--hp-motion), transform var(--hp-motion); }
    .productos-page .pd-stat:hover { border-color: rgba(var(--hp-primary-rgb), .4); transform: translateY(-1px); }
    .productos-page .pd-stat.is-active { border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    .productos-page .pd-stat__icon { flex: 0 0 42px; width: 42px; height: 42px; display: grid; place-items: center; border-radius: 12px; background: var(--hp-surface-2); color: var(--hp-muted); }
    .productos-page .pd-stat small { display: block; color: var(--hp-muted); font-size: .68rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .productos-page .pd-stat strong { display: block; color: var(--hp-ink); font-size: 1.4rem; font-weight: 800; line-height: 1.15; font-variant-numeric: tabular-nums; }
    .productos-page .pd-stat em { display: block; color: var(--hp-muted); font-size: .72rem; font-style: normal; }
    .productos-page .pd-stat--primary .pd-stat__icon { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); }
    .productos-page .pd-stat--warning.needs-attention .pd-stat__icon { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .productos-page .pd-stat--danger.needs-attention .pd-stat__icon { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .productos-page .pd-stat--danger.needs-attention strong { color: var(--hp-danger); }

    .productos-page .pd-muted { color: var(--hp-muted); font-size: .72rem; }
    .productos-page .pd-stock { display: inline-flex; align-items: baseline; gap: 5px; padding: 3px 10px; border-radius: 999px; font-variant-numeric: tabular-nums; }
    .productos-page .pd-stock strong { font-size: .95rem; }
    .productos-page .pd-stock small { font-size: .7rem; font-weight: 600; }
    .productos-page .pd-stock--ok { background: var(--hp-success-soft); color: var(--hp-success); }
    .productos-page .pd-stock--low { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .productos-page .pd-stock--out { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .productos-page .pd-expiry { color: var(--hp-ink); font-size: .8rem; font-weight: 600; white-space: nowrap; }
    .productos-page .pd-expiry.is-soon { color: var(--hp-warning); }
    .productos-page .pd-expiry.is-expired { color: var(--hp-danger); }
    .productos-page .pd-locked { opacity: .4; cursor: not-allowed; }

    .productos-page .pd-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 24px 20px; border-top: 1px solid var(--hp-border); }
    .productos-page .pd-footer__info { display: flex; align-items: center; gap: 4px; color: var(--hp-muted); font-size: .78rem; }
    .productos-page .pd-footer__info strong { color: var(--hp-ink); }
    .productos-page .pd-footer .pagination { margin: 0; }
    .productos-page .pd-per-page { height: 32px; margin-left: 10px; padding: 0 26px 0 10px; border: 1px solid var(--hp-border); border-radius: 8px; background-color: var(--hp-surface); color: var(--hp-ink); font-size: .74rem; font-weight: 600; }

    @media (max-width: 991.98px) { .productos-page .pd-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575.98px) { .productos-page .pd-footer { justify-content: center; padding: 14px; } }
</style>
@stop

@section('content')
<div class="productos-page container-fluid pt-4">

    <div class="notification-container mb-3">
        @if (session('success'))
        <div class="alert alert-success border-0 shadow-sm animate__animated animate__fadeInDown" role="alert" style="border-left: 5px solid var(--success-vivid); background: white;">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle text-success mr-2 fa-lg"></i>
                <span class="font-weight-bold text-dark">{{ session('success') }}</span>
                <button type="button" class="close ml-auto" data-dismiss="alert"><span>&times;</span></button>
            </div>
        </div>
        @endif
        @if (session('error'))
        <div class="alert alert-danger border-0 shadow-sm animate__animated animate__fadeInDown" role="alert" style="border-left: 5px solid var(--danger-vivid); background: white;">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-circle text-danger mr-2 fa-lg"></i>
                <span class="font-weight-bold text-dark">{{ session('error') }}</span>
                <button type="button" class="close ml-auto" data-dismiss="alert"><span>&times;</span></button>
            </div>
        </div>
        @endif
        @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm animate__animated animate__fadeInDown" role="alert" style="border-left: 5px solid var(--danger-vivid); background: white;">
            <div class="d-flex align-items-start">
                <i class="fas fa-exclamation-triangle text-danger mr-2 fa-lg mt-1"></i>
                <div class="text-dark">
                    <div class="font-weight-bold mb-1">Revisa los datos del ajuste de stock.</div>
                    <ul class="mb-0 pl-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" class="close ml-auto" data-dismiss="alert"><span>&times;</span></button>
            </div>
        </div>
        @endif
    </div>

    @php
        $tarjetas = [
            ['label' => 'Productos', 'value' => $resumen['total'], 'sub' => 'S/ ' . number_format($resumen['valor'], 2) . ' en stock', 'icon' => 'fa-boxes', 'tone' => 'primary', 'params' => []],
            ['label' => 'Stock bajo', 'value' => $resumen['bajo'], 'sub' => 'Menos de ' . $umbral . ' unidades', 'icon' => 'fa-exclamation-triangle', 'tone' => 'warning', 'params' => ['stock' => 'bajo']],
            ['label' => 'Agotados', 'value' => $resumen['agotado'], 'sub' => 'Sin unidades', 'icon' => 'fa-times-circle', 'tone' => 'danger', 'params' => ['stock' => 'agotado']],
            ['label' => 'Vencidos', 'value' => $resumen['vencidos'], 'sub' => $resumen['por_vencer'] . ' vencen en ' . $diasAviso . ' días', 'icon' => 'fa-calendar-times', 'tone' => 'danger', 'params' => ['vencimiento' => 'vencidos']],
        ];
    @endphp
    @php $coloresProducto = ['primary' => 'teal', 'warning' => 'orange', 'danger' => 'red', 'success' => 'green', 'info' => 'blue']; @endphp
    <div class="cc-grid" aria-label="Resumen del inventario">
        @foreach ($tarjetas as $i => $t)
            @php $activa = $t['params'] && collect($t['params'])->every(fn ($v, $k) => request($k) === $v); @endphp
            <x-kpi-color
                :color="$i === 3 ? 'pink' : ($coloresProducto[$t['tone']] ?? 'teal')"
                :icono="'fas ' . $t['icon']"
                :etiqueta="$t['label']"
                :valor="number_format($t['value'])"
                :detalle="$t['sub']"
                :href="route('productos.index', $t['params'])"
                enlace="Filtrar"
                :class="($activa || (! $t['params'] && ! request()->hasAny(['stock', 'vencimiento', 'search', 'categoria_id']))) ? 'is-active' : ''" />
        @endforeach
    </div>

    <div class="card card-modern product-shell">
        <div class="card-header-modern">
            <div>
                <h1 class="page-title">Inventario de Productos</h1>
                <p class="page-subtitle">Gestión y control de stock</p>
            </div>
            
            <div class="d-flex gap-2">
                @can('products.view')
                <a href="{{ route('inventario.kardex') }}" class="btn btn-header btn-header-outline">
                    <i class="fas fa-history text-primary"></i> Kardex
                </a>
                @endcan
                <div class="dropdown">
                    @can('products.view')
                    <button class="btn btn-header btn-header-outline dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-download text-muted"></i> Exportar
                    </button>
                    <div class="dropdown-menu shadow-lg border-0 rounded-lg" aria-labelledby="dropdownMenuButton">
                        <a class="dropdown-item py-2" href="{{ route('productos.ver-pdf') }}" target="_blank">
                            <i class="fas fa-file-pdf text-danger mr-2"></i> Reporte PDF
                        </a>
                        <a class="dropdown-item py-2" href="{{ route('productos.export-excel') }}">
                            <i class="fas fa-file-excel text-success mr-2"></i> Reporte Excel
                        </a>
                    </div>
                    @endcan
                </div>
                
                @can('products.create')
                <a href="{{ route('productos.create') }}" class="btn btn-header btn-header-primary">
                    <i class="fas fa-plus-circle"></i> Nuevo Producto
                </a>
                @endcan
            </div>
        </div>

        <div class="filters-container product-filters">
            <form method="GET" action="{{ route('productos.index') }}" class="w-100 d-flex flex-wrap gap-3 align-items-center">
                
                <div class="filter-input-group flex-grow-1">
                    <i class="fas fa-search text-muted mr-2"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Buscar por nombre o código de barras…" aria-label="Buscar producto" autocomplete="off">
                </div>

                <div class="filter-input-group" style="max-width: 230px;">
                    <span class="filter-label"><i class="fas fa-tags mr-1"></i> Categoría</span>
                    <select name="categoria_id" onchange="this.form.submit()">
                        <option value="">Todas</option>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>{{ $categoria->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-input-group" style="max-width: 210px;">
                    <span class="filter-label"><i class="fas fa-filter mr-1"></i> Stock</span>
                    <select name="stock" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <option value="normal" @selected(request('stock') === 'normal')>Normal</option>
                        <option value="bajo" @selected(request('stock') === 'bajo')>Bajo</option>
                        <option value="agotado" @selected(request('stock') === 'agotado')>Agotados</option>
                    </select>
                </div>

                <div class="filter-input-group" style="max-width: 240px;">
                    <span class="filter-label"><i class="far fa-calendar-alt mr-1"></i> Vence</span>
                    <select name="vencimiento" onchange="this.form.submit()">
                        <option value="">Cualquiera</option>
                        <option value="por_vencer" @selected(request('vencimiento') === 'por_vencer')>En {{ $diasAviso }} días</option>
                        <option value="vencidos" @selected(request('vencimiento') === 'vencidos')>Vencidos</option>
                    </select>
                </div>

                @if ($porPagina !== 10)<input type="hidden" name="per_page" value="{{ $porPagina }}">@endif

                @if (collect(['search', 'stock', 'categoria_id', 'vencimiento'])->contains(fn ($campo) => request()->filled($campo)))
                    <a href="{{ route('productos.index') }}" class="btn btn-sm btn-light text-danger rounded-circle" data-toggle="tooltip" title="Limpiar Filtros">
                        <i class="fas fa-times"></i>
                    </a>
                @endif
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive product-table-wrap">
                <table class="table table-modern" id="productos-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 30px;">Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th style="width: 15%;">Stock</th>
                            <th>Vencimiento</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end" style="padding-right: 30px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($productos as $producto)
                        <tr>
                            <td style="padding-left: 30px;">
                                <div class="d-flex align-items-center">
                                    <div class="product-img-container mr-3">
                                        @if($producto->imagen)
                                            <img src="{{ asset('storage/' . ltrim($producto->imagen, '/')) }}"
                                                 alt="{{ $producto->nombre }}"
                                                 class="product-img"
                                                 onerror="this.hidden = true; this.nextElementSibling.hidden = false;">
                                        @endif
                                        <span class="product-img-fallback" @if($producto->imagen) hidden @endif aria-hidden="true">
                                            <i class="fas fa-box-open"></i>
                                        </span>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark">{{ $producto->nombre }}</div>
                                        <div class="small text-muted">
                                            @if($producto->codigo_barras)
                                                Código: {{ $producto->codigo_barras }}
                                            @else
                                                Sin código de barras
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge-secondary-soft">
                                    {{ optional($producto->categoria)->nombre ?? 'General' }}
                                </span>
                            </td>
                            <td>
                                <span class="font-weight-bold text-dark" style="white-space: nowrap;">S/ {{ number_format($producto->precio, 2) }}</span>
                            </td>
                            @php
                                $stock = (int) $producto->stock;
                                $vence = $producto->fecha_vencimiento ? \Carbon\Carbon::parse($producto->fecha_vencimiento)->startOfDay() : null;
                                $diasParaVencer = $vence ? (int) today()->diffInDays($vence, false) : null;
                                $vencido = $vence && $diasParaVencer < 0;
                                $porVencer = $vence && ! $vencido && $diasParaVencer <= $diasAviso;
                            @endphp
                            <td>
                                <span class="pd-stock pd-stock--{{ $stock <= 0 ? 'out' : ($stock < $umbral ? 'low' : 'ok') }}">
                                    <strong>{{ $stock }}</strong> <small>{{ $stock === 1 ? 'unidad' : 'unidades' }}</small>
                                </span>
                                <small class="pd-muted d-block">S/ {{ number_format(max($stock, 0) * (float) $producto->precio, 2) }} en stock</small>
                            </td>
                            <td>
                                @if ($vence)
                                    <span class="pd-expiry {{ $vencido ? 'is-expired' : ($porVencer ? 'is-soon' : '') }}" title="{{ $vence->format('d/m/Y') }}">
                                        <i class="far {{ $vencido ? 'fa-calendar-times' : 'fa-calendar-alt' }}"></i>
                                        {{ $vence->translatedFormat('d M Y') }}
                                    </span>
                                    <small class="pd-muted d-block">
                                        @if ($vencido)
                                            Vencido hace {{ abs($diasParaVencer) }} {{ abs($diasParaVencer) === 1 ? 'día' : 'días' }}
                                        @elseif ($diasParaVencer === 0)
                                            Vence hoy
                                        @elseif ($porVencer)
                                            Vence en {{ $diasParaVencer }} {{ $diasParaVencer === 1 ? 'día' : 'días' }}
                                        @endif
                                    </small>
                                @else
                                    <span class="pd-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($vencido)
                                    <span class="badge-modern badge-danger-soft"><i class="fas fa-ban"></i> Vencido</span>
                                @elseif ($stock <= 0)
                                    <span class="badge-modern badge-danger-soft"><i class="fas fa-times-circle"></i> Agotado</span>
                                @elseif ($stock < $umbral)
                                    <span class="badge-modern badge-warning-soft"><i class="fas fa-exclamation-circle"></i> Stock bajo</span>
                                @elseif ($porVencer)
                                    <span class="badge-modern badge-warning-soft"><i class="far fa-clock"></i> Por vencer</span>
                                @else
                                    <span class="badge-modern badge-success-soft"><i class="fas fa-check-circle"></i> Disponible</span>
                                @endif
                            </td>
                            <td style="padding-right: 30px;">
                                <div class="actions-cell">
                                    <a href="{{ route('productos.show', $producto->id) }}" class="btn-action-vivid btn-view" data-toggle="tooltip" title="Ver Detalles">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @can('products.view')
                                        <a href="{{ route('inventario.kardex', ['producto_id' => $producto->id]) }}" class="btn-action-vivid btn-kardex" data-toggle="tooltip" title="Ver Kardex">
                                            <i class="fas fa-history"></i>
                                        </a>
                                    @endcan
                                    @can('products.edit')
                                        <button
                                            type="button"
                                            class="btn-action-vivid btn-stock stock-button"
                                            data-toggle="tooltip"
                                            title="Ajustar Stock"
                                            data-action="{{ route('productos.stock.adjust', $producto->id) }}"
                                            data-id="{{ $producto->id }}"
                                            data-nombre="{{ $producto->nombre }}"
                                            data-stock="{{ $producto->stock }}"
                                        >
                                            <i class="fas fa-boxes"></i>
                                        </button>
                                        <a href="{{ route('productos.edit', $producto->id) }}" class="btn-action-vivid btn-edit" data-toggle="tooltip" title="Editar" aria-label="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan
                                    @can('products.delete')
                                        @if (($producto->detalles_venta_count ?? 0) > 0)
                                            <button type="button" class="btn-action-vivid btn-delete pd-locked" disabled
                                                    title="No se puede eliminar: aparece en {{ $producto->detalles_venta_count }} venta(s)"
                                                    aria-label="Eliminar {{ $producto->nombre }} no disponible: tiene ventas">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        @else
                                            <button type="button" class="btn-action-vivid btn-delete delete-button" data-id="{{ $producto->id }}" data-toggle="tooltip" title="Eliminar" aria-label="Eliminar {{ $producto->nombre }}">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        @endif
                                    @endcan
                                </div>
                                @can('products.delete')
                                <form id="delete-form-{{ $producto->id }}" action="{{ route('productos.destroy', $producto->id) }}" method="POST" style="display: none;">
                                    <input type="hidden" name="codigo_admin" class="delete-admin-code-input">
                                    @csrf @method('DELETE')
                                </form>
                                @endcan
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 product-empty">
                                <div class="d-flex flex-column align-items-center opacity-50">
                                    <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                                    <h5 class="text-muted font-weight-bold">No se encontraron productos</h5>
                                    @if (collect(['search', 'stock', 'categoria_id', 'vencimiento'])->contains(fn ($campo) => request()->filled($campo)))
                                        <p class="small">Intenta con otros filtros. <a href="{{ route('productos.index') }}">Ver todos</a></p>
                                    @else
                                        @can('products.create')
                                            <a href="{{ route('productos.create') }}" class="btn btn-sm btn-primary mt-2 rounded-pill px-4">Crear Producto</a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($productos->total() > 0)
        <div class="pd-footer">
            <div class="pd-footer__info">
                Mostrando <strong>{{ $productos->firstItem() }}–{{ $productos->lastItem() }}</strong> de <strong>{{ $productos->total() }}</strong>
                <select class="pd-per-page" aria-label="Productos por página"
                        onchange="const u=new URL(location.href);u.searchParams.set('per_page',this.value);u.searchParams.delete('page');location.href=u">
                    @foreach ([10, 25, 50, 100] as $n)
                        <option value="{{ $n }}" @selected($porPagina === $n)>{{ $n }} por página</option>
                    @endforeach
                </select>
            </div>
            {{ $productos->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
        @endif
    </div>
</div>

@can('products.delete')
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #e74a3b 0%, #be2617 100%); border-radius: 15px 15px 0 0;">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Confirmar Eliminación
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center p-4 bg-white">
                <div class="mb-3 text-danger opacity-25">
                    <i class="fas fa-trash-alt fa-4x"></i>
                </div>
                <h5 class="font-weight-bold text-dark">¿Estás seguro?</h5>
                <p class="text-muted mb-3">Esta acción eliminará el producto permanentemente.</p>
                <input type="password" id="deleteAdminCode" class="form-control text-center rounded-pill" placeholder="Codigo admin">
                <p id="deleteAdminCodeError" class="text-danger mt-2 font-weight-bold mb-0"></p>
            </div>
            <div class="modal-footer justify-content-center bg-light border-top-0 pb-4">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-dismiss="modal">
                    Cancelar
                </button>
                <button type="button" class="btn btn-danger rounded-pill px-4 shadow-sm" id="confirmDelete">
                    <i class="fas fa-trash-alt mr-2"></i> Sí, Eliminar
                </button>
            </div>
        </div>
    </div>
</div>
@endcan

@can('products.edit')
<div class="modal fade" id="stockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <form id="stockAdjustForm" method="POST">
                @csrf
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #0f766e 0%, #0f9b8e 100%); border-radius: 15px 15px 0 0;">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-boxes mr-2"></i>Ajustar stock
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4 bg-white">
                    <div class="stock-preview-card mb-4">
                        <div class="small text-uppercase text-muted font-weight-bold mb-2">Producto seleccionado</div>
                        <div class="font-weight-bold text-dark mb-3" id="adjustProductName">Producto</div>
                        <div class="row align-items-center">
                            <div class="col-6">
                                <div class="text-muted small">Stock actual</div>
                                <div class="stock-preview-value" id="adjustCurrentStock">0</div>
                            </div>
                            <div class="col-6 text-right">
                                <div class="text-muted small">Stock proyectado</div>
                                <div class="stock-preview-value" id="adjustProjectedStock">0</div>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" id="stockActualInput" value="0">

                    <div class="form-group">
                        <label for="stockAdjustType" class="font-weight-bold">Tipo de movimiento</label>
                        <select name="tipo_ajuste" id="stockAdjustType" class="form-control">
                            <option value="entrada">Entrada de stock</option>
                            <option value="salida">Salida o merma</option>
                            <option value="reconteo">Reconteo final</option>
                        </select>
                    </div>

                    <div class="form-group" id="adjustQuantityWrapper">
                        <label for="adjustQuantity" class="font-weight-bold">Cantidad</label>
                        <input type="number" min="1" name="cantidad" id="adjustQuantity" class="form-control" placeholder="Ej. 5">
                        <small class="form-text text-muted">Usa este campo para sumar o descontar unidades.</small>
                    </div>

                    <div class="form-group d-none" id="adjustFinalStockWrapper">
                        <label for="adjustFinalStock" class="font-weight-bold">Stock final real</label>
                        <input type="number" min="0" name="stock_final" id="adjustFinalStock" class="form-control" placeholder="Ej. 12">
                        <small class="form-text text-muted">Ideal para corregir por conteo fisico.</small>
                    </div>

                    <div class="form-group">
                        <label for="adjustReason" class="font-weight-bold">Motivo</label>
                        <input type="text" name="motivo" id="adjustReason" class="form-control" maxlength="120" placeholder="Ej. reposicion, merma, conteo fisico" required>
                    </div>

                    <div class="form-group mb-0">
                        <label for="adjustDetail" class="font-weight-bold">Detalle opcional</label>
                        <textarea name="detalle" id="adjustDetail" rows="3" class="form-control" placeholder="Algo que ayude a entender el movimiento"></textarea>
                    </div>

                    <div class="form-group mt-3 mb-0 d-none" id="adjustAdminCodeWrapper">
                        <label for="adjustAdminCode" class="font-weight-bold">Codigo admin</label>
                        <input type="password" name="codigo_admin" id="adjustAdminCode" class="form-control" placeholder="Requerido para ajustes grandes">
                        <small class="form-text text-muted">Se pedira cuando el cambio sea de {{ $largeAdjustmentThreshold }} unidades o mas.</small>
                    </div>

                    <div class="alert alert-light border mt-4 mb-0">
                        <div class="font-weight-bold text-dark mb-1">Resumen del ajuste</div>
                        <div class="text-muted small" id="adjustPreviewText">Selecciona el tipo de movimiento para ver el resultado.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn text-white rounded-pill px-4 shadow-sm" style="background: linear-gradient(135deg, #0f766e 0%, #0f9b8e 100%);">
                        <i class="fas fa-save mr-2"></i>Guardar ajuste
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@stop

@section('js')
<script>
const largeAdjustmentThreshold = {{ $largeAdjustmentThreshold }};
let deleteId = null;

function updateStockPreview() {
    const stockActual = parseInt($('#stockActualInput').val() || '0', 10);
    const tipo = $('#stockAdjustType').val();
    const cantidad = parseInt($('#adjustQuantity').val() || '0', 10);
    const stockFinal = parseInt($('#adjustFinalStock').val() || stockActual, 10);

    let stockProyectado = stockActual;
    let mensaje = 'Selecciona el tipo de movimiento para ver el resultado.';

    if (tipo === 'entrada') {
        $('#adjustQuantityWrapper').removeClass('d-none');
        $('#adjustFinalStockWrapper').addClass('d-none');
        stockProyectado = stockActual + cantidad;
        mensaje = cantidad > 0
            ? 'Se sumaran ' + cantidad + ' unidades al inventario.'
            : 'Ingresa cuantas unidades vas a agregar.';
    } else if (tipo === 'salida') {
        $('#adjustQuantityWrapper').removeClass('d-none');
        $('#adjustFinalStockWrapper').addClass('d-none');
        stockProyectado = Math.max(stockActual - cantidad, 0);
        mensaje = cantidad > 0
            ? 'Se descontaran ' + cantidad + ' unidades del inventario.'
            : 'Ingresa cuantas unidades saldran del inventario.';
    } else {
        $('#adjustQuantityWrapper').addClass('d-none');
        $('#adjustFinalStockWrapper').removeClass('d-none');
        stockProyectado = stockFinal;

        const diferencia = stockFinal - stockActual;
        if (diferencia > 0) {
            mensaje = 'El reconteo corregira el stock con +' + diferencia + ' unidades.';
        } else if (diferencia < 0) {
            mensaje = 'El reconteo corregira el stock con ' + diferencia + ' unidades.';
        } else {
            mensaje = 'El stock final coincide con el actual.';
        }
    }

    const diferenciaAbsoluta = Math.abs(stockProyectado - stockActual);

    if (diferenciaAbsoluta >= largeAdjustmentThreshold) {
        $('#adjustAdminCodeWrapper').removeClass('d-none');
        mensaje += ' Este cambio requiere codigo admin.';
    } else {
        $('#adjustAdminCodeWrapper').addClass('d-none');
        $('#adjustAdminCode').val('');
    }

    $('#adjustProjectedStock').text(stockProyectado);
    $('#adjustPreviewText').text(mensaje);
}

window.CodexLivePage.register('productos-index', function () {
    $('[data-toggle="tooltip"]').tooltip();

    clearTimeout(window.__productosAlertTimer);
    window.__productosAlertTimer = setTimeout(function() {
        $('.notification-container .alert').addClass('animate__fadeOutUp');
        setTimeout(() => $('.notification-container').remove(), 1000);
    }, 4000);

    $(document)
        .off('click.productosDelete', '.delete-button')
        .on('click.productosDelete', '.delete-button', function() {
            deleteId = $(this).data('id');
            $('#deleteAdminCode').val('');
            $('#deleteAdminCodeError').text('');
            $('#deleteModal').modal('show');
        })
        .off('click.productosStock', '.stock-button')
        .on('click.productosStock', '.stock-button', function() {
            const button = $(this);
            const stock = parseInt(button.data('stock') || '0', 10);

            $('#stockAdjustForm').attr('action', button.data('action'));
            $('#adjustProductName').text(button.data('nombre'));
            $('#adjustCurrentStock').text(stock);
            $('#adjustProjectedStock').text(stock);
            $('#stockActualInput').val(stock);
            $('#stockAdjustType').val('entrada');
            $('#adjustQuantity').val('');
            $('#adjustFinalStock').val(stock);
            $('#adjustReason').val('');
            $('#adjustDetail').val('');
            $('#adjustAdminCode').val('');
            updateStockPreview();
            $('#stockModal').modal('show');
        });

    $('#confirmDelete')
        .off('click.productosDelete')
        .on('click.productosDelete', function() {
            if (deleteId) {
                const codigo = $('#deleteAdminCode').val().trim();
                if (!codigo) {
                    $('#deleteAdminCodeError').text('Ingresa el codigo admin.');
                    return;
                }

                $('#delete-form-' + deleteId).find('.delete-admin-code-input').val(codigo);
                $('#delete-form-' + deleteId).submit();
            }
        });

    $('#stockAdjustType, #adjustQuantity, #adjustFinalStock')
        .off('.productosStockPreview')
        .on('change.productosStockPreview keyup.productosStockPreview', updateStockPreview);
});
</script>
@stop

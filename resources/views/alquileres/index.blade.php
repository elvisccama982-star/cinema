@extends('layouts.admin')

@section('title', 'Servicio')

@section('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
{{-- Animate.css para efectos visuales del POS --}}
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

<style>
    :root {
        --primary-color: #4e73df;
        --primary-light: #e8f0fe;
        --yape-color: #7b2ff7;
        --yape-light: #f3ebff;
        --plin-color: #0ea5b7;
        --plin-light: #e6fbff;
        --cash-color: #1f9d68;
        --cash-light: #e9f9f2;
        --text-muted: #858796;
        --text-dark: #3a3b45;
        --bg-light: #f8f9fc;
        --success-vivid: #1cc88a;
        --info-vivid: #36b9cc;
        --warning-vivid: #f6c23e;
        --danger-vivid: #e74a3b;
        --dark-vivid: #5a5c69;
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
/* Estilo Badge Cumpleaños: Pequeño y Estático */
    .badge-cumple {
        background-color: #f5365c; /* Rojo Vibrante */
        color: white !important;
        font-size: 0.65rem;        /* Tamaño pequeño pero legible */
        font-weight: 800;          /* Negrita extra para que se lea bien */
        padding: 2px 8px;          /* Relleno compacto */
        border-radius: 10px;       /* Bordes redondeados pero ajustados al tamaño */
        box-shadow: 0 2px 5px rgba(245, 54, 92, 0.4); /* Sombra sutil */
        text-transform: uppercase;
        letter-spacing: 0.3px;
        border: none;
        display: inline-flex;
        align-items: center;
        vertical-align: middle;
        margin-top: 2px;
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

   /* --- Botones de Cabecera (Vivid & Glowing) --- */
    
    /* Azul Corporativo */
    .btn-header-primary { 
        background: #4e73df; 
        color: white; 
        box-shadow: 0 4px 10px rgba(78, 115, 223, 0.4); /* Resplandor Azul */
    }
    .btn-header-primary:hover { 
        background: #2e59d9; 
        color: white; 
        transform: translateY(-2px); 
        box-shadow: 0 6px 15px rgba(78, 115, 223, 0.6);
    }

    /* Verde #2dce89 (El tono que pediste) */
    .btn-header-success { 
        background: #2dce89; 
        color: white; 
        box-shadow: 0 4px 10px rgba(45, 206, 137, 0.4); /* Resplandor Esmeralda */
    }
    .btn-header-success:hover { 
        background: #24b47e; /* Un poco más oscuro para el hover */
        color: white; 
        transform: translateY(-2px); 
        box-shadow: 0 6px 15px rgba(45, 206, 137, 0.6);
    }

    /* Excel (Verde Oscuro pero con Brillo) */
    .btn-header-excel { 
        background: #1D6F42; 
        color: white; 
        box-shadow: 0 4px 10px rgba(29, 111, 66, 0.4); /* Resplandor Excel */
    }
    .btn-header-excel:hover { 
        background: #145231; 
        color: white; 
        transform: translateY(-2px); 
        box-shadow: 0 6px 15px rgba(29, 111, 66, 0.6);
    }

    /* PDF (Rojo Vibrante #f5365c) */
    .btn-header-pdf { 
        background: #f5365c; 
        color: white; 
        box-shadow: 0 4px 10px rgba(245, 54, 92, 0.4); /* Resplandor Rojo Intenso */
    }
    .btn-header-pdf:hover { 
        background: #d61f43; 
        color: white; 
        transform: translateY(-2px); 
        box-shadow: 0 6px 15px rgba(245, 54, 92, 0.6);
    }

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
        flex-grow: 1;
        max-width: 400px;
    }

    .filter-input-group:focus-within {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
    }

    .filter-input-group i { color: var(--text-muted); margin-right: 10px; }
    
    .filter-input {
        border: none;
        outline: none;
        background: transparent;
        color: var(--text-dark);
        font-size: 0.9rem;
        padding: 5px 0;
        width: 100%;
    }

    /* --- Tabla Minimalista (COMPACTA) --- */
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
        padding: 15px 10px;
        border-top: none;
        text-align: center;
    }

    .table-modern tbody td {
        padding: 8px 10px;
        vertical-align: middle;
        color: var(--text-dark);
        border-bottom: 1px solid #f8f9fc;
        font-size: 0.9rem;
        text-align: center;
    }

    .table-modern tbody tr:hover { background-color: #fcfcfd; }

    /* --- Badges y Etiquetas --- */
    .badge-modern {
        padding: 4px 10px;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* --- Badges VIP y Normal (Sólidos con Glow) --- */
    .badge-vip {
        background-color: #f6c23e; /* Amarillo Oro Brillante */
        color: #fff;
        box-shadow: 0 4px 10px rgba(246, 194, 62, 0.4); /* Glow Dorado */
        border: none;
    }

    .badge-normal {
        background-color: #4e73df; /* Azul Corporativo */
        color: #fff;
        box-shadow: 0 4px 10px rgba(78, 115, 223, 0.4); /* Glow Azul */
        border: none;
    }

    /* --- Estados de Pago (Vibrantes y Sólidos) --- */
    
    /* PAGADO: Verde Esmeralda Vibrante (#2dce89) */
    .status-pagado { 
        background-color: #2dce89; 
        color: white; 
        padding: 6px 15px; /* Más espacio */
        border-radius: 30px; 
        font-weight: 800; 
        text-transform: uppercase; 
        font-size: 0.7rem;
        box-shadow: 0 4px 10px rgba(45, 206, 137, 0.4); /* Glow Verde */
        display: inline-block;
    }

    /* PENDIENTE: Naranja Vibrante */
    .status-pendiente { 
        background-color: #fb8c00; 
        color: white; 
        padding: 6px 15px; 
        border-radius: 30px; 
        font-weight: 800; 
        text-transform: uppercase; 
        font-size: 0.7rem;
        box-shadow: 0 4px 10px rgba(251, 140, 0, 0.4); /* Glow Naranja */
        display: inline-block;
    }

    /* --- BOTONES DE ACCIÓN VIVOS (Vivid & Glowing) --- */
    /* Asegura que los botones tengan el mismo estilo de sombra y color */

    .btn-view { 
        background-color: #11cdef; /* Cyan Vibrante */
        box-shadow: 0 4px 10px rgba(17, 205, 239, 0.4);
    }
    .btn-view:hover { 
        box-shadow: 0 6px 15px rgba(17, 205, 239, 0.6); 
        transform: translateY(-3px) scale(1.1);
    }

    .btn-edit { 
        background-color: #fb8c00; /* Naranja/Amarillo Edición */
        box-shadow: 0 4px 10px rgba(251, 140, 0, 0.4);
    }
    .btn-edit:hover { 
        box-shadow: 0 6px 15px rgba(251, 140, 0, 0.6);
        transform: translateY(-3px) scale(1.1);
    }

    .btn-delete { 
        background-color: #f5365c; /* Rojo Vibrante */
        box-shadow: 0 4px 10px rgba(245, 54, 92, 0.4);
    }
    .btn-delete:hover { 
        box-shadow: 0 6px 15px rgba(245, 54, 92, 0.6);
        transform: translateY(-3px) scale(1.1);
    }

    .btn-cobrar-vivid { 
        background-color: #2dce89; /* Verde Pagado */
        box-shadow: 0 4px 10px rgba(45, 206, 137, 0.4);
    }
    .btn-cobrar-vivid:hover { 
        box-shadow: 0 6px 15px rgba(45, 206, 137, 0.6);
        transform: translateY(-3px) scale(1.1);
    }

    .btn-ticket { 
        background-color: #343a40; /* Gris Oscuro */
        box-shadow: 0 4px 10px rgba(52, 58, 64, 0.4);
    }
    .btn-ticket:hover { 
        box-shadow: 0 6px 15px rgba(52, 58, 64, 0.6);
        transform: translateY(-3px) scale(1.1);
    }

    .btn-finalizar-cumple {
        background-color: #6f42c1;
        box-shadow: 0 4px 10px rgba(111, 66, 193, 0.35);
    }
    .btn-finalizar-cumple:hover {
        box-shadow: 0 6px 15px rgba(111, 66, 193, 0.55);
        transform: translateY(-3px) scale(1.1);
    }
    .actions-cell {
        display: flex;
        gap: 5px;
        justify-content: center;
        align-items: center;
    }

.btn-action-vivid {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        color: white !important;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        cursor: pointer;
        text-decoration: none;
        font-size: 0.85rem;
    }

    .caja-status-banner {
        margin: 18px 30px 0;
        border-radius: 16px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        border: 1px solid #e7edf5;
        background: linear-gradient(135deg, #f8fbff 0%, #eef6ff 100%);
    }

    .caja-status-banner.locked {
        background: linear-gradient(135deg, #fff8f1 0%, #fff1e3 100%);
        border-color: #ffd8a8;
    }

    .caja-status-copy {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #314152;
    }

    .caja-status-copy i {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(78, 115, 223, 0.12);
        color: #3553b7;
    }

    .caja-status-banner.locked .caja-status-copy i {
        background: rgba(251, 140, 0, 0.12);
        color: #c96b00;
    }

    .caja-status-title {
        font-weight: 800;
        color: var(--hp-ink);
        margin-bottom: 3px;
    }

    .caja-status-text {
        font-size: 0.88rem;
        color: #66788a;
    }

    .btn-header-disabled,
    .btn-action-disabled {
        opacity: 0.58;
        cursor: not-allowed;
        pointer-events: none;
        box-shadow: none !important;
        transform: none !important;
        filter: grayscale(0.08);
    }

    .btn-header-open-caja {
        background: #f59e0b;
        color: #fff;
        box-shadow: 0 4px 10px rgba(245, 158, 11, 0.35);
    }

    .btn-header-open-caja:hover {
        background: #dd8d06;
        color: #fff;
        transform: translateY(-2px);
    }
    

   .btn-action-vivid:hover { 
    transform: translateY(-3px) scale(1.1); 
}

/* Botones existentes */
.btn-view { background-color: var(--info-vivid); box-shadow: 0 4px 10px rgba(54, 185, 204, 0.3); }
.btn-edit { background-color: var(--warning-vivid); box-shadow: 0 4px 10px rgba(246, 194, 62, 0.3); }
.btn-delete { background-color: var(--danger-vivid); box-shadow: 0 4px 10px rgba(231, 74, 59, 0.3); }
.btn-cobrar-vivid { background-color: var(--success-vivid); box-shadow: 0 4px 10px rgba(28, 200, 138, 0.3); }
.btn-ticket { background-color: var(--dark-vivid); box-shadow: 0 4px 10px rgba(90, 92, 105, 0.3); }

/* 🔥 NUEVO botón carrito */
.btn-cart { 
    background-color: var(--primary-vivid); /* Puedes usar el color que prefieras */
    box-shadow: 0 4px 10px rgba(0, 123, 255, 0.3); 
}


    /* --- ESTILOS ESPECÍFICOS DEL MODAL DE COBRO (MEJORADO) --- */
    .pv-modal-shell {
        border-radius: 20px;
        overflow: hidden;
    }

    .pv-modal-header {
        background: linear-gradient(135deg, #2f4ec4 0%, #4e73df 48%, #1f9d68 100%);
        border-bottom: none;
        padding-top: 0.8rem;
        padding-bottom: 0.8rem;
    }

    .pv-modal-title {
        font-weight: 800;
        font-size: 1.12rem;
        margin-bottom: 0.15rem;
        display: flex;
        align-items: center;
        gap: 0.55rem;
    }

    .pv-modal-subtitle {
        font-size: 0.74rem;
        opacity: 0.88;
    }

    .pv-modal-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.28rem 0.7rem;
        border-radius: 999px;
        background: rgba(255,255,255,0.16);
        color: #fff;
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        margin-bottom: 0.45rem;
    }

    .pv-payment-pane {
        background: linear-gradient(180deg, var(--hp-surface) 0%, #fbfdff 100%);
        padding: 0.9rem 0.9rem 1rem;
    }

    .pv-order-pane {
        background: linear-gradient(180deg, var(--hp-surface-2) 0%, #f2f6fb 100%);
        border-left: 1px solid #e8edf4;
        padding: 0.9rem 0.9rem 1rem;
    }

    .section-label {
        font-size: 0.68rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #6b7c93;
        font-weight: 800;
        margin-bottom: 0.45rem;
        display: block;
    }

    .total-display-card {
        background: linear-gradient(135deg, #eef4ff 0%, var(--hp-surface) 100%);
        border: 1px solid #d9e4f2;
        border-radius: 16px;
        padding: 0.8rem 0.9rem;
        box-shadow: 0 10px 20px rgba(78, 115, 223, 0.07);
    }

    #displayTotal {
        background: transparent !important;
        color: var(--primary-color) !important;
        box-shadow: none;
        border: none;
        text-align: center;
        letter-spacing: 0;
        font-size: 2.1rem !important;
        height: auto;
        padding: 0;
        line-height: 1;
    }

    .pv-total-hint {
        margin-top: 0.45rem;
        text-align: center;
        font-size: 0.7rem;
        color: var(--hp-muted);
        font-weight: 600;
    }
    
    /* Botón carrito coherente con btn-action-vivid */
.btn-cart-action {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    color: #fff !important;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.175,0.885,0.32,1.275);
    position: relative;
    font-size: 0.9rem;
    padding: 0;
}

/* Color / glow para carrito (usa tu variable success o crea una nueva) */
:root {
    --cart-vivid: #20c997; /* tono verde/emerald; cámbialo si quieres */
    --cart-shadow: rgba(32,201,151,0.28);
}

/* Estilo visual */
.btn-cart-action { background: var(--cart-vivid); box-shadow: 0 4px 10px var(--cart-shadow); }
.btn-cart-action:hover { transform: translateY(-3px) scale(1.08); box-shadow: 0 6px 18px var(--cart-shadow); }

/* Badge pequeño sobre el botón (cantidad por producto en fila) */
.btn-cart-action .cart-badge {
    position: absolute;
    top: -6px;
    right: -6px;
    background: var(--hp-surface);
    color: var(--cart-vivid);
    font-weight: 800;
    font-size: 0.65rem;
    padding: 2px 6px;
    border-radius: 999px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.12);
    line-height: 1;
}

/* Contador en cabecera (si usas el header badge) */
#cartCountHeader {
    display:inline-block;
    background: var(--hp-surface);
    color: var(--cart-vivid);
    border-radius: 12px;
    padding: 2px 8px;
    font-weight:800;
    min-width:24px;
    text-align:center;
    box-shadow: 0 4px 10px rgba(32,201,151,0.18);
}

    .payment-method-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }

    .payment-method-card {
        border: 1px solid #dbe4ef;
        background: var(--hp-surface);
        border-radius: 14px;
        padding: 0.75rem 0.75rem;
        display: flex;
        align-items: center;
        gap: 12px;
        text-align: left;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease, background 0.18s ease;
        cursor: pointer;
        width: 100%;
        min-height: 72px;
    }

    .payment-method-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(15, 23, 42, 0.08);
    }

    .payment-method-card.is-active {
        border-color: transparent;
        box-shadow: 0 14px 28px rgba(15, 23, 42, 0.12);
        transform: translateY(-1px);
    }

    .payment-method-card[data-method="efectivo"].is-active {
        background: linear-gradient(135deg, #effcf5 0%, var(--hp-surface) 100%);
        box-shadow: 0 12px 24px rgba(31, 157, 104, 0.18);
    }

    .payment-method-card[data-method="yape"].is-active {
        background: linear-gradient(135deg, #f4ecff 0%, var(--hp-surface) 100%);
        box-shadow: 0 12px 24px rgba(123, 47, 247, 0.18);
    }

    .payment-method-card[data-method="plin"].is-active {
        background: linear-gradient(135deg, #ebfbff 0%, var(--hp-surface) 100%);
        box-shadow: 0 12px 24px rgba(14, 165, 183, 0.18);
    }

    .method-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .method-icon-box.cash {
        background: var(--cash-light);
        color: var(--cash-color);
    }

    .method-icon-box.yape {
        background: var(--yape-light);
        color: var(--yape-color);
    }

    .method-icon-box.plin {
        background: var(--plin-light);
        color: var(--plin-color);
    }

    .method-copy {
        min-width: 0;
    }

    .method-copy strong {
        display: block;
        font-size: 0.82rem;
        color: var(--hp-ink);
        line-height: 1.1;
    }

    .method-copy small {
        display: block;
        font-size: 0.66rem;
        color: var(--hp-muted);
        margin-top: 0.18rem;
    }

    .cash-panel {
        border-radius: 16px;
        background: #f8fbfd;
        border: 1px solid #e1ebf2;
        padding: 0.85rem;
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.9);
    }

    .cash-input-shell {
        display: flex;
        align-items: center;
        border: 1px solid #d6e2ee;
        border-radius: 14px;
        background: var(--hp-surface);
        box-shadow: 0 12px 22px rgba(78, 115, 223, 0.06);
        overflow: hidden;
    }

    .cash-currency {
        padding: 0 16px;
        font-weight: 800;
        font-size: 1.05rem;
        color: var(--cash-color);
    }

    #monto_pagado {
        border: none;
        box-shadow: none !important;
        background: transparent;
        padding: 14px 16px 14px 0;
        font-size: 1.2rem !important;
        color: #324256;
    }

    .quick-money-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 6px;
        margin-top: 0.65rem;
    }

    .btn-quick-money {
        font-size: 0.72rem;
        padding: 7px 0.45rem;
        font-weight: 700;
        border: 1px solid #d1dcef;
        background: var(--hp-surface);
        color: var(--text-dark);
        transition: all 0.2s ease;
        border-radius: 999px;
    }

    .btn-quick-money:hover,
    .btn-quick-money.active {
        background: var(--primary-light);
        color: var(--primary-color);
        border-color: rgba(78, 115, 223, 0.45);
        box-shadow: 0 8px 18px rgba(78, 115, 223, 0.14);
    }

    .change-summary {
        margin-top: 0.75rem;
        border-radius: 16px;
        padding: 0.8rem 0.9rem;
        display: flex;
        justify-content: space-between;
        align-items: end;
        gap: 1rem;
        border: 1px solid #dfe8f0;
        background: var(--hp-surface);
        transition: all 0.2s ease;
        min-height: 76px;
    }

    .change-summary.state-neutral {
        background: var(--hp-surface-2);
        border-color: var(--hp-border);
    }

    .change-summary.state-positive {
        background: #ecfdf5;
        border-color: #a7f3d0;
    }

    .change-summary.state-missing {
        background: #fff1f2;
        border-color: #fecdd3;
    }

    .change-caption {
        font-size: 0.68rem;
        text-transform: uppercase;
        font-weight: 800;
        color: #5f6f82;
        display: block;
        margin-bottom: 0.2rem;
    }

    .change-helper {
        font-size: 0.7rem;
        color: var(--hp-muted);
    }

    .change-amount {
        font-size: 1.2rem;
        font-weight: 800;
        line-height: 1;
        color: var(--hp-muted);
        white-space: nowrap;
    }

    .digital-panel {
        border-radius: 16px;
        padding: 0.85rem;
        color: #fff;
        box-shadow: 0 16px 32px rgba(15, 23, 42, 0.16);
    }

    .digital-panel.is-yape {
        background: linear-gradient(135deg, #5b21b6 0%, #7b2ff7 58%, #a855f7 100%);
    }

    .digital-panel.is-plin {
        background: linear-gradient(135deg, #0f766e 0%, #0ea5b7 56%, #22d3ee 100%);
    }

    .digital-panel-top {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .digital-mark {
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: rgba(255,255,255,0.16);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
    }

    .digital-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 0.28rem 0.65rem;
        border-radius: 999px;
        background: rgba(255,255,255,0.15);
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        margin-bottom: 0.45rem;
    }

    .digital-title {
        font-size: 0.92rem;
        font-weight: 800;
        line-height: 1.15;
    }

    .digital-hint {
        display: block;
        margin-top: 0.25rem;
        color: rgba(255,255,255,0.82);
        font-size: 0.72rem;
    }

    .digital-guide {
        display: grid;
        gap: 6px;
        margin-top: 0.8rem;
    }

    .digital-guide-item {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.72rem;
        color: rgba(255,255,255,0.95);
    }

    .digital-guide-item i {
        font-size: 0.78rem;
        opacity: 0.9;
    }

    .digital-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        border-top: 1px solid rgba(255,255,255,0.2);
        margin-top: 0.8rem;
        padding-top: 0.8rem;
    }

    .digital-total-row span {
        font-size: 0.76rem;
        text-transform: uppercase;
        font-weight: 700;
        color: rgba(255,255,255,0.72);
    }

    .digital-total-row strong {
        font-size: 1.15rem;
        font-weight: 800;
        white-space: nowrap;
    }

    /* Lista de productos detallada */
    .product-item {
        background: white;
        border-radius: 12px;
        padding: 12px;
        margin-bottom: 10px;
        border: 1px solid var(--hp-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.02);
        transition: transform 0.2s;
    }
    .product-item:hover {
        transform: translateX(5px);
        border-left: 3px solid var(--success-vivid);
    }
    
    .product-icon {
        width: 35px;
        height: 35px;
        background: var(--primary-light);
        color: var(--primary-color);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        margin-right: 12px;
    }

    .product-info { flex-grow: 1; }
    .product-name { font-weight: 700; font-size: 0.9rem; color: var(--text-dark); display: block; }
    .product-qty { font-size: 0.75rem; color: var(--text-muted); }
    .product-price { font-weight: 800; color: var(--success-vivid); font-size: 1rem; }

    #listaProductosContainer::-webkit-scrollbar { width: 6px; }
    #listaProductosContainer::-webkit-scrollbar-track { background: #f1f1f1; }
    #listaProductosContainer::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 3px; }

    .summary-card-order {
        border-radius: 16px;
        border: 1px solid #e5edf5;
        background: var(--hp-surface);
        padding: 0.85rem;
        box-shadow: 0 10px 20px rgba(15, 23, 42, 0.05);
    }

    .summary-row-order {
        display: grid;
        grid-template-columns: 62px 1fr;
        gap: 8px;
        align-items: start;
    }

    .summary-row-order + .summary-row-order {
        margin-top: 0.6rem;
    }

    .summary-row-order span {
        font-size: 0.7rem;
        color: var(--hp-muted);
    }

    .summary-row-order strong {
        color: var(--hp-ink);
        font-size: 0.82rem;
        line-height: 1.35;
        word-break: break-word;
    }

    .summary-row-order .is-primary {
        color: var(--primary-color);
    }

    .btn-confirmar-cobro {
        border: none;
        color: #fff;
        min-width: 180px;
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
    }

    .btn-confirmar-cobro.mode-efectivo {
        background: linear-gradient(135deg, #1cc88a 0%, #13855c 100%);
        box-shadow: 0 12px 24px rgba(28, 200, 138, 0.2);
    }

    .btn-confirmar-cobro.mode-yape {
        background: linear-gradient(135deg, #6d28d9 0%, #8b5cf6 100%);
        box-shadow: 0 12px 24px rgba(109, 40, 217, 0.2);
    }

    .btn-confirmar-cobro.mode-plin {
        background: linear-gradient(135deg, #0f766e 0%, #0891b2 100%);
        box-shadow: 0 12px 24px rgba(8, 145, 178, 0.2);
    }

    .btn-confirmar-cobro:hover {
        color: #fff;
        transform: translateY(-1px);
    }

    .pv-order-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.9rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid #dde7f2;
    }

    .pv-order-title h6 {
        margin: 0;
        font-size: 0.98rem;
        font-weight: 800;
        color: var(--hp-ink);
    }

    .pv-order-title span {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #6b7c93;
    }

    .pv-summary-band {
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 1rem;
        align-items: center;
        background: linear-gradient(135deg, rgba(78,115,223,0.08), rgba(31,157,104,0.08));
        border: 1px solid #dbe6f4;
        border-radius: 18px;
        padding: 1rem;
        margin-bottom: 1rem;
    }

    .pv-summary-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #6b7c93;
        font-weight: 800;
        margin-bottom: 0.2rem;
    }

    .pv-summary-value {
        font-size: 1.7rem;
        font-weight: 900;
        color: var(--primary-color);
        line-height: 1;
    }

    .pv-summary-note {
        margin-top: 0.35rem;
        color: #6b7c93;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .pv-total-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.55rem 0.8rem;
        border-radius: 999px;
        background: var(--hp-surface);
        color: var(--hp-ink);
        border: 1px solid #dbe6f4;
        font-weight: 800;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.05);
        white-space: nowrap;
    }

    .pv-bullets {
        display: grid;
        gap: 0.45rem;
        margin-top: 0.85rem;
        margin-bottom: 0.9rem;
    }

    .pv-bullet {
        display: flex;
        align-items: flex-start;
        gap: 0.55rem;
        font-size: 0.82rem;
        color: #55667c;
        font-weight: 600;
    }

    .pv-bullet i {
        color: var(--success-vivid);
        margin-top: 0.15rem;
    }

    @media (max-width: 767.98px) {
        .payment-method-grid {
            grid-template-columns: 1fr;
        }

        .quick-money-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .pv-order-pane {
            border-left: none;
            border-top: 1px solid #e8edf4;
        }

        #displayTotal {
            font-size: 1.8rem !important;
        }

        .change-summary {
            align-items: start;
            flex-direction: column;
        }

        .btn-confirmar-cobro {
            min-width: 100%;
            margin-top: 8px;
        }

        .pv-summary-band {
            grid-template-columns: 1fr;
        }

        .pv-order-title {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    .dark-mode .alquileres-page {
        --primary-light: #1e293b;
        --yape-light: #31214a;
        --plin-light: #0b3140;
        --cash-light: #103726;
        --text-muted: #94a3b8;
        --text-dark: #e5e7eb;
        --bg-light: #0b1220;
    }

    .dark-mode .alquileres-page,
    .dark-mode .alquileres-page .card-modern,
    .dark-mode .alquileres-page .card-header-modern,
    .dark-mode .alquileres-page .filters-container,
    .dark-mode .alquileres-page .card-body,
    .dark-mode .alquileres-page .card-footer,
    .dark-mode .alquileres-page .modal-content,
    .dark-mode .alquileres-page .pv-modal-shell,
    .dark-mode .alquileres-page .caja-status-banner,
    .dark-mode .alquileres-page .denomination-card,
    .dark-mode .alquileres-page .digital-summary-box,
    .dark-mode .alquileres-page .digital-option-card,
    .dark-mode .alquileres-page .mini-block {
        background-color: #111827;
        color: #e5e7eb;
        border-color: rgba(148, 163, 184, 0.18);
    }

    .dark-mode .alquileres-page .card-modern,
    .dark-mode .alquileres-page .modal-content,
    .dark-mode .alquileres-page .pv-modal-shell {
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.35);
    }

    .dark-mode .alquileres-page .page-title,
    .dark-mode .alquileres-page .font-weight-bold.text-dark,
    .dark-mode .alquileres-page .product-name,
    .dark-mode .alquileres-page .caja-status-title,
    .dark-mode .alquileres-page .mini-title,
    .dark-mode .alquileres-page .modal-title,
    .dark-mode .alquileres-page .section-label,
    .dark-mode .alquileres-page .summary-value,
    .dark-mode .alquileres-page .metric-value,
    .dark-mode .alquileres-page .text-dark {
        color: #f8fafc !important;
    }

    .dark-mode .alquileres-page .page-subtitle,
    .dark-mode .alquileres-page .caja-status-text,
    .dark-mode .alquileres-page .metric-label,
    .dark-mode .alquileres-page .summary-label,
    .dark-mode .alquileres-page .text-muted,
    .dark-mode .alquileres-page .small.text-muted,
    .dark-mode .alquileres-page .text-muted.small {
        color: var(--hp-muted) !important;
    }

    .dark-mode .alquileres-page .filter-input-group {
        background: #0f172a;
        border-color: rgba(148, 163, 184, 0.22);
    }

    .dark-mode .alquileres-page .filter-input {
        color: #e5e7eb;
    }

    .dark-mode .alquileres-page .filter-input::placeholder {
        color: var(--hp-muted);
    }

    .dark-mode .alquileres-page .filter-input-group i {
        color: var(--hp-muted);
    }

    .dark-mode .alquileres-page .table-modern thead th {
        background-color: #0f172a;
        color: #cbd5e1;
        border-bottom-color: rgba(148, 163, 184, 0.18);
    }

    .dark-mode .alquileres-page .table-modern tbody td {
        color: #e5e7eb;
        border-bottom-color: rgba(148, 163, 184, 0.14);
    }

    .dark-mode .alquileres-page .table-modern tbody tr:hover {
        background-color: rgba(255, 255, 255, 0.03);
    }

    .dark-mode .alquileres-page .table-modern .text-muted,
    .dark-mode .alquileres-page .table-modern .text-success {
        color: #cbd5e1 !important;
    }

    .dark-mode .alquileres-page .badge-cumple,
    .dark-mode .alquileres-page .status-pagado,
    .dark-mode .alquileres-page .status-pendiente {
        box-shadow: none;
    }

    .dark-mode .alquileres-page .badge-cumple {
        background-color: #ef4444;
        color: #fff !important;
    }

    .dark-mode .alquileres-page .btn-ticket {
        background-color: #334155;
        box-shadow: none;
    }

    .dark-mode .alquileres-page .btn-header-open-caja,
    .dark-mode .alquileres-page .btn-header-success,
    .dark-mode .alquileres-page .btn-header-primary,
    .dark-mode .alquileres-page .btn-header-excel,
    .dark-mode .alquileres-page .btn-header-pdf {
        filter: saturate(0.95) brightness(0.95);
    }

    .dark-mode .alquileres-page .btn-header,
    .dark-mode .alquileres-page .btn-action-vivid {
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.24);
    }

    .dark-mode .alquileres-page .pv-modal-kicker {
        background: rgba(255,255,255,0.12);
        color: #e5e7eb;
    }

    .dark-mode .alquileres-page .pv-modal-header {
        background: linear-gradient(135deg, #334155 0%, #0f172a 52%, #064e3b 100%);
    }

    .dark-mode .alquileres-page .pv-payment-pane {
        background: linear-gradient(180deg, #0f172a 0%, #111827 100%);
    }

    .dark-mode .alquileres-page .pv-order-pane {
        border-left-color: rgba(148, 163, 184, 0.16);
        background: linear-gradient(180deg, #0f172a 0%, #111827 100%);
    }

    .dark-mode .alquileres-page .pv-order-title {
        border-bottom-color: rgba(148, 163, 184, 0.18);
    }

    .dark-mode .alquileres-page .pv-order-title h6,
    .dark-mode .alquileres-page .pv-total-chip,
    .dark-mode .alquileres-page .pv-summary-value {
        color: #f8fafc;
    }

    .dark-mode .alquileres-page .pv-order-title span,
    .dark-mode .alquileres-page .pv-summary-label,
    .dark-mode .alquileres-page .pv-summary-note,
    .dark-mode .alquileres-page .pv-total-hint,
    .dark-mode .alquileres-page .pv-bullet {
        color: var(--hp-muted);
    }

    .dark-mode .alquileres-page .pv-total-chip,
    .dark-mode .alquileres-page .pv-summary-band {
        background: rgba(15, 23, 42, 0.82);
        border-color: rgba(148, 163, 184, 0.18);
        box-shadow: none;
    }

    .dark-mode .alquileres-page .payment-method-card {
        background: #0f172a;
        border-color: rgba(148, 163, 184, 0.18);
    }

    .dark-mode .alquileres-page .payment-method-card:hover {
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.18);
    }

    .dark-mode .alquileres-page .payment-method-card.is-active {
        background: #111827;
        border-color: rgba(59, 130, 246, 0.55);
    }

    .dark-mode .alquileres-page .cash-panel {
        background: #0f172a;
        border-color: rgba(148, 163, 184, 0.18);
    }

    .dark-mode .alquileres-page .cash-input-shell {
        background: #111827;
        border-color: rgba(148, 163, 184, 0.18);
        box-shadow: none;
    }

    .dark-mode .alquileres-page #monto_pagado,
    .dark-mode .alquileres-page #displayTotal {
        color: #e5e7eb !important;
        background: transparent;
    }

    .dark-mode .alquileres-page .summary-card-order {
        background: #0f172a;
        border-color: rgba(148, 163, 184, 0.18);
    }

    .dark-mode .alquileres-page .total-display-card {
        background: linear-gradient(135deg, rgba(30, 41, 59, 0.95), rgba(15, 23, 42, 0.92));
        border-color: rgba(148, 163, 184, 0.18);
        box-shadow: none;
    }

    .dark-mode .alquileres-page .summary-row-order span {
        color: var(--hp-muted);
    }

    .dark-mode .alquileres-page .summary-row-order strong {
        color: #f8fafc;
    }

    .dark-mode .alquileres-page .modal-footer.bg-white {
        background-color: #0f172a !important;
    }

    .dark-mode .alquileres-page .modal-body .form-control,
    .dark-mode .alquileres-page .modal-body .form-select {
        background-color: #0f172a;
        color: #e5e7eb;
        border-color: rgba(148, 163, 184, 0.22);
    }

    .dark-mode .alquileres-page .modal-header,
    .dark-mode .alquileres-page .modal-footer {
        background-color: #0f172a !important;
        border-color: rgba(148, 163, 184, 0.16) !important;
    }

    .dark-mode .alquileres-page .btn-quick-money {
        background: #111827;
        color: #e5e7eb;
        border-color: rgba(148, 163, 184, 0.22);
    }

    .dark-mode .alquileres-page .btn-quick-money:hover,
    .dark-mode .alquileres-page .btn-quick-money.active {
        background: rgba(78, 115, 223, 0.18);
        color: #f8fafc;
        border-color: rgba(96, 165, 250, 0.45);
    }

    .dark-mode .alquileres-page .change-summary {
        background: #111827;
        border-color: rgba(148, 163, 184, 0.18);
    }

    .dark-mode .alquileres-page .change-summary.state-positive {
        background: rgba(5, 150, 105, 0.14);
        border-color: rgba(16, 185, 129, 0.28);
    }

    .dark-mode .alquileres-page .change-summary.state-missing {
        background: rgba(127, 29, 29, 0.18);
        border-color: rgba(248, 113, 113, 0.28);
    }

    .dark-mode .alquileres-page .close {
        color: #e2e8f0 !important;
        text-shadow: none;
    }

    .dark-mode .alquileres-page .vr {
        background-color: rgba(148, 163, 184, 0.24) !important;
        opacity: 1 !important;
    }

    .dark-mode .alquileres-page #noResults {
        color: var(--hp-muted) !important;
    }

    /* Modal de cobro: POS sobrio, semántico y de lectura rápida */
    #modalCobro .pv-modal-shell {
        --pay-ink: #1a202c;
        --pay-muted: #64748b;
        --pay-line: #e2e8f0;
        --pay-green: #16a34a;
        --pay-green-soft: #f0fdf4;
        --pay-amber: #d97706;
        --pay-amber-soft: #fffbeb;
        --pay-red: #dc2626;
        --pay-red-soft: #fef2f2;
        max-height: calc(100vh - 32px);
        border: 1px solid rgba(15, 23, 42, .12) !important;
        border-radius: 16px !important;
        background: var(--hp-surface);
    }
    #modalCobro .pv-modal-header {
        padding: 18px 22px !important;
        background: var(--pay-ink) !important;
        border-top: 3px solid var(--pay-green);
    }
    #modalCobro .pv-modal-title { font-size: 1.05rem; letter-spacing: -.01em; }
    #modalCobro .pv-modal-subtitle { color: #cbd5e1; opacity: 1; }
    #modalCobro .pv-modal-header .close { color: #e2e8f0 !important; opacity: 1; }
    #modalCobro .pv-payment-pane { padding: 20px !important; background: var(--hp-surface); }
    #modalCobro .pv-order-pane { padding: 20px !important; background: var(--hp-surface-2); border-left: 1px solid var(--pay-line); }
    #modalCobro .section-label { color: var(--pay-muted); font-size: .66rem; letter-spacing: .09em; }
    #modalCobro .total-display-card {
        padding: 20px 16px;
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        background: var(--pay-green-soft);
        box-shadow: none;
    }
    #modalCobro #displayTotal { color: var(--pay-green) !important; font-size: 2rem !important; font-variant-numeric: tabular-nums; }
    #modalCobro .pv-total-hint { color: var(--pay-muted); }
    #modalCobro .payment-method-grid { gap: 8px; }
    #modalCobro .payment-method-card {
        min-height: 68px;
        padding: 10px;
        border: 1px solid var(--pay-line);
        border-radius: 10px;
        box-shadow: none;
    }
    #modalCobro .payment-method-card:hover { transform: translateY(-1px); border-color: #86efac; box-shadow: 0 5px 14px rgba(15,23,42,.06); }
    #modalCobro .payment-method-card.is-active,
    #modalCobro .payment-method-card[data-method="efectivo"].is-active,
    #modalCobro .payment-method-card[data-method="yape"].is-active,
    #modalCobro .payment-method-card[data-method="plin"].is-active {
        border-color: var(--pay-green);
        background: var(--pay-green-soft);
        box-shadow: 0 0 0 2px rgba(22,163,74,.12);
        transform: none;
    }
    #modalCobro .method-icon-box { width: 34px; height: 34px; border-radius: 9px; }
    #modalCobro .method-icon-box.cash,
    #modalCobro .method-icon-box.yape,
    #modalCobro .method-icon-box.plin { color: var(--pay-green); background: var(--hp-success-soft); }
    #modalCobro .method-copy strong { color: var(--pay-ink); }
    #modalCobro .method-copy small { color: var(--pay-muted); }
    #modalCobro .cash-panel { padding: 14px; border: 1px solid var(--pay-line); border-radius: 12px; background: var(--hp-surface-2); box-shadow: none; }
    #modalCobro .cash-input-shell { border: 1px solid var(--hp-border); border-radius: 10px; box-shadow: none; }
    #modalCobro .cash-input-shell:focus-within { border-color: var(--pay-green); box-shadow: 0 0 0 3px rgba(22,163,74,.12); }
    #modalCobro .cash-currency { color: var(--pay-green); padding: 0 12px; }
    #modalCobro #monto_pagado { color: var(--pay-ink); font-size: 1.1rem !important; }
    #modalCobro .quick-money-grid { gap: 6px; }
    #modalCobro .btn-quick-money { color: var(--hp-muted); border-color: var(--hp-border); background: var(--hp-surface); border-radius: 8px; }
    #modalCobro .btn-quick-money:hover,
    #modalCobro .btn-quick-money.active { color: var(--hp-success); border-color: #86efac; background: var(--hp-success-soft); box-shadow: none; }
    #modalCobro .change-summary { min-height: 70px; margin-top: 12px; padding: 12px; border-radius: 10px; box-shadow: none; }
    #modalCobro .change-summary.state-neutral { background: var(--hp-surface); border-color: var(--pay-line); }
    #modalCobro .change-summary.state-positive { background: var(--pay-green-soft); border-color: #bbf7d0; }
    #modalCobro .change-summary.state-missing { background: var(--pay-red-soft); border-color: #fecaca; }
    #modalCobro .change-caption { color: var(--pay-muted); }
    #modalCobro .change-helper { color: var(--pay-muted); }
    #modalCobro .change-amount { color: var(--pay-ink); font-variant-numeric: tabular-nums; }
    #modalCobro .digital-panel.is-yape,
    #modalCobro .digital-panel.is-plin { background: #1f2937; border: 1px solid #334155; box-shadow: none; }
    #modalCobro .digital-mark { color: var(--pay-green); background: var(--hp-success-soft); }
    #modalCobro .summary-card-order { padding: 14px; border: 1px solid var(--pay-line); border-radius: 10px; box-shadow: none; }
    #modalCobro .summary-row-order span { color: var(--pay-muted); }
    #modalCobro .summary-row-order strong { color: var(--pay-ink); }
    #modalCobro .summary-row-order .is-primary { color: var(--pay-green); }
    #modalCobro .pv-order-title { border-color: var(--pay-line); }
    #modalCobro .pv-order-title h6 { color: var(--pay-ink); }
    #modalCobro .pv-order-title span { color: var(--pay-muted); }
    #modalCobro .pv-total-chip { color: var(--hp-success); border-color: #bbf7d0; background: var(--pay-green-soft); }
    #modalCobro #listaProductosContainer { scrollbar-color: #cbd5e1 transparent; }
    #modalCobro .modal-footer { padding: 14px 20px !important; border-color: var(--pay-line) !important; }
    #modalCobro .modal-footer .btn-outline-secondary { color: var(--hp-muted); border-color: var(--hp-border); background: var(--hp-surface); }
    #modalCobro .btn-confirmar-cobro,
    #modalCobro .btn-confirmar-cobro.mode-efectivo,
    #modalCobro .btn-confirmar-cobro.mode-yape,
    #modalCobro .btn-confirmar-cobro.mode-plin { background: var(--pay-green) !important; border: 1px solid var(--pay-green); box-shadow: 0 6px 14px rgba(22,163,74,.22); }
    #modalCobro .btn-confirmar-cobro:hover { background: #15803d !important; border-color: #15803d; }
    /* Identidad de marca para cada canal de pago */
    #modalCobro .pv-modal-header { background: var(--pay-green) !important; border-top-color: #15803d; }
    #modalCobro .pv-modal-subtitle { color: #dcfce7; }
    #modalCobro .payment-method-card[data-method="yape"].is-active { border-color: #7b2ff7; background: #f3ebff; box-shadow: 0 0 0 2px rgba(123,47,247,.14); }
    #modalCobro .payment-method-card[data-method="plin"].is-active { border-color: #0ea5b7; background: #e6fbff; box-shadow: 0 0 0 2px rgba(14,165,183,.14); }
    #modalCobro .payment-method-card[data-method="yape"] .method-icon-box.yape { color: #7b2ff7; background: #f3ebff; }
    #modalCobro .payment-method-card[data-method="plin"] .method-icon-box.plin { color: #0ea5b7; background: #e6fbff; }
    #modalCobro .digital-panel.is-yape { background: #7b2ff7; border-color: #6d28d9; }
    #modalCobro .digital-panel.is-plin { background: #0ea5b7; border-color: #0891b2; }
    #modalCobro .digital-panel.is-yape .digital-mark { color: #7b2ff7; background: #f3ebff; }
    #modalCobro .digital-panel.is-plin .digital-mark { color: #0ea5b7; background: #e6fbff; }
    #modalCobro .btn-confirmar-cobro.mode-yape { background: #7b2ff7 !important; border-color: #6d28d9; box-shadow: 0 6px 14px rgba(123,47,247,.22); }
    #modalCobro .btn-confirmar-cobro.mode-plin { background: #0ea5b7 !important; border-color: #0891b2; box-shadow: 0 6px 14px rgba(14,165,183,.22); }
    body.dark-mode #modalCobro .section-label,
    body.dark-mode #modalCobro .pv-total-hint,
    body.dark-mode #modalCobro .change-caption,
    body.dark-mode #modalCobro .change-helper,
    body.dark-mode #modalCobro .pv-order-title span,
    body.dark-mode #modalCobro .text-muted,
    body.dark-mode #modalCobro .text-secondary { color: var(--pay-muted) !important; }
    body.dark-mode #modalCobro #monto_pagado { color: var(--pay-ink) !important; background: transparent !important; }
    body.dark-mode #modalCobro .pv-order-title h6,
    body.dark-mode #modalCobro .summary-row-order strong,
    body.dark-mode #modalCobro .summary-row-order .is-primary,
    body.dark-mode #modalCobro .pv-order-pane .text-dark,
    body.dark-mode #modalCobro .pv-order-pane .h4 { color: var(--pay-ink) !important; }
    @media (max-width: 767.98px) {
        #modalCobro .pv-payment-pane, #modalCobro .pv-order-pane { padding: 16px !important; }
        #modalCobro .payment-method-grid { grid-template-columns: 1fr; }
        #modalCobro .modal-footer { gap: 10px; }
        #modalCobro .modal-footer > div:last-child { width: 100%; display: flex; }
        #modalCobro .modal-footer .btn { flex: 1; }
    }

    /* Modal de cobro: composición POS compacta y coherente con el tema activo. */
    #modalCobro .modal-dialog {
        width: calc(100% - 24px);
        max-width: 940px;
        margin: 12px auto;
    }
    #modalCobro .pv-modal-shell {
        border: 1px solid rgba(var(--hp-primary-rgb), .16) !important;
        border-radius: 22px !important;
        box-shadow: 0 24px 60px rgba(15, 23, 42, .22) !important;
    }
    #modalCobro .pv-modal-header {
        position: relative;
        min-height: 78px;
        padding: 18px 24px !important;
        background: linear-gradient(135deg, var(--hp-primary-dark), var(--hp-primary)) !important;
        border-top: 0;
    }
    #modalCobro .pv-modal-header::after {
        position: absolute;
        right: 24px;
        bottom: -18px;
        width: 120px;
        height: 56px;
        content: '';
        border-radius: 50%;
        background: rgba(255, 255, 255, .1);
        transform: rotate(-12deg);
        pointer-events: none;
    }
    #modalCobro .pv-modal-title { position: relative; z-index: 1; font-size: 1.16rem; letter-spacing: -.02em; }
    #modalCobro .pv-modal-title i { opacity: .9; }
    #modalCobro .pv-modal-subtitle { position: relative; z-index: 1; color: rgba(255,255,255,.82); }
    #modalCobro .pv-modal-header .close { position: relative; z-index: 2; width: 34px; height: 34px; border-radius: 10px; background: rgba(255,255,255,.12); text-shadow: none; transition: background .2s ease, transform .2s ease; }
    #modalCobro .pv-modal-header .close:hover { background: rgba(255,255,255,.22); transform: rotate(4deg); }
    #modalCobro .pv-payment-pane,
    #modalCobro .pv-order-pane { padding: 24px !important; }
    #modalCobro .pv-payment-pane { background: var(--hp-surface); }
    #modalCobro .pv-order-pane { background: linear-gradient(180deg, var(--hp-surface-2) 0%, var(--hp-accent-soft) 100%); border-left-color: rgba(var(--hp-primary-rgb), .12); }
    #modalCobro .form-group { margin-bottom: 18px !important; }
    #modalCobro .section-label { margin-bottom: 8px; color: var(--hp-ink); font-size: .66rem; letter-spacing: .1em; }
    #modalCobro .total-display-card { padding: 18px 16px; border-color: rgba(var(--hp-primary-rgb), .22); background: linear-gradient(135deg, var(--hp-accent-soft), var(--hp-surface)); border-radius: 15px; }
    #modalCobro #displayTotal { color: var(--hp-primary) !important; font-size: clamp(2rem, 4vw, 2.65rem) !important; }
    #modalCobro .payment-method-grid { gap: 10px; }
    #modalCobro .payment-method-card { min-height: 78px; padding: 12px; border-radius: 13px; }
    #modalCobro .payment-method-card.is-active { box-shadow: 0 0 0 2px rgba(var(--hp-primary-rgb), .1); }
    #modalCobro .cash-panel { margin-top: 14px !important; padding: 16px; border-radius: 15px; background: var(--hp-surface-2); border-color: rgba(var(--hp-primary-rgb), .14); }
    #modalCobro .cash-input-shell {
        display: flex;
        width: 100%;
        min-width: 0;
        min-height: 52px;
        overflow: hidden;
        border: 1px solid var(--hp-border) !important;
        border-radius: 12px;
        background: var(--hp-surface);
    }
    #modalCobro .cash-input-shell:focus-within {
        border-color: var(--hp-primary) !important;
        box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .14) !important;
    }
    #modalCobro .cash-currency { flex: 0 0 auto; color: var(--hp-primary); font-weight: 800; }
    #modalCobro #monto_pagado.form-control {
        flex: 1 1 auto;
        width: auto;
        min-width: 0;
        height: auto;
        padding: 12px 14px 12px 0;
        border: 0 !important;
        border-radius: 0 !important;
        outline: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        color: var(--pay-ink) !important;
        font-size: 1.25rem !important;
        font-weight: 700;
    }
    #modalCobro #monto_pagado.form-control:focus { border: 0 !important; outline: 0 !important; box-shadow: none !important; }
    #modalCobro #monto_pagado::-webkit-outer-spin-button,
    #modalCobro #monto_pagado::-webkit-inner-spin-button { margin: 0; }
    #modalCobro .btn-quick-money { min-height: 34px; border-radius: 9px; }
    #modalCobro .change-summary { min-height: 72px; margin-top: 14px; border-radius: 12px; }
    #modalCobro .pv-order-title { margin-bottom: 16px; padding-bottom: 14px; }
    #modalCobro .pv-order-title h6 { font-size: 1rem; }
    #modalCobro .pv-total-chip { padding: 8px 11px; border-radius: 999px; white-space: nowrap; }
    #modalCobro .summary-card-order { margin-bottom: 18px !important; padding: 15px; border-radius: 13px; background: rgba(255,255,255,.82); box-shadow: 0 8px 20px rgba(15,23,42,.04); }
    #modalCobro .product-item { margin-bottom: 8px; padding: 12px; border-color: rgba(var(--hp-primary-rgb), .1); border-radius: 13px; box-shadow: 0 5px 14px rgba(15,23,42,.04); }
    #modalCobro .product-item:hover { transform: translateY(-1px); border-left: 1px solid var(--hp-primary); }
    #modalCobro .pv-order-pane > .d-flex.border-top { margin-top: 16px !important; padding-top: 15px !important; border-top-color: rgba(var(--hp-primary-rgb), .16) !important; }
    #modalCobro .pv-order-pane > .d-flex.border-top .h4 { color: var(--hp-primary) !important; font-size: 1.35rem; }
    #modalCobro .modal-footer { min-height: 72px; padding: 14px 24px !important; background: var(--hp-surface) !important; }
    #modalCobro .modal-footer .btn { min-height: 42px; border-radius: 11px !important; }
    #modalCobro .modal-footer .btn-confirmar-cobro { min-width: 184px; }
    @media (max-width: 767.98px) {
        #modalCobro .modal-dialog { width: calc(100% - 12px); margin: 6px auto; }
        #modalCobro .pv-modal-header { padding: 16px 18px !important; }
        #modalCobro .pv-payment-pane, #modalCobro .pv-order-pane { padding: 18px !important; }
        #modalCobro .modal-footer { padding: 12px 18px !important; }
        #modalCobro .modal-footer .btn-confirmar-cobro { min-width: 0; }
    }

    /* ==========================================================
       Vista de alquileres: capa SaaS de operaciones
       Mantiene las clases, acciones y formularios existentes.
       ========================================================== */
    .alquileres-page {
        padding-top: 18px !important;
    }

    .alquileres-page .card-modern {
        overflow: hidden;
        margin-bottom: 24px;
        border: 1px solid var(--hp-border) !important;
        border-radius: var(--hp-radius-lg) !important;
        background: var(--hp-surface) !important;
        box-shadow: var(--hp-shadow) !important;
    }

    .alquileres-page .card-header-modern {
        padding: 24px 26px 20px;
        border-bottom: 1px solid var(--hp-border) !important;
        border-radius: 0;
        background: var(--hp-surface) !important;
    }

    .alquileres-page .page-title {
        color: var(--hp-ink);
        font-size: 1.55rem;
        letter-spacing: -.025em;
        line-height: 1.15;
    }

    .alquileres-page .page-subtitle {
        margin-top: 7px;
        color: var(--hp-muted);
        font-size: .82rem;
    }

    .alquileres-page .header-actions {
        align-items: center;
        gap: 8px;
    }

    .alquileres-page .btn-header {
        min-height: 38px;
        padding: 9px 14px;
        border: 1px solid transparent;
        border-radius: 10px;
        font-size: .74rem;
        white-space: nowrap;
        font-weight: 750;
        box-shadow: none;
        transition: transform var(--hp-motion), box-shadow var(--hp-motion), background-color var(--hp-motion), border-color var(--hp-motion);
    }

    .alquileres-page .btn-header:hover {
        transform: translateY(-1px);
        box-shadow: 0 7px 16px rgba(15, 23, 42, .10);
    }

    .alquileres-page .btn-header-primary { background: var(--hp-primary) !important; border-color: var(--hp-primary) !important; }
    .alquileres-page .btn-header-success { background: var(--hp-success) !important; border-color: var(--hp-success) !important; }
    .alquileres-page .btn-header-excel { background: var(--hp-success) !important; border-color: var(--hp-success) !important; }
    .alquileres-page .btn-header-pdf { background: var(--hp-danger) !important; border-color: var(--hp-danger) !important; }
    .alquileres-page .btn-header-open-caja { background: var(--hp-warning) !important; border-color: var(--hp-warning) !important; color: #fff !important; }
    .alquileres-page .btn-header-disabled { box-shadow: none !important; }

    .alquileres-page .caja-status-banner {
        margin: 18px 24px 16px;
        min-height: 74px;
        padding: 14px 16px;
        border: 1px solid rgba(var(--hp-primary-rgb), .16);
        border-radius: 14px;
        background: var(--hp-accent-soft);
    }

    .alquileres-page .caja-status-banner.locked {
        border-color: rgba(var(--hp-warning-rgb), .22);
        background: var(--hp-warning-soft);
    }

    .alquileres-page .caja-status-copy { color: var(--hp-ink); }
    .alquileres-page .caja-status-copy i { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); }
    .alquileres-page .caja-status-banner.locked .caja-status-copy i { background: rgba(var(--hp-warning-rgb), .14); color: var(--hp-warning); }
    .alquileres-page .caja-status-title { color: var(--hp-ink); font-size: .86rem; }
    .alquileres-page .caja-status-text { color: var(--hp-muted); font-size: .76rem; }

    .alquileres-page .filters-container {
        margin: 0 24px 16px;
        padding: 10px 12px;
        border: 1px solid var(--hp-border) !important;
        border-radius: 12px;
        background: var(--hp-surface-2) !important;
    }

    .alquileres-page .filter-input-group {
        max-width: 520px;
        min-height: 40px;
        padding: 5px 13px;
        border: 1px solid var(--hp-border);
        border-radius: 10px;
        background: var(--hp-surface) !important;
    }

    .alquileres-page .filter-input-group:focus-within {
        border-color: var(--hp-primary);
        box-shadow: var(--hp-focus);
    }

    .alquileres-page .filter-input-group i { color: var(--hp-muted); }
    .alquileres-page .filter-input { color: var(--hp-ink); font-size: .8rem; }
    .alquileres-page .filter-input::placeholder { color: var(--hp-muted); opacity: .85; }

    .alquileres-page .table-responsive {
        margin: 0 24px;
        overflow-x: auto;
        border: 1px solid var(--hp-border);
        border-radius: 14px;
        scrollbar-color: var(--hp-primary) transparent;
    }

    .alquileres-page .table-modern {
        min-width: 1100px;
        background: var(--hp-surface);
    }

    .alquileres-page .table-modern thead th {
        height: 48px;
        padding: 12px 14px;
        border-bottom: 1px solid var(--hp-border) !important;
        background: var(--hp-surface-2) !important;
        color: var(--hp-muted) !important;
        font-size: .64rem;
        font-weight: 800;
        letter-spacing: .08em;
        text-align: left;
        white-space: nowrap;
    }

    .alquileres-page .table-modern tbody td {
        min-height: 62px;
        padding: 13px 14px;
        border-bottom: 1px solid var(--hp-border) !important;
        color: var(--hp-ink) !important;
        font-size: .78rem;
        text-align: left;
        vertical-align: middle;
    }

    .alquileres-page .table-modern tbody tr:last-child td { border-bottom: 0 !important; }
    .alquileres-page .table-modern tbody tr:hover { background: var(--hp-accent-soft) !important; }
    .alquileres-page .table-modern .text-dark { color: var(--hp-ink) !important; }
    .alquileres-page .table-modern .text-muted { color: var(--hp-muted) !important; }
    .alquileres-page .table-modern td:first-child,
    .alquileres-page .table-modern th:first-child { width: 62px; color: var(--hp-muted); font-variant-numeric: tabular-nums; }
    .alquileres-page .table-modern td:nth-child(2) { min-width: 210px; }
    .alquileres-page .table-modern td:nth-child(3) { min-width: 210px; }
    .alquileres-page .table-modern th:last-child,
    .alquileres-page .table-modern td:last-child { min-width: 190px; text-align: center; }

    .alquileres-page .table-modern td:nth-child(2) span,
    .alquileres-page .table-modern td:nth-child(3) span { font-size: .78rem !important; }

    .alquileres-page .badge-modern,
    .alquileres-page .status-pagado,
    .alquileres-page .status-pendiente {
        min-height: 27px;
        padding: 5px 9px;
        border: 1px solid transparent;
        border-radius: 8px;
        box-shadow: none !important;
        font-size: .66rem;
        font-weight: 800;
        letter-spacing: .01em;
    }

    .alquileres-page .badge-vip { background: var(--hp-warning-soft) !important; border-color: rgba(var(--hp-warning-rgb), .20); color: var(--hp-warning) !important; }
    .alquileres-page .badge-normal { background: var(--hp-accent-soft) !important; border-color: rgba(var(--hp-primary-rgb), .16); color: var(--hp-primary) !important; }
    .alquileres-page .badge-cumple { background: var(--hp-danger-soft) !important; border-color: rgba(220, 76, 93, .18); color: var(--hp-danger) !important; box-shadow: none !important; }
    .alquileres-page .status-pagado { background: var(--hp-success-soft) !important; border-color: rgba(22, 163, 74, .18); color: var(--hp-success) !important; }
    .alquileres-page .status-pendiente { background: var(--hp-warning-soft) !important; border-color: rgba(var(--hp-warning-rgb), .20); color: var(--hp-warning) !important; }
    .alquileres-page .status-pendiente[style] { background: var(--hp-surface-2) !important; border-color: var(--hp-border) !important; color: var(--hp-muted) !important; }

    .alquileres-page .actions-cell { gap: 6px; flex-wrap: wrap; }
    .alquileres-page .btn-action-vivid,
    .alquileres-page .btn-cart-action {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        box-shadow: none !important;
        font-size: .74rem;
        white-space: nowrap;
        transition: transform var(--hp-motion), filter var(--hp-motion), box-shadow var(--hp-motion);
    }

    .alquileres-page .btn-action-vivid:hover,
    .alquileres-page .btn-cart-action:hover { transform: translateY(-1px); filter: brightness(.96); box-shadow: 0 5px 12px rgba(15, 23, 42, .12) !important; }
    .alquileres-page .btn-view { background: var(--hp-info) !important; }
    .alquileres-page .btn-edit { background: var(--hp-warning) !important; }
    .alquileres-page .btn-cart-action,
    .alquileres-page .btn-cobrar-vivid { background: var(--hp-success) !important; }
    .alquileres-page .btn-delete { background: var(--hp-danger) !important; }
    .alquileres-page .btn-ticket { background: var(--hp-muted) !important; }
    .alquileres-page .btn-finalizar-cumple { background: var(--hp-primary) !important; }

    .alquileres-page .card-footer {
        margin: 16px 24px 0;
        padding: 14px 0 6px !important;
        border-top: 1px solid var(--hp-border) !important;
        background: var(--hp-surface) !important;
    }

    .alquileres-page .pagination { margin: 0; }
    .alquileres-page .pagination .page-link { min-width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; font-size: .74rem; }

    html[data-hp-theme="dark"] .alquileres-page .caja-status-banner,
    body.dark-mode .alquileres-page .caja-status-banner { background: rgba(var(--hp-primary-rgb), .12); border-color: rgba(var(--hp-primary-rgb), .25); }
    html[data-hp-theme="dark"] .alquileres-page .caja-status-banner.locked,
    body.dark-mode .alquileres-page .caja-status-banner.locked { background: rgba(var(--hp-warning-rgb), .13); border-color: rgba(var(--hp-warning-rgb), .25); }
    html[data-hp-theme="dark"] .alquileres-page .table-modern tbody tr:hover,
    body.dark-mode .alquileres-page .table-modern tbody tr:hover { background: rgba(var(--hp-primary-rgb), .12) !important; }

    @media (max-width: 767.98px) {
        .alquileres-page { padding-top: 10px !important; }
        .alquileres-page .card-header-modern { align-items: stretch; padding: 18px; }
        .alquileres-page .header-actions { width: 100%; }
        .alquileres-page .header-actions .btn-header { flex: 1 1 auto; justify-content: center; }
        .alquileres-page .header-actions .vr { display: none; }
        .alquileres-page .caja-status-banner { margin: 14px 14px; align-items: flex-start; }
        .alquileres-page .caja-status-banner .btn-header { width: 100%; justify-content: center; }
        .alquileres-page .filters-container { margin: 0 14px 14px; }
        .alquileres-page .filter-input-group { max-width: none; width: 100%; }
        .alquileres-page .table-responsive { margin: 0 14px; border-radius: 12px; }
        .alquileres-page .card-footer { margin: 14px; }
    }

    /* ===== Rediseño listado de servicios ===== */
    .alquileres-page .alq-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin: 0 24px 16px;
    }

    .alquileres-page .alq-kpi {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 16px;
        border: 1px solid var(--hp-border);
        border-radius: 14px;
        background: var(--hp-surface);
    }

    .alquileres-page .alq-kpi-icon {
        flex: 0 0 40px;
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 11px;
        font-size: .95rem;
    }

    .alquileres-page .kpi-primary { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); }
    .alquileres-page .kpi-warning { background: rgba(var(--hp-warning-rgb), .13); color: var(--hp-warning); }
    .alquileres-page .kpi-success { background: rgba(var(--hp-success-rgb), .12); color: var(--hp-success); }
    .alquileres-page .kpi-info { background: rgba(var(--hp-info-rgb), .12); color: var(--hp-info); }

    .alquileres-page .alq-kpi-label {
        color: var(--hp-muted);
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .alquileres-page .alq-kpi-value {
        color: var(--hp-ink);
        font-size: 1.25rem;
        font-weight: 800;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }

    .alquileres-page .alq-filters {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .alquileres-page .alq-filters .filter-input-group { flex: 1 1 320px; display: flex; align-items: center; gap: 8px; }
    .alquileres-page .alq-filters .filter-input { flex: 1; border: 0; outline: 0; background: transparent; }

    .alquileres-page .alq-clear {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: var(--hp-surface-2);
        color: var(--hp-muted);
        font-size: .7rem;
        text-decoration: none;
    }

    .alquileres-page .alq-clear:hover { color: var(--hp-danger); }

    .alquileres-page .alq-chips { display: flex; flex-wrap: wrap; gap: 6px; scrollbar-width: none; }

    .alquileres-page .alq-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 34px;
        padding: 6px 12px;
        border: 1px solid var(--hp-border);
        border-radius: 999px;
        background: var(--hp-surface);
        color: var(--hp-muted);
        font-size: .74rem;
        white-space: nowrap;
        font-weight: 700;
        text-decoration: none !important;
        transition: background var(--hp-motion), color var(--hp-motion), border-color var(--hp-motion);
    }

    .alquileres-page .alq-chip:hover { border-color: var(--hp-primary); color: var(--hp-primary); }

    .alquileres-page .alq-chip.active {
        border-color: var(--hp-primary);
        background: var(--hp-primary);
        color: #fff;
    }

    .alquileres-page .alq-chip-count {
        min-width: 20px;
        padding: 1px 6px;
        border-radius: 999px;
        background: var(--hp-surface-2);
        color: var(--hp-ink);
        font-size: .66rem;
        text-align: center;
        font-variant-numeric: tabular-nums;
    }

    .alquileres-page .alq-chip.active .alq-chip-count { background: rgba(255, 255, 255, .22); color: #fff; }

    /* Tabla */
    .alquileres-page .card-body .table-responsive { width: auto !important; max-width: none; }
    .alquileres-page .alq-table { min-width: 900px; }
    .alquileres-page .alq-table td:first-child,
    .alquileres-page .alq-table th:first-child { width: auto; color: inherit; }
    .alquileres-page .alq-table td:nth-child(2),
    .alquileres-page .alq-table td:nth-child(3) { min-width: 0; }
    .alquileres-page .card-body .table-modern.alq-table th:last-child,
    .alquileres-page .card-body .table-modern.alq-table td:last-child { min-width: 0 !important; width: 1%; }
    .alquileres-page .card-body .alq-table .actions-cell { display: flex; justify-content: flex-end; flex-wrap: nowrap; gap: 4px; width: auto; min-width: 0 !important; padding: 0 !important; }
    .alquileres-page .alq-table .badge-modern {
        display: inline-flex;
        align-items: center;
        min-height: 20px;
        margin-left: 4px;
        padding: 1px 7px;
        font-size: .62rem;
        white-space: nowrap;
    }
    .alquileres-page .alq-cobro { display: flex; flex-direction: column; align-items: flex-start; gap: 5px; }
    .alquileres-page .alq-cobro .alq-price-original { display: inline; margin-left: 4px; }
    .alquileres-page .alq-client-name { white-space: normal !important; max-width: 160px; line-height: 1.25; }
    .alquileres-page .card-body .table-modern.alq-table thead th,
    .alquileres-page .card-body .table-modern.alq-table tbody td { padding-left: 10px !important; padding-right: 10px !important; }

    .alquileres-page .alq-service,
    .alquileres-page .alq-client { display: flex; align-items: center; gap: 10px; min-width: 170px; }

    .alquileres-page .alq-service-icon {
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: rgba(var(--hp-primary-rgb), .1);
        color: var(--hp-primary);
        font-size: .82rem;
    }

    .alquileres-page .alq-service-copy,
    .alquileres-page .alq-client-copy { display: flex; flex-direction: column; align-items: flex-start; gap: 2px; min-width: 0; }

    .alquileres-page .alq-service-title {
        max-width: 180px;
        overflow: hidden;
        color: var(--hp-ink);
        font-size: .82rem !important;
        font-weight: 800;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .alquileres-page .alq-service-meta,
    .alquileres-page .alq-time-meta {
        color: var(--hp-muted);
        font-size: .7rem !important;
        font-variant-numeric: tabular-nums;
    }

    .alquileres-page .alq-avatar {
        flex: 0 0 32px;
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--hp-surface-2);
        border: 1px solid var(--hp-border);
        color: var(--hp-ink);
        font-size: .68rem;
        font-weight: 800;
    }

    .alquileres-page .alq-client-name {
        color: var(--hp-ink);
        font-size: .8rem !important;
        font-weight: 700;
        white-space: nowrap;
    }

    .alquileres-page .alq-client .badge-cumple { font-size: .6rem !important; padding: 1px 7px; }

    .alquileres-page .alq-time { display: flex; flex-direction: column; gap: 3px; white-space: nowrap; }
    .alquileres-page .alq-time-range { color: var(--hp-ink); font-weight: 700; font-variant-numeric: tabular-nums; }
    .alquileres-page .alq-time-range i { margin: 0 4px; color: var(--hp-muted); font-size: .62rem; }

    .alquileres-page .alq-live {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--hp-success);
        font-size: .7rem;
        font-weight: 800;
    }

    .alquileres-page .alq-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--hp-success);
        box-shadow: 0 0 0 0 rgba(var(--hp-success-rgb), .5);
        animation: alqPulse 1.8s infinite;
    }

    @keyframes alqPulse {
        0% { box-shadow: 0 0 0 0 rgba(var(--hp-success-rgb), .5); }
        70% { box-shadow: 0 0 0 7px rgba(var(--hp-success-rgb), 0); }
        100% { box-shadow: 0 0 0 0 rgba(var(--hp-success-rgb), 0); }
    }

    @media (prefers-reduced-motion: reduce) {
        .alquileres-page .alq-live-dot { animation: none; }
    }

    .alquileres-page .alq-table tr.is-live td:first-child { box-shadow: inset 3px 0 0 var(--hp-success); }

    .alquileres-page .alquiler-price {
        display: block;
        color: var(--hp-ink);
        font-size: .86rem;
        font-weight: 800;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .alquileres-page .alq-consumo { display: block; color: var(--hp-muted); font-size: .72rem; font-weight: 600; white-space: nowrap; }
    .alquileres-page .btn-cart-action .cart-badge { min-width: 17px; padding: 2px 4px; background: var(--hp-primary); color: #fff; text-align: center; }
    .alquileres-page .alq-price-original {
        display: block;
        color: var(--hp-muted);
        font-size: .68rem;
        text-decoration: line-through;
        font-variant-numeric: tabular-nums;
    }

    .alquileres-page .status-pagado,
    .alquileres-page .status-pendiente,
    .alquileres-page .status-cancelado {
        display: inline-flex;
        align-items: center;
        white-space: nowrap;
    }

    .alquileres-page .status-cancelado {
        min-height: 27px;
        padding: 5px 9px;
        border: 1px solid var(--hp-border);
        border-radius: 8px;
        background: var(--hp-surface-2);
        color: var(--hp-muted);
        font-size: .66rem;
        font-weight: 800;
    }

    .alquileres-page .alq-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        padding: 48px 16px;
        color: var(--hp-muted);
        text-align: center;
    }

    .alquileres-page .alq-empty i { margin-bottom: 8px; color: var(--hp-primary); font-size: 1.8rem; opacity: .7; }
    .alquileres-page .alq-empty strong { color: var(--hp-ink); font-size: .92rem; }
    .alquileres-page .alq-empty span { font-size: .78rem; }
    .alquileres-page .alq-empty-row:hover { background: transparent !important; }

    .alquileres-page .alq-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .alquileres-page .alq-footer-info { color: var(--hp-muted); font-size: .76rem; }
    .alquileres-page .alq-footer-info strong { color: var(--hp-ink); }

    @media (max-width: 991.98px) {
        .alquileres-page .alq-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 767.98px) {
        .alquileres-page .alq-kpis { margin: 0 14px 14px; gap: 8px; }
        .alquileres-page .alq-kpi { padding: 10px 12px; gap: 10px; }
        .alquileres-page .alq-kpi-icon { flex-basis: 34px; width: 34px; height: 34px; }
        .alquileres-page .alq-kpi-value { font-size: 1.05rem; }
        .alquileres-page .alq-chips { width: 100%; overflow-x: auto; flex-wrap: nowrap; }
        .alquileres-page .alq-footer { justify-content: center; }
    }
</style>
@stop

@section('content')
@php
    $cajaActiva = !empty($cajaAbiertaUsuario);
@endphp
<div class="container-fluid pt-4 alquileres-page">
    <div class="card card-modern">
        <div class="card-header-modern">
            <div>
                <h1 class="page-title">Gestión de Servicios</h1>
                <p class="page-subtitle">Control de alquileres de salas y ventas</p>
            </div>

            <div class="header-actions">
                <a href="{{ $cajaActiva ? route('alquileres.create') : route('caja.apertura') }}" class="btn-header btn-header-primary {{ $cajaActiva ? '' : 'btn-header-disabled' }}">
                    <i class="fas fa-plus-circle"></i> Nuevo Alquiler
                </a>

                <a href="{{ $cajaActiva ? route('ventas.crear') : route('caja.apertura') }}" class="btn-header btn-header-success {{ $cajaActiva ? '' : 'btn-header-disabled' }}">
                    <i class="fas fa-shopping-cart"></i> Vender Productos
                </a>

                @can('services.view')
                <a href="{{ route('alquiler.export-excel') }}" class="btn-header btn-header-excel" title="Exportar a Excel">
                    <i class="fas fa-file-excel"></i> <span class="d-none d-md-inline">Excel</span>
                </a>
                @endcan
            </div>
        </div>

        <div class="caja-status-banner {{ $cajaActiva ? '' : 'locked' }}">
            <div class="caja-status-copy">
                <i class="fas {{ $cajaActiva ? 'fa-cash-register' : 'fa-lock' }}"></i>
                <div>
                    <div class="caja-status-title">
                        {{ $cajaActiva ? 'Caja abierta para operar' : 'Caja cerrada: operaciones bloqueadas' }}
                    </div>
                    <div class="caja-status-text">
                        @if ($cajaActiva)
                            Responsable: {{ $cajaAbiertaUsuario->usuarioApertura->name ?? 'Usuario' }} ·
                            Apertura: {{ optional($cajaAbiertaUsuario->fecha_apertura)->format('d/m/Y h:i A') }}
                        @else
                            Para crear servicios, vender productos o cobrar, primero debes aperturar tu propia caja.
                        @endif
                    </div>
                </div>
            </div>
            @if ($cajaActiva)
                <a href="{{ route('caja.cierre') }}" class="btn-header btn-header-primary">
                    <i class="fas fa-arrow-right"></i> Ir a Caja
                </a>
            @else
                <a href="{{ route('caja.apertura') }}" class="btn-header btn-header-open-caja">
                    <i class="fas fa-lock-open"></i> Aperturar Ahora
                </a>
            @endif
        </div>

        {{-- Resumen del día --}}
        <div class="cc-grid cc-grid--en-tarjeta">
            <x-kpi-color color="blue" icono="fas fa-film" etiqueta="Servicios hoy" :valor="$resumenHoy['servicios']"
                detalle="Registrados en el día" :href="route('alquileres.index')" />
            <x-kpi-color color="orange" icono="fas fa-play-circle" etiqueta="En curso" :valor="$resumenHoy['en_curso']"
                detalle="En sala o por cobrar" :href="route('alquileres.index', ['estado' => 'pendiente'])" />
            <x-kpi-color color="green" icono="fas fa-check-circle" etiqueta="Cobrados hoy" :valor="$resumenHoy['pagados']"
                detalle="Servicios ya pagados" :href="route('alquileres.index', ['estado' => 'pagado'])" />
            <x-kpi-color color="teal" icono="fas fa-coins" etiqueta="Ingresos hoy" :valor="'S/ ' . number_format($resumenHoy['ingresos'], 2)"
                detalle="Cobrado por servicios" :href="route('caja.reporte-diario')" enlace="Reporte" />
        </div>

        {{-- Filtros --}}
        @php
            $totalConteo = $conteos->sum();
            $chips = [
                null => ['label' => 'Todos', 'count' => $totalConteo],
                'pendiente' => ['label' => 'En curso', 'count' => $conteos['pendiente'] ?? 0],
                'pagado' => ['label' => 'Pagados', 'count' => $conteos['pagado'] ?? 0],
                'cancelado' => ['label' => 'Cancelados', 'count' => $conteos['cancelado'] ?? 0],
            ];
        @endphp
        <form method="GET" action="{{ route('alquileres.index') }}" class="filters-container alq-filters">
            @if ($estado)
                <input type="hidden" name="estado" value="{{ $estado }}">
            @endif
            <div class="filter-input-group">
                <i class="fas fa-search"></i>
                <input type="text" id="tableSearch" name="q" value="{{ $busqueda }}" class="filter-input" placeholder="Buscar por cliente, película, sala o N°…" autocomplete="off">
                @if ($busqueda !== '')
                    <a href="{{ route('alquileres.index', array_filter(['estado' => $estado])) }}" class="alq-clear" title="Limpiar búsqueda"><i class="fas fa-times"></i></a>
                @endif
            </div>

            <div class="alq-chips" role="tablist" aria-label="Filtrar por estado">
                @foreach ($chips as $valor => $chip)
                    @php $valor = $valor === '' ? null : $valor; @endphp
                    <a href="{{ route('alquileres.index', array_filter(['q' => $busqueda, 'estado' => $valor])) }}"
                       class="alq-chip {{ $estado === $valor ? 'active' : '' }}" role="tab" aria-selected="{{ $estado === $valor ? 'true' : 'false' }}">
                        {{ $chip['label'] }} <span class="alq-chip-count">{{ $chip['count'] }}</span>
                    </a>
                @endforeach
            </div>
        </form>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-modern alq-table" id="tablaAlquileres">
                    <thead>
                        <tr>
                            <th>Servicio</th>
                            <th>Cliente</th>
                            <th>Horario</th>
                            <th>Cobro</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($alquileres as $alquiler)
                            @php
                                $entrada = \Carbon\Carbon::parse($alquiler->hora_entrada);
                                $salida = \Carbon\Carbon::parse($alquiler->hora_salida);
                                $minutos = $entrada->diffInMinutes($salida, false);
                                $duracion = $minutos > 0 ? (intdiv($minutos, 60) ? intdiv($minutos, 60) . 'h ' : '') . ($minutos % 60 ? ($minutos % 60) . 'min' : '') : null;
                                $enSalaAhora = $alquiler->estado === 'pendiente'
                                    && optional($alquiler->created_at)->isToday()
                                    && now()->between($entrada, $salida);
                                $nombreCliente = trim((string) $alquiler->cliente) ?: 'Cliente';
                                $iniciales = collect(preg_split('/\s+/', $nombreCliente))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                $tieneDescuento = $alquiler->precio_original !== null && (float) $alquiler->precio_original > (float) $alquiler->precio;
                            @endphp
                            <tr class="{{ $enSalaAhora ? 'is-live' : '' }}">
                                <td>
                                    <div class="alq-service">
                                        <span class="alq-service-icon"><i class="fas fa-film"></i></span>
                                        <div class="alq-service-copy">
                                            <span class="alq-service-title">{{ $alquiler->pelicula->titulo ?? 'Sin título' }}</span>
                                            <span class="alq-service-meta">
                                                #{{ $alquiler->id }} · {{ optional($alquiler->created_at)->format('d/m/Y') }}
                                                @if ($alquiler->sala)
                                                    @if ($alquiler->sala->tipo === 'VIP')
                                                        <span class="badge-modern badge-vip"><i class="fas fa-crown mr-1"></i> VIP {{ $alquiler->sala->nombre }}</span>
                                                    @else
                                                        <span class="badge-modern badge-normal">{{ $alquiler->sala->tipo }} {{ $alquiler->sala->nombre }}</span>
                                                    @endif
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="alq-client">
                                        <span class="alq-avatar">{{ $iniciales }}</span>
                                        <div class="alq-client-copy">
                                            <span class="alq-client-name">{{ $alquiler->cliente }}</span>
                                            @if (!empty($alquiler->is_cumple))
                                                <span class="badge-cumple"><i class="fas fa-birthday-cake mr-1"></i> Cumpleaños</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <div class="alq-time">
                                        <span class="alq-time-range">{{ $entrada->format('h:i A') }} <i class="fas fa-arrow-right"></i> {{ $salida->format('h:i A') }}</span>
                                        @if ($enSalaAhora)
                                            <span class="alq-live"><span class="alq-live-dot"></span> En sala ahora</span>
                                        @elseif ($duracion)
                                            <span class="alq-time-meta"><i class="far fa-clock mr-1"></i>{{ trim($duracion) }}</span>
                                        @endif
                                    </div>
                                </td>

                                <td>
                                    @php
                                        $estadoEtiqueta = [
                                            'pagado' => ['class' => 'status-pagado', 'icon' => 'fa-check-circle', 'label' => 'Pagado'],
                                            'cancelado' => ['class' => 'status-cancelado', 'icon' => 'fa-ban', 'label' => 'Cancelado'],
                                            'pendiente' => ['class' => 'status-pendiente', 'icon' => 'fa-hourglass-half', 'label' => 'En curso'],
                                        ][$alquiler->estado] ?? ['class' => 'status-pendiente', 'icon' => 'fa-circle-notch', 'label' => ucfirst((string) $alquiler->estado)];
                                    @endphp
                                    <div class="alq-cobro">
                                        <span class="alquiler-price">
                                            S/ {{ number_format($alquiler->precio, 2) }}
                                            @if ($tieneDescuento)
                                                <span class="alq-price-original" title="{{ $alquiler->descuento_codigo ? 'Código: ' . $alquiler->descuento_codigo : 'Precio original' }}">S/ {{ number_format($alquiler->precio_original, 2) }}</span>
                                            @endif
                                        </span>
                                        @if ((float) $alquiler->consumo_total > 0)
                                            <span class="alq-consumo"><i class="fas fa-shopping-cart mr-1" aria-hidden="true"></i>+ S/ {{ number_format((float) $alquiler->consumo_total, 2) }} en productos</span>
                                        @endif
                                        <span class="{{ $estadoEtiqueta['class'] }}"><i class="fas {{ $estadoEtiqueta['icon'] }} mr-1"></i> {{ $estadoEtiqueta['label'] }}</span>
                                    </div>
                                </td>

                                <td>
                                    <div class="actions-cell">
                                        @can('services.charge')
                                        @if(! in_array($alquiler->estado, ['pagado', 'cancelado'], true) && empty($alquiler->is_cumple))
                                            @php
                                                $esSuperAdmin = auth()->check() && auth()->user()?->hasRole('super-admin');
                                                $puedeCobrarAlquiler = auth()->check()
                                                    && (
                                                        $esSuperAdmin
                                                        || (
                                                            $cajaActiva
                                                            && (int) auth()->id() === (int) $alquiler->user_id
                                                        )
                                                    );
                                            @endphp
                                            <button class="btn-action-vivid btn-cobrar-vivid btn-cobrar {{ $puedeCobrarAlquiler ? '' : 'btn-action-disabled' }}"
                                                    data-id="{{ $alquiler->id }}"
                                                    data-precio="{{ number_format($alquiler->precio, 2, '.', '') }}"
                                                    data-pelicula="{{ $alquiler->pelicula->titulo ?? '' }}"
                                                    data-cliente="{{ $alquiler->cliente }}"
                                                    data-hora-entrada="{{ $alquiler->hora_entrada }}"
                                                    data-hora-salida="{{ $alquiler->hora_salida }}"
                                                    data-estado="{{ $alquiler->estado }}"
                                                    title="{{ $puedeCobrarAlquiler ? 'Cobrar' : 'Solo el usuario que registró el alquiler puede cobrarlo' }}">
                                                <i class="fas fa-cash-register"></i>
                                            </button>
                                        @endif
                                        @endcan

                                        @can('services.charge')
                                        @if(!empty($alquiler->is_cumple) && $alquiler->is_cumple && $alquiler->estado !== 'cancelado' && ((optional($alquiler->pelicula)->estado !== 'disponible') || (strtolower(optional($alquiler->sala)->estado ?? '') !== 'disponible')))
                                            <button class="btn-action-vivid btn-finalizar-cumple btn-finalizar-cumple-action"
                                                    data-id="{{ $alquiler->id }}"
                                                    data-name="{{ $alquiler->pelicula->titulo ?? 'Alquiler ' . $alquiler->id }}"
                                                    title="Finalizar cumpleaños">
                                                <i class="fas fa-check-double"></i>
                                            </button>
                                        @endif
                                        @endcan

                                        @can('sales.create')
                                        @if ($alquiler->admiteConsumo())
                                            @php $unidadesConsumo = (int) $alquiler->consumo_unidades; @endphp
                                            <a href="{{ route('ventas.crear', ['alquiler' => $alquiler->id]) }}"
                                               class="btn-action-vivid btn-cart-action {{ $cajaActiva ? '' : 'btn-action-disabled' }}"
                                               title="{{ $cajaActiva ? 'Agregar productos a este servicio' : 'Abre caja para vender productos' }}"
                                               aria-label="Agregar productos a este servicio{{ $unidadesConsumo ? ' (' . $unidadesConsumo . ' cargados)' : '' }}">
                                                <i class="fas fa-shopping-cart"></i>
                                                @if ($unidadesConsumo)
                                                    <span class="cart-badge" aria-hidden="true">{{ $unidadesConsumo }}</span>
                                                @endif
                                            </a>
                                        @endif
                                        @endcan

                                        <a href="{{ route('alquileres.show', $alquiler) }}" class="btn-action-vivid btn-view" title="Ver detalle">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        @can('services.view')
                                        <button class="btn-action-vivid btn-ticket" onclick="mostrarPDFTicket({{ $alquiler->id }})" title="Ticket PDF">
                                            <i class="fas fa-receipt"></i>
                                        </button>
                                        @endcan

                                        @can('services.edit')
                                            <a href="{{ route('alquileres.edit', $alquiler) }}" class="btn-action-vivid btn-edit" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        @endcan

                                        @can('services.delete')
                                        <button class="btn-action-vivid btn-delete btnEliminar"
                                                data-id="{{ $alquiler->id }}"
                                                data-name="{{ $alquiler->pelicula->titulo ?? 'Alquiler ' . $alquiler->id }}"
                                                title="Eliminar">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="alq-empty-row">
                                <td colspan="5">
                                    <div class="alq-empty">
                                        <i class="fas {{ ($busqueda !== '' || $estado) ? 'fa-search' : 'fa-film' }}"></i>
                                        @if ($busqueda !== '' || $estado)
                                            <strong>No hay servicios que coincidan</strong>
                                            <span>Prueba con otro término o quita los filtros.</span>
                                            <a href="{{ route('alquileres.index') }}" class="btn-header btn-header-primary mt-2">Quitar filtros</a>
                                        @else
                                            <strong>Aún no hay servicios registrados</strong>
                                            <span>Los alquileres de sala aparecerán aquí.</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div id="noResults" class="alq-empty" style="display: none;">
                    <i class="fas fa-search"></i>
                    <strong>Sin coincidencias en esta página</strong>
                    <span>Presiona Enter para buscar en todos los servicios.</span>
                </div>
            </div>
        </div>

        @if ($alquileres->total() > 0)
        <div class="card-footer alq-footer">
            <span class="alq-footer-info">
                Mostrando <strong>{{ $alquileres->firstItem() }}–{{ $alquileres->lastItem() }}</strong> de <strong>{{ $alquileres->total() }}</strong> servicios
            </span>
            {{ $alquileres->links('pagination::bootstrap-4') }}
        </div>
        @endif
    </div>
</div>

{{-- ========================================================== --}}
{{-- MODALS --}}
{{-- ========================================================== --}}

{{-- Modal PDF --}}
<div class="modal fade" id="modalPDFTicket" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 rounded-3 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-print mr-2"></i> Vista Previa Ticket</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-0" style="height: 80vh;">
                <iframe id="pdfTicketFrame" src="" frameborder="0" style="width:100%; height:100%;"></iframe>
            </div>
        </div>
    </div>
</div>

{{-- MODAL COBRO PRO (Diseño Mejorado y Lista Detallada) --}}
<div class="modal fade" id="modalCobro" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden pv-modal-shell">
            <div class="modal-header text-white px-4 py-3 pv-modal-header">
                <div>
                    <div class="pv-modal-title">
                        <i class="fas fa-cash-register mr-2"></i> Punto de Venta
                    </div>
                    <div class="pv-modal-subtitle">Cobro rápido con efectivo, Yape o Plin.</div>
                </div>
                <button type="button" class="close text-white opacity-100" data-dismiss="modal">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <div class="modal-body p-0">
                <div class="row no-gutters">
                    <div class="col-md-6 pv-payment-pane">
                        <input type="hidden" id="alquiler_id">
                        <input type="hidden" id="precio_hidden">

                        <div class="form-group mb-4">
                            <label class="section-label text-center">Total a cobrar</label>
                            <div class="total-display-card">
                                <input type="text" id="displayTotal" class="form-control form-control-lg font-weight-bold"
                                       readonly value="S/0.00">
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="section-label">Metodo de pago</label>
                            <select id="metodo_pago" class="d-none" onchange="mostrarOpcionesPago()">
                                <option value="efectivo">Efectivo</option>
                                <option value="yape">Yape</option>
                                <option value="plin">Plin</option>
                            </select>
                            <div class="payment-method-grid">
                                <button type="button" class="payment-method-card is-active" data-method="efectivo" onclick="seleccionarMetodoPago('efectivo')">
                                    <span class="method-icon-box cash"><i class="fas fa-money-bill-wave"></i></span>
                                    <span class="method-copy">
                                        <strong>Efectivo</strong>
                                        <small>Con vuelto y monto recibido</small>
                                    </span>
                                </button>
                                <button type="button" class="payment-method-card" data-method="yape" onclick="seleccionarMetodoPago('yape')">
                                    <span class="method-icon-box yape"><i class="fas fa-mobile-alt"></i></span>
                                    <span class="method-copy">
                                        <strong>Yape</strong>
                                        <small>Transferencia al celular</small>
                                    </span>
                                </button>
                                <button type="button" class="payment-method-card" data-method="plin" onclick="seleccionarMetodoPago('plin')">
                                    <span class="method-icon-box plin"><i class="fas fa-paper-plane"></i></span>
                                    <span class="method-copy">
                                        <strong>Plin</strong>
                                        <small>Pago digital inmediato</small>
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div id="pagoEfectivo" class="cash-panel mt-2">
                            <div class="form-group mb-3">
                                <label class="section-label mb-2">Dinero recibido</label>
                                <div class="cash-input-shell">
                                    <span class="cash-currency">S/</span>
                                    <input type="number" id="monto_pagado" class="form-control form-control-lg" placeholder="0.00" step="0.10">
                                </div>
                            </div>
                            
                            <div class="quick-money-grid">
                                <button type="button" class="btn btn-quick-money" onclick="setMonto('exacto', this)">Exacto</button>
                                <button type="button" class="btn btn-quick-money" onclick="setMonto(10, this)">S/10</button>
                                <button type="button" class="btn btn-quick-money" onclick="setMonto(20, this)">S/20</button>
                                <button type="button" class="btn btn-quick-money" onclick="setMonto(50, this)">S/50</button>
                                <button type="button" class="btn btn-quick-money" onclick="setMonto(100, this)">S/100</button>
                            </div>

                            <div id="changeSummary" class="change-summary state-neutral">
                                <div>
                                    <span class="change-caption">Vuelto / Cambio</span>
                                    <div id="changeHelper" class="change-helper">Ingresa el monto recibido para calcular.</div>
                                </div>
                                <span id="vuelto" class="change-amount">S/0.00</span>
                            </div>
                        </div>

                        <div id="pagoDigital" class="digital-panel is-yape mt-2 animate__animated animate__fadeIn" style="display:none;">
                            <div class="digital-panel-top">
                                <div id="digitalMethodIcon" class="digital-mark">
                                    <i class="fas fa-mobile-alt"></i>
                                </div>
                                <div>
                                    <span id="digitalMethodChip" class="digital-chip">Yape</span>
                                    <div id="digitalMethodTitle" class="digital-title">Cobro con Yape</div>
                                    <small id="digitalMethodHint" class="digital-hint">Confirma el abono antes de completar el cobro.</small>
                                </div>
                            </div>
                            <div class="digital-guide">
                                <div class="digital-guide-item"><i class="fas fa-check-circle"></i> Verifica el nombre del titular y el monto.</div>
                                <div class="digital-guide-item"><i class="fas fa-check-circle"></i> Confirma la recepcion en el celular antes de cerrar.</div>
                                <div class="digital-guide-item"><i class="fas fa-check-circle"></i> Usa este modo para pagos sin vuelto ni efectivo.</div>
                            </div>
                            <div class="digital-total-row">
                                <span>Total a confirmar</span>
                                <strong id="digitalTotal">S/0.00</strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 pv-order-pane">
                        <div class="pv-order-title">
                            <div>
                                <span>Detalle de la orden</span>
                                <h6><i class="fas fa-list-alt mr-2"></i>Resumen del servicio</h6>
                            </div>
                            <div class="pv-total-chip">
                                <i class="fas fa-receipt"></i>
                                Ticket listo
                            </div>
                        </div>
                        
                        <div class="summary-card-order mb-3">
                            <div class="summary-row-order">
                                <span>Cliente:</span>
                                <strong id="resumenCliente">-</strong>
                            </div>
                            <div class="summary-row-order">
                                <span>Pelicula:</span>
                                <strong class="is-primary" id="resumenPelicula">-</strong>
                            </div>
                        </div>

                        <h6 class="text-uppercase text-secondary font-weight-bold mt-2 mb-2 ls-1 small">Productos y servicios</h6>
                        
                        {{-- Lista Scrollable Mejorada --}}
                        <div id="listaProductosContainer" style="max-height: 220px; overflow-y: auto; padding-right: 5px;">
                            <div class="text-center text-muted small py-4">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Cargando detalle...
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                            <small class="text-muted text-uppercase font-weight-bold">Total General</small>
                            <span class="font-weight-800 text-dark h4 mb-0">S/ <span id="resumenProductosSubtotal">0.00</span></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- FOOTER --}}
            <div class="modal-footer bg-white border-top py-2 px-3 justify-content-between align-items-center">
                <div class="text-muted small d-none d-md-block">
                    <i class="fas fa-info-circle mr-1"></i> Verifique los datos antes de cobrar.
                </div>
                <div>
                    <button type="button" class="btn btn-outline-secondary px-3 mr-2 rounded-pill font-weight-bold" data-dismiss="modal">Cancelar</button>
                    <button type="button" id="btnConfirmarCobro" class="btn btn-confirmar-cobro mode-efectivo px-4 font-weight-bold shadow rounded-pill" onclick="procesarCobro()">
                        <span class="normal-text"><i class="fas fa-check-circle mr-2"></i> COBRAR</span>
                        <span class="loading-text d-none"><i class="fas fa-spinner fa-spin mr-2"></i> Procesando...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Eliminar --}}
<div class="modal fade" id="modalEliminar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow rounded-3">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirmar eliminación</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body text-center p-4">
                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                <p>Introduce el código de administrador para eliminar:</p>
                <h5 id="alquilerNombre" class="font-weight-bold mb-3"></h5>
                <input type="password" id="codigo_admin" class="form-control text-center rounded-pill" placeholder="Código admin">
                <p id="mensajeError" class="text-danger mt-2 font-weight-bold"></p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary rounded-pill" data-dismiss="modal">Cancelar</button>
                <button type="button" id="confirmarEliminar" class="btn btn-danger px-4 rounded-pill">Sí, eliminar</button>
            </div>
        </div>
    </div>
</div>

@stop

@section('footer')
<div class="float-right d-none d-sm-block text-muted small">
    <b>Sistema POS v2.2</b>
</div>
@stop

@push('js')
<script src="{{ asset('js/espera-yape.js') }}?v={{ filemtime(public_path('js/espera-yape.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    $(function () {
        $('[data-toggle="tooltip"]').tooltip();

        // BUSCADOR RÁPIDO
        $("#tableSearch").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            var hasResult = false;
            $("#tablaAlquileres tbody tr").filter(function() {
                var match = $(this).text().toLowerCase().indexOf(value) > -1;
                $(this).toggle(match);
                if(match) hasResult = true;
            });
            $("#noResults").toggle(!hasResult);
        });

        // ELIMINAR
        let currentId = null;
        $(document).on('click', '.btnEliminar', function(e) {
            e.preventDefault();
            currentId = $(this).data('id');
            $('#alquilerNombre').text($(this).data('name') || '');
            $('#codigo_admin').val('');
            $('#mensajeError').text('');
            $('#modalEliminar').modal('show');
        });

        $('#confirmarEliminar').on('click', async function(){
            const codigo = $('#codigo_admin').val().trim();
            if (!codigo) { $('#mensajeError').text('Ingresa el código.'); return; }
            try {
                const res = await fetch(`/alquileres/${currentId}/eliminar`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: JSON.stringify({ codigo_admin: codigo })
                });
                const data = await res.json();
                if (!res.ok) { $('#mensajeError').text(data.error || 'Error al eliminar.'); return; }
                $('#modalEliminar').modal('hide');
                Swal.fire('Eliminado', data.success, 'success').then(()=>location.reload());
            } catch (err) {
                $('#mensajeError').text('Error en la petición.');
            }
        });

        // COBRAR
        $(document).on('click', '.btn-cobrar', function(e){
            e.preventDefault();
            const $btn = $(this);
            const data = {
                id: $btn.data('id'),
                precio: parseFloat($btn.data('precio') || 0),
                pelicula: $btn.data('pelicula') || '',
                cliente: $btn.data('cliente') || '',
                horaEntrada: $btn.data('hora-entrada'),
                horaSalida: $btn.data('hora-salida'),
                estado: $btn.data('estado')
            };
            abrirModalCobro(data);
        });

        // Con ?cobrar=ID en la dirección, el cobro de ese servicio se abre solo
        const parametrosCobro = new URLSearchParams(window.location.search);
        const idCobroDirecto = parseInt(parametrosCobro.get('cobrar'), 10);
        if (idCobroDirecto) {
            $(`.btn-cobrar[data-id="${idCobroDirecto}"]`).not('.btn-action-disabled').first().trigger('click');
        }

        $(document).on('click', '.btn-finalizar-cumple-action', function(e) {
            e.preventDefault();
            const id = $(this).data('id');
            const nombre = $(this).data('name') || 'este servicio';

            Swal.fire({
                title: 'Finalizar cumpleaños',
                text: `Se liberara la pelicula y la sala de ${nombre}.`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#6f42c1',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Si, finalizar',
                cancelButtonText: 'Cancelar'
            }).then(async (result) => {
                if (!result.isConfirmed) {
                    return;
                }

                try {
                    const res = await fetch(`/alquileres/${id}/finalizar-cumple`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json'
                        }
                    });

                    const data = await res.json();
                    if (!res.ok) {
                        Swal.fire('Error', data.error || 'Error al finalizar.', 'error');
                        return;
                    }

                    Swal.fire('Finalizado', data.success, 'success').then(() => location.reload());
                } catch (err) {
                    Swal.fire('Error', 'Error en la peticion.', 'error');
                }
            });
        });

        document.getElementById('monto_pagado').addEventListener('input', function() {
            clearQuickMoneySelection();
            calcularCambio();
        });

        // ATAJO TECLADO
        $(document).on('keydown', function(e) {
            if ($('#modalCobro').hasClass('show')) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    procesarCobro();
                }
            }
        });
    });

    function abrirModalCobro(data) {
        document.getElementById('alquiler_id').value = data.id;
        document.getElementById('monto_pagado').value = '';
        clearQuickMoneySelection();
        document.getElementById('vuelto').textContent = 'S/0.00';
        document.getElementById('changeHelper').textContent = 'Ingresa el monto recibido para calcular.';
        document.getElementById('changeSummary').className = 'change-summary state-neutral';
        seleccionarMetodoPago('efectivo');
        
        resetBotonCobro();

        document.getElementById('resumenPelicula').textContent = data.pelicula;
        document.getElementById('resumenCliente').textContent = data.cliente;

        actualizarTotalUI(data.precio);
        
        $('#listaProductosContainer').html('<div class="text-center text-muted small py-4"><i class="fas fa-circle-notch fa-spin mr-2"></i> Cargando detalle...</div>');
        $('#modalCobro').modal('show');
        setTimeout(() => document.getElementById('monto_pagado').focus(), 500);

        $.ajax({
            url: `/alquileres/${data.id}/productos-subtotal`,
            method: 'GET',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            success: function (res) {
                if (res.success) {
                    const subtotal = parseFloat(res.subtotal) || 0;
                    const totalFinal = data.precio + subtotal;
                    $('#resumenProductosSubtotal').text(totalFinal.toFixed(2)); // Mostrar total final en el resumen
                    actualizarTotalUI(totalFinal);
                    renderizarProductos(res.items, data.precio); 
                }
            },
            error: function() {
                $('#listaProductosContainer').html('<div class="alert alert-danger small m-2">Error cargando datos</div>');
            }
        });
    }

    // --- NUEVA FUNCIÓN DE RENDERIZADO DETALLADO ---
    function renderizarProductos(items, precioAlquiler) {
        const container = $('#listaProductosContainer');
        const esc = (texto) => $('<div>').text(texto).html();
        container.empty();
        
        // 1. Elemento Principal: Alquiler Sala
        let html = `
            <div class="product-item animate__animated animate__fadeInLeft">
                <div class="d-flex align-items-center flex-grow-1">
                    <div class="product-icon bg-primary text-white">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <div class="product-info">
                        <span class="product-name">Alquiler de Sala</span>
                        <span class="product-qty">Servicio Base</span>
                    </div>
                </div>
                <div class="product-price text-primary">S/${precioAlquiler.toFixed(2)}</div>
            </div>
        `;

        // 2. Productos Adicionales
        if (items && items.length > 0) {
            items.forEach(item => {
                html += `
                    <div class="product-item animate__animated animate__fadeInLeft" style="animation-delay: 0.1s">
                        <div class="d-flex align-items-center flex-grow-1">
                            <div class="product-icon">
                                <i class="fas fa-box-open"></i>
                            </div>
                            <div class="product-info">
                                <span class="product-name">${esc(item.nombre)}</span>
                                <span class="product-qty">${item.cantidad > 0 ? 'Cantidad: x' + item.cantidad : 'Cupón aplicado'}</span>
                            </div>
                        </div>
                        <div class="product-price">${item.line_total < 0 ? '- ' : ''}S/${Math.abs(item.line_total).toFixed(2)}</div>
                    </div>
                `;
            });
        }
        container.html(html);
    }

    function actualizarTotalUI(monto) {
        document.getElementById('precio_hidden').value = monto.toFixed(2);
        document.getElementById('displayTotal').value = 'S/' + monto.toFixed(2);
        document.getElementById('digitalTotal').textContent = 'S/' + monto.toFixed(2);
        calcularCambio();
    }

    function seleccionarMetodoPago(metodo) {
        document.getElementById('metodo_pago').value = metodo;
        mostrarOpcionesPago();
    }

    function clearQuickMoneySelection() {
        document.querySelectorAll('.btn-quick-money').forEach((button) => button.classList.remove('active'));
    }

    function setMonto(valor, button = null) {
        clearQuickMoneySelection();
        if(valor === 'exacto') {
            const total = document.getElementById('precio_hidden').value;
            document.getElementById('monto_pagado').value = total;
        } else {
            document.getElementById('monto_pagado').value = valor.toFixed(2);
        }
        if (button) {
            button.classList.add('active');
        }
        calcularCambio();
    }

    function calcularCambio() {
        const total = parseFloat(document.getElementById('precio_hidden').value) || 0;
        const pagado = parseFloat(document.getElementById('monto_pagado').value) || 0;
        const vuelto = pagado - total;
        const vueltoEl = document.getElementById('vuelto');
        const helperEl = document.getElementById('changeHelper');
        const summaryEl = document.getElementById('changeSummary');

        vueltoEl.className = 'change-amount';

        if(pagado > 0 && vuelto >= 0) {
            vueltoEl.textContent = 'S/' + vuelto.toFixed(2);
            vueltoEl.style.color = '#15803d';
            helperEl.textContent = 'Cambio listo para entregar.';
            summaryEl.className = 'change-summary state-positive';
        } else if (vuelto < 0) {
            vueltoEl.textContent = 'Falta S/' + Math.abs(vuelto).toFixed(2);
            vueltoEl.style.color = '#dc2626';
            helperEl.textContent = 'El monto recibido aun no cubre el total.';
            summaryEl.className = 'change-summary state-missing';
        } else {
            vueltoEl.textContent = 'S/0.00';
            vueltoEl.style.color = '#475569';
            helperEl.textContent = 'Ingresa el monto recibido para calcular.';
            summaryEl.className = 'change-summary state-neutral';
        }
    }

    function mostrarOpcionesPago() {
        let metodo = document.getElementById("metodo_pago").value;
        const esEfectivo = metodo === "efectivo";
        const digitalPanel = document.getElementById("pagoDigital");
        const actionButton = document.getElementById('btnConfirmarCobro');
        const normalText = actionButton.querySelector('.normal-text');

        document.getElementById("pagoEfectivo").style.display = metodo === "efectivo" ? "block" : "none";
        digitalPanel.style.display = esEfectivo ? "none" : "block";

        document.querySelectorAll('.payment-method-card').forEach((card) => {
            card.classList.toggle('is-active', card.dataset.method === metodo);
        });

        actionButton.classList.remove('mode-efectivo', 'mode-yape', 'mode-plin');

        if (metodo === "yape") {
            digitalPanel.classList.remove('is-plin');
            digitalPanel.classList.add('is-yape');
            document.getElementById('digitalMethodChip').textContent = 'Yape';
            document.getElementById('digitalMethodTitle').textContent = 'Cobro con Yape';
            document.getElementById('digitalMethodHint').textContent = 'Al pulsar, el sistema espera el Yape de este monto y cobra solo cuando llegue.';
            document.getElementById('digitalMethodIcon').innerHTML = '<i class="fas fa-mobile-alt"></i>';
            normalText.innerHTML = '<i class="fas fa-mobile-alt mr-2"></i> ESPERAR YAPE';
            actionButton.classList.add('mode-yape');
        } else if (metodo === "plin") {
            digitalPanel.classList.remove('is-yape');
            digitalPanel.classList.add('is-plin');
            document.getElementById('digitalMethodChip').textContent = 'Plin';
            document.getElementById('digitalMethodTitle').textContent = 'Cobro con Plin';
            document.getElementById('digitalMethodHint').textContent = 'Confirma el deposito en Plin antes de cerrar la venta.';
            document.getElementById('digitalMethodIcon').innerHTML = '<i class="fas fa-paper-plane"></i>';
            normalText.innerHTML = '<i class="fas fa-check-circle mr-2"></i> CONFIRMAR PLIN';
            actionButton.classList.add('mode-plin');
        } else {
            normalText.innerHTML = '<i class="fas fa-check-circle mr-2"></i> COBRAR';
            actionButton.classList.add('mode-efectivo');
            setTimeout(() => document.getElementById('monto_pagado').focus(), 100);
        }
    }

    let cobroRealizado = false;

    function terminarCobro() {
        location.reload();
    }

    function procesarCobro() {
        const $btn = $('#btnConfirmarCobro');
        if ($btn.prop('disabled')) return;

        let id = document.getElementById('alquiler_id').value;
        let metodo = document.getElementById("metodo_pago").value;
        let precio = parseFloat(document.getElementById('precio_hidden').value);
        let montoPagado = parseFloat(document.getElementById('monto_pagado').value) || 0;

        if (metodo === "efectivo" && montoPagado < precio) {
            Swal.fire({ icon: 'warning', title: 'Monto insuficiente', text: 'El dinero recibido es menor al total.', confirmButtonColor: '#ffc107' });
            return;
        }

        // Yape: se espera a que el pago llegue al celular de caja y se cobra solo
        if (metodo === "yape" && window.EsperaYape) {
            const enviarYape = (yapeId) => new Promise((resolve, reject) => {
                const datos = { metodo_pago: 'yape', _token: CSRF_TOKEN };
                if (yapeId) datos.yape_id = yapeId;
                $.ajax({ url: `/alquileres/cobrar/${id}`, type: 'POST', data: datos })
                    .done(resolve)
                    .fail(function (xhr) {
                        const error = new Error(xhr.responseJSON?.mensaje || xhr.responseJSON?.message || 'Error al procesar');
                        error.yapeNoDisponible = !!xhr.responseJSON?.yape_no_disponible;
                        reject(error);
                    });
            });
            EsperaYape.iniciar({
                monto: precio,
                url: '{{ route('yapes.esperar') }}',
                alCobrar: (yape) => enviarYape(yape.id).then(cobroExitoso),
                alCobrarSinYape: () => enviarYape(null).then(cobroExitoso),
            });
            return;
        }

        $btn.prop('disabled', true);
        $btn.find('.normal-text').addClass('d-none');
        $btn.find('.loading-text').removeClass('d-none');

        let data = { metodo_pago: metodo, _token: CSRF_TOKEN };
        if (metodo === "efectivo") data.monto = montoPagado;

        $.ajax({
            url: `/alquileres/cobrar/${id}`,
            type: 'POST',
            data: data,
            success: cobroExitoso,
            error: function(xhr) {
                resetBotonCobro();
                Swal.fire('Error', xhr.responseJSON?.mensaje || xhr.responseJSON?.message || 'Error al procesar', 'error');
            }
        });
    }

    function cobroExitoso() {
        const id = document.getElementById('alquiler_id').value;
        cobroRealizado = true;
        $('#modalCobro').modal('hide');
        Swal.fire({
            icon: 'success',
            title: '¡Venta Exitosa!',
            text: '¿Deseas imprimir el ticket ahora?',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-print"></i> Sí, Imprimir',
            cancelButtonText: 'No, cerrar',
            confirmButtonColor: '#28a745'
        }).then((result) => {
            if (result.isConfirmed) {
                mostrarPDFTicket(id);
                $('#modalPDFTicket').on('hidden.bs.modal', terminarCobro);
            } else {
                terminarCobro();
            }
        });
    }

    function resetBotonCobro() {
        const $btn = $('#btnConfirmarCobro');
        $btn.prop('disabled', false);
        $btn.find('.normal-text').removeClass('d-none');
        $btn.find('.loading-text').addClass('d-none');
    }

    function mostrarPDFTicket(id) {
        const url = `/alquileres/ticket/${id}`;
        document.getElementById('pdfTicketFrame').src = url;
        $('#modalPDFTicket').modal('show');
    }
</script>
@endpush

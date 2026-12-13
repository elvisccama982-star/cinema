@extends('layouts.admin')

@section('title', 'Punto de Venta')

@section('css')
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.4.8/sweetalert2.min.css" rel="stylesheet" />

<style>
    :root {
        --primary-color: #4361ee;
        --secondary-color: #3bc14a;
        --accent-color: #f72585;
        --danger-color: #e63946;
        --light-bg: #f8f9fa;
        --dark-bg: #212529;
        --card-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        --border-radius: 12px;
        --text-primary: #333;
        --text-secondary: #6c757d;
    }
    
    body {
        background-color: var(--hp-surface-2);
        font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    .pos-container {
        padding: 20px;
    }
    
    .card-main {
        border: none;
        border-radius: var(--border-radius);
        box-shadow: var(--card-shadow);
        transition: var(--transition);
        overflow: hidden;
        background-color: white;
        margin-bottom: 24px;
    }
    
    .card-main:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
    }
    
    .card-header-custom {
        background: linear-gradient(120deg, var(--hp-surface), var(--hp-surface-2));
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        padding: 18px 22px;
        display: flex;
        align-items: center;
    }
    
    .title-section {
        color: var(--primary-color);
        font-weight: 700;
        margin-bottom: 0;
        font-size: 1.35rem;
        letter-spacing: -0.5px;
    }
    
    .title-section i {
        background: linear-gradient(45deg, var(--primary-color), #4895ef);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-right: 10px;
    }
    
    /* Productos */
    .products-container {
        max-height: 72vh;
        overflow-y: auto;
        padding-right: 10px;
        padding-left: 5px;
    }

    .products-container::-webkit-scrollbar {
        width: 6px;
    }

    .products-container::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .products-container::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 10px;
    }

    .products-container::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    .product-card {
        background: white;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        transition: var(--transition);
        height: 100%;
        border: 1px solid rgba(0, 0, 0, 0.04);
    }
    
    .product-card:hover {
        transform: translateY(-5px) scale(1.02);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.12);
    }
    
    .product-img-container {
    position: relative;
    height: 180px; /* antes 160px */
    overflow: hidden;
}
    .product-img {
        height: 100%;
        width: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    
    .product-card:hover .product-img {
        transform: scale(1.08);
    }
    
    .product-stock-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        z-index: 5;
    }
    
    .stock-available {
        background-color: rgba(46, 213, 115, 0.85);
        color: white;
    }
    
    .stock-out {
        background-color: rgba(235, 59, 90, 0.85);
        color: white;
    }
    
    .product-info {
        padding: 15px;
    }
    
    .product-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--text-primary);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-bottom: 8px;
    }
    
    .product-price {
        color: var(--primary-color);
        font-weight: 700;
        font-size: 1.25rem;
        display: block;
        margin-bottom: 12px;
    }
    
    .btn-add-cart {
        background: linear-gradient(45deg, var(--secondary-color), #4cc94e);
        border: none;
        border-radius: 30px;
        padding: 10px 20px;
        font-weight: 600;
        color: white;
        transition: all 0.3s;
        width: 100%;
        box-shadow: 0 4px 8px rgba(46, 213, 115, 0.2);
    }
    
    .btn-add-cart:hover {
        background: linear-gradient(45deg, #4cc94e, #5dda60);
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(46, 213, 115, 0.3);
    }
    
    .btn-add-cart:disabled {
        background: #e2e2e2;
        color: var(--hp-muted);
        box-shadow: none;
        cursor: not-allowed;
    }
    
    /* Carrito */
    .cart-section {
        background: white;
        border-radius: var(--border-radius);
        box-shadow: var(--card-shadow);
        transition: var(--transition);
        height: 100%;
    }
    
    .cart-container {
        max-height: 40vh;
        overflow-y: auto;
        padding: 10px;
    }
    
    .cart-container::-webkit-scrollbar {
        width: 6px;
    }
    
    .cart-container::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    
    .cart-container::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 10px;
    }
    
    .cart-item {
        background: #f8fafd;
        border-left: 4px solid var(--secondary-color);
        margin-bottom: 12px;
        border-radius: 10px;
        padding: 14px;
        transition: var(--transition);
        animation: fadeIn 0.3s ease-in-out;
    }
    
    .cart-item:hover {
        background-color: #f0f4f9;
        transform: translateX(4px);
    }
    
    .cart-item-title {
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 5px;
    }
    
    .cart-item-price {
        font-size: 0.9rem;
        color: var(--text-secondary);
    }
    
    .cart-item-subtotal {
        font-weight: 700;
        color: var(--primary-color);
    }
    
    .btn-remove-item {
        background-color: rgba(230, 57, 70, 0.1);
        border: none;
        color: var(--danger-color);
        border-radius: 6px;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }
    
    .btn-remove-item:hover {
        background-color: var(--danger-color);
        color: white;
    }
    
    .empty-cart {
        text-align: center;
        padding: 30px 0;
        color: var(--text-secondary);
    }
    
    .empty-cart i {
        font-size: 3rem;
        margin-bottom: 15px;
        color: #d1d1d1;
    }
    
    .total-display {
        background: linear-gradient(to right, var(--hp-surface-2), #f0f4f9);
        padding: 18px;
        border-radius: 10px;
        font-size: 1.3rem;
        font-weight: 600;
        margin-top: 15px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }
    
    .total-label {
        color: var(--text-primary);
    }
    
    .total-amount {
        color: var(--primary-color);
        font-weight: 700;
    }
    
    /* Payment section */
    .payment-section {
        background-color: white;
        border-radius: var(--border-radius);
        padding: 20px;
    }
    
    .form-label {
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: 8px;
    }
    
    .input-payment {
        border-radius: 8px;
        padding: 12px 15px;
        border: 1px solid var(--hp-border);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
        font-size: 1.1rem;
        transition: all 0.2s;
    }
    
    .input-payment:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);
    }
    
    .input-group-text {
        background-color: var(--hp-surface-2);
        border-color: var(--hp-border);
        color: var(--text-secondary);
        font-weight: 600;
    }
    
    .change-display {
        background-color: #f0f9f0;
        padding: 14px;
        border-radius: 8px;
        margin-top: 15px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .change-label {
        font-weight: 600;
        color: var(--text-primary);
    }
    
    .change-amount {
        font-weight: 700;
        color: var(--secondary-color);
    }
    
    .change-amount.negative {
        color: var(--danger-color);
    }
    
    /* Customer section */
    .select2-container--default .select2-selection--single {
            height: 50px !important;
    border-radius: 8px !important;
    border: 1px solid var(--hp-border) !important;
    padding: 10px 15px !important;
    font-size: 1.1rem !important;
    line-height: 28px !important;

    }
    
    .select2-container--default .select2-selection--single .select2-selection__arrow {
         padding-left: 0px !important;
    padding-right: 20px !important;
    line-height: 28px !important;
    }
    
    .select2-dropdown {
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        border: 1px solid #eaeaea;
    }
    
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background-color: var(--primary-color);
    }
    
    /* Search bar */
    .search-box {
        position: relative;
        margin-bottom: 25px;
    }
    
    .search-input {
        padding: 14px 20px 14px 50px;
        border-radius: 30px;
        border: 1px solid #eaeaea;
        font-size: 1.1rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        transition: all 0.3s;
    }
    
    .search-input:focus {
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
        border-color: var(--primary-color);
    }
    
    .search-icon {
        position: absolute;
        top: 15px;
        left: 20px;
        color: var(--text-secondary);
        font-size: 1.2rem;
    }
    
    /* Bottom buttons */
    .btn-checkout {
        background: linear-gradient(45deg, var(--primary-color), #4895ef);
        border: none;
        padding: 16px;
        font-size: 1.2rem;
        font-weight: 700;
        border-radius: 12px;
        color: white;
        transition: all 0.3s;
        box-shadow: 0 6px 16px rgba(67, 97, 238, 0.3);
        letter-spacing: 0.5px;
    }
    
    .btn-checkout:hover:not(:disabled) {
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(67, 97, 238, 0.4);
    }
    
    .btn-checkout:active:not(:disabled) {
        transform: translateY(1px);
    }
    
    .btn-checkout:disabled {
        background: linear-gradient(45deg, #a8b1e6, #b5c5f1);
        cursor: not-allowed;
        box-shadow: none;
    }
    
    .btn-checkout i {
        margin-right: 10px;
    }
    
    /* Product categories - New feature */
    .category-pills {
        display: flex;
        overflow-x: auto;
        padding: 10px 0;
        margin-bottom: 20px;
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
    
    .category-pills::-webkit-scrollbar {
        display: none;
    }
    
    .category-pill {
        padding: 8px 18px;
        background-color: var(--hp-surface-2);
        border-radius: 30px;
        margin-right: 10px;
        font-weight: 500;
        font-size: 0.9rem;
        color: var(--text-secondary);
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid transparent;
    }
    
    .category-pill:hover, .category-pill.active {
        background-color: white;
        color: var(--primary-color);
        border-color: var(--primary-color);
        box-shadow: 0 2px 8px rgba(67, 97, 238, 0.15);
    }
    
    /* Quantity controls - New feature */
    .quantity-control {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-top: 8px;
    }
    
    .btn-quantity {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: none;
        background-color: #f0f4f9;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        transition: all 0.2s;
    }
    
    .btn-quantity:hover {
        background-color: var(--primary-color);
        color: white;
    }
    
    .quantity-value {
        width: 40px;
        text-align: center;
        font-weight: 600;
        font-size: 1rem;
    }
    
    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    .pulse-animation {
        animation: pulse 1s infinite;
    }
    
    /* Responsive */
    @media (max-width: 992px) {
        .pos-container {
            padding: 15px;
        }
        
        .product-img-container {
            height: 140px;
        }
        
        .products-container {
            max-height: 60vh;
        }
        
        .cart-container {
            max-height: 30vh;
        }
        
        .btn-checkout {
            padding: 14px;
            font-size: 1.1rem;
        }
    }
    
    @media (max-width: 768px) {
        .pos-container {
            padding: 10px;
        }
        
        .product-img-container {
            height: 120px;
        }
        
        .products-container {
            max-height: 50vh;
        }
        
        .title-section {
            font-size: 1.2rem;
        }
        
        .product-title {
            font-size: 1rem;
        }
        
        .product-price {
            font-size: 1.1rem;
        }
    }
    /* ==========================================================
       Punto de venta: composición SaaS alineada al panel hotelero
       Mantiene los ids, eventos y formularios existentes.
       ========================================================== */
    .pos-container {
        padding: 18px 24px 30px;
    }

    .pos-container .card-main,
    .pos-container .cart-section,
    .pos-container .payment-section {
        overflow: hidden;
        border: 1px solid var(--hp-border) !important;
        border-radius: var(--hp-radius-lg) !important;
        background: var(--hp-surface) !important;
        box-shadow: var(--hp-shadow) !important;
    }

    .pos-container .card-main:hover { transform: none; box-shadow: var(--hp-shadow) !important; }

    .pos-container .card-header-custom {
        min-height: 64px;
        padding: 18px 22px;
        border-bottom: 1px solid var(--hp-border);
        background: var(--hp-surface) !important;
    }

    .pos-container .title-section {
        color: var(--hp-ink) !important;
        font-size: 1.12rem;
        font-weight: 800;
        letter-spacing: -.02em;
    }

    .pos-container .title-section i {
        margin-right: 9px;
        color: var(--hp-primary) !important;
        background: none;
        -webkit-text-fill-color: currentColor;
    }

    .pos-container .card-body { padding: 20px 22px !important; }

    .pos-container .search-box { margin-bottom: 14px; }
    .pos-container .search-box .search-icon { top: 14px; left: 15px; color: var(--hp-muted); font-size: .86rem; }
    .pos-container .search-input {
        min-height: 42px;
        padding: 10px 14px 10px 40px;
        border: 1px solid var(--hp-border);
        border-radius: 10px;
        background: var(--hp-surface-2);
        color: var(--hp-ink);
        box-shadow: none;
        font-size: .8rem;
    }

    .pos-container .search-input:focus { border-color: var(--hp-primary); box-shadow: var(--hp-focus); background: var(--hp-surface); }
    .pos-container .search-input::placeholder { color: var(--hp-muted); }

    .pos-container .category-pills { gap: 7px; padding: 4px 0 16px; margin-bottom: 0; }
    .pos-container .category-pill {
        margin-right: 0;
        padding: 7px 12px;
        border: 1px solid var(--hp-border);
        border-radius: 9px;
        background: var(--hp-surface-2);
        color: var(--hp-muted);
        font-size: .7rem;
        font-weight: 750;
    }

    .pos-container .category-pill:hover,
    .pos-container .category-pill.active {
        border-color: var(--hp-primary);
        background: var(--hp-accent-soft);
        color: var(--hp-primary);
        box-shadow: none;
    }

    .pos-container .products-container {
        max-height: 68vh;
        padding: 2px 5px 4px 0;
        scrollbar-color: var(--hp-primary) transparent;
    }

    .pos-container .product-card {
        overflow: hidden;
        border: 1px solid var(--hp-border);
        border-radius: 14px;
        background: var(--hp-surface);
        box-shadow: none;
    }

    .pos-container .product-card:hover { transform: translateY(-2px); border-color: rgba(var(--hp-primary-rgb), .32); box-shadow: 0 8px 18px rgba(15, 23, 42, .08); }
    .pos-container .product-img-container { height: 148px; background: var(--hp-surface-2); }
    .pos-container .product-img { transition: transform 180ms ease; }
    .pos-container .product-card:hover .product-img { transform: scale(1.03); }
    .pos-container .product-stock-badge { top: 9px; right: 9px; padding: 5px 8px; border-radius: 7px; font-size: .63rem; box-shadow: none; }
    .pos-container .stock-available { background: var(--hp-success-soft); color: var(--hp-success); }
    .pos-container .stock-out { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .pos-container .product-info { padding: 13px; }
    .pos-container .product-title { margin-bottom: 6px; color: var(--hp-ink); font-size: .82rem; font-weight: 750; }
    .pos-container .product-price { margin-bottom: 11px; color: var(--hp-primary); font-size: 1rem; font-weight: 800; }

    .pos-container .btn-add-cart {
        min-height: 35px;
        padding: 8px 12px;
        border: 1px solid var(--hp-primary);
        border-radius: 9px;
        background: var(--hp-primary);
        color: #fff;
        box-shadow: none;
        font-size: .72rem;
    }

    .pos-container .btn-add-cart:hover { background: var(--hp-primary-dark); transform: translateY(-1px); box-shadow: 0 5px 12px rgba(var(--hp-primary-rgb), .18); }
    .pos-container .btn-add-cart:disabled { border-color: var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); }

    .pos-container .cart-section { height: auto; }
    .pos-container .cart-container { max-height: 42vh; padding: 14px 0 4px; scrollbar-color: var(--hp-primary) transparent; }
    .pos-container .empty-cart { padding: 34px 12px; color: var(--hp-muted); }
    .pos-container .empty-cart i { margin-bottom: 12px; color: var(--hp-primary); opacity: .45; }
    .pos-container .cart-item { margin-bottom: 8px; padding: 11px 12px; border: 1px solid var(--hp-border); border-left: 3px solid var(--hp-success); border-radius: 10px; background: var(--hp-surface-2); }
    .pos-container .cart-item:hover { background: var(--hp-accent-soft); transform: none; }
    .pos-container .cart-item-title { color: var(--hp-ink); font-size: .78rem; }
    .pos-container .cart-item-price { color: var(--hp-muted); font-size: .7rem; }
    .pos-container .cart-item-subtotal { color: var(--hp-success); font-size: .78rem; }
    .pos-container .btn-remove-item { width: 28px; height: 28px; border-radius: 8px; background: var(--hp-danger-soft); color: var(--hp-danger); }
    .pos-container .btn-remove-item:hover { background: var(--hp-danger); color: #fff; }
    .pos-container .btn-quantity { width: 26px; height: 26px; background: var(--hp-surface); border: 1px solid var(--hp-border); color: var(--hp-muted); }
    .pos-container .btn-quantity:hover { background: var(--hp-primary); color: #fff; }
    .pos-container .quantity-value { width: 28px; color: var(--hp-ink); font-size: .78rem; }

    .pos-container .total-display {
        margin-top: 12px;
        padding: 14px 15px;
        border: 1px solid rgba(var(--hp-primary-rgb), .16);
        border-radius: 12px;
        background: var(--hp-accent-soft);
        box-shadow: none;
        font-size: 1rem;
    }

    .pos-container .total-label { color: var(--hp-muted); font-size: .76rem; }
    .pos-container .total-amount { color: var(--hp-primary); font-size: 1.25rem; font-variant-numeric: tabular-nums; }

    .pos-container .form-label { color: var(--hp-ink); font-size: .72rem; font-weight: 800; }
    .pos-container .select2-container--default .select2-selection--single,
    .pos-container .input-payment,
    .pos-container .form-control,
    .pos-container .select2-dropdown {
        border-color: var(--hp-border) !important;
        background: var(--hp-control-bg) !important;
        color: var(--hp-ink) !important;
        box-shadow: none;
    }

    .pos-container .select2-container--default .select2-selection--single { height: 42px !important; border-radius: 10px !important; padding: 6px 12px !important; font-size: .78rem !important; }
    .pos-container .input-payment { min-height: 42px; border-radius: 10px; padding: 10px 12px; font-size: .8rem; }
    .pos-container .input-payment:focus { border-color: var(--hp-primary) !important; box-shadow: var(--hp-focus); }
    .pos-container .input-group-text { border-color: var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); }
    .pos-container .change-display { padding: 12px; border: 1px solid rgba(22, 163, 74, .18); border-radius: 10px; background: var(--hp-success-soft); }
    .pos-container .change-label { color: var(--hp-muted); font-size: .72rem; }
    .pos-container .change-amount { color: var(--hp-success); font-size: .9rem; }
    .pos-container .change-amount.negative { color: var(--hp-danger); }

    .pos-container .btn-checkout {
        min-height: 46px;
        padding: 12px 16px;
        border: 1px solid var(--hp-primary);
        border-radius: 10px;
        background: var(--hp-primary);
        box-shadow: 0 7px 16px rgba(var(--hp-primary-rgb), .18);
        font-size: .82rem;
    }

    .pos-container .btn-checkout:hover:not(:disabled) { transform: translateY(-1px); background: var(--hp-primary-dark); box-shadow: 0 10px 20px rgba(var(--hp-primary-rgb), .22); }
    .pos-container .btn-checkout:disabled { background: var(--hp-muted); border-color: var(--hp-muted); opacity: .55; }

    .pos-container #promotion-summary { border: 1px solid var(--hp-border); border-radius: 10px; background: var(--hp-surface-2); }
    .pos-container #promotion-summary .change-label { color: var(--hp-muted); }

    html[data-hp-theme="dark"] .pos-container .product-card:hover,
    body.dark-mode .pos-container .product-card:hover { background: var(--hp-surface-2); }
    html[data-hp-theme="dark"] .pos-container .cart-item,
    body.dark-mode .pos-container .cart-item { background: var(--hp-surface-2); }

    @media (max-width: 991.98px) {
        .pos-container { padding: 14px 18px 26px; }
        .pos-container .products-container { max-height: none; }
        .pos-container .cart-container { max-height: 34vh; }
    }

    @media (max-width: 575.98px) {
        .pos-container { padding: 10px 12px 22px; }
        .pos-container .card-header-custom { padding: 16px; }
        .pos-container .card-body { padding: 16px !important; }
        .pos-container .product-img-container { height: 132px; }
        .pos-container .product-title { font-size: .76rem; }
        .pos-container .category-pills { padding-bottom: 12px; }
    }

    /* Ajustes del punto de venta */
    .pos-container .product-img-container { display: grid; place-items: center; background: var(--hp-surface-2); }
    .pos-container .product-img { position: absolute; inset: 0; z-index: 1; }
    .pos-container .product-stock-badge { z-index: 2; }
    .pos-container .product-img-fallback { color: var(--hp-muted); font-size: 2rem; opacity: .5; }
    .pos-container .product-card.is-expired { opacity: .6; }
    .pos-container .product-card.is-expired .product-stock-badge { background: var(--hp-danger) !important; color: #fff !important; }
    .pos-container .pos-no-results { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 36px 16px; color: var(--hp-muted); text-align: center; }
    .pos-container .pos-no-results i { font-size: 1.5rem; opacity: .6; }
    .pos-container .cart-count { display: inline-flex; align-items: center; justify-content: center; min-width: 22px; height: 22px; margin-left: 8px; padding: 0 7px; border-radius: 999px; background: var(--hp-primary); color: #fff; font-size: .72rem; font-weight: 800; }

    /* Panel de cobro */
    .pos-container [hidden] { display: none !important; }
    .pos-container .products-container { max-height: none; overflow: visible; }
    .pos-container .pv-panel { display: flex; flex-direction: column; margin-bottom: 0; scroll-margin-top: 84px; }
    .pos-container .pv-panel .card-header-custom { flex: none; min-height: 0; padding: 14px 18px; }
    .pv-seccion { flex: none; padding: 12px 18px; }
    .pv-seccion + .pv-seccion { border-top: 1px solid var(--hp-border); }

    .pv-segmento { display: grid; grid-template-columns: 1fr 1fr; gap: 3px; padding: 3px; border-radius: 12px; background: var(--hp-surface-2); }
    .pv-segmento label { position: relative; margin: 0; cursor: pointer; }
    .pv-segmento input { position: absolute; opacity: 0; pointer-events: none; }
    .pv-segmento span { display: block; padding: 7px 6px; border-radius: 9px; color: var(--hp-muted); font-size: .8rem; font-weight: 700; text-align: center; }
    .pv-segmento input:checked + span { background: var(--hp-surface); color: var(--hp-ink); box-shadow: 0 1px 3px rgba(15, 23, 42, .14); }
    .pv-segmento input:focus-visible + span { outline: 2px solid var(--hp-primary); outline-offset: 1px; }
    .pv-servicio { margin-top: 10px; }
    .pv-servicio small { display: block; margin-top: 6px; color: var(--hp-muted); font-size: .74rem; }

    .pos-container .select2-container--default .select2-selection--single { padding: 0 !important; }
    body.hp-app-shell .pos-container .select2-container--default .select2-selection--single .select2-selection__rendered { padding: 0 42px 0 12px; line-height: 40px; }
    .pos-container .select2-container--default .select2-selection--single .select2-selection__arrow { top: 8px; height: 25px; }
    .pv-sel { display: flex; align-items: baseline; gap: 6px; min-width: 0; }
    .pv-sel strong { overflow: hidden; color: var(--hp-ink); font-size: .84rem; font-weight: 700; text-overflow: ellipsis; text-transform: capitalize; white-space: nowrap; }
    .pv-sel span { flex: none; color: var(--hp-muted); font-size: .76rem; }

    /* Lista de servicios (select2 la dibuja fuera de .pos-container) */
    /* El contenedor de la lista abierta medía el 100% desde su posición y ensanchaba la página en celular */
    body.hp-app-shell > .select2-container { width: auto !important; }
    body.hp-app-shell .select2-container--default .select2-dropdown { border-radius: 14px !important; }
    body.hp-app-shell .select2-container--default .select2-search--dropdown { padding: 8px 8px 4px; }
    body.hp-app-shell .select2-container--default .select2-search--dropdown .select2-search__field { height: 38px; padding: 0 10px 0 32px; border: 1px solid var(--hp-border); border-radius: 10px; outline: 0; background: var(--hp-surface-2) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='none' stroke='%238e8e93' stroke-width='2.4' stroke-linecap='round'%3E%3Ccircle cx='6' cy='6' r='4.5'/%3E%3Cpath d='m10 10 3 3'/%3E%3C/svg%3E") no-repeat 11px center; color: var(--hp-ink); font-size: .8rem; }
    body.hp-app-shell .select2-container--default .select2-search--dropdown .select2-search__field:focus { border-color: var(--hp-primary); box-shadow: var(--hp-focus); }
    body.hp-app-shell .select2-container--default .select2-search--dropdown .select2-search__field::placeholder { color: var(--hp-muted); }
    body.hp-app-shell .select2-container--default .select2-results > .select2-results__options { max-height: 320px; padding: 2px 8px 8px; }
    body.hp-app-shell .select2-container--default .select2-results__option[role="group"] { margin: 0; padding: 0; background: transparent !important; }
    body.hp-app-shell .select2-container--default .select2-results__group { display: block; padding: 10px 4px 5px; }
    .pv-grupo { display: block; color: var(--hp-ink); font-size: .74rem; font-weight: 800; }
    .pv-grupo-nota { display: block; margin-top: 1px; color: var(--hp-muted); font-size: .68rem; font-weight: 500; }
    body.hp-app-shell .select2-container--default .select2-results__options--nested .select2-results__option { margin: 2px 0; padding: 8px; border-radius: 10px; color: var(--hp-ink); font-weight: 400; }
    body.hp-app-shell .select2-container--default .select2-results__options--nested .select2-results__option[aria-selected="true"] { background: var(--hp-accent-soft); color: var(--hp-ink); font-weight: 400; }
    body.hp-app-shell .select2-container--default .select2-results__options--nested .select2-results__option--highlighted[aria-selected] { background: var(--hp-surface-2) !important; color: var(--hp-ink) !important; box-shadow: inset 0 0 0 1px rgba(var(--hp-primary-rgb), .35); }
    .pv-op { display: flex; align-items: center; gap: 10px; }
    .pv-op__avatar { display: grid; flex: none; place-items: center; width: 34px; height: 34px; border-radius: 50%; background: var(--hp-accent-soft); color: var(--hp-primary); font-size: .7rem; font-weight: 800; }
    .pv-op__texto { flex: 1; min-width: 0; }
    .pv-op__nombre { display: block; color: var(--hp-ink); font-size: .82rem; font-weight: 700; line-height: 1.25; text-transform: capitalize; }
    .pv-op__detalle { display: block; margin-top: 2px; color: var(--hp-muted); font-size: .72rem; line-height: 1.3; overflow-wrap: anywhere; }
    .pv-op__marca { flex: none; color: var(--hp-muted); font-size: .7rem; font-weight: 600; font-variant-numeric: tabular-nums; }
    [aria-selected="true"] > .pv-op .pv-op__marca { color: var(--hp-primary); font-weight: 800; }

    .pos-container .pv-lineas { flex: 1 1 auto; min-height: 104px; max-height: none; padding: 0 18px; overflow-y: auto; border-top: 1px solid var(--hp-border); scrollbar-width: thin; }
    .pos-container .pv-vacio { padding: 26px 8px; color: var(--hp-muted); font-size: .82rem; text-align: center; }
    .pos-container .pv-vacio i { display: block; margin-bottom: 8px; color: var(--hp-primary); font-size: 1.4rem; opacity: .45; }
    .pv-linea { padding: 10px 0; }
    .pv-linea + .pv-linea { border-top: 1px solid var(--hp-border); }
    .pv-linea__fila { display: flex; align-items: center; gap: 8px; }
    .pv-linea__fila + .pv-linea__fila { margin-top: 4px; }
    .pv-linea__nombre { flex: 1; min-width: 0; color: var(--hp-ink); font-size: .84rem; font-weight: 700; overflow-wrap: anywhere; }
    .pv-linea__importe { color: var(--hp-ink); font-size: .86rem; font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .pv-linea__precio { flex: 1; color: var(--hp-muted); font-size: .76rem; }
    .pv-quitar { flex: none; width: 26px; height: 26px; padding: 0; border: 0; border-radius: 8px; background: transparent; color: var(--hp-muted); font-size: .8rem; }
    .pv-quitar:hover, .pv-quitar:focus-visible { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .pv-cantidad { display: inline-flex; align-items: center; gap: 2px; }
    .pv-cantidad button { width: 32px; height: 32px; padding: 0; border: 1px solid var(--hp-border); border-radius: 9px; background: var(--hp-surface); color: var(--hp-ink); font-size: 1rem; font-weight: 700; line-height: 1; }
    .pv-cantidad button:hover:not(:disabled) { border-color: var(--hp-primary); color: var(--hp-primary); }
    .pv-cantidad button:disabled { opacity: .4; cursor: default; }
    .pv-cantidad span { min-width: 28px; color: var(--hp-ink); font-size: .86rem; font-weight: 800; text-align: center; font-variant-numeric: tabular-nums; }

    .pv-enlace { padding: 0; border: 0; background: none; color: var(--hp-primary); font-size: .8rem; font-weight: 700; }
    .pv-enlace:hover { text-decoration: underline; }
    .pv-cupon__fila { display: flex; gap: 6px; }
    .pv-cupon__fila .form-control { flex: 1; min-width: 0; }
    .pv-cupon small { display: block; margin-top: 6px; font-size: .74rem; }

    .pv-fila { display: flex; align-items: center; justify-content: space-between; gap: 10px; color: var(--hp-muted); font-size: .8rem; font-variant-numeric: tabular-nums; }
    .pv-fila + .pv-fila { margin-top: 4px; }
    .pv-fila--descuento { color: var(--hp-success); }
    .pv-total { display: flex; align-items: baseline; justify-content: space-between; color: var(--hp-ink); font-size: .9rem; font-weight: 700; }
    .pv-total strong { font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    #promotion-summary { margin-bottom: 8px; }

    .pv-yape-hint { margin: 10px 0 0; padding: 9px 11px; border-radius: 12px; background: rgba(161, 59, 184, .1); color: #7e2a93; font-size: .8rem; font-weight: 600; line-height: 1.35; }
    html[data-hp-theme="dark"] .pv-yape-hint { color: #e3a5f5; }
    .pv-metodos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
    .pv-metodo { position: relative; margin: 0; cursor: pointer; }
    .pv-metodo input { position: absolute; opacity: 0; pointer-events: none; }
    .pv-metodo span { display: block; padding: 7px 4px; border: 1px solid var(--hp-border); border-radius: 10px; color: var(--hp-ink); font-size: .8rem; font-weight: 700; text-align: center; }
    .pv-metodo input:checked + span { border-color: var(--hp-primary); background: var(--hp-accent-soft); color: var(--hp-primary); }
    .pv-metodo input:focus-visible + span { outline: 2px solid var(--hp-primary); outline-offset: 2px; }
    .pv-recibido { display: flex; align-items: center; gap: 10px; margin-top: 10px; }
    .pv-recibido label { flex: none; margin: 0; color: var(--hp-muted); font-size: .8rem; font-weight: 700; }
    .pos-container .pv-recibido input { flex: 1; min-width: 0; min-height: 38px; border-radius: 10px; font-size: .95rem; font-weight: 700; text-align: right; font-variant-numeric: tabular-nums; }
    .pv-rapidos { display: grid; grid-template-columns: repeat(4, 1fr); gap: 5px; margin-top: 7px; }
    .pv-rapidos button { min-width: 0; padding: 6px 2px; border: 1px solid var(--hp-border); border-radius: 9px; background: var(--hp-surface-2); color: var(--hp-ink); font-size: .74rem; font-weight: 700; white-space: nowrap; }
    .pv-rapidos button:hover { border-color: var(--hp-primary); color: var(--hp-primary); }
    .pv-vuelto { display: flex; justify-content: space-between; margin-top: 9px; color: var(--hp-ink); font-size: .9rem; font-weight: 700; font-variant-numeric: tabular-nums; }
    .pv-vuelto.is-falta { color: var(--hp-danger); }
    .pos-container .pv-panel .btn-checkout { width: 100%; margin-top: 10px; }

    .pv-barra { display: none; }

    @media (min-width: 992px) {
        .pos-container .pv-panel { position: sticky; top: 84px; max-height: calc(100vh - 100px); overflow-y: auto; }
    }

    @media (max-width: 991.98px) {
        .pos-container { padding-bottom: 84px; }
        .pos-container .pv-lineas { max-height: none; overflow: visible; }
        .pv-barra { position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 1030; display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 50px; padding: 10px 16px; border: 0; border-radius: 14px; background: var(--hp-primary); color: #fff; font-size: .9rem; font-weight: 700; box-shadow: 0 10px 24px rgba(15, 23, 42, .28); }
        .pv-barra.is-oculta { display: none; }
    }

    /* Celular: productos en 2 columnas */
    @media (max-width: 575.98px) {
        .pos-container .products-container > .row { margin-left: -5px; margin-right: -5px; }
        .pos-container .product-item { padding-left: 5px; padding-right: 5px; margin-bottom: 10px !important; }
        .pos-container .product-card { display: flex; flex-direction: column; }
        .pos-container .product-img-container { height: 112px; flex: none; }
        .pos-container .product-stock-badge { top: 6px; right: 6px; padding: 3px 6px; font-size: .6rem; }
        .pos-container .product-info { display: flex; flex: 1; flex-direction: column; padding: 9px; }
        .pos-container .product-title { display: -webkit-box; min-height: 2.5em; margin-bottom: 4px; overflow: hidden; line-height: 1.25; white-space: normal; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
        .pos-container .product-price { margin-bottom: 8px; font-size: .92rem; }
        .pos-container .btn-add-cart { min-height: 40px; margin-top: auto; padding: 6px 4px; font-size: .78rem; }
        .pos-container .btn-add-cart i { margin-right: 5px !important; }
    }

    @media (pointer: coarse) {
        .pv-cantidad button { width: 42px; height: 42px; }
        .pv-quitar { width: 38px; height: 38px; }
        .pv-rapidos button { padding: 10px 2px; }
    }
</style>
@endsection

@section('content')
@php
    // Extraer y normalizar nombres de categorías únicas
    $categorias = $productos->pluck('categoria.nombre')->filter()->unique()->map(function ($cat) {
        return strtolower(preg_replace('/\s+/', '', $cat));
    });
@endphp

<div class="pos-container">
    <div class="row">
        <!-- Columna izquierda: Productos -->
        <div class="col-lg-8 mb-4">
            <div class="card-main">
                <div class="card-header-custom">
                    <h2 class="title-section"><i class="fas fa-cash-register"></i>Punto de Venta</h2>
                </div>
                <div class="card-body">
                    <!-- Barra de búsqueda -->
                    <div class="search-box">
                        <i class="fas fa-search search-icon" aria-hidden="true"></i>
                        <input type="search" id="buscarProducto" class="form-control search-input" placeholder="Buscar por nombre o escanear código de barras…" autocomplete="off" autofocus>
                    </div>
                    
                    <!-- Categorías dinámicas -->
                    <div class="category-pills">
                        <div class="category-pill active" data-category="all">Todos</div>
                        @foreach ($categorias as $cat)
                            <div class="category-pill" data-category="{{ $cat }}">{{ ucfirst($cat) }}</div>
                        @endforeach
                    </div>
                    
                    <!-- Lista de productos con scroll -->
                    <div class="products-container">
                        <div class="row">
                            @foreach ($productos as $producto)
                            @php
                                $vencido = $producto->fecha_vencimiento && \Carbon\Carbon::parse($producto->fecha_vencimiento)->lt(today());
                                $agotado = $producto->stock <= 0;
                            @endphp
                            <div class="col-6 col-lg-4 mb-4 product-item"
                                 data-category="{{ strtolower(preg_replace('/\s+/', '', optional($producto->categoria)->nombre ?? 'otros')) }}"
                                 data-search="{{ mb_strtolower($producto->nombre . ' ' . $producto->codigo_barras) }}"
                                 data-codigo="{{ $producto->codigo_barras }}">
                                <div class="product-card {{ $vencido ? 'is-expired' : '' }}">
                                    <div class="product-img-container">
                                        @if ($producto->imagen)
                                            <img src="{{ asset('storage/' . ltrim($producto->imagen, '/')) }}" class="product-img" alt="" loading="lazy" onerror="this.remove()">
                                        @endif
                                        <i class="fas fa-box-open product-img-fallback" aria-hidden="true"></i>
                                        <span class="product-stock-badge {{ $vencido || $agotado ? 'stock-out' : 'stock-available' }}" data-stock-badge="{{ $producto->id }}">
                                            {{ $vencido ? 'Vencido' : ($agotado ? 'Agotado' : 'Stock: ' . $producto->stock) }}
                                        </span>
                                    </div>
                                    <div class="product-info">
                                        <h5 class="product-title">{{ $producto->nombre }}</h5>
                                        <span class="product-price">S/ {{ number_format($producto->precio, 2) }}</span>
                                        <button type="button" class="btn btn-add-cart"
                                            data-id="{{ $producto->id }}"
                                            data-nombre="{{ $producto->nombre }}"
                                            data-precio="{{ $producto->precio }}"
                                            data-stock="{{ $producto->stock }}"
                                            data-vencido="{{ $vencido ? 1 : 0 }}"
                                            @disabled($agotado || $vencido)
                                            title="{{ $vencido ? 'Producto vencido: no se puede vender' : '' }}"
                                            onclick="agregarAlCarrito(this)">
                                            <i class="fas {{ $vencido ? 'fa-ban' : 'fa-cart-plus' }} mr-2"></i>{{ $vencido ? 'Vencido' : 'Agregar' }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                            <div class="col-12 pos-no-results" id="pos-no-results" hidden>
                                <i class="fas fa-search"></i>
                                <span>No hay productos con ese nombre o código.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Columna derecha: panel de cobro -->
        <div class="col-lg-4">
            <div class="card-main pv-panel" id="pv-panel">
                <div class="card-header-custom d-flex align-items-center justify-content-between">
                    <h3 class="title-section mb-0"><i class="fas fa-shopping-cart"></i>Venta actual <span class="cart-count" id="cart-count" hidden>0</span></h3>
                    @if ($servicioInicial)
                        <a href="{{ route('alquileres.index') }}" class="pv-enlace"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Servicios</a>
                    @endif
                </div>

                <div class="pv-seccion">
                    @can('sales.charge')
                        <div class="pv-segmento" role="radiogroup" aria-label="Tipo de venta">
                            <label><input type="radio" name="pv_tipo" value="directa" @checked(! $servicioInicial)><span>Venta directa</span></label>
                            <label><input type="radio" name="pv_tipo" value="servicio" @checked($servicioInicial)><span>A un servicio</span></label>
                        </div>
                    @endcan
                    <div class="pv-servicio" id="pv-servicio">
                        <label for="alquiler_id" class="form-label">Servicio del cliente</label>
                        <select name="alquiler_id" id="alquiler_id" class="form-control select2">
                            <option value="">Selecciona el servicio</option>
                            @foreach ($alquileres->groupBy(fn ($a) => match (true) {
                                $a->estado !== 'pendiente' => 'Pagados en los últimos 7 días (se cobra aparte)',
                                $a->is_cumple => 'Cumpleaños en sala (se cobra aparte)',
                                default => 'En sala ahora (se cobra con el servicio)',
                            }) as $grupo => $items)
                                <optgroup label="{{ $grupo }}">
                                    @foreach ($items as $alquiler)
                                        <option value="{{ $alquiler->id }}"
                                                data-cliente-id="{{ optional($alquiler->clienteRegistro)->id }}"
                                                data-cliente-dni="{{ optional($alquiler->clienteRegistro)->dni }}"
                                                data-cliente-nombre="{{ $alquiler->cliente }}"
                                                data-sala="{{ optional($alquiler->sala)->nombre }}"
                                                data-pelicula="{{ optional($alquiler->pelicula)->titulo }}"
                                                data-estado="{{ $alquiler->is_cumple ? 'cumple' : $alquiler->estado }}"
                                                @selected($alquiler->id === $servicioInicial)>
                                            #{{ $alquiler->id }} · {{ $alquiler->cliente }}{{ optional($alquiler->sala)->nombre ? ' · Sala ' . $alquiler->sala->nombre : '' }}{{ optional($alquiler->pelicula)->titulo ? ' · ' . $alquiler->pelicula->titulo : '' }}{{ optional($alquiler->clienteRegistro)->dni ? ' · DNI ' . $alquiler->clienteRegistro->dni : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <small id="alquiler-hint"></small>
                    </div>
                </div>

                <div id="carrito" class="pv-lineas">
                    <div class="pv-vacio">
                        <i class="fas fa-shopping-cart" aria-hidden="true"></i>
                        Agrega productos para empezar la venta.
                    </div>
                </div>

                <div class="pv-seccion" id="pv-pie">
                    <button type="button" class="pv-enlace" id="pv-cupon-abrir"><i class="fas fa-ticket-alt mr-1" aria-hidden="true"></i>Agregar cupón</button>
                    <div class="pv-cupon" id="pv-cupon" hidden>
                        <div class="pv-cupon__fila">
                            <input type="text" id="promotion_code" class="form-control input-payment text-uppercase" maxlength="30" placeholder="Código del cupón" aria-label="Código del cupón">
                            <button type="button" class="btn btn-primary" id="apply-promotion-btn">Aplicar</button>
                            <button type="button" class="pv-quitar" id="pv-cupon-cerrar" aria-label="Cerrar cupón"><i class="fas fa-times" aria-hidden="true"></i></button>
                        </div>
                        <small id="promotion-feedback" class="text-muted">Aplícalo antes de confirmar la venta.</small>
                    </div>
                </div>

                <div class="pv-seccion">
                    <div id="promotion-summary" class="d-none">
                        <div class="pv-fila"><span>Subtotal</span><span id="promotion-original">S/ 0.00</span></div>
                        <div class="pv-fila pv-fila--descuento">
                            <span><span id="promotion-name">-</span> · <button type="button" class="pv-enlace" id="clear-promotion-btn">Quitar</button></span>
                            <span id="promotion-discount">- S/ 0.00</span>
                        </div>
                    </div>
                    <div class="pv-total"><span>Total</span><strong>S/ <span id="total_venta">0.00</span></strong></div>

                    <div id="pv-pago" hidden>
                        <div class="pv-metodos mt-2" role="radiogroup" aria-label="Método de pago">
                            <label class="pv-metodo"><input type="radio" name="pv_metodo" value="efectivo" checked><span>Efectivo</span></label>
                            <label class="pv-metodo"><input type="radio" name="pv_metodo" value="yape"><span>Yape</span></label>
                            <label class="pv-metodo"><input type="radio" name="pv_metodo" value="plin"><span>Plin</span></label>
                        </div>
                        <div id="pv-efectivo">
                            <div class="pv-recibido">
                                <label for="pv-recibido">Recibido</label>
                                <input type="number" id="pv-recibido" class="form-control" min="0" step="0.01" inputmode="decimal" autocomplete="off">
                            </div>
                            <div class="pv-rapidos" id="pv-rapidos"></div>
                            <div class="pv-vuelto" id="pv-vuelto-fila"><span id="pv-vuelto-texto">Vuelto</span><span id="pv-vuelto">S/ 0.00</span></div>
                        </div>
                        <p class="pv-yape-hint" id="pv-yape-hint" hidden><i class="fas fa-mobile-alt"></i> Al cobrar, la pantalla espera el Yape del cliente y registra la venta sola cuando llega al celular de caja.</p>
                    </div>

                    <button type="button" id="realizar_venta" class="btn btn-checkout" disabled>Agrega productos</button>
                </div>
            </div>
        </div>
    </div>

    <button type="button" class="pv-barra is-oculta" id="pv-barra">
        <span id="pv-barra-texto">Ver venta</span>
        <strong>S/ <span id="pv-barra-total">0.00</span></strong>
    </button>
</div>
@endsection

@section('js')
<!-- Select2 (jQuery ya lo carga la plantilla; volver a cargarlo rompía sus plugins) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/espera-yape.js') }}?v={{ filemtime(public_path('js/espera-yape.js')) }}"></script>

<script>
// Inicializar Select2
$(document).ready(function() {
    $('.select2').select2({
        placeholder: "Selecciona el servicio",
        width: '100%',
        templateResult: opcionServicio,
        templateSelection: seleccionServicio,
        language: { noResults: () => 'No se encontró ningún servicio' }
    }).on('select2:open', function () {
        const buscador = document.querySelector('.select2-container--open .select2-search__field');
        if (buscador) {
            buscador.placeholder = 'Buscar cliente, sala o DNI';
            buscador.focus();
        }
    });

    // Activar el botón si cambia el tipo de venta
    $('#alquiler_id').on('change', function () {
        invalidatePromotion('Se retiró el cupón porque cambiaste el tipo de venta.');
        actualizarHint();
        actualizarTotal();
    });
    actualizarHint();

    $('input[name="pv_tipo"]').on('change', function () {
        invalidatePromotion('Se retiró el cupón porque cambiaste el tipo de venta.');
        actualizarHint();
        actualizarTotal();
    });

    $('input[name="pv_metodo"]').on('change', actualizarTotal);

    $('#pv-recibido').on('input', function () {
        recibidoManual = true;
        actualizarTotal();
    }).on('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            document.getElementById('realizar_venta').click();
        }
    });

    $('#pv-rapidos').on('click', 'button', function () {
        const monto = $(this).data('monto');
        recibidoManual = monto !== 'exacto';
        if (recibidoManual) $('#pv-recibido').val(formatMoney(monto));
        actualizarTotal();
    });

    $('#pv-cupon-abrir').on('click', function () {
        mostrarCupon(true);
        $('#promotion_code').trigger('focus');
    });
    $('#pv-cupon-cerrar').on('click', () => mostrarCupon(false));
    $('#promotion_code').on('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            $('#apply-promotion-btn').trigger('click');
        }
    });

    $('#pv-barra').on('click', () => document.getElementById('pv-panel').scrollIntoView({ block: 'start' }));

    // La barra del celular sobra cuando el panel ya está a la vista
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entrada]) => {
            panelVisible = entrada.isIntersecting;
            actualizarTotal();
        }).observe(document.getElementById('pv-panel'));
    }

    $('#apply-promotion-btn').on('click', function() {
        const code = $('#promotion_code').val().trim().toUpperCase();
        const clientMeta = selectedClientMeta();

        if (!code) {
            Swal.fire({
                icon: 'info',
                title: 'Código requerido',
                text: 'Ingresa el código promocional antes de aplicarlo.',
                confirmButtonColor: 'var(--hp-primary)'
            });
            return;
        }

        if (!clientMeta.alquilerId && !clientMeta.esDirecta) {
            Swal.fire({
                icon: 'warning',
                title: 'Servicio requerido',
                text: 'Selecciona primero el servicio para validar el cupón.',
                confirmButtonColor: 'var(--hp-primary)'
            });
            return;
        }

        if (totalVenta <= 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Carrito vacío',
                text: 'Agrega productos al carrito antes de aplicar un cupón.',
                confirmButtonColor: 'var(--hp-primary)'
            });
            return;
        }

        $.ajax({
            url: '{{ route('promotions.validate') }}',
            method: 'GET',
            data: {
                code: code,
                applies_to: 'sales',
                amount: totalVenta,
                cliente_id: clientMeta.clienteId,
                cliente_dni: clientMeta.clienteDni
            },
            success: function(response) {
                activePromotion = response.data;
                $('#promotion_code').val(response.data.code);
                showPromotionSummary(response.data);
                mostrarCupon(false);
                actualizarTotal();
            },
            error: function(xhr) {
                const message = xhr.responseJSON?.message || 'No se pudo validar el código promocional.';
                activePromotion = null;
                $('#promotion-summary').addClass('d-none');
                $('#promotion-feedback')
                    .text(message)
                    .removeClass('text-success text-muted')
                    .addClass('text-danger');

                Swal.fire({
                    icon: 'warning',
                    title: 'Cupón no válido',
                    text: message,
                    confirmButtonColor: 'var(--hp-primary)'
                });
            }
        });
    });

    $('#clear-promotion-btn').on('click', function() {
        clearPromotion(true);
        mostrarCupon(false);
        actualizarTotal();
    });
});

// Variables para gestionar el carrito
let productosVenta = [];
let totalVenta = 0;
let activePromotion = null;
const SERVICIO_INICIAL = @json($servicioInicial);
let recibidoManual = false;
let registrando = false;
let panelVisible = false;

function formatMoney(value) {
    return (parseFloat(value || 0) || 0).toFixed(2);
}

// Filas de la lista de servicios: cliente arriba y sus datos debajo, sin mezclarlos en una sola línea
function opcionServicio(item) {
    if (item.children) {
        const [titulo, nota] = item.text.replace(')', '').split(' (');
        return $('<span>').append(
            $('<span class="pv-grupo">').text(titulo),
            nota ? $('<span class="pv-grupo-nota">').text(nota) : null
        );
    }

    if (!item.id || !item.element) return item.text;

    const opcion = $(item.element);
    const nombre = opcion.attr('data-cliente-nombre') || '';
    const iniciales = nombre.trim().split(/\s+/).slice(0, 2).map((parte) => parte[0] || '').join('').toUpperCase();
    const sala = opcion.attr('data-sala') ? 'Sala ' + opcion.attr('data-sala') : '';
    const dni = opcion.attr('data-cliente-dni') ? 'DNI ' + opcion.attr('data-cliente-dni') : '';

    return $('<div class="pv-op">').append(
        $('<span class="pv-op__avatar" aria-hidden="true">').text(iniciales),
        $('<span class="pv-op__texto">').append(
            $('<span class="pv-op__nombre">').text(nombre.toLowerCase()),
            $('<span class="pv-op__detalle">').text([sala, opcion.attr('data-pelicula')].filter(Boolean).join(' · ')),
            dni ? $('<span class="pv-op__detalle">').text(dni) : null
        ),
        $('<span class="pv-op__marca">').text('#' + item.id)
    );
}

function seleccionServicio(item) {
    if (!item.id || !item.element) return item.text;

    const opcion = $(item.element);
    const sala = opcion.attr('data-sala');

    return $('<span class="pv-sel">').append(
        $('<strong>').text((opcion.attr('data-cliente-nombre') || '').toLowerCase()),
        sala ? $('<span>').text('Sala ' + sala) : null
    );
}

function esVentaDirecta() {
    return $('input[name="pv_tipo"]:checked').val() === 'directa';
}

function selectedClientMeta() {
    if (esVentaDirecta()) {
        return { esDirecta: true, alquilerId: null, clienteId: null, clienteDni: null, clienteNombre: 'Venta directa' };
    }

    const option = $('#alquiler_id option:selected');

    return {
        esDirecta: false,
        alquilerId: option.val(),
        clienteId: option.data('cliente-id') || null,
        clienteDni: option.data('cliente-dni') || null,
        clienteNombre: option.data('cliente-nombre') || option.text() || ''
    };
}

function actualizarHint() {
    const option = $('#alquiler_id option:selected');
    let texto = 'Elige el servicio al que se cargará la venta.';

    if ($('#alquiler_id option').length === 1) {
        texto = 'No hay servicios disponibles en este momento.';
    } else if (option.data('estado') === 'pendiente') {
        texto = 'Se sumará al cobro del servicio en sala.';
    } else if (option.val()) {
        texto = 'Quedará pendiente: se cobra desde el historial de ventas.';
    }

    $('#alquiler-hint').text(texto);
    $('#pv-servicio').prop('hidden', esVentaDirecta());
}

function mostrarCupon(abierto) {
    $('#pv-cupon').prop('hidden', !abierto);
    $('#pv-cupon-abrir').prop('hidden', abierto || !!activePromotion);
    $('#pv-pie').prop('hidden', !abierto && !!activePromotion);
}

function showPromotionSummary(data) {
    $('#promotion-name').text(data.code);
    $('#promotion-original').text('S/ ' + formatMoney(data.original_amount));
    $('#promotion-discount').text('- S/ ' + formatMoney(data.discount_amount));
    $('#promotion-summary').removeClass('d-none');
}

function clearPromotion(resetInput = false, feedback = 'Aplícalo antes de confirmar la venta.') {
    activePromotion = null;
    $('#promotion-summary').addClass('d-none');

    if (resetInput) {
        $('#promotion_code').val('');
    }

    $('#promotion-feedback')
        .text(feedback)
        .removeClass('text-success text-danger')
        .addClass('text-muted');
}

function invalidatePromotion(reason) {
    if (activePromotion) {
        clearPromotion(false, reason);
        mostrarCupon(true);
    }
}

function getFinalTotal() {
    return activePromotion ? parseFloat(activePromotion.final_amount || 0) : totalVenta;
}

// Escapa texto antes de insertarlo como HTML
function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
}

// Búsqueda + categoría combinadas (antes cada filtro anulaba al otro)
let categoriaActiva = 'all';
function aplicarFiltros() {
    const term = ($('#buscarProducto').val() || '').trim().toLowerCase();
    let visibles = 0;
    $('.product-item').each(function() {
        const coincideTexto = !term || String($(this).data('search')).includes(term);
        const coincideCategoria = categoriaActiva === 'all' || $(this).data('category') === categoriaActiva;
        const mostrar = coincideTexto && coincideCategoria;
        $(this).toggle(mostrar);
        if (mostrar) visibles++;
    });
    $('#pos-no-results').prop('hidden', visibles > 0);
    return visibles;
}

$('#buscarProducto').on('input', aplicarFiltros);

// Enter: agrega el producto si el código de barras coincide exactamente o si queda uno solo.
// Así funciona directo con un lector de códigos de barras.
$('#buscarProducto').on('keydown', function(event) {
    if (event.key !== 'Enter') return;
    event.preventDefault();
    const term = $(this).val().trim();
    if (!term) return;

    let $item = $('.product-item').filter(function() { return String($(this).data('codigo')) === term; }).first();
    if (!$item.length) {
        const $visibles = $('.product-item:visible');
        if ($visibles.length === 1) $item = $visibles.first();
    }

    const boton = $item.find('.btn-add-cart').get(0);
    if (boton && !boton.disabled) {
        agregarAlCarrito(boton);
        $(this).val('');
        aplicarFiltros();
    } else if (boton && boton.disabled) {
        Swal.fire({ icon: 'warning', title: 'No disponible', text: boton.dataset.vencido === '1' ? 'Ese producto está vencido.' : 'Ese producto está agotado.', confirmButtonColor: 'var(--hp-primary)' });
    }
});

// Montos con los que suele pagar un cliente, siempre por encima del total
function montosRapidos(total) {
    return [5, 10, 20, 50, 100, 200].filter((monto) => monto > total).slice(0, 3);
}

// Monto que se envía como pagado: Yape y Plin se pagan por el monto exacto
function montoRecibido(total) {
    if ($('input[name="pv_metodo"]:checked').val() !== 'efectivo') return total;

    return parseFloat($('#pv-recibido').val()) || 0;
}

// Función para actualizar el total y todo lo que depende de él
function actualizarTotal() {
    totalVenta = productosVenta.reduce((sum, p) => sum + p.subtotal, 0);
    const total = getFinalTotal();
    const unidades = productosVenta.reduce((sum, p) => sum + p.cantidad, 0);
    const hayProductos = productosVenta.length > 0;
    const directa = esVentaDirecta();
    const efectivo = $('input[name="pv_metodo"]:checked').val() === 'efectivo';

    document.getElementById('total_venta').textContent = formatMoney(total);

    const contador = document.getElementById('cart-count');
    contador.textContent = unidades;
    contador.hidden = unidades === 0;

    $('#pv-pago').prop('hidden', !(directa && hayProductos));
    $('#pv-efectivo').prop('hidden', !efectivo);
    const yape = $('input[name="pv_metodo"]:checked').val() === 'yape';
    $('#pv-yape-hint').prop('hidden', !yape);

    if (!recibidoManual) $('#pv-recibido').val(formatMoney(total));

    $('#pv-rapidos').html(
        '<button type="button" data-monto="exacto">Exacto</button>'
        + montosRapidos(total).map((monto) => `<button type="button" data-monto="${monto}">S/ ${monto}</button>`).join('')
    );

    const faltaCentavos = Math.round(total * 100) - Math.round(montoRecibido(total) * 100);
    $('#pv-vuelto-fila').toggleClass('is-falta', faltaCentavos > 0);
    $('#pv-vuelto-texto').text(faltaCentavos > 0 ? 'Falta' : 'Vuelto');
    $('#pv-vuelto').text('S/ ' + formatMoney(Math.abs(faltaCentavos) / 100));

    const boton = document.getElementById('realizar_venta');
    const servicioElegido = !!document.getElementById('alquiler_id').value;
    boton.disabled = registrando || !hayProductos || (directa ? faltaCentavos > 0 : !servicioElegido);

    if (!registrando) {
        boton.textContent = !hayProductos
            ? 'Agrega productos'
            : (directa ? (yape ? 'Esperar Yape de S/ ' : 'Cobrar S/ ') + formatMoney(total) : (servicioElegido ? 'Cargar al servicio' : 'Selecciona el servicio'));
    }

    document.getElementById('pv-barra').classList.toggle('is-oculta', !hayProductos || panelVisible);
    document.getElementById('pv-barra-total').textContent = formatMoney(total);
    document.getElementById('pv-barra-texto').textContent = 'Ver venta (' + unidades + ')';
}

// Función para agregar productos al carrito
function agregarAlCarrito(button) {
    let productoId = button.getAttribute('data-id');
    let nombre = button.getAttribute('data-nombre');
    let precio = parseFloat(button.getAttribute('data-precio'));
    let stock = parseInt(button.getAttribute('data-stock'));
    let cantidad = 1;
    const enCarrito = productosVenta.find(p => p.id == productoId)?.cantidad || 0;

    if (enCarrito + cantidad > stock) {
        Swal.fire({
            icon: 'warning',
            title: 'Stock insuficiente',
            text: 'No hay suficiente stock disponible para este producto',
            confirmButtonColor: 'var(--hp-primary)'
        });
        return;
    }

    let productoExistente = productosVenta.find(p => p.id == productoId);
    if (productoExistente) {
        productoExistente.cantidad += cantidad;
        productoExistente.subtotal = productoExistente.cantidad * productoExistente.precio;
    } else {
        productosVenta.push({ 
            id: productoId, 
            nombre, 
            cantidad, 
            precio, 
            subtotal: cantidad * precio,
            stock: stock
        });
    }

    invalidatePromotion('Se retiró el cupón porque cambiaste el carrito.');
    renderCarrito();
    actualizarTotal();
}

// Función para renderizar el carrito
function renderCarrito() {
    let carrito = document.getElementById('carrito');

    if (productosVenta.length === 0) {
        carrito.innerHTML = `
            <div class="pv-vacio">
                <i class="fas fa-shopping-cart" aria-hidden="true"></i>
                Agrega productos para empezar la venta.
            </div>`;
        return;
    }

    carrito.innerHTML = productosVenta.map((p, index) => `
        <div class="pv-linea">
            <div class="pv-linea__fila">
                <span class="pv-linea__nombre">${escapeHtml(p.nombre)}</span>
                <span class="pv-linea__importe">S/ ${p.subtotal.toFixed(2)}</span>
                <button type="button" class="pv-quitar" onclick="eliminarProducto(${index})" aria-label="Quitar ${escapeHtml(p.nombre)}">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div class="pv-linea__fila">
                <span class="pv-linea__precio">S/ ${p.precio.toFixed(2)} c/u</span>
                <div class="pv-cantidad">
                    <button type="button" onclick="decrementarCantidad(${index})" ${p.cantidad <= 1 ? 'disabled' : ''} aria-label="Quitar una unidad">−</button>
                    <span>${p.cantidad}</span>
                    <button type="button" onclick="incrementarCantidad(${index})" ${p.cantidad >= p.stock ? 'disabled' : ''} aria-label="Agregar una unidad">+</button>
                </div>
            </div>
        </div>`).join('');
}

// Función para incrementar cantidad
function incrementarCantidad(index) {
    const producto = productosVenta[index];
    const stockBtn = document.querySelector(`button[data-id="${producto.id}"]`);
    const stock = stockBtn ? parseInt(stockBtn.getAttribute('data-stock')) : producto.stock;
    
    if (producto.cantidad < stock) {
        producto.cantidad++;
        producto.subtotal = producto.cantidad * producto.precio;
        invalidatePromotion('Se retiró el cupón porque cambiaste el carrito.');
        renderCarrito();
        actualizarTotal();
    } else {
        Swal.fire({
            icon: 'warning',
            title: 'Stock máximo alcanzado',
            text: 'No hay suficiente stock disponible para agregar más unidades',
            confirmButtonColor: 'var(--hp-primary)'
        });
    }
}

// Función para decrementar cantidad
function decrementarCantidad(index) {
    const producto = productosVenta[index];
    
    if (producto.cantidad > 1) {
        producto.cantidad--;
        producto.subtotal = producto.cantidad * producto.precio;
        invalidatePromotion('Se retiró el cupón porque cambiaste el carrito.');
        renderCarrito();
        actualizarTotal();
    }
}

// Función para eliminar producto del carrito
function eliminarProducto(index) {
    productosVenta.splice(index, 1);
    invalidatePromotion('Se retiró el cupón porque cambiaste el carrito.');
    renderCarrito();
    actualizarTotal();
}

// Confirmar la venta
document.getElementById('realizar_venta').addEventListener('click', async function() {
    const boton = this;
    if (boton.disabled) return;

    const clientMeta = selectedClientMeta();
    const finalTotal = getFinalTotal();
    const enSala = $('#alquiler_id option:selected').data('estado') === 'pendiente';

    // La venta directa ya muestra todo en el panel. Cargar a un servicio se confirma
    // porque la deuda queda a nombre de otra persona.
    if (!clientMeta.esDirecta) {
        const resumenItems = productosVenta.map(p => `
            <div class="d-flex justify-content-between"><span>${p.cantidad} × ${escapeHtml(p.nombre)}</span><span>S/ ${formatMoney(p.subtotal)}</span></div>
        `).join('');
        const promoHtml = activePromotion ? `
            <div class="mt-2 text-success d-flex justify-content-between">
                <span>Cupón ${escapeHtml(activePromotion.code)}</span><span>- S/ ${formatMoney(activePromotion.discount_amount)}</span>
            </div>
        ` : '';

        const confirmacion = await Swal.fire({
            title: '¿Cargar al servicio?',
            html: `
                <div class="text-left">
                    <div class="mb-2"><strong>${escapeHtml(clientMeta.clienteNombre)}</strong></div>
                    <div class="mb-2" style="font-size:.9rem">${resumenItems}</div>
                    ${promoHtml}
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between"><span>Total</span><strong>S/ ${formatMoney(finalTotal)}</strong></div>
                    <div class="mt-2 small text-muted">${enSala ? 'Se sumará al cobro del servicio en sala.' : 'Quedará pendiente: cóbrala desde el historial de ventas.'}</div>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: 'var(--hp-primary)',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, confirmar',
            cancelButtonText: 'Cancelar'
        });

        if (!confirmacion.isConfirmed) return;
    }

    // Registra la venta; yapeId enlaza el Yape que llegó al celular de caja
    async function enviarVenta(yapeId) {
        const response = await fetch('{{ route('ventas.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                productos: productosVenta.map(p => ({ id: p.id, cantidad: p.cantidad })),
                alquiler_id: clientMeta.alquilerId,
                promotion_code: activePromotion ? activePromotion.code : null,
                ...(clientMeta.esDirecta ? {
                    metodo_pago: $('input[name="pv_metodo"]:checked').val(),
                    monto_pagado: montoRecibido(finalTotal),
                    yape_id: yapeId || null
                } : {})
            })
        });

        const data = await response.json().catch(() => ({ success: false, error: 'El servidor respondió con un error (' + response.status + ').' }));
        if (!data.success) {
            const error = new Error(data.error || 'Error desconocido');
            error.yapeNoDisponible = !!data.yape_no_disponible;
            throw error;
        }
        return data;
    }

    // Venta directa con Yape: se espera a que llegue el pago y se registra sola
    if (clientMeta.esDirecta && $('input[name="pv_metodo"]:checked').val() === 'yape' && window.EsperaYape) {
        registrando = true;
        boton.disabled = true;
        // EsperaYape se cierra al terminar de cobrar; luego se muestra el resultado
        const registrarCon = async function (yapeId) {
            const data = await enviarVenta(yapeId);
            setTimeout(function () { ventaRegistrada(data); }, 0);
        };
        EsperaYape.iniciar({
            monto: finalTotal,
            url: '{{ route('yapes.esperar') }}',
            alCobrar: function (yape) { return registrarCon(yape.id); },
            alCobrarSinYape: function () { return registrarCon(null); },
            alCancelar: function () { registrando = false; actualizarTotal(); },
        });
        return;
    }

    // Evitar registrar la misma venta dos veces por doble clic
    registrando = true;
    boton.disabled = true;
    boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registrando…';

    try {
        await ventaRegistrada(await enviarVenta(null));
    } catch (error) {
        console.error('Error:', error);
        Swal.fire({
            title: 'No se pudo registrar',
            text: error.message || 'Ocurrió un error al procesar la venta',
            icon: 'error',
            confirmButtonColor: 'var(--hp-primary)'
        });
        registrando = false;
        actualizarTotal();
    }

    async function ventaRegistrada(data) {
        try {
            // Reflejar el stock nuevo en las tarjetas sin recargar la página
            Object.entries(data.stock || {}).forEach(([id, stock]) => {
                const btn = document.querySelector(`.btn-add-cart[data-id="${id}"]`);
                const badge = document.querySelector(`[data-stock-badge="${id}"]`);
                if (btn) {
                    btn.dataset.stock = stock;
                    if (stock <= 0) btn.disabled = true;
                }
                if (badge && btn?.dataset.vencido !== '1') {
                    badge.textContent = stock > 0 ? 'Stock: ' + stock : 'Agotado';
                    badge.classList.toggle('stock-available', stock > 0);
                    badge.classList.toggle('stock-out', stock <= 0);
                }
            });

            const volverAServicios = !!SERVICIO_INICIAL && !clientMeta.esDirecta;
            const resultado = await Swal.fire({
                title: '¡Venta registrada!',
                text: data.estado === 'pagado'
                    ? (data.vuelto > 0 ? 'Vuelto: S/ ' + formatMoney(data.vuelto) : 'La venta quedó cobrada.')
                    : (enSala ? 'Se cobrará junto con el servicio en sala.' : 'Puedes cobrarla desde el historial de ventas.'),
                icon: 'success',
                confirmButtonColor: 'var(--hp-primary)',
                confirmButtonText: volverAServicios ? 'Volver a Servicios' : 'OK',
                showCancelButton: volverAServicios,
                cancelButtonText: 'Seguir agregando',
                showDenyButton: data.estado === 'pagado',
                denyButtonText: 'Ver ticket',
                denyButtonColor: '#6c757d'
            });

            if (resultado.isDenied) {
                window.open(data.ticket_url, '_blank', 'noopener');
            }

            if (volverAServicios && resultado.isConfirmed) {
                window.location.href = '{{ route('alquileres.index') }}';
                return;
            }

            productosVenta = [];
            recibidoManual = false;
            clearPromotion(true);
            mostrarCupon(false);
            $(`input[name="pv_tipo"][value="${SERVICIO_INICIAL ? 'servicio' : 'directa'}"], input[name="pv_metodo"][value="efectivo"]`).prop('checked', true);
            $('#alquiler_id').val(SERVICIO_INICIAL || '').trigger('change');
            renderCarrito();
        } finally {
            registrando = false;
            actualizarTotal();
            document.getElementById('buscarProducto').focus();
        }
    }
});

// Manejo de categorías (se combina con la búsqueda)
$('.category-pill').on('click', function() {
    categoriaActiva = $(this).data('category');
    $('.category-pill').removeClass('active');
    $(this).addClass('active');
    aplicarFiltros();
});
</script>

@endsection

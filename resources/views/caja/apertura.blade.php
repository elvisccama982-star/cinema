@extends('layouts.admin')

@section('title', 'Apertura de Caja')

@section('content_header')
@stop

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    * { box-sizing: border-box; }

    body, .content-wrapper {
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        background: var(--hp-surface-2) !important;
    }

    /* ── HEADER ── */
    .ca-header {
        background: var(--hp-surface);
        border-bottom: 1px solid var(--hp-border);
        padding: 22px 32px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin: -10px -15px 28px;
    }

    .ca-header h1 {
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--hp-ink);
        margin: 0 0 3px;
        letter-spacing: -.4px;
    }

    .ca-header p { font-size: .82rem; color: var(--hp-muted); margin: 0; }

    /* ── ALERTS ── */
    .ca-alert {
        border: none; border-radius: 12px;
        padding: 14px 18px; margin-bottom: 18px;
        font-size: .875rem; font-weight: 500;
        display: flex; align-items: center;
        justify-content: space-between; gap: 12px;
        flex-wrap: wrap;
    }

    .ca-alert-success { background: var(--hp-success-soft); color: var(--hp-success); }
    .ca-alert-danger  { background: var(--hp-danger-soft); color: var(--hp-danger); }

    .ca-alert-left { display: flex; align-items: center; gap: 9px; }

    .btn-ticket {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 6px 14px; border-radius: 8px;
        border: 1.5px solid #16a34a; color: #16a34a !important;
        font-weight: 700; font-size: .78rem;
        text-decoration: none !important;
        background: var(--hp-surface);
        transition: background .18s;
    }

    .btn-ticket:hover { background: var(--hp-success-soft); }

    /* ── LAYOUT ── */
    .ca-layout {
        display: grid;
        grid-template-columns: 420px 1fr;
        gap: 20px;
        align-items: start;
    }

    @media (max-width: 1100px) { .ca-layout { grid-template-columns: 1fr; } }

    /* ── CARD ── */
    .ca-card {
        background: var(--hp-surface);
        border-radius: 16px;
        border: 1px solid var(--hp-border);
        overflow: hidden;
        margin-bottom: 20px;
    }

    .ca-card-header {
        padding: 20px 24px 14px;
        border-bottom: 1px solid var(--hp-border);
    }

    .ca-card-header h5 {
        font-size: 1rem;
        font-weight: 800;
        color: var(--hp-ink);
        margin: 0 0 3px;
    }

    .ca-card-header p { font-size: .78rem; color: var(--hp-muted); margin: 0; }

    .ca-card-body { padding: 22px 24px; }

    /* ── OPEN BANNER ── */
    .open-banner {
        background: linear-gradient(135deg, var(--hp-success-soft) 0%, var(--hp-success-soft) 100%);
        border: 1.5px solid #86efac;
        border-radius: 12px;
        padding: 16px 18px;
        margin-bottom: 20px;
    }

    .open-banner-top {
        display: flex; align-items: center; gap: 10px; margin-bottom: 4px;
    }

    .open-banner-dot {
        width: 10px; height: 10px;
        background: #22c55e;
        border-radius: 50%;
        animation: pulse-green 1.8s infinite;
        flex-shrink: 0;
    }

    @keyframes pulse-green {
        0%,100% { box-shadow: 0 0 0 0 rgba(34,197,94,.5); }
        50%      { box-shadow: 0 0 0 6px rgba(34,197,94,0); }
    }

    .open-banner-title { font-size: .9rem; font-weight: 800; color: var(--hp-success); }
    .open-banner-date  { font-size: .76rem; color: #16a34a; margin: 0; }

    /* ── INFO ROWS ── */
    .info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 11px 0;
        border-bottom: 1px solid var(--hp-border);
    }

    .info-row:last-of-type { border-bottom: none; }

    .info-row span { font-size: .8rem; color: var(--hp-muted); font-weight: 500; }
    .info-row strong { font-size: .875rem; font-weight: 700; color: var(--hp-ink); }

    /* ── NOTE BOX ── */
    .note-box {
        background: var(--hp-surface-2);
        border: 1px solid var(--hp-border);
        border-radius: 10px;
        padding: 13px 16px;
        font-size: .82rem;
        color: var(--hp-muted);
        line-height: 1.5;
    }

    /* ── FORM ── */
    .ca-label {
        font-size: .78rem;
        font-weight: 700;
        color: var(--hp-ink);
        margin-bottom: 5px;
        display: block;
    }

    .ca-input {
        width: 100%;
        padding: 11px 14px;
        border: 1.5px solid var(--hp-border);
        border-radius: 10px;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: .9rem;
        color: var(--hp-ink);
        background: var(--hp-surface);
        transition: border-color .18s, box-shadow .18s;
    }

    .ca-input:focus {
        outline: none;
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34,197,94,.13);
    }

    .ca-input.is-invalid { border-color: #ef4444; }
    .ca-invalid-feedback { font-size: .74rem; color: #dc2626; margin-top: 4px; }

    .ca-input-lg { font-size: 1.4rem; font-weight: 800; padding: 14px; text-align: center; letter-spacing: .5px; }

    /* Monto prefix wrapper */
    .monto-wrapper {
        position: relative;
    }

    .monto-prefix {
        position: absolute;
        left: 14px; top: 50%;
        transform: translateY(-50%);
        font-size: 1rem;
        font-weight: 800;
        color: var(--hp-muted);
        pointer-events: none;
    }

    .monto-wrapper .ca-input { padding-left: 34px; }

    /* Tips */
    .tips-box {
        background: var(--hp-surface-2);
        border: 1px solid var(--hp-border);
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 20px;
    }

    .tip-item {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        font-size: .78rem;
        color: var(--hp-muted);
        padding: 4px 0;
    }

    .tip-dot {
        width: 7px; height: 7px;
        border-radius: 50%;
        margin-top: 4px;
        flex-shrink: 0;
    }

    /* ── ACTION BUTTONS ── */
    .btn-aperturar {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 12px 28px;
        background: #22c55e; color: #fff;
        border: none; border-radius: 11px;
        font-weight: 800; font-size: .9rem;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(34,197,94,.4);
        transition: background .18s, transform .15s;
        width: 100%;
        justify-content: center;
        letter-spacing: .2px;
    }

    .btn-aperturar:hover { background: #16a34a; transform: translateY(-1px); }

    .btn-cierre {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 11px 22px;
        background: #22c55e; color: #fff !important;
        border: none; border-radius: 10px;
        font-weight: 700; font-size: .875rem;
        text-decoration: none !important;
        box-shadow: 0 2px 8px rgba(34,197,94,.35);
        transition: background .18s, transform .15s;
    }

    .btn-cierre:hover { background: #16a34a; transform: translateY(-1px); }

    .btn-print {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 11px 20px;
        background: var(--hp-surface); color: var(--hp-ink) !important;
        border: 1.5px solid var(--hp-border); border-radius: 10px;
        font-weight: 700; font-size: .875rem;
        text-decoration: none !important;
        transition: border-color .18s, background .18s;
    }

    .btn-print:hover { border-color: #94a3b8; background: var(--hp-surface-2); }

    /* ── STATS ── */
    .ca-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }

    @media (max-width: 600px) { .ca-stats { grid-template-columns: 1fr; } }

    .ca-stat {
        background: var(--hp-surface);
        border: 1px solid var(--hp-border);
        border-radius: 13px;
        padding: 16px 18px;
        position: relative;
        overflow: hidden;
        transition: box-shadow .2s, transform .2s;
    }

    .ca-stat:hover { box-shadow: 0 5px 18px rgba(0,0,0,.08); transform: translateY(-2px); }

    .ca-stat::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
    }

    .ca-stat.s1::before { background: #22c55e; }
    .ca-stat.s2::before { background: #f59e0b; }
    .ca-stat.s3::before { background: #0ea5e9; }

    .ca-stat-label {
        font-size: .66rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: var(--hp-muted);
        margin-bottom: 6px;
    }

    .ca-stat-value {
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--hp-ink);
        line-height: 1;
        margin-bottom: 3px;
    }

    .ca-stat-sub { font-size: .7rem; color: var(--hp-muted); }

    /* ── TABLE ── */
    .ca-table { width: 100%; border-collapse: collapse; }

    .ca-table th {
        font-size: .67rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        color: var(--hp-muted);
        padding: 10px 16px;
        border-bottom: 1px solid var(--hp-border);
        text-align: left;
        background: var(--hp-surface-2);
        white-space: nowrap;
    }

    .ca-table td {
        padding: 12px 16px;
        font-size: .82rem;
        color: var(--hp-ink);
        border-bottom: 1px solid var(--hp-border);
        vertical-align: middle;
    }

    .ca-table tr:last-child td { border-bottom: none; }
    .ca-table tr:hover td { background: var(--hp-surface-2); }

    .ca-table .empty-row td {
        text-align: center; color: var(--hp-muted);
        padding: 36px 16px; font-size: .82rem;
    }

    .ca-table .empty-row td i { display: block; font-size: 1.8rem; margin-bottom: 8px; }

    /* Ticket badge */
    .ticket-id {
        display: inline-block;
        background: var(--hp-surface-2); color: var(--hp-muted);
        border-radius: 6px; padding: 2px 9px;
        font-size: .78rem; font-weight: 800;
    }

    /* Estado badges */
    .badge-abierta  { background: var(--hp-warning-soft); color: var(--hp-warning); border-radius: 20px; padding: 3px 11px; font-size: .7rem; font-weight: 700; }
    .badge-cerrada  { background: var(--hp-success-soft); color: var(--hp-success); border-radius: 20px; padding: 3px 11px; font-size: .7rem; font-weight: 700; }

    /* Diferencia colores */
    .diff-pos { color: var(--hp-success); font-weight: 700; }
    .diff-neg { color: #dc2626; font-weight: 700; }
    .diff-zero{ color: var(--hp-muted); }

    /* Btn ticket table */
    .btn-receipt {
        display: inline-flex; align-items: center; justify-content: center;
        width: 32px; height: 32px;
        background: var(--hp-surface-2); color: var(--hp-muted) !important;
        border-radius: 8px; border: none;
        text-decoration: none !important;
        transition: background .18s;
        font-size: .85rem;
    }

    .btn-receipt:hover { background: var(--hp-surface-2); }

    @media (max-width: 640px) {
        .ca-header { padding: 18px; margin: -10px -10px 22px; }
    }

    /* Apertura de caja: vista operativa alineada con el tema del sistema. */
    .hp-app-shell .content-wrapper:has(.ca-page) { background: var(--hp-bg) !important; }
    .ca-accent-icon { color: var(--hp-primary) !important; }
    .ca-positive { color: var(--hp-success) !important; }
    .ca-info { color: var(--hp-info) !important; }
    .ca-primary { color: var(--hp-primary) !important; }
    .ca-header {
        max-width: none;
        margin: 0 !important;
        padding: 22px clamp(16px, 3vw, 42px) 18px;
        border-bottom: 0;
        background: transparent;
    }
    .ca-header h1 { color: var(--hp-ink); font-size: clamp(1.35rem, 2vw, 1.75rem); letter-spacing: -.04em; }
    .ca-header p { color: var(--hp-muted); }
    .ca-page { max-width: none; padding: 0 clamp(16px, 3vw, 42px) 36px !important; }
    .ca-page .ca-alert { border: 1px solid transparent; border-radius: 13px; box-shadow: none; }
    .ca-page .ca-alert-success { border-color: rgba(var(--hp-success-rgb), .2); background: var(--hp-success-soft); color: var(--hp-success); }
    .ca-page .ca-alert-danger { border-color: rgba(var(--hp-danger-rgb), .2); background: var(--hp-danger-soft); color: var(--hp-danger); }
    .ca-layout { grid-template-columns: minmax(340px, 430px) minmax(0, 1fr); gap: 24px; }
    .ca-card,
    .ca-stat { border-color: var(--hp-border); border-radius: 18px; background: var(--hp-surface); box-shadow: 0 2px 5px rgba(15,23,42,.03), 0 14px 32px rgba(15,23,42,.055); }
    .ca-card-header { padding: 21px 24px 15px; border-bottom-color: var(--hp-border); }
    .ca-card-header h5 { color: var(--hp-ink); font-size: .95rem; }
    .ca-card-header p { color: var(--hp-muted); }
    .ca-card-body { padding: 23px 24px; }
    .open-banner { border-color: rgba(var(--hp-success-rgb), .26); background: linear-gradient(135deg, var(--hp-success-soft), var(--hp-surface)); }
    .open-banner-title { color: var(--hp-success); }
    .open-banner-date { color: var(--hp-success); }
    .info-row { border-bottom-color: var(--hp-border); }
    .info-row span { color: var(--hp-muted); }
    .info-row strong { color: var(--hp-ink); }
    .note-box,
    .tips-box { border-color: var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); }
    .ca-label { color: var(--hp-ink); }
    .ca-input { border-color: var(--hp-border); background: var(--hp-surface); color: var(--hp-ink); }
    .ca-input:focus { border-color: var(--hp-primary); box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .14); }
    .monto-prefix { color: var(--hp-primary); }
    .ca-input-lg { color: var(--hp-primary) !important; background: var(--hp-accent-soft); border-color: rgba(var(--hp-primary-rgb), .24); }
    .ca-form-intro {
        display: flex;
        align-items: center;
        gap: 11px;
        margin-bottom: 20px;
        padding: 13px 14px;
        border: 1px solid rgba(var(--hp-primary-rgb), .18);
        border-radius: 13px;
        background: var(--hp-accent-soft);
    }
    .ca-form-intro-icon { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; flex: 0 0 34px; border-radius: 10px; background: var(--hp-primary); color: #fff; }
    .ca-form-intro > div:last-child { display: grid; gap: 2px; }
    .ca-form-intro strong { color: var(--hp-ink); font-size: .78rem; }
    .ca-form-intro span { color: var(--hp-muted); font-size: .68rem; line-height: 1.35; }
    .btn-aperturar,
    .btn-cierre { background: var(--hp-primary); box-shadow: 0 8px 18px rgba(var(--hp-primary-rgb), .22); }
    .btn-aperturar:hover,
    .btn-cierre:hover { background: var(--hp-primary-dark); }
    .btn-print { border-color: var(--hp-border); background: var(--hp-surface); color: var(--hp-ink) !important; }
    .btn-print:hover { border-color: rgba(var(--hp-primary-rgb), .35); background: var(--hp-accent-soft); color: var(--hp-primary) !important; }
    .ca-stat { overflow: hidden; border-radius: 14px; }
    .ca-stat.s1::before { background: var(--hp-primary); }
    .ca-stat.s2::before { background: var(--hp-warning); }
    .ca-stat.s3::before { background: var(--hp-info); }
    .ca-stat-label,
    .ca-stat-sub { color: var(--hp-muted); }
    .ca-stat-value { color: var(--hp-ink); }
    .ca-table th { border-bottom-color: var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); }
    .ca-table td { border-bottom-color: var(--hp-border); color: var(--hp-muted); }
    .ca-table tr:hover td { background: var(--hp-accent-soft); }
    .ca-table td div { color: var(--hp-ink) !important; }
    .ticket-id { background: var(--hp-accent-soft); color: var(--hp-primary-dark); }
    .btn-receipt { background: var(--hp-accent-soft); color: var(--hp-primary) !important; }
    .btn-receipt:hover { background: var(--hp-primary); color: #fff !important; }
    @media (max-width: 1100px) {
        .ca-layout { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .ca-header { padding: 18px 14px 14px; }
        .ca-page { padding-right: 12px !important; padding-left: 12px !important; }
        .ca-card-header, .ca-card-body { padding-right: 18px; padding-left: 18px; }
        .ca-form-intro { align-items: flex-start; }
    }
    .ca-history-card { overflow: hidden; }
    .ca-history-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .ca-muted-icon { color: var(--hp-primary) !important; }
    .ca-history-count { display: inline-flex; align-items: center; white-space: nowrap; padding: 7px 10px; border: 1px solid rgba(var(--hp-primary-rgb), .16); border-radius: 999px; background: var(--hp-accent-soft); color: var(--hp-primary-dark); font-size: .66rem; font-weight: 800; }
    .ca-history-card > div[style*="overflow-x"] { scrollbar-color: var(--hp-primary) transparent; }
    .ca-history-card .ca-table { min-width: 760px; }
    .ca-history-card .ca-table th { height: 42px; padding-right: 15px; padding-left: 15px; font-size: .61rem; }
    .ca-history-card .ca-table td { height: 72px; padding-right: 15px; padding-left: 15px; }
    .ca-history-card .ca-table tbody tr { transition: background-color .18s ease, transform .18s ease; }
    .ca-history-card .ca-table tbody tr:hover { transform: translateX(2px); }
    .ca-history-card .ticket-id { min-width: 38px; text-align: center; border: 1px solid rgba(var(--hp-primary-rgb), .12); border-radius: 8px; background: var(--hp-accent-soft); color: var(--hp-primary-dark); }
    .ca-history-card .badge-abierta,
    .ca-history-card .badge-cerrada { display: inline-flex; align-items: center; gap: 4px; padding: 6px 10px; border: 1px solid transparent; }
    .ca-history-card .badge-abierta { border-color: rgba(var(--hp-warning-rgb), .25); background: var(--hp-warning-soft); color: var(--hp-warning); }
    .ca-history-card .badge-cerrada { border-color: rgba(var(--hp-success-rgb), .22); background: var(--hp-success-soft); color: var(--hp-success); }
    .ca-history-card .diff-pos,
    .ca-history-card .diff-neg,
    .ca-history-card .diff-zero { display: inline-block; padding: 5px 8px; border-radius: 7px; font-size: .72rem; font-weight: 800; }
    .ca-history-card .diff-pos { background: var(--hp-success-soft); color: var(--hp-success); }
    .ca-history-card .diff-neg { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .ca-history-card .diff-zero { background: var(--hp-surface-2); color: var(--hp-muted); }
    .ca-closed-note { display: inline-flex; align-items: center; padding: 5px 8px; border-radius: 7px; background: var(--hp-success-soft); color: var(--hp-success); font-size: .72rem; font-weight: 800; }
    .ca-history-card .btn-receipt { width: 36px; height: 36px; border: 1px solid rgba(var(--hp-primary-rgb), .14); border-radius: 10px; }
    .ca-history-card .empty-row td { height: 170px; }
    @media (max-width: 640px) {
        .ca-history-header { align-items: flex-start; flex-direction: column; gap: 10px; }
    }
</style>

{{-- HEADER --}}
<div class="ca-header">
    <div>
                        <h1><i class="fas fa-cash-register mr-2 ca-accent-icon"></i>Apertura de Caja</h1>
        <p>
            {{ $cajaAbierta
                ? 'Hay un turno activo. Revisa el resumen o ve directo al cierre.'
                : 'Inicia un nuevo turno indicando el monto base.' }}
        </p>
    </div>
</div>

<div class="container-fluid pb-4 ca-page">

    {{-- ALERTS --}}
    @if (session('success'))
        <div class="ca-alert ca-alert-success">
            <div class="ca-alert-left">
                <i class="fas fa-check-circle"></i>
                {{ session('success') }}
            </div>
            @if (session('ticket_caja_id'))
                <a href="{{ route('caja.ticket', session('ticket_caja_id')) }}" class="btn-ticket" data-cash-ticket-modal>
                    <i class="fas fa-receipt"></i> Ver ticket
                </a>
            @endif
        </div>
    @endif

    @if (session('error'))
        <div class="ca-alert ca-alert-danger">
            <div class="ca-alert-left">
                <i class="fas fa-exclamation-circle"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif

    <div class="ca-layout">

        {{-- ══════════════════════
             COLUMNA IZQUIERDA
        ══════════════════════ --}}
        <div>
            <div class="ca-card">
                <div class="ca-card-header">
                    <h5>
                        @if ($cajaAbierta)
                            <i class="fas fa-door-open mr-1 ca-accent-icon"></i> Turno activo
                        @else
                            <i class="fas fa-plus-circle mr-1 ca-accent-icon"></i> Nueva apertura
                        @endif
                    </h5>
                    <p>
                        {{ $cajaAbierta
                            ? 'Revisa los datos del turno en curso.'
                            : 'Ingresa el monto con el que inicia la caja.' }}
                    </p>
                </div>
                <div class="ca-card-body">

                    @if ($cajaAbierta)

                        {{-- Banner caja abierta --}}
                        <div class="open-banner">
                            <div class="open-banner-top">
                                <div class="open-banner-dot"></div>
                                <span class="open-banner-title">Caja abierta</span>
                            </div>
                            <p class="open-banner-date">
                                Desde {{ optional($cajaAbierta->fecha_apertura)->format('d/m/Y h:i A') }}
                            </p>
                        </div>

                        {{-- Info rows --}}
                        <div class="info-row">
                            <span>Responsable</span>
                            <strong>{{ $cajaAbierta->usuarioApertura->name ?? 'Usuario' }}</strong>
                        </div>
                        <div class="info-row">
                            <span>Monto de apertura</span>
                            <strong class="ca-positive">S/ {{ number_format((float) $cajaAbierta->monto_apertura, 2) }}</strong>
                        </div>
                        <div class="info-row">
                            <span>Efectivo esperado hoy</span>
                            <strong class="ca-info">S/ {{ number_format((float) ($resumenAbierto['saldo_esperado_efectivo'] ?? 0), 2) }}</strong>
                        </div>
                        <div class="info-row">
                            <span>Ingresos Yape acumulados</span>
                            <strong class="ca-primary">S/ {{ number_format((float) ($resumenAbierto['ingresos_yape'] ?? 0), 2) }}</strong>
                        </div>

                        {{-- Observación --}}
                        <div style="margin-top:18px;margin-bottom:20px;">
                            <div style="font-size:.74rem;font-weight:700;color:var(--hp-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:7px;">
                                Observación de apertura
                            </div>
                            <div class="note-box">
                                {{ $cajaAbierta->observacion_apertura ?: 'Sin observaciones.' }}
                            </div>
                        </div>

                        {{-- Acciones --}}
                        <div style="display:flex;gap:10px;flex-wrap:wrap;">
                            <a href="{{ route('caja.cierre') }}" class="btn-cierre">
                                <i class="fas fa-lock"></i> Ir al cierre
                            </a>
                            <a href="{{ route('caja.ticket', $cajaAbierta) }}" class="btn-print" data-cash-ticket-modal>
                                <i class="fas fa-print"></i> Ticket de caja
                            </a>
                        </div>

                    @else

                        @if (auth()->user()?->hasRole('super-admin'))
                            <div class="ca-alert ca-alert-danger" style="margin-bottom:16px;">
                                <div class="ca-alert-left">
                                    <i class="fas fa-shield-alt"></i>
                                    <div>
                                        <div style="font-weight:800;">Apertura excepcional de super-admin</div>
                                        <div style="font-size:.8rem; font-weight:500;">
                                            Esta apertura requiere codigo admin y quedara registrada en auditoria para no afectar el cuadre normal.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Formulario apertura --}}
                        <form action="{{ route('caja.apertura.store') }}" method="POST">
                            @csrf

                            <div class="ca-form-intro">
                                <div class="ca-form-intro-icon"><i class="fas fa-route"></i></div>
                                <div>
                                    <strong>Prepara un nuevo turno</strong>
                                    <span>Registra el efectivo inicial y deja una nota para identificar la apertura.</span>
                                </div>
                            </div>

                            {{-- Monto --}}
                            <div style="margin-bottom:16px;">
                                <label class="ca-label">Monto inicial</label>
                                <div class="monto-wrapper">
                                    <span class="monto-prefix">S/</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        name="monto_apertura"
                                        id="monto_apertura"
                                        class="ca-input ca-input-lg @error('monto_apertura') is-invalid @enderror"
                                        value="{{ old('monto_apertura', '0.00') }}"
                                        required
                                    >
                                </div>
                                @error('monto_apertura')
                                    <div class="ca-invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- Observación --}}
                            <div style="margin-bottom:18px;">
                                <label class="ca-label">Observación <span style="color:var(--hp-muted);font-weight:500;">(opcional)</span></label>
                                <textarea
                                    name="observacion_apertura"
                                    id="observacion_apertura"
                                    rows="4"
                                    class="ca-input @error('observacion_apertura') is-invalid @enderror"
                                    placeholder="Ej: apertura turno noche, cambio entregado, responsable de caja…"
                                    style="resize:vertical;"
                                >{{ old('observacion_apertura') }}</textarea>
                                @error('observacion_apertura')
                                    <div class="ca-invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            @if (auth()->user()?->hasRole('super-admin'))
                                <div style="margin-bottom:18px;">
                                    <label class="ca-label">Codigo admin <span style="color:#dc2626;font-weight:600;">(obligatorio para super-admin)</span></label>
                                    <input
                                        type="password"
                                        name="codigo_admin"
                                        id="codigo_admin"
                                        class="ca-input @error('codigo_admin') is-invalid @enderror"
                                        placeholder="Ingresa el codigo de seguridad"
                                        autocomplete="off"
                                        required
                                    >
                                    @error('codigo_admin')
                                        <div class="ca-invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif

                            {{-- Tips --}}
                            <div class="tips-box">
                                <div class="tip-item">
                                    <div class="tip-dot" style="background:#22c55e;"></div>
                                    Registra solo el dinero real con el que empieza la caja.
                                </div>
                                <div class="tip-item">
                                    <div class="tip-dot" style="background:#0ea5e9;"></div>
                                    Los ingresos Yape se separarán del efectivo en el cierre.
                                </div>
                                <div class="tip-item">
                                    <div class="tip-dot" style="background:#94a3b8;"></div>
                                    Se generará un ticket para seguimiento del turno.
                                </div>
                            </div>

                            <button type="submit" class="btn-aperturar">
                                <i class="fas fa-cash-register"></i> Aperturar caja
                            </button>
                        </form>

                    @endif

                </div>
            </div>
        </div>

        {{-- ══════════════════════
             COLUMNA DERECHA
        ══════════════════════ --}}
        <div>

            {{-- Stats --}}
            <div class="ca-stats">
                <div class="ca-stat s1">
                    <div class="ca-stat-label">Historial mostrado</div>
                    <div class="ca-stat-value">{{ $historial->count() }}</div>
                    <div class="ca-stat-sub">Últimos movimientos</div>
                </div>
                <div class="ca-stat s2">
                    <div class="ca-stat-label">Último estado</div>
                    <div class="ca-stat-value" style="font-size:1rem;">
                        {{ $historial->first() ? ucfirst($historial->first()->estado) : '—' }}
                    </div>
                    <div class="ca-stat-sub">Último registro</div>
                </div>
                <div class="ca-stat s3">
                    <div class="ca-stat-label">Último ticket</div>
                    <div class="ca-stat-value">
                        {{ $historial->first() ? '#' . $historial->first()->id : '—' }}
                    </div>
                    <div class="ca-stat-sub">Acceso desde la tabla</div>
                </div>
            </div>

            {{-- Historial --}}
            <div class="ca-card ca-history-card" style="margin-bottom:0;">
                <div class="ca-card-header ca-history-header">
                    <div>
                        <h5><i class="fas fa-history mr-1 ca-muted-icon"></i> Historial de cajas</h5>
                        <p>Apertura, cierre, diferencia y acceso al ticket por turno.</p>
                    </div>
                    <span class="ca-history-count"><i class="fas fa-layer-group mr-1"></i>{{ $historial->count() }} registros</span>
                </div>
                <div style="overflow-x:auto;">
                    <table class="ca-table">
                        <thead>
                            <tr>
                                <th>Ticket</th>
                                <th>Apertura</th>
                                <th>Cierre</th>
                                <th>Estado</th>
                                <th>Total</th>
                                <th>Diferencia</th>
                                <th style="text-align:center;">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($historial as $caja)
                                @php
                                    $diff = (float) $caja->diferencia;
                                    $diffClass = $diff < 0 ? 'diff-neg' : ($diff > 0 ? 'diff-pos' : 'diff-zero');
                                @endphp
                                <tr>
                                    <td><span class="ticket-id">#{{ $caja->id }}</span></td>
                                    <td>
                                        <div style="font-size:.82rem;font-weight:700;color:var(--hp-ink);">{{ $caja->usuarioApertura->name ?? 'Usuario' }}</div>
                                        <div style="font-size:.72rem;color:var(--hp-muted);">{{ optional($caja->fecha_apertura)->format('d/m/Y h:i A') }}</div>
                                    </td>
                                    <td>
                                        @if ($caja->fecha_cierre)
                                            <div style="font-size:.82rem;font-weight:700;color:var(--hp-ink);">{{ $caja->usuarioCierre->name ?? 'Usuario' }}</div>
                                            <div style="font-size:.72rem;color:var(--hp-muted);">{{ optional($caja->fecha_cierre)->format('d/m/Y h:i A') }}</div>
                                        @elseif ($caja->estado === 'cerrada')
                                            <span class="ca-closed-note"><i class="fas fa-check-circle mr-1"></i>Cerrada</span>
                                        @else
                                            <span style="font-size:.78rem;color:var(--hp-muted);font-style:italic;">En curso</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($caja->estado === 'abierta')
                                            <span class="badge-abierta"><i class="fas fa-circle mr-1" style="font-size:.45rem;vertical-align:middle;"></i>Abierta</span>
                                        @else
                                            <span class="badge-cerrada"><i class="fas fa-check mr-1"></i>Cerrada</span>
                                        @endif
                                    </td>
                                    <td style="font-weight:700;">S/ {{ number_format((float) $caja->total_ingresos, 2) }}</td>
                                    <td>
                                        <span class="{{ $diffClass }}">S/ {{ number_format($diff, 2) }}</span>
                                    </td>
                                    <td style="text-align:center;">
                                        <a href="{{ route('caja.ticket', $caja) }}" class="btn-receipt" title="Ver ticket" data-cash-ticket-modal>
                                            <i class="fas fa-receipt"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr class="empty-row">
                                    <td colspan="7">
                                        <i class="fas fa-inbox"></i>
                                        No hay aperturas de caja registradas todavía.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
@include('caja.partials.ticket-modal')
@stop

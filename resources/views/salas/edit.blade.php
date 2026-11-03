@extends('layouts.admin')

@section('title', 'Editar Sala')

<head>
    <link rel="icon" href="{{ asset('icons/sala.png') }}" type="image/x-icon">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500&display=swap">
    <style>
        body, .content-wrapper { background: #f5f6fa !important; }

        .sala-root {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            padding: 3rem 1.5rem 4rem;
            position: relative;
            overflow: hidden;
        }

        .bg-dots {
            position: fixed; inset: 0; pointer-events: none; z-index: 0;
            background-image: radial-gradient(circle, #c8c8c8 1px, transparent 1px);
            background-size: 28px 28px;
            opacity: 0.4;
        }

        .sala-panel {
            position: relative; z-index: 1;
            max-width: 700px; /* Aumentado de 560 a 700px */
            margin: 0 auto;
            background: var(--hp-surface);
            border: 0.5px solid #e0e0e0;
            border-radius: 24px; /* Bordes un poco más redondeados */
            overflow: hidden;
            box-shadow: 0 12px 48px rgba(0,0,0,0.08);
        }

        .sala-header {
            padding: 2.5rem 3rem 2rem; /* Más espacio interior */
            border-bottom: 0.5px solid #ebebeb;
            display: flex; align-items: flex-start; gap: 1.25rem;
        }

        .sala-icon-wrap {
            width: 56px; height: 56px; flex-shrink: 0; /* Ícono más grande */
            background: #E1F5EE;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
        }

        .sala-eyebrow {
            font-size: 13px; font-weight: 500; letter-spacing: 0.1em; text-transform: uppercase;
            color: #0F6E56; margin: 0 0 6px;
        }

        .sala-title {
            font-family: 'DM Serif Display', serif;
            font-size: 32px; /* Título más grande */
            font-weight: 400; margin: 0;
            color: var(--hp-ink); line-height: 1.2;
        }

        .sala-title em { font-style: italic; color: #1D9E75; }

        .sala-body {
            padding: 2.5rem 3rem 3rem; /* Más espacio en el cuerpo */
            display: flex; flex-direction: column; gap: 1.75rem; /* Más separación entre campos */
        }

        .field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }

        .field { display: flex; flex-direction: column; gap: 8px; }

        .field > label {
            font-size: 13px !important; font-weight: 500 !important; letter-spacing: 0.08em;
            text-transform: uppercase; color: var(--hp-muted) !important; margin-bottom: 0 !important;
        }

        .field-inner {
            background: #f8f9fb;
            border: 0.5px solid #e0e0e0;
            border-radius: 12px;
            padding: 14px 18px; /* Inputs más altos */
            display: flex; align-items: center; gap: 12px;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .field-inner:hover { border-color: #b0b0b0; }
        .field-inner:focus-within { border-color: #1D9E75; box-shadow: 0 0 0 4px rgba(29,158,117,0.12); }

        .field-inner svg { width: 18px; height: 18px; flex-shrink: 0; opacity: 0.4; } /* Íconos interiores más grandes */

        .field-inner input,
        .field-inner select {
            border: none !important; outline: none !important;
            background: transparent !important;
            box-shadow: none !important;
            font-family: 'DM Sans', sans-serif !important;
            font-size: 16px !important; font-weight: 400 !important; /* Letra de input más grande */
            color: var(--hp-ink) !important;
            width: 100%; padding: 0 !important; margin: 0 !important;
        }

        .field-inner select { appearance: none; cursor: pointer; }

        /* Tipo de sala */
        .tipo-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        .tipo-btn {
            border: 0.5px solid #e0e0e0;
            border-radius: 14px;
            padding: 16px 20px; /* Botones de tipo más grandes */
            cursor: pointer;
            display: flex; align-items: center; gap: 14px;
            background: #f8f9fb;
            transition: all 0.15s;
            user-select: none;
        }

        .tipo-btn:hover { border-color: #b0b0b0; }

        .tipo-btn.active {
            border: 1.5px solid #1D9E75;
            background: #E1F5EE;
        }

        .tipo-dot {
            width: 22px; height: 22px; border-radius: 50%; /* Check dot más grande */
            border: 1.5px solid #b0b0b0; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.15s;
        }

        .tipo-btn.active .tipo-dot { border-color: #1D9E75; background: #1D9E75; }

        .tipo-dot-inner {
            width: 10px; height: 10px; border-radius: 50%;
            background: white; opacity: 0; transition: opacity 0.15s;
        }

        .tipo-btn.active .tipo-dot-inner { opacity: 1; }

        .tipo-label { font-size: 16px; color: var(--hp-ink); font-weight: 500; }
        .tipo-sub { font-size: 13px; color: var(--hp-muted); margin-top: 2px; }

        /* Estado chips */
        .estado-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }

        .estado-chip {
            border: 0.5px solid #e0e0e0;
            border-radius: 40px;
            padding: 12px 14px; /* Chips más gruesos */
            cursor: pointer;
            text-align: center;
            font-size: 14px; font-weight: 500; /* Letra más grande */
            background: #f8f9fb;
            color: var(--hp-muted);
            transition: all 0.15s;
            user-select: none;
        }

        .estado-chip:hover { border-color: #b0b0b0; }
        .estado-chip.active-disp { background: #E1F5EE; color: #0F6E56; border-color: #5DCAA5; }
        .estado-chip.active-ocup { background: #FAECE7; color: #993C1D; border-color: #F0997B; }
        .estado-chip.active-mant { background: #FAEEDA; color: #854F0B; border-color: #FAC775; }

        /* Footer */
        .sala-footer {
            padding: 1.75rem 3rem; /* Footer más espacioso */
            border-top: 0.5px solid #ebebeb;
            display: flex; justify-content: space-between; align-items: center;
            background: #f8f9fb;
        }

        .btn-cancel-custom {
            font-family: 'DM Sans', sans-serif;
            font-size: 15px; font-weight: 500; /* Letra más grande */
            color: var(--hp-muted);
            background: none; border: none; cursor: pointer; padding: 0;
            display: flex; align-items: center; gap: 8px;
            text-decoration: none;
            transition: color 0.15s;
        }

        .btn-cancel-custom:hover { color: var(--hp-ink); }

        .btn-save-custom {
            font-family: 'DM Sans', sans-serif;
            font-size: 16px; font-weight: 500;
            color: white !important; background: #1D9E75 !important;
            border: none !important; border-radius: 12px !important;
            padding: 14px 32px !important; /* Botón de guardar más robusto */
            cursor: pointer;
            display: flex; align-items: center; gap: 10px;
            transition: background 0.15s !important;
        }

        .btn-save-custom:hover { background: #0F6E56 !important; }
        
        /* Ajuste para pantallas pequeñas */
        @media (max-width: 600px) {
            .field-row { grid-template-columns: 1fr; }
            .sala-panel { border-radius: 0; border: none; }
            .sala-root { padding: 0; }
        }
    </style>
</head>

@section('content_header')
@stop

@section('content')
<div class="sala-root">
    <div class="bg-dots"></div>

    <div class="sala-panel">

        {{-- Header --}}
        <div class="sala-header">
            <div class="sala-icon-wrap">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none"
                     stroke="#1D9E75" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="14" rx="2"/>
                    <path d="M8 21h8M12 17v4"/>
                </svg>
            </div>
            <div>
                <p class="sala-eyebrow">Gestión de salas</p>
                <h1 class="sala-title">Editar <em>sala</em></h1>
            </div>
        </div>

        {{-- Form --}}
        <form action="{{ route('salas.update', $sala) }}" method="POST" id="salaForm">
            @csrf
            @method('PUT')

            {{-- Hidden inputs para estado y tipo --}}
            <input type="hidden" name="estado" id="estadoInput" value="{{ $sala->estado }}">
            <input type="hidden" name="tipo" id="tipoInput" value="{{ $sala->tipo }}">

            <div class="sala-body">

                {{-- Nombre y Capacidad --}}
                <div class="field-row">
                    <div class="field">
                        <label>Nombre</label>
                        <div class="field-inner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <rect x="2" y="7" width="20" height="14" rx="2"/>
                                <path d="M16 3H8"/>
                            </svg>
                            <input type="text" name="nombre" value="{{ $sala->nombre }}"
                                   placeholder="Ej: Sala 1, Sala VIP A" required>
                        </div>
                    </div>
                    <div class="field">
                        <label>Capacidad</label>
                        <div class="field-inner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M3 21v-2a4 4 0 014-4h4a4 4 0 014 4v2"/>
                                <path d="M16 3.13a4 4 0 010 7.75"/><path d="M21 21v-2a4 4 0 00-3-3.87"/>
                            </svg>
                            <input type="number" name="capacidad" value="{{ $sala->capacidad }}"
                                   min="1" placeholder="Asientos" required>
                        </div>
                    </div>
                </div>

                {{-- Estado --}}
                <div class="field">
                    <label>Estado</label>
                    <div class="estado-grid">
                        <div class="estado-chip {{ strtolower((string) $sala->estado) == 'disponible' ? 'active-disp' : '' }}"
                             onclick="setEstado(this, 'disponible', 'disp')">
                            Disponible
                        </div>
                        <div class="estado-chip {{ strtolower((string) $sala->estado) == 'ocupado' ? 'active-ocup' : '' }}"
                             onclick="setEstado(this, 'ocupado', 'ocup')">
                            Ocupada
                        </div>
                        <div class="estado-chip {{ strtolower((string) $sala->estado) == 'mantenimiento' ? 'active-mant' : '' }}"
                             onclick="setEstado(this, 'mantenimiento', 'mant')">
                            Mantenimiento
                        </div>
                    </div>
                </div>

                {{-- Tipo --}}
                <div class="field">
                    <label>Tipo de sala</label>
                    <div class="tipo-grid">
                        <div class="tipo-btn {{ $sala->tipo == 'Normal' ? 'active' : '' }}"
                             onclick="setTipo(this, 'Normal')">
                            <div class="tipo-dot"><div class="tipo-dot-inner"></div></div>
                            <div>
                                <div class="tipo-label">Normal</div>
                                <div class="tipo-sub">Estándar</div>
                            </div>
                        </div>
                        <div class="tipo-btn {{ $sala->tipo == 'VIP' ? 'active' : '' }}"
                             onclick="setTipo(this, 'VIP')">
                            <div class="tipo-dot"><div class="tipo-dot-inner"></div></div>
                            <div>
                                <div class="tipo-label">VIP</div>
                                <div class="tipo-sub">Preferencial</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div class="sala-footer">
                <a href="{{ route('salas.index') }}" class="btn-cancel-custom">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M19 12H5M12 5l-7 7 7 7"/>
                    </svg>
                    Cancelar
                </a>
                <button type="submit" class="btn-save-custom">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                         stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 6L9 17l-5-5"/>
                    </svg>
                    Actualizar sala
                </button>
            </div>

        </form>
    </div>
</div>

<script>
    function setEstado(el, valor, key) {
        document.querySelectorAll('.estado-chip').forEach(c => {
            c.className = 'estado-chip';
        });
        el.classList.add('active-' + key);
        document.getElementById('estadoInput').value = valor;
    }

    function setTipo(el, valor) {
        document.querySelectorAll('.tipo-btn').forEach(b => b.classList.remove('active'));
        el.classList.add('active');
        document.getElementById('tipoInput').value = valor;
    }
</script>
@endsection

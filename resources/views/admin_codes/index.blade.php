@extends('layouts.admin')
@section('title', 'Código de Administrador')

@push('css')
{{-- Estilos personalizados con el NUEVO color verde --}}
<style>
    /* Definimos la paleta de colores basada en tu imagen:
      - Verde Principal: '#28C76F' (Un verde vibrante similar al del botón)
      - Verde Oscuro (Hover): '#23b363'
      - Verde Pastel (Fondo Alerta): '#eafaf1' (Similar al fondo del icono)
      - Verde Sombra: rgba(40, 199, 111, 0.3)
    */

    .security-panel-wrapper {
        background: var(--hp-surface);
        border-radius: 16px;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.08);
        padding: 2.5rem;
        text-align: center;
        max-width: 550px;
        margin: 2rem auto;
    }

    .panel-icon-header {
        font-size: 3.5rem;
        margin-bottom: 1.5rem;
        /* Icono con el nuevo degradado verde */
        background: linear-gradient(45deg, #28C76F, #23b363);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .security-panel-wrapper h2 {
        font-weight: 700;
        color: var(--hp-ink);
        margin-bottom: 0.5rem;
    }
    
    .security-panel-wrapper .text-muted {
        font-size: 1.1rem;
        margin-bottom: 2.5rem;
    }

    /* Estilo de input moderno */
    .form-group-modern {
        text-align: left;
        margin-bottom: 1.5rem;
    }
    
    .form-label-modern {
        font-weight: 600;
        color: var(--hp-ink);
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        display: inline-block;
    }
    
    .form-control-modern {
        display: block;
        width: 100%;
        font-size: 1.1rem;
        font-weight: 500;
        color: var(--hp-ink);
        background-color: var(--hp-surface-2);
        border: 2px solid #f8f9fa;
        border-radius: 10px;
        padding: 0.85rem 1.1rem;
        transition: all 0.2s ease-in-out;
    }
    
    .form-control-modern:focus {
        background-color: var(--hp-surface);
        outline: none;
        border-color: #28C76F; /* Borde verde al enfocar */
        box-shadow: 0 0 0 4px rgba(40, 199, 111, 0.15); /* Sombra exterior verde */
    }

    /* Manejo de error para el input moderno */
    .form-control-modern.is-invalid {
        border-color: #dc3545;
    }
    .form-control-modern.is-invalid:focus {
        box-shadow: 0 0 0 4px rgba(220,53,69,0.1);
    }
    
    /* Botón moderno tipo "Píldora" con el nuevo verde */
    .btn-primary-modern {
        background-color: #28C76F; /* Verde del botón */
        border: none;
        border-radius: 50px; /* Píldora */
        padding: 0.85rem 2.5rem;
        font-size: 1rem;
        font-weight: 600;
        color: #ffffff;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(40, 199, 111, 0.3); /* Sombra verde */
    }
    
    .btn-primary-modern:hover {
        background-color: #23b363; /* Verde más oscuro */
        color: #ffffff;
        box-shadow: 0 6px 20px rgba(40, 199, 111, 0.4); /* Sombra más grande */
        transform: translateY(-2px);
    }
    
    /* Alerta interna sutil con el verde pastel */
    .internal-alert {
        background: #eafaf1; /* Fondo verde pastel (como el icono) */
        border: none;
        border-left: 4px solid #28C76F; /* Borde izquierdo verde */
        color: #1a7949; /* Texto verde oscuro (para legibilidad) */
        text-align: left;
        font-size: 0.9rem;
        padding: 0.8rem 1rem;
        border-radius: 8px;
        margin-top: 1.5rem;
    }

</style>
@endpush



@section('content')
<div class="container-fluid">

    {{-- Alerta de éxito (fuera del panel) --}}
    @if(session('success'))
        <div class="row d-flex justify-content-center">
            <div class="col-lg-7">
                {{-- Usamos la alerta 'alert-success' estándar de AdminLTE que también es verde --}}
                <div class="alert alert-success alert-dismissible fade show shadow-sm">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            </div>
        </div>
    @endif

    {{-- El Panel de Seguridad Moderno --}}
    <div class="security-panel-wrapper">
        
        <div class="panel-icon-header">
            <i class="fas fa-shield-alt"></i>
        </div>
        
        <h2>Actualizar Código</h2>
        <p class="text-muted">Establece tu código de administrador secreto.</p>
        
        <form action="{{ route('admin-codes.store') }}" method="POST" autocomplete="off">
            @csrf

            @if ($adminCode && ! auth()->user()->hasRole('super-admin'))
                <div class="form-group-modern">
                    <label for="codigo_actual" class="form-label-modern">Código actual</label>
                    <input type="password" name="codigo_actual" id="codigo_actual"
                           class="form-control-modern @error('codigo_actual') is-invalid @enderror"
                           autocomplete="off" required>
                    @error('codigo_actual')
                        <span class="invalid-feedback d-block text-left mt-2">{{ $message }}</span>
                    @enderror
                </div>
            @endif
            
            <div class="form-group-modern">
                <label for="code" class="form-label-modern">Nuevo Código Secreto</label>
                <input type="password" name="code" id="code" 
                       class="form-control-modern @error('code') is-invalid @enderror" 
                       placeholder="••••••••••••"
                       minlength="6" maxlength="50" autocomplete="new-password"
                       required>
                <small class="d-block text-left text-muted mt-2" style="font-size:.8rem;margin:0;">Mínimo 6 caracteres, sin espacios. Se guarda cifrado: nadie podrá verlo después, así que guárdalo en un lugar seguro.</small>
                       
                @error('code')
                    <span class="invalid-feedback d-block text-left mt-2">{{ $message }}</span>
                @enderror
            </div>

            @if($adminCode)
                <div class="alert internal-alert">
                    <i class="fas fa-info-circle mr-1"></i> 
                    Ya existe un código. El nuevo lo reemplazará.
                </div>
            @endif

            <button type="submit" class="btn btn-primary-modern mt-3">
                <i class="fas fa-save mr-2"></i>Guardar Código
            </button>
            
        </form>
    </div>
</div>
@stop

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        console.log('Gestión de código de administrador lista');
    });
</script>
@endpush

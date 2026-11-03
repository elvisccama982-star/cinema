@extends('layouts.admin')

@section('title', 'Cambio obligatorio de clave')

@section('content')
<style>
    .security-wrapper {
        min-height: calc(100vh - 150px);
        display: flex;
        align-items: center;
    }
    .security-card {
        border: none;
        border-radius: 20px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
        overflow: hidden;
        background: #ffffff;
    }
    .security-header {
        background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
        padding: 40px 30px 30px;
        text-align: center;
        color: #ffffff;
        position: relative;
    }
    .security-header::after {
        content: '';
        position: absolute;
        bottom: -20px;
        left: -10%;
        width: 120%;
        height: 40px;
        background: #ffffff;
        border-radius: 50%;
    }
    .icon-circle {
        width: 72px;
        height: 72px;
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(8px);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin: 0 auto 16px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        border: 2px solid rgba(255, 255, 255, 0.2);
    }
    .form-control-custom {
        border-radius: 12px;
        padding: 14px 18px;
        height: auto;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    .form-control-custom:focus {
        background-color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
    }
    .btn-custom {
        border-radius: 12px;
        padding: 12px 24px;
        font-weight: 600;
        font-size: 1rem;
        transition: all 0.3s ease;
    }
    .btn-primary-custom {
        background: #2563eb;
        border: none;
        color: white;
    }
    .btn-primary-custom:hover {
        background: #1d4ed8;
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(37, 99, 235, 0.25);
        color: white;
    }
    .btn-outline-custom {
        background: transparent;
        border: 2px solid #e2e8f0;
        color: #64748b;
    }
    .btn-outline-custom:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #475569;
    }
    .info-box-custom {
        background-color: #eff6ff;
        border-left: 4px solid #3b82f6;
        border-radius: 8px;
        padding: 16px;
    }
    .info-box-icon {
        color: #3b82f6;
        font-size: 20px;
    }
</style>

<div class="container py-4 security-wrapper">
    <div class="row justify-content-center w-100">
        <div class="col-md-8 col-lg-6 col-xl-5">
            <div class="security-card">
                <div class="security-header">
                    <div class="icon-circle">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                  
                    <p class="mb-0 text-white-50" style="font-size: 0.95rem;">Actualización de seguridad requerida</p>
                </div>

                <div class="card-body p-4 p-md-5 pt-3">
                    
                    @if (session('warning'))
                        <div class="alert alert-warning border-0 shadow-sm rounded text-dark d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle mr-2 text-warning" style="font-size: 1.2rem;"></i>
                            <div>{{ session('warning') }}</div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger border-0 shadow-sm rounded">
                            <div class="d-flex align-items-center mb-2 font-weight-bold">
                                <i class="fas fa-times-circle mr-2" style="font-size: 1.2rem;"></i>
                                Por favor, corrige los siguientes errores:
                            </div>
                            <ul class="mb-0 pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="text-center mb-4">
                        <p class="text-muted" style="font-size: 1.05rem;">
                            Hola, <strong class="text-dark">{{ $user->name }}</strong>. Estás usando una clave temporal. Para continuar navegando de forma segura, debes establecer una clave personal.
                        </p>
                    </div>

                    <form method="POST" action="{{ route('security.force-password.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark mb-2">
                                <i class="fas fa-lock text-muted mr-1"></i> Nueva clave
                            </label>
                            <input type="password" name="password" class="form-control form-control-custom" placeholder="Mínimo 8 caracteres" required>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold text-dark mb-2">
                                <i class="fas fa-check-circle text-muted mr-1"></i> Confirmar nueva clave
                            </label>
                            <input type="password" name="password_confirmation" class="form-control form-control-custom" placeholder="Vuelve a escribir la clave" required>
                        </div>

                        <div class="info-box-custom d-flex mb-4">
                            <div class="info-box-icon mr-3 mt-1">
                                <i class="far fa-lightbulb"></i>
                            </div>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1">Recomendación de seguridad</h6>
                                <p class="text-muted mb-0 small">
                                    Utiliza una combinación de letras mayúsculas, minúsculas, números y al menos un símbolo especial (como @, #, $). No la compartas con nadie.
                                </p>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-3 mt-2">
                            <button type="submit" class="btn btn-custom btn-primary-custom w-100 mb-2">
                                <i class="fas fa-save mr-2"></i> Guardar y continuar
                            </button>
                            
                            <button type="button" class="btn btn-custom btn-outline-custom w-100" onclick="event.preventDefault(); document.getElementById('forcePasswordLogoutForm').submit();">
                                <i class="fas fa-sign-out-alt mr-2"></i> Cerrar sesión por ahora
                            </button>
                        </div>
                    </form>

                    <form id="forcePasswordLogoutForm" method="POST" action="{{ route('logout') }}" class="d-none">
                        @csrf
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@stop

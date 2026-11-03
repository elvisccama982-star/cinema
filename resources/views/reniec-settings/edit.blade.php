@extends('layouts.admin')

@section('title', 'API RENIEC')

@section('content_header')
    <div class="reniec-heading">
        <div>
            <span class="reniec-eyebrow"><i class="bi bi-plug-fill"></i> Integraciones</span>
            <h1>API RENIEC</h1>
            <p>Configura la consulta de DNI para completar los datos de tus clientes.</p>
        </div>
        <span class="reniec-status {{ $tokenConfigured ? 'is-ready' : 'is-pending' }}">
            <i class="bi bi-circle-fill"></i>
            {{ $tokenConfigured ? 'Configurada' : 'Pendiente' }}
        </span>
    </div>
@stop

@section('content')
    @php($testResult = session('reniec_test'))

    <style>
        .reniec-shell { max-width: 1180px; margin: 0 auto; }
        .reniec-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; }
        .reniec-heading h1 { margin:.18rem 0 .28rem; font-size:1.55rem; font-weight:800; letter-spacing:-.035em; color:var(--hp-ink); }
        .reniec-heading p { margin:0; color:var(--hp-muted); font-size:.9rem; }
        .reniec-eyebrow { color:var(--hp-primary); font-size:.69rem; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
        .reniec-eyebrow i { margin-right:.35rem; }
        .reniec-status { display:inline-flex; align-items:center; gap:.45rem; min-height:34px; padding:.45rem .72rem; border-radius:999px; font-size:.76rem; font-weight:750; white-space:nowrap; }
        .reniec-status i { font-size:.48rem; }
        .reniec-status.is-ready { background:var(--hp-success-soft); color:var(--hp-success); }
        .reniec-status.is-pending { background:var(--hp-warning-soft); color:var(--hp-warning); }
        .reniec-grid { display:grid; grid-template-columns:minmax(0, 1.55fr) minmax(280px, .75fr); gap:1rem; margin-top:1.1rem; align-items:start; }
        .reniec-card { background:var(--hp-surface); border:1px solid var(--hp-border); border-radius:var(--hp-radius-lg); box-shadow:var(--hp-shadow); padding:1.15rem; }
        .reniec-card + .reniec-card { margin-top:1rem; }
        .reniec-card-head { display:flex; align-items:flex-start; gap:.75rem; padding-bottom:1rem; margin-bottom:1rem; border-bottom:1px solid var(--hp-border); }
        .reniec-card-icon { width:40px; height:40px; flex:0 0 40px; display:inline-flex; align-items:center; justify-content:center; border-radius:12px; background:var(--hp-accent-soft); color:var(--hp-primary); font-size:1.08rem; }
        .reniec-card-title { margin:0; color:var(--hp-ink); font-size:1rem; font-weight:800; }
        .reniec-card-subtitle { margin:.2rem 0 0; color:var(--hp-muted); font-size:.8rem; line-height:1.45; }
        .reniec-form-grid { display:grid; grid-template-columns:minmax(0, 1fr) 150px; gap:.95rem; }
        .reniec-field { display:flex; flex-direction:column; gap:.36rem; }
        .reniec-field label { margin:0; color:var(--hp-ink); font-size:.8rem; font-weight:750; }
        .reniec-field small { color:var(--hp-muted); font-size:.74rem; line-height:1.4; }
        .reniec-field .invalid-feedback { display:flex; align-items:center; gap:.35rem; margin-top:.05rem; color:var(--hp-danger); font-size:.74rem; font-weight:650; }
        .reniec-field .invalid-feedback::before { content:'!'; display:inline-flex; align-items:center; justify-content:center; width:16px; height:16px; border-radius:50%; background:var(--hp-danger-soft); color:var(--hp-danger); font-size:.64rem; font-weight:800; }
        .reniec-control { width:100%; min-height:44px; border:1px solid var(--hp-border); border-radius:var(--hp-radius-sm); background:var(--hp-surface-2); color:var(--hp-ink); padding:.68rem .78rem; font-size:.88rem; transition:border-color var(--hp-motion), box-shadow var(--hp-motion), background-color var(--hp-motion); }
        .reniec-control:focus { outline:0; border-color:var(--hp-primary); background:var(--hp-surface); box-shadow:var(--hp-focus); }
        .reniec-control.is-invalid { border-color:var(--hp-danger); }
        .reniec-help { display:flex; align-items:flex-start; gap:.62rem; margin-top:1rem; padding:.82rem .9rem; border:1px solid var(--hp-info-soft); border-radius:var(--hp-radius-md); background:var(--hp-info-soft); color:var(--hp-info); font-size:.78rem; line-height:1.5; }
        .reniec-actions { display:flex; justify-content:flex-end; gap:.65rem; margin-top:1rem; }
        .reniec-actions .btn, .reniec-test .btn { min-height:42px; border-radius:11px; font-weight:750; box-shadow:0 5px 12px rgba(var(--hp-primary-rgb), .08); }
        .reniec-actions .btn-outline-secondary { border-color:var(--hp-border) !important; background:var(--hp-surface-2) !important; color:var(--hp-ink) !important; }
        .reniec-actions .btn-outline-secondary:hover { border-color:rgba(var(--hp-primary-rgb), .28) !important; background:var(--hp-accent-soft) !important; color:var(--hp-primary-dark) !important; }
        .reniec-primary { background:var(--hp-primary) !important; border-color:var(--hp-primary) !important; color:#fff !important; }
        .reniec-primary:hover { background:var(--hp-primary-dark) !important; border-color:var(--hp-primary-dark) !important; }
        .reniec-summary { display:grid; gap:.7rem; }
        .reniec-summary-row { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.72rem 0; border-bottom:1px solid var(--hp-border); font-size:.8rem; }
        .reniec-summary-row:last-child { border-bottom:0; padding-bottom:0; }
        .reniec-summary-label { color:var(--hp-muted); }
        .reniec-summary-value { color:var(--hp-ink); font-weight:750; text-align:right; word-break:break-word; }
        .reniec-test { display:flex; flex-direction:column; gap:.65rem; }
        .reniec-test label { margin:0; color:var(--hp-ink); font-size:.8rem; font-weight:750; }
        .reniec-test .btn-outline-primary { border-color:var(--hp-primary) !important; background:var(--hp-accent-soft) !important; color:var(--hp-primary) !important; box-shadow:none; }
        .reniec-test .btn-outline-primary:hover { border-color:var(--hp-primary-dark) !important; background:var(--hp-primary) !important; color:#fff !important; box-shadow:0 7px 16px rgba(var(--hp-primary-rgb), .18); }
        .reniec-test-result { display:flex; align-items:flex-start; gap:.55rem; padding:.75rem .8rem; border-radius:var(--hp-radius-sm); font-size:.78rem; line-height:1.45; }
        .reniec-test-result.is-ok { background:var(--hp-success-soft); color:var(--hp-success); }
        .reniec-test-result.is-error { background:var(--hp-danger-soft); color:var(--hp-danger); }
        .reniec-note { color:var(--hp-muted); font-size:.76rem; line-height:1.55; }
        .reniec-note strong { color:var(--hp-ink); }
        @media (max-width: 900px) { .reniec-grid { grid-template-columns:1fr; } }
        @media (max-width: 620px) { .reniec-heading { align-items:flex-start; flex-direction:column; } .reniec-form-grid { grid-template-columns:1fr; } .reniec-actions { flex-direction:column-reverse; } .reniec-actions .btn { width:100%; } }
    </style>

    <div class="reniec-shell">
        @if (session('success'))
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill mr-2"></i>{{ session('success') }}
            </div>
        @endif

        <div class="reniec-grid">
            <section class="reniec-card">
                <div class="reniec-card-head">
                    <span class="reniec-card-icon"><i class="bi bi-person-vcard-fill"></i></span>
                    <div>
                        <h2 class="reniec-card-title">Credenciales de consulta</h2>
                        <p class="reniec-card-subtitle">La conexión se usa cuando un DNI no existe todavía en la base local.</p>
                    </div>
                </div>

                <form action="{{ route('reniec-settings.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="reniec-form-grid">
                        <div class="reniec-field">
                            <label for="base_url">URL base del proveedor</label>
                            <input id="base_url" name="base_url" type="url" class="reniec-control @error('base_url') is-invalid @enderror" value="{{ old('base_url', $baseUrl) }}" placeholder="https://api.perudevs.com/api/v1" required>
                            <small>Endpoint compatible con la consulta de DNI configurada en el sistema.</small>
                            @error('base_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <div class="reniec-field">
                            <label for="timeout">Tiempo de espera</label>
                            <input id="timeout" name="timeout" type="number" min="3" max="60" class="reniec-control @error('timeout') is-invalid @enderror" value="{{ old('timeout', $timeout) }}" required>
                            <small>Segundos, entre 3 y 60.</small>
                            @error('timeout')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="reniec-field mt-3">
                        <label for="token">Token de acceso</label>
                        <input id="token" name="token" type="password" class="reniec-control @error('token') is-invalid @enderror" value="" placeholder="{{ $tokenConfigured ? 'Token guardado · escribe solo si deseas reemplazarlo' : 'Pega aquí el token del proveedor' }}" autocomplete="new-password">
                        <small>Por seguridad no se muestra el token actual. Si lo dejas vacío, se conservará el valor guardado.</small>
                        @error('token')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="reniec-help">
                        <i class="bi bi-shield-lock-fill"></i>
                        <span>El token se mantiene oculto en pantalla y se guarda en la configuración del servidor. No se almacena en la base de datos.</span>
                    </div>

                    <div class="reniec-actions">
                        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn reniec-primary"><i class="bi bi-check2 mr-1"></i>Guardar configuración</button>
                    </div>
                </form>
            </section>

            <aside>
                <section class="reniec-card">
                    <div class="reniec-card-head">
                        <span class="reniec-card-icon"><i class="bi bi-activity"></i></span>
                        <div>
                            <h2 class="reniec-card-title">Estado de integración</h2>
                            <p class="reniec-card-subtitle">Resumen de la configuración actual.</p>
                        </div>
                    </div>
                    <div class="reniec-summary">
                        <div class="reniec-summary-row"><span class="reniec-summary-label">Proveedor</span><span class="reniec-summary-value">PeruDevs / DNI</span></div>
                        <div class="reniec-summary-row"><span class="reniec-summary-label">Token</span><span class="reniec-summary-value">{{ $tokenConfigured ? 'Configurado' : 'No configurado' }}</span></div>
                        <div class="reniec-summary-row"><span class="reniec-summary-label">Timeout</span><span class="reniec-summary-value">{{ $timeout }} segundos</span></div>
                    </div>
                </section>

                <section class="reniec-card">
                    <div class="reniec-card-head">
                        <span class="reniec-card-icon"><i class="bi bi-lightning-charge-fill"></i></span>
                        <div>
                            <h2 class="reniec-card-title">Probar conexión</h2>
                            <p class="reniec-card-subtitle">Haz una consulta controlada para confirmar que responde.</p>
                        </div>
                    </div>

                    <form class="reniec-test" action="{{ route('reniec-settings.test') }}" method="POST">
                        @csrf
                        <label for="test_dni">DNI de prueba</label>
                        <input id="test_dni" name="test_dni" type="text" inputmode="numeric" maxlength="8" class="reniec-control @error('test_dni') is-invalid @enderror" value="{{ old('test_dni') }}" placeholder="00000000" required>
                        @error('test_dni')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-outline-primary"><i class="bi bi-arrow-repeat mr-1"></i>Probar ahora</button>
                    </form>

                    @if (is_array($testResult))
                        <div class="reniec-test-result {{ $testResult['success'] ? 'is-ok' : 'is-error' }} mt-3" role="status">
                            <i class="bi {{ $testResult['success'] ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }}"></i>
                            <span>{{ $testResult['message'] }}</span>
                        </div>
                    @endif
                </section>

                <section class="reniec-card">
                    <p class="reniec-note mb-0"><strong>Cómo funciona:</strong> primero se busca el DNI en Clientes. Solo si no existe localmente, el sistema consulta el proveedor y guarda el resultado para reutilizarlo después.</p>
                </section>
            </aside>
        </div>
    </div>
@stop

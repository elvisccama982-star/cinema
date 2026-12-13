@extends('layouts.admin')

@section('title', 'Mi perfil')

@section('content')
@php
    $rol = optional($user->roles->first())->name;
    // Si el archivo ya no existe se muestran las iniciales en lugar de una imagen rota.
    $fotoUrl = $user->foto && \Illuminate\Support\Facades\Storage::disk("public")->exists($user->foto) ? asset("storage/" . $user->foto) : null;
    $iniciales = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $eventos = [
        'login.success' => ['Inició sesión', 'fa-sign-in-alt', 'ok'],
        'login.two_factor.failed' => ['Código de verificación incorrecto', 'fa-shield-alt', 'warn'],
        'account.two_factor.enabled' => ['Activó Google Authenticator', 'fa-shield-alt', 'ok'],
        'account.two_factor.disabled' => ['Google Authenticator desactivado', 'fa-shield-alt', 'warn'],
        'login.failed' => ['Intento fallido', 'fa-exclamation', 'warn'],
        'login.blocked' => ['Acceso bloqueado', 'fa-lock', 'crit'],
        'login.rejected' => ['Acceso rechazado', 'fa-ban', 'crit'],
        'logout' => ['Cerró sesión', 'fa-sign-out-alt', 'info'],
        'mobile.login.success' => ['Inició sesión en el móvil', 'fa-mobile-alt', 'ok'],
        'mobile.logout' => ['Cerró sesión en el móvil', 'fa-mobile-alt', 'info'],
        'account.locked' => ['Cuenta bloqueada', 'fa-lock', 'crit'],
        'account.unlocked' => ['Cuenta desbloqueada', 'fa-lock-open', 'info'],
        'account.deactivated' => ['Cuenta desactivada', 'fa-user-slash', 'crit'],
        'password.reset' => ['Clave restablecida', 'fa-key', 'warn'],
    ];
    $dispositivo = function (?string $ua) {
        $ua = (string) $ua;
        $sistema = str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'iPhone') ? 'iPhone'
            : (str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Mac') ? 'Mac' : 'Otro')));
        $nav = str_contains($ua, 'Edg') ? 'Edge' : (str_contains($ua, 'Chrome') ? 'Chrome'
            : (str_contains($ua, 'Firefox') ? 'Firefox' : (str_contains($ua, 'Safari') ? 'Safari' : '')));
        return trim($nav . ' · ' . $sistema, ' ·');
    };
@endphp

<div class="prf">
    @if(session('success'))
        <div class="prf-toast prf-toast--ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="prf-toast prf-toast--err"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif

    {{-- Cabecera --}}
    <section class="prf-hero">
        <div class="prf-avatar">
            @if($fotoUrl)
                <img src="{{ $fotoUrl }}" alt="Foto de {{ $user->name }}">
            @else
                <span>{{ $iniciales ?: 'U' }}</span>
            @endif
        </div>
        <div class="prf-hero__body">
            <h1 class="prf-hero__name">{{ $user->name }}</h1>
            <div class="prf-hero__meta">
                <span class="prf-chip prf-chip--accent"><i class="fas fa-id-badge"></i> {{ $rol ? ucfirst($rol) : 'Sin rol' }}</span>
                @if($user->username)<span class="prf-chip">{{ '@' . $user->username }}</span>@endif
                @if($user->sucursal)<span class="prf-chip"><i class="fas fa-store"></i> {{ $user->sucursal->name }}</span>@endif
                <span class="prf-chip {{ $user->activo ? 'prf-chip--ok' : 'prf-chip--off' }}">
                    <i class="fas fa-circle"></i> {{ $user->activo ? 'Activo' : 'Inactivo' }}
                </span>
            </div>
            <p class="prf-hero__since">Miembro desde {{ $user->created_at?->translatedFormat('d \d\e F \d\e Y') ?? '—' }}
                @if($user->last_login_at) · Último ingreso {{ $user->last_login_at->diffForHumans() }} @endif
            </p>
        </div>
    </section>

    {{-- Actividad del mes --}}
    <h2 class="prf-section">Tu actividad este mes</h2>
    <section class="cc-grid">
        <x-kpi-color color="blue" icono="fas fa-film" etiqueta="Servicios registrados" :valor="number_format($actividad['servicios'])" detalle="Este mes" />
        <x-kpi-color color="orange" icono="fas fa-shopping-bag" etiqueta="Ventas registradas" :valor="number_format($actividad['ventas'])" detalle="Este mes" />
        <x-kpi-color color="green" icono="fas fa-coins" etiqueta="Cobrado por ti" :valor="'S/ ' . number_format($actividad['cobrado'], 2)" detalle="Este mes" />
        <x-kpi-color color="purple" icono="fas fa-cash-register" etiqueta="Cajas aperturadas" :valor="number_format($actividad['cajas'])" detalle="Este mes" />
    </section>

    <div class="prf-grid">
        {{-- Datos personales --}}
        <section class="prf-card">
            <header class="prf-card__head">
                <span class="prf-stat__icon prf-stat__icon--sm" style="background:var(--ios-blue,#007aff)"><i class="fas fa-user"></i></span>
                <div>
                    <h3>Datos personales</h3>
                    <p>Tu nombre y correo aparecen en tickets y reportes.</p>
                </div>
            </header>

            <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="prf-form" id="prf-datos">
                @csrf
                @method('patch')
                <input type="hidden" name="quitar_foto" value="0" id="prf-quitar">

                <div class="prf-photo">
                    <div class="prf-avatar prf-avatar--sm" id="prf-preview">
                        @if($fotoUrl)
                            <img src="{{ $fotoUrl }}" alt="">
                        @else
                            <span>{{ $iniciales ?: 'U' }}</span>
                        @endif
                    </div>
                    <div class="prf-photo__actions">
                        <label class="prf-btn prf-btn--tinted mb-0">
                            <i class="fas fa-camera"></i> {{ $user->foto ? 'Cambiar foto' : 'Subir foto' }}
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/gif,image/webp" hidden id="prf-foto">
                        </label>
                        @if($user->foto)
                            <button type="button" class="prf-btn prf-btn--danger" id="prf-quitar-btn"><i class="fas fa-trash-alt"></i> Quitar</button>
                        @endif
                        <small>JPG, PNG o WEBP · máx. 2 MB</small>
                    </div>
                </div>
                @error('foto')<div class="prf-error">{{ $message }}</div>@enderror

                <div class="prf-list">
                    <label class="prf-field">
                        <span>Nombre</span>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
                    </label>
                    @error('name')<div class="prf-error">{{ $message }}</div>@enderror
                    <label class="prf-field">
                        <span>Correo</span>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
                    </label>
                    @error('email')<div class="prf-error">{{ $message }}</div>@enderror
                    <div class="prf-field prf-field--ro">
                        <span>Usuario</span>
                        <strong>{{ $user->username ?: '—' }}</strong>
                    </div>
                    <div class="prf-field prf-field--ro">
                        <span>Rol</span>
                        <strong>{{ $rol ? ucfirst($rol) : 'Sin rol asignado' }}</strong>
                    </div>
                </div>
                <p class="prf-hint">El usuario y el rol solo los cambia un administrador.</p>

                <div class="prf-actions">
                    <button type="submit" class="prf-btn prf-btn--primary"><i class="fas fa-check"></i> Guardar cambios</button>
                </div>
            </form>
        </section>

        {{-- Seguridad --}}
        <section class="prf-card">
            <header class="prf-card__head">
                <span class="prf-stat__icon prf-stat__icon--sm" style="background:var(--ios-red,#ff3b30)"><i class="fas fa-lock"></i></span>
                <div>
                    <h3>Seguridad</h3>
                    <p>
                        @if($user->password_changed_at)
                            Clave cambiada {{ $user->password_changed_at->diffForHumans() }}.
                        @else
                            Aún no has cambiado tu clave desde el perfil.
                        @endif
                    </p>
                </div>
            </header>

            <form method="post" action="{{ route('profile.password') }}" class="prf-form" id="prf-clave">
                @csrf
                @method('put')
                <div class="prf-list">
                    <label class="prf-field">
                        <span>Clave actual</span>
                        <input type="password" name="current_password" required autocomplete="current-password">
                        <button type="button" class="prf-eye" aria-label="Mostrar clave"><i class="fas fa-eye"></i></button>
                    </label>
                    @error('current_password', 'updatePassword')<div class="prf-error">{{ $message }}</div>@enderror
                    <label class="prf-field">
                        <span>Nueva clave</span>
                        <input type="password" name="password" required minlength="8" autocomplete="new-password" id="prf-nueva">
                        <button type="button" class="prf-eye" aria-label="Mostrar clave"><i class="fas fa-eye"></i></button>
                    </label>
                    @error('password', 'updatePassword')<div class="prf-error">{{ $message }}</div>@enderror
                    <label class="prf-field">
                        <span>Confirmar</span>
                        <input type="password" name="password_confirmation" required autocomplete="new-password" id="prf-confirma">
                        <button type="button" class="prf-eye" aria-label="Mostrar clave"><i class="fas fa-eye"></i></button>
                    </label>
                </div>
                <div class="prf-meter" aria-hidden="true"><i id="prf-meter"></i></div>
                <p class="prf-hint" id="prf-meter-text">Mínimo 8 caracteres. Mezcla letras, números y símbolos.</p>

                <div class="prf-actions">
                    <button type="submit" class="prf-btn prf-btn--primary"><i class="fas fa-key"></i> Cambiar clave</button>
                </div>
            </form>

            <h4 class="prf-sub">Accesos recientes</h4>
            @forelse($accesos as $acceso)
                @php [$texto, $icono, $tono] = $eventos[$acceso->event] ?? [ucfirst(str_replace(['.', '_'], ' ', $acceso->event)), 'fa-circle', 'info']; @endphp
                <div class="prf-row">
                    <span class="prf-row__icon prf-row__icon--{{ $tono }}"><i class="fas {{ $icono }}"></i></span>
                    <div class="prf-row__body">
                        <strong>{{ $texto }}</strong>
                        <small>{{ $dispositivo($acceso->user_agent) ?: 'Dispositivo desconocido' }} @if($acceso->ip_address)· {{ $acceso->ip_address }}@endif</small>
                    </div>
                    <time title="{{ $acceso->happened_at?->format('d/m/Y H:i') }}">{{ $acceso->happened_at?->diffForHumans() ?? '—' }}</time>
                </div>
            @empty
                <p class="prf-hint">Sin accesos registrados.</p>
            @endforelse
        </section>

        @include('profile.partials.dos-pasos')
    </div>
</div>
@stop

@section('css')
<style>
    .prf { max-width: 1180px; margin: 0 auto; padding: 8px 0 32px; }

    .prf-toast { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding: 12px 16px; border-radius: 14px; font-weight: 600; font-size: 14px; }
    .prf-toast--ok { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .prf-toast--err { background: rgba(255, 59, 48, .12); color: #d70015; }

    /* Cabecera */
    .prf-hero { display: flex; align-items: center; gap: 22px; padding: 26px; border-radius: 22px; color: #fff;
        background: linear-gradient(135deg, var(--hp-primary), color-mix(in srgb, var(--hp-primary) 55%, #5856d6));
        box-shadow: 0 12px 30px rgba(var(--hp-primary-rgb, 0, 122, 255), .25); }
    .prf-avatar { width: 96px; height: 96px; flex: 0 0 auto; border-radius: 50%; overflow: hidden; display: grid; place-items: center;
        background: rgba(255, 255, 255, .22); border: 3px solid rgba(255, 255, 255, .7); font-size: 34px; font-weight: 700; letter-spacing: -.02em; }
    .prf-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .prf-hero__body { min-width: 0; }
    .prf-hero__name { margin: 0 0 8px; color: #fff; font-size: 28px; font-weight: 700; letter-spacing: -.03em; }
    .prf-hero__meta { display: flex; flex-wrap: wrap; gap: 6px; }
    .prf-hero .prf-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 11px; border-radius: 999px;
        background: rgba(255, 255, 255, .2); color: #fff; font-size: 12.5px; font-weight: 600; }
    .prf-hero .prf-chip--accent { background: #fff; color: var(--hp-primary); }
    .prf-hero .prf-chip--ok i { color: #7dffa0; font-size: 7px; }
    .prf-hero .prf-chip--off i { color: #ffb4ae; font-size: 7px; }
    .prf-hero__since { margin: 10px 0 0; color: rgba(255, 255, 255, .82); font-size: 13px; }

    /* Actividad */
    .prf-section { margin: 26px 4px 10px; font-size: 20px; font-weight: 700; letter-spacing: -.02em; color: var(--hp-ink); }
    .prf-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .prf-stat { display: flex; flex-direction: column; gap: 4px; padding: 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0,0,0,.06)); }
    .prf-stat__icon { width: 34px; height: 34px; display: grid; place-items: center; flex: 0 0 auto; margin-bottom: 8px; border-radius: 10px; color: #fff; font-size: 15px; }
    .prf-stat__icon--sm { width: 30px; height: 30px; margin: 0; border-radius: 8px; font-size: 13px; }
    .prf-stat__value { font-size: 24px; font-weight: 700; letter-spacing: -.02em; color: var(--hp-ink); font-variant-numeric: tabular-nums; }
    .prf-stat__label { font-size: 13px; color: var(--hp-muted); }

    /* Tarjetas */
    .prf-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 16px; align-items: start; }
    .prf-card { padding: 20px; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0,0,0,.06)); }
    .prf-card__head { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 16px; }
    .prf-card__head h3 { margin: 0; font-size: 17px; font-weight: 700; color: var(--hp-ink); }
    .prf-card__head p { margin: 2px 0 0; font-size: 13px; color: var(--hp-muted); }

    .prf-photo { display: flex; align-items: center; gap: 14px; margin-bottom: 14px; }
    .prf-avatar--sm { width: 64px; height: 64px; font-size: 22px; border: 0; color: #fff; background: var(--hp-primary); }
    .prf-photo__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .prf-photo__actions small { width: 100%; color: var(--hp-muted); font-size: 12px; }

    /* Lista agrupada tipo Ajustes */
    .prf-list { overflow: hidden; border-radius: 14px; background: var(--ios-fill, #f2f2f7); }
    .prf-field { position: relative; display: flex; align-items: center; gap: 12px; min-height: 48px; margin: 0; padding: 0 14px; font-weight: 400; }
    .prf-field + .prf-field, .prf-error + .prf-field { border-top: 1px solid var(--hp-border); }
    .prf-field > span { flex: 0 0 110px; font-size: 14px; color: var(--hp-ink); }
    .prf-field input { flex: 1; min-width: 0; height: 46px; border: 0; outline: 0; background: transparent; color: var(--hp-ink); font-size: 15px; text-align: right; }
    .prf-field input:focus { color: var(--hp-primary); }
    .prf-field:focus-within { box-shadow: inset 0 0 0 2px rgba(var(--hp-primary-rgb), .45); }
    .prf-list .prf-field:first-child { border-top-left-radius: 14px; border-top-right-radius: 14px; }
    .prf-list .prf-field:last-child { border-bottom-left-radius: 14px; border-bottom-right-radius: 14px; }
    body.hp-app-shell .hp-main .prf-field input { height: 46px !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; outline: 0 !important; background: transparent !important; box-shadow: none !important; }
    .prf-field--ro strong { flex: 1; text-align: right; font-weight: 500; color: var(--hp-muted); }
    .prf-eye { border: 0; background: transparent; color: var(--hp-muted); padding: 6px; }
    .prf-error { padding: 0 14px 10px; color: var(--ios-red, #ff3b30); font-size: 12.5px; font-weight: 500; text-align: right; }
    .prf-photo + .prf-error { text-align: left; padding: 0 0 10px; }
    .prf-hint { margin: 8px 4px 0; font-size: 12.5px; color: var(--hp-muted); }

    .prf-meter { height: 5px; margin: 10px 4px 0; border-radius: 99px; background: var(--ios-fill, #f2f2f7); overflow: hidden; }
    .prf-meter i { display: block; height: 100%; width: 0; border-radius: inherit; transition: width .2s, background .2s; }

    .prf-actions { display: flex; justify-content: flex-end; margin-top: 16px; }
    .prf-btn { display: inline-flex; align-items: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; cursor: pointer; }
    .prf-btn--primary { background: var(--hp-primary); color: #fff; }
    .prf-btn--primary:hover { filter: brightness(1.07); }
    .prf-btn--tinted { background: rgba(var(--hp-primary-rgb, 0, 122, 255), .12); color: var(--hp-primary); }
    .prf-btn--danger { background: rgba(255, 59, 48, .12); color: var(--ios-red, #ff3b30); }

    .prf-sub { margin: 24px 0 6px; font-size: 13px; font-weight: 600; color: var(--hp-muted); text-transform: uppercase; letter-spacing: .04em; }
    .prf-row { position: relative; display: flex; align-items: center; gap: 12px; padding: 10px 0; }
    .prf-row + .prf-row::before { content: ""; position: absolute; top: 0; left: 44px; right: 0; border-top: 1px solid var(--hp-border); }
    .prf-row__icon { width: 32px; height: 32px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 9px; color: #fff; font-size: 13px; }
    .prf-row__icon--ok { background: var(--ios-green, #34c759); }
    .prf-row__icon--info { background: var(--ios-blue, #007aff); }
    .prf-row__icon--warn { background: var(--ios-orange, #ff9500); }
    .prf-row__icon--crit { background: var(--ios-red, #ff3b30); }
    .prf-row__body { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .prf-row__body strong { font-size: 14px; font-weight: 600; color: var(--hp-ink); }
    .prf-row__body small { font-size: 12.5px; color: var(--hp-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .prf-row time { font-size: 12.5px; color: var(--hp-muted); white-space: nowrap; }

    /* Google Authenticator */
    .prf-card--ancho { grid-column: 1 / -1; scroll-margin-top: 84px; }
    .prf-card--ancho .prf-card__head > div { flex: 1; }
    .prf-2fa-estado { flex: none; padding: 4px 11px; border-radius: 999px; background: var(--ios-fill, #f2f2f7); color: var(--hp-muted); font-size: 12.5px; font-weight: 600; }
    .prf-2fa-estado.is-activo { background: var(--hp-success-soft); color: var(--hp-success); }
    .prf-2fa-inicio { max-width: 460px; }
    .prf-2fa-inicio .prf-actions { justify-content: flex-start; }
    .prf-2fa-config { display: flex; flex-wrap: wrap; gap: 24px; align-items: flex-start; }
    .prf-2fa-qr { flex: none; padding: 10px; border-radius: 14px; background: #fff; line-height: 0; box-shadow: 0 0 0 1px var(--hp-border); }
    .prf-2fa-pasos { flex: 1 1 280px; min-width: 0; }
    .prf-2fa-pasos ol { margin: 0 0 12px; padding-left: 18px; color: var(--hp-ink); font-size: 14px; line-height: 1.7; }
    .prf-2fa-manual { margin-bottom: 12px; font-size: 13px; color: var(--hp-muted); }
    .prf-2fa-manual summary { color: var(--hp-primary); font-weight: 600; cursor: pointer; }
    .prf-2fa-manual p { margin: 6px 0 4px; }
    .prf-2fa-manual code { display: block; padding: 8px 10px; border-radius: 8px; background: var(--ios-fill, #f2f2f7); color: var(--hp-ink); font-size: 14px; font-weight: 700; overflow-wrap: anywhere; }
    .prf-2fa-enlace { margin-top: 8px; padding: 0; border: 0; background: none; color: var(--hp-muted); font-size: 13px; font-weight: 600; cursor: pointer; }
    .prf-2fa-codigos { margin-bottom: 16px; padding: 14px; border-radius: 14px; background: var(--hp-warning-soft); color: var(--hp-ink); }
    .prf-2fa-codigos > strong { color: var(--hp-warning); font-size: 14px; }
    .prf-2fa-codigos p { margin: 4px 0 10px; font-size: 13px; }
    .prf-2fa-codigos ul { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 6px; margin: 0 0 12px; padding: 0; list-style: none; }
    .prf-2fa-codigos code { display: block; padding: 7px 8px; border-radius: 8px; background: var(--hp-surface); color: var(--hp-ink); font-size: 14px; font-weight: 700; text-align: center; }
    .prf-2fa-aviso { margin: 8px 4px 0; color: var(--hp-warning); font-size: 13px; font-weight: 600; }
    .prf-2fa-acciones { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; margin-top: 14px; }
    .prf-2fa-acciones h4 { margin: 0 0 8px; color: var(--hp-ink); font-size: 14px; font-weight: 700; }

    @media (max-width: 767px) {
        .prf-2fa-acciones { grid-template-columns: minmax(0, 1fr); }
        .prf-2fa-config { justify-content: center; }
    }

    @media (max-width: 991px) {
        .prf-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .prf-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 575px) {
        .prf-hero { flex-direction: column; text-align: center; padding: 22px 18px; }
        .prf-hero__meta { justify-content: center; }
        .prf-hero__name { font-size: 24px; }
        .prf-field > span { flex-basis: 90px; }
        .prf-card { padding: 16px; }
    }
</style>
@stop

@section('js')
<script>
(function () {
    // Vista previa de la foto antes de guardar
    const input = document.getElementById('prf-foto');
    const preview = document.getElementById('prf-preview');
    const quitar = document.getElementById('prf-quitar');
    if (input) {
        input.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire({ icon: 'warning', title: 'Foto muy pesada', text: 'La foto no puede pesar más de 2 MB.' });
                this.value = '';
                return;
            }
            quitar.value = '0';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            preview.replaceChildren(img);
        });
    }
    const quitarBtn = document.getElementById('prf-quitar-btn');
    if (quitarBtn) {
        quitarBtn.addEventListener('click', function () {
            quitar.value = '1';
            input.value = '';
            const span = document.createElement('span');
            span.textContent = @json($iniciales ?: 'U');
            preview.replaceChildren(span);
            this.hidden = true;
        });
    }

    // Mostrar u ocultar clave
    document.querySelectorAll('.prf-eye').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const field = this.parentElement.querySelector('input');
            const visible = field.type === 'text';
            field.type = visible ? 'password' : 'text';
            this.firstElementChild.className = visible ? 'fas fa-eye' : 'fas fa-eye-slash';
        });
    });

    // Fuerza de la clave y coincidencia
    const nueva = document.getElementById('prf-nueva');
    const confirma = document.getElementById('prf-confirma');
    const meter = document.getElementById('prf-meter');
    const texto = document.getElementById('prf-meter-text');
    const niveles = [
        ['0%', '', 'Mínimo 8 caracteres. Mezcla letras, números y símbolos.'],
        ['25%', '#ff3b30', 'Muy débil'],
        ['50%', '#ff9500', 'Débil'],
        ['75%', '#ffcc00', 'Aceptable'],
        ['100%', '#34c759', 'Fuerte'],
    ];
    function evaluar() {
        const v = nueva.value;
        let n = 0;
        if (v.length) {
            n = 1;
            if (v.length >= 8) n++;
            if (/[a-z]/i.test(v) && /\d/.test(v)) n++;
            if (v.length >= 10 && /[^a-z0-9]/i.test(v)) n++;
        }
        const [w, c, t] = niveles[n];
        meter.style.width = w;
        meter.style.background = c;
        texto.textContent = t;
        confirma.setCustomValidity(confirma.value && confirma.value !== v ? 'La confirmación no coincide.' : '');
    }
    nueva.addEventListener('input', evaluar);
    confirma.addEventListener('input', evaluar);

    // Copiar los códigos de recuperación
    const copiar = document.getElementById('prf-2fa-copiar');
    if (copiar) {
        copiar.addEventListener('click', async function () {
            const codigos = [...document.querySelectorAll('#prf-2fa-lista code')].map((c) => c.textContent).join('\n');
            try {
                await navigator.clipboard.writeText(codigos);
            } catch (error) {
                const campo = document.createElement('textarea');
                campo.value = codigos;
                document.body.appendChild(campo);
                campo.select();
                document.execCommand('copy');
                campo.remove();
            }
            this.textContent = '¡Copiados!';
        });
    }

    // Evita doble envío
    document.querySelectorAll('.prf-form').forEach(function (form) {
        form.addEventListener('submit', function () {
            const btn = form.querySelector('[type=submit]');
            btn.disabled = true;
            btn.style.opacity = .6;
        });
    });

    if (window.location.hash === '#dos-pasos') {
        document.getElementById('dos-pasos').scrollIntoView({ block: 'center' });
    }

    @if($errors->dosPasos->isNotEmpty())
        document.getElementById('dos-pasos').scrollIntoView({ block: 'center' });
    @endif

    @if($errors->updatePassword->isNotEmpty())
        document.getElementById('prf-clave').scrollIntoView({ behavior: 'smooth', block: 'center' });
    @endif
})();
</script>
@stop

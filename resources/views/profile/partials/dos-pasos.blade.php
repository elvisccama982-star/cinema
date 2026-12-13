{{-- Verificación en dos pasos con Google Authenticator --}}
<section class="prf-card prf-card--ancho" id="dos-pasos">
    <header class="prf-card__head">
        <span class="prf-stat__icon prf-stat__icon--sm" style="background:var(--ios-indigo,#5856d6)"><i class="fas fa-shield-alt"></i></span>
        <div>
            <h3>Google Authenticator</h3>
            <p>Además de tu clave, al entrar te pediremos un código que cambia cada 30 segundos.</p>
        </div>
        <span class="prf-2fa-estado {{ $user->tieneDosPasos() ? 'is-activo' : '' }}">{{ $user->tieneDosPasos() ? 'Activado' : 'Desactivado' }}</span>
    </header>

    @php $erroresDosPasos = $errors->dosPasos; @endphp

    @if (session('codigos_recuperacion'))
        <div class="prf-2fa-codigos" role="status">
            <strong><i class="fas fa-exclamation-triangle"></i> Guarda estos códigos de recuperación ahora</strong>
            <p>Solo se muestran esta vez. Cada uno sirve una sola vez y te permite entrar si pierdes tu celular.</p>
            <ul id="prf-2fa-lista">
                @foreach (session('codigos_recuperacion') as $codigo)
                    <li><code>{{ $codigo }}</code></li>
                @endforeach
            </ul>
            <button type="button" class="prf-btn prf-btn--tinted" id="prf-2fa-copiar"><i class="fas fa-copy"></i> Copiar códigos</button>
        </div>
    @endif

    @if ($dosPasosQr)
        {{-- Paso de configuración: QR y confirmación --}}
        <div class="prf-2fa-config">
            <div class="prf-2fa-qr" role="img" aria-label="Código QR para Google Authenticator">{!! $dosPasosQr !!}</div>
            <div class="prf-2fa-pasos">
                <ol>
                    <li>Instala <strong>Google Authenticator</strong> en tu celular.</li>
                    <li>Toca <strong>+</strong> y escanea este código QR.</li>
                    <li>Escribe tu clave y el código de 6 dígitos que aparece.</li>
                </ol>
                <details class="prf-2fa-manual">
                    <summary>No puedo escanear el código</summary>
                    <p>Elige <em>Ingresar una clave de configuración</em> y escribe:</p>
                    <code>{{ $dosPasosClave }}</code>
                </details>
                <form method="post" action="{{ route('dos-pasos.confirmar') }}" class="prf-form">
                    @csrf
                    <div class="prf-list">
                        <label class="prf-field">
                            <span>Clave actual</span>
                            <input type="password" name="clave_actual" autocomplete="current-password" required>
                        </label>
                        <label class="prf-field">
                            <span>Código</span>
                            <input type="text" name="codigo" inputmode="numeric" maxlength="6" placeholder="000000" autocomplete="one-time-code" required>
                        </label>
                    </div>
                    @if ($erroresDosPasos->has('clave_actual'))<div class="prf-error">{{ $erroresDosPasos->first('clave_actual') }}</div>@endif
                    @if ($erroresDosPasos->has('codigo'))<div class="prf-error">{{ $erroresDosPasos->first('codigo') }}</div>@endif
                    <div class="prf-actions prf-actions--doble">
                        <button type="submit" class="prf-btn prf-btn--primary"><i class="fas fa-check"></i> Activar</button>
                    </div>
                </form>
                <form method="post" action="{{ route('dos-pasos.cancelar') }}">
                    @csrf
                    <button type="submit" class="prf-2fa-enlace">Cancelar</button>
                </form>
            </div>
        </div>
    @elseif ($user->tieneDosPasos())
        <p class="prf-hint">
            Activado {{ $user->two_factor_confirmed_at?->translatedFormat('d \d\e F \d\e Y') }}.
            Te {{ $dosPasosRestantes === 1 ? 'queda 1 código' : 'quedan ' . $dosPasosRestantes . ' códigos' }} de recuperación.
        </p>
        @if ($dosPasosRestantes <= 2)
            <p class="prf-2fa-aviso"><i class="fas fa-exclamation-triangle"></i> Te quedan pocos códigos de recuperación. Genera nuevos.</p>
        @endif

        <div class="prf-2fa-acciones">
            <form method="post" action="{{ route('dos-pasos.codigos') }}" class="prf-form">
                @csrf
                <h4>Códigos de recuperación nuevos</h4>
                <div class="prf-list">
                    <label class="prf-field">
                        <span>Clave actual</span>
                        <input type="password" name="clave_actual" autocomplete="current-password" required>
                    </label>
                </div>
                <div class="prf-actions"><button type="submit" class="prf-btn prf-btn--tinted"><i class="fas fa-sync-alt"></i> Generar</button></div>
            </form>

            <form method="post" action="{{ route('dos-pasos.desactivar') }}" class="prf-form">
                @csrf
                @method('delete')
                <h4>Desactivar</h4>
                <div class="prf-list">
                    <label class="prf-field">
                        <span>Clave actual</span>
                        <input type="password" name="clave_actual" autocomplete="current-password" required>
                    </label>
                    <label class="prf-field">
                        <span>Código</span>
                        <input type="text" name="codigo" autocomplete="one-time-code" placeholder="De la app o de recuperación" required>
                    </label>
                </div>
                @if ($erroresDosPasos->has('codigo'))<div class="prf-error">{{ $erroresDosPasos->first('codigo') }}</div>@endif
                <div class="prf-actions"><button type="submit" class="prf-btn prf-btn--danger"><i class="fas fa-times"></i> Desactivar</button></div>
            </form>
        </div>
        @if ($erroresDosPasos->has('clave_actual'))<div class="prf-error">{{ $erroresDosPasos->first('clave_actual') }}</div>@endif
    @else
        <form method="post" action="{{ route('dos-pasos.iniciar') }}" class="prf-form prf-2fa-inicio">
            @csrf
            <p class="prf-hint">Ten tu celular a la mano: vas a escanear un código QR con la app.</p>
            <div class="prf-actions"><button type="submit" class="prf-btn prf-btn--primary"><i class="fas fa-qrcode"></i> Vincular con código QR</button></div>
        </form>
    @endif
</section>

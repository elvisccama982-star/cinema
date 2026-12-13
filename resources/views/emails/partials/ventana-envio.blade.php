{{--
    Ventana para enviar un reporte por correo, igual en todo el sistema.
    $id, $titulo, $ruta, $accion (para sugerir correos usados antes), $documento (qué se envía),
    $detalle (texto corto), $vistaPrevia (enlace opcional), $adjunto (nombre del adjunto, opcional),
    $ocultos (campos ocultos [nombre => valor]), $placeholderNota y $error.
--}}
@php
    $recientes = \App\Support\MailDelivery::destinosRecientes($accion, 4);
    $empresaNombre = \App\Models\CompanySetting::current()->display_name;
@endphp
<div class="modal fade ev-modal" id="{{ $id }}" tabindex="-1" role="dialog" aria-labelledby="{{ $id }}Titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ $ruta }}" class="modal-content ev-form" novalidate>
            @csrf
            @foreach ($ocultos ?? [] as $nombre => $valor)
                <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
            @endforeach

            <div class="ev-head">
                <span class="ev-head__icono" aria-hidden="true"><i class="bi bi-envelope-paper-fill"></i></span>
                <div class="ev-head__texto">
                    <h5 class="ev-head__titulo" id="{{ $id }}Titulo">{{ $titulo }}</h5>
                    <p class="ev-head__sub">Se enviará a nombre de {{ $empresaNombre }}</p>
                </div>
                <button type="button" class="ev-cerrar" data-dismiss="modal" aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>

            <div class="ev-body">
                @if (! empty($error))
                    <div class="ev-error" role="alert"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i><span>{{ $error }}</span></div>
                @endif

                <div class="ev-doc">
                    <span class="ev-doc__icono" aria-hidden="true"><i class="bi bi-file-earmark-text-fill"></i></span>
                    <div class="ev-doc__texto">
                        <strong>{{ $documento }}</strong>
                        @if (! empty($detalle))<span>{{ $detalle }}</span>@endif
                        @if (! empty($adjunto))<span class="ev-doc__adjunto"><i class="bi bi-paperclip" aria-hidden="true"></i> {{ $adjunto }}</span>@endif
                    </div>
                    @if (! empty($vistaPrevia))
                        <a href="{{ $vistaPrevia }}" target="_blank" rel="noopener" class="ev-doc__ver">Vista previa</a>
                    @endif
                </div>

                <div class="ev-campo">
                    <label for="{{ $id }}Para">Para</label>
                    <div class="ev-input">
                        <i class="bi bi-at" aria-hidden="true"></i>
                        <input type="email" id="{{ $id }}Para" name="destinatario" value="{{ old('destinatario') }}" placeholder="nombre@empresa.com" autocomplete="off" required>
                    </div>
                    @if ($recientes !== [])
                        <div class="ev-recientes" aria-label="Usados antes">
                            <span>Usados antes:</span>
                            @foreach ($recientes as $correo)
                                <button type="button" class="ev-chip" data-ev-correo="{{ $correo }}">{{ $correo }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="ev-campo">
                    <label for="{{ $id }}Nota">Mensaje <span class="ev-opcional">opcional</span></label>
                    <textarea id="{{ $id }}Nota" name="observacion" rows="2" maxlength="255" placeholder="{{ $placeholderNota ?? 'Ej. Revisar antes de la reunión' }}" data-ev-nota>{{ old('observacion') }}</textarea>
                    <small class="ev-ayuda" data-ev-contador>Aparece al inicio del correo. Mínimo 8 caracteres.</small>
                </div>

                <div class="ev-campo mb-0">
                    <label for="{{ $id }}Codigo">Código admin</label>
                    <div class="ev-input">
                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                        <input type="password" id="{{ $id }}Codigo" name="codigo_admin" autocomplete="new-password" required>
                    </div>
                </div>
            </div>

            <div class="ev-foot">
                <span class="ev-foot__nota"><i class="bi bi-journal-check" aria-hidden="true"></i> El envío queda registrado en Auditoría.</span>
                <div class="ev-foot__botones">
                    <button type="button" class="ev-btn" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="ev-btn ev-btn--primario" data-ev-enviar><i class="bi bi-send-fill" aria-hidden="true"></i> Enviar</button>
                </div>
            </div>
        </form>
    </div>
</div>

@once
    @push('css')
        <style>
            .ev-modal .modal-dialog { max-width: 500px; }
            body.hp-app-shell .ev-modal .modal-content { overflow: hidden; border: 0; border-radius: 20px; background: var(--hp-surface); color: var(--hp-ink); box-shadow: 0 24px 60px rgba(15, 23, 42, .28); }
            .ev-head { display: flex; align-items: flex-start; gap: 12px; padding: 20px 22px 14px; }
            .ev-head__icono { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 12px; background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); font-size: 1.15rem; }
            .ev-head__texto { flex: 1; min-width: 0; }
            .ev-head__titulo { margin: 0; color: var(--hp-ink); font-size: 1.08rem; font-weight: 750; line-height: 1.3; }
            .ev-head__sub { margin: 2px 0 0; color: var(--hp-muted); font-size: .82rem; }
            body.hp-app-shell .ev-cerrar { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: .8rem; cursor: pointer; }
            .ev-body { padding: 4px 22px 18px; }
            .ev-error { display: flex; gap: 8px; align-items: flex-start; margin-bottom: 14px; padding: 10px 12px; border-radius: 12px; background: var(--hp-danger-soft); color: var(--hp-danger); font-size: .85rem; font-weight: 600; }
            .ev-doc { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; padding: 12px 14px; border: 1px solid var(--hp-border); border-radius: 14px; background: var(--hp-surface-2); }
            .ev-doc__icono { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: var(--hp-surface); color: var(--hp-primary); box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
            .ev-doc__texto { display: flex; flex: 1; flex-direction: column; min-width: 0; font-size: .82rem; line-height: 1.4; color: var(--hp-muted); }
            .ev-doc__texto strong { color: var(--hp-ink); font-size: .9rem; }
            .ev-doc__adjunto { color: var(--hp-ink); font-weight: 600; }
            body.hp-app-shell .hp-main .ev-doc__ver, body.hp-app-shell .ev-doc__ver { flex: none; color: var(--hp-primary) !important; font-size: .82rem; font-weight: 700; }
            .ev-campo { margin-bottom: 14px; }
            .ev-campo > label { display: block; margin-bottom: 6px; color: var(--hp-ink); font-size: .82rem; font-weight: 700; }
            .ev-opcional { margin-left: 4px; color: var(--hp-muted); font-weight: 500; }
            .ev-input { position: relative; }
            .ev-input > i { position: absolute; top: 50%; left: 13px; color: var(--hp-muted); transform: translateY(-50%); pointer-events: none; }
            body.hp-app-shell .ev-modal .ev-input input,
            body.hp-app-shell .ev-modal textarea { width: 100%; padding: 11px 13px; border: 1px solid transparent; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: .95rem; box-shadow: none; transition: border-color .15s ease, background .15s ease, box-shadow .15s ease; }
            body.hp-app-shell .ev-modal .ev-input input { height: 46px; padding-left: 38px; }
            body.hp-app-shell .ev-modal textarea { min-height: 70px; resize: vertical; }
            body.hp-app-shell .ev-modal .ev-input input:focus,
            body.hp-app-shell .ev-modal textarea:focus { border-color: var(--hp-primary); outline: 0; background: var(--hp-surface); box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .16); }
            .ev-recientes { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 8px; color: var(--hp-muted); font-size: .76rem; }
            body.hp-app-shell .ev-chip { max-width: 100%; padding: 4px 10px; overflow: hidden; border: 1px solid var(--hp-border); border-radius: 999px; background: var(--hp-surface); color: var(--hp-ink); font-size: .76rem; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; cursor: pointer; }
            body.hp-app-shell .ev-chip:hover, body.hp-app-shell .ev-chip.is-activo { border-color: var(--hp-primary); color: var(--hp-primary); }
            .ev-ayuda { display: block; margin-top: 5px; color: var(--hp-muted); font-size: .75rem; }
            .ev-ayuda.is-corta { color: var(--hp-warning); font-weight: 600; }
            .ev-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 22px; border-top: 1px solid var(--hp-border); background: var(--hp-surface-2); }
            .ev-foot__nota { color: var(--hp-muted); font-size: .76rem; }
            .ev-foot__botones { display: flex; gap: 8px; margin-left: auto; }
            body.hp-app-shell .ev-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 42px; padding: 0 18px; border: 0; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: .9rem; font-weight: 700; box-shadow: none; cursor: pointer; }
            body.hp-app-shell .ev-btn--primario { background: var(--hp-primary); color: #fff; }
            body.hp-app-shell .ev-btn--primario:hover { filter: brightness(.95); }
            body.hp-app-shell .ev-btn:disabled { opacity: .65; cursor: default; }
            @media (max-width: 575.98px) {
                .ev-modal .modal-dialog { margin: auto 10px; }
                .ev-foot__nota { order: 2; width: 100%; text-align: center; }
                .ev-foot__botones { width: 100%; }
                .ev-foot__botones .ev-btn { flex: 1; }
            }
        </style>
    @endpush
    @push('js')
        <script>
            (function () {
                // Fuera del contenedor de la página: si no, el fondo oscuro puede quedar encima de la ventana
                document.querySelectorAll('.ev-modal').forEach((ventana) => document.body.appendChild(ventana));

                document.querySelectorAll('.ev-form').forEach(function (form) {
                    const para = form.querySelector('input[name="destinatario"]');
                    const nota = form.querySelector('[data-ev-nota]');
                    const contador = form.querySelector('[data-ev-contador]');
                    const enviar = form.querySelector('[data-ev-enviar]');
                    const ayudaNota = contador ? contador.textContent : '';

                    form.querySelectorAll('[data-ev-correo]').forEach(function (chip) {
                        chip.addEventListener('click', function () {
                            para.value = this.dataset.evCorreo;
                            form.querySelectorAll('[data-ev-correo]').forEach((otro) => otro.classList.toggle('is-activo', otro === this));
                            para.setCustomValidity('');
                            form.querySelector('input[name="codigo_admin"]').focus();
                        });
                    });

                    function revisarNota() {
                        const largo = nota.value.trim().length;
                        const corta = largo > 0 && largo < 8;
                        contador.classList.toggle('is-corta', corta);
                        contador.textContent = corta ? 'Escribe al menos 8 caracteres o déjalo vacío.' : (largo ? largo + ' / 255' : ayudaNota);
                        return !corta;
                    }
                    nota.addEventListener('input', revisarNota);

                    form.addEventListener('submit', function (event) {
                        // Validación propia: el aviso del navegador sale en inglés o mal ubicado dentro de la ventana
                        let primero = null;
                        if (!para.value.trim() || !para.checkValidity()) primero = para;
                        else if (!revisarNota()) primero = nota;
                        else if (!form.querySelector('input[name="codigo_admin"]').value) primero = form.querySelector('input[name="codigo_admin"]');

                        if (primero) {
                            event.preventDefault();
                            primero.focus();
                            primero.closest('.ev-campo').classList.add('is-error');
                            setTimeout(() => primero.closest('.ev-campo').classList.remove('is-error'), 1200);
                            return;
                        }

                        // Evita mandar el mismo correo dos veces con doble clic
                        enviar.disabled = true;
                        enviar.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Enviando…';
                    });

                    jQuery(form.closest('.modal')).on('shown.bs.modal', function () {
                        (para.value ? form.querySelector('input[name="codigo_admin"]') : para).focus();
                    });
                });
            })();
        </script>
        <style>
            .ev-campo.is-error .ev-input input, .ev-campo.is-error textarea { border-color: var(--hp-danger) !important; box-shadow: 0 0 0 3px rgba(220, 38, 38, .15) !important; }
        </style>
    @endpush
@endonce

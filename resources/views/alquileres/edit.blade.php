@extends('layouts.admin')

@section('title', 'Editar Servicio #' . $alquiler->id)

@section('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
<style>
    .alq-edit { max-width: 1180px; margin: 0 auto; padding: 24px 16px 40px; }

    .alq-edit-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }

    .alq-edit-crumb { display: flex; align-items: center; gap: 6px; margin-bottom: 4px; color: var(--hp-muted); font-size: .76rem; }
    .alq-edit .alq-edit-crumb a { color: var(--hp-muted); text-decoration: none; }
    .alq-edit .alq-edit-crumb a:hover { color: var(--hp-primary); }
    .alq-edit-title { margin: 0; color: var(--hp-ink); font-size: 1.45rem; font-weight: 800; }
    .alq-edit-title small { color: var(--hp-muted); font-size: .95rem; font-weight: 700; }

    .alq-edit-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 340px;
        gap: 20px;
        align-items: start;
    }

    .alq-panel {
        border: 1px solid var(--hp-border);
        border-radius: var(--hp-radius-lg, 18px);
        background: var(--hp-surface);
        box-shadow: var(--hp-shadow);
    }

    .alq-section { padding: 20px 22px; border-bottom: 1px solid var(--hp-border); }
    .alq-section:last-of-type { border-bottom: 0; }

    .alq-section-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 14px;
        color: var(--hp-ink);
        font-size: .9rem;
        font-weight: 800;
    }

    .alq-section-title i {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        background: rgba(var(--hp-primary-rgb), .12);
        color: var(--hp-primary);
        font-size: .8rem;
    }

    .alq-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
    .alq-field-full { grid-column: 1 / -1; }

    .alq-edit label {
        display: block;
        margin-bottom: 6px;
        color: var(--hp-ink);
        font-size: .76rem;
        font-weight: 700;
    }

    .alq-edit .form-control,
    .alq-edit .select2-container .select2-selection--single {
        height: 44px;
        border: 1px solid var(--hp-border);
        border-radius: 10px;
        background: var(--hp-surface);
        color: var(--hp-ink);
        font-size: .88rem;
        box-shadow: none;
    }

    .alq-edit .form-control:focus,
    .alq-edit .select2-container--open .select2-selection--single,
    .alq-edit .select2-container--focus .select2-selection--single {
        border-color: var(--hp-primary);
        box-shadow: var(--hp-focus);
    }

    .alq-edit .form-control.is-invalid { border-color: var(--hp-danger); }
    .alq-edit .form-control[readonly] { background: var(--hp-surface-2); color: var(--hp-muted); }

    .alq-edit .select2-container .select2-selection--single .select2-selection__rendered { line-height: 42px; padding-left: 12px; color: var(--hp-ink); }
    .alq-edit .select2-container .select2-selection--single .select2-selection__arrow { height: 42px; right: 6px; }
    .select2-dropdown { border-color: var(--hp-border); border-radius: 10px; overflow: hidden; background: var(--hp-surface); color: var(--hp-ink); }
    .select2-search--dropdown .select2-search__field { border-radius: 8px; border-color: var(--hp-border); background: var(--hp-surface); color: var(--hp-ink); }
    .select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--hp-primary); }
    .select2-container--default .select2-results__option[aria-selected=true] { background: var(--hp-accent-soft); color: var(--hp-ink); }

    .alq-hint { margin-top: 6px; color: var(--hp-muted); font-size: .72rem; }
    .alq-hint i { margin-right: 4px; }
    .alq-error { margin-top: 6px; color: var(--hp-danger); font-size: .74rem; font-weight: 600; }

    .alq-money { position: relative; }
    .alq-money span {
        position: absolute;
        top: 50%;
        left: 12px;
        transform: translateY(-50%);
        color: var(--hp-muted);
        font-size: .82rem;
        font-weight: 800;
    }
    .alq-money .form-control { padding-left: 38px; font-weight: 700; font-variant-numeric: tabular-nums; }

    .alq-duration {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 10px;
        padding: 6px 10px;
        border-radius: 8px;
        background: var(--hp-surface-2);
        color: var(--hp-muted);
        font-size: .76rem;
        font-weight: 700;
    }
    .alq-duration.is-invalid { background: var(--hp-danger-soft); color: var(--hp-danger); }

    .alq-notice {
        display: flex;
        gap: 10px;
        padding: 12px 14px;
        border: 1px solid rgba(var(--hp-warning-rgb), .25);
        border-radius: 12px;
        background: var(--hp-warning-soft);
        color: var(--hp-ink);
        font-size: .78rem;
    }
    .alq-notice i { margin-top: 2px; color: var(--hp-warning); }
    .alq-notice.info { border-color: rgba(var(--hp-primary-rgb), .22); background: var(--hp-accent-soft); }
    .alq-notice.info i { color: var(--hp-primary); }
    .alq-notice.danger { border-color: rgba(var(--hp-danger-rgb), .25); background: var(--hp-danger-soft); }
    .alq-notice.danger i { color: var(--hp-danger); }
    .alq-notice ul { margin: 0; padding-left: 16px; }

    .alq-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 10px;
        padding: 16px 22px;
        border-top: 1px solid var(--hp-border);
        background: var(--hp-surface-2);
        border-radius: 0 0 var(--hp-radius-lg, 18px) var(--hp-radius-lg, 18px);
    }

    .alq-edit .alq-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 42px;
        padding: 0 18px;
        border: 1px solid var(--hp-border);
        border-radius: 10px;
        background: var(--hp-surface);
        color: var(--hp-ink);
        font-size: .84rem;
        font-weight: 700;
        text-decoration: none !important;
        transition: filter var(--hp-motion), transform var(--hp-motion);
    }
    .alq-edit .alq-btn:hover { color: var(--hp-ink); filter: brightness(.97); }
    .alq-edit .alq-btn-primary { border-color: var(--hp-primary); background: var(--hp-primary); color: #fff; }
    .alq-edit .alq-btn-primary:hover { color: #fff; }
    .alq-edit .alq-btn-primary[disabled] { opacity: .7; cursor: wait; }

    /* Resumen */
    .alq-summary { position: sticky; top: calc(var(--hp-header-height, 70px) + 16px); overflow: hidden; }
    .alq-summary-head { padding: 18px 20px; border-bottom: 1px solid var(--hp-border); }
    .alq-summary-label { color: var(--hp-muted); font-size: .68rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .alq-summary-film { margin: 4px 0 8px; color: var(--hp-ink); font-size: 1.05rem; font-weight: 800; line-height: 1.25; }
    .alq-summary-body { padding: 6px 20px; }

    .alq-summary-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px dashed var(--hp-border);
        font-size: .8rem;
    }
    .alq-summary-row:last-child { border-bottom: 0; }
    .alq-summary-row span:first-child { color: var(--hp-muted); }
    .alq-summary-row span:last-child { color: var(--hp-ink); font-weight: 700; text-align: right; font-variant-numeric: tabular-nums; }

    .alq-summary-total {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        padding: 16px 20px;
        background: var(--hp-surface-2);
        border-top: 1px solid var(--hp-border);
    }
    .alq-summary-total strong { color: var(--hp-ink); font-size: 1.5rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .alq-summary-total s { margin-right: 6px; color: var(--hp-muted); font-size: .8rem; }

    .alq-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 9px;
        border: 1px solid transparent;
        border-radius: 8px;
        font-size: .68rem;
        font-weight: 800;
    }
    .alq-pill.pagado { background: var(--hp-success-soft); color: var(--hp-success); }
    .alq-pill.pendiente { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .alq-pill.cancelado { background: var(--hp-surface-2); border-color: var(--hp-border); color: var(--hp-muted); }
    .alq-pill.cumple { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .alq-pill.promo { background: var(--hp-info-soft); color: var(--hp-info); }

    @media (max-width: 991.98px) {
        .alq-edit-grid { grid-template-columns: 1fr; }
        .alq-summary { position: static; order: -1; }
    }

    @media (max-width: 575.98px) {
        .alq-fields { grid-template-columns: 1fr; }
        .alq-section { padding: 16px; }
        .alq-actions { padding: 14px 16px; }
        .alq-actions .alq-btn { flex: 1 1 auto; }
    }
</style>
@stop

@section('content')
@php
    $esCumple = (bool) $alquiler->is_cumple;
    $esFidelizacion = (bool) $alquiler->is_loyalty_reward;
    $esCortesia = $esCumple || $esFidelizacion;
    $valorBase = $alquiler->precio_original ?? $alquiler->precio;
    $horaEntrada = old('hora_entrada', $alquiler->hora_entrada ? \Carbon\Carbon::parse($alquiler->hora_entrada)->format('H:i') : '');
    $horaSalida = old('hora_salida', $alquiler->hora_salida ? \Carbon\Carbon::parse($alquiler->hora_salida)->format('H:i') : '');
    $estadoInfo = [
        'pagado' => ['label' => 'Pagado', 'icon' => 'fa-check-circle'],
        'cancelado' => ['label' => 'Cancelado', 'icon' => 'fa-ban'],
        'pendiente' => ['label' => 'En curso', 'icon' => 'fa-hourglass-half'],
    ][$alquiler->estado] ?? ['label' => ucfirst((string) $alquiler->estado), 'icon' => 'fa-circle'];
@endphp

<div class="alq-edit">
    <div class="alq-edit-head">
        <div>
            <div class="alq-edit-crumb">
                <a href="{{ route('alquileres.index') }}"><i class="fas fa-arrow-left mr-1"></i> Servicios</a>
                <span>/</span>
                <span>Editar</span>
            </div>
            <h1 class="alq-edit-title">Editar servicio <small>#{{ $alquiler->id }}</small></h1>
        </div>
        <a href="{{ route('alquileres.show', $alquiler) }}" class="alq-btn"><i class="fas fa-eye"></i> Ver detalle</a>
    </div>

    <form action="{{ route('alquileres.update', $alquiler->id) }}" method="POST" id="formEditarAlquiler" novalidate>
        @csrf
        @method('PUT')

        <input type="hidden" name="cliente_id" id="cliente_id" value="{{ old('cliente_id', $alquiler->cliente_id) }}">
        @if ($esCumple)
            <input type="hidden" name="is_cumple" value="1">
        @endif
        @if ($esFidelizacion)
            <input type="hidden" name="use_loyalty_reward" value="1">
        @endif
        @if ($esCortesia)
            <input type="hidden" name="promotion_base_amount" value="{{ number_format((float) $valorBase, 2, '.', '') }}">
        @endif

        <div class="alq-edit-grid">
            <div class="alq-panel">
                @if ($errors->any())
                    <div class="alq-section">
                        <div class="alq-notice danger">
                            <i class="fas fa-exclamation-circle"></i>
                            <div>
                                <strong>Revisa los datos antes de guardar:</strong>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($alquiler->estado === 'pagado' && ! $esCumple)
                    <div class="alq-section">
                        <div class="alq-notice">
                            <i class="fas fa-info-circle"></i>
                            <div>Este servicio ya fue <strong>cobrado</strong>. Modificar el precio aquí no ajusta el cobro registrado en caja.</div>
                        </div>
                    </div>
                @endif

                <div class="alq-section">
                    <h2 class="alq-section-title"><i class="fas fa-film"></i> Película y sala</h2>
                    <div class="alq-fields">
                        <div>
                            <label for="pelicula_id">Película</label>
                            <select name="pelicula_id" id="pelicula_id" class="form-control select2 @error('pelicula_id') is-invalid @enderror" required>
                                <option value="">Buscar película…</option>
                                @foreach ($peliculas as $pelicula)
                                    <option value="{{ $pelicula->id }}" @selected(old('pelicula_id', $alquiler->pelicula_id) == $pelicula->id)>
                                        {{ $pelicula->titulo }}
                                    </option>
                                @endforeach
                            </select>
                            @error('pelicula_id') <div class="alq-error">{{ $message }}</div> @enderror
                        </div>

                        <div>
                            <label for="sala_id">Sala</label>
                            <select name="sala_id" id="sala_id" class="form-control select2 @error('sala_id') is-invalid @enderror" required>
                                <option value="">Seleccione una sala</option>
                                @foreach ($salas as $sala)
                                    @php $ocupada = strtolower((string) $sala->estado) !== 'disponible' && $sala->id !== $alquiler->sala_id; @endphp
                                    <option value="{{ $sala->id }}" data-label="{{ $sala->tipo === 'VIP' ? 'VIP ' : '' }}{{ $sala->nombre }}" @selected(old('sala_id', $alquiler->sala_id) == $sala->id)>
                                        {{ $sala->nombre }} · {{ $sala->tipo }}{{ $ocupada ? ' (ocupada)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('sala_id') <div class="alq-error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="alq-section">
                    <h2 class="alq-section-title"><i class="fas fa-user"></i> Cliente</h2>
                    <div class="alq-fields">
                        <div class="alq-field-full">
                            <label for="cliente">Nombre del cliente</label>
                            <input type="text" name="cliente" id="cliente" class="form-control @error('cliente') is-invalid @enderror"
                                   value="{{ old('cliente', $alquiler->cliente) }}" placeholder="Nombre completo del cliente" required maxlength="255"
                                   data-original="{{ $alquiler->cliente }}">
                            @error('cliente') <div class="alq-error">{{ $message }}</div> @enderror
                            @if ($alquiler->clienteRegistro)
                                <div class="alq-hint" id="clienteVinculado">
                                    <i class="fas fa-id-card"></i>
                                    Vinculado al cliente registrado
                                    <strong>{{ $alquiler->clienteRegistro->nombre_completo ?: $alquiler->clienteRegistro->nombre }}</strong>
                                    @if ($alquiler->clienteRegistro->dni) · DNI {{ $alquiler->clienteRegistro->dni }} @endif
                                </div>
                                <div class="alq-hint text-warning" id="clienteDesvinculado" style="display:none">
                                    <i class="fas fa-unlink"></i> Al cambiar el nombre, el servicio dejará de estar vinculado a ese cliente.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="alq-section">
                    <h2 class="alq-section-title"><i class="far fa-clock"></i> Horario</h2>
                    <div class="alq-fields">
                        <div>
                            <label for="hora_entrada">Hora de entrada</label>
                            <input type="time" name="hora_entrada" id="hora_entrada" class="form-control @error('hora_entrada') is-invalid @enderror"
                                   value="{{ $horaEntrada }}" required>
                            @error('hora_entrada') <div class="alq-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label for="hora_salida">Hora de salida</label>
                            <input type="time" name="hora_salida" id="hora_salida" class="form-control @error('hora_salida') is-invalid @enderror"
                                   value="{{ $horaSalida }}" required>
                            @error('hora_salida') <div class="alq-error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="alq-duration" id="duracionBadge"><i class="fas fa-stopwatch"></i> <span id="duracionTexto">—</span></div>
                </div>

                <div class="alq-section">
                    <h2 class="alq-section-title"><i class="fas fa-tag"></i> Precio</h2>
                    @if ($esCortesia)
                        <input type="hidden" name="precio" value="0">
                        <div class="alq-notice info">
                            <i class="fas {{ $esCumple ? 'fa-birthday-cake' : 'fa-gift' }}"></i>
                            <div>
                                {{ $esCumple ? 'Cortesía de cumpleaños' : 'Visita gratis por fidelización' }}: este servicio no tiene costo{{ (float) $valorBase > 0 ? ' (valor referencial S/ ' . number_format((float) $valorBase, 2) . ')' : '' }}.
                            </div>
                        </div>
                    @else
                        <div class="alq-fields">
                            <div>
                                <label for="precio">Precio a cobrar</label>
                                <div class="alq-money">
                                    <span>S/</span>
                                    <input type="number" step="0.01" min="0" inputmode="decimal" id="precio" name="precio"
                                           class="form-control @error('precio') is-invalid @enderror"
                                           value="{{ number_format((float) old('precio', $alquiler->precio), 2, '.', '') }}" required>
                                </div>
                                @error('precio') <div class="alq-error">{{ $message }}</div> @enderror
                                @if ($alquiler->descuento_codigo)
                                    <div class="alq-hint" id="descuentoHint">
                                        <i class="fas fa-ticket-alt"></i>
                                        Incluye el código <strong>{{ $alquiler->descuento_codigo }}</strong>
                                        (−S/ {{ number_format((float) $alquiler->descuento_monto, 2) }}). Si cambias el precio se quitará el descuento.
                                    </div>
                                @endif
                            </div>
                            <div>
                                <label>Estado</label>
                                <div class="form-control d-flex align-items-center" style="background: var(--hp-surface-2);">
                                    <span class="alq-pill {{ $alquiler->estado }}"><i class="fas {{ $estadoInfo['icon'] }}"></i> {{ $estadoInfo['label'] }}</span>
                                </div>
                                <div class="alq-hint"><i class="fas fa-lock"></i> El estado cambia al cobrar o finalizar el servicio.</div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="alq-actions">
                    <a href="{{ route('alquileres.index') }}" class="alq-btn">Cancelar</a>
                    <button type="submit" class="alq-btn alq-btn-primary" id="btnGuardar">
                        <i class="fas fa-save"></i> Guardar cambios
                    </button>
                </div>
            </div>

            <aside class="alq-panel alq-summary" aria-label="Resumen del servicio">
                <div class="alq-summary-head">
                    <div class="alq-summary-label">Servicio #{{ $alquiler->id }}</div>
                    <div class="alq-summary-film" id="resumenPelicula">{{ $alquiler->pelicula->titulo ?? 'Sin película' }}</div>
                    <div class="d-flex flex-wrap" style="gap: 6px;">
                        <span class="alq-pill {{ $alquiler->estado }}"><i class="fas {{ $estadoInfo['icon'] }}"></i> {{ $estadoInfo['label'] }}</span>
                        @if ($esCumple)
                            <span class="alq-pill cumple"><i class="fas fa-birthday-cake"></i> Cumpleaños</span>
                        @endif
                        @if ($esFidelizacion)
                            <span class="alq-pill promo"><i class="fas fa-gift"></i> Fidelización</span>
                        @endif
                        @if ($alquiler->descuento_codigo)
                            <span class="alq-pill promo"><i class="fas fa-ticket-alt"></i> {{ $alquiler->descuento_codigo }}</span>
                        @endif
                    </div>
                </div>
                <div class="alq-summary-body">
                    <div class="alq-summary-row"><span>Cliente</span><span id="resumenCliente">{{ $alquiler->cliente }}</span></div>
                    <div class="alq-summary-row"><span>Sala</span><span id="resumenSala">{{ $alquiler->sala ? ($alquiler->sala->tipo === 'VIP' ? 'VIP ' : '') . $alquiler->sala->nombre : '—' }}</span></div>
                    <div class="alq-summary-row"><span>Horario</span><span id="resumenHorario">—</span></div>
                    <div class="alq-summary-row"><span>Duración</span><span id="resumenDuracion">—</span></div>
                    <div class="alq-summary-row"><span>Registrado</span><span>{{ optional($alquiler->created_at)->format('d/m/Y h:i A') }}</span></div>
                    @if ($registradoPor)
                        <div class="alq-summary-row"><span>Por</span><span>{{ $registradoPor->name }}</span></div>
                    @endif
                </div>
                <div class="alq-summary-total">
                    <span class="alq-summary-label">Total</span>
                    <div>
                        @if ($alquiler->precio_original !== null && (float) $alquiler->precio_original > (float) $alquiler->precio)
                            <s id="resumenOriginal">S/ {{ number_format((float) $alquiler->precio_original, 2) }}</s>
                        @endif
                        <strong id="resumenTotal">S/ {{ number_format((float) ($esCortesia ? 0 : $alquiler->precio), 2) }}</strong>
                    </div>
                </div>
            </aside>
        </div>
    </form>
</div>
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
<script>
    $(function () {
        $('#pelicula_id, #sala_id').select2({ width: '100%' });

        const $entrada = $('#hora_entrada');
        const $salida = $('#hora_salida');
        const $precio = $('#precio');
        const $cliente = $('#cliente');
        const precioInicial = $precio.length ? parseFloat($precio.val() || 0) : null;

        const aMinutos = (v) => {
            if (!v) return null;
            const [h, m] = v.split(':').map(Number);
            return h * 60 + m;
        };

        const a12h = (v) => {
            if (!v) return '—';
            let [h, m] = v.split(':').map(Number);
            const sufijo = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')} ${sufijo}`;
        };

        function actualizarHorario() {
            const ini = aMinutos($entrada.val());
            const fin = aMinutos($salida.val());
            const $badge = $('#duracionBadge');
            let texto = '—';

            $badge.removeClass('is-invalid');
            if (ini !== null && fin !== null) {
                const diff = fin - ini;
                if (diff <= 0) {
                    texto = 'La salida debe ser posterior a la entrada';
                    $badge.addClass('is-invalid');
                } else {
                    const h = Math.floor(diff / 60), m = diff % 60;
                    texto = [h ? h + 'h' : '', m ? m + 'min' : ''].filter(Boolean).join(' ');
                }
            }

            $('#duracionTexto').text(texto);
            $('#resumenDuracion').text($badge.hasClass('is-invalid') ? '—' : texto);
            $('#resumenHorario').text(`${a12h($entrada.val())} → ${a12h($salida.val())}`);
        }

        $entrada.add($salida).on('input change', actualizarHorario);
        actualizarHorario();

        $('#pelicula_id').on('change', function () {
            $('#resumenPelicula').text($(this).find(':selected').text().trim() || 'Sin película');
        });

        $('#sala_id').on('change', function () {
            $('#resumenSala').text($(this).find(':selected').data('label') || '—');
        });

        $cliente.on('input', function () {
            const nombre = $(this).val().trim();
            $('#resumenCliente').text(nombre || '—');

            // Si el nombre cambia, ya no corresponde al cliente registrado vinculado
            const cambio = nombre !== String($(this).data('original') || '').trim();
            $('#cliente_id').val(cambio ? '' : '{{ $alquiler->cliente_id }}');
            $('#clienteVinculado').toggle(!cambio);
            $('#clienteDesvinculado').toggle(cambio);
        });

        $precio.on('input', function () {
            const val = parseFloat($(this).val());
            const monto = isNaN(val) ? 0 : val;
            $('#resumenTotal').text('S/ ' + monto.toFixed(2));
            const cambio = Math.abs(monto - precioInicial) > 0.001;
            $('#resumenOriginal').toggle(!cambio);
            $('#descuentoHint').toggleClass('text-warning', cambio);
        }).on('blur', function () {
            const val = parseFloat($(this).val());
            if (!isNaN(val)) $(this).val(val.toFixed(2));
        });

        $('#formEditarAlquiler').on('submit', function (e) {
            const ini = aMinutos($entrada.val());
            const fin = aMinutos($salida.val());
            if (ini === null || fin === null || fin <= ini) {
                e.preventDefault();
                $salida.addClass('is-invalid').trigger('focus');
                return;
            }
            $('#btnGuardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando…');
        });
    });
</script>
@endsection

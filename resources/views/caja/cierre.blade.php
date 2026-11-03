@extends('layouts.admin')

@section('title', 'Cierre de Caja')

@section('content')
@php
    $diferenciaInicial = old('monto_cierre') !== null
        ? (float) old('monto_cierre') - (float) $resumen['saldo_esperado_efectivo']
        : null;
@endphp

<div class="container-fluid py-4 caja-layout">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>{{ session('success') }}</div>
                @if (session('ticket_caja_id'))
                    <a href="{{ route('caja.ticket', session('ticket_caja_id')) }}" class="btn btn-sm btn-outline-success mt-2 mt-sm-0" data-cash-ticket-modal>
                        <i class="fas fa-receipt mr-1"></i>Ver ticket
                    </a>
                @endif
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <div class="font-weight-bold mb-2">Revisa los datos del cierre.</div>
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @unless ($puedeCerrarCaja)
        <div class="alert alert-warning alert-dismissible fade show shadow-sm">
            <div class="font-weight-bold mb-1">Cierre bloqueado</div>
            <div class="small">
                Solo el usuario que aperturó esta caja puede hacer el cuadre y cierre. Puedes revisar el resumen, pero no ejecutar el cierre desde esta sesión.
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endunless

    <div class="row">
        <div class="col-xl-8 mb-4">
            <div class="card border-0 shadow-sm mb-4 caja-hero">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start flex-wrap">
                        <div class="mb-3">
                            <div class="eyebrow">Turno en curso</div>
                            <h2 class="h4 mb-2 font-weight-bold">Cierre guiado de caja</h2>
                            <p class="text-muted mb-0">
                                Ticket {{ $resumen['ticket_codigo'] }} |
                                abierta el {{ optional($cajaAbierta->fecha_apertura)->format('d/m/Y h:i A') }}
                            </p>
                        </div>
                        <div class="text-md-right">
                            <div class="metric-label">Duracion del turno</div>
                            <div class="metric-value">{{ $resumen['duracion_humana'] }}</div>
                            <a href="{{ route('caja.ticket', $cajaAbierta) }}" class="btn btn-outline-dark btn-sm mt-2" data-cash-ticket-modal>
                                <i class="fas fa-print mr-1"></i>Ticket de apertura
                            </a>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-4 mb-3">
                            <div class="summary-card bg-soft-primary">
                                <div class="summary-label">Responsable</div>
                                <div class="summary-value text-dark">{{ $cajaAbierta->usuarioApertura->name ?? 'Usuario' }}</div>
                                <small class="text-muted">Monto inicial S/ {{ number_format((float) $cajaAbierta->monto_apertura, 2) }}</small>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="summary-card bg-soft-success">
                                <div class="summary-label">Efectivo esperado</div>
                                <div class="summary-value text-success">S/ {{ number_format((float) $resumen['saldo_esperado_efectivo'], 2) }}</div>
                                <small class="text-muted">Apertura + ingresos en efectivo</small>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="summary-card bg-soft-dark">
                                <div class="summary-label">Total del sistema</div>
                                <div class="summary-value text-dark">S/ {{ number_format((float) $resumen['saldo_sistema'], 2) }}</div>
                                <small class="text-muted">Incluye efectivo, Yape y otros</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-0 pt-4 px-4">
                            <h3 class="card-title font-weight-bold mb-1">Desglose de ingresos</h3>
                            <p class="text-muted small mb-0">Separado por metodo para cuadrar mejor la caja.</p>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="detail-row">
                                <span>Apertura</span>
                                <strong>S/ {{ number_format((float) $cajaAbierta->monto_apertura, 2) }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Ingresos en efectivo</span>
                                <strong class="text-success">S/ {{ number_format((float) $resumen['ingresos_efectivo'], 2) }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Ingresos por Yape</span>
                                <strong class="text-info">S/ {{ number_format((float) $resumen['ingresos_yape'], 2) }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Otros metodos</span>
                                <strong class="text-secondary">S/ {{ number_format((float) $resumen['ingresos_otros'], 2) }}</strong>
                            </div>
                            <div class="detail-row">
                                <span>Ventas sin metodo definido</span>
                                <strong class="{{ (float) $resumen['ingresos_sin_metodo'] > 0 ? 'text-warning' : 'text-muted' }}">
                                    S/ {{ number_format((float) $resumen['ingresos_sin_metodo'], 2) }}
                                </strong>
                            </div>
                            <div class="detail-row detail-row-total">
                                <span>Total de ingresos</span>
                                <strong>S/ {{ number_format((float) $resumen['total_ingresos'], 2) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-0 pt-4 px-4">
                            <h3 class="card-title font-weight-bold mb-1">Origen de movimientos</h3>
                            <p class="text-muted small mb-0">Cobros de servicios y ventas directas por separado.</p>
                        </div>
                        <div class="card-body px-4 pb-4">
                            <div class="mini-block mb-3">
                                <div class="mini-title">Cobros de servicios</div>
                                <div class="mini-grid">
                                    <div>
                                        <small class="text-muted d-block">Efectivo</small>
                                        <strong>S/ {{ number_format((float) $resumen['cobros']['efectivo'], 2) }}</strong>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Yape</small>
                                        <strong>S/ {{ number_format((float) $resumen['cobros']['yape'], 2) }}</strong>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Otros</small>
                                        <strong>S/ {{ number_format((float) $resumen['cobros']['otros'], 2) }}</strong>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Total</small>
                                        <strong>S/ {{ number_format((float) $resumen['total_cobros'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="mini-block">
                                <div class="mini-title">Ventas directas</div>
                                <div class="mini-grid">
                                    <div>
                                        <small class="text-muted d-block">Efectivo</small>
                                        <strong>S/ {{ number_format((float) $resumen['ventas']['efectivo'], 2) }}</strong>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Yape</small>
                                        <strong>S/ {{ number_format((float) $resumen['ventas']['yape'], 2) }}</strong>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Sin metodo</small>
                                        <strong>S/ {{ number_format((float) $resumen['ventas']['sin_metodo'], 2) }}</strong>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Total</small>
                                        <strong>S/ {{ number_format((float) $resumen['total_ventas'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>

                            @if ((float) $resumen['ingresos_sin_metodo'] > 0)
                                <div class="alert alert-warning mt-3 mb-0">
                                    Hay ventas antiguas sin metodo de pago registrado. Se muestran aparte para que no se mezclen en el cuadre.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h3 class="card-title font-weight-bold mb-1">Confirmar cierre</h3>
                    <p class="text-muted small mb-0">Completa el arqueo por denominaciones para detectar sobrante o faltante.</p>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="closing-guide mb-4" aria-label="Pasos del cierre de caja">
                        <div class="closing-guide-step is-done">
                            <span class="closing-guide-number">1</span>
                            <div><strong>Revisa</strong><small>Resumen del turno</small></div>
                        </div>
                        <span class="closing-guide-line" aria-hidden="true"></span>
                        <div class="closing-guide-step is-active">
                            <span class="closing-guide-number">2</span>
                            <div><strong>Cuadra</strong><small>Cuenta el efectivo</small></div>
                        </div>
                        <span class="closing-guide-line" aria-hidden="true"></span>
                        <div class="closing-guide-step">
                            <span class="closing-guide-number">3</span>
                            <div><strong>Confirma</strong><small>Registra el cierre</small></div>
                        </div>
                    </div>
                    @if ($puedeCerrarCaja)
                    <form action="{{ route('caja.cierre.store') }}" method="POST">
                        @csrf
                        <div class="row">
                            <div class="col-12 mb-4 closing-section closing-section-digital">
                                <div class="arqueo-box">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                                        <div>
                                            <div class="closing-section-title"><span class="closing-section-icon"><i class="fas fa-mobile-alt"></i></span><div><strong>Ingresos digitales</strong><small>Elige qué pagos digitales entran en el cierre.</small></div></div>
                                        </div>
                                        <div class="text-muted small">
                                            Total digital disponible: <strong>S/ {{ number_format((float) (($resumen['ingresos_yape'] ?? 0) + ($resumen['ingresos_otros'] ?? 0)), 2) }}</strong>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="digital-option-card d-flex align-items-start">
                                                <input
                                                    type="checkbox"
                                                    class="digital-method-input mr-3 mt-1"
                                                    data-amount="{{ number_format((float) $resumen['ingresos_yape'], 2, '.', '') }}"
                                                    checked
                                                >
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div class="font-weight-bold">Yape</div>
                                                        <small class="text-muted">Disponible</small>
                                                    </div>
                                                    <div class="text-info font-weight-bold mt-1">S/ {{ number_format((float) $resumen['ingresos_yape'], 2) }}</div>
                                                    <small class="text-muted d-block mt-1">Se suma automaticamente al total general si esta marcado.</small>
                                                </div>
                                            </label>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="digital-option-card d-flex align-items-start">
                                                <input
                                                    type="checkbox"
                                                    class="digital-method-input mr-3 mt-1"
                                                    data-amount="{{ number_format((float) $resumen['ingresos_otros'], 2, '.', '') }}"
                                                    checked
                                                >
                                                <div class="flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div class="font-weight-bold">Plin / otros</div>
                                                        <small class="text-muted">Disponible</small>
                                                    </div>
                                                    <div class="text-info font-weight-bold mt-1">S/ {{ number_format((float) $resumen['ingresos_otros'], 2) }}</div>
                                                    <small class="text-muted d-block mt-1">Incluye otros pagos digitales que quieras sumar.</small>
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4 mb-2">
                                            <div class="digital-summary-box">
                                                <small class="text-muted d-block">Efectivo contado</small>
                                                <strong id="cashCountedDisplay">S/ 0.00</strong>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <div class="digital-summary-box">
                                                <small class="text-muted d-block">Digital incluido</small>
                                                <strong id="digitalIncludedDisplay">S/ 0.00</strong>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-2">
                                            <div class="digital-summary-box digital-summary-total">
                                                <small class="text-muted d-block">Total general</small>
                                                <strong id="generalTotalDisplay">S/ 0.00</strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 mb-4 closing-section closing-section-cash">
                                <div class="arqueo-box">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                                        <div>
                                            <div class="closing-section-title"><span class="closing-section-icon"><i class="fas fa-coins"></i></span><div><strong>Cuenta el efectivo</strong><small>Registra el monto total de cada denominación.</small></div></div>
                                        </div>
                                        <div class="text-muted small">
                                            Efectivo esperado: <strong>S/ {{ number_format((float) $resumen['saldo_esperado_efectivo'], 2) }}</strong>
                                        </div>
                                    </div>
                                    <div class="row">
                                        @foreach ($denominaciones as $key => $denominacion)
                                            <div class="col-lg-4 col-md-6 mb-3">
                                                <div class="denomination-card">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <div class="font-weight-bold">{{ $denominacion['label'] }}</div>
                                                            <div class="text-muted small">Monto total registrado</div>
                                                        </div>
                                                        <div class="denomination-pill">x {{ number_format((float) $denominacion['value'], 2) }}</div>
                                                    </div>
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        inputmode="decimal"
                                                        name="arqueo[{{ $key }}]"
                                                        class="form-control denomination-input"
                                                        data-value="{{ number_format((float) $denominacion['value'], 2, '.', '') }}"
                                                        data-subtotal-target="subtotal_{{ $key }}"
                                                        value="{{ old('arqueo.' . $key) }}"
                                                        placeholder="0.00"
                                                    >
                                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                                        <small class="text-muted">Subtotal</small>
                                                        <strong id="subtotal_{{ $key }}">—</strong>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6 mb-3 closing-section closing-section-result">
                                <label for="monto_cierre" class="font-weight-bold">Efectivo contado al cierre</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    name="monto_cierre"
                                    id="monto_cierre"
                                    class="form-control form-control-lg @error('monto_cierre') is-invalid @enderror"
                                    value="{{ old('monto_cierre') }}"
                                    data-esperado="{{ number_format((float) $resumen['saldo_esperado_efectivo'], 2, '.', '') }}"
                                    readonly
                                >
                                @error('monto_cierre')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-lg-6 mb-3 closing-section closing-section-result">
                                <div class="closing-state">
                                    <div class="text-muted small text-uppercase">Resultado del cuadre</div>
                                    <div id="estadoDiferencia" class="closing-badge">Calculando</div>
                                    <div class="mt-2">
                                        <small class="text-muted d-block">Diferencia</small>
                                        <strong id="montoDiferencia">S/ {{ number_format((float) ($diferenciaInicial ?? 0), 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row align-items-stretch">
                            <div class="col-lg-7 mb-3">
                                <label for="observacion_cierre" class="font-weight-bold">Observacion de cierre</label>
                                <textarea
                                    name="observacion_cierre"
                                    id="observacion_cierre"
                                    rows="5"
                                    class="form-control @error('observacion_cierre') is-invalid @enderror"
                                    placeholder="Ejemplo: cierre sin novedades, faltante por vuelto, sobrante revisado, etc."
                                >{{ old('observacion_cierre') }}</textarea>
                                @error('observacion_cierre')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-lg-5 mb-3">
                                <div class="closing-checklist h-100">
                                    <div class="font-weight-bold mb-3">Antes de cerrar</div>
                                    <div class="check-item">
                                        <i class="fas fa-check-circle text-success mr-2"></i>
                                        Verifica que el efectivo contado coincida con el esperado.
                                    </div>
                                    <div class="check-item">
                                        <i class="fas fa-mobile-alt text-info mr-2"></i>
                                        Revisa que los ingresos Yape no se mezclen con el efectivo.
                                    </div>
                                    <div class="check-item">
                                        <i class="fas fa-receipt text-dark mr-2"></i>
                                        El sistema generara un ticket con apertura, cierre y diferencia.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap">
                            <button type="button" class="btn btn-danger mr-2 mb-2 closing-primary-action" id="openCloseCashModal">
                                <i class="fas fa-lock mr-2"></i>Cerrar caja
                            </button>
                            <a href="{{ route('caja.apertura') }}" class="btn btn-light mb-2">Volver</a>
                        </div>
                    </form>
                    @else
                        <div class="border rounded-lg p-4 bg-light">
                            <div class="d-flex align-items-start" style="gap:12px;">
                                <div class="text-warning" style="font-size:1.35rem;"><i class="fas fa-lock"></i></div>
                                <div>
                                    <div class="font-weight-bold text-dark mb-1">No tienes permiso para cerrar esta caja</div>
                                    <div class="text-muted small">
                                        La apertura pertenece a {{ $cajaAbierta->usuarioApertura->name ?? 'otro usuario' }}.
                                        Si necesitas cuadrar, ingresa con esa sesión o transfiere el proceso a supervisión.
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap mt-3">
                            <a href="{{ route('caja.apertura') }}" class="btn btn-light mb-2">Volver</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-4 mb-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h3 class="card-title font-weight-bold mb-1">Vista rapida</h3>
                    <p class="text-muted small mb-0">Lo importante para cuadrar sin perder tiempo.</p>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="quick-metric">
                        <span>Total efectivo</span>
                        <strong class="text-success">S/ {{ number_format((float) $resumen['ingresos_efectivo'], 2) }}</strong>
                    </div>
                    <div class="quick-metric">
                        <span>Total Yape</span>
                        <strong class="text-info">S/ {{ number_format((float) $resumen['ingresos_yape'], 2) }}</strong>
                    </div>
                    <div class="quick-metric">
                        <span>Operaciones de cobro</span>
                        <strong>{{ $resumen['cobros']['cantidad'] }}</strong>
                    </div>
                    <div class="quick-metric">
                        <span>Ventas directas</span>
                        <strong>{{ $resumen['ventas']['cantidad'] }}</strong>
                    </div>
                    <div class="quick-metric quick-metric-total">
                        <span>Saldo esperado en caja</span>
                        <strong>S/ {{ number_format((float) $resumen['saldo_esperado_efectivo'], 2) }}</strong>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h3 class="card-title font-weight-bold mb-1">Ultimos cierres</h3>
                    <p class="text-muted small mb-0">Consulta rapida de diferencia y ticket.</p>
                </div>
                <div class="card-body px-0 pt-2">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th class="px-4">Ticket</th>
                                    <th>Fecha</th>
                                    <th>Total</th>
                                    <th class="text-center">Accion</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($historial as $caja)
                                    <tr>
                                        <td class="px-4">
                                            <div class="font-weight-bold">#{{ $caja->id }}</div>
                                            <small class="{{ (float) $caja->diferencia < 0 ? 'text-danger' : ((float) $caja->diferencia > 0 ? 'text-success' : 'text-muted') }}">
                                                {{ (float) $caja->diferencia > 0 ? 'Sobrante' : ((float) $caja->diferencia < 0 ? 'Faltante' : 'Cuadre exacto') }}
                                            </small>
                                        </td>
                                        <td>{{ optional($caja->fecha_cierre)->format('d/m/Y h:i A') }}</td>
                                        <td class="font-weight-bold">S/ {{ number_format((float) $caja->total_ingresos, 2) }}</td>
                                        <td class="text-center">
                                            <a href="{{ route('caja.ticket', $caja) }}" class="btn btn-sm btn-outline-secondary" data-cash-ticket-modal>
                                                <i class="fas fa-receipt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            No hay cierres registrados todavia.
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
</div>

<div class="modal fade" id="closeCashModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirmar cierre de caja</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center p-4">
                <i class="fas fa-lock fa-3x text-warning mb-3"></i>
                <p>Se cerrara la caja solo si el arqueo cuadra exactamente con el saldo esperado.</p>
                <p class="text-muted mb-0">Confirma para continuar con el cierre.</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="confirmCloseCash">Si, cerrar caja</button>
            </div>
        </div>
    </div>
</div>
@include('caja.partials.ticket-modal')
@endsection

@push('css')
<style>
    .caja-layout .card {
        border-radius: 12px;
    }

    .caja-hero {
        background: linear-gradient(135deg, #f7fafc 0%, #eef5ff 100%);
    }

    .eyebrow {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #51606f;
        margin-bottom: 0.5rem;
    }

    .metric-label,
    .summary-label {
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #6c7a89;
        margin-bottom: 0.35rem;
    }

    .metric-value,
    .summary-value {
        font-size: 1.5rem;
        font-weight: 700;
    }

    .summary-card {
        border-radius: 12px;
        padding: 1rem;
        height: 100%;
    }

    .bg-soft-primary { background: #edf4ff; }
    .bg-soft-success { background: #eefbf3; }
    .bg-soft-dark { background: #f4f6f8; }

    .detail-row,
    .quick-metric {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 0.85rem 0;
        border-bottom: 1px solid #edf1f5;
    }

    .detail-row-total,
    .quick-metric-total {
        border-bottom: 0;
        padding-bottom: 0;
        font-size: 1.02rem;
    }

    .mini-block {
        background: var(--hp-surface-2);
        border: 1px solid #eef2f6;
        border-radius: 12px;
        padding: 1rem;
    }

    .mini-title {
        font-weight: 700;
        margin-bottom: 0.75rem;
    }

    .mini-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }

    .closing-state,
    .closing-checklist {
        background: var(--hp-surface-2);
        border: 1px solid #e8eef4;
        border-radius: 12px;
        padding: 1rem;
        height: 100%;
    }

    .closing-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0.5rem 0.9rem;
        border-radius: 999px;
        font-weight: 700;
        background: #e9ecef;
        color: #39424e;
        margin-top: 0.6rem;
    }

    .closing-badge.ok {
        background: #e9f9ef;
        color: #1e7e34;
    }

    .closing-badge.warn {
        background: #fff3cd;
        color: #8a6d3b;
    }

    .closing-badge.error {
        background: #fdecec;
        color: #b02a37;
    }

    .check-item + .check-item {
        margin-top: 0.9rem;
    }

    .arqueo-box {
        background: var(--hp-surface-2);
        border: 1px solid #e8eef4;
        border-radius: 14px;
        padding: 1rem;
    }

    .denomination-card {
        background: linear-gradient(180deg, var(--hp-surface) 0%, #fbfdff 100%);
        border: 1px solid #e8eef4;
        border-radius: 16px;
        padding: 1rem;
        height: 100%;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
    }

    .denomination-card .form-control {
        border-radius: 12px;
        min-height: 46px;
        font-size: 1rem;
    }

    .denomination-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.28rem 0.6rem;
        border-radius: 999px;
        background: #eef6ff;
        color: #355b8a;
        font-size: 0.75rem;
        font-weight: 700;
    }

    .digital-option-card {
        background: var(--hp-surface);
        border: 1px solid #e8eef4;
        border-radius: 12px;
        padding: 0.95rem;
        height: 100%;
        margin-bottom: 0;
        cursor: pointer;
    }

    .digital-option-card input[type="checkbox"] {
        width: 18px;
        height: 18px;
        accent-color: #16a34a;
        flex: 0 0 auto;
    }

    .digital-summary-box {
        background: var(--hp-surface);
        border: 1px solid #e8eef4;
        border-radius: 12px;
        padding: 0.85rem 0.95rem;
        height: 100%;
    }

    .digital-summary-total {
        background: var(--hp-success-soft);
        border-color: #bbf7d0;
    }

    @media (max-width: 767.98px) {
        .mini-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Cierre de caja: tablero operativo claro y consistente con el tema activo. */
    .caja-layout {
        max-width: none;
        padding: 24px clamp(16px, 3vw, 42px) 36px !important;
    }
    .caja-layout > .row { margin-right: -10px; margin-left: -10px; row-gap: 20px; }
    .caja-layout > .row > [class*="col-"] { padding-right: 10px; padding-left: 10px; }
    .caja-layout .card {
        overflow: hidden;
        border: 1px solid var(--hp-border) !important;
        border-radius: 18px !important;
        background: var(--hp-surface) !important;
        box-shadow: 0 2px 5px rgba(15,23,42,.03), 0 14px 32px rgba(15,23,42,.055) !important;
    }
    .caja-layout .card-header {
        padding-top: 20px !important;
        padding-bottom: 14px !important;
        border-bottom: 1px solid var(--hp-border) !important;
        background: var(--hp-surface) !important;
    }
    .caja-layout .card-title { color: var(--hp-ink) !important; font-size: .98rem; letter-spacing: -.02em; }
    .caja-layout .card-header p { color: var(--hp-muted) !important; }
    .caja-layout .caja-hero {
        border-top: 4px solid var(--hp-primary) !important;
        background: linear-gradient(135deg, var(--hp-surface) 0%, var(--hp-accent-soft) 100%) !important;
    }
    .caja-layout .caja-hero .card-body { padding: 24px !important; }
    .caja-layout .eyebrow { color: var(--hp-primary); font-size: .64rem; letter-spacing: .12em; }
    .caja-layout .caja-hero h2 { color: var(--hp-ink); font-size: clamp(1.35rem, 2vw, 1.75rem); letter-spacing: -.04em; }
    .caja-layout .caja-hero p,
    .caja-layout .text-muted { color: var(--hp-muted) !important; }
    .caja-layout .metric-label,
    .caja-layout .summary-label { color: var(--hp-muted); font-size: .62rem; font-weight: 800; letter-spacing: .1em; }
    .caja-layout .metric-value { color: var(--hp-ink); font-size: 1.25rem; }
    .caja-layout .summary-card {
        min-height: 112px;
        padding: 16px;
        border: 1px solid transparent;
        border-radius: 14px;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.75);
    }
    .caja-layout .summary-card.bg-soft-primary { background: var(--hp-accent-soft); border-color: rgba(var(--hp-primary-rgb), .18); }
    .caja-layout .summary-card.bg-soft-success { background: var(--hp-success-soft); border-color: rgba(var(--hp-success-rgb), .18); }
    .caja-layout .summary-card.bg-soft-dark { background: var(--hp-surface-2); border-color: var(--hp-border); }
    .caja-layout .summary-value { color: var(--hp-ink) !important; font-size: 1.3rem; }
    .caja-layout .summary-card.bg-soft-success .summary-value { color: var(--hp-success) !important; }
    .caja-layout .detail-row,
    .caja-layout .quick-metric { min-height: 48px; padding: 10px 0; border-bottom-color: var(--hp-border); color: var(--hp-muted); font-size: .78rem; }
    .caja-layout .detail-row strong,
    .caja-layout .quick-metric strong { color: var(--hp-ink); font-variant-numeric: tabular-nums; }
    .caja-layout .detail-row-total,
    .caja-layout .quick-metric-total { margin-top: 7px; padding-top: 15px; border-top: 2px solid rgba(var(--hp-primary-rgb), .16); font-size: .88rem; }
    .caja-layout .detail-row-total strong { color: var(--hp-primary); font-size: 1.05rem; }
    .caja-layout .mini-block,
    .caja-layout .arqueo-box,
    .caja-layout .closing-state,
    .caja-layout .closing-checklist { border: 1px solid var(--hp-border); border-radius: 14px; background: var(--hp-surface-2); }
    .caja-layout .mini-block { padding: 15px; }
    .caja-layout .mini-title { color: var(--hp-ink); font-size: .8rem; }
    .caja-layout .mini-grid { gap: 12px; }
    .caja-layout .mini-grid > div { padding: 10px; border-radius: 10px; background: var(--hp-surface); border: 1px solid var(--hp-border); }
    .caja-layout .mini-grid strong { color: var(--hp-ink); font-size: .82rem; }
    .caja-layout .arqueo-box { padding: 18px; background: linear-gradient(180deg, var(--hp-surface-2), var(--hp-surface)); }
    .caja-layout .arqueo-box + .arqueo-box { margin-top: 4px; }
    .caja-layout .denomination-card,
    .caja-layout .digital-option-card,
    .caja-layout .digital-summary-box { border-color: var(--hp-border); border-radius: 13px; background: var(--hp-surface); box-shadow: none; }
    .caja-layout .denomination-card:hover,
    .caja-layout .digital-option-card:hover { border-color: rgba(var(--hp-primary-rgb), .4); box-shadow: 0 8px 18px rgba(var(--hp-primary-rgb), .08); }
    .caja-layout .denomination-card .form-control { min-height: 44px; border-radius: 10px; }
    .caja-layout .denomination-pill { background: var(--hp-accent-soft); color: var(--hp-primary-dark); }
    .caja-layout .digital-option-card input[type="checkbox"] { accent-color: var(--hp-primary); }
    .caja-layout .digital-summary-total { border-color: rgba(var(--hp-success-rgb), .25); background: var(--hp-success-soft); }
    .caja-layout .digital-summary-box strong { color: var(--hp-ink); font-size: 1.02rem; }
    .caja-layout .quick-metric-total { padding: 14px; border: 1px solid rgba(var(--hp-primary-rgb), .18); border-radius: 12px; background: var(--hp-accent-soft); }
    .caja-layout .quick-metric-total strong { color: var(--hp-primary); font-size: 1.05rem; }
    .caja-layout .closing-checklist { padding: 16px; }
    .caja-layout .check-item { color: var(--hp-muted); font-size: .75rem; line-height: 1.45; }
    .caja-layout .btn { min-height: 38px; border-radius: 10px; font-weight: 700; }
    .caja-layout #openCloseCashModal { border: 0; background: var(--hp-primary); box-shadow: 0 8px 16px rgba(var(--hp-primary-rgb), .2); }
    .caja-layout #openCloseCashModal:hover { background: var(--hp-primary-dark); transform: translateY(-1px); }
    .caja-layout .table { color: var(--hp-ink); }
    .caja-layout .table thead th { padding-top: 12px; padding-bottom: 12px; border-top: 0; border-bottom: 1px solid var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); font-size: .62rem; letter-spacing: .08em; text-transform: uppercase; }
    .caja-layout .table td { padding-top: 13px; padding-bottom: 13px; border-top-color: var(--hp-border); font-size: .74rem; vertical-align: middle; }
    .caja-layout .table tbody tr:hover { background: var(--hp-accent-soft); }
    .caja-layout .alert { border: 1px solid transparent; border-radius: 12px; box-shadow: none !important; }
    #closeCashModal .modal-content { overflow: hidden; border: 1px solid rgba(var(--hp-primary-rgb), .18) !important; border-radius: 18px; box-shadow: 0 24px 60px rgba(15,23,42,.2) !important; }
    #closeCashModal .modal-header { padding: 17px 20px; border: 0; background: var(--hp-primary) !important; }
    #closeCashModal .modal-title { font-size: .95rem; font-weight: 800; }
    #closeCashModal .modal-body { color: var(--hp-ink); background: var(--hp-surface); }
    #closeCashModal .modal-body .fa-lock { color: var(--hp-primary) !important; }
    #closeCashModal .modal-footer { padding: 14px 20px; border-top: 1px solid var(--hp-border); background: var(--hp-surface-2); }
    #closeCashModal .modal-footer .btn-danger { border: 0; background: var(--hp-primary); }
    @media (max-width: 767.98px) {
        .caja-layout { padding: 16px 12px 28px !important; }
        .caja-layout .caja-hero .card-body { padding: 18px !important; }
        .caja-layout .card-body { padding-right: 18px !important; padding-left: 18px !important; }
        .caja-layout .card-header { padding-right: 18px !important; padding-left: 18px !important; }
        .caja-layout .metric-value { font-size: 1.1rem; }
    }

    .closing-guide {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid var(--hp-border);
        border-radius: 14px;
        background: var(--hp-surface-2);
    }
    .closing-guide-step { display: flex; align-items: center; gap: 9px; min-width: 0; color: var(--hp-muted); }
    .closing-guide-step > div { display: grid; gap: 1px; }
    .closing-guide-step strong { color: var(--hp-muted); font-size: .73rem; }
    .closing-guide-step small { color: var(--hp-muted); font-size: .63rem; white-space: nowrap; }
    .closing-guide-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        flex: 0 0 28px;
        border-radius: 50%;
        background: var(--hp-border);
        color: var(--hp-muted);
        font-size: .7rem;
        font-weight: 800;
    }
    .closing-guide-step.is-done .closing-guide-number { background: var(--hp-success-soft); color: var(--hp-success); }
    .closing-guide-step.is-done strong { color: var(--hp-success); }
    .closing-guide-step.is-active .closing-guide-number { background: var(--hp-primary); color: #fff; box-shadow: 0 4px 10px rgba(var(--hp-primary-rgb), .22); }
    .closing-guide-step.is-active strong { color: var(--hp-primary); }
    .closing-guide-line { height: 1px; flex: 1 1 auto; min-width: 18px; background: var(--hp-border); }
    .closing-section-title { display: flex; align-items: flex-start; gap: 10px; }
    .closing-section-title > div:last-child { display: grid; gap: 2px; }
    .closing-section-title strong { color: var(--hp-ink); font-size: .86rem; }
    .closing-section-title small { color: var(--hp-muted); font-size: .68rem; }
    .closing-section-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        flex: 0 0 32px;
        border-radius: 10px;
        background: var(--hp-accent-soft);
        color: var(--hp-primary);
    }
    .closing-section-digital .arqueo-box { border-top: 3px solid var(--hp-info); }
    .closing-section-digital .closing-section-icon { color: var(--hp-info); background: var(--hp-info-soft); }
    .closing-section-cash .arqueo-box { border-top: 3px solid var(--hp-primary); }
    .closing-section-result { margin-top: 2px; }
    .closing-section-result > label { display: block; margin-bottom: 8px; color: var(--hp-ink); font-size: .76rem; font-weight: 800; }
    .closing-section-result #monto_cierre {
        height: 58px;
        border: 1px solid rgba(var(--hp-primary-rgb), .22) !important;
        border-radius: 13px;
        background: var(--hp-accent-soft) !important;
        color: var(--hp-primary) !important;
        font-size: 1.35rem;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
    }
    .closing-section-result .closing-state { min-height: 96px; border-color: rgba(var(--hp-primary-rgb), .16); background: linear-gradient(135deg, var(--hp-accent-soft), var(--hp-surface)); }
    .closing-section-result .closing-state > .text-muted { color: var(--hp-muted) !important; font-size: .62rem; font-weight: 800; letter-spacing: .08em; }
    .closing-section-result .closing-badge { margin-top: 8px; min-height: 30px; padding: 6px 10px; border: 1px solid var(--hp-border); background: var(--hp-surface-2); color: var(--hp-muted); font-size: .72rem; }
    .closing-section-result .closing-badge.ok { border-color: rgba(var(--hp-success-rgb), .25); background: var(--hp-success-soft); color: var(--hp-success); }
    .closing-section-result .closing-badge.warn { border-color: rgba(var(--hp-warning-rgb), .25); background: var(--hp-warning-soft); color: var(--hp-warning); }
    .closing-section-result .closing-badge.error { border-color: rgba(var(--hp-danger-rgb), .25); background: var(--hp-danger-soft); color: var(--hp-danger); }
    .caja-layout > .row > .col-xl-4 > .card:first-child { position: sticky; top: 88px; z-index: 1; }
    .caja-layout .closing-primary-action { min-width: 168px; }
    @media (max-width: 767.98px) {
        .closing-guide { align-items: stretch; flex-direction: column; gap: 8px; }
        .closing-guide-line { width: 1px; height: 12px; flex: 0 0 12px; margin-left: 14px; }
        .closing-guide-step small { white-space: normal; }
        .caja-layout > .row > .col-xl-4 > .card:first-child { position: static; }
        .caja-layout .closing-primary-action { width: 100%; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const input = document.getElementById('monto_cierre');
        const estado = document.getElementById('estadoDiferencia');
        const monto = document.getElementById('montoDiferencia');
        const openModalButton = document.getElementById('openCloseCashModal');
        const closeCashForm = openModalButton ? openModalButton.closest('form') : null;
        const denominationInputs = Array.from(document.querySelectorAll('.denomination-input'));
        const digitalInputs = Array.from(document.querySelectorAll('.digital-method-input'));
        const cashCountedDisplay = document.getElementById('cashCountedDisplay');
        const digitalIncludedDisplay = document.getElementById('digitalIncludedDisplay');
        const generalTotalDisplay = document.getElementById('generalTotalDisplay');

        if (!input || !estado || !monto) {
            return;
        }

        const esperado = parseFloat(input.dataset.esperado || '0');

        function actualizarArqueo() {
            if (!denominationInputs.length) {
                return;
            }

            let total = 0;
            let hasAnyValue = false;

            denominationInputs.forEach((field) => {
                const rawValue = (field.value || '').trim();
                const target = document.getElementById(field.dataset.subtotalTarget);
                const subtotal = rawValue === '' ? 0 : Math.max(0, parseFloat(rawValue));

                if (target) {
                    target.textContent = rawValue === '' ? '—' : 'S/ ' + subtotal.toFixed(2);
                }

                if (rawValue !== '') {
                    hasAnyValue = true;
                }

                total += subtotal;
            });

            input.value = hasAnyValue ? total.toFixed(2) : '';
            if (cashCountedDisplay) {
                cashCountedDisplay.textContent = total > 0 ? 'S/ ' + total.toFixed(2) : 'S/ 0.00';
            }

            return total;
        }

        function actualizarDigital() {
            if (!digitalInputs.length) {
                return 0;
            }

            let totalDigital = 0;

            digitalInputs.forEach((checkbox) => {
                if (checkbox.checked) {
                    totalDigital += parseFloat(checkbox.dataset.amount || '0');
                }
            });

            if (digitalIncludedDisplay) {
                digitalIncludedDisplay.textContent = 'S/ ' + totalDigital.toFixed(2);
            }

            return totalDigital;
        }

        function actualizarDiferencia() {
            if (!input.value.trim()) {
                estado.textContent = 'Pendiente de conteo';
                estado.classList.remove('ok', 'warn', 'error');
                monto.textContent = 'S/ 0.00';
                if (generalTotalDisplay) {
                    const digital = actualizarDigital();
                    generalTotalDisplay.textContent = 'S/ ' + digital.toFixed(2);
                }
                return;
            }

            const contado = parseFloat(input.value || '0');
            const diferencia = contado - esperado;
            const abs = Math.abs(diferencia).toFixed(2);

            monto.textContent = 'S/ ' + abs;
            estado.classList.remove('ok', 'warn', 'error');

            if (Math.abs(diferencia) < 0.009) {
                estado.textContent = 'Cuadre exacto';
                estado.classList.add('ok');
                monto.textContent = 'S/ 0.00';
                const digital = actualizarDigital();
                if (generalTotalDisplay) {
                    generalTotalDisplay.textContent = 'S/ ' + (contado + digital).toFixed(2);
                }
                return;
            }

            if (diferencia > 0) {
                estado.textContent = 'Sobrante detectado';
                estado.classList.add('warn');
                const digital = actualizarDigital();
                if (generalTotalDisplay) {
                    generalTotalDisplay.textContent = 'S/ ' + (contado + digital).toFixed(2);
                }
                return;
            }

            estado.textContent = 'Faltante detectado';
            estado.classList.add('error');
            const digital = actualizarDigital();
            if (generalTotalDisplay) {
                generalTotalDisplay.textContent = 'S/ ' + (contado + digital).toFixed(2);
            }
        }

        denominationInputs.forEach((field) => {
            field.addEventListener('input', function () {
                actualizarArqueo();
                actualizarDiferencia();
            });
        });

        digitalInputs.forEach((checkbox) => {
            checkbox.addEventListener('change', function () {
                actualizarDigital();
                actualizarDiferencia();
            });
        });

        actualizarArqueo();
        actualizarDigital();
        input.addEventListener('input', actualizarDiferencia);
        actualizarDiferencia();

        if (openModalButton && closeCashForm) {
            openModalButton.addEventListener('click', function () {
                $('#closeCashModal').modal('show');
            });

            document.getElementById('confirmCloseCash').addEventListener('click', function () {
                closeCashForm.submit();
            });
        }
    })();
</script>
@endpush

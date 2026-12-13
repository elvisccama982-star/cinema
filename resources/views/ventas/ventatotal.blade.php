@extends('layouts.admin')

@section('title', 'Ventas registradas')

@section('content')
@php
    $hoy = now('America/Lima');
    $dinero = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $cantidad = (int) $resumen->cantidad;
    $pagadas = (int) $resumen->pagadas;
    $promedio = $pagadas > 0 ? (float) $resumen->cobrado / $pagadas : 0;
    $sinPeriodo = array_diff_key($consulta, array_flip(['desde', 'hasta', 'rango']));
    $presets = [
        'Hoy' => ['desde' => $hoy->toDateString(), 'hasta' => $hoy->toDateString()],
        '7 días' => ['desde' => $hoy->copy()->subDays(6)->toDateString(), 'hasta' => $hoy->toDateString()],
        '30 días' => ['desde' => $hoy->copy()->subDays(29)->toDateString(), 'hasta' => $hoy->toDateString()],
        'Todo' => ['rango' => 'todo'],
    ];
    $presetActivo = function (array $preset) use ($filtros) {
        if (isset($preset['rango'])) {
            return $filtros['todo'] && ! $filtros['desde'] && ! $filtros['hasta'];
        }

        return $filtros['desde']?->toDateString() === $preset['desde'] && $filtros['hasta']?->toDateString() === $preset['hasta'];
    };
    $periodo = array_filter(['desde' => $filtros['desde']?->toDateString(), 'hasta' => $filtros['hasta']?->toDateString(), 'rango' => $filtros['todo'] ? 'todo' : null]);
    $hayFiltros = $filtros['estado'] || $filtros['tipo'] || $filtros['buscar'];
    $nombreMetodo = ['efectivo' => 'Efectivo', 'yape' => 'Yape', 'plin' => 'Plin'];
    $tonoMetodo = ['efectivo' => 'green', 'yape' => 'purple', 'plin' => 'blue'];
    $pendientesFueraDeVista = (int) $pendientesGlobal->cantidad > 0 && $filtros['estado'] !== 'pendiente';
@endphp

<div class="vt">
    <header class="vt-head">
        <div>
            <span class="vt-head__eyebrow"><i class="bi bi-receipt"></i> Servicios y ventas</span>
            <h1 class="vt-head__title">Ventas registradas</h1>
            <p class="vt-head__sub">Productos vendidos en mostrador o cargados a un servicio.</p>
        </div>
        <div class="vt-head__actions">
            <a href="{{ route('ventas.excel', $consulta) }}" class="vt-btn vt-btn--green"><i class="fas fa-file-excel"></i> Excel</a>
            @can('sales.create')
                <a href="{{ route('ventas.crear') }}" class="vt-btn vt-btn--primary"><i class="bi bi-plus-lg"></i> Nueva venta</a>
            @endcan
        </div>
    </header>

    @if ($pendientesFueraDeVista)
        <a href="{{ route('ventas.index', ['estado' => 'pendiente', 'rango' => 'todo']) }}" class="vt-alert">
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
            <span><strong>{{ $pendientesGlobal->cantidad }} {{ (int) $pendientesGlobal->cantidad === 1 ? 'venta' : 'ventas' }} por cobrar</strong> · {{ $dinero($pendientesGlobal->total) }}</span>
            <i class="bi bi-chevron-right vt-alert__go" aria-hidden="true"></i>
        </a>
    @endif

    {{-- Filtros --}}
    <form method="GET" action="{{ route('ventas.index') }}" class="vt-card vt-filters" id="vtFiltros">
        <nav class="vt-presets" aria-label="Periodo">
            @foreach ($presets as $nombre => $preset)
                <a href="{{ route('ventas.index', array_merge($sinPeriodo, $preset)) }}" class="vt-preset {{ $presetActivo($preset) ? 'is-active' : '' }}" @if ($presetActivo($preset)) aria-current="true" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>
        <div class="vt-filters__row">
            <label class="vt-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Buscar N.º de venta, cliente o producto" autocomplete="off" aria-label="Buscar venta, cliente o producto">
            </label>
            <input type="date" name="desde" value="{{ $filtros['desde']?->toDateString() }}" max="{{ $hoy->toDateString() }}" class="vt-control" aria-label="Desde" data-auto>
            <input type="date" name="hasta" value="{{ $filtros['hasta']?->toDateString() }}" max="{{ $hoy->toDateString() }}" class="vt-control" aria-label="Hasta" data-auto>
            <select name="estado" class="vt-control" aria-label="Estado" data-auto>
                <option value="">Todos los estados</option>
                <option value="pagado" @selected($filtros['estado'] === 'pagado')>Pagadas</option>
                <option value="pendiente" @selected($filtros['estado'] === 'pendiente')>Por cobrar</option>
            </select>
            <select name="tipo" class="vt-control" aria-label="Tipo de venta" data-auto>
                <option value="">Todos los tipos</option>
                <option value="directa" @selected($filtros['tipo'] === 'directa')>Venta directa</option>
                <option value="servicio" @selected($filtros['tipo'] === 'servicio')>Cargada a un servicio</option>
            </select>
            @if ($filtros['todo'])
                <input type="hidden" name="rango" value="todo">
            @endif
            @if ($hayFiltros)
                <a href="{{ route('ventas.index', $periodo) }}" class="vt-clear">Quitar filtros</a>
            @endif
        </div>
    </form>

    {{-- Resumen --}}
    <section class="cc-grid" aria-label="Resumen">
        <x-kpi-color color="green" icono="fas fa-money-bill-wave" etiqueta="Total cobrado" :valor="$dinero($resumen->cobrado)"
            detalle="Ventas pagadas en el periodo" />
        <x-kpi-color color="blue" icono="fas fa-shopping-bag" :etiqueta="$cantidad === 1 ? 'Venta' : 'Ventas'" :valor="number_format($cantidad)"
            detalle="Registradas en el periodo" />
        <x-kpi-color color="purple" icono="fas fa-calculator" etiqueta="Promedio por venta" :valor="$dinero($promedio)"
            detalle="Solo ventas pagadas" />
        <x-kpi-color :color="(int) $resumen->pendientes === 0 ? 'slate' : 'orange'" icono="fas fa-hourglass-half" etiqueta="Por cobrar" :valor="$dinero($resumen->por_cobrar)"
            :detalle="(int) $resumen->pendientes . ((int) $resumen->pendientes === 1 ? ' venta pendiente' : ' ventas pendientes')" />
    </section>

    {{-- Lista --}}
    <section class="vt-card vt-list">
        @if ($ventas->isEmpty())
            <div class="vt-empty">
                <span class="vt-sq vt-sq--gray"><i class="bi bi-receipt"></i></span>
                <h2>Sin ventas en este periodo</h2>
                <p>Prueba con otro rango de fechas o quita los filtros.</p>
                <a href="{{ route('ventas.index', ['rango' => 'todo']) }}" class="vt-btn vt-btn--tinted">Ver todas las ventas</a>
            </div>
        @else
            <div class="vt-table-wrap">
                <table class="vt-table">
                    <thead>
                        <tr>
                            <th>Venta</th>
                            <th>Productos</th>
                            <th class="vt-col-client">Cliente</th>
                            <th class="vt-col-method">Método</th>
                            <th>Estado</th>
                            <th class="vt-num">Total</th>
                            <th class="vt-col-actions"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ventas as $venta)
                            @php
                                $pendiente = $venta->estado === 'pendiente';
                                $metodo = strtolower((string) ($venta->metodo_pago ?: $venta->alquiler?->metodo_pago));
                                $cliente = $venta->alquiler?->cliente;
                                $lineas = $venta->detalles->map(fn ($d) => $d->cantidad . '× ' . ($d->producto->nombre ?? 'Producto eliminado'));
                                $datosCobro = [
                                    'id' => $venta->id,
                                    'total' => (float) $venta->total,
                                    'cliente' => $cliente ?: 'Venta directa',
                                    'productos' => $lineas->values(),
                                    'url' => route('ventas.cobrar', $venta->id),
                                ];
                            @endphp
                            <tr class="{{ $pendiente ? 'is-pending' : '' }}">
                                <td class="vt-col-sale">
                                    <a href="{{ route('ventas.show', $venta->id) }}"><strong>#{{ $venta->id }}</strong></a>
                                    <small>{{ $venta->created_at?->format('d/m/Y') }}</small>
                                    <small>{{ $venta->created_at?->format('h:i A') }}</small>
                                </td>
                                <td class="vt-col-products">
                                    @foreach ($lineas->take(3) as $linea)
                                        <span>{{ $linea }}</span>
                                    @endforeach
                                    @if ($lineas->count() > 3)
                                        <a href="{{ route('ventas.show', $venta->id) }}" class="vt-more">y {{ $lineas->count() - 3 }} más</a>
                                    @endif
                                    @if ($lineas->isEmpty())
                                        <small>Sin detalle</small>
                                    @endif
                                    <small class="vt-only-phone">{{ $cliente ?: 'Venta directa' }}</small>
                                </td>
                                <td class="vt-col-client">
                                    @if ($cliente)
                                        {{ $cliente }}
                                    @else
                                        <span class="vt-muted">Venta directa</span>
                                    @endif
                                </td>
                                <td class="vt-col-method">
                                    @if (isset($nombreMetodo[$metodo]))
                                        <span class="vt-pill vt-pill--{{ $tonoMetodo[$metodo] }}">{{ $nombreMetodo[$metodo] }}</span>
                                    @else
                                        <span class="vt-muted">Sin registrar</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($pendiente)
                                        <span class="vt-pill vt-pill--orange"><i class="bi bi-clock-fill" aria-hidden="true"></i> Por cobrar</span>
                                    @elseif ($venta->estado === 'pagado')
                                        <span class="vt-pill vt-pill--green"><i class="bi bi-check-lg" aria-hidden="true"></i> Pagada</span>
                                    @else
                                        <span class="vt-pill vt-pill--gray">{{ ucfirst((string) $venta->estado) }}</span>
                                    @endif
                                </td>
                                <td class="vt-num">
                                    <strong>{{ $dinero($venta->total) }}</strong>
                                    @if ((float) $venta->descuento_monto > 0)
                                        <small class="vt-discount">− {{ $dinero($venta->descuento_monto) }}</small>
                                    @endif
                                </td>
                                <td class="vt-col-actions">
                                    <div class="vt-actions">
                                        @if ($pendiente)
                                            @can('sales.charge')
                                                <button type="button" class="vt-charge" data-vt-cobrar="{{ json_encode($datosCobro) }}">Cobrar</button>
                                            @endcan
                                        @endif
                                        <button type="button" class="vt-icon" data-vt-ticket="{{ route('ventas.ticket-pdf', $venta->id) }}" title="Ver ticket" aria-label="Ver ticket de la venta #{{ $venta->id }}"><i class="bi bi-receipt" aria-hidden="true"></i></button>
                                        @can('sales.delete')
                                            <button type="button" class="vt-icon vt-icon--danger" data-vt-eliminar="{{ route('ventas.eliminar', $venta->id) }}" data-vt-nombre="Venta #{{ $venta->id }} · {{ $dinero($venta->total) }}" title="Eliminar" aria-label="Eliminar la venta #{{ $venta->id }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($ventas->hasPages())
                <div class="vt-pages">{{ $ventas->links('pagination::bootstrap-4') }}</div>
            @endif
        @endif
    </section>
</div>

{{-- Ticket --}}
<div class="modal fade" id="vtTicket" tabindex="-1" role="dialog" aria-labelledby="vtTicketTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="vtTicketTitulo">Ticket de venta</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="vtTicketFrame" title="Ticket de venta" class="vt-ticket-frame"></iframe>
            </div>
        </div>
    </div>
</div>

{{-- Cobro --}}
@can('sales.charge')
<div class="modal fade" id="vtCobro" tabindex="-1" role="dialog" aria-labelledby="vtCobroTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" id="vtCobroForm">
            <div class="modal-header">
                <h5 class="modal-title" id="vtCobroTitulo">Cobrar venta</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="vt-pay__total">
                    <small id="vtCobroCliente"></small>
                    <strong id="vtCobroTotal"></strong>
                    <ul id="vtCobroProductos"></ul>
                </div>

                <div class="vt-segment" role="radiogroup" aria-label="Método de pago">
                    <label><input type="radio" name="vt_metodo" value="efectivo" checked><span>Efectivo</span></label>
                    <label><input type="radio" name="vt_metodo" value="yape"><span>Yape</span></label>
                    <label><input type="radio" name="vt_metodo" value="plin"><span>Plin</span></label>
                </div>

                <div id="vtPagoEfectivo">
                    <div class="form-group mb-2">
                        <label for="vtRecibido">Monto recibido</label>
                        <input type="number" id="vtRecibido" class="form-control" min="0" step="0.01" inputmode="decimal" placeholder="0.00">
                    </div>
                    <div class="vt-quick" id="vtRapidos"></div>
                    <div class="vt-change"><span>Vuelto</span><strong id="vtVuelto">S/ 0.00</strong></div>
                </div>
                <div id="vtPagoDigital" hidden>
                    <img src="{{ asset('imagenes/yape.jpg') }}" alt="Código QR de Yape" id="vtQr" class="vt-qr" onerror="this.remove()">
                    <p id="vtDigitalTexto"></p>
                </div>
                <p class="vt-form-error" id="vtCobroError" role="alert" hidden></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="vtCobroEnviar">Confirmar pago</button>
            </div>
        </form>
    </div>
</div>
@endcan

{{-- Eliminar --}}
@can('sales.delete')
<div class="modal fade" id="vtEliminar" tabindex="-1" role="dialog" aria-labelledby="vtEliminarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" id="vtEliminarForm">
            <div class="modal-header">
                <h5 class="modal-title" id="vtEliminarTitulo">Eliminar venta</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="vt-delete__name" id="vtEliminarNombre"></p>
                <p class="vt-delete__note">Sus productos volverán al inventario. Esta acción no se puede deshacer.</p>
                <div class="form-group mb-0">
                    <label for="vtCodigo">Código admin</label>
                    <input type="password" id="vtCodigo" class="form-control" autocomplete="new-password" required>
                </div>
                <p class="vt-form-error" id="vtEliminarError" role="alert" hidden></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger" id="vtEliminarEnviar">Eliminar</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection

@push('css')
<style>
    .vt { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }
    .vt-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .vt-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .vt-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .vt-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }
    .vt-head__actions { display: flex; gap: 8px; }

    body.hp-app-shell .hp-main .vt-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; }
    body.hp-app-shell .hp-main .vt-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .vt-btn--green { background: rgba(52, 199, 89, .14) !important; color: #248a3d !important; }
    body.hp-app-shell .hp-main .vt-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .vt-btn--green { color: #30d158 !important; }

    .vt-alert { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(255, 149, 0, .14); color: #a85000 !important; font-size: 14px; text-decoration: none !important; }
    .vt-alert strong { font-weight: 650; }
    .vt-alert__go { margin-left: auto; font-size: 12px; }
    html[data-hp-theme="dark"] .vt-alert { color: #ffb340 !important; }

    .vt-card { border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }

    /* Filtros */
    .vt-filters { display: grid; gap: 12px; margin-bottom: 14px; padding: 14px; }
    .vt-presets { display: inline-flex; justify-self: start; max-width: 100%; padding: 2px; border-radius: 10px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .vt-preset { padding: 5px 14px; border-radius: 8px; color: var(--hp-ink) !important; font-size: 13.5px; font-weight: 500; text-decoration: none !important; white-space: nowrap; }
    .vt-preset.is-active { background: var(--hp-surface); font-weight: 600; box-shadow: 0 1px 3px rgba(0, 0, 0, .14); }
    html[data-hp-theme="dark"] .vt-preset.is-active { background: rgba(120, 120, 128, .4); }
    .vt-filters__row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .vt-search { display: flex; align-items: center; gap: 8px; flex: 1 1 240px; height: 40px; margin: 0; padding: 0 12px; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    body.hp-app-shell .hp-main .vt-search input { flex: 1; min-width: 0; height: 100%; padding: 0; border: 0 !important; outline: 0; background: transparent !important; color: var(--hp-ink); font-size: 14px; box-shadow: none !important; }
    body.hp-app-shell .hp-main .vt-control { width: auto; max-width: 240px; height: 40px; padding: 0 12px; border: 0; border-radius: 12px; background-color: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; box-shadow: none; }
    body.hp-app-shell .hp-main .vt-control:focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    .vt-clear { color: var(--hp-primary) !important; font-size: 13.5px; font-weight: 600; white-space: nowrap; }

    /* Resumen */
    .vt-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .vt-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); column-gap: 12px; align-items: center; padding: 14px 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .vt-stat .vt-sq { grid-row: span 2; }
    .vt-stat strong { color: var(--hp-ink); font-size: 22px; font-weight: 700; line-height: 1.15; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .vt-stat small { color: var(--hp-muted); font-size: 12.5px; line-height: 1.25; }
    .vt-stat.is-zero strong { color: var(--hp-muted); }
    .vt-sq { flex: none; display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; color: #fff; font-size: 15px; }
    .vt-sq--green { background: var(--ios-green, #34c759); }
    .vt-sq--blue { background: var(--ios-blue, #007aff); }
    .vt-sq--purple { background: var(--ios-purple, #af52de); }
    .vt-sq--orange { background: var(--ios-orange, #ff9500); }
    .vt-sq--gray { background: #8e8e93; }

    /* Lista */
    .vt-list { overflow: hidden; }
    .vt-table-wrap { overflow-x: auto; }
    .vt-table { width: 100%; border-collapse: collapse; }
    .vt-table th { padding: 11px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12.5px; font-weight: 600; text-align: left; white-space: nowrap; }
    .vt-table td { padding: 10px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 14px; vertical-align: middle; }
    .vt-table tbody tr:last-child td { border-bottom: 0; }
    .vt-table tbody tr:hover td { background: rgba(var(--hp-primary-rgb), .05); }
    .vt-table tr.is-pending td:first-child { box-shadow: inset 3px 0 0 var(--ios-orange, #ff9500); }
    .vt-table td strong { font-weight: 600; }
    .vt-table td small { display: block; color: var(--hp-muted); font-size: 12.5px; }
    .vt-table .vt-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .vt-col-sale { white-space: nowrap; }
    .vt-col-sale a { color: var(--hp-primary) !important; text-decoration: none !important; }
    .vt-col-products span { display: block; }
    .vt-col-client { min-width: 140px; font-size: 13.5px !important; }
    .vt-more { color: var(--hp-primary) !important; font-size: 12.5px; }
    .vt-muted { color: var(--hp-muted); }
    .vt-table .vt-discount { color: #248a3d; }
    html[data-hp-theme="dark"] .vt-table .vt-discount { color: #30d158; }
    .vt-only-phone { display: none !important; }

    .vt-pill { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    .vt-pill--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .vt-pill--purple { background: rgba(175, 82, 222, .13); color: #8944ab; }
    .vt-pill--blue { background: rgba(0, 122, 255, .12); color: #0060d0; }
    .vt-pill--orange { background: rgba(255, 149, 0, .15); color: #b35c00; }
    .vt-pill--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .vt-pill--green { color: #30d158; }
    html[data-hp-theme="dark"] .vt-pill--purple { color: #da8fff; }
    html[data-hp-theme="dark"] .vt-pill--blue { color: #64b0ff; }
    html[data-hp-theme="dark"] .vt-pill--orange { color: #ffb340; }

    .vt-col-actions { width: 1%; white-space: nowrap; }
    .vt-actions { display: flex; align-items: center; justify-content: flex-end; gap: 4px; }
    body.hp-app-shell .hp-main .vt-charge { height: 30px; margin-right: 4px; padding: 0 14px; border: 0; border-radius: 999px; background: var(--hp-primary); color: #fff; font-size: 13px; font-weight: 600; cursor: pointer; }
    body.hp-app-shell .hp-main .vt-icon { display: grid; place-items: center; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 50%; background: transparent; color: var(--hp-muted); font-size: 15px; cursor: pointer; }
    body.hp-app-shell .hp-main .vt-icon:hover { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); }
    body.hp-app-shell .hp-main .vt-icon--danger:hover { background: rgba(255, 59, 48, .12); color: #ff3b30; }

    .vt-pages { display: flex; justify-content: center; padding: 12px; border-top: 1px solid var(--hp-border); }
    .vt-pages .pagination { margin: 0; flex-wrap: wrap; justify-content: center; }

    .vt-empty { display: grid; justify-items: center; gap: 6px; padding: 44px 20px; text-align: center; }
    .vt-empty h2 { margin: 6px 0 0; color: var(--hp-ink); font-size: 17px; font-weight: 650; }
    .vt-empty p { margin: 0 0 8px; color: var(--hp-muted); font-size: 14px; }

    /* Modales */
    .vt-ticket-frame { display: block; width: 100%; height: min(70vh, 620px); border: 0; border-radius: 0 0 16px 16px; }
    .vt-pay__total { display: flex; flex-direction: column; align-items: center; margin-bottom: 14px; text-align: center; }
    .vt-pay__total small { color: var(--hp-muted); font-size: 13.5px; }
    .vt-pay__total strong { color: var(--hp-ink); font-size: 34px; font-weight: 700; line-height: 1.2; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .vt-pay__total ul { margin: 4px 0 0; padding: 0; color: var(--hp-muted); font-size: 13px; list-style: none; }
    .vt-segment { display: flex; margin-bottom: 14px; padding: 2px; border-radius: 10px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .vt-segment label { flex: 1; margin: 0; cursor: pointer; }
    .vt-segment input { position: absolute; opacity: 0; pointer-events: none; }
    .vt-segment span { display: block; padding: 7px 8px; border-radius: 8px; color: var(--hp-ink); font-size: 14px; font-weight: 500; text-align: center; }
    .vt-segment input:checked + span { background: var(--hp-surface); font-weight: 600; box-shadow: 0 1px 3px rgba(0, 0, 0, .14); }
    html[data-hp-theme="dark"] .vt-segment input:checked + span { background: rgba(120, 120, 128, .4); }
    .vt-segment input:focus-visible + span { outline: 2px solid var(--hp-primary); outline-offset: 1px; }
    .vt-quick { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    body.hp-app-shell .vt-quick button { padding: 5px 12px; border: 0; border-radius: 999px; background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); font-size: 13px; font-weight: 600; cursor: pointer; }
    .vt-change { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border-radius: 12px; background: rgba(52, 199, 89, .12); color: var(--hp-ink); font-size: 14px; }
    .vt-change strong { font-size: 18px; font-variant-numeric: tabular-nums; }
    .vt-change.is-short { background: rgba(255, 59, 48, .1); }
    #vtPagoDigital { text-align: center; }
    #vtPagoDigital p { margin: 8px 0 0; color: var(--hp-muted); font-size: 13.5px; }
    .vt-qr { max-width: 170px; border-radius: 12px; }
    .vt-form-error { margin: 12px 0 0; padding: 9px 12px; border-radius: 10px; background: rgba(255, 59, 48, .12); color: #d70015; font-size: 13.5px; font-weight: 500; }
    html[data-hp-theme="dark"] .vt-form-error { color: #ff6961; }
    .vt-delete__name { margin: 0; color: var(--hp-ink); font-size: 15px; font-weight: 600; }
    .vt-delete__note { margin: 2px 0 14px; color: var(--hp-muted); font-size: 13.5px; }

    @media (max-width: 1199.98px) {
        .vt-col-client, .vt-col-method { display: none; }
        .vt-only-phone { display: block !important; }
    }
    @media (max-width: 767.98px) {
        .vt-head__title { font-size: 26px; }
        .vt-head__actions { flex-basis: 100%; }
        body.hp-app-shell .hp-main .vt-head__actions .vt-btn { flex: 1; }
        .vt-presets { justify-self: stretch; }
        .vt-preset { flex: 1; text-align: center; }
        .vt-search { flex-basis: 100%; }
        body.hp-app-shell .hp-main .vt-control { flex: 1 1 calc(50% - 4px); width: 0; max-width: none; }
        .vt-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .vt-stat { padding: 12px; column-gap: 9px; }
        .vt-stat strong { font-size: 17px; }
        .vt-stat .vt-sq { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
        /* En el celular cada venta es una tarjeta: seis columnas no caben */
        .vt-table thead { display: none; }
        .vt-table, .vt-table tbody { display: block; }
        .vt-table tr { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 2px 10px; padding: 12px 14px; border-bottom: 1px solid var(--hp-border); }
        .vt-table tbody tr:last-child { border-bottom: 0; }
        .vt-table td { display: block; padding: 0; border: 0; }
        .vt-table td.vt-col-client, .vt-table td.vt-col-method { display: none; }
        .vt-table tr.is-pending td:first-child { box-shadow: none; }
        .vt-table tr.is-pending { box-shadow: inset 3px 0 0 var(--ios-orange, #ff9500); }
        .vt-col-sale small { display: inline !important; margin-left: 6px; }
        .vt-col-products { grid-column: 1 / -1; grid-row: 2; }
        .vt-table .vt-num { grid-column: 2; grid-row: 1; }
        .vt-table td:nth-child(5) { grid-column: 1; grid-row: 3; align-self: center; margin-top: 6px; }
        .vt-col-actions { grid-column: 2; grid-row: 3; width: auto; margin-top: 6px; }
    }
</style>
@endpush

@push('js')
<script src="{{ asset('js/espera-yape.js') }}?v={{ filemtime(public_path('js/espera-yape.js')) }}"></script>
<script>
    (function () {
        const CSRF = @json(csrf_token());
        const $id = function (id) { return document.getElementById(id); };
        const dinero = function (n) { return 'S/ ' + Number(n).toFixed(2); };

        /* Filtros */
        const filtros = $id('vtFiltros');
        filtros.querySelectorAll('[data-auto]').forEach(function (campo) {
            campo.addEventListener('change', function () {
                const todo = filtros.querySelector('[name=rango]');
                if (todo && campo.type === 'date') todo.remove();
                filtros.requestSubmit();
            });
        });

        async function enviar(url, cuerpo) {
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify(cuerpo),
            });
            // La sesión vencida o un error del servidor no siempre responden en JSON
            const datos = await res.json().catch(function () { return {}; });
            if (res.status === 419) throw new Error('La sesión expiró. Recarga la página.');
            if (!res.ok || datos.success === false) {
                const error = new Error(datos.error || datos.message || 'No se pudo completar la operación.');
                error.yapeNoDisponible = !!datos.yape_no_disponible;
                throw error;
            }
            return datos;
        }

        function mostrarError(el, texto) {
            el.textContent = texto || '';
            el.hidden = !texto;
        }

        /* Ticket */
        document.addEventListener('click', function (event) {
            const boton = event.target.closest('[data-vt-ticket]');
            if (!boton) return;
            $id('vtTicketFrame').src = boton.dataset.vtTicket;
            jQuery('#vtTicket').modal('show');
        });
        jQuery('#vtTicket').on('hidden.bs.modal', function () { $id('vtTicketFrame').removeAttribute('src'); });

        /* Cobro */
        const formCobro = $id('vtCobroForm');
        if (formCobro) {
            const recibido = $id('vtRecibido');
            const errorCobro = $id('vtCobroError');
            const enviarCobro = $id('vtCobroEnviar');
            let venta = null;

            const metodo = function () { return formCobro.querySelector('[name=vt_metodo]:checked').value; };

            function pintarVuelto() {
                const dif = (parseFloat(recibido.value) || 0) - venta.total;
                $id('vtVuelto').textContent = dinero(Math.max(0, dif));
                $id('vtVuelto').parentElement.classList.toggle('is-short', recibido.value !== '' && dif < 0);
            }

            function pintarMetodo() {
                const efectivo = metodo() === 'efectivo';
                $id('vtPagoEfectivo').hidden = !efectivo;
                $id('vtPagoDigital').hidden = efectivo;
                const qr = $id('vtQr');
                if (qr) qr.hidden = metodo() !== 'yape';
                $id('vtDigitalTexto').textContent = metodo() === 'yape'
                    ? 'Al confirmar, el sistema espera el Yape de este monto y cobra solo cuando llegue.'
                    : 'Confirma cuando veas el pago en Plin.';
            }

            function rapidos(total) {
                const caja = $id('vtRapidos');
                caja.textContent = '';
                const montos = [total];
                [5, 10, 20, 50, 100, 200].forEach(function (billete) {
                    const m = Math.ceil(total / billete) * billete;
                    if (m > total && montos.indexOf(m) === -1 && montos.length < 4) montos.push(m);
                });
                montos.forEach(function (m, i) {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = i === 0 ? 'Exacto' : dinero(m);
                    b.addEventListener('click', function () {
                        recibido.value = m.toFixed(2);
                        pintarVuelto();
                    });
                    caja.appendChild(b);
                });
            }

            document.addEventListener('click', function (event) {
                const boton = event.target.closest('[data-vt-cobrar]');
                if (!boton) return;
                venta = JSON.parse(boton.dataset.vtCobrar);
                $id('vtCobroTitulo').textContent = 'Cobrar venta #' + venta.id;
                $id('vtCobroCliente').textContent = venta.cliente;
                $id('vtCobroTotal').textContent = dinero(venta.total);
                const lista = $id('vtCobroProductos');
                lista.textContent = '';
                venta.productos.forEach(function (texto) {
                    const li = document.createElement('li');
                    li.textContent = texto;
                    lista.appendChild(li);
                });
                formCobro.querySelector('[value=efectivo]').checked = true;
                recibido.value = '';
                mostrarError(errorCobro, '');
                rapidos(venta.total);
                pintarMetodo();
                pintarVuelto();
                jQuery('#vtCobro').modal('show');
            });

            formCobro.addEventListener('change', function (event) {
                if (event.target.name === 'vt_metodo') {
                    mostrarError(errorCobro, '');
                    pintarMetodo();
                }
            });
            recibido.addEventListener('input', pintarVuelto);

            formCobro.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (enviarCobro.disabled) return;
                const esEfectivo = metodo() === 'efectivo';
                const monto = esEfectivo ? (parseFloat(recibido.value) || 0) : venta.total;
                if (esEfectivo && monto < venta.total) {
                    mostrarError(errorCobro, 'El monto recibido no cubre el total.');
                    recibido.focus();
                    return;
                }
                // Yape: se espera a que el pago llegue al celular de caja y se cobra solo
                if (metodo() === 'yape' && window.EsperaYape) {
                    const cobrarYape = async function (yapeId) {
                        const cuerpo = { monto_pagado: venta.total, metodo_pago: 'yape' };
                        if (yapeId) cuerpo.yape_id = yapeId;
                        const datos = await enviar(venta.url, cuerpo);
                        jQuery('#vtCobro').modal('hide');
                        await Swal.fire({ icon: 'success', title: 'Pago registrado', text: datos.message });
                        location.reload();
                    };
                    EsperaYape.iniciar({
                        monto: venta.total,
                        url: '{{ route('yapes.esperar') }}',
                        alCobrar: function (yape) { return cobrarYape(yape.id); },
                        alCobrarSinYape: function () { return cobrarYape(null); },
                    });
                    return;
                }
                enviarCobro.disabled = true;
                try {
                    const datos = await enviar(venta.url, { monto_pagado: monto, metodo_pago: metodo() });
                    jQuery('#vtCobro').modal('hide');
                    await Swal.fire({ icon: 'success', title: 'Pago registrado', text: datos.message });
                    location.reload();
                } catch (error) {
                    mostrarError(errorCobro, error.message);
                    enviarCobro.disabled = false;
                }
            });
        }

        /* Eliminar */
        const formEliminar = $id('vtEliminarForm');
        if (formEliminar) {
            const errorEliminar = $id('vtEliminarError');
            const enviarEliminar = $id('vtEliminarEnviar');
            let url = null;

            document.addEventListener('click', function (event) {
                const boton = event.target.closest('[data-vt-eliminar]');
                if (!boton) return;
                url = boton.dataset.vtEliminar;
                $id('vtEliminarNombre').textContent = boton.dataset.vtNombre;
                $id('vtCodigo').value = '';
                mostrarError(errorEliminar, '');
                jQuery('#vtEliminar').modal('show');
            });

            formEliminar.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (enviarEliminar.disabled) return;
                enviarEliminar.disabled = true;
                try {
                    const datos = await enviar(url, { codigo_admin: $id('vtCodigo').value });
                    jQuery('#vtEliminar').modal('hide');
                    await Swal.fire({ icon: 'success', title: 'Venta eliminada', text: datos.success });
                    location.reload();
                } catch (error) {
                    mostrarError(errorEliminar, error.message);
                    enviarEliminar.disabled = false;
                }
            });
        }
    })();
</script>
@endpush

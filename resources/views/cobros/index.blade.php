@extends('layouts.admin')

@section('title', 'Cobros')

@section('content')
@php
    $hoy = now('America/Lima');
    $dinero = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $cantidad = (int) $resumen->cantidad;
    $promedio = $cantidad > 0 ? (float) $resumen->total / $cantidad : 0;
    $sinFiltros = array_diff_key($consulta, array_flip(['desde', 'hasta', 'rango']));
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
    $maxMetodo = max(1, (int) $porMetodo->max('cantidad'));
    $maxPelicula = max(0.01, (float) $topPeliculas->max('total'));
    $tonoMetodo = ['efectivo' => 'green', 'yape' => 'purple', 'cumple' => 'pink'];
    $hayOtrosFiltros = $filtros['metodo'] || $filtros['responsable'] || $filtros['buscar'];
    $claveMetodo = function (?string $metodo) {
        $metodo = strtolower(trim((string) $metodo));

        return match (true) {
            in_array($metodo, ['efectivo', 'cash'], true) => ['efectivo', 'Efectivo'],
            in_array($metodo, ['yape', 'plin', 'yape/plin', 'yape / plin'], true) => ['yape', ucfirst($metodo)],
            $metodo === 'cumple' => ['cumple', 'Cortesía'],
            default => ['otros', $metodo !== '' ? ucfirst($metodo) : 'Sin método'],
        };
    };
@endphp

<div class="cb">
    <header class="cb-head">
        <div>
            <span class="cb-head__eyebrow"><i class="bi bi-cash-coin"></i> Caja</span>
            <h1 class="cb-head__title">Cobros</h1>
            <p class="cb-head__sub">Pagos recibidos por servicios: cuánto, de quién, con qué método y quién los registró.</p>
        </div>
        <div class="cb-head__actions">
            <a href="{{ route('cobros.excel', $consulta) }}" class="cb-btn cb-btn--green"><i class="fas fa-file-excel"></i> Excel</a>
            <a href="{{ route('cobros.export-pdf', $consulta) }}" target="_blank" rel="noopener" class="cb-btn cb-btn--red"><i class="fas fa-file-pdf"></i> PDF</a>
        </div>
    </header>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('cobros.index') }}" class="cb-card cb-filters" id="cbFiltros">
        <nav class="cb-presets" aria-label="Periodo">
            @foreach ($presets as $nombre => $preset)
                <a href="{{ route('cobros.index', array_merge($sinFiltros, $preset)) }}" class="cb-preset {{ $presetActivo($preset) ? 'is-active' : '' }}" @if ($presetActivo($preset)) aria-current="true" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>
        <div class="cb-filters__row">
            <label class="cb-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="Buscar cliente o película" autocomplete="off" aria-label="Buscar cliente o película">
            </label>
            <input type="date" name="desde" value="{{ $filtros['desde']?->toDateString() }}" max="{{ $hoy->toDateString() }}" class="cb-control" aria-label="Desde" data-auto>
            <input type="date" name="hasta" value="{{ $filtros['hasta']?->toDateString() }}" max="{{ $hoy->toDateString() }}" class="cb-control" aria-label="Hasta" data-auto>
            <select name="metodo" class="cb-control" aria-label="Método de pago" data-auto>
                <option value="">Todos los métodos</option>
                @foreach ($metodos as $clave => $nombre)
                    <option value="{{ $clave }}" @selected($filtros['metodo'] === $clave)>{{ $nombre }}</option>
                @endforeach
                <option value="otros" @selected($filtros['metodo'] === 'otros')>Otros</option>
            </select>
            <select name="responsable" class="cb-control" aria-label="Responsable" data-auto>
                <option value="">Todos los responsables</option>
                @foreach ($responsables as $usuario)
                    <option value="{{ $usuario->id }}" @selected($filtros['responsable'] === $usuario->id)>{{ $usuario->name }} · {{ $usuario->email }}</option>
                @endforeach
            </select>
            @if ($filtros['todo'])
                <input type="hidden" name="rango" value="todo">
            @endif
            @if ($hayOtrosFiltros)
                <a href="{{ route('cobros.index', array_filter(['desde' => $filtros['desde']?->toDateString(), 'hasta' => $filtros['hasta']?->toDateString(), 'rango' => $filtros['todo'] ? 'todo' : null])) }}" class="cb-clear">Quitar filtros</a>
            @endif
        </div>
    </form>

    {{-- Resumen --}}
    <section class="cb-stats" aria-label="Resumen">
        <div class="cb-stat">
            <span class="cb-sq cb-sq--green"><i class="bi bi-cash-stack"></i></span>
            <strong>{{ $dinero($resumen->total) }}</strong>
            <small>Total cobrado</small>
        </div>
        <div class="cb-stat">
            <span class="cb-sq cb-sq--blue"><i class="bi bi-receipt"></i></span>
            <strong>{{ number_format($cantidad) }}</strong>
            <small>{{ $cantidad === 1 ? 'Cobro' : 'Cobros' }}</small>
        </div>
        <div class="cb-stat">
            <span class="cb-sq cb-sq--purple"><i class="bi bi-calculator-fill"></i></span>
            <strong>{{ $dinero($promedio) }}</strong>
            <small>Promedio por cobro</small>
        </div>
        <div class="cb-stat">
            <span class="cb-sq cb-sq--orange"><i class="bi bi-arrow-return-left"></i></span>
            <strong>{{ $dinero($resumen->vuelto) }}</strong>
            <small>Vuelto entregado</small>
        </div>
    </section>

    @if ($cantidad > 0)
        {{-- Distribución: una sola medida por gráfico, con el valor siempre escrito --}}
        <div class="cb-charts">
            <section class="cb-card">
                <header class="cb-card__head"><h2>Por método de pago</h2></header>
                <ul class="cb-bars">
                    @foreach ($porMetodo as $fila)
                        <li title="{{ $fila->nombre }}: {{ $fila->cantidad }} {{ $fila->cantidad === 1 ? 'cobro' : 'cobros' }}, {{ $dinero($fila->total) }}">
                            <span class="cb-bars__name">{{ $fila->nombre }}</span>
                            <span class="cb-bars__track"><i style="width: {{ max(2, round($fila->cantidad * 100 / $maxMetodo)) }}%"></i></span>
                            <span class="cb-bars__value">{{ $fila->cantidad }} <small>{{ $dinero($fila->total) }}</small></span>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="cb-card">
                <header class="cb-card__head"><h2>Películas con más ingresos</h2></header>
                <ul class="cb-bars">
                    @foreach ($topPeliculas as $fila)
                        <li title="{{ $fila->titulo ?: 'Sin película' }}: {{ $dinero($fila->total) }}, {{ $fila->cantidad }} {{ (int) $fila->cantidad === 1 ? 'cobro' : 'cobros' }}">
                            <span class="cb-bars__name">{{ $fila->titulo ?: 'Sin película' }}</span>
                            <span class="cb-bars__track"><i style="width: {{ max(2, round((float) $fila->total * 100 / $maxPelicula)) }}%"></i></span>
                            <span class="cb-bars__value">{{ $dinero($fila->total) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endif

    {{-- Lista --}}
    <section class="cb-card cb-list">
        @if ($cobros->isEmpty())
            <div class="cb-empty">
                <span class="cb-sq cb-sq--gray"><i class="bi bi-receipt"></i></span>
                <h2>Sin cobros en este periodo</h2>
                <p>Prueba con otro rango de fechas o quita los filtros.</p>
                <a href="{{ route('cobros.index', ['rango' => 'todo']) }}" class="cb-btn cb-btn--tinted">Ver todos los cobros</a>
            </div>
        @else
            <div class="cb-table-wrap">
                <table class="cb-table">
                    <thead>
                        <tr>
                            <th class="cb-col-date">Fecha</th>
                            <th>Servicio</th>
                            <th class="cb-col-method">Método</th>
                            <th class="cb-col-user">Responsable</th>
                            <th class="cb-col-change cb-num">Vuelto</th>
                            <th class="cb-num">Cobrado</th>
                            @can('services.view')<th class="cb-col-go"><span class="sr-only">Abrir</span></th>@endcan
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cobros as $cobro)
                            @php
                                $alquiler = $cobro->alquiler;
                                [$tono, $metodoTexto] = $claveMetodo($alquiler?->metodo_pago);
                                $neto = max(0, (float) $cobro->monto - (float) $cobro->vuelto);
                                $fechaCobro = $cobro->fecha_cobro?->copy()->timezone('America/Lima');
                            @endphp
                            <tr>
                                <td class="cb-col-date">
                                    @if ($fechaCobro)
                                        <strong>{{ $fechaCobro->format('d/m/Y') }}</strong>
                                        <small>{{ $fechaCobro->format('h:i A') }}</small>
                                    @else
                                        <small>Sin fecha</small>
                                    @endif
                                </td>
                                <td class="cb-col-main">
                                    <strong>{{ $alquiler?->pelicula?->titulo ?? 'Sin película' }}</strong>
                                    <small>{{ $alquiler?->cliente ?: 'Cliente no registrado' }}{{ $alquiler?->sala ? ' · ' . $alquiler->sala->nombre : '' }}</small>
                                    <small class="cb-only-phone">{{ $fechaCobro?->format('d/m/Y h:i A') }} · {{ $metodoTexto }}</small>
                                </td>
                                <td class="cb-col-method"><span class="cb-pill cb-pill--{{ $tonoMetodo[$tono] ?? 'gray' }}">{{ $metodoTexto }}</span></td>
                                <td class="cb-col-user">{{ $cobro->registradoPor?->name ?? 'Sin registrar' }}</td>
                                <td class="cb-col-change cb-num">{{ (float) $cobro->vuelto > 0 ? $dinero($cobro->vuelto) : '—' }}</td>
                                <td class="cb-num"><strong>{{ $dinero($neto) }}</strong></td>
                                @can('services.view')
                                    <td class="cb-col-go">
                                        @if ($alquiler)
                                            <a href="{{ route('alquileres.show', $alquiler->id) }}" aria-label="Ver el servicio #{{ $alquiler->id }}" title="Ver el servicio #{{ $alquiler->id }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                                        @endif
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($cobros->hasPages())
                <div class="cb-pages">{{ $cobros->links('pagination::bootstrap-4') }}</div>
            @endif
        @endif
    </section>
</div>
@stop

@push('css')
<style>
    .cb { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }
    .cb-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .cb-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .cb-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .cb-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }
    .cb-head__actions { display: flex; gap: 8px; }

    body.hp-app-shell .hp-main .cb-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; }
    body.hp-app-shell .hp-main .cb-btn--green { background: rgba(52, 199, 89, .14) !important; color: #248a3d !important; }
    body.hp-app-shell .hp-main .cb-btn--red { background: rgba(255, 59, 48, .12) !important; color: #d70015 !important; }
    body.hp-app-shell .hp-main .cb-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .cb-btn--green { color: #30d158 !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .cb-btn--red { color: #ff6961 !important; }

    .cb-card { border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }

    /* Filtros */
    .cb-filters { display: grid; gap: 12px; margin-bottom: 14px; padding: 14px; }
    .cb-presets { display: inline-flex; justify-self: start; max-width: 100%; padding: 2px; border-radius: 10px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .cb-preset { padding: 5px 14px; border-radius: 8px; color: var(--hp-ink) !important; font-size: 13.5px; font-weight: 500; text-decoration: none !important; white-space: nowrap; }
    .cb-preset.is-active { background: var(--hp-surface); font-weight: 600; box-shadow: 0 1px 3px rgba(0, 0, 0, .14); }
    html[data-hp-theme="dark"] .cb-preset.is-active { background: rgba(120, 120, 128, .4); }
    .cb-filters__row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .cb-search { display: flex; align-items: center; gap: 8px; flex: 1 1 220px; height: 40px; margin: 0; padding: 0 12px; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    body.hp-app-shell .hp-main .cb-search input { flex: 1; min-width: 0; height: 100%; padding: 0; border: 0 !important; outline: 0; background: transparent !important; color: var(--hp-ink); font-size: 14px; box-shadow: none !important; }
    body.hp-app-shell .hp-main .cb-control { width: auto; max-width: 240px; height: 40px; padding: 0 12px; border: 0; border-radius: 12px; background-color: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; box-shadow: none; }
    body.hp-app-shell .hp-main .cb-control:focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    .cb-clear { color: var(--hp-primary) !important; font-size: 13.5px; font-weight: 600; white-space: nowrap; }

    /* Resumen */
    .cb-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .cb-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); column-gap: 12px; align-items: center; padding: 14px 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cb-stat .cb-sq { grid-row: span 2; }
    .cb-stat strong { color: var(--hp-ink); font-size: 22px; font-weight: 700; line-height: 1.15; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .cb-stat small { color: var(--hp-muted); font-size: 12.5px; }
    .cb-sq { flex: none; display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; color: #fff; font-size: 15px; }
    .cb-sq--green { background: var(--ios-green, #34c759); }
    .cb-sq--blue { background: var(--ios-blue, #007aff); }
    .cb-sq--purple { background: var(--ios-purple, #af52de); }
    .cb-sq--orange { background: var(--ios-orange, #ff9500); }
    .cb-sq--gray { background: #8e8e93; }

    /* Barras */
    .cb-charts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 14px; align-items: start; }
    .cb-card__head { padding: 14px 18px 4px; }
    .cb-card__head h2 { margin: 0; color: var(--hp-ink); font-size: 15.5px; font-weight: 650; }
    .cb-bars { margin: 0; padding: 6px 18px 14px; list-style: none; }
    .cb-bars li { display: grid; grid-template-columns: minmax(0, 210px) minmax(0, 1fr) auto; align-items: center; gap: 12px; min-height: 34px; }
    .cb-bars__name { overflow: hidden; color: var(--hp-ink); font-size: 13.5px; white-space: nowrap; text-overflow: ellipsis; }
    .cb-bars__track { display: block; height: 8px; }
    .cb-bars__track i { display: block; height: 100%; border-radius: 0 4px 4px 0; background: var(--hp-primary); }
    .cb-bars li:hover .cb-bars__track i { filter: brightness(1.12); }
    .cb-bars__value { color: var(--hp-ink); font-size: 13px; font-weight: 600; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .cb-bars__value small { margin-left: 6px; color: var(--hp-muted); font-size: 12.5px; font-weight: 400; }

    /* Lista */
    .cb-list { overflow: hidden; }
    .cb-table-wrap { overflow-x: auto; }
    .cb-table { width: 100%; border-collapse: collapse; }
    .cb-table th { padding: 11px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12.5px; font-weight: 600; text-align: left; white-space: nowrap; }
    .cb-table td { padding: 10px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 14px; vertical-align: middle; }
    .cb-table tbody tr:last-child td { border-bottom: 0; }
    .cb-table tbody tr:hover td { background: rgba(var(--hp-primary-rgb), .05); }
    .cb-table td strong { display: block; font-weight: 600; }
    .cb-table td small { display: block; color: var(--hp-muted); font-size: 12.5px; }
    .cb-table .cb-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .cb-col-date { white-space: nowrap; }
    .cb-col-user { color: var(--hp-muted) !important; font-size: 13.5px !important; }
    .cb-col-go { width: 34px; padding-left: 0 !important; }
    .cb-col-go a { display: grid; place-items: center; width: 28px; height: 28px; border-radius: 50%; color: var(--hp-muted) !important; text-decoration: none !important; }
    .cb-col-go a:hover { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary) !important; }
    .cb-only-phone { display: none !important; }

    .cb-pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    .cb-pill--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .cb-pill--purple { background: rgba(175, 82, 222, .13); color: #8944ab; }
    .cb-pill--pink { background: rgba(255, 45, 85, .12); color: #d30f45; }
    .cb-pill--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .cb-pill--green { color: #30d158; }
    html[data-hp-theme="dark"] .cb-pill--purple { color: #da8fff; }
    html[data-hp-theme="dark"] .cb-pill--pink { color: #ff6482; }

    .cb-pages { display: flex; justify-content: center; padding: 12px; border-top: 1px solid var(--hp-border); }
    .cb-pages .pagination { margin: 0; flex-wrap: wrap; justify-content: center; }

    .cb-empty { display: grid; justify-items: center; gap: 6px; padding: 44px 20px; text-align: center; }
    .cb-empty h2 { margin: 6px 0 0; color: var(--hp-ink); font-size: 17px; font-weight: 650; }
    .cb-empty p { margin: 0 0 8px; color: var(--hp-muted); font-size: 14px; }

    @media (max-width: 1099.98px) {
        .cb-charts { grid-template-columns: minmax(0, 1fr); }
        .cb-col-user, .cb-col-change { display: none; }
    }
    @media (max-width: 767.98px) {
        .cb-head__title { font-size: 26px; }
        .cb-head__actions, body.hp-app-shell .hp-main .cb-head__actions .cb-btn { flex: 1; }
        .cb-head__actions { flex-basis: 100%; }
        .cb-presets { justify-self: stretch; }
        .cb-preset { flex: 1; text-align: center; }
        .cb-search { flex-basis: 100%; }
        body.hp-app-shell .hp-main .cb-control { flex: 1 1 calc(50% - 4px); width: 0; max-width: none; }
        .cb-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .cb-stat { padding: 12px; column-gap: 9px; }
        .cb-stat strong { font-size: 17px; }
        .cb-stat .cb-sq { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
        /* El nombre va encima de la barra: en una columna estrecha los títulos no se leerían */
        .cb-bars li { grid-template-columns: minmax(0, 1fr) auto; gap: 2px 10px; padding: 5px 0; }
        .cb-bars__track { grid-column: 1 / -1; grid-row: 2; }
        .cb-col-date, .cb-col-method { display: none; }
        .cb-only-phone { display: block !important; }
        .cb-table td, .cb-table th { padding-left: 12px; padding-right: 8px; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const form = document.getElementById('cbFiltros');
        form.querySelectorAll('[data-auto]').forEach(function (campo) {
            campo.addEventListener('change', function () {
                // Elegir una fecha sustituye al atajo "Todo"
                const todo = form.querySelector('[name=rango]');
                if (todo && campo.type === 'date') todo.remove();
                form.requestSubmit();
            });
        });
    })();
</script>
@endpush

@extends('layouts.admin')

@section('title', 'Kardex de inventario')

@section('content')
@php
    $hoy = now('America/Lima');
    $q = request()->except('page');
    $periodos = [
        'hoy' => ['Hoy', $hoy->toDateString()],
        '7d' => ['7 días', $hoy->copy()->subDays(6)->toDateString()],
        '30d' => ['30 días', $hoy->copy()->subDays(29)->toDateString()],
        'mes' => ['Este mes', $hoy->copy()->startOfMonth()->toDateString()],
    ];
    $periodoActivo = collect($periodos)->search(fn ($p) => $filters['fechaDesde'] === $p[1] && in_array($filters['fechaHasta'], [null, '', $hoy->toDateString()], true));
    $tipos = ['' => 'Todos', 'entrada' => 'Entradas', 'salida' => 'Salidas', 'ajuste' => 'Ajustes'];
    $hayFiltros = $filters['productoId'] || $filters['responsableId'] || $filters['tipo'] || $filters['fechaDesde'] || $filters['fechaHasta'];
@endphp

<div class="kx">
    {{-- Cabecera --}}
    <header class="kx-head">
        <div>
            <span class="kx-head__eyebrow">Inventario</span>
            <h1 class="kx-head__title">Kardex</h1>
            <p class="kx-head__sub">Cada entrada, salida y ajuste de stock con su responsable.</p>
        </div>
        <div class="kx-head__actions">
            <a href="{{ route('inventario.kardex.pdf', request()->query()) }}" target="_blank" class="kx-btn kx-btn--red"><i class="fas fa-file-pdf"></i> PDF</a>
            <a href="{{ route('inventario.kardex.excel', request()->query()) }}" class="kx-btn kx-btn--green"><i class="fas fa-file-excel"></i> Excel</a>
            <a href="{{ route('productos.index') }}" class="kx-btn kx-btn--gray"><i class="fas fa-chevron-left"></i> Productos</a>
        </div>
    </header>

    @if (session('success'))
        <div class="kx-toast kx-toast--ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="kx-toast kx-toast--err"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif

    {{-- Ficha del producto seleccionado --}}
    @if ($productoSeleccionado && $fichaProducto)
        @php
            $serie = $fichaProducto['serie'];
            // Gráfico escalonado del stock después de cada movimiento (SVG simple, sin librerías)
            $puntos = '';
            if ($serie->count() > 0) {
                $w = 560; $h = 120; $pad = 6;
                // Escala según el rango real del stock para que los cambios se noten
                $max = max($serie->max('stock'), 1);
                $min = $serie->min('stock');
                $rango = max($max - $min, 1);
                $min = max(0, $min - $rango * 0.25);
                $rango = max($max - $min, 1);
                $n = max($serie->count() - 1, 1);
                $x = fn ($i) => round($pad + ($w - 2 * $pad) * $i / $n, 1);
                $y = fn ($v) => round($h - $pad - ($h - 2 * $pad) * ($v - $min) / $rango, 1);
                $prevY = null;
                foreach ($serie as $i => $p) {
                    $px = $serie->count() === 1 ? $w - $pad : $x($i);
                    if ($prevY !== null) { $puntos .= " {$px},{$prevY}"; }
                    $prevY = $y($p['stock']);
                    $puntos .= ($puntos === '' ? '' : ' ') . "{$px},{$prevY}";
                }
                $areaPuntos = $pad . ',' . ($h - $pad) . ' ' . ($serie->count() === 1 ? ($w - $pad) . ',' . ($h - $pad) . ' ' : '') . $puntos . ' ' . ($w - $pad) . ',' . ($h - $pad);
            }
        @endphp
        <section class="kx-card kx-product">
            <div class="kx-product__main">
                <div class="kx-product__img">
                    @if ($productoSeleccionado->imagen)
                        <img src="{{ asset('storage/' . ltrim($productoSeleccionado->imagen, '/')) }}" alt="" onerror="this.remove()">
                    @endif
                    <i class="fas fa-box-open"></i>
                </div>
                <div class="kx-product__info">
                    <span class="kx-product__cat">{{ $productoSeleccionado->categoria->nombre ?? 'Sin categoría' }} · #{{ $productoSeleccionado->id }}</span>
                    <h2>{{ $productoSeleccionado->nombre }}</h2>
                    <div class="kx-product__facts">
                        <div><small>Stock actual</small><strong>{{ $productoSeleccionado->stock }}</strong></div>
                        <div><small>Precio</small><strong>S/ {{ number_format($productoSeleccionado->precio, 2) }}</strong></div>
                        <div><small>Valor en stock</small><strong>S/ {{ number_format($fichaProducto['valor'], 2) }}</strong></div>
                        <div><small>Entró / salió</small><strong><span class="kx-pos">+{{ $fichaProducto['entradas'] }}</span> / <span class="kx-neg">−{{ $fichaProducto['salidas'] }}</span></strong></div>
                    </div>

                    @if ($fichaProducto['stock_kardex'] === null)
                        <div class="kx-check kx-check--info"><span class="kx-sq kx-sq--gray"><i class="fas fa-info"></i></span> Este producto aún no tiene movimientos registrados.</div>
                    @elseif ($fichaProducto['cuadra'])
                        <div class="kx-check kx-check--ok"><span class="kx-sq kx-sq--green"><i class="fas fa-check"></i></span> El kardex cuadra: el último movimiento deja {{ $fichaProducto['stock_kardex'] }} unidades, igual que el stock actual.</div>
                    @else
                        <div class="kx-check kx-check--err">
                            <span class="kx-sq kx-sq--red"><i class="fas fa-exclamation"></i></span>
                            <span>
                                <strong>No cuadra:</strong> el kardex termina en {{ $fichaProducto['stock_kardex'] }} pero el stock actual es {{ $productoSeleccionado->stock }}
                                ({{ $fichaProducto['diferencia'] > 0 ? '+' : '' }}{{ $fichaProducto['diferencia'] }}). Hubo un cambio de stock sin movimiento registrado.
                                Cuenta el stock real y haz un <strong>Reconteo</strong> en Productos → Ajustar stock (aunque el número coincida con el actual, quedará registrada la regularización).
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            @if ($serie->count() > 1)
                <div class="kx-product__chart">
                    <div class="kx-product__chart-head">
                        <small>Evolución del stock</small>
                        <span>{{ $serie->first()['fecha'] }} → {{ $fichaProducto['ultimo']?->format('d/m/Y') }}</span>
                    </div>
                    <svg viewBox="0 0 560 120" preserveAspectRatio="none" role="img" aria-label="Stock de {{ $productoSeleccionado->nombre }} a lo largo del tiempo">
                        <polygon points="{{ $areaPuntos }}" class="kx-area"></polygon>
                        <polyline points="{{ $puntos }}" class="kx-line"></polyline>
                    </svg>
                    <div class="kx-product__chart-foot">
                        <span>Mín. {{ $serie->min('stock') }} · Máx. {{ $serie->max('stock') }}</span>
                        <span>{{ $serie->count() }} {{ $serie->count() === 1 ? 'movimiento' : 'movimientos' }}</span>
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- Resumen --}}
    <section class="kx-stats">
        <div class="kx-stat">
            <span class="kx-sq kx-sq--lg kx-sq--blue"><i class="fas fa-layer-group"></i></span>
            <span class="kx-stat__value">{{ number_format($resumen['movimientos']) }}</span>
            <span class="kx-stat__label">Movimientos</span>
            <span class="kx-stat__sub">{{ $resumen['productos'] }} {{ $resumen['productos'] === 1 ? 'producto' : 'productos' }}</span>
        </div>
        <div class="kx-stat">
            <span class="kx-sq kx-sq--lg kx-sq--green"><i class="fas fa-arrow-down"></i></span>
            <span class="kx-stat__value kx-pos">+{{ number_format($resumen['entradas']) }}</span>
            <span class="kx-stat__label">Unidades que entraron</span>
            <span class="kx-stat__sub">Compras, saldos y reposiciones</span>
        </div>
        <div class="kx-stat">
            <span class="kx-sq kx-sq--lg kx-sq--red"><i class="fas fa-arrow-up"></i></span>
            <span class="kx-stat__value kx-neg">−{{ number_format($resumen['salidas']) }}</span>
            <span class="kx-stat__label">Unidades que salieron</span>
            <span class="kx-stat__sub">Ventas y salidas manuales</span>
        </div>
        <div class="kx-stat">
            <span class="kx-sq kx-sq--lg kx-sq--orange"><i class="fas fa-sliders-h"></i></span>
            <span class="kx-stat__value">{{ number_format($resumen['ajustes']) }}</span>
            <span class="kx-stat__label">Ajustes</span>
            <span class="kx-stat__sub">Correcciones manuales</span>
        </div>
    </section>

    {{-- Productos cuyo kardex no coincide con el stock --}}
    @if (! $productoSeleccionado && $descuadrados->isNotEmpty())
        <section class="kx-card kx-alertas">
            <header class="kx-card__head">
                <span class="kx-sq kx-sq--red"><i class="fas fa-exclamation"></i></span>
                <div>
                    <h3>{{ $descuadrados->count() }} {{ $descuadrados->count() === 1 ? 'producto no cuadra' : 'productos no cuadran' }} con su kardex</h3>
                    <p>Su stock cambió sin un movimiento registrado. Cuenta el stock real y haz un Reconteo para regularizarlo.</p>
                </div>
            </header>
            <div class="kx-alertas__list">
                @foreach ($descuadrados->take(6) as $d)
                    @php $dif = (int) $d->stock - (int) $d->stock_kardex; @endphp
                    <a href="{{ route('inventario.kardex', ['producto_id' => $d->id]) }}" class="kx-alertas__item">
                        <div class="kx-alertas__name">
                            <strong>{{ $d->nombre }}</strong>
                            <small>Kardex {{ $d->stock_kardex }} · Real {{ $d->stock }}</small>
                        </div>
                        <span class="kx-pill {{ $dif > 0 ? 'kx-pill--green' : 'kx-pill--red' }}">{{ $dif > 0 ? '+' : '' }}{{ $dif }}</span>
                        <i class="fas fa-chevron-right kx-chev"></i>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Filtros --}}
    <section class="kx-card kx-filters">
        <div class="kx-quick">
            <div class="kx-seg" role="tablist" aria-label="Tipo de movimiento">
                @foreach ($tipos as $valor => $texto)
                    <a href="{{ route('inventario.kardex', array_merge($q, ['tipo' => $valor ?: null])) }}"
                       class="kx-seg__item {{ $filters['tipo'] === $valor ? 'is-active' : '' }}">{{ $texto }}</a>
                @endforeach
            </div>
            <div class="kx-chips">
                @foreach ($periodos as $clave => [$texto, $desde])
                    <a href="{{ route('inventario.kardex', array_merge($q, ['fecha_desde' => $desde, 'fecha_hasta' => $hoy->toDateString()])) }}"
                       class="kx-chip {{ $periodoActivo === $clave ? 'is-active' : '' }}">{{ $texto }}</a>
                @endforeach
                @if ($filters['fechaDesde'] || $filters['fechaHasta'])
                    <a href="{{ route('inventario.kardex', array_merge($q, ['fecha_desde' => null, 'fecha_hasta' => null])) }}" class="kx-chip">Todo</a>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('inventario.kardex') }}" class="kx-form">
            @if ($filters['tipo'])<input type="hidden" name="tipo" value="{{ $filters['tipo'] }}">@endif
            <label class="kx-field kx-field--wide">
                <span>Producto</span>
                <select name="producto_id">
                    <option value="">Todos los productos</option>
                    @foreach ($productos as $producto)
                        <option value="{{ $producto->id }}" @selected((int) $filters['productoId'] === (int) $producto->id)>{{ $producto->nombre }} · stock {{ $producto->stock }}</option>
                    @endforeach
                </select>
            </label>
            <label class="kx-field">
                <span>Responsable</span>
                <select name="responsable_id">
                    <option value="">Todos</option>
                    @foreach ($responsables as $responsable)
                        <option value="{{ $responsable->id }}" @selected((int) $filters['responsableId'] === (int) $responsable->id)>{{ $responsable->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="kx-field">
                <span>Desde</span>
                <input type="date" name="fecha_desde" value="{{ $filters['fechaDesde'] }}" max="{{ $hoy->toDateString() }}">
            </label>
            <label class="kx-field">
                <span>Hasta</span>
                <input type="date" name="fecha_hasta" value="{{ $filters['fechaHasta'] }}" max="{{ $hoy->toDateString() }}">
            </label>
            <label class="kx-field kx-field--narrow">
                <span>Ver</span>
                <select name="per_page">
                    @foreach ([15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" @selected((int) $filters['perPage'] === $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </label>
            <div class="kx-form__actions">
                <button type="submit" class="kx-btn kx-btn--primary"><i class="fas fa-search"></i> Filtrar</button>
                @if ($hayFiltros)
                    <a href="{{ route('inventario.kardex') }}" class="kx-btn kx-btn--gray" title="Quitar filtros"><i class="fas fa-times"></i> Limpiar</a>
                @endif
            </div>
        </form>
    </section>

    {{-- Historial --}}
    <section class="kx-card kx-history">
        <header class="kx-card__head">
            <span class="kx-sq kx-sq--indigo"><i class="fas fa-history"></i></span>
            <div>
                <h3>Historial de movimientos</h3>
                <p>
                    @if ($filters['fechaDesde'] || $filters['fechaHasta'])
                        Del {{ $filters['fechaDesde'] ? \Carbon\Carbon::parse($filters['fechaDesde'])->format('d/m/Y') : 'inicio' }}
                        al {{ $filters['fechaHasta'] ? \Carbon\Carbon::parse($filters['fechaHasta'])->format('d/m/Y') : 'hoy' }}
                    @else
                        Todo el historial, del más reciente al más antiguo.
                    @endif
                </p>
            </div>
        </header>

        <div class="kx-table-wrap">
            <table class="kx-table">
                <thead>
                    <tr>
                        <th>Movimiento</th>
                        @unless ($productoSeleccionado)<th>Producto</th>@endunless
                        <th class="text-right">Cantidad</th>
                        <th>Stock</th>
                        <th>Motivo</th>
                        <th>Responsable</th>
                        <th class="text-right">Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimientos as $mov)
                        @php
                            $esAjuste = in_array($mov->tipo, ['ajuste_manual', 'ajuste_edicion'], true);
                            $tono = $esAjuste ? 'orange' : ($mov->cantidad > 0 ? 'green' : ($mov->cantidad < 0 ? 'red' : 'gray'));
                            $icono = match (true) {
                                $mov->tipo === 'salida_venta' => 'fa-shopping-bag',
                                $esAjuste => 'fa-sliders-h',
                                in_array($mov->tipo, ['saldo_inicial', 'entrada_inicial'], true) => 'fa-flag',
                                $mov->cantidad > 0 => 'fa-arrow-down',
                                $mov->cantidad < 0 => 'fa-arrow-up',
                                default => 'fa-equals',
                            };
                            $responsable = $mov->responsable->name ?? 'Sistema';
                        @endphp
                        <tr>
                            <td>
                                <div class="kx-mov">
                                    <span class="kx-sq kx-sq--{{ $tono }}"><i class="fas {{ $icono }}"></i></span>
                                    <div>
                                        <strong>{{ $mov->tipo_legible }}</strong>
                                        <small>{{ ucfirst(str_replace('_', ' ', $mov->origen)) }}</small>
                                    </div>
                                </div>
                            </td>
                            @unless ($productoSeleccionado)
                                <td>
                                    @if ($mov->producto_id)
                                        <a href="{{ route('inventario.kardex', array_merge($q, ['producto_id' => $mov->producto_id])) }}" class="kx-prod" title="Ver kardex de este producto">{{ $mov->producto_nombre }}</a>
                                    @else
                                        <span class="kx-prod kx-prod--off">{{ $mov->producto_nombre }}</span>
                                        <small class="kx-muted d-block">Producto eliminado</small>
                                    @endif
                                </td>
                            @endunless
                            <td class="text-right">
                                <span class="kx-pill kx-pill--{{ $tono }}">{{ $mov->cantidad > 0 ? '+' : '' }}{{ $mov->cantidad }}</span>
                            </td>
                            <td>
                                <span class="kx-flow"><span>{{ $mov->stock_anterior }}</span><i class="fas fa-arrow-right"></i><strong>{{ $mov->stock_nuevo }}</strong></span>
                            </td>
                            <td class="kx-motivo">
                                <strong>{{ $mov->motivo ?: '—' }}</strong>
                                @if ($mov->detalle)<small title="{{ $mov->detalle }}">{{ $mov->detalle }}</small>@endif
                            </td>
                            <td>
                                <span class="kx-user">
                                    <span class="kx-avatar">{{ mb_strtoupper(mb_substr($responsable, 0, 1)) }}</span>
                                    {{ $responsable }}
                                </span>
                            </td>
                            <td class="text-right kx-date">
                                <strong>{{ $mov->created_at->format('d/m/Y') }}</strong>
                                <small>{{ $mov->created_at->format('h:i A') }}</small>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="kx-empty">
                                    <span class="kx-sq kx-sq--lg kx-sq--gray"><i class="fas fa-inbox"></i></span>
                                    <strong>No hay movimientos</strong>
                                    <p>{{ $hayFiltros ? 'Prueba con otros filtros o un rango de fechas más amplio.' : 'Aún no se registró ningún movimiento de stock.' }}</p>
                                    @if ($hayFiltros)<a href="{{ route('inventario.kardex') }}" class="kx-btn kx-btn--tinted">Quitar filtros</a>@endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movimientos->total() > 0)
            <footer class="kx-foot">
                <span>Mostrando <strong>{{ $movimientos->firstItem() }}–{{ $movimientos->lastItem() }}</strong> de <strong>{{ $movimientos->total() }}</strong></span>
                {{ $movimientos->onEachSide(1)->links('pagination::bootstrap-4') }}
            </footer>
        @endif
    </section>
</div>
@stop

@section('css')
<style>
    .kx { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }

    /* Cabecera */
    .kx-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
    .kx-head__eyebrow { color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .kx-head__title { margin: 0; color: var(--hp-ink); font-size: 32px; font-weight: 700; letter-spacing: -.03em; }
    .kx-head__sub { margin: 2px 0 0; color: var(--hp-muted); font-size: 14px; }
    .kx-head__actions { display: flex; flex-wrap: wrap; gap: 8px; }

    /* Botones en píldora */
    body.hp-app-shell .hp-main .kx-btn { display: inline-flex; align-items: center; gap: 7px; height: 36px; padding: 0 15px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    body.hp-app-shell .hp-main .kx-btn--primary { background: var(--hp-primary); color: #fff; }
    body.hp-app-shell .hp-main .kx-btn--tinted { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); }
    body.hp-app-shell .hp-main .kx-btn--red { background: rgba(255, 59, 48, .12); color: var(--ios-red, #ff3b30); }
    body.hp-app-shell .hp-main .kx-btn--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    body.hp-app-shell .hp-main .kx-btn--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); }
    body.hp-app-shell .hp-main .kx-btn:hover { filter: brightness(.96); }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .kx-btn--green { color: #30d158; }

    .kx-toast { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; font-size: 14px; font-weight: 600; }
    .kx-toast--ok { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .kx-toast--err { background: rgba(255, 59, 48, .12); color: #d70015; }

    /* Iconos cuadrados de color */
    .kx-sq { width: 30px; height: 30px; flex: 0 0 auto; display: inline-grid; place-items: center; border-radius: 8px; color: #fff; font-size: 13px; }
    .kx-sq--lg { width: 36px; height: 36px; border-radius: 10px; font-size: 15px; }
    .kx-sq--blue { background: var(--ios-blue, #007aff); }
    .kx-sq--green { background: var(--ios-green, #34c759); }
    .kx-sq--red { background: var(--ios-red, #ff3b30); }
    .kx-sq--orange { background: var(--ios-orange, #ff9500); }
    .kx-sq--indigo { background: var(--ios-indigo, #5856d6); }
    .kx-sq--gray { background: #8e8e93; }

    .kx-pos { color: var(--ios-green, #34c759) !important; }
    .kx-neg { color: var(--ios-red, #ff3b30) !important; }
    .kx-muted { color: var(--hp-muted); font-size: 12px; }

    /* Tarjetas */
    .kx-card { margin-bottom: 16px; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .kx-card__head { display: flex; align-items: flex-start; gap: 12px; padding: 18px 20px 12px; }
    .kx-card__head h3 { margin: 0; color: var(--hp-ink); font-size: 17px; font-weight: 700; }
    .kx-card__head p { margin: 2px 0 0; color: var(--hp-muted); font-size: 13px; }

    /* Resumen */
    .kx-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .kx-stat { display: flex; flex-direction: column; padding: 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .kx-stat .kx-sq { margin-bottom: 12px; }
    .kx-stat__value { color: var(--hp-ink); font-size: 28px; font-weight: 700; line-height: 1.1; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .kx-stat__label { margin-top: 2px; color: var(--hp-ink); font-size: 14px; font-weight: 600; }
    .kx-stat__sub { color: var(--hp-muted); font-size: 12.5px; }

    /* Productos descuadrados */
    .kx-alertas__list { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 8px; padding: 0 20px 18px; }
    .kx-alertas__item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 14px; background: rgba(255, 59, 48, .07); text-decoration: none !important; }
    .kx-alertas__item:hover { background: rgba(255, 59, 48, .12); }
    .kx-alertas__name { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .kx-alertas__name strong { color: var(--hp-ink); font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .kx-alertas__name small { color: var(--hp-muted); font-size: 12px; }
    .kx-chev { color: #c7c7cc; font-size: 12px; }

    /* Filtros */
    .kx-filters { padding: 16px 20px; }
    .kx-quick { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
    .kx-seg { display: inline-flex; padding: 2px; border-radius: 10px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    body.hp-app-shell .hp-main .kx-seg__item { padding: 6px 16px; border-radius: 8px; color: var(--hp-ink); font-size: 13px; font-weight: 500; text-decoration: none; white-space: nowrap; }
    body.hp-app-shell .hp-main .kx-seg__item.is-active { background: var(--hp-surface); font-weight: 600; box-shadow: 0 1px 3px rgba(0, 0, 0, .12); }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .kx-seg__item.is-active { background: #636366; }
    .kx-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    body.hp-app-shell .hp-main .kx-chip { padding: 6px 13px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 13px; font-weight: 500; text-decoration: none; }
    body.hp-app-shell .hp-main .kx-chip.is-active { background: var(--hp-primary); color: #fff; }

    .kx-form { display: grid; grid-template-columns: minmax(0, 2fr) repeat(3, minmax(0, 1fr)) minmax(0, .6fr) auto; gap: 10px; align-items: end; }
    .kx-field { display: flex; flex-direction: column; gap: 5px; margin: 0; min-width: 0; }
    .kx-field > span { color: var(--hp-muted); font-size: 12.5px; font-weight: 500; padding-left: 4px; }
    body.hp-app-shell .hp-main .kx-field :is(select, input) { box-sizing: border-box; width: 100%; height: 40px !important; min-height: 0 !important; padding: 0 12px !important; border: 0 !important; border-radius: 10px !important; font-weight: 400 !important; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; outline: 0; }
    body.hp-app-shell .hp-main .kx-field :is(select, input):focus { box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    .kx-form__actions { display: flex; gap: 8px; }

    /* Historial */
    .kx-history { overflow: hidden; }
    .kx-table-wrap { overflow-x: auto; }
    .kx-table { width: 100%; border-collapse: collapse; }
    .kx-table th { padding: 8px 16px; border-bottom: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12px; font-weight: 500; white-space: nowrap; }
    .kx-table td { padding: 11px 16px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 14px; vertical-align: middle; }
    .kx-table tbody tr:last-child td { border-bottom: 0; }
    .kx-table tbody tr:hover td { background: rgba(var(--hp-primary-rgb), .04); }

    .kx-mov { display: flex; align-items: center; gap: 10px; min-width: 170px; }
    .kx-mov strong { display: block; font-size: 14px; font-weight: 600; white-space: nowrap; }
    .kx-mov small { color: var(--hp-muted); font-size: 12px; }
    body.hp-app-shell .hp-main .kx-prod { color: var(--hp-ink); font-weight: 600; text-decoration: none; }
    body.hp-app-shell .hp-main a.kx-prod:hover { color: var(--hp-primary); }
    .kx-prod--off { color: var(--hp-muted) !important; }

    .kx-pill { display: inline-block; min-width: 44px; padding: 3px 10px; border-radius: 999px; font-size: 13px; font-weight: 700; text-align: center; font-variant-numeric: tabular-nums; }
    .kx-pill--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .kx-pill--red { background: rgba(255, 59, 48, .12); color: #d70015; }
    .kx-pill--orange { background: rgba(255, 149, 0, .15); color: #c93400; }
    .kx-pill--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .kx-pill--green { color: #30d158; }
    html[data-hp-theme="dark"] .kx-pill--red { color: #ff453a; }
    html[data-hp-theme="dark"] .kx-pill--orange { color: #ff9f0a; }

    .kx-flow { display: inline-flex; align-items: center; gap: 7px; white-space: nowrap; font-variant-numeric: tabular-nums; color: var(--hp-muted); }
    .kx-flow i { font-size: 10px; color: #c7c7cc; }
    .kx-flow strong { color: var(--hp-ink); font-weight: 700; }
    .kx-motivo { max-width: 280px; }
    .kx-motivo strong { display: block; font-weight: 500; }
    .kx-motivo small { display: block; color: var(--hp-muted); font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .kx-user { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
    .kx-avatar { width: 26px; height: 26px; display: grid; place-items: center; border-radius: 50%; background: rgba(var(--hp-primary-rgb), .14); color: var(--hp-primary); font-size: 12px; font-weight: 700; }
    .kx-date strong { display: block; font-weight: 500; white-space: nowrap; }
    .kx-date small { color: var(--hp-muted); font-size: 12px; white-space: nowrap; }

    .kx-empty { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 40px 16px; text-align: center; }
    .kx-empty strong { color: var(--hp-ink); font-size: 16px; }
    .kx-empty p { margin: 0 0 6px; color: var(--hp-muted); font-size: 13px; }

    .kx-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 20px; border-top: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 13px; }
    .kx-foot strong { color: var(--hp-ink); }
    .kx-foot .pagination { margin: 0; }

    /* Ficha del producto seleccionado */
    .kx-product { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 20px; padding: 20px; }
    .kx-product__main { display: flex; gap: 16px; min-width: 0; }
    .kx-product__img { position: relative; flex: 0 0 76px; width: 76px; height: 76px; display: grid; place-items: center; overflow: hidden; border-radius: 18px; background: var(--ios-fill, #f2f2f7); color: var(--hp-muted); font-size: 1.4rem; }
    .kx-product__img img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; background: #fff; }
    .kx-product__info { min-width: 0; flex: 1; }
    .kx-product__cat { color: var(--hp-muted); font-size: 13px; }
    .kx-product__info h2 { margin: 2px 0 12px; color: var(--hp-ink); font-size: 22px; font-weight: 700; letter-spacing: -.02em; overflow-wrap: anywhere; }
    .kx-product__facts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-bottom: 12px; }
    .kx-product__facts div { padding: 9px 11px; border-radius: 12px; background: var(--ios-fill, #f2f2f7); }
    .kx-product__facts small { display: block; color: var(--hp-muted); font-size: 12px; }
    .kx-product__facts strong { color: var(--hp-ink); font-size: 16px; font-variant-numeric: tabular-nums; }
    .kx-check { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border-radius: 14px; color: var(--hp-ink); font-size: 13.5px; }
    .kx-check .kx-sq { width: 24px; height: 24px; border-radius: 7px; font-size: 11px; }
    .kx-check--ok { background: rgba(52, 199, 89, .1); }
    .kx-check--info { background: var(--ios-fill, #f2f2f7); }
    .kx-check--err { background: rgba(255, 59, 48, .08); }
    .kx-product__chart { display: flex; flex-direction: column; min-width: 0; padding: 12px 14px; border-radius: 16px; background: var(--ios-fill, #f2f2f7); }
    .kx-product__chart-head, .kx-product__chart-foot { display: flex; justify-content: space-between; gap: 10px; color: var(--hp-muted); font-size: 12px; }
    .kx-product__chart-head small { color: var(--hp-ink); font-size: 13px; font-weight: 600; }
    .kx-product__chart svg { width: 100%; height: 110px; margin: 6px 0; overflow: visible; }
    .kx-line { fill: none; stroke: var(--hp-primary); stroke-width: 2.5; vector-effect: non-scaling-stroke; stroke-linejoin: round; }
    .kx-area { fill: rgba(var(--hp-primary-rgb), .14); stroke: none; }

    @media (max-width: 1199.98px) {
        .kx-form { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .kx-field--wide { grid-column: span 3; }
        .kx-form__actions { grid-column: span 2; }
    }
    @media (max-width: 991.98px) {
        .kx-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .kx-product { grid-template-columns: minmax(0, 1fr); }
        .kx-product__facts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .kx-head__title { font-size: 28px; }
        .kx-form { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .kx-field--wide, .kx-form__actions { grid-column: span 2; }
        .kx-seg { width: 100%; }
        body.hp-app-shell .hp-main .kx-seg__item { flex: 1; padding: 6px 4px; text-align: center; }
        .kx-stat__value { font-size: 24px; }
        .kx-product__main { flex-direction: column; }
    }
</style>
@stop

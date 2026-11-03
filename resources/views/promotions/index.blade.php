@extends('layouts.admin')

@section('title', 'Promociones y cupones')

@section('content')
@php
    $dinero = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $filtrosBase = array_filter(['search' => $search ?: null, 'applies_to' => $appliesTo !== 'all' ? $appliesTo : null]);
    $tarjetas = [
        ['all', 'Cupones', $stats['total'], 'blue', 'bi-ticket-perforated-fill', true],
        ['active', 'Disponibles', $stats['active'], 'green', 'bi-check-lg', true],
        ['expiring', 'Vencen en 5 días', $stats['expiring'], 'orange', 'bi-hourglass-split', true],
        [null, 'Usados hoy', $stats['redeemed_today'], 'purple', 'bi-receipt', false],
    ];
    $estados = [
        'active' => ['Disponible', 'green'],
        'scheduled' => ['Programado', 'blue'],
        'exhausted' => ['Agotado', 'orange'],
        'expired' => ['Vencido', 'red'],
        'inactive' => ['Pausado', 'gray'],
    ];
    $ambitos = ['services' => 'Servicios', 'sales' => 'Ventas', 'both' => 'Servicios y ventas'];
    $hayFiltros = $search || $status !== 'all' || $appliesTo !== 'all';
    $abrirEliminar = old('_promotion_action') && (session('error') || $errors->hasAny(['codigo_admin', 'observacion_seguridad']));
@endphp

<div class="pr">
    <header class="pr-head">
        <div>
            <span class="pr-head__eyebrow"><i class="bi bi-ticket-perforated-fill"></i> Clientes y promociones</span>
            <h1 class="pr-head__title">Promociones y cupones</h1>
            <p class="pr-head__sub">Códigos de descuento para servicios y ventas.</p>
        </div>
        @can('promotions.create')
            <a href="{{ route('promotions.create') }}" class="pr-btn pr-btn--primary"><i class="bi bi-plus-lg"></i> Nuevo cupón</a>
        @endcan
    </header>

    @if (session('success'))
        <div class="pr-flash" role="status"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
    @endif
    @if (session('error') && ! $abrirEliminar)
        <div class="pr-flash pr-flash--error" role="alert"><i class="bi bi-exclamation-circle-fill"></i> {{ session('error') }}</div>
    @endif

    {{-- Resumen --}}
    <nav class="pr-stats" aria-label="Filtrar cupones">
        @foreach ($tarjetas as [$clave, $nombre, $valor, $color, $icono, $enlace])
            @if ($enlace)
                <a href="{{ route('promotions.index', array_merge($filtrosBase, $clave === 'all' ? [] : ['status' => $clave])) }}" class="pr-stat pr-stat--link {{ $status === $clave ? 'is-active' : '' }}" @if ($status === $clave) aria-current="true" @endif>
            @else
                <div class="pr-stat">
            @endif
                <span class="pr-sq pr-sq--{{ $valor === 0 ? 'gray' : $color }}"><i class="bi {{ $icono }}"></i></span>
                <strong>{{ number_format($valor) }}</strong>
                <small>{{ $nombre }}</small>
            @if ($enlace)</a>@else</div>@endif
        @endforeach
    </nav>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('promotions.index') }}" class="pr-card pr-filters" id="prFiltros">
        <label class="pr-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="search" value="{{ $search }}" placeholder="Buscar por código o nombre" autocomplete="off" aria-label="Buscar por código o nombre">
        </label>
        <select name="status" class="pr-control" aria-label="Estado" data-auto>
            <option value="all" @selected($status === 'all')>Todos los estados</option>
            <option value="active" @selected($status === 'active')>Disponibles</option>
            <option value="expiring" @selected($status === 'expiring')>Vencen en 5 días</option>
            <option value="scheduled" @selected($status === 'scheduled')>Programados</option>
            <option value="exhausted" @selected($status === 'exhausted')>Agotados</option>
            <option value="expired" @selected($status === 'expired')>Vencidos</option>
            <option value="inactive" @selected($status === 'inactive')>Pausados</option>
        </select>
        <select name="applies_to" class="pr-control" aria-label="Dónde se usa" data-auto>
            <option value="all" @selected($appliesTo === 'all')>Todos los usos</option>
            <option value="services" @selected($appliesTo === 'services')>Sirven en servicios</option>
            <option value="sales" @selected($appliesTo === 'sales')>Sirven en ventas</option>
            <option value="both" @selected($appliesTo === 'both')>Sirven en ambos</option>
        </select>
        @if ($hayFiltros)
            <a href="{{ route('promotions.index') }}" class="pr-clear">Quitar filtros</a>
        @endif
    </form>

    <div class="pr-layout">
        {{-- Cupones --}}
        <section class="pr-card pr-list">
            @if ($promotionCodes->isEmpty())
                <div class="pr-empty">
                    <span class="pr-sq pr-sq--gray"><i class="bi bi-ticket-perforated-fill"></i></span>
                    @if ($hayFiltros)
                        <h2>Ningún cupón coincide</h2>
                        <p>Prueba con otra búsqueda o quita los filtros.</p>
                    @else
                        <h2>Todavía no hay cupones</h2>
                        <p>Crea el primero para ofrecer descuentos en caja.</p>
                        @can('promotions.create')
                            <a href="{{ route('promotions.create') }}" class="pr-btn pr-btn--primary">Crear cupón</a>
                        @endcan
                    @endif
                </div>
            @else
                <div class="pr-table-wrap">
                    <table class="pr-table">
                        <thead>
                            <tr>
                                <th>Cupón</th>
                                <th>Descuento</th>
                                <th class="pr-col-target">Cliente</th>
                                <th class="pr-num">Usos</th>
                                <th>Estado</th>
                                <th class="pr-col-actions"><span class="sr-only">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($promotionCodes as $promotion)
                                @php
                                    $targetCliente = $promotion->targetCliente?->nombre_completo ?: $promotion->targetCliente?->nombre;
                                    [$estadoTexto, $estadoTono] = $estados[$promotion->estado()];
                                    $usos = (int) $promotion->redemptions_count;
                                    $reglas = array_filter([
                                        $promotion->min_amount ? 'Mínimo ' . $dinero($promotion->min_amount) : null,
                                        $promotion->max_discount ? 'Tope ' . $dinero($promotion->max_discount) : null,
                                    ]);
                                @endphp
                                <tr>
                                    <td class="pr-col-main">
                                        <span class="pr-code">{{ $promotion->code }}</span>
                                        <strong>{{ $promotion->name }}</strong>
                                        @if ($promotion->ends_at)
                                            <small>Hasta el {{ $promotion->ends_at->format('d/m/Y h:i A') }}</small>
                                        @elseif ($promotion->starts_at)
                                            <small>Desde el {{ $promotion->starts_at->format('d/m/Y h:i A') }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <strong class="pr-value">
                                            @if ($promotion->discount_type === 'percentage')
                                                {{ rtrim(rtrim(number_format((float) $promotion->discount_value, 2), '0'), '.') }}%
                                            @else
                                                {{ $dinero($promotion->discount_value) }}
                                            @endif
                                        </strong>
                                        <small>{{ $ambitos[$promotion->applies_to] ?? 'Servicios y ventas' }}</small>
                                        @if ($reglas)<small>{{ implode(' · ', $reglas) }}</small>@endif
                                    </td>
                                    <td class="pr-col-target">
                                        @if ($targetCliente)
                                            <strong>{{ $targetCliente }}</strong>
                                            @if ($promotion->target_dni)<small>DNI {{ $promotion->target_dni }}</small>@endif
                                        @else
                                            <span class="pr-muted">Cualquiera</span>
                                        @endif
                                    </td>
                                    <td class="pr-num">{{ $usos }}{{ $promotion->usage_limit ? ' / ' . $promotion->usage_limit : '' }}</td>
                                    <td><span class="pr-pill pr-pill--{{ $estadoTono }}">{{ $estadoTexto }}</span></td>
                                    <td class="pr-col-actions">
                                        <div class="pr-actions">
                                            @can('promotions.edit')
                                                <a href="{{ route('promotions.edit', $promotion) }}" class="pr-icon" title="Editar" aria-label="Editar {{ $promotion->code }}"><i class="bi bi-pencil-fill" aria-hidden="true"></i></a>
                                            @endcan
                                            @can('promotions.delete')
                                                <button type="button" class="pr-icon pr-icon--danger js-promotion-delete"
                                                        data-action="{{ route('promotions.destroy', $promotion) }}"
                                                        data-code="{{ $promotion->code }}"
                                                        data-uses="{{ $usos }}"
                                                        title="{{ $usos > 0 ? 'Desactivar' : 'Eliminar' }}"
                                                        aria-label="{{ $usos > 0 ? 'Desactivar' : 'Eliminar' }} {{ $promotion->code }}"><i class="bi {{ $usos > 0 ? 'bi-pause-fill' : 'bi-trash3-fill' }}" aria-hidden="true"></i></button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($promotionCodes->hasPages())
                    <div class="pr-pages">{{ $promotionCodes->links('pagination::bootstrap-4') }}</div>
                @endif
            @endif
        </section>

        {{-- Últimos usos --}}
        <section class="pr-card">
            <header class="pr-card__head"><h2>Últimos usos</h2></header>
            <div class="pr-recent">
                @forelse ($recentRedemptions as $redemption)
                    <div class="pr-recent__row">
                        <div class="pr-recent__copy">
                            <span class="pr-code pr-code--sm">{{ $redemption->promotionCode->code ?? 'ELIMINADO' }}</span>
                            <strong>{{ $redemption->cliente->nombre_completo ?? $redemption->customer_name ?? 'Cliente sin nombre' }}</strong>
                            <small>{{ optional($redemption->used_at)->format('d/m/Y h:i A') }} · {{ $redemption->operador?->name ?? 'Sin registrar' }}</small>
                        </div>
                        <div class="pr-recent__money">
                            <strong>− {{ $dinero($redemption->discount_amount) }}</strong>
                            <small>Pagó {{ $dinero($redemption->final_amount) }}</small>
                        </div>
                    </div>
                @empty
                    <p class="pr-recent__empty">Todavía no se ha usado ningún cupón.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>

@can('promotions.delete')
<div class="modal fade" id="promotionDeleteModal" tabindex="-1" role="dialog" aria-labelledby="prEliminarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" id="promotion-delete-form" action="{{ old('_promotion_action') }}" class="modal-content">
            @csrf
            @method('DELETE')
            <input type="hidden" name="_promotion_action" id="prAccion" value="{{ old('_promotion_action') }}">
            <input type="hidden" name="_promotion_code" id="prCodigoDato" value="{{ old('_promotion_code') }}">
            <input type="hidden" name="_promotion_uses" id="prUsosDato" value="{{ old('_promotion_uses') }}">
            <div class="modal-header">
                <h5 class="modal-title" id="prEliminarTitulo">Eliminar cupón</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="pr-delete__code"><span class="pr-code" id="promotion-delete-code">{{ old('_promotion_code') }}</span></p>
                <p class="pr-delete__note" id="prNota"></p>
                @if ($abrirEliminar)
                    <div class="pr-form-error" role="alert"><i class="bi bi-exclamation-circle-fill"></i> <span>{{ session('error') ?: $errors->first() }}</span></div>
                @endif
                <div class="form-group">
                    <label for="prMotivo">Motivo</label>
                    <input type="text" id="prMotivo" name="observacion_seguridad" value="{{ old('observacion_seguridad') }}" class="form-control" minlength="8" maxlength="255" placeholder="Ej. Promoción terminada" required>
                </div>
                <div class="form-group mb-0">
                    <label for="prCodigoAdmin">Código admin</label>
                    <input type="password" id="prCodigoAdmin" name="codigo_admin" class="form-control" autocomplete="new-password" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger" id="prConfirmar">Eliminar</button>
            </div>
        </form>
    </div>
</div>
@endcan
@stop

@push('css')
<style>
    .pr { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }
    .pr-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .pr-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .pr-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .pr-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }

    body.hp-app-shell .hp-main .pr-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; }
    body.hp-app-shell .hp-main .pr-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }

    .pr-flash { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(52, 199, 89, .14); color: #248a3d; font-size: 14px; font-weight: 600; }
    .pr-flash--error { background: rgba(255, 59, 48, .12); color: #d70015; }
    html[data-hp-theme="dark"] .pr-flash { color: #30d158; }
    html[data-hp-theme="dark"] .pr-flash--error { color: #ff6961; }

    .pr-card { overflow: hidden; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .pr-card__head { padding: 14px 18px; border-bottom: 1px solid var(--hp-border); }
    .pr-card__head h2 { margin: 0; color: var(--hp-ink); font-size: 16px; font-weight: 650; }

    /* Resumen */
    .pr-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .pr-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); column-gap: 12px; align-items: center; padding: 14px 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); text-decoration: none !important; }
    .pr-stat .pr-sq { grid-row: span 2; }
    .pr-stat strong { color: var(--hp-ink); font-size: 22px; font-weight: 700; line-height: 1.15; font-variant-numeric: tabular-nums; }
    .pr-stat small { color: var(--hp-muted); font-size: 12.5px; line-height: 1.25; }
    .pr-stat--link { transition: transform .15s ease; }
    .pr-stat--link:hover { transform: translateY(-1px); }
    .pr-stat.is-active { box-shadow: 0 0 0 2px var(--hp-primary); }
    .pr-sq { flex: none; display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; color: #fff; font-size: 15px; }
    .pr-sq--blue { background: var(--ios-blue, #007aff); }
    .pr-sq--green { background: var(--ios-green, #34c759); }
    .pr-sq--orange { background: var(--ios-orange, #ff9500); }
    .pr-sq--purple { background: var(--ios-purple, #af52de); }
    .pr-sq--gray { background: #8e8e93; }

    /* Filtros */
    .pr-filters { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 14px; padding: 14px; overflow: visible; }
    .pr-search { display: flex; align-items: center; gap: 8px; flex: 1 1 240px; height: 40px; margin: 0; padding: 0 12px; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    body.hp-app-shell .hp-main .pr-search input { flex: 1; min-width: 0; height: 100%; padding: 0; border: 0 !important; outline: 0; background: transparent !important; color: var(--hp-ink); font-size: 14px; box-shadow: none !important; }
    body.hp-app-shell .hp-main .pr-control { width: auto; max-width: 240px; height: 40px; padding: 0 12px; border: 0; border-radius: 12px; background-color: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; box-shadow: none; }
    body.hp-app-shell .hp-main .pr-control:focus { outline: 0; box-shadow: 0 0 0 3px rgba(var(--hp-primary-rgb), .25); }
    .pr-clear { color: var(--hp-primary) !important; font-size: 13.5px; font-weight: 600; white-space: nowrap; }

    .pr-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 14px; align-items: start; }

    /* Lista */
    .pr-table-wrap { overflow-x: auto; }
    .pr-table { width: 100%; border-collapse: collapse; }
    .pr-table th { padding: 11px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 12.5px; font-weight: 600; text-align: left; white-space: nowrap; }
    .pr-table td { padding: 10px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 14px; vertical-align: middle; }
    .pr-table tbody tr:last-child td { border-bottom: 0; }
    .pr-table tbody tr:hover td { background: rgba(var(--hp-primary-rgb), .05); }
    .pr-table td strong { display: block; font-weight: 600; font-size: 13.5px; }
    .pr-table td small { display: block; color: var(--hp-muted); font-size: 12.5px; line-height: 1.3; }
    .pr-table .pr-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .pr-table td strong.pr-value { font-size: 15px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .pr-muted { color: var(--hp-muted); font-size: 13.5px; }
    .pr-code { display: inline-block; margin-bottom: 3px; padding: 2px 8px; border-radius: 7px; background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12.5px; font-weight: 700; letter-spacing: .03em; overflow-wrap: anywhere; }
    .pr-code--sm { font-size: 11.5px; }

    .pr-pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    .pr-pill--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .pr-pill--blue { background: rgba(0, 122, 255, .12); color: #0060d0; }
    .pr-pill--orange { background: rgba(255, 149, 0, .15); color: #b35c00; }
    .pr-pill--red { background: rgba(255, 59, 48, .12); color: #d70015; }
    .pr-pill--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .pr-pill--green { color: #30d158; }
    html[data-hp-theme="dark"] .pr-pill--blue { color: #64b0ff; }
    html[data-hp-theme="dark"] .pr-pill--orange { color: #ffb340; }
    html[data-hp-theme="dark"] .pr-pill--red { color: #ff6961; }

    .pr-col-actions { width: 1%; white-space: nowrap; }
    .pr-actions { display: flex; justify-content: flex-end; gap: 2px; }
    body.hp-app-shell .hp-main .pr-icon { display: grid; place-items: center; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 50%; background: transparent; color: var(--hp-muted) !important; font-size: 13px; text-decoration: none; cursor: pointer; }
    body.hp-app-shell .hp-main .pr-icon:hover { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary) !important; }
    body.hp-app-shell .hp-main .pr-icon--danger:hover { background: rgba(255, 59, 48, .12); color: #ff3b30 !important; }

    .pr-pages { display: flex; justify-content: center; padding: 12px; border-top: 1px solid var(--hp-border); }
    .pr-pages .pagination { margin: 0; flex-wrap: wrap; justify-content: center; }
    .pr-empty { display: grid; justify-items: center; gap: 6px; padding: 44px 20px; text-align: center; }
    .pr-empty h2 { margin: 6px 0 0; color: var(--hp-ink); font-size: 17px; font-weight: 650; }
    .pr-empty p { margin: 0 0 8px; color: var(--hp-muted); font-size: 14px; }

    /* Últimos usos */
    .pr-recent__row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 16px; border-bottom: 1px solid var(--hp-border); }
    .pr-recent__row:last-child { border-bottom: 0; }
    .pr-recent__copy { min-width: 0; }
    .pr-recent__copy strong { display: block; color: var(--hp-ink); font-size: 13.5px; font-weight: 600; overflow-wrap: anywhere; }
    .pr-recent__copy small, .pr-recent__money small { display: block; color: var(--hp-muted); font-size: 12px; }
    .pr-recent__money { flex: none; text-align: right; font-variant-numeric: tabular-nums; }
    .pr-recent__money strong { color: #248a3d; font-size: 13.5px; font-weight: 700; }
    html[data-hp-theme="dark"] .pr-recent__money strong { color: #30d158; }
    .pr-recent__empty { margin: 0; padding: 26px 16px; color: var(--hp-muted); font-size: 13.5px; text-align: center; }

    .pr-delete__code { margin: 0 0 4px; }
    .pr-delete__note { margin: 0 0 14px; color: var(--hp-muted); font-size: 13.5px; }
    .pr-form-error { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 14px; padding: 10px 12px; border-radius: 12px; background: rgba(255, 59, 48, .12); color: #d70015; font-size: 13.5px; font-weight: 500; }
    html[data-hp-theme="dark"] .pr-form-error { color: #ff6961; }

    /* La columna de usos estrecharía la lista: solo va al lado en pantallas anchas */
        @media (max-width: 1399.98px) {
        .pr-layout { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 991.98px) {
        .pr-col-target { display: none; }
    }
    @media (max-width: 767.98px) {
        .pr-head__title { font-size: 26px; }
        body.hp-app-shell .hp-main .pr-head .pr-btn { width: 100%; }
        .pr-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pr-stat { padding: 12px; column-gap: 9px; }
        .pr-stat strong { font-size: 18px; }
        .pr-stat .pr-sq { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
        .pr-search { flex-basis: 100%; }
        body.hp-app-shell .hp-main .pr-control { flex: 1 1 calc(50% - 4px); width: 0; max-width: none; }
        /* En el celular cada cupón es una tarjeta */
        .pr-table thead { display: none; }
        .pr-table, .pr-table tbody { display: block; }
        .pr-table tr { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 4px 10px; padding: 12px 14px; border-bottom: 1px solid var(--hp-border); }
        .pr-table tbody tr:last-child { border-bottom: 0; }
        .pr-table td { display: block; padding: 0; border: 0; }
        .pr-table td.pr-col-target { display: none; }
        .pr-table td.pr-col-main { grid-column: 1; grid-row: 1; }
        .pr-table td:nth-child(2) { grid-column: 1; grid-row: 2; }
        .pr-table td.pr-num { grid-column: 2; grid-row: 1; }
        .pr-table td:nth-child(5) { grid-column: 1; grid-row: 3; }
        .pr-table td.pr-col-actions { grid-column: 2; grid-row: 2 / span 2; align-self: end; width: auto; }
    }
    @media (prefers-reduced-motion: reduce) {
        .pr-stat--link { transition: none; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const filtros = document.getElementById('prFiltros');
        filtros.querySelectorAll('[data-auto]').forEach(function (campo) {
            campo.addEventListener('change', function () { filtros.requestSubmit(); });
        });

        const form = document.getElementById('promotion-delete-form');
        if (!form) return;

        // El servidor elimina el cupón sin usos y desactiva el que ya tiene historial
        function preparar(accion, codigo, usos) {
            const conUsos = Number(usos) > 0;
            form.action = accion;
            document.getElementById('prAccion').value = accion;
            document.getElementById('prCodigoDato').value = codigo;
            document.getElementById('prUsosDato').value = usos;
            document.getElementById('promotion-delete-code').textContent = codigo;
            document.getElementById('prEliminarTitulo').textContent = conUsos ? 'Desactivar cupón' : 'Eliminar cupón';
            document.getElementById('prConfirmar').textContent = conUsos ? 'Desactivar' : 'Eliminar';
            document.getElementById('prNota').textContent = conUsos
                ? 'Ya se usó ' + usos + (Number(usos) === 1 ? ' vez' : ' veces') + ': se desactivará para conservar su historial.'
                : 'Nunca se usó, así que se borrará definitivamente.';
        }

        document.addEventListener('click', function (event) {
            const boton = event.target.closest('.js-promotion-delete');
            if (!boton) return;
            preparar(boton.dataset.action, boton.dataset.code, boton.dataset.uses);
            jQuery('#promotionDeleteModal').modal('show');
        });

        @if ($abrirEliminar)
            preparar(@json(old('_promotion_action')), @json(old('_promotion_code')), @json(old('_promotion_uses')));
            jQuery(function () { jQuery('#promotionDeleteModal').modal('show'); });
        @endif
    })();
</script>
@endpush

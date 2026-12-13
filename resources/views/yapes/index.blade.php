@extends('layouts.admin')

@section('title', 'Yapes recibidos')

@section('content')
@php
    $dinero = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
    $esHoy = $fecha->isSameDay($hoy);
    $enlazados = $cantidad - $sinEnlazar;
    $porcentaje = $total > 0 ? round(($total - $montoSinEnlazar) / $total * 100) : 0;
    $filtro = fn (array $cambios) => route('yapes.index', array_filter(array_merge([
        'fecha' => $esHoy ? null : $fecha->toDateString(),
        'estado' => $estado === 'todos' ? null : $estado,
        'q' => $buscar ?: null,
    ], $cambios)));
    $iniciales = function (string $nombre) {
        $partes = preg_split('/\s+/u', trim(str_replace('*', '', $nombre))) ?: [];
        $letras = array_map(fn ($p) => mb_substr($p, 0, 1), array_slice(array_filter($partes), 0, 2));

        return mb_strtoupper(implode('', $letras)) ?: 'Y';
    };
    $chips = [
        'todos' => ['Todos', $cantidad],
        'sin_enlazar' => ['Sin enlazar', $sinEnlazar],
        'enlazados' => ['Enlazados', $enlazados],
    ];
@endphp

<div class="yp">
    <header class="yp-head">
        <div>
            <span class="yp-head__eyebrow"><i class="fas fa-mobile-alt"></i> Caja</span>
            <h1 class="yp-head__title">Yapes recibidos</h1>
            <p class="yp-head__sub">Pagos que llegaron al celular de caja, leídos de la notificación de Yape.</p>
        </div>
        <div class="yp-head__acciones">
            @if ($sinRevisar > 0)
                <form method="POST" action="{{ route('yapes.revisar') }}">
                    @csrf
                    <button type="submit" class="yp-btn yp-btn--suave"><i class="fas fa-check-double"></i> Marcar {{ $sinRevisar === 1 ? 'el nuevo' : 'los ' . $sinRevisar . ' nuevos' }} como revisado{{ $sinRevisar === 1 ? '' : 's' }}</button>
                </form>
            @endif
            @if ($cantidad > 0)
                <a href="{{ route('yapes.exportar', request()->only(['fecha', 'estado', 'q'])) }}" class="yp-btn yp-btn--excel"><i class="fas fa-file-excel"></i> Excel</a>
            @endif
        </div>
    </header>

    {{-- Resumen del día --}}
    <section class="yp-hero" aria-label="Resumen del día">
        <div class="yp-hero__main">
            <span class="yp-hero__label">Total en Yape · {{ $esHoy ? 'hoy' : $fecha->translatedFormat('l j \d\e F') }}</span>
            <strong class="yp-hero__total">{{ $dinero($total) }}</strong>
            <span class="yp-hero__detalle">
                {{ $cantidad === 1 ? '1 pago' : $cantidad . ' pagos' }}@if ($ultimo) · último a las {{ $ultimo->format('h:i A') }}@endif
            </span>
        </div>
        <div class="yp-hero__lado">
            <div class="yp-hero__dato">
                <span><i class="fas fa-link"></i> Enlazados a un cobro</span>
                <strong>{{ $enlazados }}</strong>
                <small>{{ $dinero($total - $montoSinEnlazar) }}</small>
            </div>
            <div class="yp-hero__dato {{ $sinEnlazar > 0 ? 'is-alerta' : '' }}">
                <span><i class="fas fa-unlink"></i> Sin enlazar</span>
                <strong>{{ $sinEnlazar }}</strong>
                <small>{{ $dinero($montoSinEnlazar) }}</small>
            </div>
            <div class="yp-hero__barra" role="img" aria-label="{{ $porcentaje }}% del monto ya está enlazado a un cobro">
                <i style="width: {{ $porcentaje }}%"></i>
            </div>
            <span class="yp-hero__nota">{{ $cantidad ? $porcentaje . '% del monto ya está registrado en caja' : 'Aún no hay pagos' }}</span>
        </div>
    </section>

    {{-- Fecha, filtros y búsqueda --}}
    <form method="GET" action="{{ route('yapes.index') }}" class="yp-card yp-barra" role="search">
        <div class="yp-dias">
            <a href="{{ $filtro(['fecha' => $fecha->copy()->subDay()->toDateString()]) }}" class="yp-dia-btn" aria-label="Día anterior"><i class="bi bi-chevron-left"></i></a>
            <input type="date" name="fecha" value="{{ $fecha->toDateString() }}" max="{{ $hoy->toDateString() }}" class="yp-fecha" aria-label="Fecha" onchange="this.form.requestSubmit()">
            @unless ($esHoy)
                <a href="{{ $filtro(['fecha' => $fecha->copy()->addDay()->toDateString()]) }}" class="yp-dia-btn" aria-label="Día siguiente"><i class="bi bi-chevron-right"></i></a>
                <a href="{{ $filtro(['fecha' => null]) }}" class="yp-hoy">Hoy</a>
            @endunless
        </div>

        <nav class="yp-chips" aria-label="Filtrar por estado">
            @foreach ($chips as $clave => [$texto, $cuenta])
                <a href="{{ $filtro(['estado' => $clave === 'todos' ? null : $clave]) }}"
                   class="yp-chip {{ $estado === $clave ? 'is-activo' : '' }} {{ $clave === 'sin_enlazar' && $cuenta > 0 ? 'is-alerta' : '' }}"
                   @if ($estado === $clave) aria-current="true" @endif>
                    {{ $texto }} <span>{{ $cuenta }}</span>
                </a>
            @endforeach
        </nav>

        @if ($estado !== 'todos')<input type="hidden" name="estado" value="{{ $estado }}">@endif
        <label class="yp-buscar">
            <i class="fas fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $buscar }}" placeholder="Nombre, código, monto o #cobro" aria-label="Buscar Yape" autocomplete="off">
            @if ($buscar !== '')
                <a href="{{ $filtro(['q' => null]) }}" class="yp-buscar__x" aria-label="Quitar búsqueda"><i class="fas fa-times"></i></a>
            @endif
        </label>
    </form>

    <div class="yp-aviso" id="yp-aviso" hidden>
        <i class="fas fa-bell"></i> <span>Llegó un Yape nuevo.</span>
        <a href="{{ $filtro([]) }}">Actualizar la lista</a>
    </div>

    {{-- Tabla --}}
    <section class="yp-card yp-lista" aria-label="Yapes">
        @if ($yapes->isEmpty())
            <div class="yp-empty">
                <span class="yp-sq"><i class="fas {{ $buscar !== '' || $estado !== 'todos' ? 'fa-search' : 'fa-mobile-alt' }}"></i></span>
                @if ($buscar !== '' || $estado !== 'todos')
                    <h2>Ningún Yape coincide</h2>
                    <p>Prueba con otra búsqueda o <a href="{{ $filtro(['estado' => null, 'q' => null]) }}">mira todos los del día</a>.</p>
                @else
                    <h2>{{ $esHoy ? 'Todavía no llegan Yapes hoy' : 'Sin Yapes ese día' }}</h2>
                    <p>Cuando un cliente te yapee, el pago aparecerá aquí en segundos.<br>El celular de caja debe tener la app CineEstación con "Avisos de Yape" activado.</p>
                @endif
            </div>
        @else
            <div class="yp-tabla-titulo">
                <div>
                    <h2>Detalle de pagos</h2>
                    <span>{{ $yapes->total() === 1 ? '1 Yape' : $yapes->total() . ' Yapes' }}{{ $estado === 'sin_enlazar' ? ' sin enlazar' : ($estado === 'enlazados' ? ' enlazados' : '') }} · {{ $fecha->format('d/m/Y') }}</span>
                </div>
                <div class="yp-leyenda" aria-hidden="true">
                    <span><i class="is-ok"></i> Enlazado a un cobro</span>
                    <span><i class="is-alerta"></i> Sin enlazar</span>
                    <span><i class="is-nuevo"></i> Nuevo</span>
                </div>
            </div>
            <div class="yp-tabla-wrap">
                <table class="yp-tabla">
                    <thead>
                        <tr>
                            <th class="yp-c-n">N°</th>
                            <th>Hora</th>
                            <th>Quién yapeó</th>
                            <th class="yp-c-centro" title="Código de seguridad de Yape">Código</th>
                            <th class="yp-c-der">Monto</th>
                            <th>Cobro</th>
                            <th>Registrado por</th>
                            <th>Celular</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($yapes as $yape)
                            @php
                                $nombre = $yape->nombre();
                                $n = ($yapes->firstItem() ?? 1) + $loop->index;
                            @endphp
                            <tr class="{{ $yape->enlazado_en ? '' : 'is-suelto' }} {{ $yape->revisado_en ? '' : 'is-nuevo' }}">
                                <td class="yp-c-n">{{ $n }}</td>
                                <td class="yp-c-hora">
                                    <strong>{{ $yape->recibido_en->format('h:i') }}</strong><small>{{ $yape->recibido_en->format('A') }}</small>
                                </td>
                                <td>
                                    <div class="yp-persona">
                                        <span class="yp-avatar" aria-hidden="true">{{ $iniciales($nombre) }}</span>
                                        <span class="yp-persona__nombre">{{ $nombre }}</span>
                                    </div>
                                </td>
                                <td class="yp-c-centro">
                                    @if ($yape->codigo_seguridad)
                                        <span class="yp-codigo">{{ $yape->codigo_seguridad }}</span>
                                    @else
                                        <span class="yp-vacio" title="La notificación no trajo código">Sin código</span>
                                    @endif
                                </td>
                                <td class="yp-c-der"><span class="yp-monto">{{ $dinero($yape->monto) }}</span></td>
                                <td>
                                    @if ($yape->alquiler_id)
                                        <a href="{{ route('alquileres.show', $yape->alquiler_id) }}" class="yp-enlace is-ok"><i class="fas fa-film"></i> Servicio #{{ $yape->alquiler_id }}</a>
                                    @elseif ($yape->venta_id)
                                        <span class="yp-enlace is-ok"><i class="fas fa-shopping-bag"></i> Venta #{{ $yape->venta_id }}</span>
                                    @elseif ($yape->enlazado_en)
                                        <span class="yp-enlace is-ok" title="El cobro se registró pero ya no existe"><i class="fas fa-check-circle"></i> Cobro registrado</span>
                                    @else
                                        <span class="yp-enlace"><i class="fas fa-exclamation-circle"></i> Sin enlazar</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($yape->enlazador)
                                        <span class="yp-dos">{{ $yape->enlazador->name }}<small>{{ $yape->enlazado_en?->format('h:i A') }}</small></span>
                                    @else
                                        <span class="yp-vacio">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="yp-dos">{{ $yape->usuario?->name ?? '—' }}@if ($yape->equipo)<small><i class="fas fa-mobile-alt"></i> {{ $yape->equipo }}</small>@endif</span>
                                </td>
                                <td class="yp-c-estado">
                                    @if ($yape->revisado_en)
                                        <span class="yp-estado is-visto"><i class="fas fa-check"></i> Revisado</span>
                                    @else
                                        <span class="yp-estado is-nuevo"><i class="fas fa-circle"></i> Nuevo</span>
                                    @endif
                                    <button type="button" class="yp-ver" data-texto="{{ $yape->texto }}" aria-label="Ver la notificación original" title="Ver la notificación original"><i class="far fa-comment-dots"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4">Total {{ $yapes->hasPages() ? 'de esta página' : 'mostrado' }} · {{ $yapes->count() === 1 ? '1 pago' : $yapes->count() . ' pagos' }}</td>
                            <td class="yp-c-der"><span class="yp-monto">{{ $dinero($yapes->sum('monto')) }}</span></td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @if ($yapes->hasPages())
                <div class="yp-pages">{{ $yapes->links('pagination::bootstrap-4') }}</div>
            @endif
        @endif
    </section>

    <div class="yp-modal" id="yp-modal" hidden>
        <div class="yp-modal__caja" role="dialog" aria-modal="true" aria-labelledby="yp-modal-titulo">
            <h3 id="yp-modal-titulo"><i class="fas fa-mobile-alt"></i> Notificación original</h3>
            <p id="yp-modal-texto"></p>
            <button type="button" class="yp-btn yp-btn--suave" data-cerrar>Cerrar</button>
        </div>
    </div>
</div>
@stop

@push('css')
<style>
    .yp { max-width: 1320px; margin: 0 auto; padding: 4px 0 32px; }
    .yp-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .yp-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .yp-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .yp-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }
    .yp-head__acciones { display: flex; flex-wrap: wrap; gap: 8px; }
    body.hp-app-shell .hp-main .yp-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; }
    body.hp-app-shell .hp-main .yp-btn--suave { background: rgba(var(--hp-primary-rgb), .12); color: var(--hp-primary); }
    body.hp-app-shell .hp-main .yp-btn--excel { background: #16a34a; color: #fff; }
    body.hp-app-shell .hp-main .yp-btn--excel:hover { background: #15803d; }

    /* Resumen */
    .yp-hero { position: relative; display: grid; grid-template-columns: 1.1fr 1fr; gap: 22px; overflow: hidden; padding: 24px 26px; border-radius: 24px; background: linear-gradient(135deg, #5b1a69 0%, #742284 45%, #a13bb8 100%); color: #fff; box-shadow: 0 14px 34px rgba(116, 34, 132, .28); }
    .yp-hero::after { content: ''; position: absolute; right: -60px; top: -80px; width: 260px; height: 260px; border-radius: 50%; background: rgba(255, 255, 255, .07); pointer-events: none; }
    .yp-hero__main { display: flex; flex-direction: column; justify-content: center; gap: 4px; }
    .yp-hero__label { color: rgba(255, 255, 255, .8); font-size: 13.5px; font-weight: 600; text-transform: none; }
    .yp-hero__total { font-size: 44px; font-weight: 800; line-height: 1.05; letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
    .yp-hero__detalle { color: rgba(255, 255, 255, .85); font-size: 14px; }
    .yp-hero__lado { position: relative; z-index: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; align-content: center; }
    .yp-hero__dato { display: grid; gap: 1px; padding: 12px 14px; border-radius: 16px; background: rgba(255, 255, 255, .13); }
    .yp-hero__dato span { color: rgba(255, 255, 255, .82); font-size: 12.5px; font-weight: 600; }
    .yp-hero__dato strong { font-size: 24px; font-weight: 750; line-height: 1.2; font-variant-numeric: tabular-nums; }
    .yp-hero__dato small { color: rgba(255, 255, 255, .8); font-size: 12.5px; font-variant-numeric: tabular-nums; }
    .yp-hero__dato.is-alerta { background: rgba(255, 255, 255, .95); color: #9a3412; }
    .yp-hero__dato.is-alerta span, .yp-hero__dato.is-alerta small { color: #b45309; }
    .yp-hero__barra { grid-column: 1 / -1; height: 8px; overflow: hidden; margin-top: 4px; border-radius: 999px; background: rgba(255, 255, 255, .22); }
    .yp-hero__barra i { display: block; height: 100%; border-radius: inherit; background: #4ade80; transition: width .4s ease; }
    .yp-hero__nota { grid-column: 1 / -1; color: rgba(255, 255, 255, .8); font-size: 12.5px; }

    /* Barra de filtros */
    .yp-card { border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .yp-barra { display: flex; align-items: center; flex-wrap: wrap; gap: 10px 14px; margin-top: 14px; padding: 12px 14px; }
    .yp-dias { display: flex; align-items: center; gap: 6px; }
    .yp-dia-btn { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink) !important; text-decoration: none !important; }
    body.hp-app-shell .hp-main .yp-fecha { height: 38px; padding: 0 12px; border: 0; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; }
    .yp-hoy { margin-left: 2px; color: var(--hp-primary) !important; font-size: 13.5px; font-weight: 600; }
    .yp-chips { display: flex; gap: 6px; padding: 3px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .yp-chip { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 13px; border-radius: 999px; color: var(--hp-muted) !important; font-size: 13.5px; font-weight: 600; white-space: nowrap; text-decoration: none !important; }
    .yp-chip span { min-width: 20px; padding: 0 6px; border-radius: 999px; background: rgba(120, 120, 128, .16); font-size: 12px; line-height: 19px; text-align: center; }
    .yp-chip.is-alerta span { background: rgba(245, 158, 11, .2); color: #b45309; }
    .yp-chip.is-activo { background: var(--hp-surface); color: var(--hp-ink) !important; box-shadow: 0 1px 4px rgba(0, 0, 0, .12); }
    .yp-buscar { position: relative; display: flex; align-items: center; flex: 1 1 220px; margin: 0; }
    .yp-buscar > i { position: absolute; left: 13px; color: var(--hp-muted); font-size: 13px; pointer-events: none; }
    body.hp-app-shell .hp-main .yp-buscar input { width: 100%; height: 38px; padding: 0 34px; border: 0; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 14px; }
    .yp-buscar__x { position: absolute; right: 10px; color: var(--hp-muted) !important; }

    .yp-aviso { display: flex; align-items: center; gap: 8px; margin-top: 12px; padding: 10px 14px; border-radius: 14px; background: rgba(161, 59, 184, .12); color: #7e2a93; font-size: 14px; font-weight: 600; }
    .yp-aviso a { margin-left: auto; color: inherit !important; text-decoration: underline !important; }
    .yp-aviso[hidden] { display: none; }

    /* Tabla */
    .yp-lista { overflow: hidden; margin-top: 14px; }
    .yp-tabla-titulo { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px 16px; padding: 16px 20px 14px; border-bottom: 1px solid var(--hp-border); }
    .yp-tabla-titulo h2 { margin: 0; color: var(--hp-ink); font-size: 17px; font-weight: 700; }
    .yp-tabla-titulo > div > span { color: var(--hp-muted); font-size: 13px; }
    .yp-leyenda { display: flex; flex-wrap: wrap; gap: 6px 14px; color: var(--hp-muted); font-size: 12.5px; }
    .yp-leyenda span { display: inline-flex; align-items: center; gap: 6px; }
    .yp-leyenda i { width: 10px; height: 10px; border-radius: 3px; }
    .yp-leyenda i.is-ok { background: #16a34a; }
    .yp-leyenda i.is-alerta { background: #f59e0b; }
    .yp-leyenda i.is-nuevo { background: #a13bb8; }

    .yp-tabla-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .yp-tabla { width: 100%; min-width: 960px; border-collapse: separate; border-spacing: 0; }
    .yp-tabla thead th { position: sticky; top: 0; z-index: 1; padding: 11px 10px; background: linear-gradient(135deg, #5b1a69, #742284 60%, #8a2fa0); color: #fff; font-size: 12px; font-weight: 700; letter-spacing: .03em; text-align: left; text-transform: uppercase; white-space: nowrap; }
    .yp-tabla td { padding: 10px 10px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); font-size: 14px; vertical-align: middle; }
    .yp-tabla tbody tr:nth-child(even) td { background: rgba(120, 120, 128, .04); }
    .yp-tabla tbody tr:hover td { background: rgba(161, 59, 184, .07); }
    .yp-tabla tbody tr.is-nuevo td { background: rgba(175, 82, 222, .07); }
    .yp-tabla tbody tr.is-suelto td:first-child { box-shadow: inset 4px 0 0 #f59e0b; }
    .yp-tabla tfoot td { padding: 13px 14px; border-top: 2px solid rgba(161, 59, 184, .35); background: rgba(161, 59, 184, .06); color: var(--hp-ink); font-size: 13.5px; font-weight: 700; }
    .yp-c-n { width: 48px; color: var(--hp-muted) !important; font-size: 13px !important; text-align: center !important; font-variant-numeric: tabular-nums; }
    .yp-c-centro { text-align: center !important; }
    .yp-c-der { text-align: right !important; }
    .yp-c-hora { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .yp-c-hora strong { font-size: 15px; font-weight: 700; }
    .yp-c-hora small { margin-left: 4px; color: var(--hp-muted); font-size: 11.5px; font-weight: 600; }
    .yp-persona { display: flex; align-items: center; gap: 10px; min-width: 160px; }
    .yp-avatar { flex: none; display: grid; place-items: center; width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(135deg, #742284, #a13bb8); color: #fff; font-size: 13px; font-weight: 700; letter-spacing: .02em; }
    .yp-persona__nombre { font-weight: 650; }
    .yp-codigo { display: inline-block; min-width: 54px; padding: 4px 8px; border: 1px dashed rgba(161, 59, 184, .55); border-radius: 8px; background: rgba(161, 59, 184, .08); color: #7e2a93; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: 15px; font-weight: 700; letter-spacing: .14em; }
    .yp-vacio { color: var(--hp-muted); font-size: 12.5px; }
    .yp-monto { color: var(--hp-ink); font-size: 15.5px; font-weight: 800; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .yp-enlace { display: inline-flex; align-items: center; gap: 6px; padding: 4px 11px; border-radius: 999px; background: rgba(245, 158, 11, .14); color: #b45309 !important; font-size: 12.5px; font-weight: 600; white-space: nowrap; text-decoration: none !important; }
    .yp-enlace.is-ok { background: rgba(22, 163, 74, .12); color: #15803d !important; }
    a.yp-enlace.is-ok:hover { background: rgba(22, 163, 74, .2); }
    .yp-dos { display: grid; font-size: 13.5px; font-weight: 600; }
    .yp-dos small { color: var(--hp-muted); font-size: 12px; font-weight: 400; white-space: nowrap; }
    .yp-c-estado { white-space: nowrap; }
    .yp-c-estado .yp-ver { margin-left: 6px; vertical-align: middle; }
    .yp-vacio { white-space: nowrap; }
    .yp-estado { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .yp-estado.is-visto { background: rgba(120, 120, 128, .12); color: var(--hp-muted); }
    .yp-estado.is-nuevo { background: rgba(175, 82, 222, .14); color: #8944ab; }
    .yp-estado.is-nuevo i { font-size: 7px; }
    body.hp-app-shell .hp-main .yp-ver { display: inline-grid; place-items: center; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 10px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); cursor: pointer; }
    body.hp-app-shell .hp-main .yp-ver:hover { background: rgba(161, 59, 184, .14); color: #8a2fa0; }
    .yp-pages { display: flex; justify-content: center; padding: 12px; border-top: 1px solid var(--hp-border); }
    .yp-pages .pagination { margin: 0; }

    .yp-modal { position: fixed; inset: 0; z-index: 2050; display: grid; place-items: center; padding: 16px; background: rgba(15, 23, 42, .5); }
    .yp-modal[hidden] { display: none; }
    .yp-modal__caja { width: min(440px, 100%); padding: 22px; border-radius: 22px; background: var(--hp-surface); box-shadow: 0 24px 60px rgba(0, 0, 0, .3); }
    .yp-modal__caja h3 { margin: 0 0 12px; color: var(--hp-ink); font-size: 16px; font-weight: 700; }
    .yp-modal__caja h3 i { color: #a13bb8; }
    .yp-modal__caja p { margin: 0 0 16px; padding: 14px; border-radius: 14px; background: rgba(161, 59, 184, .08); color: var(--hp-ink); font-size: 14.5px; line-height: 1.5; }
    body.hp-app-shell .hp-main .yp-modal__caja .yp-btn { width: 100%; }

    .yp-empty { display: grid; justify-items: center; gap: 6px; padding: 48px 20px; text-align: center; }
    .yp-empty h2 { margin: 6px 0 0; color: var(--hp-ink); font-size: 17px; font-weight: 650; }
    .yp-empty p { margin: 0; color: var(--hp-muted); font-size: 14px; }
    .yp-sq { display: inline-grid; place-items: center; width: 44px; height: 44px; border-radius: 14px; background: linear-gradient(135deg, #742284, #a13bb8); color: #fff; font-size: 18px; }

    html[data-hp-theme="dark"] .yp-pill, html[data-hp-theme="dark"] .yp-aviso { color: #da8fff; }
    html[data-hp-theme="dark"] .yp-enlace, html[data-hp-theme="dark"] .yp-chip.is-alerta span { color: #fbbf24 !important; }
    html[data-hp-theme="dark"] .yp-enlace.is-ok { color: #4ade80 !important; }
    html[data-hp-theme="dark"] .yp-chip.is-activo { background: rgba(255, 255, 255, .14); }
    html[data-hp-theme="dark"] .yp-codigo, html[data-hp-theme="dark"] .yp-estado.is-nuevo { color: #e3a5f5; }
    html[data-hp-theme="dark"] .yp-tabla tbody tr:nth-child(even) td { background: rgba(255, 255, 255, .03); }

    @media (max-width: 991.98px) {
        .yp-hero { grid-template-columns: 1fr; }
    }
    @media (max-width: 767.98px) {
        .yp-head__title { font-size: 26px; }
        .yp-head__acciones, .yp-head__acciones form { width: 100%; }
        .yp-head__acciones .yp-btn { flex: 1; }
        body.hp-app-shell .hp-main .yp-head__acciones form .yp-btn { width: 100%; }
        .yp-hero { padding: 20px; border-radius: 20px; }
        .yp-hero__total { font-size: 38px; }
        .yp-barra { padding: 12px; }
        .yp-chips { width: 100%; }
        .yp-chip { flex: 1; justify-content: center; padding: 0 8px; }
        .yp-tabla-titulo { padding: 14px 14px 12px; }
        .yp-tabla-wrap { position: relative; }
        .yp-tabla { min-width: 980px; }
        /* Nombre fijo a la izquierda al deslizar la tabla en el celular */
        .yp-tabla .yp-c-n { display: none; }
        .yp-tabla th:nth-child(3), .yp-tabla td:nth-child(3) { position: sticky; left: 0; z-index: 2; background: var(--hp-surface) !important; box-shadow: 6px 0 8px -6px rgba(0, 0, 0, .25); }
        .yp-tabla thead th:nth-child(3) { background: #6a1f7b !important; }
    }
</style>
@endpush

@push('js')
<script>
    // Si llega un Yape mientras se mira el día de hoy, se ofrece actualizar la lista
    (function () {
        const aviso = document.getElementById('yp-aviso');
        if (!aviso || {{ $esHoy ? 'false' : 'true' }}) return;
        let cuantos = 0;
        window.addEventListener('hp:yapes-nuevos', function (e) {
            cuantos += (e.detail || []).length || 1;
            aviso.querySelector('span').textContent = cuantos === 1 ? 'Llegó un Yape nuevo.' : 'Llegaron ' + cuantos + ' Yapes nuevos.';
            aviso.hidden = false;
        });
    })();

    // Texto completo de la notificación de Yape
    (function () {
        const modal = document.getElementById('yp-modal');
        if (!modal) return;
        const texto = document.getElementById('yp-modal-texto');
        let origen = null;
        const cerrar = function () { modal.hidden = true; if (origen) origen.focus(); };
        document.querySelectorAll('.yp-ver').forEach(function (b) {
            b.addEventListener('click', function () {
                origen = b;
                texto.textContent = b.dataset.texto;
                modal.hidden = false;
                modal.querySelector('[data-cerrar]').focus();
            });
        });
        modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('[data-cerrar]')) cerrar(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) cerrar(); });
    })();
</script>
@endpush

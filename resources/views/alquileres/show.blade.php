@extends('layouts.admin')

@section('title', 'Servicio #' . $alquiler->id)
@section('body_class', 'hp-rental-detail')

@php
    $tz = 'America/Lima';
    $cliente = $alquiler->clienteRegistro;
    $estado = strtolower((string) $alquiler->estado);
    $esCumple = (bool) $alquiler->is_cumple;
    $esFidelizacion = (bool) $alquiler->is_loyalty_reward;

    // Horario y progreso de la función
    $fechaServicio = $alquiler->created_at ? \Carbon\Carbon::parse($alquiler->created_at)->timezone($tz) : now($tz);
    $parseHora = function ($value) use ($fechaServicio, $tz) {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($fechaServicio->format('Y-m-d') . ' ' . $value, $tz);
        } catch (\Throwable $e) {
            return null;
        }
    };
    $horaEntrada = $parseHora($alquiler->hora_entrada);
    $horaSalida = $parseHora($alquiler->hora_salida);
    if ($horaEntrada && $horaSalida && $horaSalida->lte($horaEntrada)) {
        $horaSalida->addDay(); // función que cruza la medianoche
    }
    $formatoDuracion = function (int $min) {
        $h = intdiv($min, 60);
        $m = $min % 60;
        return trim(($h ? $h . ' h ' : '') . ($m ? $m . ' min' : '')) ?: '0 min';
    };
    $duracionMinutos = $horaEntrada && $horaSalida ? max($horaEntrada->diffInMinutes($horaSalida, false), 0) : 0;

    $ahora = now($tz);
    $progreso = null;
    $fase = null;
    if ($estado === 'pendiente' && $horaEntrada && $horaSalida && $duracionMinutos > 0) {
        if ($ahora->lt($horaEntrada)) {
            $fase = ['clase' => 'programado', 'texto' => 'Empieza en ' . $formatoDuracion((int) $ahora->diffInMinutes($horaEntrada))];
            $progreso = 0;
        } elseif ($ahora->lt($horaSalida)) {
            $transcurrido = (int) $horaEntrada->diffInMinutes($ahora);
            $fase = ['clase' => 'en-sala', 'texto' => 'En sala · quedan ' . $formatoDuracion((int) $ahora->diffInMinutes($horaSalida))];
            $progreso = min(100, round($transcurrido / $duracionMinutos * 100));
        } else {
            $fase = ['clase' => 'excedido', 'texto' => 'Horario finalizado hace ' . $formatoDuracion((int) $horaSalida->diffInMinutes($ahora)) . ' · pendiente de cobro'];
            $progreso = 100;
        }
    }

    // Consumo
    $ventas = $alquiler->ventas ?? collect();
    $detallesVenta = $ventas->flatMap(fn ($venta) => $venta->detalles->map(fn ($detalle) => [
        'venta_id' => $venta->id,
        'estado' => strtolower((string) $venta->estado),
        'nombre' => $detalle->producto->nombre ?? $detalle->nombre_producto ?? 'Producto',
        'cantidad' => (float) ($detalle->cantidad ?? 0),
        'precio_unitario' => (float) ($detalle->precio_unitario ?? 0),
        'subtotal' => (float) ($detalle->subtotal ?? 0),
    ]));
    $totalVentas = (float) $ventas->sum(fn ($venta) => (float) ($venta->total ?? 0));

    // Finanzas
    $precioBase = (float) ($alquiler->precio_original ?? $alquiler->precio ?? 0);
    $descuentoMonto = (float) ($alquiler->descuento_monto ?? 0);
    $totalServicio = (float) ($alquiler->precio ?? 0);
    $cortesiaMonto = ($esCumple || $esFidelizacion) ? max($precioBase - $totalServicio, 0) : 0;
    $totalEsperado = $totalServicio + $totalVentas;
    $cobros = ($alquiler->cobros ?? collect())->sortByDesc('fecha_cobro');
    $montoRecibido = (float) $cobros->sum(fn ($cobro) => (float) ($cobro->monto ?? 0));
    $vueltoTotal = (float) $cobros->sum(fn ($cobro) => (float) ($cobro->vuelto ?? 0));
    $cobradoNeto = max($montoRecibido - $vueltoTotal, 0);
    $saldoPendiente = $estado === 'cancelado' ? 0 : max($totalEsperado - $cobradoNeto, 0);

    $estadoInfo = [
        'pagado' => ['label' => 'Pagado', 'icon' => 'fa-check-circle'],
        'pendiente' => ['label' => 'En curso', 'icon' => 'fa-hourglass-half'],
        'cancelado' => ['label' => 'Cancelado', 'icon' => 'fa-ban'],
    ][$estado] ?? ['label' => ucfirst($estado ?: 'Registrado'), 'icon' => 'fa-circle'];

    $metodoPago = $alquiler->metodo_pago ?: ($esCumple ? 'cumpleaños' : ($estado === 'pagado' ? 'no registrado' : 'pendiente'));
    $codigoPromo = $alquiler->descuento_codigo ?? $alquiler->promotionCode?->code;
    $puedeLiberar = $estado === 'pendiente';
    $nombreCliente = $cliente?->nombre_completo ?: ($cliente?->nombre ?: $alquiler->cliente);
    $iniciales = collect(preg_split('/\s+/', trim((string) $nombreCliente)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
    $fmt = fn ($v) => 'S/ ' . number_format((float) $v, 2);
@endphp

@section('css')
<style>
    .svc { max-width: 1240px; margin: 0 auto; padding: 24px 16px 40px; }

    .svc-crumb { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; color: var(--hp-muted); font-size: .76rem; }
    .svc .svc-crumb a { color: var(--hp-muted); text-decoration: none; }
    .svc .svc-crumb a:hover { color: var(--hp-primary); }

    .svc-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
    .svc-title { margin: 0 0 8px; color: var(--hp-ink); font-size: 1.55rem; font-weight: 800; line-height: 1.2; overflow-wrap: anywhere; }
    .svc-title small { color: var(--hp-muted); font-size: 1rem; font-weight: 700; }
    .svc-pills { display: flex; flex-wrap: wrap; gap: 6px; }
    .svc-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .svc-actions form { margin: 0; }

    .svc-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: .7rem;
        font-weight: 800;
        white-space: nowrap;
    }
    .svc-pill.pagado { background: var(--hp-success-soft); color: var(--hp-success); }
    .svc-pill.pendiente { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .svc-pill.cancelado { background: var(--hp-surface-2); border-color: var(--hp-border); color: var(--hp-muted); }
    .svc-pill.cumple { background: var(--hp-danger-soft); color: var(--hp-danger); }
    .svc-pill.info { background: var(--hp-info-soft); color: var(--hp-info); }

    .svc .svc-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 40px;
        padding: 0 16px;
        border: 1px solid var(--hp-border);
        border-radius: 10px;
        background: var(--hp-surface);
        color: var(--hp-ink);
        font-size: .82rem;
        font-weight: 700;
        text-decoration: none !important;
        cursor: pointer;
        transition: filter var(--hp-motion);
    }
    .svc .svc-btn:hover { color: var(--hp-ink); filter: brightness(.97); }
    .svc .svc-btn-primary { border-color: var(--hp-primary); background: var(--hp-primary); color: #fff; }
    .svc .svc-btn-primary:hover { color: #fff; }
    .svc .svc-btn-danger { border-color: rgba(var(--hp-danger-rgb), .35); color: var(--hp-danger); }
    .svc .svc-btn-danger:hover { color: var(--hp-danger); background: var(--hp-danger-soft); }

    .svc-alert { display: flex; gap: 10px; margin-bottom: 16px; padding: 12px 14px; border-radius: 12px; font-size: .82rem; }
    .svc-alert.ok { background: var(--hp-success-soft); color: var(--hp-success); }
    .svc-alert.err { background: var(--hp-danger-soft); color: var(--hp-danger); }

    .svc-grid { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 20px; align-items: start; }
    .svc-main { display: flex; flex-direction: column; gap: 20px; min-width: 0; }

    .svc-card { border: 1px solid var(--hp-border); border-radius: var(--hp-radius-lg, 18px); background: var(--hp-surface); box-shadow: var(--hp-shadow); overflow: hidden; }
    .svc-card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 16px 20px; border-bottom: 1px solid var(--hp-border); }
    .svc-card-title { display: flex; align-items: center; gap: 10px; margin: 0; color: var(--hp-ink); font-size: .92rem; font-weight: 800; }
    .svc-card-title i {
        width: 30px; height: 30px;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 9px;
        background: rgba(var(--hp-primary-rgb), .12);
        color: var(--hp-primary);
        font-size: .8rem;
    }
    .svc-card-body { padding: 18px 20px; }
    .svc-count { padding: 2px 9px; border-radius: 999px; background: var(--hp-surface-2); color: var(--hp-muted); font-size: .7rem; font-weight: 800; }

    /* Horario */
    .svc-schedule { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 16px; }
    .svc-time-label { color: var(--hp-muted); font-size: .68rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .svc-time-value { color: var(--hp-ink); font-size: 1.35rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .svc-time-end { text-align: right; }
    .svc-track { position: relative; height: 8px; border-radius: 999px; background: var(--hp-surface-2); border: 1px solid var(--hp-border); overflow: hidden; }
    .svc-track span { position: absolute; inset: 0 auto 0 0; border-radius: 999px; background: var(--hp-primary); }
    .svc-track.excedido span { background: var(--hp-warning); }
    .svc-track-meta { display: flex; justify-content: center; margin-top: 8px; color: var(--hp-muted); font-size: .74rem; font-weight: 700; }
    .svc-phase { display: flex; align-items: center; gap: 8px; margin-top: 14px; padding: 9px 12px; border-radius: 10px; font-size: .78rem; font-weight: 700; }
    .svc-phase.en-sala { background: var(--hp-success-soft); color: var(--hp-success); }
    .svc-phase.programado { background: var(--hp-info-soft); color: var(--hp-info); }
    .svc-phase.excedido { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .svc-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; animation: svcPulse 1.8s infinite; }
    @keyframes svcPulse { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }
    @media (prefers-reduced-motion: reduce) { .svc-dot { animation: none; } }

    /* Datos */
    .svc-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .svc-fact { display: flex; gap: 12px; padding: 16px 20px; border-bottom: 1px solid var(--hp-border); min-width: 0; }
    .svc-fact:nth-child(odd) { border-right: 1px solid var(--hp-border); }
    .svc-fact:nth-last-child(-n+2) { border-bottom: 0; }
    .svc-fact-icon {
        flex: 0 0 38px; width: 38px; height: 38px;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 11px;
        background: var(--hp-surface-2);
        color: var(--hp-muted);
        font-size: .85rem;
        font-weight: 800;
    }
    .svc-fact-label { color: var(--hp-muted); font-size: .68rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    .svc-fact-value { color: var(--hp-ink); font-size: .9rem; font-weight: 800; overflow-wrap: anywhere; }
    .svc-fact-sub { color: var(--hp-muted); font-size: .74rem; }
    .svc-fact-sub span + span::before { content: '·'; margin: 0 6px; }

    /* Tabla consumo */
    .svc-table { width: 100%; margin: 0; border-collapse: collapse; font-size: .8rem; }
    .svc-table th { padding: 10px 14px; background: var(--hp-surface-2); color: var(--hp-muted); font-size: .66rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; border-bottom: 1px solid var(--hp-border); white-space: nowrap; }
    .svc-table td { padding: 12px 14px; border-bottom: 1px solid var(--hp-border); color: var(--hp-ink); vertical-align: middle; }
    .svc-table tbody tr:last-child td { border-bottom: 0; }
    .svc-table tfoot td { background: var(--hp-surface-2); font-weight: 800; border-top: 1px solid var(--hp-border); border-bottom: 0; }
    .svc-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .svc-table .muted { color: var(--hp-muted); }

    .svc-empty { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 30px 16px; color: var(--hp-muted); text-align: center; font-size: .8rem; }
    .svc-empty i { margin-bottom: 6px; color: var(--hp-primary); font-size: 1.5rem; opacity: .6; }
    .svc-empty strong { color: var(--hp-ink); font-size: .88rem; }

    /* Timeline cobros */
    .svc-timeline { list-style: none; margin: 0; padding: 0; }
    .svc-timeline li { position: relative; display: flex; justify-content: space-between; gap: 12px; padding: 0 0 16px 22px; }
    .svc-timeline li:last-child { padding-bottom: 0; }
    .svc-timeline li::before { content: ''; position: absolute; left: 4px; top: 6px; width: 10px; height: 10px; border-radius: 50%; background: var(--hp-success); box-shadow: 0 0 0 3px var(--hp-success-soft); }
    .svc-timeline li::after { content: ''; position: absolute; left: 8px; top: 20px; bottom: 2px; width: 2px; background: var(--hp-border); }
    .svc-timeline li:last-child::after { display: none; }
    .svc-timeline strong { display: block; color: var(--hp-ink); font-size: .86rem; font-variant-numeric: tabular-nums; }
    .svc-timeline small { color: var(--hp-muted); font-size: .72rem; }
    .svc-timeline .vuelto { color: var(--hp-muted); font-size: .74rem; white-space: nowrap; }

    /* Finanzas */
    .svc-side { position: sticky; top: calc(var(--hp-header-height, 70px) + 16px); display: flex; flex-direction: column; gap: 20px; }
    .svc-row { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px dashed var(--hp-border); font-size: .82rem; }
    .svc-row:last-child { border-bottom: 0; }
    .svc-row span:first-child { color: var(--hp-muted); }
    .svc-row span:last-child { color: var(--hp-ink); font-weight: 700; text-align: right; font-variant-numeric: tabular-nums; }
    .svc-row .neg { color: var(--hp-danger) !important; }
    .svc-row.strong span { color: var(--hp-ink) !important; font-weight: 800; }
    .svc-total { display: flex; align-items: baseline; justify-content: space-between; margin: 10px 0 14px; padding: 14px 16px; border-radius: 12px; background: var(--hp-surface-2); }
    .svc-total span { color: var(--hp-muted); font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .svc-total strong { color: var(--hp-ink); font-size: 1.6rem; font-weight: 800; font-variant-numeric: tabular-nums; }
    .svc-saldo { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 14px; padding: 14px 16px; border-radius: 12px; font-weight: 800; }
    .svc-saldo.pendiente { background: var(--hp-warning-soft); color: var(--hp-warning); }
    .svc-saldo.ok { background: var(--hp-success-soft); color: var(--hp-success); }
    .svc-saldo.neutral { background: var(--hp-surface-2); color: var(--hp-muted); }
    .svc-saldo strong { font-size: 1.1rem; font-variant-numeric: tabular-nums; }

    @media (max-width: 1099.98px) {
        .svc-grid { grid-template-columns: 1fr; }
        .svc-side { position: static; }
    }

    @media (max-width: 575.98px) {
        .svc-head { align-items: stretch; }
        .svc-actions { width: 100%; }
        .svc-actions > *, .svc-actions form .svc-btn { flex: 1 1 auto; width: 100%; }
        .svc-actions form { flex: 1 1 auto; }
        .svc-facts { grid-template-columns: 1fr; }
        .svc-fact:nth-child(odd) { border-right: 0; }
        .svc-fact:nth-last-child(2) { border-bottom: 1px solid var(--hp-border); }
        .svc-schedule { grid-template-columns: 1fr 1fr; }
        .svc-schedule .svc-track-wrap { grid-column: 1 / -1; order: 3; }
        .svc-time-value { font-size: 1.15rem; }
        .svc-table .hide-sm { display: none; }
    }
</style>
@stop

@section('content')
<div class="svc">
    <div class="svc-crumb">
        <a href="{{ route('alquileres.index') }}"><i class="fas fa-arrow-left mr-1"></i> Servicios</a>
        <span>/</span>
        <span>#{{ $alquiler->id }}</span>
    </div>

    <div class="svc-head">
        <div>
            <h1 class="svc-title">{{ $alquiler->pelicula?->titulo ?? 'Servicio sin película' }} <small>#{{ $alquiler->id }}</small></h1>
            <div class="svc-pills">
                <span class="svc-pill {{ $estado }}"><i class="fas {{ $estadoInfo['icon'] }}"></i> {{ $estadoInfo['label'] }}</span>
                @if ($esCumple)
                    <span class="svc-pill cumple"><i class="fas fa-birthday-cake"></i> Cumpleaños</span>
                @endif
                @if ($esFidelizacion)
                    <span class="svc-pill info"><i class="fas fa-gift"></i> Fidelización</span>
                @endif
                @if ($codigoPromo)
                    <span class="svc-pill info"><i class="fas fa-ticket-alt"></i> {{ $codigoPromo }}</span>
                @endif
            </div>
        </div>

        <div class="svc-actions">
            @if ($puedeLiberar)
                @canany(['services.edit', 'services.charge'])
                    <form method="POST" action="{{ route('alquileres.liberar', $alquiler->id) }}" id="formLiberar">
                        @csrf
                        <button type="submit" class="svc-btn svc-btn-danger"><i class="fas fa-door-open"></i> Liberar sala</button>
                    </form>
                @endcanany
            @endif
            @can('services.edit')
                <a href="{{ route('alquileres.edit', $alquiler->id) }}" class="svc-btn"><i class="fas fa-pen"></i> Editar</a>
            @endcan
            @can('services.view')
                <a href="{{ route('ticket.pdf', $alquiler->id) }}" class="svc-btn svc-btn-primary" target="_blank" rel="noopener"><i class="fas fa-print"></i> Imprimir ticket</a>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div class="svc-alert ok"><i class="fas fa-check-circle mt-1"></i> {{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="svc-alert err"><i class="fas fa-exclamation-circle mt-1"></i> {{ $errors->first() }}</div>
    @endif

    <div class="svc-grid">
        <div class="svc-main">
            {{-- Horario --}}
            <section class="svc-card">
                <div class="svc-card-head">
                    <h2 class="svc-card-title"><i class="far fa-clock"></i> Horario de la función</h2>
                    <span class="svc-count">{{ $fechaServicio->translatedFormat('d M Y') }}</span>
                </div>
                <div class="svc-card-body">
                    <div class="svc-schedule">
                        <div>
                            <div class="svc-time-label">Entrada</div>
                            <div class="svc-time-value">{{ $horaEntrada?->format('h:i A') ?? '—' }}</div>
                        </div>
                        <div class="svc-track-wrap">
                            <div class="svc-track {{ $fase['clase'] ?? '' }}"><span style="width: {{ $progreso ?? ($estado === 'pagado' ? 100 : 0) }}%"></span></div>
                            <div class="svc-track-meta"><i class="fas fa-stopwatch mr-1"></i> {{ $formatoDuracion($duracionMinutos) }}</div>
                        </div>
                        <div class="svc-time-end">
                            <div class="svc-time-label">Salida</div>
                            <div class="svc-time-value">{{ $horaSalida?->format('h:i A') ?? '—' }}</div>
                        </div>
                    </div>
                    @if ($fase)
                        <div class="svc-phase {{ $fase['clase'] }}">
                            @if ($fase['clase'] === 'en-sala')<span class="svc-dot"></span>@else<i class="fas {{ $fase['clase'] === 'excedido' ? 'fa-exclamation-triangle' : 'fa-calendar-check' }}"></i>@endif
                            {{ $fase['texto'] }}
                        </div>
                    @endif
                </div>
            </section>

            {{-- Datos del servicio --}}
            <section class="svc-card">
                <div class="svc-facts">
                    <div class="svc-fact">
                        <span class="svc-fact-icon"><i class="fas fa-film"></i></span>
                        <div>
                            <div class="svc-fact-label">Película</div>
                            <div class="svc-fact-value">{{ $alquiler->pelicula?->titulo ?? 'No registrada' }}</div>
                            <div class="svc-fact-sub">
                                @if ($alquiler->pelicula?->formato)<span>{{ $alquiler->pelicula->formato }}</span>@endif
                                @if ($alquiler->pelicula?->duracion)<span>{{ $alquiler->pelicula->duracion }} min</span>@endif
                                <span>{{ ucfirst((string) ($alquiler->pelicula?->estado ?: 'sin estado')) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="svc-fact">
                        <span class="svc-fact-icon"><i class="fas {{ $alquiler->sala?->tipo === 'VIP' ? 'fa-crown' : 'fa-couch' }}"></i></span>
                        <div>
                            <div class="svc-fact-label">Sala</div>
                            <div class="svc-fact-value">{{ $alquiler->sala ? trim(($alquiler->sala->tipo === 'VIP' ? 'VIP ' : '') . $alquiler->sala->nombre) : 'No registrada' }}</div>
                            <div class="svc-fact-sub">
                                @if ($alquiler->sala?->tipo)<span>{{ $alquiler->sala->tipo }}</span>@endif
                                @if ($alquiler->sala?->capacidad)<span>{{ $alquiler->sala->capacidad }} personas</span>@endif
                                <span>{{ ucfirst((string) ($alquiler->sala?->estado ?: 'sin estado')) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="svc-fact">
                        <span class="svc-fact-icon">{{ $iniciales }}</span>
                        <div>
                            <div class="svc-fact-label">Cliente</div>
                            <div class="svc-fact-value">{{ $nombreCliente }}</div>
                            <div class="svc-fact-sub">
                                @if ($cliente)
                                    <span>DNI {{ $cliente->dni ?: '—' }}</span>
                                    @if ($cliente->telefono)<span><a href="tel:{{ $cliente->telefono }}">{{ $cliente->telefono }}</a></span>@endif
                                    @if ($cliente->fecha_nacimiento)<span><i class="fas fa-birthday-cake mr-1"></i>{{ \Carbon\Carbon::parse($cliente->fecha_nacimiento)->format('d/m/Y') }}</span>@endif
                                @else
                                    <span>Cliente no registrado en la base</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="svc-fact">
                        <span class="svc-fact-icon"><i class="fas fa-user-tie"></i></span>
                        <div>
                            <div class="svc-fact-label">Registrado por</div>
                            <div class="svc-fact-value">{{ $alquiler->registradoPor?->name ?? 'Sistema' }}</div>
                            <div class="svc-fact-sub">
                                <span>{{ $fechaServicio->format('d/m/Y h:i A') }}</span>
                                @if ($alquiler->updated_at && $alquiler->updated_at->ne($alquiler->created_at))
                                    <span title="Última actualización">Editado {{ $alquiler->updated_at->timezone($tz)->format('d/m h:i A') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Consumo --}}
            <section class="svc-card">
                <div class="svc-card-head">
                    <h2 class="svc-card-title"><i class="fas fa-hamburger"></i> Consumo de productos</h2>
                    <span class="svc-count">{{ $detallesVenta->count() }} {{ $detallesVenta->count() === 1 ? 'ítem' : 'ítems' }}</span>
                    @can('sales.create')
                        @if ($alquiler->admiteConsumo())
                            <a href="{{ route('ventas.crear', ['alquiler' => $alquiler->id]) }}" class="svc-btn"><i class="fas fa-plus"></i> Agregar productos</a>
                        @endif
                    @endcan
                </div>
                @if ($detallesVenta->isEmpty())
                    <div class="svc-empty">
                        <i class="fas fa-box-open"></i>
                        <strong>Sin productos asociados</strong>
                        <span>No se registraron compras de confitería para este servicio.</span>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="svc-table">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="hide-sm">Venta</th>
                                    <th>Estado</th>
                                    <th class="num">Cant.</th>
                                    <th class="num hide-sm">P. unit.</th>
                                    <th class="num">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($detallesVenta as $detalle)
                                    <tr>
                                        <td><strong>{{ $detalle['nombre'] }}</strong></td>
                                        <td class="muted hide-sm">#{{ $detalle['venta_id'] }}</td>
                                        <td>
                                            <span class="svc-pill {{ $detalle['estado'] === 'pagado' ? 'pagado' : 'pendiente' }}">
                                                {{ $detalle['estado'] === 'pagado' ? 'Pagado' : 'Pendiente' }}
                                            </span>
                                        </td>
                                        <td class="num">{{ rtrim(rtrim(number_format($detalle['cantidad'], 2), '0'), '.') }}</td>
                                        <td class="num muted hide-sm">{{ $fmt($detalle['precio_unitario']) }}</td>
                                        <td class="num"><strong>{{ $fmt($detalle['subtotal']) }}</strong></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                @if ($ventas->sum(fn ($venta) => (float) $venta->descuento_monto) > 0)
                                    <tr>
                                        <td colspan="3">Descuento por cupón</td>
                                        <td class="hide-sm"></td>
                                        <td class="hide-sm"></td>
                                        <td class="num">− {{ $fmt($ventas->sum(fn ($venta) => (float) $venta->descuento_monto)) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td colspan="3">Total consumo</td>
                                    <td class="hide-sm"></td>
                                    <td class="hide-sm"></td>
                                    <td class="num">{{ $fmt($totalVentas) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <aside class="svc-side">
            {{-- Finanzas --}}
            <section class="svc-card">
                <div class="svc-card-head">
                    <h2 class="svc-card-title"><i class="fas fa-wallet"></i> Resumen de pago</h2>
                </div>
                <div class="svc-card-body">
                    <div class="svc-row"><span>Alquiler de sala</span><span>{{ $fmt($precioBase) }}</span></div>
                    @if ($descuentoMonto > 0)
                        <div class="svc-row"><span>Descuento{{ $codigoPromo ? ' (' . $codigoPromo . ')' : '' }}</span><span class="neg">− {{ $fmt($descuentoMonto) }}</span></div>
                    @endif
                    @if ($cortesiaMonto > 0)
                        <div class="svc-row"><span>{{ $esCumple ? 'Cortesía cumpleaños' : 'Visita gratis' }}</span><span class="neg">− {{ $fmt($cortesiaMonto) }}</span></div>
                    @endif
                    <div class="svc-row"><span>Consumo de productos</span><span>{{ $fmt($totalVentas) }}</span></div>

                    <div class="svc-total"><span>Total</span><strong>{{ $fmt($totalEsperado) }}</strong></div>

                    <div class="svc-row"><span>Recibido</span><span>{{ $fmt($montoRecibido) }}</span></div>
                    @if ($vueltoTotal > 0)
                        <div class="svc-row"><span>Vuelto entregado</span><span class="neg">− {{ $fmt($vueltoTotal) }}</span></div>
                    @endif
                    <div class="svc-row"><span>Método de pago</span><span>{{ ucfirst($metodoPago) }}</span></div>

                    @if ($estado === 'cancelado')
                        <div class="svc-saldo neutral"><span><i class="fas fa-ban mr-1"></i> Servicio cancelado</span><strong>{{ $fmt($cobradoNeto) }}</strong></div>
                    @elseif ($saldoPendiente > 0)
                        <div class="svc-saldo pendiente"><span><i class="fas fa-hourglass-half mr-1"></i> Saldo pendiente</span><strong>{{ $fmt($saldoPendiente) }}</strong></div>
                    @else
                        <div class="svc-saldo ok"><span><i class="fas fa-check-circle mr-1"></i> Pagado completo</span><strong>{{ $fmt($cobradoNeto) }}</strong></div>
                    @endif
                </div>
            </section>

            {{-- Cobros --}}
            <section class="svc-card">
                <div class="svc-card-head">
                    <h2 class="svc-card-title"><i class="fas fa-receipt"></i> Historial de cobros</h2>
                    <span class="svc-count">{{ $cobros->count() }}</span>
                </div>
                <div class="svc-card-body">
                    @if ($cobros->isEmpty())
                        <div class="svc-empty" style="padding: 10px 0;">
                            <span>Aún no se registran cobros.</span>
                        </div>
                    @else
                        <ul class="svc-timeline">
                            @foreach ($cobros as $cobro)
                                <li>
                                    <div>
                                        <strong>{{ $fmt($cobro->monto) }}</strong>
                                        <small>{{ optional($cobro->fecha_cobro)->timezone($tz)->format('d/m/Y h:i A') }} · {{ $cobro->registradoPor?->name ?? 'Sistema' }}</small>
                                    </div>
                                    @if ((float) $cobro->vuelto > 0)
                                        <span class="vuelto">Vuelto {{ $fmt($cobro->vuelto) }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
@stop

@section('js')
<script>
    $(function () {
        $('#formLiberar').on('submit', function (e) {
            const form = this;
            e.preventDefault();
            const mensaje = 'Se cancelará el servicio y la sala y la película quedarán disponibles.';

            if (window.Swal) {
                Swal.fire({
                    title: '¿Liberar la sala?',
                    text: mensaje,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, liberar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--hp-danger').trim() || '#dc4c5d',
                }).then((r) => { if (r.isConfirmed) form.submit(); });
            } else if (confirm('¿Liberar la sala? ' + mensaje)) {
                form.submit();
            }
        });
    });
</script>
@stop

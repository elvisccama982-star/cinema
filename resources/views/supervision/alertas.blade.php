@extends('layouts.admin')

@section('title', 'Alertas operativas')

@section('content')
@php
    $hoy = now('America/Lima')->startOfDay();
    $diasHasta = fn ($producto) => (int) abs($hoy->diffInDays(\Carbon\Carbon::parse($producto->fecha_vencimiento)->startOfDay()));
    $fecha = fn ($producto) => \Carbon\Carbon::parse($producto->fecha_vencimiento)->format('d/m/Y');
    $plural = fn (int $n, string $uno, string $varios) => $n . ' ' . ($n === 1 ? $uno : $varios);

    $cajas = $alertas['cajas_extensas'];
    $agotados = $alertas['productos_stock_bajo']->filter(fn ($p) => (int) $p->stock <= 0)->count();
    $operativas = $resumen['vencidos'] + $resumen['stock_bajo'] + $resumen['por_vencer'] + $resumen['caja_extensa'];
    $urgente = $resumen['vencidos'] > 0 || $agotados > 0 || $cajas->isNotEmpty();

    $partes = array_filter([
        $resumen['vencidos'] ? $plural($resumen['vencidos'], 'producto vencido', 'productos vencidos') : null,
        $cajas->count() === 1 ? 'caja abierta hace ' . $cajas->first()->duracion : ($cajas->count() > 1 ? $cajas->count() . ' cajas abiertas de más' : null),
        $resumen['stock_bajo'] ? $plural($resumen['stock_bajo'], 'con stock bajo', 'con stock bajo') : null,
        $resumen['por_vencer'] ? $plural($resumen['por_vencer'], 'por vencer', 'por vencer') : null,
    ]);

    $tarjetas = [
        ['#al-vencidos', 'Vencidos', $resumen['vencidos'], 'red', 'bi-x-octagon-fill'],
        ['#al-caja', 'Caja extendida', $resumen['caja_extensa'], 'indigo', 'bi-clock-history'],
        ['#al-stock', 'Stock bajo', $resumen['stock_bajo'], 'orange', 'bi-box-seam-fill'],
        ['#al-vencer', 'Por vencer', $resumen['por_vencer'], 'yellow', 'bi-hourglass-split'],
        ['#al-permisos', 'Permisos altos', $resumen['permisos_altos'], 'purple', 'bi-shield-fill-exclamation'],
        ['#al-inactivos', 'Inactivos', $resumen['inactivos'], 'gray', 'bi-person-fill-slash'],
    ];

    $abrirModal = session('error') || $errors->any();
@endphp

<div class="al">
    <header class="al-head">
        <div>
            <span class="al-head__eyebrow"><i class="bi bi-bell-fill"></i> Supervisión</span>
            <h1 class="al-head__title">Alertas operativas</h1>
            <p class="al-head__sub">Inventario, turnos de caja y accesos que conviene revisar.</p>
        </div>
        <div class="al-head__actions">
            <a href="{{ route('supervision.panel') }}" class="al-btn al-btn--plain"><i class="bi bi-grid-1x2-fill"></i> Panel</a>
            <button type="button" class="al-btn al-btn--primary" data-toggle="modal" data-target="#alertMailModal"><i class="bi bi-envelope-fill"></i> Enviar resumen</button>
        </div>
    </header>

    @if (session('success'))
        <div class="al-flash" role="status"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>
    @endif

    {{-- Estado general --}}
    <section class="al-status al-status--{{ $operativas === 0 ? 'ok' : ($urgente ? 'danger' : 'warn') }}">
        <span class="al-status__icon"><i class="bi {{ $operativas === 0 ? 'bi-check-lg' : 'bi-exclamation-lg' }}"></i></span>
        <div>
            @if ($operativas === 0)
                <h2>Todo en orden</h2>
                <p>Sin problemas de inventario ni de caja en este momento.</p>
            @else
                <h2>{{ $plural($operativas, 'alerta necesita', 'alertas necesitan') }} atención</h2>
                <p>{{ ucfirst(implode(' · ', $partes)) }}</p>
            @endif
        </div>
    </section>

    {{-- Resumen --}}
    <nav class="al-stats" aria-label="Resumen de alertas">
        @foreach ($tarjetas as [$destino, $nombre, $valor, $color, $icono])
            <a href="{{ $destino }}" class="al-stat {{ $valor === 0 ? 'is-zero' : '' }}">
                <span class="al-sq al-sq--{{ $valor === 0 ? 'gray' : $color }}"><i class="bi {{ $icono }}"></i></span>
                <strong>{{ $valor }}</strong>
                <small>{{ $nombre }}</small>
            </a>
        @endforeach
    </nav>

    <h2 class="al-section">Inventario y caja</h2>
    <div class="al-grid">
        {{-- Vencidos --}}
        <section class="al-card" id="al-vencidos">
            <header class="al-card__head">
                <span class="al-sq al-sq--{{ $resumen['vencidos'] ? 'red' : 'gray' }}"><i class="bi bi-x-octagon-fill"></i></span>
                <div>
                    <h3>Productos vencidos</h3>
                    <p>Retíralos de la venta.</p>
                </div>
                @if ($resumen['vencidos'])
                    <a href="{{ route('productos.index', ['vencimiento' => 'vencidos']) }}" class="al-card__link">Ver en productos</a>
                @endif
            </header>
            <div class="al-list">
                @forelse ($alertas['productos_vencidos'] as $producto)
                    @include('supervision.partials.alert-product', [
                        'detalle' => 'Venció el ' . $fecha($producto) . ' · stock: ' . (int) $producto->stock,
                        'etiqueta' => 'Hace ' . $plural($diasHasta($producto), 'día', 'días'),
                        'tono' => 'red',
                    ])
                @empty
                    <p class="al-empty"><i class="bi bi-check-circle-fill"></i> No hay productos vencidos.</p>
                @endforelse
            </div>
        </section>

        {{-- Caja --}}
        <section class="al-card" id="al-caja">
            <header class="al-card__head">
                <span class="al-sq al-sq--{{ $cajas->isNotEmpty() ? 'indigo' : 'gray' }}"><i class="bi bi-clock-history"></i></span>
                <div>
                    <h3>Caja extendida</h3>
                    <p>Abierta {{ $cashHoursThreshold }} horas o más.</p>
                </div>
                @if ($cajas->isNotEmpty())
                    @can('cash.close')
                        <a href="{{ route('caja.cierre') }}" class="al-card__link">Ir al cierre</a>
                    @endcan
                @endif
            </header>
            @forelse ($cajas as $caja)
                <div class="al-cash">
                    <div class="al-cash__time">
                        <strong>{{ $caja->duracion }}</strong>
                        <small>abierta · ticket #{{ $caja->ticket }}</small>
                    </div>
                    <dl class="al-cash__data">
                        <div><dt>Responsable</dt><dd>{{ $caja->usuario }}</dd></div>
                        <div><dt>Apertura</dt><dd>{{ $caja->desde->format('d/m/Y h:i A') }}</dd></div>
                        <div><dt>Monto inicial</dt><dd>S/ {{ number_format($caja->monto_apertura, 2) }}</dd></div>
                    </dl>
                </div>
            @empty
                <div class="al-list"><p class="al-empty"><i class="bi bi-check-circle-fill"></i> Ningún turno fuera de tiempo.</p></div>
            @endforelse
        </section>

        {{-- Stock bajo --}}
        <section class="al-card" id="al-stock">
            <header class="al-card__head">
                <span class="al-sq al-sq--{{ $resumen['stock_bajo'] ? 'orange' : 'gray' }}"><i class="bi bi-box-seam-fill"></i></span>
                <div>
                    <h3>Stock bajo</h3>
                    <p>Menos de {{ $stockThreshold }} unidades.</p>
                </div>
            </header>
            <div class="al-list">
                @forelse ($alertas['productos_stock_bajo'] as $producto)
                    @php $stock = (int) $producto->stock; @endphp
                    @include('supervision.partials.alert-product', [
                        'detalle' => $producto->categoria->nombre ?? 'Sin categoría',
                        'etiqueta' => $stock <= 0 ? 'Agotado' : $plural($stock, 'unidad', 'unidades'),
                        'tono' => $stock <= 1 ? 'red' : 'orange',
                    ])
                @empty
                    <p class="al-empty"><i class="bi bi-check-circle-fill"></i> Inventario con stock suficiente.</p>
                @endforelse
            </div>
        </section>

        {{-- Por vencer --}}
        <section class="al-card" id="al-vencer">
            <header class="al-card__head">
                <span class="al-sq al-sq--{{ $resumen['por_vencer'] ? 'yellow' : 'gray' }}"><i class="bi bi-hourglass-split"></i></span>
                <div>
                    <h3>Por vencer</h3>
                    <p>En los próximos {{ $expiryDays }} días.</p>
                </div>
            </header>
            <div class="al-list">
                @forelse ($alertas['productos_por_vencer'] as $producto)
                    @php $dias = $diasHasta($producto); @endphp
                    @include('supervision.partials.alert-product', [
                        'detalle' => 'Vence el ' . $fecha($producto) . ' · stock: ' . (int) $producto->stock,
                        'etiqueta' => $dias === 0 ? 'Vence hoy' : ($dias === 1 ? 'Vence mañana' : 'En ' . $dias . ' días'),
                        'tono' => $dias <= 3 ? 'red' : 'orange',
                    ])
                @empty
                    <p class="al-empty"><i class="bi bi-check-circle-fill"></i> Sin vencimientos cercanos.</p>
                @endforelse
            </div>
        </section>
    </div>

    <h2 class="al-section">Usuarios y accesos</h2>
    <div class="al-grid al-grid--3">
        {{-- Permisos altos --}}
        <section class="al-card" id="al-permisos">
            <header class="al-card__head">
                <span class="al-sq al-sq--{{ $resumen['permisos_altos'] ? 'purple' : 'gray' }}"><i class="bi bi-shield-fill-exclamation"></i></span>
                <div>
                    <h3>Permisos altos</h3>
                    <p>Administradores o {{ $highPermissionThreshold }} permisos o más.</p>
                </div>
            </header>
            <div class="al-list">
                @forelse ($alertas['usuarios_permisos_altos'] as $usuario)
                    @include('supervision.partials.alert-user', [
                        'detalle' => $usuario->email . ' · ' . $usuario->roles,
                        'etiqueta' => $plural($usuario->permissions_count, 'permiso', 'permisos'),
                        'tono' => 'purple',
                    ])
                @empty
                    <p class="al-empty"><i class="bi bi-check-circle-fill"></i> Ninguna cuenta con acceso elevado.</p>
                @endforelse
            </div>
        </section>

        {{-- Inactivos --}}
        <section class="al-card" id="al-inactivos">
            <header class="al-card__head">
                <span class="al-sq al-sq--gray"><i class="bi bi-person-fill-slash"></i></span>
                <div>
                    <h3>Inactivos</h3>
                    <p>Más de {{ $inactiveDays }} días sin ingresar.</p>
                </div>
            </header>
            <div class="al-list">
                @forelse ($alertas['usuarios_inactivos'] as $usuario)
                    @include('supervision.partials.alert-user', [
                        'detalle' => $usuario->email . ' · último ingreso ' . $usuario->last_login_at->format('d/m/Y'),
                        'etiqueta' => $plural($usuario->dias_sin_ingresar, 'día', 'días'),
                        'tono' => 'gray',
                    ])
                @empty
                    <p class="al-empty"><i class="bi bi-check-circle-fill"></i> Todas las cuentas tienen actividad reciente.</p>
                @endforelse
            </div>
        </section>

        {{-- Sin ingreso --}}
        <section class="al-card" id="al-sin-ingreso">
            <header class="al-card__head">
                <span class="al-sq al-sq--gray"><i class="bi bi-person-fill-exclamation"></i></span>
                <div>
                    <h3>Nunca ingresaron</h3>
                    <p>Cuentas activas sin ningún acceso.</p>
                </div>
            </header>
            <div class="al-list">
                @forelse ($alertas['usuarios_sin_historial'] as $usuario)
                    @include('supervision.partials.alert-user', ['detalle' => $usuario->email])
                @empty
                    <p class="al-empty"><i class="bi bi-check-circle-fill"></i> Todas las cuentas ya ingresaron.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>

<div class="modal fade" id="alertMailModal" tabindex="-1" role="dialog" aria-labelledby="alertMailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('supervision.alertas.email') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="alertMailTitle">Enviar resumen de alertas</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    @if ($abrirModal)
                        <div class="al-form-error" role="alert">
                            <i class="bi bi-exclamation-circle-fill"></i>
                            <span>{{ session('error') ?: $errors->first() }}</span>
                        </div>
                    @endif
                    <div class="form-group">
                        <label for="alDestinatario">Correo de destino</label>
                        <input type="email" id="alDestinatario" name="destinatario" value="{{ old('destinatario') }}" class="form-control" placeholder="correo@dominio.com" autocomplete="email" required list="destinos-correo" autocomplete="off">
                        @include('emails.partials.destinos', ['accion' => 'supervision.alerts_emailed'])
                    </div>
                    <div class="form-group">
                        <label for="alObservacion">Nota (opcional)</label>
                        <input type="text" id="alObservacion" name="observacion" value="{{ old('observacion') }}" class="form-control" placeholder="Ej. Resumen para el supervisor" minlength="8" maxlength="255">
                    </div>
                    <div class="form-group mb-0">
                        <label for="alCodigo">Código admin</label>
                        <input type="password" id="alCodigo" name="codigo_admin" class="form-control" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Enviar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@push('css')
<style>
    .al {
        --al-red: #d70015;
        --al-orange: #c25e00;
        --al-yellow: #a05a00;
        --al-purple: #8944ab;
        --al-green: #248a3d;
        max-width: 1400px;
        margin: 0 auto;
        padding: 4px 0 32px;
    }
    html[data-hp-theme="dark"] .al {
        --al-red: #ff6961;
        --al-orange: #ffb340;
        --al-yellow: #ffd426;
        --al-purple: #da8fff;
        --al-green: #30d158;
    }

    .al-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
    .al-head__eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .al-head__title { margin: 2px 0; color: var(--hp-ink); font-size: 30px; font-weight: 700; letter-spacing: -.02em; }
    .al-head__sub { margin: 0; color: var(--hp-muted); font-size: 14.5px; }
    .al-head__actions { display: flex; flex-wrap: wrap; gap: 8px; }

    body.hp-app-shell .hp-main .al-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    body.hp-app-shell .hp-main .al-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .al-btn--plain { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }

    .al-flash { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; background: rgba(52, 199, 89, .14); color: var(--al-green); font-size: 14px; font-weight: 600; }

    /* Estado general */
    .al-status { display: flex; align-items: center; gap: 14px; margin-bottom: 14px; padding: 16px 18px; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .al-status h2 { margin: 0; color: var(--hp-ink); font-size: 18px; font-weight: 700; letter-spacing: -.01em; }
    .al-status p { margin: 2px 0 0; color: var(--hp-muted); font-size: 14px; }
    .al-status__icon { flex: none; display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%; color: #fff; font-size: 22px; }
    .al-status--danger .al-status__icon { background: var(--ios-red, #ff3b30); }
    .al-status--warn .al-status__icon { background: var(--ios-orange, #ff9500); }
    .al-status--ok .al-status__icon { background: var(--ios-green, #34c759); }

    /* Resumen */
    .al-stats { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 24px; }
    .al-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); column-gap: 11px; align-items: center; padding: 13px 14px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); text-decoration: none !important; transition: transform .15s ease; }
    .al-stat:hover { transform: translateY(-1px); }
    .al-stat .al-sq { grid-row: span 2; }
    .al-stat strong { color: var(--hp-ink); font-size: 22px; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .al-stat small { color: var(--hp-muted); font-size: 12.5px; line-height: 1.2; }
    .al-stat.is-zero strong { color: var(--hp-muted); }

    .al-sq { flex: none; display: inline-grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; color: #fff; font-size: 15px; }
    .al-sq--red { background: var(--ios-red, #ff3b30); }
    .al-sq--orange { background: var(--ios-orange, #ff9500); }
    .al-sq--yellow { background: #e6a700; }
    .al-sq--indigo { background: var(--ios-indigo, #5856d6); }
    .al-sq--purple { background: var(--ios-purple, #af52de); }
    .al-sq--gray { background: #8e8e93; }

    .al-section { margin: 0 0 10px 4px; color: var(--hp-ink); font-size: 17px; font-weight: 700; letter-spacing: -.01em; }
    .al-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 26px; align-items: start; }
    .al-grid--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); margin-bottom: 0; }

    /* Tarjetas */
    .al-card { overflow: hidden; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); scroll-margin-top: 90px; }
    .al-card:target { outline: 2px solid rgba(var(--hp-primary-rgb), .55); outline-offset: 1px; }
    .al-card__head { display: flex; align-items: center; gap: 11px; padding: 14px 16px; border-bottom: 1px solid var(--hp-border); }
    .al-card__head > div { flex: 1; min-width: 0; }
    .al-card__head h3 { margin: 0; color: var(--hp-ink); font-size: 15.5px; font-weight: 650; }
    .al-card__head p { margin: 1px 0 0; color: var(--hp-muted); font-size: 12.5px; }
    .al-card__link { flex: none; color: var(--hp-primary) !important; font-size: 13px; font-weight: 600; text-decoration: none !important; }
    .al-card__link:hover { text-decoration: underline !important; }

    .al-list { max-height: 344px; overflow-y: auto; padding: 5px; scrollbar-width: thin; scrollbar-color: rgba(120, 120, 128, .45) transparent; }
    .al-row { display: flex; align-items: center; gap: 11px; padding: 8px 10px; border-radius: 12px; color: inherit !important; text-decoration: none !important; }
    a.al-row:hover { background: rgba(var(--hp-primary-rgb), .08); }
    .al-row__copy { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .al-row__copy strong { overflow: hidden; color: var(--hp-ink); font-size: 14px; font-weight: 600; white-space: nowrap; text-overflow: ellipsis; }
    .al-row__copy small { color: var(--hp-muted); font-size: 12.5px; line-height: 1.3; overflow-wrap: anywhere; }
    .al-row__go { flex: none; color: var(--hp-muted); font-size: 12px; opacity: .6; }

    .al-thumb { position: relative; flex: none; display: grid; place-items: center; width: 38px; height: 38px; overflow: hidden; border-radius: 10px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 14px; font-weight: 650; }
    .al-thumb img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; background: var(--hp-surface); }
    .al-thumb--round { border-radius: 50%; }

    .al-pill { flex: none; padding: 3px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .al-pill--red { background: rgba(255, 59, 48, .13); color: var(--al-red); }
    .al-pill--orange { background: rgba(255, 149, 0, .15); color: var(--al-orange); }
    .al-pill--purple { background: rgba(175, 82, 222, .13); color: var(--al-purple); }
    .al-pill--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }

    .al-empty { display: flex; align-items: center; justify-content: center; gap: 7px; margin: 0; padding: 22px 12px; color: var(--hp-muted); font-size: 13.5px; text-align: center; }
    .al-empty i { color: var(--ios-green, #34c759); }

    /* Caja */
    .al-cash + .al-cash { border-top: 1px solid var(--hp-border); }
    .al-cash { display: flex; flex-wrap: wrap; gap: 14px 24px; padding: 16px; }
    .al-cash__time { flex: 0 0 auto; display: flex; flex-direction: column; }
    .al-cash__time strong { color: var(--hp-ink); font-size: 28px; font-weight: 700; line-height: 1.15; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .al-cash__time small { color: var(--hp-muted); font-size: 12.5px; }
    .al-cash__data { flex: 1 1 220px; min-width: 0; margin: 0; }
    .al-cash__data > div { display: flex; justify-content: space-between; gap: 14px; padding: 6px 0; border-bottom: 1px solid var(--hp-border); font-size: 13.5px; }
    .al-cash__data > div:last-child { border-bottom: 0; }
    .al-cash__data dt { color: var(--hp-muted); font-weight: 400; }
    .al-cash__data dd { margin: 0; color: var(--hp-ink); font-weight: 600; text-align: right; }

    .al-form-error { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 14px; padding: 10px 12px; border-radius: 12px; background: rgba(255, 59, 48, .12); color: #d70015; font-size: 13.5px; font-weight: 500; }
    html[data-hp-theme="dark"] .al-form-error { color: #ff6961; }

    /* En tres columnas el correo se cortaría, y es lo que distingue a las cuentas */
    @media (max-width: 1599.98px) {
        .al-grid--3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .al-grid--3 > #al-permisos { grid-column: 1 / -1; }
    }
    @media (max-width: 1199.98px) {
        .al-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .al-head__title { font-size: 26px; }
        .al-head__actions, .al-head__actions .al-btn { width: 100%; }
        .al-grid, .al-grid--3 { grid-template-columns: minmax(0, 1fr); }
        .al-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (prefers-reduced-motion: reduce) {
        .al-stat { transition: none; }
    }
</style>
@endpush

@if ($abrirModal)
    @push('js')
    <script>
        jQuery(function () { jQuery('#alertMailModal').modal('show'); });
    </script>
    @endpush
@endif

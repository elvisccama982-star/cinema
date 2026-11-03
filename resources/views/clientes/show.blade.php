@extends('layouts.admin')

@section('title', 'Ficha de cliente')

@section('content')
@php
    $hoy = now('America/Lima');
    $nombre = $cliente->nombre_completo ?: $cliente->nombre;
    $iniciales = collect(preg_split('/\s+/', trim($nombre)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
    $nac = $cliente->fecha_nacimiento;
    $cumpleHoy = $nac?->isBirthday($hoy);
    $digits = preg_replace('/\D+/', '', (string) $cliente->telefono);
    $whatsapp = strlen($digits) >= 9 ? 'https://wa.me/' . (strlen($digits) === 9 ? '51' . $digits : $digits) : null;
    $esFrecuente = $metrics['total_servicios'] >= 3;
    $diasSinVisita = $metrics['ultima_visita'] ? (int) $metrics['ultima_visita']->diffInDays($hoy) : null;
    $esInactivo = $diasSinVisita === null || $diasSinVisita >= 90;
    $emailReal = $cliente->email && ! str_ends_with((string) $cliente->email, '@cliente.local');
    $edad = $nac ? (int) $nac->diffInYears($hoy) : null;
    $proximoCumple = null;
    if ($nac && ! $cumpleHoy) {
        $proximo = $nac->copy()->year($hoy->year);
        if ($proximo->lt($hoy->copy()->startOfDay())) { $proximo->addYear(); }
        $proximoCumple = (int) $hoy->copy()->startOfDay()->diffInDays($proximo);
    }
    $req = (int) ($loyaltyStatus['required_visits'] ?? 5);
    $progreso = (int) ($loyaltyStatus['cycle_progress'] ?? 0);
    $premios = (int) ($loyaltyStatus['available_rewards'] ?? 0);
    $pctServicios = $metrics['gasto_total'] > 0 ? round($metrics['gasto_servicios'] * 100 / $metrics['gasto_total']) : 0;
@endphp

<div class="cs">
    <a href="{{ route('clientes.index') }}" class="cs-back"><i class="fas fa-chevron-left"></i> Clientes</a>

    @if (session('success'))
        <div class="cs-toast cs-toast--ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="cs-toast cs-toast--err"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="cs-toast cs-toast--err"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
    @endif

    {{-- Cabecera tipo contacto --}}
    <section class="cs-hero">
        <span class="cs-hero__avatar">{{ $iniciales }}</span>
        <h1 class="cs-hero__name">{{ $nombre }}</h1>
        <div class="cs-hero__tags">
            @if ($cumpleHoy)<span class="cs-chip cs-chip--white"><i class="fas fa-birthday-cake"></i> Cumple hoy</span>@endif
            @if ($premios > 0)<span class="cs-chip cs-chip--white"><i class="fas fa-gift"></i> {{ $premios }} {{ $premios === 1 ? 'visita gratis' : 'visitas gratis' }}</span>@endif
            @if ($metrics['servicios_pendientes'] > 0)<span class="cs-chip"><i class="fas fa-play"></i> En sala ahora</span>@endif
            @if ($esFrecuente)<span class="cs-chip"><i class="fas fa-star"></i> Frecuente</span>@endif
            @if ($esInactivo && $metrics['total_servicios'] > 0)<span class="cs-chip"><i class="fas fa-user-clock"></i> Sin venir hace {{ $diasSinVisita }} días</span>@endif
        </div>
        <p class="cs-hero__since">Cliente desde {{ $cliente->created_at?->translatedFormat('F \d\e Y') }}@if ($metrics['ultima_visita']) · última visita {{ $metrics['ultima_visita']->diffForHumans() }}@endif</p>

        {{-- Acciones rápidas, como en la app Contactos --}}
        <div class="cs-quick">
            @canany(['services.create', 'clients.create'])
                <a href="{{ route('alquileres.create', ['cliente_id' => $cliente->id]) }}" class="cs-quick__btn"><span><i class="fas fa-plus"></i></span>Servicio</a>
            @endcanany
            @if ($whatsapp)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="cs-quick__btn"><span><i class="fab fa-whatsapp"></i></span>WhatsApp</a>
            @endif
            @if ($digits)
                <a href="tel:{{ $digits }}" class="cs-quick__btn"><span><i class="fas fa-phone"></i></span>Llamar</a>
            @endif
            @can('clients.edit')
                <a href="{{ route('clientes.edit', $cliente) }}" class="cs-quick__btn"><span><i class="fas fa-pen"></i></span>Editar</a>
            @endcan
        </div>
    </section>

    {{-- Métricas --}}
    <section class="cs-stats">
        <div class="cs-stat">
            <span class="cs-sq cs-sq--blue"><i class="fas fa-film"></i></span>
            <strong>{{ $metrics['total_servicios'] }}</strong>
            <small>{{ $metrics['total_servicios'] === 1 ? 'Visita' : 'Visitas' }}</small>
        </div>
        <div class="cs-stat">
            <span class="cs-sq cs-sq--orange"><i class="fas fa-shopping-bag"></i></span>
            <strong>{{ $metrics['productos_comprados'] }}</strong>
            <small>Productos comprados</small>
        </div>
        <div class="cs-stat">
            <span class="cs-sq cs-sq--green"><i class="fas fa-wallet"></i></span>
            <strong>S/ {{ number_format($metrics['gasto_total'], 2) }}</strong>
            <small>Gasto total</small>
        </div>
        <div class="cs-stat">
            <span class="cs-sq cs-sq--purple"><i class="fas fa-receipt"></i></span>
            <strong>S/ {{ number_format($metrics['ticket_promedio'], 2) }}</strong>
            <small>Promedio por visita</small>
        </div>
    </section>

    <div class="cs-layout">
        <div class="cs-col">
            {{-- Datos --}}
            <h2 class="cs-section">Datos</h2>
            <div class="cs-group">
                <div class="cs-item"><span class="cs-ic cs-sq--blue"><i class="fas fa-id-card"></i></span><span class="cs-item__label">DNI</span><span class="cs-item__val">{{ $cliente->dni ?: '—' }}@if ($cliente->dni && $cliente->fuente_dni)<small> · {{ $cliente->fuente_dni === 'manual' ? 'manual' : 'RENIEC' }}</small>@endif</span></div>
                <div class="cs-item"><span class="cs-ic cs-sq--green"><i class="fas fa-phone"></i></span><span class="cs-item__label">Teléfono</span><span class="cs-item__val">{{ $cliente->telefono ?: '—' }}</span></div>
                <div class="cs-item"><span class="cs-ic cs-sq--orange"><i class="fas fa-envelope"></i></span><span class="cs-item__label">Correo</span><span class="cs-item__val">{{ $emailReal ? $cliente->email : '—' }}</span></div>
                <div class="cs-item"><span class="cs-ic cs-sq--pink"><i class="fas fa-birthday-cake"></i></span><span class="cs-item__label">Cumpleaños</span>
                    <span class="cs-item__val">
                        @if ($nac)
                            {{ $nac->translatedFormat('j \d\e F') }} <small>· {{ $edad }} años{{ $proximoCumple !== null ? ' · faltan ' . $proximoCumple . ($proximoCumple === 1 ? ' día' : ' días') : '' }}</small>
                        @else
                            —
                        @endif
                    </span>
                </div>
            </div>

            {{-- Servicios --}}
            <h2 class="cs-section">Visitas <span>{{ $alquileres->total() }}</span></h2>
            <div class="cs-group">
                @forelse ($alquileres as $alquiler)
                    @php
                        $estado = $alquiler->estado;
                        $tono = ['pagado' => 'green', 'pendiente' => 'orange', 'cancelado' => 'gray'][$estado] ?? 'gray';
                        $textoEstado = ['pagado' => 'Pagado', 'pendiente' => 'En curso', 'cancelado' => 'Cancelado'][$estado] ?? ucfirst($estado);
                        $sala = $alquiler->sala?->nombre;
                        $sala = $sala === null ? 'Sin sala' : (is_numeric($sala) ? 'Sala ' . $sala : $sala);
                    @endphp
                    <a href="{{ route('alquileres.show', $alquiler) }}" class="cs-item cs-item--link">
                        <span class="cs-ic cs-sq--{{ $estado === 'pendiente' ? 'orange' : 'blue' }}"><i class="fas {{ $estado === 'pendiente' ? 'fa-play' : 'fa-film' }}"></i></span>
                        <div class="cs-item__body">
                            <strong>{{ $alquiler->pelicula?->titulo ?: 'Sin película' }}</strong>
                            <small>
                                {{ $sala }} · {{ $alquiler->created_at?->format('d/m/Y') }}
                                · {{ \Illuminate\Support\Str::of($alquiler->hora_entrada)->substr(0, 5) }}–{{ \Illuminate\Support\Str::of($alquiler->hora_salida)->substr(0, 5) }}
                                @if ($alquiler->is_loyalty_reward) · <b class="cs-txt-green">Visita gratis por fidelidad</b>
                                @elseif ($alquiler->is_cumple) · <b class="cs-txt-pink">Cortesía de cumpleaños</b>
                                @endif
                            </small>
                        </div>
                        <div class="cs-item__end">
                            <strong>S/ {{ number_format((float) $alquiler->precio, 2) }}</strong>
                            <span class="cs-tag cs-tag--{{ $tono }}">{{ $textoEstado }}</span>
                        </div>
                        <i class="fas fa-chevron-right cs-chev"></i>
                    </a>
                @empty
                    <div class="cs-empty">Todavía no tiene visitas registradas.</div>
                @endforelse
            </div>
            @if ($alquileres->hasPages())
                <div class="cs-pages">{{ $alquileres->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
            @endif

            {{-- Compras --}}
            <h2 class="cs-section">Compras de productos <span>{{ $ventas->total() }}</span></h2>
            <div class="cs-group">
                @forelse ($ventas as $venta)
                    <a @if ($venta->alquiler_id) href="{{ route('alquileres.show', $venta->alquiler_id) }}" @endif class="cs-item {{ $venta->alquiler_id ? 'cs-item--link' : '' }}">
                        <span class="cs-ic cs-sq--orange"><i class="fas fa-shopping-bag"></i></span>
                        <div class="cs-item__body">
                            <strong>{{ $venta->detalles->map(fn ($d) => $d->cantidad . '× ' . ($d->producto?->nombre ?? 'Producto'))->implode(', ') ?: 'Sin detalle' }}</strong>
                            <small>Venta #{{ $venta->id }} · {{ optional($venta->created_at)->format('d/m/Y h:i A') }}</small>
                        </div>
                        <div class="cs-item__end">
                            <strong>S/ {{ number_format((float) $venta->total, 2) }}</strong>
                            @if ($venta->estado !== 'pagado')<span class="cs-tag cs-tag--orange">{{ ucfirst($venta->estado) }}</span>@endif
                        </div>
                    </a>
                @empty
                    <div class="cs-empty">Aún no compró productos.</div>
                @endforelse
            </div>
            @if ($ventas->hasPages())
                <div class="cs-pages">{{ $ventas->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
            @endif
        </div>

        <aside class="cs-col">
            {{-- Fidelidad --}}
            <section class="cs-card cs-loyal {{ $premios > 0 ? 'is-ready' : '' }}">
                <div class="cs-loyal__head">
                    <span class="cs-sq {{ $premios > 0 ? 'cs-sq--green' : 'cs-sq--yellow' }}"><i class="fas fa-gift"></i></span>
                    <div>
                        <h3>Fidelidad {{ $req }} + 1</h3>
                        <p>{{ $premios > 0 ? '¡Tiene ' . $premios . ($premios === 1 ? ' visita gratis lista!' : ' visitas gratis listas!') : 'Le faltan ' . ($loyaltyStatus['visits_to_next_reward'] ?? $req) . ' visitas pagadas para la gratis' }}</p>
                    </div>
                </div>
                <div class="cs-ring-row">
                    @for ($i = 1; $i <= $req; $i++)
                        <span class="cs-ring {{ $premios > 0 || $i <= $progreso ? 'is-on' : '' }}">{{ $i }}</span>
                    @endfor
                    <span class="cs-ring cs-ring--gift {{ $premios > 0 ? 'is-on' : '' }}"><i class="fas fa-gift"></i></span>
                </div>
                <div class="cs-loyal__foot">
                    <span><b>{{ $loyaltyStatus['paid_visits'] ?? 0 }}</b> pagadas</span>
                    <span><b>{{ $loyaltyStatus['free_visits_used'] ?? 0 }}</b> gratis usadas</span>
                </div>
            </section>

            {{-- En curso --}}
            @if ($openRentals->isNotEmpty())
                <section class="cs-card">
                    <header class="cs-card__head"><span class="cs-sq cs-sq--orange"><i class="fas fa-play"></i></span><h3>En sala ahora</h3></header>
                    @foreach ($openRentals as $open)
                        <a href="{{ route('alquileres.show', $open) }}" class="cs-mini">
                            <strong>{{ $open->pelicula?->titulo ?: 'Servicio' }}</strong>
                            <small>{{ is_numeric($open->sala?->nombre) ? 'Sala ' . $open->sala->nombre : ($open->sala?->nombre ?: 'Sin sala') }} · {{ \Illuminate\Support\Str::of($open->hora_entrada)->substr(0, 5) }}–{{ \Illuminate\Support\Str::of($open->hora_salida)->substr(0, 5) }}</small>
                        </a>
                    @endforeach
                </section>
            @endif

            {{-- Gasto --}}
            <section class="cs-card">
                <header class="cs-card__head"><span class="cs-sq cs-sq--green"><i class="fas fa-chart-pie"></i></span><h3>En qué gasta</h3></header>
                <div class="cs-split"><i style="width: {{ $pctServicios }}%"></i><i style="width: {{ $metrics['gasto_total'] > 0 ? 100 - $pctServicios : 0 }}%"></i></div>
                <div class="cs-split__rows">
                    <div><b class="dot dot--svc"></b> Servicios <span>S/ {{ number_format($metrics['gasto_servicios'], 2) }}</span></div>
                    <div><b class="dot dot--prd"></b> Productos <span>S/ {{ number_format($metrics['gasto_productos'], 2) }}</span></div>
                </div>
            </section>

            {{-- Favoritos --}}
            <section class="cs-card">
                <header class="cs-card__head"><span class="cs-sq cs-sq--purple"><i class="fas fa-heart"></i></span><h3>Sus favoritos</h3></header>
                @forelse ($topProductos as $i => $p)
                    <div class="cs-mini cs-mini--row">
                        <span class="cs-rank">{{ $i + 1 }}</span>
                        <strong>{{ $p->nombre }}</strong>
                        <small>{{ (int) $p->cantidad_total }} u. · S/ {{ number_format((float) $p->total, 2) }}</small>
                    </div>
                @empty
                    <p class="cs-card__empty">Aún no compró productos.</p>
                @endforelse
            </section>

            {{-- Duplicados --}}
            @if ($possibleDuplicates->isNotEmpty())
                <section class="cs-card cs-card--warn">
                    <header class="cs-card__head"><span class="cs-sq cs-sq--red"><i class="fas fa-clone"></i></span><h3>Posible ficha duplicada</h3></header>
                    @foreach ($possibleDuplicates as $dup)
                        <div class="cs-mini cs-mini--row">
                            <a href="{{ route('clientes.show', $dup) }}" class="cs-mini__link">
                                <strong>{{ $dup->nombre_completo ?: $dup->nombre }}</strong>
                                <small>{{ $dup->dni ?: 'Sin DNI' }} · desde {{ $dup->created_at?->format('d/m/Y') }}</small>
                            </a>
                            @canany(['clients.delete', 'users.edit'])
                                <button type="button" class="cs-pill-btn js-merge" data-id="{{ $dup->id }}" data-name="{{ $dup->nombre_completo ?: $dup->nombre }}">Fusionar</button>
                            @endcanany
                        </div>
                    @endforeach
                </section>
            @endif
        </aside>
    </div>
</div>

{{-- Modal fusionar --}}
@canany(['clients.delete', 'users.edit'])
<div class="modal fade" id="mergeClienteModal" tabindex="-1" aria-hidden="true" aria-labelledby="mergeTitle">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('clientes.merge', $cliente) }}" class="modal-content cs-modal" id="mergeForm">
            @csrf
            <input type="hidden" name="target_client_id" id="mergeTargetId">
            <div class="cs-modal__head">
                <span class="cs-sq cs-sq--red"><i class="fas fa-clone"></i></span>
                <h2 id="mergeTitle">Fusionar fichas</h2>
                <button type="button" class="cs-modal__close" data-dismiss="modal" aria-label="Cerrar"><i class="fas fa-times"></i></button>
            </div>
            <div class="cs-modal__body">
                <div class="cs-merge">
                    <div><small>Se elimina</small><strong>{{ $nombre }}</strong></div>
                    <i class="fas fa-arrow-right"></i>
                    <div><small>Queda</small><strong id="mergeTargetName"></strong></div>
                </div>
                <p>Sus visitas, compras y promociones pasan a la ficha que queda, y se completan los datos que le falten.</p>
                <div class="cs-fields">
                    <label class="cs-field"><span>Código admin</span><input type="password" name="codigo_admin" required autocomplete="off"></label>
                    <label class="cs-field cs-field--area"><span>Motivo</span><textarea name="observacion_seguridad" rows="2" minlength="8" maxlength="255" required placeholder="Mínimo 8 caracteres"></textarea></label>
                </div>
            </div>
            <div class="cs-modal__foot">
                <button type="button" class="cs-btn cs-btn--gray" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="cs-btn cs-btn--danger"><i class="fas fa-clone"></i> Fusionar</button>
            </div>
        </form>
    </div>
</div>
@endcanany
@stop

@section('css')
<style>
    .cs { max-width: 1180px; margin: 0 auto; padding: 4px 0 32px; }
    body.hp-app-shell .hp-main .cs-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 12px; color: var(--hp-primary); font-size: 15px; font-weight: 500; text-decoration: none; }
    .cs-back i { font-size: 13px; }
    .cs-toast { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; font-size: 14px; font-weight: 600; }
    .cs-toast--ok { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .cs-toast--err { background: rgba(255, 59, 48, .12); color: #d70015; }

    .cs-sq, .cs-ic { width: 32px; height: 32px; flex: 0 0 auto; display: inline-grid; place-items: center; border-radius: 9px; color: #fff; font-size: 14px; }
    .cs-ic { width: 30px; height: 30px; border-radius: 8px; font-size: 13px; }
    .cs-sq--blue { background: var(--ios-blue, #007aff); }
    .cs-sq--green { background: var(--ios-green, #34c759); }
    .cs-sq--orange { background: var(--ios-orange, #ff9500); }
    .cs-sq--purple { background: var(--ios-purple, #af52de); }
    .cs-sq--pink { background: var(--ios-pink, #ff2d55); }
    .cs-sq--red { background: var(--ios-red, #ff3b30); }
    .cs-sq--yellow { background: #ffcc00; }

    /* Cabecera */
    .cs-hero { display: flex; flex-direction: column; align-items: center; padding: 28px 20px 20px; border-radius: 24px; color: #fff; text-align: center;
        background: linear-gradient(160deg, var(--hp-primary), color-mix(in srgb, var(--hp-primary) 50%, #5856d6)); box-shadow: 0 14px 34px rgba(var(--hp-primary-rgb), .25); }
    .cs-hero__avatar { width: 92px; height: 92px; display: grid; place-items: center; border-radius: 50%; background: rgba(255, 255, 255, .22); border: 3px solid rgba(255, 255, 255, .7); font-size: 34px; font-weight: 700; }
    .cs-hero__name { margin: 12px 0 8px; color: #fff; font-size: 26px; font-weight: 700; letter-spacing: -.02em; }
    .cs-hero__tags { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; }
    .cs-chip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 999px; background: rgba(255, 255, 255, .2); font-size: 12.5px; font-weight: 600; }
    .cs-chip--white { background: #fff; color: var(--hp-primary); }
    .cs-hero__since { margin: 10px 0 0; font-size: 13px; opacity: .85; }
    .cs-quick { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 18px; }
    body.hp-app-shell .hp-main .cs-quick__btn { display: flex; flex-direction: column; align-items: center; gap: 5px; min-width: 76px; padding: 10px 8px; border-radius: 14px; background: rgba(255, 255, 255, .16); color: #fff; font-size: 12px; font-weight: 600; text-decoration: none; transition: background .15s; }
    body.hp-app-shell .hp-main .cs-quick__btn:hover { background: rgba(255, 255, 255, .26); }
    .cs-quick__btn span { font-size: 17px; }

    /* Métricas */
    .cs-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin: 16px 0 4px; }
    .cs-stat { display: flex; flex-direction: column; padding: 14px 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cs-stat .cs-sq { margin-bottom: 10px; }
    .cs-stat strong { color: var(--hp-ink); font-size: 22px; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .cs-stat small { color: var(--hp-muted); font-size: 13px; }

    .cs-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 20px; align-items: start; }
    .cs-col { min-width: 0; }
    aside.cs-col { display: flex; flex-direction: column; gap: 14px; padding-top: 26px; }
    .cs-section { display: flex; align-items: baseline; gap: 8px; margin: 22px 16px 6px; color: var(--hp-muted); font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: .03em; }
    .cs-section span { padding: 0 7px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); font-size: 11.5px; }

    /* Lista agrupada */
    .cs-group { overflow: hidden; border-radius: 16px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cs-item { position: relative; display: flex; align-items: center; gap: 12px; min-height: 50px; padding: 10px 14px; color: inherit; text-decoration: none !important; }
    .cs-item + .cs-item::before { content: ""; position: absolute; top: 0; left: 56px; right: 0; border-top: 1px solid var(--hp-border); }
    .cs-item--link:hover { background: rgba(var(--hp-primary-rgb), .04); }
    .cs-item__label { flex: 0 0 110px; color: var(--hp-ink); font-size: 15px; }
    .cs-item__val { flex: 1; min-width: 0; color: var(--hp-ink); font-size: 15px; text-align: right; overflow-wrap: anywhere; }
    .cs-item__val small, .cs-item__body small { color: var(--hp-muted); font-size: 12.5px; }
    .cs-item__body { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .cs-item__body strong { color: var(--hp-ink); font-size: 14.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cs-item__end { display: flex; flex-direction: column; align-items: flex-end; gap: 3px; }
    .cs-item__end strong { color: var(--hp-ink); font-size: 14.5px; font-weight: 600; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .cs-chev { color: #c7c7cc; font-size: 12px; }
    .cs-txt-green { color: var(--ios-green, #34c759); font-weight: 600; }
    .cs-txt-pink { color: var(--ios-pink, #ff2d55); font-weight: 600; }
    .cs-tag { padding: 1px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 600; }
    .cs-tag--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .cs-tag--orange { background: rgba(255, 149, 0, .15); color: #c93400; }
    .cs-tag--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); }
    html[data-hp-theme="dark"] .cs-tag--green { color: #30d158; }
    html[data-hp-theme="dark"] .cs-tag--orange { color: #ff9f0a; }
    .cs-empty { padding: 22px 16px; color: var(--hp-muted); font-size: 14px; text-align: center; }
    .cs-pages { display: flex; justify-content: center; margin-top: 10px; }
    .cs-pages .pagination { margin: 0; }

    /* Tarjetas laterales */
    .cs-card { padding: 16px; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cs-card__head { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
    .cs-card__head h3, .cs-loyal__head h3 { margin: 0; color: var(--hp-ink); font-size: 16px; font-weight: 700; }
    .cs-card__empty { margin: 0; color: var(--hp-muted); font-size: 13.5px; }
    .cs-card--warn { box-shadow: 0 0 0 1.5px rgba(255, 59, 48, .35); }

    .cs-loyal__head { display: flex; align-items: center; gap: 10px; }
    .cs-loyal__head p { margin: 2px 0 0; color: var(--hp-muted); font-size: 13px; }
    .cs-loyal.is-ready { background: linear-gradient(160deg, rgba(52, 199, 89, .14), var(--hp-surface) 60%); }
    .cs-ring-row { display: flex; justify-content: space-between; gap: 4px; margin: 16px 0 12px; }
    .cs-ring { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 14px; font-weight: 700; }
    .cs-ring.is-on { background: var(--ios-green, #34c759); color: #fff; }
    .cs-ring--gift { background: transparent; box-shadow: inset 0 0 0 2px var(--ios-fill, rgba(120, 120, 128, .2)); }
    .cs-ring--gift.is-on { background: #ffcc00; box-shadow: none; }
    .cs-loyal__foot { display: flex; justify-content: space-between; color: var(--hp-muted); font-size: 12.5px; }
    .cs-loyal__foot b { color: var(--hp-ink); }

    .cs-split { display: flex; height: 10px; border-radius: 99px; overflow: hidden; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .cs-split i:first-child { background: var(--hp-primary); }
    .cs-split i:last-child { background: var(--ios-orange, #ff9500); }
    .cs-split__rows { margin-top: 10px; }
    .cs-split__rows div { display: flex; align-items: center; gap: 6px; padding: 4px 0; color: var(--hp-ink); font-size: 14px; }
    .cs-split__rows span { margin-left: auto; font-weight: 600; font-variant-numeric: tabular-nums; }
    .dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; }
    .dot--svc { background: var(--hp-primary); }
    .dot--prd { background: var(--ios-orange, #ff9500); }

    body.hp-app-shell .hp-main .cs-mini { position: relative; display: flex; flex-direction: column; padding: 8px 0; color: inherit; text-decoration: none; }
    .cs-mini + .cs-mini { border-top: 1px solid var(--hp-border); }
    .cs-mini strong { color: var(--hp-ink); font-size: 14px; font-weight: 600; }
    .cs-mini small { color: var(--hp-muted); font-size: 12.5px; }
    .cs-mini--row { flex-direction: row !important; align-items: center; gap: 10px; }
    .cs-mini--row strong { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    body.hp-app-shell .hp-main .cs-mini__link { flex: 1; min-width: 0; display: flex; flex-direction: column; text-decoration: none; }
    .cs-rank { width: 24px; height: 24px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 50%; background: rgba(175, 82, 222, .14); color: var(--ios-purple, #af52de); font-size: 12px; font-weight: 700; }
    body.hp-app-shell .hp-main .cs-pill-btn { height: 30px; padding: 0 12px; border: 0; border-radius: 999px; background: rgba(255, 59, 48, .12); color: var(--ios-red, #ff3b30); font-size: 13px; font-weight: 600; cursor: pointer; }

    /* Modal */
    .cs-modal { overflow: hidden; border: 0 !important; border-radius: 22px !important; background: var(--hp-surface) !important; }
    .cs-modal__head { display: flex; align-items: center; gap: 12px; padding: 18px 20px 6px; }
    .cs-modal__head h2 { flex: 1; margin: 0; color: var(--hp-ink); font-size: 19px; font-weight: 700; }
    .cs-modal__close { width: 30px; height: 30px; display: grid; place-items: center; border: 0; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 12px; }
    .cs-modal__body { padding: 10px 20px 4px; }
    .cs-modal__body p { margin: 12px 2px; color: var(--hp-muted); font-size: 13.5px; }
    .cs-merge { display: flex; align-items: center; gap: 10px; padding: 12px; border-radius: 14px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .cs-merge div { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .cs-merge small { color: var(--hp-muted); font-size: 11.5px; }
    .cs-merge strong { color: var(--hp-ink); font-size: 14px; overflow-wrap: anywhere; }
    .cs-merge div:first-child strong { color: var(--ios-red, #ff3b30); text-decoration: line-through; }
    .cs-merge i { color: var(--hp-muted); }
    .cs-fields { overflow: hidden; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .cs-field { display: flex; align-items: center; gap: 12px; min-height: 48px; margin: 0; padding: 0 14px; font-weight: 400; }
    .cs-field + .cs-field { border-top: 1px solid var(--hp-border); }
    .cs-field > span { flex: 0 0 100px; color: var(--hp-ink); font-size: 15px; }
    .cs-field--area { align-items: flex-start; padding-top: 12px; }
    body.hp-app-shell .cs-field :is(input, textarea) { flex: 1; min-width: 0; padding: 0 !important; border: 0 !important; background: transparent !important; box-shadow: none !important; color: var(--hp-ink); font-size: 15px; outline: 0; resize: none; }
    body.hp-app-shell .cs-field input { height: 46px; }
    .cs-modal__foot { display: flex; justify-content: flex-end; gap: 8px; padding: 16px 20px 20px; }
    body.hp-app-shell .cs-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 40px; padding: 0 18px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; }
    body.hp-app-shell .cs-btn--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink) !important; }
    body.hp-app-shell .cs-btn--danger { background: var(--ios-red, #ff3b30) !important; color: #fff !important; }

    @media (max-width: 991.98px) {
        .cs-layout { grid-template-columns: minmax(0, 1fr); }
        aside.cs-col { padding-top: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .cs-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .cs-stat strong { font-size: 19px; }
    }
    @media (max-width: 575.98px) {
        .cs-hero__name { font-size: 22px; }
        body.hp-app-shell .hp-main .cs-quick__btn { min-width: 64px; }
        .cs-item__label { flex-basis: 92px; font-size: 14px; }
        .cs-item__val { font-size: 14px; }
        .cs-chev { display: none; }
        .cs-modal__foot .cs-btn { flex: 1; }
    }
</style>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('mergeForm');
    if (!form || !window.jQuery) return;

    document.querySelectorAll('.js-merge').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.reset();
            document.getElementById('mergeTargetId').value = this.dataset.id;
            document.getElementById('mergeTargetName').textContent = this.dataset.name;
            window.jQuery('#mergeClienteModal').modal('show');
        });
    });

    form.addEventListener('submit', function () {
        const btn = form.querySelector('[type="submit"]');
        btn.disabled = true;
        btn.style.opacity = .6;
    });
});
</script>
@stop

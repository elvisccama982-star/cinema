@extends('layouts.admin')

@section('title', 'Reporte de clientes')

@php
    $nombre = static fn ($c) => $c->nombre_completo ?: $c->nombre;
    $iniciales = static function ($c) use ($nombre) {
        $partes = preg_split('/\s+/', trim((string) $nombre($c))) ?: [];
        return mb_strtoupper(mb_substr($partes[0] ?? '?', 0, 1) . mb_substr($partes[1] ?? '', 0, 1));
    };
    $podio = $ranking->take(3)->values();
    $resto = $ranking->slice(3)->values();
    $gastoMaximo = max(1, (float) $ranking->max('gasto_total'));
    $hoy = now('America/Lima')->startOfDay();
    $medallas = [['oro', 'bi-trophy-fill', '1.º'], ['plata', 'bi-award-fill', '2.º'], ['bronce', 'bi-award-fill', '3.º']];
@endphp

@section('content_header')
@stop

@section('content')
<style>
    .cr-page { max-width: 1240px; margin: 0 auto; padding: 8px 0 32px; }
    .cr-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
    .cr-eyebrow { margin: 0 0 4px; color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .cr-title { margin: 0; color: var(--hp-ink); font-size: 30px; font-weight: 800; letter-spacing: -.02em; }
    .cr-sub { margin: 4px 0 0; color: var(--hp-muted); font-size: 14px; }
    .cr-btn { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 12px; background: var(--hp-surface); box-shadow: inset 0 0 0 1px var(--hp-border); color: var(--hp-ink) !important; font-size: 14px; font-weight: 600; }
    .cr-btn:hover { background: var(--hp-surface-2); text-decoration: none; }
    .cr-page .cc-grid { margin-bottom: 20px; }

    .cr-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 20px; align-items: start; }
    .cr-card { margin-bottom: 20px; border-radius: 20px; background: var(--hp-surface); box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 10px 30px rgba(15, 23, 42, .06); overflow: hidden; }
    .cr-card__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 20px 14px; }
    .cr-card__head h2 { display: flex; align-items: center; gap: 10px; margin: 0; color: var(--hp-ink); font-size: 16px; font-weight: 700; }
    .cr-card__head h2 i { width: 32px; height: 32px; display: grid; place-items: center; border-radius: 10px; background: var(--hp-accent-soft); color: var(--hp-primary-dark); font-size: 15px; }
    .cr-card__head small { color: var(--hp-muted); font-size: 12.5px; }

    /* Podio */
    .cr-podium { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; padding: 0 20px 18px; }
    .cr-top { position: relative; display: flex; flex-direction: column; align-items: center; padding: 18px 12px 14px; border-radius: 18px; color: var(--hp-ink) !important; text-align: center; transition: transform .15s; }
    .cr-top:hover { transform: translateY(-2px); text-decoration: none; }
    .cr-top--oro { background: linear-gradient(160deg, #fef3c7, #fde68a); }
    .cr-top--plata { background: linear-gradient(160deg, #f1f5f9, #e2e8f0); }
    .cr-top--bronce { background: linear-gradient(160deg, #ffedd5, #fed7aa); }
    .cr-top__medal { position: absolute; top: 10px; left: 12px; display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 800; }
    .cr-top--oro .cr-top__medal { color: #b45309; }
    .cr-top--plata .cr-top__medal { color: #475569; }
    .cr-top--bronce .cr-top__medal { color: #c2410c; }
    .cr-avatar { width: 40px; height: 40px; flex: 0 0 40px; display: grid; place-items: center; border-radius: 50%; background: linear-gradient(135deg, var(--hp-teal), var(--hp-primary-dark)); color: #fff; font-size: 14px; font-weight: 700; }
    .cr-top .cr-avatar { width: 54px; height: 54px; margin: 8px 0 10px; font-size: 18px; box-shadow: 0 0 0 4px rgba(255, 255, 255, .8); }
    .cr-top__info { width: 100%; min-width: 0; }
    .cr-top strong { display: -webkit-box; overflow: hidden; font-size: 13.5px; font-weight: 700; line-height: 1.3; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow-wrap: anywhere; }
    .cr-top__money { margin-top: 2px; font-size: 20px; font-weight: 800; }
    .cr-top__meta { color: rgba(15, 23, 42, .6); font-size: 12px; }

    /* Lista del ranking */
    .cr-list { margin: 0; padding: 0 8px 10px; list-style: none; }
    .cr-row { display: grid; grid-template-columns: 30px 40px minmax(0, 1.4fr) minmax(0, 1fr) auto; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 14px; color: var(--hp-ink) !important; }
    .cr-row:hover { background: var(--hp-surface-2); text-decoration: none; }
    .cr-row__pos { color: var(--hp-muted); font-size: 14px; font-weight: 800; text-align: center; }
    .cr-row__name strong { display: block; overflow: hidden; font-size: 14px; font-weight: 600; white-space: nowrap; text-overflow: ellipsis; }
    .cr-row__name small { color: var(--hp-muted); font-size: 12px; }
    .cr-bar { height: 8px; border-radius: 99px; background: var(--hp-surface-2); overflow: hidden; }
    .cr-bar span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--hp-teal), var(--hp-primary)); }
    .cr-bar + small { display: block; margin-top: 4px; color: var(--hp-muted); font-size: 11.5px; }
    .cr-row__money { text-align: right; }
    .cr-row__money strong { display: block; font-size: 14.5px; font-weight: 800; }
    .cr-pill { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 99px; font-size: 11px; font-weight: 700; }
    .cr-pill--warn { background: var(--hp-warning-soft); color: var(--hp-warning); }

    /* Duplicados */
    .cr-dups { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; padding: 0 20px 20px; }
    .cr-dup { padding: 14px; border-radius: 16px; background: var(--hp-surface-2); }
    .cr-dup__label { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; color: var(--hp-ink); font-size: 13px; font-weight: 700; }
    .cr-dup__label i { color: var(--hp-danger); }
    .cr-dup__members { display: flex; flex-direction: column; gap: 6px; }
    .cr-dup__member { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 12px; background: var(--hp-surface); color: var(--hp-ink) !important; font-size: 13px; font-weight: 600; }
    .cr-dup__member:hover { box-shadow: inset 0 0 0 1.5px var(--hp-primary); text-decoration: none; }
    .cr-dup__member .cr-avatar { width: 28px; height: 28px; flex-basis: 28px; font-size: 11px; }
    .cr-dup__member small { margin-left: auto; color: var(--hp-muted); font-size: 11.5px; font-weight: 500; white-space: nowrap; }
    .cr-dup__hint { margin: 8px 0 0; color: var(--hp-muted); font-size: 11.5px; }

    /* Cumpleaños */
    .cr-bday { display: flex; align-items: center; gap: 12px; padding: 10px 20px; color: var(--hp-ink) !important; }
    .cr-bday:hover { background: var(--hp-surface-2); text-decoration: none; }
    .cr-bday__date { width: 46px; flex: 0 0 46px; padding: 5px 0; border-radius: 12px; background: var(--hp-surface-2); text-align: center; line-height: 1; }
    .cr-bday__date b { display: block; font-size: 18px; font-weight: 800; }
    .cr-bday__date small { font-size: 10px; font-weight: 700; color: var(--hp-muted); text-transform: uppercase; }
    .cr-bday.is-today .cr-bday__date { background: linear-gradient(135deg, #f472b6, #db2777); color: #fff; }
    .cr-bday.is-today .cr-bday__date small { color: rgba(255, 255, 255, .85); }
    .cr-bday.is-past { opacity: .55; }
    .cr-bday__name { min-width: 0; flex: 1; }
    .cr-bday__name strong { display: block; overflow: hidden; font-size: 13.5px; font-weight: 600; white-space: nowrap; text-overflow: ellipsis; }
    .cr-bday__name small { color: var(--hp-muted); font-size: 12px; }
    .cr-bday__tag { padding: 3px 9px; border-radius: 99px; background: var(--hp-surface-2); color: var(--hp-muted); font-size: 11px; font-weight: 700; white-space: nowrap; }
    .cr-bday.is-today .cr-bday__tag { background: #fce7f3; color: #be185d; }
    .cr-card__more { display: block; padding: 12px 20px 16px; color: var(--hp-primary-dark) !important; font-size: 13px; font-weight: 600; }

    .cr-empty { padding: 28px 20px 32px; color: var(--hp-muted); font-size: 13.5px; text-align: center; }
    .cr-empty i { display: block; margin-bottom: 8px; color: var(--hp-success); font-size: 26px; }

    @media (max-width: 1099px) { .cr-layout { grid-template-columns: 1fr; } }
    @media (max-width: 767px) {
        .cr-title { font-size: 24px; }
        .cr-podium { grid-template-columns: 1fr; }
        .cr-top { flex-direction: row; gap: 12px; text-align: left; padding: 14px; }
        .cr-top .cr-avatar { margin: 0; }
        .cr-top__medal { position: static; }
        .cr-row { grid-template-columns: 24px 36px minmax(0, 1fr) auto; }
        .cr-row__bar { display: none; }
    }
</style>

<div class="cr-page">
    <header class="cr-head">
        <div>
            <p class="cr-eyebrow">Clientes</p>
            <h1 class="cr-title">Reporte de clientes</h1>
            <p class="cr-sub">Quiénes más vienen, quién cumple años y qué fichas revisar.</p>
        </div>
        <a href="{{ route('clientes.index') }}" class="cr-btn"><i class="bi bi-person-lines-fill"></i> Ir a clientes</a>
    </header>

    <section class="cc-grid cc-grid--5" aria-label="Resumen de clientes">
        <x-kpi-color color="teal" icono="fas fa-users" etiqueta="Clientes" :valor="number_format($summary['total'])"
            :detalle="'+' . $summary['nuevos_mes'] . ' nuevos este mes'" :href="route('clientes.index')" />
        <x-kpi-color :color="$summary['cumple_mes'] ? 'pink' : 'slate'" icono="fas fa-calendar-alt" etiqueta="Cumplen este mes" :valor="$summary['cumple_mes']"
            detalle="Para saludar o premiar" :href="route('clientes.index', ['filtro' => 'cumple_mes'])" />
        <x-kpi-color :color="$summary['cumple_hoy'] ? 'orange' : 'slate'" icono="fas fa-birthday-cake" etiqueta="Cumplen hoy" :valor="$summary['cumple_hoy']"
            :detalle="$summary['cumple_hoy'] ? 'Tienen servicio de cortesía' : 'Nadie cumple hoy'" :href="route('clientes.index', ['filtro' => 'cumple_hoy'])" />
        <x-kpi-color :color="$summary['duplicados'] ? 'red' : 'slate'" icono="fas fa-clone" etiqueta="Posibles duplicados" :valor="$summary['duplicados']"
            :detalle="$summary['duplicados'] ? 'Fichas por revisar' : 'Todo en orden'" :href="route('clientes.index', ['filtro' => 'duplicados'])" />
        <x-kpi-color color="slate" icono="fas fa-user-clock" etiqueta="Inactivos" :valor="$summary['clientes_inactivos']"
            detalle="Sin visitas en 90 días" :href="route('clientes.index', ['filtro' => 'inactivos'])" />
    </section>

    <div class="cr-layout">
        <div>
            {{-- Ranking --}}
            <section class="cr-card">
                <div class="cr-card__head">
                    <h2><i class="bi bi-trophy"></i>Clientes más frecuentes</h2>
                    <small>Top {{ $ranking->count() }} por servicios</small>
                </div>

                @if ($ranking->isEmpty())
                    <div class="cr-empty"><i class="bi bi-people"></i>Aún no hay suficiente historial de visitas.</div>
                @else
                    <div class="cr-podium">
                        @foreach ($podio as $i => $item)
                            @php [$clase, $icono, $puesto] = $medallas[$i]; @endphp
                            <a href="{{ route('clientes.show', $item['cliente']) }}" class="cr-top cr-top--{{ $clase }}">
                                <span class="cr-top__medal"><i class="bi {{ $icono }}"></i>{{ $puesto }}</span>
                                <span class="cr-avatar">{{ $iniciales($item['cliente']) }}</span>
                                <span class="cr-top__info">
                                    <strong>{{ $nombre($item['cliente']) }}</strong>
                                    <span class="cr-top__money d-block">S/ {{ number_format($item['gasto_total'], 2) }}</span>
                                    <span class="cr-top__meta">{{ $item['servicios_total'] }} {{ $item['servicios_total'] === 1 ? 'visita' : 'visitas' }} · {{ $item['ventas_total'] }} {{ $item['ventas_total'] === 1 ? 'compra' : 'compras' }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>

                    @if ($resto->isNotEmpty())
                        <ol class="cr-list">
                            @foreach ($resto as $i => $item)
                                <li>
                                    <a href="{{ route('clientes.show', $item['cliente']) }}" class="cr-row">
                                        <span class="cr-row__pos">{{ $i + 4 }}</span>
                                        <span class="cr-avatar">{{ $iniciales($item['cliente']) }}</span>
                                        <span class="cr-row__name">
                                            <strong>{{ $nombre($item['cliente']) }}</strong>
                                            <small>{{ $item['cliente']->dni ? 'DNI ' . $item['cliente']->dni : 'Sin DNI' }} · {{ $item['ultima_visita_at'] ? 'vino ' . $item['ultima_visita_at']->locale('es')->diffForHumans() : 'sin visitas' }}</small>
                                        </span>
                                        <span class="cr-row__bar">
                                            <span class="cr-bar"><span style="width: {{ max(4, round($item['gasto_total'] * 100 / $gastoMaximo)) }}%"></span></span>
                                            <small>{{ $item['servicios_total'] }} {{ $item['servicios_total'] === 1 ? 'visita' : 'visitas' }} · {{ $item['ventas_total'] }} {{ $item['ventas_total'] === 1 ? 'compra' : 'compras' }}</small>
                                        </span>
                                        <span class="cr-row__money">
                                            <strong>S/ {{ number_format($item['gasto_total'], 2) }}</strong>
                                            @if ($item['servicios_pendientes'] > 0)
                                                <span class="cr-pill cr-pill--warn"><i class="bi bi-hourglass-split"></i>{{ $item['servicios_pendientes'] }} en curso</span>
                                            @endif
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                @endif
            </section>

            {{-- Duplicados --}}
            <section class="cr-card">
                <div class="cr-card__head">
                    <h2><i class="bi bi-files"></i>Posibles fichas duplicadas</h2>
                    @if ($duplicateGroups->isNotEmpty())<small>Abre una ficha para fusionarla</small>@endif
                </div>
                @if ($duplicateGroups->isEmpty())
                    <div class="cr-empty"><i class="bi bi-check2-circle"></i>No hay fichas duplicadas. Todo en orden.</div>
                @else
                    <div class="cr-dups">
                        @foreach ($duplicateGroups as $group)
                            <div class="cr-dup">
                                <div class="cr-dup__label">
                                    <i class="bi {{ $group['type'] === 'dni' ? 'bi-person-vcard' : 'bi-fonts' }}"></i>
                                    {{ $group['type'] === 'dni' ? 'Mismo ' . $group['label'] : 'Mismo nombre' }}
                                </div>
                                <div class="cr-dup__members">
                                    @foreach ($group['members'] as $member)
                                        <a href="{{ route('clientes.show', $member) }}" class="cr-dup__member">
                                            <span class="cr-avatar">{{ $iniciales($member) }}</span>
                                            <span class="text-truncate">{{ $nombre($member) }}</span>
                                            <small>{{ $member->created_at?->format('d/m/Y') }}</small>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Cumpleaños --}}
        <aside class="cr-card">
            <div class="cr-card__head">
                <h2><i class="bi bi-balloon-heart"></i>Cumpleaños de {{ \Illuminate\Support\Str::ucfirst(now('America/Lima')->locale('es')->translatedFormat('F')) }}</h2>
            </div>
            @forelse ($cumpleanerosMes as $cliente)
                @php
                    $dia = $cliente->fecha_nacimiento ? $hoy->copy()->day((int) $cliente->fecha_nacimiento->format('d')) : null;
                    $diferencia = $dia ? (int) $hoy->diffInDays($dia, false) : null;
                    $estado = $diferencia === 0 ? 'is-today' : ($diferencia !== null && $diferencia < 0 ? 'is-past' : '');
                @endphp
                <a href="{{ route('clientes.show', $cliente) }}" class="cr-bday {{ $estado }}">
                    <span class="cr-bday__date">
                        <b>{{ $cliente->fecha_nacimiento?->format('d') }}</b>
                        <small>{{ \Illuminate\Support\Str::of($cliente->fecha_nacimiento?->locale('es')->translatedFormat('M'))->replace('.', '') }}</small>
                    </span>
                    <span class="cr-bday__name">
                        <strong>{{ $nombre($cliente) }}</strong>
                        <small>{{ $cliente->dni ? 'DNI ' . $cliente->dni : 'Sin DNI' }}</small>
                    </span>
                    <span class="cr-bday__tag">
                        @if ($diferencia === 0) 🎂 Hoy
                        @elseif ($diferencia === 1) Mañana
                        @elseif ($diferencia !== null && $diferencia > 1) En {{ $diferencia }} días
                        @else Ya pasó
                        @endif
                    </span>
                </a>
            @empty
                <div class="cr-empty"><i class="bi bi-calendar2-heart" style="color:#db2777"></i>Nadie cumple años este mes.</div>
            @endforelse
            @if ($summary['cumple_mes'] > $cumpleanerosMes->count())
                <a href="{{ route('clientes.index', ['filtro' => 'cumple_mes']) }}" class="cr-card__more">Ver los {{ $summary['cumple_mes'] }} cumpleañeros <i class="bi bi-arrow-right"></i></a>
            @endif
        </aside>
    </div>
</div>
@stop

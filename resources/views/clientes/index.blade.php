@extends('layouts.admin')

@section('title', 'Clientes')

@section('content')
@php
    $hoy = now('America/Lima');
    $colores = ['blue', 'orange', 'purple', 'green', 'pink', 'teal', 'indigo', 'red'];
    $iniciales = function (string $nombre) {
        return collect(preg_split('/\s+/', trim($nombre)))->filter()->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
    };
    $filtros = [
        'todos' => ['Clientes', $stats['total'], 'fa-address-book', 'blue'],
        'nuevos' => ['Nuevos del mes', $stats['nuevos_mes'], 'fa-user-plus', 'green'],
        'cumple_hoy' => ['Cumplen hoy', $stats['cumple_hoy'], 'fa-birthday-cake', 'pink'],
        'cumple_mes' => ['Cumplen este mes', $stats['cumple_mes'], 'fa-calendar-alt', 'purple'],
        'frecuentes' => ['Frecuentes', $stats['frecuentes'], 'fa-star', 'orange'],
        'inactivos' => ['Inactivos +90 días', $stats['inactivos'], 'fa-user-clock', 'gray'],
        'duplicados' => ['Posibles duplicados', $stats['duplicados'], 'fa-clone', 'red'],
    ];
    $hayFiltro = $search !== '' || $filtro !== 'todos';
@endphp

<div class="cl">
    <header class="cl-head">
        <div>
            <span class="cl-head__eyebrow">Clientes</span>
            <h1 class="cl-head__title">Tus clientes</h1>
            <p class="cl-head__sub">DNI, cumpleaños, visitas y premios por fidelidad.</p>
        </div>
        <div class="cl-head__actions">
            @can('clients.report')
                <a href="{{ route('clientes.report') }}" class="cl-btn cl-btn--tinted"><i class="fas fa-chart-pie"></i> Reporte</a>
            @endcan
            @canany(['clients.create', 'services.create'])
                <a href="{{ route('clientes.create') }}" class="cl-btn cl-btn--primary"><i class="fas fa-user-plus"></i> Nuevo cliente</a>
            @endcanany
        </div>
    </header>

    @if (session('success'))
        <div class="cl-toast cl-toast--ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="cl-toast cl-toast--err"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="cl-toast cl-toast--err"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
    @endif

    {{-- Resumen: cada tarjeta filtra el listado --}}
    <nav class="cl-stats" aria-label="Filtrar clientes">
        @foreach ($filtros as $clave => [$texto, $valor, $icono, $color])
            <a href="{{ route('clientes.index', array_filter(['filtro' => $clave === 'todos' ? null : $clave, 'search' => $search ?: null])) }}"
               class="cl-stat {{ $filtro === $clave ? 'is-active' : '' }}" @if($filtro === $clave) aria-current="true" @endif>
                <span class="cl-sq cl-sq--{{ $color }}"><i class="fas {{ $icono }}"></i></span>
                <span class="cl-stat__value">{{ number_format($valor) }}</span>
                <span class="cl-stat__label">{{ $texto }}</span>
            </a>
        @endforeach
    </nav>

    <div class="cl-layout">
        {{-- Listado --}}
        <section class="cl-card cl-main">
            <form method="GET" action="{{ route('clientes.index') }}" class="cl-search">
                @if ($filtro !== 'todos')<input type="hidden" name="filtro" value="{{ $filtro }}">@endif
                <i class="fas fa-search"></i>
                <input type="search" name="search" value="{{ $search }}" placeholder="Buscar por DNI, nombre o teléfono" autocomplete="off">
                @if ($hayFiltro)
                    <a href="{{ route('clientes.index') }}" class="cl-search__clear" title="Quitar filtros"><i class="fas fa-times-circle"></i></a>
                @endif
            </form>

            <div class="cl-list-head">
                <span>
                    {{ $clientes->total() }} {{ $clientes->total() === 1 ? 'cliente' : 'clientes' }}
                    @if ($filtro !== 'todos') · {{ $filtros[$filtro][0] }} @endif
                    @if ($search !== '') · “{{ $search }}” @endif
                </span>
                <span>Ordenados por última visita</span>
            </div>

            <div class="cl-list">
                @forelse ($clientes as $cliente)
                    @php
                        $nombre = $cliente->nombre_completo ?: $cliente->nombre;
                        $cumpleHoy = $cliente->fecha_nacimiento?->isBirthday($hoy);
                        $digits = preg_replace('/\D+/', '', (string) $cliente->telefono);
                        $whatsapp = strlen($digits) >= 9 ? 'https://wa.me/' . (strlen($digits) === 9 ? '51' . $digits : $digits) : null;
                        $loyal = $cliente->loyalty_status ?? [];
                        $req = (int) ($loyal['required_visits'] ?? 5);
                        $progreso = (int) ($loyal['cycle_progress'] ?? 0);
                        $premios = (int) ($loyal['available_rewards'] ?? 0);
                        $color = $colores[$cliente->id % count($colores)];
                    @endphp
                    <article class="cl-row">
                        <a href="{{ route('clientes.show', $cliente) }}" class="cl-avatar cl-avatar--{{ $color }}" aria-hidden="true" tabindex="-1">{{ $iniciales($nombre) }}</a>

                        <div class="cl-row__main">
                            <a href="{{ route('clientes.show', $cliente) }}" class="cl-row__name">{{ $nombre }}</a>
                            <div class="cl-row__tags">
                                @if ($cumpleHoy)<span class="cl-tag cl-tag--pink"><i class="fas fa-birthday-cake"></i> Cumple hoy</span>@endif
                                @if ($premios > 0)<span class="cl-tag cl-tag--green"><i class="fas fa-gift"></i> {{ $premios }} {{ $premios === 1 ? 'visita gratis' : 'visitas gratis' }}</span>@endif
                                @if ($cliente->es_frecuente)<span class="cl-tag cl-tag--orange"><i class="fas fa-star"></i> Frecuente</span>@endif
                                @if ($cliente->servicios_pendientes_count > 0)<span class="cl-tag cl-tag--blue"><i class="fas fa-play"></i> En sala</span>@endif
                                @if ($cliente->es_inactivo && $cliente->servicios_registrados_count > 0)<span class="cl-tag cl-tag--gray">Inactivo</span>@endif
                            </div>
                            <div class="cl-row__meta">
                                <span><i class="fas fa-id-card"></i> {{ $cliente->dni ?: 'Sin DNI' }}</span>
                                @if ($cliente->telefono)<span><i class="fas fa-phone"></i> {{ $cliente->telefono }}</span>@endif
                                @if ($cliente->fecha_nacimiento)<span><i class="fas fa-birthday-cake"></i> {{ $cliente->fecha_nacimiento->translatedFormat('j M') }}</span>@endif
                            </div>
                        </div>

                        <div class="cl-row__visits">
                            <strong>{{ $cliente->servicios_registrados_count }}</strong>
                            <span>{{ $cliente->servicios_registrados_count === 1 ? 'visita' : 'visitas' }}</span>
                            <small>{{ $cliente->ultima_visita_humana ? 'Última ' . $cliente->ultima_visita_humana : 'Sin visitas' }}</small>
                        </div>

                        <div class="cl-row__loyalty" title="{{ $premios > 0 ? 'Tiene premio disponible' : 'Faltan ' . ($loyal['visits_to_next_reward'] ?? $req) . ' visitas pagadas para el premio' }}">
                            <div class="cl-dots" aria-label="{{ $progreso }} de {{ $req }} visitas para el premio">
                                @for ($i = 1; $i <= $req; $i++)
                                    <i class="{{ $premios > 0 || $i <= $progreso ? 'is-on' : '' }}"></i>
                                @endfor
                            </div>
                            <small>{{ $premios > 0 ? '¡Premio listo!' : $progreso . '/' . $req . ' para premio' }}</small>
                        </div>

                        <div class="cl-row__actions">
                            @canany(['clients.edit', 'clients.create', 'services.create'])
                                <a href="{{ route('alquileres.create', ['cliente_id' => $cliente->id]) }}" class="cl-icon cl-icon--green" title="Registrar servicio"><i class="fas fa-plus"></i></a>
                            @endcanany
                            @if ($whatsapp)
                                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="cl-icon cl-icon--wa" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                            @endif
                            @can('clients.edit')
                                <a href="{{ route('clientes.edit', $cliente) }}" class="cl-icon cl-icon--orange" title="Editar"><i class="fas fa-pen"></i></a>
                            @endcan
                            @can('clients.delete')
                                <button type="button" class="cl-icon cl-icon--red js-delete-cliente" title="Eliminar"
                                        data-url="{{ route('clientes.destroy', $cliente) }}" data-name="{{ $nombre }}"
                                        data-visitas="{{ $cliente->servicios_registrados_count }}"><i class="fas fa-trash-alt"></i></button>
                            @endcan
                            <a href="{{ route('clientes.show', $cliente) }}" class="cl-chev" title="Ver ficha"><i class="fas fa-chevron-right"></i></a>
                        </div>
                    </article>
                @empty
                    <div class="cl-empty">
                        <span class="cl-sq cl-sq--lg cl-sq--gray"><i class="fas fa-user-friends"></i></span>
                        <strong>{{ $hayFiltro ? 'Sin resultados' : 'Aún no hay clientes' }}</strong>
                        <p>{{ $hayFiltro ? 'Ningún cliente coincide con la búsqueda o el filtro.' : 'Registra el primero para guardar su DNI, cumpleaños e historial.' }}</p>
                        @if ($hayFiltro)
                            <a href="{{ route('clientes.index') }}" class="cl-btn cl-btn--tinted">Ver todos</a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($clientes->hasPages())
                <footer class="cl-foot">
                    <span>{{ $clientes->firstItem() }}–{{ $clientes->lastItem() }} de {{ $clientes->total() }}</span>
                    {{ $clientes->onEachSide(1)->links('pagination::bootstrap-4') }}
                </footer>
            @endif
        </section>

        {{-- Columna lateral --}}
        <aside class="cl-side">
            <section class="cl-card">
                <header class="cl-card__head">
                    <span class="cl-sq cl-sq--pink"><i class="fas fa-birthday-cake"></i></span>
                    <div><h3>Cumpleaños de {{ $hoy->translatedFormat('F') }}</h3><p>Ideal para ofrecer su visita de cortesía</p></div>
                </header>
                <div class="cl-mini">
                    @forelse ($cumpleanerosMes as $c)
                        @php $esHoy = $c->fecha_nacimiento?->isBirthday($hoy); $paso = $c->fecha_nacimiento && $c->fecha_nacimiento->day < $hoy->day; @endphp
                        <a href="{{ route('clientes.show', $c) }}" class="cl-mini__row {{ $paso ? 'is-past' : '' }}">
                            <span class="cl-date {{ $esHoy ? 'is-today' : '' }}">
                                <small>{{ mb_strtoupper($c->fecha_nacimiento?->translatedFormat('M') ?? '') }}</small>
                                <b>{{ $c->fecha_nacimiento?->day }}</b>
                            </span>
                            <span class="cl-mini__name">{{ $c->nombre_completo ?: $c->nombre }}</span>
                            @if ($esHoy)<span class="cl-tag cl-tag--pink">Hoy</span>@endif
                        </a>
                    @empty
                        <p class="cl-mini__empty">Nadie cumple años este mes.</p>
                    @endforelse
                </div>
            </section>

            <section class="cl-card">
                <header class="cl-card__head">
                    <span class="cl-sq cl-sq--orange"><i class="fas fa-trophy"></i></span>
                    <div><h3>Más frecuentes</h3><p>Por número de visitas</p></div>
                </header>
                <div class="cl-mini">
                    @forelse ($topClientes as $i => $ct)
                        <a href="{{ route('clientes.show', $ct) }}" class="cl-mini__row">
                            <span class="cl-rank cl-rank--{{ $i + 1 }}">{{ $i + 1 }}</span>
                            <span class="cl-mini__name">{{ $ct->nombre_completo ?: $ct->nombre }}</span>
                            <span class="cl-mini__val">{{ $ct->servicios_total }}</span>
                        </a>
                    @empty
                        <p class="cl-mini__empty">Todavía no hay suficiente historial.</p>
                    @endforelse
                </div>
            </section>

            @if ($duplicateGroups->isNotEmpty())
                <section class="cl-card">
                    <header class="cl-card__head">
                        <span class="cl-sq cl-sq--red"><i class="fas fa-clone"></i></span>
                        <div><h3>Posibles duplicados</h3><p>Ábrelos y usa “Fusionar” en la ficha</p></div>
                    </header>
                    <div class="cl-mini">
                        @foreach ($duplicateGroups as $group)
                            <div class="cl-dup">
                                <strong>{{ $group['label'] }}</strong>
                                <div>
                                    @foreach ($group['members'] as $member)
                                        <a href="{{ route('clientes.show', $member) }}" class="cl-tag cl-tag--gray">{{ $member->nombre_completo ?: $member->nombre }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>

{{-- Modal eliminar --}}
@can('clients.delete')
<div class="modal fade" id="deleteClienteModal" tabindex="-1" aria-hidden="true" aria-labelledby="deleteClienteTitle">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="deleteClienteForm" class="modal-content cl-modal">
            @csrf
            @method('DELETE')
            <div class="cl-modal__head">
                <span class="cl-sq cl-sq--red"><i class="fas fa-trash-alt"></i></span>
                <h2 id="deleteClienteTitle">Eliminar cliente</h2>
                <button type="button" class="cl-modal__close" data-dismiss="modal" aria-label="Cerrar"><i class="fas fa-times"></i></button>
            </div>
            <div class="cl-modal__body">
                <p>Se eliminará la ficha de <strong id="deleteClienteName"></strong>. <span id="deleteClienteVisitas"></span></p>
                <div class="cl-group">
                    <label class="cl-field"><span>Código admin</span><input type="password" name="codigo_admin" required autocomplete="off"></label>
                    <label class="cl-field cl-field--area"><span>Motivo</span><textarea name="observacion_seguridad" rows="2" minlength="8" maxlength="255" required placeholder="Mínimo 8 caracteres"></textarea></label>
                </div>
            </div>
            <div class="cl-modal__foot">
                <button type="button" class="cl-btn cl-btn--gray" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="cl-btn cl-btn--danger"><i class="fas fa-trash-alt"></i> Eliminar</button>
            </div>
        </form>
    </div>
</div>
@endcan
@stop

@section('css')
<style>
    .cl { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }

    .cl-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 16px; }
    .cl-head__eyebrow { color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .cl-head__title { margin: 0; color: var(--hp-ink); font-size: 32px; font-weight: 700; letter-spacing: -.03em; }
    .cl-head__sub { margin: 2px 0 0; color: var(--hp-muted); font-size: 14px; }
    .cl-head__actions { display: flex; flex-wrap: wrap; gap: 8px; }

    body.hp-app-shell .hp-main .cl-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    body.hp-app-shell .hp-main .cl-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .cl-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    body.hp-app-shell .cl-btn--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink) !important; }
    body.hp-app-shell .cl-btn--danger { background: var(--ios-red, #ff3b30) !important; color: #fff !important; }
    body.hp-app-shell .cl-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; }

    .cl-toast { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; font-size: 14px; font-weight: 600; }
    .cl-toast--ok { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .cl-toast--err { background: rgba(255, 59, 48, .12); color: #d70015; }

    .cl-sq { width: 32px; height: 32px; flex: 0 0 auto; display: inline-grid; place-items: center; border-radius: 9px; color: #fff; font-size: 14px; }
    .cl-sq--lg { width: 44px; height: 44px; border-radius: 12px; font-size: 19px; }
    .cl-sq--blue, .cl-avatar--blue { background: var(--ios-blue, #007aff); }
    .cl-sq--green, .cl-avatar--green { background: var(--ios-green, #34c759); }
    .cl-sq--orange, .cl-avatar--orange { background: var(--ios-orange, #ff9500); }
    .cl-sq--purple, .cl-avatar--purple { background: var(--ios-purple, #af52de); }
    .cl-sq--pink, .cl-avatar--pink { background: var(--ios-pink, #ff2d55); }
    .cl-sq--teal, .cl-avatar--teal { background: var(--ios-teal, #30b0c7); }
    .cl-sq--indigo, .cl-avatar--indigo { background: var(--ios-indigo, #5856d6); }
    .cl-sq--red, .cl-avatar--red { background: var(--ios-red, #ff3b30); }
    .cl-sq--gray { background: #8e8e93; }

    /* Tarjetas-filtro */
    .cl-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(112px, 1fr)); gap: 10px; margin-bottom: 16px; }
    body.hp-app-shell .hp-main .cl-stat { display: flex; flex-direction: column; padding: 14px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); text-decoration: none; transition: transform .15s, box-shadow .15s; }
    body.hp-app-shell .hp-main .cl-stat:hover { transform: translateY(-2px); }
    body.hp-app-shell .hp-main .cl-stat.is-active { box-shadow: 0 0 0 2px var(--hp-primary), var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cl-stat .cl-sq { margin-bottom: 10px; }
    .cl-stat__value { color: var(--hp-ink); font-size: 24px; font-weight: 700; line-height: 1.1; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .cl-stat__label { color: var(--hp-muted); font-size: 12.5px; line-height: 1.3; }

    .cl-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; align-items: start; }
    .cl-card { border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cl-main { overflow: hidden; }
    .cl-side { display: flex; flex-direction: column; gap: 16px; }
    .cl-card__head { display: flex; align-items: flex-start; gap: 12px; padding: 16px 18px 8px; }
    .cl-card__head h3 { margin: 0; color: var(--hp-ink); font-size: 16px; font-weight: 700; }
    .cl-card__head p { margin: 2px 0 0; color: var(--hp-muted); font-size: 12.5px; }

    /* Buscador */
    .cl-search { position: relative; margin: 16px 16px 8px; }
    .cl-search > i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--hp-muted); font-size: 14px; }
    body.hp-app-shell .hp-main .cl-search input { width: 100%; height: 42px; padding: 0 40px 0 38px !important; border: 0 !important; border-radius: 12px !important; background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink); font-size: 15px; box-shadow: none !important; outline: 0; }
    .cl-search__clear { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #aeaeb2 !important; font-size: 16px; }
    .cl-list-head { display: flex; justify-content: space-between; gap: 10px; padding: 6px 20px; color: var(--hp-muted); font-size: 12.5px; }

    /* Filas */
    .cl-row { position: relative; display: grid; grid-template-columns: 46px minmax(0, 1fr) 92px 120px auto; align-items: center; gap: 14px; padding: 12px 16px 12px 20px; }
    .cl-row + .cl-row::before { content: ""; position: absolute; top: 0; left: 80px; right: 0; border-top: 1px solid var(--hp-border); }
    .cl-row:hover { background: rgba(var(--hp-primary-rgb), .03); }
    body.hp-app-shell .hp-main .cl-avatar { width: 46px; height: 46px; display: grid; place-items: center; border-radius: 50%; color: #fff; font-size: 16px; font-weight: 700; text-decoration: none; }
    .cl-row__main { min-width: 0; }
    body.hp-app-shell .hp-main .cl-row__name { display: block; color: var(--hp-ink); font-size: 15px; font-weight: 600; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    body.hp-app-shell .hp-main .cl-row__name:hover { color: var(--hp-primary); }
    .cl-row__tags { display: flex; flex-wrap: wrap; gap: 4px; margin: 3px 0; }
    .cl-row__tags:empty { display: none; }
    .cl-row__meta { display: flex; flex-wrap: wrap; gap: 4px 12px; color: var(--hp-muted); font-size: 12.5px; }
    .cl-row__meta i { margin-right: 3px; font-size: 10px; opacity: .8; }
    .cl-row__visits { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.2; }
    .cl-row__visits strong { color: var(--hp-ink); font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .cl-row__visits span { color: var(--hp-ink); font-size: 12px; }
    .cl-row__visits small { color: var(--hp-muted); font-size: 11.5px; }
    .cl-row__loyalty small { display: block; margin-top: 5px; color: var(--hp-muted); font-size: 11.5px; }
    .cl-dots { display: flex; gap: 4px; }
    .cl-dots i { width: 16px; height: 16px; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .16)); }
    .cl-dots i.is-on { background: var(--ios-green, #34c759); }
    .cl-row__actions { display: flex; align-items: center; gap: 6px; }
    body.hp-app-shell .hp-main .cl-icon { width: 32px; height: 32px; display: grid; place-items: center; border: 0; border-radius: 50%; font-size: 13px; text-decoration: none; cursor: pointer; }
    body.hp-app-shell .hp-main .cl-icon--green { background: rgba(52, 199, 89, .14); color: var(--ios-green, #34c759); }
    body.hp-app-shell .hp-main .cl-icon--wa { background: rgba(37, 211, 102, .14); color: #25d366; font-size: 15px; }
    body.hp-app-shell .hp-main .cl-icon--orange { background: rgba(255, 149, 0, .14); color: var(--ios-orange, #ff9500); }
    body.hp-app-shell .hp-main .cl-icon--red { background: rgba(255, 59, 48, .12); color: var(--ios-red, #ff3b30); }
    body.hp-app-shell .hp-main .cl-icon:hover { filter: brightness(.92); }
    body.hp-app-shell .hp-main .cl-chev { padding: 6px 2px 6px 6px; color: #c7c7cc; font-size: 13px; }

    .cl-tag { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 600; white-space: nowrap; text-decoration: none !important; }
    .cl-tag i { font-size: 9px; }
    .cl-tag--pink { background: rgba(255, 45, 85, .12); color: #d30f45; }
    .cl-tag--green { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .cl-tag--orange { background: rgba(255, 149, 0, .15); color: #c93400; }
    .cl-tag--blue { background: rgba(0, 122, 255, .12); color: #0062cc; }
    .cl-tag--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted) !important; }
    html[data-hp-theme="dark"] .cl-tag:not(.cl-tag--gray) { filter: brightness(1.6); }

    .cl-empty { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 44px 16px; text-align: center; }
    .cl-empty strong { margin-top: 6px; color: var(--hp-ink); font-size: 17px; }
    .cl-empty p { margin: 0 0 8px; color: var(--hp-muted); font-size: 14px; }
    .cl-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 20px; border-top: 1px solid var(--hp-border); color: var(--hp-muted); font-size: 13px; }
    .cl-foot .pagination { margin: 0; }

    /* Listas laterales */
    .cl-mini { padding: 4px 8px 12px; }
    body.hp-app-shell .hp-main .cl-mini__row { position: relative; display: flex; align-items: center; gap: 12px; padding: 8px 10px; border-radius: 12px; text-decoration: none; }
    .cl-mini__row:hover { background: rgba(var(--hp-primary-rgb), .05); }
    .cl-mini__row + .cl-mini__row::before { content: ""; position: absolute; top: 0; left: 56px; right: 10px; border-top: 1px solid var(--hp-border); }
    .cl-mini__row.is-past { opacity: .5; }
    .cl-mini__name { flex: 1; min-width: 0; color: var(--hp-ink); font-size: 14px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cl-mini__val { color: var(--hp-muted); font-size: 14px; font-weight: 600; font-variant-numeric: tabular-nums; }
    .cl-mini__empty { margin: 4px 10px 6px; color: var(--hp-muted); font-size: 13.5px; }
    .cl-date { width: 34px; flex: 0 0 auto; display: flex; flex-direction: column; align-items: center; overflow: hidden; border-radius: 8px; background: var(--ios-fill, rgba(120, 120, 128, .12)); line-height: 1; }
    .cl-date small { width: 100%; padding: 2px 0; background: var(--ios-red, #ff3b30); color: #fff; font-size: 8.5px; font-weight: 700; text-align: center; }
    .cl-date b { padding: 3px 0 4px; color: var(--hp-ink); font-size: 15px; }
    .cl-date.is-today { box-shadow: 0 0 0 2px var(--ios-pink, #ff2d55); }
    .cl-rank { width: 28px; height: 28px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 12.5px; font-weight: 700; }
    .cl-rank--1 { background: #ffcc00; color: #fff; }
    .cl-rank--2 { background: #aeaeb2; color: #fff; }
    .cl-rank--3 { background: #d0915a; color: #fff; }
    .cl-dup { padding: 8px 10px; }
    .cl-dup + .cl-dup { border-top: 1px solid var(--hp-border); }
    .cl-dup strong { display: block; margin-bottom: 5px; color: var(--hp-ink); font-size: 13px; }
    .cl-dup div { display: flex; flex-wrap: wrap; gap: 4px; }

    /* Modal */
    .cl-modal { overflow: hidden; border: 0 !important; border-radius: 22px !important; background: var(--hp-surface) !important; }
    .cl-modal__head { display: flex; align-items: center; gap: 12px; padding: 18px 20px 6px; }
    .cl-modal__head h2 { flex: 1; margin: 0; color: var(--hp-ink); font-size: 19px; font-weight: 700; }
    .cl-modal__close { width: 30px; height: 30px; display: grid; place-items: center; border: 0; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 12px; }
    .cl-modal__body { padding: 10px 20px 4px; }
    .cl-modal__body p { color: var(--hp-muted); font-size: 14px; }
    .cl-modal__body p strong { color: var(--hp-ink); }
    .cl-group { overflow: hidden; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); }
    .cl-field { display: flex; align-items: center; gap: 12px; min-height: 48px; margin: 0; padding: 0 14px; font-weight: 400; }
    .cl-field + .cl-field { border-top: 1px solid var(--hp-border); }
    .cl-field > span { flex: 0 0 100px; color: var(--hp-ink); font-size: 15px; }
    .cl-field--area { align-items: flex-start; padding-top: 12px; }
    body.hp-app-shell .cl-field :is(input, textarea) { flex: 1; min-width: 0; padding: 0 !important; border: 0 !important; background: transparent !important; box-shadow: none !important; color: var(--hp-ink); font-size: 15px; outline: 0; resize: none; }
    body.hp-app-shell .cl-field input { height: 46px; }
    .cl-modal__foot { display: flex; justify-content: flex-end; gap: 8px; padding: 16px 20px 20px; }

    @media (max-width: 1499.98px) {
        .cl-layout { grid-template-columns: minmax(0, 1fr); }
        .cl-side { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); align-items: start; }
    }
    @media (max-width: 1199.98px) {
        .cl-row { grid-template-columns: 46px minmax(0, 1fr) 80px auto; }
        .cl-row__loyalty { display: none; }
    }
    @media (max-width: 767.98px) {
        .cl-stats { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: 4px; }
        body.hp-app-shell .hp-main .cl-stat { flex: 0 0 132px; scroll-snap-align: start; }
        .cl-row { grid-template-columns: 42px minmax(0, 1fr) auto; gap: 10px; padding: 12px 14px; }
        .cl-row + .cl-row::before { left: 66px; }
        body.hp-app-shell .hp-main .cl-avatar { width: 42px; height: 42px; font-size: 14px; }
        .cl-row__visits { grid-column: 3; grid-row: 1; align-items: flex-end; }
        .cl-row__visits small { display: none; }
        .cl-row__actions { grid-column: 2 / -1; }
        .cl-list-head span:last-child { display: none; }
    }
    @media (max-width: 575.98px) {
        .cl-head__title { font-size: 28px; }
        .cl-head__actions, .cl-head__actions .cl-btn { flex: 1; }
        .cl-modal__foot .cl-btn { flex: 1; }
    }
</style>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('deleteClienteForm');
    if (!form || !window.jQuery) return;

    document.querySelectorAll('.js-delete-cliente').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = this.dataset.url;
            form.reset();
            document.getElementById('deleteClienteName').textContent = this.dataset.name;
            const visitas = parseInt(this.dataset.visitas, 10) || 0;
            document.getElementById('deleteClienteVisitas').textContent = visitas > 0
                ? (visitas === 1 ? 'Su visita se conserva' : 'Sus ' + visitas + ' visitas se conservan') + ' en el historial, pero perderá su progreso de fidelidad.'
                : 'No tiene visitas registradas.';
            window.jQuery('#deleteClienteModal').modal('show');
        });
    });

    window.jQuery('#deleteClienteModal').on('shown.bs.modal', function () {
        form.querySelector('[name="codigo_admin"]').focus();
    });

    form.addEventListener('submit', function () {
        const btn = form.querySelector('[type="submit"]');
        btn.disabled = true;
        btn.style.opacity = .6;
    });
});
</script>
@stop

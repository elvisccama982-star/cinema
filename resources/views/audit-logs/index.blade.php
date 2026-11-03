@extends('layouts.admin')

@section('title', 'Auditoría')

@section('content')
@php
    $hoy = now('America/Lima');
    $q = array_filter([
        'search' => $filtros['search'] ?: null,
        'modulo' => $filtros['modulo'] ?: null,
        'usuario' => $filtros['usuario'],
        'sensibles' => $filtros['sensibles'] ? 1 : null,
        'desde' => $filtros['desde']?->toDateString(),
        'hasta' => $filtros['hasta']?->toDateString(),
    ]);
    $presets = [
        'Hoy' => [$hoy->toDateString(), $hoy->toDateString()],
        '7 días' => [$hoy->copy()->subDays(6)->toDateString(), $hoy->toDateString()],
        '30 días' => [$hoy->copy()->subDays(29)->toDateString(), $hoy->toDateString()],
    ];
    $hayFiltros = count($q) > 0;
    $maxDia = max(1, collect($actividad)->max('total'));
    $diaTexto = function ($fecha) use ($hoy) {
        $f = $fecha->copy()->timezone('America/Lima');
        if ($f->isSameDay($hoy)) return 'Hoy';
        if ($f->isSameDay($hoy->copy()->subDay())) return 'Ayer';
        return ucfirst($f->translatedFormat($f->year === $hoy->year ? 'l j \d\e F' : 'l j \d\e F \d\e Y'));
    };
    $grupos = $logs->getCollection()->groupBy(fn ($l) => $l->created_at->copy()->timezone('America/Lima')->toDateString());
@endphp

<div class="au">
    <header class="au-head">
        <div>
            <span class="au-head__eyebrow"><i class="fas fa-shield-alt"></i> Seguridad</span>
            <h1 class="au-head__title">Auditoría</h1>
            <p class="au-head__sub">Quién hizo qué y cuándo: sesiones, cobros, cajas, permisos y cambios sensibles.</p>
        </div>
        <a href="{{ route('audit-logs.excel', $q) }}" class="au-btn au-btn--green"><i class="fas fa-file-excel"></i> Exportar</a>
    </header>

    {{-- Resumen --}}
    <section class="au-stats">
        <div class="au-stat">
            <span class="au-sq au-sq--blue"><i class="fas fa-stream"></i></span>
            <strong>{{ number_format($resumen['total']) }}</strong>
            <small>{{ $hayFiltros ? 'Eventos con estos filtros' : 'Eventos registrados' }}</small>
        </div>
        <div class="au-stat">
            <span class="au-sq au-sq--green"><i class="fas fa-calendar-day"></i></span>
            <strong>{{ number_format($resumen['hoy']) }}</strong>
            <small>Hoy</small>
        </div>
        <a href="{{ route('audit-logs.index', array_merge($q, ['sensibles' => $filtros['sensibles'] ? null : 1])) }}" class="au-stat au-stat--link {{ $filtros['sensibles'] ? 'is-active' : '' }}">
            <span class="au-sq au-sq--red"><i class="fas fa-exclamation-triangle"></i></span>
            <strong>{{ number_format($resumen['sensibles']) }}</strong>
            <small>Acciones sensibles {!! $filtros['sensibles'] ? '· <u>quitar filtro</u>' : '· ver' !!}</small>
        </a>
        <div class="au-stat">
            <span class="au-sq au-sq--purple"><i class="fas fa-users"></i></span>
            <strong>{{ number_format($resumen['usuarios']) }}</strong>
            <small>Usuarios con actividad</small>
        </div>
    </section>

    {{-- Actividad por día --}}
    <section class="au-card au-activity">
        <header class="au-card__head">
            <div>
                <h3>Actividad</h3>
                <p>{{ $actividad[0]['dia']->format('d/m') }} – {{ end($actividad)['dia']->format('d/m') }} · <b class="au-dot au-dot--blue"></b> eventos <b class="au-dot au-dot--red"></b> sensibles</p>
            </div>
        </header>
        <div class="au-bars" role="img" aria-label="Eventos por día">
            @foreach ($actividad as $d)
                @php $alto = $d['total'] > 0 ? max(6, round($d['total'] * 100 / $maxDia)) : 0; @endphp
                <a href="{{ route('audit-logs.index', array_merge($q, ['desde' => $d['dia']->toDateString(), 'hasta' => $d['dia']->toDateString()])) }}"
                   class="au-bar" title="{{ $d['dia']->translatedFormat('D j M') }}: {{ $d['total'] }} eventos{{ $d['sensibles'] ? ', ' . $d['sensibles'] . ' sensibles' : '' }}">
                    <span class="au-bar__fill" style="height: {{ $alto }}%">
                        @if ($d['sensibles'] > 0)<i style="height: {{ round($d['sensibles'] * 100 / max(1, $d['total'])) }}%"></i>@endif
                    </span>
                    <small>{{ count($actividad) <= 16 || $d['dia']->day % 5 === 1 ? $d['dia']->format('j') : '' }}</small>
                </a>
            @endforeach
        </div>
    </section>

    <div class="au-layout">
        <section class="au-main">
            {{-- Filtros --}}
            <form method="GET" action="{{ route('audit-logs.index') }}" class="au-card au-filters" id="auFiltros">
                <label class="au-search">
                    <i class="fas fa-search"></i>
                    <input type="search" name="search" value="{{ $filtros['search'] }}" placeholder="Buscar acción, usuario, elemento o detalle" autocomplete="off">
                </label>
                <div class="au-filters__row">
                    <select name="modulo" aria-label="Módulo" data-autosubmit>
                        <option value="">Todos los módulos</option>
                        @foreach ($modulosDisponibles as $m)
                            <option value="{{ $m }}" @selected($filtros['modulo'] === $m)>{{ $modulos[$m][0] ?? ucfirst($m) }}</option>
                        @endforeach
                    </select>
                    <select name="usuario" aria-label="Usuario" data-autosubmit>
                        <option value="">Todos los usuarios</option>
                        @foreach ($usuarios as $u)
                            <option value="{{ $u->id }}" @selected($filtros['usuario'] === $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="desde" value="{{ $filtros['desde']?->toDateString() }}" max="{{ $hoy->toDateString() }}" aria-label="Desde">
                    <input type="date" name="hasta" value="{{ $filtros['hasta']?->toDateString() }}" max="{{ $hoy->toDateString() }}" aria-label="Hasta">
                    @if ($filtros['sensibles'])<input type="hidden" name="sensibles" value="1">@endif
                    <button type="submit" class="au-btn au-btn--primary"><i class="fas fa-search"></i> Filtrar</button>
                </div>
                <div class="au-chips">
                    @foreach ($presets as $texto => [$d, $h])
                        <a href="{{ route('audit-logs.index', array_merge($q, ['desde' => $d, 'hasta' => $h])) }}"
                           class="au-chip {{ $filtros['desde']?->toDateString() === $d && $filtros['hasta']?->toDateString() === $h ? 'is-active' : '' }}">{{ $texto }}</a>
                    @endforeach
                    @if ($hayFiltros)
                        <a href="{{ route('audit-logs.index') }}" class="au-chip au-chip--clear"><i class="fas fa-times"></i> Quitar filtros</a>
                    @endif
                </div>
            </form>

            {{-- Línea de tiempo --}}
            @forelse ($grupos as $dia => $items)
                <h2 class="au-day">{{ $diaTexto(\Carbon\Carbon::parse($dia, 'America/Lima')) }} <span>{{ $items->count() }}</span></h2>
                <div class="au-group">
                    @foreach ($items as $log)
                        <details class="au-event {{ $log->es_sensible ? 'is-sensitive' : '' }}">
                            <summary>
                                <span class="au-sq au-sq--{{ $log->color }}"><i class="fas {{ $log->icono }}"></i></span>
                                <div class="au-event__main">
                                    <div class="au-event__title">
                                        <strong>{{ $log->accion_texto }}</strong>
                                        @if ($log->es_sensible)<span class="au-tag au-tag--red">Sensible</span>@endif
                                    </div>
                                    <div class="au-event__meta">
                                        <span class="au-who">{{ $log->actor->name ?? 'Sistema' }}</span>
                                        @if ($log->subject_label && $log->subject_label !== ($log->actor->name ?? null))
                                            <span>· {{ $log->subject_label }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="au-event__end">
                                    <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->copy()->timezone('America/Lima')->format('h:i A') }}</time>
                                    <span class="au-module">{{ $log->modulo_nombre }}</span>
                                </div>
                                <i class="fas fa-chevron-down au-caret"></i>
                            </summary>
                            <div class="au-event__detail">
                                @if ($log->description)<p>{{ $log->description }}</p>@endif
                                <dl>
                                    <div><dt>Fecha</dt><dd>{{ $log->created_at->copy()->timezone('America/Lima')->format('d/m/Y h:i:s A') }}</dd></div>
                                    <div><dt>Realizado por</dt><dd>{{ $log->actor->name ?? 'Sistema' }}@if ($log->actor?->email) <small>· {{ $log->actor->email }}</small>@endif</dd></div>
                                    @if ($log->subject_label)<div><dt>Elemento</dt><dd>{{ $log->subject_label }}@if ($log->subject_type) <small>· {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</small>@endif</dd></div>@endif
                                    @foreach ($log->datos as $clave => $valor)
                                        <div><dt>{{ $clave }}</dt><dd>{{ $valor }}</dd></div>
                                    @endforeach
                                    <div><dt>Código</dt><dd><code>{{ $log->action }}</code> <small>· evento #{{ $log->id }}</small></dd></div>
                                </dl>
                                <div class="au-event__actions">
                                    @if ($log->actor_id)
                                        <a href="{{ route('audit-logs.index', ['usuario' => $log->actor_id]) }}" class="au-link">Ver todo de {{ \Illuminate\Support\Str::of($log->actor->name ?? 'este usuario')->explode(' ')->first() }}</a>
                                    @endif
                                    <a href="{{ route('audit-logs.index', ['modulo' => $log->modulo]) }}" class="au-link">Ver todo de {{ $log->modulo_nombre }}</a>
                                </div>
                            </div>
                        </details>
                    @endforeach
                </div>
            @empty
                <div class="au-card au-empty">
                    <span class="au-sq au-sq--lg au-sq--gray"><i class="fas fa-search"></i></span>
                    <strong>Sin eventos</strong>
                    <p>{{ $hayFiltros ? 'No hay registros con estos filtros.' : 'Todavía no se registró actividad.' }}</p>
                    @if ($hayFiltros)<a href="{{ route('audit-logs.index') }}" class="au-btn au-btn--tinted">Quitar filtros</a>@endif
                </div>
            @endforelse

            @if ($logs->hasPages())
                <footer class="au-foot">
                    <span>{{ $logs->firstItem() }}–{{ $logs->lastItem() }} de {{ number_format($logs->total()) }}</span>
                    {{ $logs->onEachSide(1)->links('pagination::bootstrap-4') }}
                </footer>
            @endif
        </section>

        <aside class="au-side">
            <section class="au-card">
                <header class="au-card__head"><div><h3>Por módulo</h3><p>Toca uno para filtrar</p></div></header>
                <div class="au-mods">
                    @php $maxMod = max(1, (int) $porModulo->max('total')); @endphp
                    @forelse ($porModulo as $m)
                        @php [$nombreM, $iconoM, $colorM] = $modulos[$m->modulo] ?? [ucfirst($m->modulo), 'fa-circle', 'gray']; @endphp
                        <a href="{{ route('audit-logs.index', array_merge($q, ['modulo' => $filtros['modulo'] === $m->modulo ? null : $m->modulo])) }}" class="au-mod {{ $filtros['modulo'] === $m->modulo ? 'is-active' : '' }}">
                            <span class="au-sq au-sq--sm au-sq--{{ $colorM }}"><i class="fas {{ $iconoM }}"></i></span>
                            <div class="au-mod__body">
                                <div><span>{{ $nombreM }}</span><b>{{ $m->total }}</b></div>
                                <i class="au-mod__bar"><i class="au-bg--{{ $colorM }}" style="width: {{ round($m->total * 100 / $maxMod) }}%"></i></i>
                            </div>
                        </a>
                    @empty
                        <p class="au-side__empty">Sin datos.</p>
                    @endforelse
                </div>
            </section>

            <section class="au-card">
                <header class="au-card__head"><div><h3>Más activos</h3><p>Usuarios con más eventos</p></div></header>
                @forelse ($topUsuarios as $i => $t)
                    @php $nom = $t->actor->name ?? 'Usuario eliminado'; @endphp
                    <a href="{{ route('audit-logs.index', array_merge($q, ['usuario' => $t->actor_id])) }}" class="au-user">
                        <span class="au-avatar au-bg--{{ ['blue', 'purple', 'orange', 'green', 'pink'][$i % 5] }}">{{ mb_strtoupper(mb_substr($nom, 0, 1)) }}</span>
                        <div><strong>{{ $nom }}</strong><small>{{ $t->actor->email ?? '' }}</small></div>
                        <b>{{ $t->total }}</b>
                    </a>
                @empty
                    <p class="au-side__empty">Sin actividad de usuarios.</p>
                @endforelse
            </section>
        </aside>
    </div>
</div>
@stop

@section('css')
<style>
    .au { max-width: 1400px; margin: 0 auto; padding: 4px 0 32px; }
    .au-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 16px; }
    .au-head__eyebrow { color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .au-head__title { margin: 0; color: var(--hp-ink); font-size: 32px; font-weight: 700; letter-spacing: -.03em; }
    .au-head__sub { margin: 2px 0 0; color: var(--hp-muted); font-size: 14px; }

    body.hp-app-shell .hp-main .au-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; text-decoration: none; white-space: nowrap; cursor: pointer; }
    body.hp-app-shell .hp-main .au-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .hp-main .au-btn--tinted { background: rgba(var(--hp-primary-rgb), .12) !important; color: var(--hp-primary) !important; }
    body.hp-app-shell .hp-main .au-btn--green { background: rgba(52, 199, 89, .14) !important; color: #248a3d !important; }
    html[data-hp-theme="dark"] body.hp-app-shell .hp-main .au-btn--green { color: #30d158 !important; }

    .au-sq { width: 34px; height: 34px; flex: 0 0 auto; display: inline-grid; place-items: center; border-radius: 10px; color: #fff; font-size: 14px; }
    .au-sq--sm { width: 28px; height: 28px; border-radius: 8px; font-size: 12px; }
    .au-sq--lg { width: 44px; height: 44px; border-radius: 12px; font-size: 18px; }
    .au-sq--blue, .au-bg--blue { background: var(--ios-blue, #007aff); }
    .au-sq--green, .au-bg--green { background: var(--ios-green, #34c759); }
    .au-sq--orange, .au-bg--orange { background: var(--ios-orange, #ff9500); }
    .au-sq--purple, .au-bg--purple { background: var(--ios-purple, #af52de); }
    .au-sq--pink, .au-bg--pink { background: var(--ios-pink, #ff2d55); }
    .au-sq--teal, .au-bg--teal { background: var(--ios-teal, #30b0c7); }
    .au-sq--indigo, .au-bg--indigo { background: var(--ios-indigo, #5856d6); }
    .au-sq--red, .au-bg--red { background: var(--ios-red, #ff3b30); }
    .au-sq--gray, .au-bg--gray { background: #8e8e93; }

    .au-card { border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .au-card__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 16px 18px 6px; }
    .au-card__head h3 { margin: 0; color: var(--hp-ink); font-size: 16px; font-weight: 700; }
    .au-card__head p { margin: 2px 0 0; color: var(--hp-muted); font-size: 12.5px; }
    .au-dot { display: inline-block; width: 8px; height: 8px; margin: 0 2px 0 6px; border-radius: 50%; }
    .au-dot--blue { background: var(--hp-primary); }
    .au-dot--red { background: var(--ios-red, #ff3b30); }

    /* Resumen */
    .au-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
    .au-stat { display: grid; grid-template-columns: auto minmax(0, 1fr); grid-template-rows: auto auto; column-gap: 12px; align-items: center; padding: 14px 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); text-decoration: none !important; }
    .au-stat .au-sq { grid-row: span 2; }
    .au-stat strong { color: var(--hp-ink); font-size: 24px; font-weight: 700; line-height: 1.1; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .au-stat small { color: var(--hp-muted); font-size: 12.5px; }
    .au-stat--link:hover { transform: translateY(-1px); }
    .au-stat.is-active { box-shadow: 0 0 0 2px var(--ios-red, #ff3b30); }

    /* Gráfico de actividad */
    .au-activity { margin-bottom: 14px; }
    .au-bars { display: flex; align-items: flex-end; gap: 4px; height: 110px; padding: 6px 18px 14px; }
    .au-bar { flex: 1; min-width: 0; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: 4px; text-decoration: none !important; }
    .au-bar__fill { position: relative; width: 100%; max-width: 26px; display: flex; flex-direction: column-reverse; overflow: hidden; border-radius: 6px; background: var(--hp-primary); transition: filter .15s; }
    .au-bar__fill i { display: block; width: 100%; background: var(--ios-red, #ff3b30); }
    .au-bar:hover .au-bar__fill { filter: brightness(1.15); }
    .au-bar small { height: 12px; color: var(--hp-muted); font-size: 10.5px; line-height: 12px; }

    .au-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 16px; align-items: start; }
    .au-main { min-width: 0; }

    /* Filtros */
    .au-filters { padding: 14px; }
    .au-search { position: relative; display: block; margin: 0 0 10px; }
    .au-search i { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--hp-muted); font-size: 13px; }
    body.hp-app-shell .hp-main .au-filters :is(input, select) { box-sizing: border-box; height: 38px !important; min-height: 0 !important; padding: 0 12px !important; border: 0 !important; border-radius: 10px !important; background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink); font-size: 14px; font-weight: 400 !important; box-shadow: none !important; outline: 0; }
    body.hp-app-shell .hp-main .au-search input { width: 100%; height: 40px !important; padding-left: 36px !important; font-size: 15px; }
    .au-filters__row { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 8px; }
    .au-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    body.hp-app-shell .hp-main .au-chip { padding: 6px 13px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-ink); font-size: 13px; font-weight: 500; text-decoration: none; }
    body.hp-app-shell .hp-main .au-chip.is-active { background: var(--hp-primary); color: #fff; }
    body.hp-app-shell .hp-main .au-chip--clear { background: rgba(255, 59, 48, .1); color: var(--ios-red, #ff3b30); }

    /* Línea de tiempo */
    .au-day { display: flex; align-items: center; gap: 8px; margin: 22px 16px 8px; color: var(--hp-ink); font-size: 17px; font-weight: 700; letter-spacing: -.01em; }
    .au-day span { padding: 1px 8px; border-radius: 999px; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 12px; font-weight: 600; }
    .au-group { overflow: hidden; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .au-event { position: relative; }
    .au-event + .au-event::before { content: ""; position: absolute; top: 0; left: 62px; right: 0; border-top: 1px solid var(--hp-border); }
    .au-event.is-sensitive { box-shadow: inset 3px 0 0 var(--ios-red, #ff3b30); }
    .au-event summary { display: flex; align-items: center; gap: 14px; padding: 12px 16px; cursor: pointer; list-style: none; }
    .au-event summary::-webkit-details-marker { display: none; }
    .au-event summary:hover { background: rgba(var(--hp-primary-rgb), .04); }
    .au-event__main { flex: 1; min-width: 0; }
    .au-event__title { display: flex; align-items: center; gap: 8px; }
    .au-event__title strong { color: var(--hp-ink); font-size: 14.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .au-event__meta { color: var(--hp-muted); font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .au-who { color: var(--hp-ink); font-weight: 500; }
    .au-event__end { display: flex; flex-direction: column; align-items: flex-end; gap: 2px; }
    .au-event__end time { color: var(--hp-ink); font-size: 13px; font-weight: 500; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .au-module { color: var(--hp-muted); font-size: 11.5px; white-space: nowrap; }
    .au-caret { color: #c7c7cc; font-size: 11px; transition: transform .2s; }
    .au-event[open] .au-caret { transform: rotate(180deg); }
    .au-event[open] summary { background: rgba(var(--hp-primary-rgb), .04); }
    .au-tag { flex: 0 0 auto; padding: 1px 7px; border-radius: 999px; font-size: 11px; font-weight: 600; }
    .au-tag--red { background: rgba(255, 59, 48, .12); color: var(--ios-red, #ff3b30); }

    .au-event__detail { margin: 0 16px 14px 64px; padding: 12px 14px; border-radius: 14px; background: var(--ios-fill, rgba(120, 120, 128, .08)); }
    .au-event__detail p { margin: 0 0 8px; color: var(--hp-ink); font-size: 14px; }
    .au-event__detail dl { display: grid; grid-template-columns: minmax(0, 1fr); margin: 0; }
    .au-event__detail dl div { display: grid; grid-template-columns: 150px minmax(0, 1fr); gap: 10px; padding: 5px 0; border-top: 1px solid var(--hp-border); }
    .au-event__detail dl div:first-child { border-top: 0; }
    .au-event__detail dt { color: var(--hp-muted); font-size: 12.5px; font-weight: 500; }
    .au-event__detail dd { margin: 0; color: var(--hp-ink); font-size: 13px; overflow-wrap: anywhere; }
    .au-event__detail dd small { color: var(--hp-muted); }
    .au-event__detail code { padding: 1px 6px; border-radius: 6px; background: var(--hp-surface); color: var(--hp-ink); font-size: 12px; }
    .au-event__actions { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 8px; }
    body.hp-app-shell .hp-main .au-link { color: var(--hp-primary); font-size: 13px; font-weight: 600; text-decoration: none; }

    .au-empty { display: flex; flex-direction: column; align-items: center; gap: 6px; margin-top: 16px; padding: 44px 16px; text-align: center; }
    .au-empty strong { margin-top: 6px; color: var(--hp-ink); font-size: 17px; }
    .au-empty p { margin: 0 0 8px; color: var(--hp-muted); font-size: 14px; }
    .au-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-top: 14px; padding: 0 8px; color: var(--hp-muted); font-size: 13px; }
    .au-foot .pagination { margin: 0; }

    /* Lateral */
    .au-side { display: flex; flex-direction: column; gap: 14px; }
    .au-mods { padding: 4px 10px 12px; }
    body.hp-app-shell .hp-main .au-mod { display: flex; align-items: center; gap: 10px; padding: 7px 8px; border-radius: 12px; text-decoration: none; }
    .au-mod:hover, .au-mod.is-active { background: rgba(var(--hp-primary-rgb), .07); }
    .au-mod__body { flex: 1; min-width: 0; }
    .au-mod__body > div { display: flex; justify-content: space-between; color: var(--hp-ink); font-size: 13.5px; }
    .au-mod__body b { font-variant-numeric: tabular-nums; }
    .au-mod__bar { display: block; height: 5px; margin-top: 4px; border-radius: 99px; background: var(--ios-fill, rgba(120, 120, 128, .12)); overflow: hidden; }
    .au-mod__bar i { display: block; height: 100%; border-radius: inherit; }
    body.hp-app-shell .hp-main .au-user { display: flex; align-items: center; gap: 10px; margin: 0 10px; padding: 8px; border-radius: 12px; text-decoration: none; }
    .au-user:last-child { margin-bottom: 10px; }
    .au-user:hover { background: rgba(var(--hp-primary-rgb), .06); }
    .au-avatar { width: 32px; height: 32px; flex: 0 0 auto; display: grid; place-items: center; border-radius: 50%; color: #fff; font-size: 13px; font-weight: 700; }
    .au-user div { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .au-user strong { color: var(--hp-ink); font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .au-user small { color: var(--hp-muted); font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .au-user > b { color: var(--hp-muted); font-size: 13px; font-variant-numeric: tabular-nums; }
    .au-side__empty { margin: 0 18px 14px; color: var(--hp-muted); font-size: 13px; }

    @media (max-width: 1199.98px) {
        .au-layout { grid-template-columns: minmax(0, 1fr); }
        .au-side { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); align-items: start; }
    }
    @media (max-width: 767.98px) {
        .au-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .au-stat { grid-template-columns: 1fr; padding: 12px; }
        .au-stat .au-sq { grid-row: auto; margin-bottom: 8px; }
        .au-stat strong { font-size: 20px; }
        .au-bars { gap: 2px; padding: 6px 12px 12px; }
        .au-event summary { gap: 10px; padding: 11px 12px; }
        .au-event + .au-event::before { left: 56px; }
        .au-event__detail { margin: 0 12px 12px; }
        .au-event__detail dl div { grid-template-columns: 110px minmax(0, 1fr); }
        .au-module, .au-caret { display: none; }
    }
    @media (max-width: 575.98px) {
        .au-head__title { font-size: 28px; }
        .au-head .au-btn { width: 100%; }
    }
</style>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Los selectores de módulo y usuario aplican el filtro al cambiar
    document.querySelectorAll('#auFiltros [data-autosubmit]').forEach(function (s) {
        s.addEventListener('change', function () { this.form.submit(); });
    });
});
</script>
@stop

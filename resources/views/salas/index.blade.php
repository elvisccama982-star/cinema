@extends('layouts.admin')

@section('title', 'Salas y aforos')
@section('plugins.Sweetalert2', true)

@section('content_header')
<div class="rooms-heading">
    <div class="rooms-heading__copy">
        <span class="rooms-eyebrow"><i class="fas fa-circle-notch" aria-hidden="true"></i> Operación del complejo</span>
        <h1>Salas y aforos</h1>
        <p>Disponibilidad, funciones activas y capacidad del complejo en una sola vista.</p>
    </div>

    <div class="rooms-heading__actions">
        @can('rooms.view')
            <a href="{{ route('salas.export-pdf') }}" class="rooms-btn rooms-btn--secondary" target="_blank" rel="noopener">
                <i class="far fa-file-pdf" aria-hidden="true"></i>
                <span>Exportar PDF</span>
            </a>
        @endcan
        @can('rooms.create')
            <button type="button" class="rooms-btn rooms-btn--primary" data-toggle="modal" data-target="#modalAgregarSala">
                <i class="fas fa-plus" aria-hidden="true"></i>
                <span>Nueva sala</span>
            </button>
        @endcan
    </div>
</div>
@stop

@section('content')
@php
    $hasFilters = filled($filters['q']) || filled($filters['estado']) || filled($filters['tipo']);
@endphp

<div class="rooms-page">
    @if(session('success'))
        <div class="rooms-alert rooms-alert--success" role="status">
            <i class="fas fa-check-circle" aria-hidden="true"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="rooms-alert rooms-alert--danger" role="alert">
            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
            <div>
                <strong>{{ $errors->hasAny(['nombre', 'capacidad', 'tipo', 'estado']) ? 'No pudimos guardar la sala.' : 'No se pudo completar la acción.' }}</strong>
                <span>{{ $errors->first() }}</span>
            </div>
        </div>
    @endif

    <section class="room-overview" aria-label="Resumen de salas">
        <div class="room-overview__lead">
            <span class="room-overview__label">Disponibilidad ahora</span>
            <div class="room-overview__value">
                <strong>{{ $roomSummary['disponibles'] }}</strong>
                <span>de {{ $roomSummary['total'] }} salas listas</span>
            </div>
            <div class="room-overview__track" aria-hidden="true">
                <span style="width: {{ $roomSummary['total'] > 0 ? round(($roomSummary['disponibles'] / $roomSummary['total']) * 100) : 0 }}%"></span>
            </div>
        </div>

        <a href="{{ route('salas.index', ['estado' => 'ocupado']) }}" class="room-overview__metric">
            <span class="room-overview__dot room-overview__dot--occupied"></span>
            <span class="room-overview__metric-copy"><small>En función</small><strong>{{ $roomSummary['ocupadas'] }}</strong></span>
        </a>
        <a href="{{ route('salas.index', ['estado' => 'mantenimiento']) }}" class="room-overview__metric">
            <span class="room-overview__dot room-overview__dot--maintenance"></span>
            <span class="room-overview__metric-copy"><small>Mantenimiento</small><strong>{{ $roomSummary['mantenimiento'] }}</strong></span>
        </a>
        <div class="room-overview__metric">
            <span class="room-overview__icon"><i class="fas fa-chair" aria-hidden="true"></i></span>
            <span class="room-overview__metric-copy"><small>Aforo total</small><strong>{{ number_format($roomSummary['aforo']) }}</strong></span>
        </div>
    </section>

    <section class="rooms-workbench" aria-label="Filtros de salas">
        <div class="rooms-segments" role="navigation" aria-label="Filtrar por estado">
            <a href="{{ route('salas.index', array_filter(['q' => $filters['q'], 'tipo' => $filters['tipo']])) }}"
               class="rooms-segment {{ ! $filters['estado'] ? 'is-active' : '' }}">
                Todas <span>{{ $roomSummary['total'] }}</span>
            </a>
            <a href="{{ route('salas.index', array_filter(['q' => $filters['q'], 'tipo' => $filters['tipo'], 'estado' => 'disponible'])) }}"
               class="rooms-segment {{ $filters['estado'] === 'disponible' ? 'is-active' : '' }}">
                Disponibles <span>{{ $roomSummary['disponibles'] }}</span>
            </a>
            <a href="{{ route('salas.index', array_filter(['q' => $filters['q'], 'tipo' => $filters['tipo'], 'estado' => 'ocupado'])) }}"
               class="rooms-segment {{ $filters['estado'] === 'ocupado' ? 'is-active' : '' }}">
                Ocupadas <span>{{ $roomSummary['ocupadas'] }}</span>
            </a>
            <a href="{{ route('salas.index', array_filter(['q' => $filters['q'], 'tipo' => $filters['tipo'], 'estado' => 'mantenimiento'])) }}"
               class="rooms-segment {{ $filters['estado'] === 'mantenimiento' ? 'is-active' : '' }}">
                Mantenimiento <span>{{ $roomSummary['mantenimiento'] }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('salas.index') }}" class="rooms-filter-form">
            @if($filters['estado'])
                <input type="hidden" name="estado" value="{{ $filters['estado'] }}">
            @endif
            <label class="rooms-search" for="roomSearch">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input id="roomSearch" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Buscar por nombre…" autocomplete="off">
            </label>
            <label class="sr-only" for="roomType">Tipo de sala</label>
            <select id="roomType" name="tipo" class="rooms-select">
                <option value="">Todos los tipos</option>
                <option value="Normal" {{ $filters['tipo'] === 'Normal' ? 'selected' : '' }}>Tradicional</option>
                <option value="VIP" {{ $filters['tipo'] === 'VIP' ? 'selected' : '' }}>VIP</option>
            </select>
            <button type="submit" class="rooms-filter-submit" aria-label="Aplicar filtros">
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </button>
            @if($hasFilters)
                <a href="{{ route('salas.index') }}" class="rooms-clear" title="Limpiar filtros" aria-label="Limpiar filtros">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </a>
            @endif
        </form>
    </section>

    <div class="rooms-results-heading">
        <div>
            <span class="rooms-results-heading__label">Mapa operativo</span>
            <strong>{{ $salas->total() }} {{ $salas->total() === 1 ? 'sala encontrada' : 'salas encontradas' }}</strong>
        </div>
        @if($hasFilters)
            <span class="rooms-results-heading__filtered"><i class="fas fa-filter" aria-hidden="true"></i> Filtros activos</span>
        @endif
    </div>

    @if($salas->count())
        <div class="rooms-grid">
            @foreach($salas as $sala)
                @php
                    $alquilerActivo = $sala->alquilerActivo;
                    $clienteActivo = $alquilerActivo?->clienteRegistro;
                    $peliculaActiva = $alquilerActivo?->pelicula;
                    $registroActivo = $alquilerActivo?->registradoPor;
                    $productosActivos = $alquilerActivo ? $alquilerActivo->consumoProductos() : collect();
                    $unidadesProductos = (int) $productosActivos->sum('cantidad');
                    $estadoSala = strtolower((string) $sala->estado);
                    $esVip = strtoupper((string) $sala->tipo) === 'VIP';
                    $clienteNombre = $clienteActivo?->nombre_completo
                        ?: $clienteActivo?->nombre
                        ?: $alquilerActivo?->cliente;
                    // Horario de la función activa en 12 h y tiempo restante (soporta cruce de medianoche)
                    $sesion = null;
                    if ($alquilerActivo && $alquilerActivo->hora_entrada && $alquilerActivo->hora_salida) {
                        $baseDia = optional($alquilerActivo->created_at)->timezone('America/Lima') ?? now('America/Lima');
                        $ini = \Carbon\Carbon::parse($baseDia->format('Y-m-d') . ' ' . $alquilerActivo->hora_entrada, 'America/Lima');
                        $fin = \Carbon\Carbon::parse($baseDia->format('Y-m-d') . ' ' . $alquilerActivo->hora_salida, 'America/Lima');
                        if ($fin->lte($ini)) {
                            $fin->addDay();
                        }
                        $ahora = now('America/Lima');
                        $total = max($ini->diffInMinutes($fin), 1);
                        $fmtMin = fn ($m) => trim((intdiv($m, 60) ? intdiv($m, 60) . ' h ' : '') . ($m % 60 ? ($m % 60) . ' min' : '')) ?: '0 min';
                        if ($ahora->lt($ini)) {
                            $estadoTiempo = ['texto' => 'Empieza en ' . $fmtMin((int) $ahora->diffInMinutes($ini)), 'clase' => 'soon'];
                            $avance = 0;
                        } elseif ($ahora->lt($fin)) {
                            $estadoTiempo = ['texto' => 'Quedan ' . $fmtMin((int) $ahora->diffInMinutes($fin)), 'clase' => 'live'];
                            $avance = round($ini->diffInMinutes($ahora) / $total * 100);
                        } else {
                            $estadoTiempo = ['texto' => 'Terminó hace ' . $fmtMin((int) $fin->diffInMinutes($ahora)) . ' · por cobrar', 'clase' => 'late'];
                            $avance = 100;
                        }
                        $sesion = [
                            'entrada' => $ini->format('h:i A'),
                            'salida' => $fin->format('h:i A'),
                            'avance' => $avance,
                        ] + $estadoTiempo;
                    }
                    $tieneHistorial = ($sala->alquileres_count ?? 0) > 0;
                    $estadoConfig = match($estadoSala) {
                        'disponible' => ['label' => 'Disponible', 'class' => 'available', 'icon' => 'fa-check'],
                        'ocupado' => ['label' => 'En función', 'class' => 'occupied', 'icon' => 'fa-play'],
                        'mantenimiento' => ['label' => 'Mantenimiento', 'class' => 'maintenance', 'icon' => 'fa-tools'],
                        default => ['label' => 'Por revisar', 'class' => 'unknown', 'icon' => 'fa-question'],
                    };
                @endphp

                <article class="room-card room-card--{{ $estadoConfig['class'] }} {{ $esVip ? 'room-card--vip' : '' }}">
                    <div class="room-card__screen" aria-hidden="true">
                        <span></span>
                    </div>

                    <header class="room-card__header">
                        <div class="room-card__identity">
                            <div class="room-card__badges">
                                <span class="room-status room-status--{{ $estadoConfig['class'] }}">
                                    <i class="fas {{ $estadoConfig['icon'] }}" aria-hidden="true"></i>
                                    {{ $estadoConfig['label'] }}
                                </span>
                                @if($esVip)
                                    <span class="room-vip"><i class="fas fa-crown" aria-hidden="true"></i> VIP</span>
                                @endif
                            </div>
                            <h2>{{ $sala->nombre }}</h2>
                            <span class="room-card__type">
                                {{ $esVip ? 'Premium' : 'Tradicional' }}
                                · {{ $sala->servicios_hoy ?? 0 }} {{ ($sala->servicios_hoy ?? 0) === 1 ? 'servicio' : 'servicios' }} hoy
                            </span>
                        </div>
                        <div class="room-capacity" title="Capacidad de la sala">
                            <i class="fas fa-chair" aria-hidden="true"></i>
                            <strong>{{ $sala->capacidad }}</strong>
                            <span>butacas</span>
                        </div>
                    </header>

                    <div class="room-card__body">
                        @if($estadoSala === 'ocupado' && $alquilerActivo)
                            <div class="room-session">
                                <div class="room-session__topline">
                                    <span>Proyección actual</span>
                                    @if($sesion)
                                        <span class="room-session__time room-session__time--{{ $sesion['clase'] }}"><i class="far fa-clock" aria-hidden="true"></i> {{ $sesion['texto'] }}</span>
                                    @endif
                                </div>
                                <h3 title="{{ $peliculaActiva?->titulo ?? 'Película no asignada' }}">
                                    {{ $peliculaActiva?->titulo ?? 'Película no asignada' }}
                                </h3>
                                @if($sesion)
                                    <div class="room-session__progress room-session__progress--{{ $sesion['clase'] }}" role="progressbar" aria-valuenow="{{ $sesion['avance'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avance de la función">
                                        <span style="width: {{ $sesion['avance'] }}%"></span>
                                    </div>
                                @endif
                                <dl class="room-session__details">
                                    <div>
                                        <dt>Cliente</dt>
                                        <dd title="{{ $clienteNombre ?? 'Sin cliente' }}">{{ $clienteNombre ?? 'Sin cliente' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Horario</dt>
                                        <dd>{{ $sesion ? $sesion['entrada'] . ' – ' . $sesion['salida'] : 'Sin dato' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Registro</dt>
                                        <dd>{{ $registroActivo?->name ?? 'Sistema' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Extras</dt>
                                        <dd title="{{ $productosActivos->pluck('nombre')->implode(', ') }}">
                                            @if($unidadesProductos > 0)
                                                {{ $unidadesProductos }} {{ $unidadesProductos === 1 ? 'producto' : 'productos' }} · S/ {{ number_format($productosActivos->sum('subtotal'), 2) }}
                                            @else
                                                Sin productos
                                            @endif
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        @elseif($estadoSala === 'ocupado')
                            <div class="room-notice room-notice--warning">
                                <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                                <div>
                                    <strong>Estado desincronizado</strong>
                                    <span>Figura ocupada, pero no tiene un servicio en curso.</span>
                                    @can('rooms.edit')
                                        <a href="{{ route('salas.edit', $sala) }}" class="room-notice__link">Corregir estado <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                                    @endcan
                                </div>
                            </div>
                        @elseif($estadoSala === 'mantenimiento')
                            <div class="room-notice room-notice--maintenance">
                                <i class="fas fa-wrench" aria-hidden="true"></i>
                                <div><strong>Fuera de operación</strong><span>Revisa la sala antes de habilitar una nueva función.</span></div>
                            </div>
                        @else
                            <div class="room-notice room-notice--ready">
                                <i class="fas fa-check-circle" aria-hidden="true"></i>
                                <div><strong>Lista para recibir público</strong><span>Aforo disponible: {{ $sala->capacidad }} personas.</span></div>
                            </div>
                        @endif
                    </div>

                    <footer class="room-card__footer">
                        <div class="room-card__primary-action">
                            @if($estadoSala === 'disponible')
                                @can('services.create')
                                    <a href="{{ route('alquileres.create', ['sala_id' => $sala->id]) }}" class="room-action room-action--start">
                                        <i class="fas fa-play" aria-hidden="true"></i> Iniciar servicio
                                    </a>
                                @else
                                    <button class="room-action room-action--disabled" disabled><i class="fas fa-lock" aria-hidden="true"></i> Disponible</button>
                                @endcan
                            @elseif($alquilerActivo)
                                @can('services.view')
                                    <a href="{{ route('alquileres.show', $alquilerActivo->id) }}" class="room-action room-action--view">
                                        <i class="fas fa-external-link-alt" aria-hidden="true"></i> Ver servicio
                                    </a>
                                @else
                                    <button class="room-action room-action--disabled" disabled><i class="fas fa-lock" aria-hidden="true"></i> En función</button>
                                @endcan
                            @else
                                <button class="room-action room-action--disabled" disabled><i class="fas fa-ban" aria-hidden="true"></i> No disponible</button>
                            @endif
                        </div>

                        <div class="room-card__tools" aria-label="Acciones para {{ $sala->nombre }}">
                            @can('rooms.edit')
                                <a href="{{ route('salas.edit', $sala) }}" class="room-tool" title="Editar {{ $sala->nombre }}" aria-label="Editar {{ $sala->nombre }}">
                                    <i class="fas fa-sliders-h" aria-hidden="true"></i>
                                </a>
                            @endcan
                            @can('rooms.delete')
                                @if($tieneHistorial)
                                    <button type="button" class="room-tool room-tool--locked" disabled
                                            title="No se puede eliminar: tiene {{ $sala->alquileres_count }} servicio(s) registrados. Ponla en mantenimiento."
                                            aria-label="Eliminar {{ $sala->nombre }} no disponible: tiene historial">
                                        <i class="far fa-trash-alt" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <button type="button" class="room-tool room-tool--danger btnEliminarSala"
                                            data-id="{{ $sala->id }}" data-name="{{ $sala->nombre }}"
                                            title="Eliminar {{ $sala->nombre }}" aria-label="Eliminar {{ $sala->nombre }}">
                                        <i class="far fa-trash-alt" aria-hidden="true"></i>
                                    </button>
                                @endif
                            @endcan
                        </div>
                    </footer>
                </article>
            @endforeach
        </div>

        @if($salas->hasPages())
            <nav class="rooms-pagination" aria-label="Paginación de salas">
                {{ $salas->links('pagination::bootstrap-4') }}
            </nav>
        @endif
    @else
        <div class="rooms-empty">
            <div class="rooms-empty__screen"><i class="fas fa-search" aria-hidden="true"></i></div>
            <h2>{{ $hasFilters ? 'No encontramos salas con estos filtros' : 'Aún no hay salas configuradas' }}</h2>
            <p>{{ $hasFilters ? 'Prueba otro nombre, estado o tipo de sala.' : 'Crea la primera sala para empezar a controlar el aforo del complejo.' }}</p>
            @if($hasFilters)
                <a href="{{ route('salas.index') }}" class="rooms-btn rooms-btn--secondary">Limpiar filtros</a>
            @else
                @can('rooms.create')
                    <button type="button" class="rooms-btn rooms-btn--primary" data-toggle="modal" data-target="#modalAgregarSala">
                        <i class="fas fa-plus" aria-hidden="true"></i> Crear primera sala
                    </button>
                @endcan
            @endif
        </div>
    @endif
</div>

@can('rooms.create')
<div class="modal fade" id="modalAgregarSala" tabindex="-1" role="dialog" aria-labelledby="modalAgregarSalaTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content rooms-modal">
            <div class="rooms-modal__header">
                <div class="rooms-modal__icon"><i class="fas fa-video" aria-hidden="true"></i></div>
                <div>
                    <span>Nueva configuración</span>
                    <h2 id="modalAgregarSalaTitle">Crear sala</h2>
                </div>
                <button type="button" class="rooms-modal__close" data-dismiss="modal" aria-label="Cerrar">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('salas.store') }}">
                @csrf
                <div class="rooms-modal__body">
                    <p class="rooms-modal__intro">Define la identidad, capacidad y estado operativo inicial de la sala.</p>
                    <div class="rooms-form-grid">
                        <div class="rooms-field">
                            <label for="nombre">Nombre de la sala</label>
                            <input id="nombre" name="nombre" type="text" value="{{ old('nombre') }}" placeholder="Ej. Sala 04" required autofocus>
                            @error('nombre')<span class="rooms-field__error">{{ $message }}</span>@enderror
                        </div>
                        <div class="rooms-field">
                            <label for="capacidad">Aforo</label>
                            <div class="rooms-field__suffix">
                                <input id="capacidad" name="capacidad" type="number" min="1" value="{{ old('capacidad') }}" placeholder="120" required>
                                <span>butacas</span>
                            </div>
                            @error('capacidad')<span class="rooms-field__error">{{ $message }}</span>@enderror
                        </div>
                        <div class="rooms-field">
                            <label for="tipo">Tipo de experiencia</label>
                            <select id="tipo" name="tipo" required>
                                <option value="Normal" {{ old('tipo') === 'Normal' ? 'selected' : '' }}>Tradicional</option>
                                <option value="VIP" {{ old('tipo') === 'VIP' ? 'selected' : '' }}>VIP / Premium</option>
                            </select>
                            @error('tipo')<span class="rooms-field__error">{{ $message }}</span>@enderror
                        </div>
                        <div class="rooms-field">
                            <label for="estado">Estado inicial</label>
                            <select id="estado" name="estado" required>
                                <option value="disponible" {{ old('estado', 'disponible') === 'disponible' ? 'selected' : '' }}>Disponible</option>
                                <option value="mantenimiento" {{ old('estado') === 'mantenimiento' ? 'selected' : '' }}>Mantenimiento</option>
                            </select>
                            <span class="rooms-field__hint">Pasa a "En función" sola al iniciar un servicio.</span>
                            @error('estado')<span class="rooms-field__error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
                <div class="rooms-modal__footer">
                    <button type="button" class="rooms-btn rooms-btn--secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="rooms-btn rooms-btn--primary"><i class="fas fa-check" aria-hidden="true"></i> Guardar sala</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@can('rooms.delete')
<div class="modal fade" id="modalEliminarSala" tabindex="-1" role="dialog" aria-labelledby="modalEliminarSalaTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content rooms-modal rooms-modal--danger">
            <div class="rooms-modal__header">
                <div class="rooms-modal__icon"><i class="fas fa-power-off" aria-hidden="true"></i></div>
                <div>
                    <span>Acción protegida</span>
                    <h2 id="modalEliminarSalaTitle">Eliminar sala</h2>
                </div>
                <button type="button" class="rooms-modal__close" data-dismiss="modal" aria-label="Cerrar"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <div class="rooms-modal__body">
                <p class="rooms-modal__intro">Eliminarás <strong id="salaEliminarNombre"></strong> del sistema. Esta acción requiere autorización.</p>
                <div class="rooms-field">
                    <label for="codigo_admin_sala">PIN de autorización</label>
                    <input type="password" id="codigo_admin_sala" inputmode="numeric" autocomplete="one-time-code" placeholder="Ingresa el PIN">
                    <span id="mensajeErrorSala" class="rooms-field__error" role="alert"></span>
                </div>
            </div>
            <div class="rooms-modal__footer">
                <button type="button" class="rooms-btn rooms-btn--secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" id="confirmarEliminarSala" class="rooms-btn rooms-btn--danger"><i class="far fa-trash-alt" aria-hidden="true"></i> Eliminar sala</button>
            </div>
        </div>
    </div>
</div>
@endcan
@stop

@section('css')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --cinema-ink: #172033;
        --cinema-ink-soft: #445066;
        --cinema-muted: #7a8598;
        --cinema-canvas: #f4f6f9;
        --cinema-screen: #ffffff;
        --cinema-inset: #f0f2f6;
        --cinema-line: rgba(23, 32, 51, .09);
        --projector-blue: var(--hp-primary, #2563eb);
        --projector-blue-deep: var(--hp-primary-dark, #1d4ed8);
        --signal-green: #16a34a;
        --signal-green-soft: #eaf7ee;
        --marquee-amber: #d97706;
        --marquee-amber-soft: #fffbeb;
        --curtain-red: #dc2626;
        --curtain-red-hover: #b91c1c;
        --curtain-red-soft: #fef2f2;
        --vip-gold: #d4a72c;
        --vip-gold-bright: #f5d67a;
        --vip-gold-soft: #fff7df;
        --vip-surface: #fffdf7;
        --vip-surface-inset: #fff8e7;
        --room-radius: 16px;
        --control-radius: 10px;
        --room-shadow: 0 0 0 1px rgba(23, 32, 51, .05), 0 2px 5px rgba(23, 32, 51, .04), 0 12px 28px rgba(23, 32, 51, .04);
    }

    body.dark-mode {
        --cinema-ink: #f3f6fb;
        --cinema-ink-soft: #c6cfdd;
        --cinema-muted: #8e9aad;
        --cinema-canvas: #0d1525;
        --cinema-screen: #172135;
        --cinema-inset: #111a2b;
        --cinema-line: rgba(255, 255, 255, .09);
        --signal-green-soft: rgba(22, 163, 74, .16);
        --marquee-amber-soft: rgba(217, 119, 6, .18);
        --curtain-red-soft: rgba(220, 38, 38, .16);
        --vip-gold-soft: rgba(212, 167, 44, .16);
        --vip-surface: #211b0f;
        --vip-surface-inset: #2b2415;
        --room-shadow: 0 0 0 1px rgba(255, 255, 255, .075);
    }

    .content-wrapper { background: var(--cinema-canvas) !important; }
    body.dark-mode .content-wrapper { background: var(--cinema-canvas) !important; }
    .content-header { padding: 24px 24px 12px; }
    .content { padding: 0 24px 32px !important; }
    .rooms-page, .rooms-heading { font-family: 'DM Sans', sans-serif; color: var(--cinema-ink); -webkit-font-smoothing: antialiased; }

    .rooms-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 24px; }
    .rooms-heading__copy { max-width: 680px; }
    .rooms-eyebrow { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 8px; color: var(--projector-blue); font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
    .rooms-eyebrow i { font-size: 9px; }
    .rooms-heading h1 { margin: 0; color: var(--cinema-ink); font-size: 30px; font-weight: 700; letter-spacing: -.035em; line-height: 1.12; text-wrap: balance; }
    .rooms-heading p { margin: 8px 0 0; color: var(--cinema-muted); font-size: 14px; line-height: 1.5; text-wrap: pretty; }
    .rooms-heading__actions { display: flex; gap: 8px; flex-wrap: wrap; }

    .rooms-btn { min-height: 44px; display: inline-flex; align-items: center; justify-content: center; gap: 9px; padding: 10px 16px; border: 0; border-radius: var(--control-radius); font-size: 14px; font-weight: 600; line-height: 1; text-decoration: none !important; cursor: pointer; transition: background-color 150ms cubic-bezier(.23,1,.32,1), color 150ms cubic-bezier(.23,1,.32,1), box-shadow 150ms cubic-bezier(.23,1,.32,1), transform 120ms cubic-bezier(.23,1,.32,1); }
    .rooms-btn:active { transform: scale(.97); }
    .rooms-btn:focus-visible, .room-action:focus-visible, .room-tool:focus-visible, .rooms-segment:focus-visible, .rooms-filter-submit:focus-visible, .rooms-clear:focus-visible { outline: 3px solid rgba(49, 94, 168, .24); outline-offset: 2px; }
    .rooms-btn--primary { background: var(--cinema-ink); color: #fff !important; box-shadow: 0 1px 2px rgba(23, 32, 51, .15); }
    .rooms-btn--primary:hover { background: #27334a; color: #fff; }
    .rooms-btn--secondary { background: var(--cinema-screen); color: var(--cinema-ink) !important; box-shadow: 0 0 0 1px var(--cinema-line); }
    .rooms-btn--secondary:hover { background: var(--cinema-inset); color: var(--cinema-ink); }
    .rooms-btn--danger { background: var(--curtain-red); color: #fff !important; }
    .rooms-btn--danger:hover { background: var(--curtain-red-hover); }

    .rooms-alert { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 16px; padding: 14px 16px; border-radius: 12px; font-size: 14px; box-shadow: 0 0 0 1px var(--cinema-line); }
    .rooms-alert i { margin-top: 2px; }
    .rooms-alert div { display: flex; flex-direction: column; gap: 2px; }
    .rooms-alert--success { background: var(--signal-green-soft); color: var(--hp-success); }
    .rooms-alert--danger { background: var(--curtain-red-soft); color: #92363c; }

    .room-overview { display: grid; grid-template-columns: minmax(260px, 1.45fr) repeat(3, minmax(150px, .72fr)); background: var(--cinema-screen); border-radius: var(--room-radius); box-shadow: var(--room-shadow); overflow: hidden; }
    .room-overview__lead { padding: 20px 22px; border-right: 1px solid var(--cinema-line); }
    .room-overview__label { display: block; color: var(--cinema-muted); font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .room-overview__value { display: flex; align-items: baseline; gap: 9px; margin-top: 5px; }
    .room-overview__value strong { font-size: 30px; font-weight: 700; line-height: 1; letter-spacing: -.04em; font-variant-numeric: tabular-nums; }
    .room-overview__value span { color: var(--cinema-ink-soft); font-size: 13px; font-weight: 500; }
    .room-overview__track { height: 5px; margin-top: 15px; overflow: hidden; border-radius: 8px; background: var(--cinema-inset); }
    .room-overview__track span { display: block; height: 100%; border-radius: inherit; background: var(--signal-green); }
    .room-overview__metric { min-height: 100px; display: flex; align-items: center; gap: 12px; padding: 18px; color: var(--cinema-ink); border-right: 1px solid var(--cinema-line); text-decoration: none !important; transition: background-color 150ms cubic-bezier(.23,1,.32,1); }
    a.room-overview__metric:hover { color: var(--cinema-ink); background: #fafbfc; }
    .room-overview__metric:last-child { border-right: 0; }
    .room-overview__dot { width: 9px; height: 9px; flex: 0 0 auto; border-radius: 50%; box-shadow: 0 0 0 5px var(--cinema-inset); }
    .room-overview__dot--occupied { background: var(--curtain-red); box-shadow: 0 0 0 5px var(--curtain-red-soft); }
    .room-overview__dot--maintenance { background: var(--marquee-amber); box-shadow: 0 0 0 5px var(--marquee-amber-soft); }
    .room-overview__icon { width: 32px; height: 32px; display: grid; place-items: center; flex: 0 0 auto; border-radius: 9px; color: var(--projector-blue); background: #eaf7ee; }
    .room-overview__metric-copy { display: flex; min-width: 0; flex-direction: column; }
    .room-overview__metric-copy small { color: var(--cinema-muted); font-size: 11px; font-weight: 600; }
    .room-overview__metric-copy strong { margin-top: 2px; font-size: 22px; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }

    .rooms-workbench { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin: 20px 0 24px; }
    .rooms-segments { display: inline-flex; align-items: center; gap: 3px; padding: 4px; overflow-x: auto; border-radius: 12px; background: #e9ecf1; scrollbar-width: none; }
    .rooms-segments::-webkit-scrollbar { display: none; }
    .rooms-segment { min-height: 36px; display: inline-flex; align-items: center; gap: 7px; padding: 7px 11px; white-space: nowrap; border-radius: 9px; color: var(--cinema-ink-soft); font-size: 12px; font-weight: 600; text-decoration: none !important; transition: background-color 150ms cubic-bezier(.23,1,.32,1), color 150ms cubic-bezier(.23,1,.32,1), box-shadow 150ms cubic-bezier(.23,1,.32,1); }
    .rooms-segment span { min-width: 21px; padding: 2px 6px; border-radius: 20px; background: rgba(23, 32, 51, .06); text-align: center; font-size: 10px; font-variant-numeric: tabular-nums; }
    .rooms-segment:hover { color: var(--cinema-ink); background: rgba(255,255,255,.55); }
    .rooms-segment.is-active { color: var(--cinema-ink); background: var(--cinema-screen); box-shadow: 0 1px 3px rgba(23, 32, 51, .1); }
    .rooms-filter-form { display: flex; align-items: center; gap: 7px; }
    .rooms-search { width: min(260px, 26vw); min-height: 44px; display: flex; align-items: center; gap: 9px; margin: 0; padding: 0 13px; border: 1px solid transparent; border-radius: var(--control-radius); background: #e9ecf1; color: var(--cinema-muted); transition: background-color 150ms, border-color 150ms, box-shadow 150ms; }
    .rooms-search:focus-within { border-color: rgba(49, 94, 168, .45); background: var(--cinema-screen); box-shadow: 0 0 0 3px rgba(49, 94, 168, .12); }
    .rooms-search input { width: 100%; border: 0; outline: 0; background: transparent; color: var(--cinema-ink); font: 500 13px 'DM Sans', sans-serif; }
    .rooms-search input::placeholder { color: #929cad; }
    .rooms-select { min-height: 44px; padding: 0 34px 0 12px; border: 1px solid transparent; border-radius: var(--control-radius); outline: 0; background: #e9ecf1; color: var(--cinema-ink-soft); font: 600 12px 'DM Sans', sans-serif; }
    .rooms-select:focus { border-color: rgba(49, 94, 168, .45); background-color: var(--cinema-screen); box-shadow: 0 0 0 3px rgba(49, 94, 168, .12); }
    .rooms-filter-submit, .rooms-clear { width: 44px; height: 44px; display: inline-grid; place-items: center; flex: 0 0 auto; border: 0; border-radius: var(--control-radius); text-decoration: none !important; cursor: pointer; transition: background-color 150ms, color 150ms, transform 120ms; }
    .rooms-filter-submit { background: var(--cinema-ink); color: #fff; }
    .rooms-filter-submit:hover { background: #27334a; color: #fff; }
    .rooms-clear { background: var(--cinema-screen); color: var(--cinema-muted); box-shadow: 0 0 0 1px var(--cinema-line); }
    .rooms-clear:hover { color: var(--curtain-red); background: var(--curtain-red-soft); }
    .rooms-filter-submit:active, .rooms-clear:active { transform: scale(.96); }

    .rooms-results-heading { display: flex; align-items: flex-end; justify-content: space-between; margin-bottom: 12px; }
    .rooms-results-heading > div { display: flex; flex-direction: column; gap: 2px; }
    .rooms-results-heading__label { color: var(--cinema-muted); font-size: 10px; font-weight: 700; letter-spacing: .11em; text-transform: uppercase; }
    .rooms-results-heading strong { color: var(--cinema-ink-soft); font-size: 13px; font-weight: 600; }
    .rooms-results-heading__filtered { color: var(--projector-blue); font-size: 11px; font-weight: 600; }

    .rooms-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
    .room-card { position: relative; min-width: 0; display: flex; flex-direction: column; overflow: hidden; border-radius: var(--room-radius); background: var(--cinema-screen); box-shadow: var(--room-shadow); transition: box-shadow 180ms cubic-bezier(.23,1,.32,1), transform 180ms cubic-bezier(.23,1,.32,1); }
    .room-card:hover { transform: translateY(-2px); box-shadow: 0 0 0 1px rgba(23,32,51,.06), 0 5px 12px rgba(23,32,51,.06), 0 18px 38px rgba(23,32,51,.07); }
    .room-card__screen { height: 13px; padding: 0 22px; background: #eef1f5; }
    .room-card__screen span { display: block; height: 6px; border-radius: 0 0 50% 50%; background: var(--projector-blue); opacity: .82; }
    .room-card--available .room-card__screen span { background: var(--signal-green); }
    .room-card--occupied .room-card__screen span { background: var(--curtain-red); }
    .room-card--maintenance .room-card__screen span { background: var(--marquee-amber); }
    .room-card__header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 18px 20px 14px; }
    .room-card__identity { min-width: 0; }
    .room-card__badges { min-height: 23px; display: flex; align-items: center; gap: 6px; margin-bottom: 9px; }
    .room-status, .room-vip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 7px; border-radius: 6px; font-size: 10px; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; }
    .room-status--available { color: var(--hp-success); background: var(--signal-green-soft); }
    .room-status--occupied { color: #963940; background: var(--curtain-red-soft); }
    .room-status--maintenance { color: #85540c; background: var(--marquee-amber-soft); }
    .room-status--unknown { color: var(--cinema-ink-soft); background: var(--cinema-inset); }
    .room-vip { color: #85540c; background: var(--marquee-amber-soft); }
    .room-card--vip { background: var(--vip-surface); border: 1px solid rgba(212,167,44,.35); }
    .room-card--vip .room-card__screen { background: var(--vip-surface-inset); }
    .room-card--vip .room-card__screen span { background: var(--vip-gold); }
    .room-card--vip .room-card__type { color: #8f6c16; }
    .room-card--vip .room-vip { color: #7a5a09; background: var(--vip-gold-soft); border: 1px solid rgba(212,167,44,.32); }
    .room-card--vip .room-capacity { background: var(--vip-gold-soft); }
    .room-card--vip .room-capacity i { color: #b17b16; }
    .room-card--vip .room-session { background: #fffcf3; }
    .room-card--vip .room-card__footer { border-top-color: rgba(212,167,44,.22); }
    .room-card h2 { margin: 0; overflow: hidden; color: var(--cinema-ink); font-size: 20px; font-weight: 700; line-height: 1.2; letter-spacing: -.025em; text-overflow: ellipsis; white-space: nowrap; }
    .room-card__type { display: block; margin-top: 4px; color: var(--cinema-muted); font-size: 12px; font-weight: 500; }
    .room-capacity { display: grid; grid-template-columns: 20px auto; grid-template-rows: auto auto; flex: 0 0 auto; align-items: center; column-gap: 7px; padding: 8px 10px; border-radius: 10px; background: var(--cinema-inset); }
    .room-capacity i { grid-row: 1 / 3; color: var(--projector-blue); font-size: 14px; }
    .room-capacity strong { color: var(--cinema-ink); font-size: 17px; line-height: 1; font-variant-numeric: tabular-nums; }
    .room-capacity span { color: var(--cinema-muted); font-size: 9px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; }
    .room-card__body { min-height: 172px; flex: 1; padding: 0 20px 18px; }

    .room-session { height: 100%; padding: 13px; border-radius: 12px; background: #f7f8fa; box-shadow: inset 0 0 0 1px var(--cinema-line); }
    .room-session__topline { display: flex; align-items: center; justify-content: space-between; gap: 10px; color: var(--cinema-muted); font-size: 9px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .room-session__time { color: #963940; letter-spacing: 0; text-transform: none; }
    .room-session h3 { margin: 7px 0 13px; overflow: hidden; color: var(--cinema-ink); font-size: 15px; font-weight: 700; line-height: 1.25; text-overflow: ellipsis; white-space: nowrap; }
    .room-session__details { display: grid; grid-template-columns: 1.2fr .8fr; gap: 9px 14px; margin: 0; padding-top: 11px; border-top: 1px solid var(--cinema-line); }
    .room-session__details div { min-width: 0; }
    .room-session__details dt { margin: 0 0 2px; color: var(--cinema-muted); font-size: 9px; font-weight: 600; text-transform: uppercase; }
    .room-session__details dd { margin: 0; overflow: hidden; color: var(--cinema-ink-soft); font-size: 11px; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .room-notice { height: 100%; min-height: 150px; display: flex; align-items: center; justify-content: center; gap: 12px; padding: 22px; border-radius: 12px; text-align: left; }
    .room-notice > i { width: 36px; height: 36px; display: grid; place-items: center; flex: 0 0 auto; border-radius: 10px; font-size: 15px; }
    .room-notice div { display: flex; min-width: 0; flex-direction: column; gap: 3px; }
    .room-notice strong { color: var(--cinema-ink); font-size: 13px; font-weight: 700; }
    .room-notice span { color: var(--cinema-muted); font-size: 11px; line-height: 1.45; text-wrap: pretty; }
    .room-notice--ready { background: #f5faf8; box-shadow: inset 0 0 0 1px rgba(22,133,107,.1); }
    .room-notice--ready > i { color: var(--signal-green); background: var(--signal-green-soft); }
    .room-notice--warning { background: #fff8f8; box-shadow: inset 0 0 0 1px rgba(188,74,80,.12); }
    .room-notice--warning > i { color: var(--curtain-red); background: var(--curtain-red-soft); }
    .room-notice--maintenance { background: #fffbf2; box-shadow: inset 0 0 0 1px rgba(170,109,18,.12); }
    .room-notice--maintenance > i { color: var(--marquee-amber); background: var(--marquee-amber-soft); }

    .room-card__footer { min-height: 65px; display: flex; align-items: center; gap: 8px; padding: 10px 12px 12px 20px; border-top: 1px solid var(--cinema-line); }
    .room-card__primary-action { min-width: 0; flex: 1; }
    .room-action { min-height: 40px; width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 12px; border: 0; border-radius: var(--control-radius); font-size: 12px; font-weight: 700; text-decoration: none !important; transition: background-color 150ms, color 150ms, transform 120ms; }
    .room-action:active { transform: scale(.98); }
    .room-action--start { color: #fff !important; background: var(--signal-green); }
    .room-action--start:hover { color: #fff; background: #116f59; }
    .room-action--view { color: #fff !important; background: var(--projector-blue); }
    .room-action--view:hover { color: #fff; background: var(--projector-blue-deep); }
    .room-action--disabled { color: #98a1b0; background: var(--cinema-inset); cursor: not-allowed; }
    .room-card__tools { display: flex; gap: 4px; }
    .room-tool { width: 40px; height: 40px; display: inline-grid; place-items: center; border: 0; border-radius: var(--control-radius); color: var(--cinema-ink-soft); background: transparent; text-decoration: none !important; cursor: pointer; transition: color 150ms, background-color 150ms, transform 120ms; }
    .room-tool:hover { color: var(--projector-blue); background: #eaf7ee; }
    .room-tool--danger:hover { color: var(--curtain-red); background: var(--curtain-red-soft); }
    .room-tool:active { transform: scale(.94); }

    .rooms-pagination { display: flex; justify-content: center; margin-top: 24px; }
    .rooms-pagination .pagination { gap: 4px; margin: 0; }
    .rooms-pagination .page-link { min-width: 38px; min-height: 38px; display: grid; place-items: center; padding: 7px 10px; border: 0; border-radius: 9px !important; color: var(--cinema-ink-soft); background: var(--cinema-screen); box-shadow: 0 0 0 1px var(--cinema-line); font: 600 12px 'DM Sans', sans-serif; }
    .rooms-pagination .page-item.active .page-link { color: #fff; background: var(--cinema-ink); }
    .rooms-pagination .page-item.disabled .page-link { color: #adb4c0; background: #eff1f4; }

    .rooms-empty { min-height: 360px; display: flex; align-items: center; justify-content: center; flex-direction: column; padding: 40px 24px; border-radius: var(--room-radius); background: var(--cinema-screen); text-align: center; box-shadow: var(--room-shadow); }
    .rooms-empty__screen { width: 92px; height: 56px; display: grid; place-items: center; margin-bottom: 20px; border-radius: 50% 50% 14px 14px / 18px 18px 14px 14px; color: var(--projector-blue); background: #eaf7ee; font-size: 20px; box-shadow: inset 0 -4px 0 rgba(22,163,74,.16); }
    .rooms-empty h2 { margin: 0; color: var(--cinema-ink); font-size: 19px; font-weight: 700; letter-spacing: -.02em; }
    .rooms-empty p { max-width: 420px; margin: 8px 0 20px; color: var(--cinema-muted); font-size: 13px; line-height: 1.55; }

    .rooms-modal { overflow: hidden; border: 0; border-radius: 18px; background: var(--cinema-screen); box-shadow: 0 26px 70px rgba(23,32,51,.2); }
    .rooms-modal__header { display: flex; align-items: center; gap: 13px; padding: 20px 22px; border-bottom: 1px solid var(--cinema-line); }
    .rooms-modal__icon { width: 42px; height: 42px; display: grid; place-items: center; flex: 0 0 auto; border-radius: 12px; color: var(--projector-blue); background: #eaf7ee; }
    .rooms-modal--danger .rooms-modal__icon { color: var(--curtain-red); background: var(--curtain-red-soft); }
    .rooms-modal__header > div:nth-child(2) { display: flex; min-width: 0; flex: 1; flex-direction: column; }
    .rooms-modal__header span { color: var(--cinema-muted); font-size: 9px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
    .rooms-modal__header h2 { margin: 2px 0 0; color: var(--cinema-ink); font-size: 20px; font-weight: 700; letter-spacing: -.02em; }
    .rooms-modal__close { width: 40px; height: 40px; display: grid; place-items: center; border: 0; border-radius: 10px; color: var(--cinema-muted); background: transparent; cursor: pointer; }
    .rooms-modal__close:hover { color: var(--cinema-ink); background: var(--cinema-inset); }
    .rooms-modal__body { padding: 22px; }
    .rooms-modal__intro { margin: 0 0 20px; color: var(--cinema-muted); font-size: 13px; line-height: 1.5; }
    .rooms-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    .rooms-field { display: flex; flex-direction: column; }
    .rooms-field label { margin: 0 0 7px; color: var(--cinema-ink-soft); font-size: 11px; font-weight: 700; }
    .rooms-field input, .rooms-field select { width: 100%; min-height: 46px; padding: 10px 12px; border: 1px solid transparent; border-radius: var(--control-radius); outline: 0; background: var(--cinema-inset); color: var(--cinema-ink); font: 500 13px 'DM Sans', sans-serif; transition: background-color 150ms, border-color 150ms, box-shadow 150ms; }
    .rooms-field input:focus, .rooms-field select:focus { border-color: rgba(22,163,74,.5); background: var(--cinema-screen); box-shadow: 0 0 0 3px rgba(22,163,74,.12); }
    .rooms-field__suffix { position: relative; }
    .rooms-field__suffix input { padding-right: 68px; }
    .rooms-field__suffix span { position: absolute; top: 50%; right: 12px; color: var(--cinema-muted); font-size: 10px; font-weight: 600; transform: translateY(-50%); }
    .rooms-field__error { display: block; min-height: 16px; margin-top: 5px; color: var(--curtain-red); font-size: 10px; font-weight: 600; }
    .rooms-modal__footer { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 22px; border-top: 1px solid var(--cinema-line); background: #fafbfc; }

    body.dark-mode .rooms-segments,
    body.dark-mode .rooms-search,
    body.dark-mode .rooms-select { background: #111a2b; }
    body.dark-mode .rooms-btn--primary,
    body.dark-mode .rooms-filter-submit { color: #fff !important; background: var(--projector-blue); }
    body.dark-mode .rooms-btn--primary:hover,
    body.dark-mode .rooms-filter-submit:hover { color: #fff; background: #3e6ebd; }
    body.dark-mode .rooms-segment:hover { background: rgba(255,255,255,.045); }
    body.dark-mode .rooms-segment.is-active { background: #202b40; box-shadow: 0 1px 3px rgba(0,0,0,.24); }
    body.dark-mode .rooms-segment span { background: rgba(255,255,255,.07); }
    body.dark-mode a.room-overview__metric:hover { background: #1a2539; }
    body.dark-mode .room-overview__icon,
    body.dark-mode .room-tool:hover { background: rgba(22,163,74,.2); }
    body.dark-mode .room-card:hover { box-shadow: 0 0 0 1px rgba(255,255,255,.12); }
    body.dark-mode .room-card__screen { background: #111a2b; }
    body.dark-mode .room-status--available { color: #75d2b7; }
    body.dark-mode .room-status--occupied { color: #f19aa0; }
    body.dark-mode .room-status--maintenance,
    body.dark-mode .room-vip { color: #e7b45d; }
    body.dark-mode .room-card--vip { background: var(--vip-surface); border-color: rgba(212,167,44,.48); box-shadow: 0 0 0 1px rgba(212,167,44,.16); }
    body.dark-mode .room-card--vip .room-card__screen { background: var(--vip-surface-inset); }
    body.dark-mode .room-card--vip .room-card__type { color: var(--vip-gold-bright); }
    body.dark-mode .room-card--vip .room-vip { color: var(--vip-gold-bright); background: var(--vip-gold-soft); border-color: rgba(212,167,44,.28); }
    body.dark-mode .room-card--vip .room-capacity { background: var(--vip-surface-inset); }
    body.dark-mode .room-card--vip .room-capacity i { color: var(--vip-gold-bright); }
    body.dark-mode .room-card--vip .room-session { background: var(--vip-surface-inset); }
    body.dark-mode .room-card--vip .room-card__footer { border-top-color: rgba(212,167,44,.24); }
    body.dark-mode .room-session { background: #111a2b; }
    body.dark-mode .room-session__time { color: #f19aa0; }
    body.dark-mode .room-notice--ready { background: rgba(22,133,107,.07); }
    body.dark-mode .room-notice--warning { background: rgba(188,74,80,.07); }
    body.dark-mode .room-notice--maintenance { background: rgba(170,109,18,.07); }
    body.dark-mode .room-notice--ready > i { color: #75d2b7; }
    body.dark-mode .room-notice--warning > i { color: #f19aa0; }
    body.dark-mode .room-notice--maintenance > i { color: #e7b45d; }
    body.dark-mode .rooms-modal__footer { background: #111a2b; }
    body.dark-mode .rooms-pagination .page-item.disabled .page-link { color: #657187; background: #111a2b; }

    /* Ajustes de lectura rápida: más aire, jerarquía y mejor uso del ancho disponible. */
    .rooms-page { max-width: 1760px; margin: 0 auto; }
    .room-overview { border: 1px solid var(--cinema-line); }
    .room-overview__lead { background: linear-gradient(135deg, rgba(22, 163, 74, .06), transparent 62%); }
    .room-overview__value strong { color: var(--cinema-ink); }
    .rooms-workbench { padding: 8px; border: 1px solid var(--cinema-line); border-radius: 14px; background: rgba(255, 255, 255, .56); }
    .rooms-segments { background: var(--cinema-inset); }
    .rooms-search, .rooms-select { background: var(--cinema-inset); }
    .rooms-results-heading { margin-top: 2px; }
    .rooms-results-heading strong { color: var(--cinema-ink); }
    .rooms-grid { grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px; }
    .room-card { border: 1px solid var(--cinema-line); }
    .room-card__header { padding-top: 20px; }
    .room-card__footer { background: rgba(248, 250, 252, .72); }
    .room-tool { background: var(--cinema-inset); }
    .room-tool:hover { background: #eaf7ee; }
    .room-action--start, .room-action--view { box-shadow: 0 6px 14px rgba(22, 163, 74, .16); }
    body.dark-mode .rooms-workbench { background: rgba(17, 26, 43, .72); }
    body.dark-mode .room-card__footer { background: rgba(17, 26, 43, .72); }
    body.dark-mode .room-tool { background: #111a2b; }

    /* Progreso de la función activa */
    .room-session__time--live { color: var(--signal-green); }
    .room-session__time--soon { color: var(--projector-blue); }
    .room-session__time--late { color: var(--marquee-amber); }
    .room-session__progress { height: 5px; margin: -6px 0 13px; overflow: hidden; border-radius: 8px; background: var(--cinema-inset); }
    .room-session__progress span { display: block; height: 100%; border-radius: inherit; background: var(--signal-green); }
    .room-session__progress--late span { background: var(--marquee-amber); }
    .room-session__progress--soon span { background: var(--projector-blue); }
    body.dark-mode .room-session__time--live { color: #75d2b7; }
    body.dark-mode .room-session__time--late { color: #e7b45d; }

    .room-notice__link { margin-top: 4px; color: var(--curtain-red) !important; font-size: 11px; font-weight: 700; text-decoration: none !important; }
    .room-notice__link:hover { text-decoration: underline !important; }
    .room-tool--locked { opacity: .45; cursor: not-allowed; }
    .room-tool--locked:hover { color: var(--cinema-ink-soft); background: var(--cinema-inset); }
    .rooms-field__hint { margin-top: 5px; color: var(--cinema-muted); font-size: 10px; }

    @media (max-width: 1199.98px) {
        .room-overview { grid-template-columns: 1.35fr repeat(3, .8fr); }
        .rooms-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rooms-workbench { align-items: stretch; flex-direction: column; }
        .rooms-filter-form { justify-content: flex-end; }
        .rooms-search { width: min(360px, 100%); flex: 1; }
    }

    @media (max-width: 767.98px) {
        .content-header { padding: 18px 16px 10px; }
        .content { padding: 0 16px 24px !important; }
        .rooms-heading { align-items: flex-start; flex-direction: column; }
        .rooms-heading h1 { font-size: 26px; }
        .rooms-heading__actions { width: 100%; }
        .rooms-heading__actions .rooms-btn { flex: 1; }
        .room-overview { grid-template-columns: repeat(3, 1fr); }
        .room-overview__lead { grid-column: 1 / -1; border-right: 0; border-bottom: 1px solid var(--cinema-line); }
        .room-overview__metric { min-height: 84px; padding: 14px; }
        .rooms-segments { width: 100%; }
        .rooms-filter-form { flex-wrap: wrap; }
        .rooms-search { width: 100%; flex: 1 0 100%; }
        .rooms-select { flex: 1; }
        .rooms-grid { grid-template-columns: 1fr; }
        .rooms-form-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 479.98px) {
        .room-overview { grid-template-columns: 1fr; }
        .room-overview__lead { grid-column: auto; }
        .room-overview__metric { min-height: 68px; border-right: 0; border-bottom: 1px solid var(--cinema-line); }
        .room-card__header { padding: 16px 16px 12px; }
        .room-card__body { padding: 0 16px 16px; }
        .room-card__footer { padding-left: 16px; }
        .room-session__details { grid-template-columns: 1fr 1fr; }
        .rooms-modal__body, .rooms-modal__header { padding: 18px; }
        .rooms-modal__footer { padding: 12px 18px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .room-card, .rooms-btn, .room-action, .room-tool, .rooms-filter-submit, .rooms-clear { transition: none; }
        .room-card:hover { transform: none; }
    }
</style>
@stop

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const deleteModal = document.getElementById('modalEliminarSala');
    const createModal = document.getElementById('modalAgregarSala');
    let roomToDelete = null;

    const showModal = function (element) {
        if (!element) return;
        if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(element).modal('show');
            return;
        }
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(element).show();
        }
    };

    const hideModal = function (element) {
        if (!element) return;
        if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(element).modal('hide');
            return;
        }
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(element).hide();
        }
    };

    document.querySelectorAll('.btnEliminarSala').forEach(function (button) {
        button.addEventListener('click', function () {
            roomToDelete = this.dataset.id;
            document.getElementById('salaEliminarNombre').textContent = this.dataset.name || 'esta sala';
            document.getElementById('codigo_admin_sala').value = '';
            document.getElementById('mensajeErrorSala').textContent = '';
            showModal(deleteModal);
            window.setTimeout(function () {
                document.getElementById('codigo_admin_sala')?.focus();
            }, 180);
        });
    });

    const confirmDelete = document.getElementById('confirmarEliminarSala');
    if (confirmDelete) {
        confirmDelete.addEventListener('click', async function () {
            const pin = document.getElementById('codigo_admin_sala').value.trim();
            const errorMessage = document.getElementById('mensajeErrorSala');

            if (!pin) {
                errorMessage.textContent = 'Ingresa el PIN de autorización.';
                document.getElementById('codigo_admin_sala').focus();
                return;
            }

            const originalContent = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Eliminando…';
            this.disabled = true;
            errorMessage.textContent = '';

            try {
                const response = await fetch(`/salas/${roomToDelete}/eliminar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ codigo_admin: pin })
                });
                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.error || 'No se pudo eliminar la sala.');
                }

                hideModal(deleteModal);
                await Swal.fire({
                    title: 'Sala eliminada',
                    text: data.success,
                    icon: 'success',
                    confirmButtonColor: '#172033',
                    confirmButtonText: 'Entendido'
                });
                window.location.reload();
            } catch (error) {
                errorMessage.textContent = error.message || 'Error de conexión. Intenta nuevamente.';
            } finally {
                this.innerHTML = originalContent;
                this.disabled = false;
            }
        });
    }

    // Reabrir el modal de creación solo si los errores son de ese formulario
    @if($errors->hasAny(['nombre', 'capacidad', 'tipo', 'estado']))
        showModal(createModal);
    @endif
});
</script>
@stop

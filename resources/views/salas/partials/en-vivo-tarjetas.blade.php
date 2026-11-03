@php
    $soles = fn ($monto) => 'S/ ' . number_format((float) $monto, 2);
@endphp
<div class="sv-datos" data-ahora="{{ $ahora }}" hidden></div>

@forelse ($salas as $sala)
    @php
        $servicio = $sala['servicio'];
        $fase = $fases[$sala['fase']];
        // La misma regla de la lista de Servicios: cobra quien lo registró, con su caja abierta
        $puedeCobrar = $servicio && $servicio['pendiente'] && ! $servicio['es_cumple'] && auth()->user()->can('services.charge')
            && ($esSuperAdmin || ($cajaActiva && $servicio['user_id'] === (int) auth()->id()));
    @endphp
    <article class="sv-card" data-fase="{{ $sala['fase'] }}"
             @if ($servicio && $servicio['pendiente'])
                 data-entrada="{{ $servicio['entrada'] }}" data-salida="{{ $servicio['salida'] }}"
             @endif>
        <header class="sv-card__head">
            <div class="sv-card__sala">
                <h2>Sala {{ $sala['nombre'] }}</h2>
                <span>{{ collect([$sala['tipo'], $sala['capacidad'] ? $sala['capacidad'] . ' pers.' : null])->filter()->implode(' · ') }}</span>
            </div>
            <span class="sv-pill"><i class="fas {{ $fase['icono'] }}" aria-hidden="true"></i><span class="sv-pill__texto">{{ $fase['texto'] }}</span></span>
        </header>

        @if ($servicio)
            <div class="sv-card__cuerpo">
                <div class="sv-cliente">{{ $servicio['cliente'] }}</div>
                @if ($servicio['pelicula'])
                    <div class="sv-pelicula">{{ $servicio['pelicula'] }}</div>
                @endif

                @if ($servicio['pendiente'])
                    <div class="sv-tiempo" aria-live="off">
                        <strong class="sv-tiempo__valor">&nbsp;</strong>
                        <span>{{ $servicio['entrada_texto'] }} a {{ $servicio['salida_texto'] }}</span>
                    </div>
                    <div class="sv-barra" aria-hidden="true"><span class="sv-barra__avance"></span></div>
                @else
                    <div class="sv-tiempo"><span>{{ $servicio['entrada_texto'] }} a {{ $servicio['salida_texto'] }}</span></div>
                @endif

                <div class="sv-cuenta">
                    <span>{{ $servicio['consumo'] > 0 ? $soles($servicio['precio']) . ' + ' . $soles($servicio['consumo']) . ' en productos' : 'A cobrar' }}</span>
                    <strong>{{ $soles($servicio['total']) }}</strong>
                </div>

                @if ($sala['mas'] > 0)
                    <div class="sv-mas">{{ $sala['mas'] === 1 ? 'Y 1 servicio más hoy' : 'Y ' . $sala['mas'] . ' servicios más hoy' }}</div>
                @endif
            </div>
            <footer class="sv-card__acciones">
                @if ($puedeCobrar)
                    <a href="{{ route('alquileres.index', ['q' => $servicio['id'], 'cobrar' => $servicio['id'], 'volver' => 'salas']) }}" class="sv-btn sv-btn--principal"><i class="fas fa-cash-register" aria-hidden="true"></i>Cobrar</a>
                @endif
                @can('sales.create')
                    <a href="{{ route('ventas.crear', ['alquiler' => $servicio['id']]) }}" class="sv-btn"><i class="fas fa-shopping-cart" aria-hidden="true"></i>Productos</a>
                @endcan
                <a href="{{ route('alquileres.show', $servicio['id']) }}" class="sv-btn"><i class="fas fa-eye" aria-hidden="true"></i>Detalle</a>
            </footer>
        @else
            <div class="sv-card__cuerpo sv-card__cuerpo--vacio">
                @if ($sala['fase'] === 'mantenimiento')
                    No disponible por ahora.
                @elseif ($sala['fase'] === 'revisar')
                    Figura ocupada, pero no tiene ningún servicio en curso.
                @else
                    Lista para un nuevo servicio.
                @endif
            </div>
            <footer class="sv-card__acciones">
                @if ($sala['disponible'])
                    @can('services.create')
                        <a href="{{ route('alquileres.create', ['sala_id' => $sala['id']]) }}" class="sv-btn sv-btn--principal"><i class="fas fa-plus" aria-hidden="true"></i>Nuevo servicio</a>
                    @endcan
                @else
                    @can('rooms.edit')
                        <a href="{{ route('salas.edit', $sala['id']) }}" class="sv-btn"><i class="fas fa-edit" aria-hidden="true"></i>Editar sala</a>
                    @endcan
                @endif
            </footer>
        @endif
    </article>
@empty
    <div class="sv-vacio">Todavía no hay salas registradas.</div>
@endforelse

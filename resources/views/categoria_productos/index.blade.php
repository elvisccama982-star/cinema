@extends('layouts.admin')

@section('title', 'Categorías de productos')

@section('content')
@php
    $totalProductos = (int) $categorias->sum('productos_count');
    $vacias = $categorias->where('productos_count', 0)->count();
    $colores = ['blue', 'orange', 'purple', 'green', 'pink', 'teal', 'indigo', 'red'];
    // Icono según el tipo de producto; las demás usan una caja.
    $iconos = [
        'BEBIDA' => 'fa-glass-whiskey', 'GASEOSA' => 'fa-glass-whiskey', 'KOLA' => 'fa-glass-whiskey', 'COLA' => 'fa-glass-whiskey', 'AGUA' => 'fa-tint', 'JUGO' => 'fa-glass-whiskey',
        'GALLETA' => 'fa-cookie', 'DULCE' => 'fa-candy-cane', 'CHOCOLATE' => 'fa-candy-cane', 'CARAMELO' => 'fa-candy-cane',
        'CANCHA' => 'fa-seedling', 'SNACK' => 'fa-cookie-bite', 'PIQUEO' => 'fa-cookie-bite', 'COMIDA' => 'fa-utensils', 'HELADO' => 'fa-ice-cream',
    ];
    $iconoDe = function (string $nombre) use ($iconos) {
        foreach ($iconos as $clave => $icono) {
            if (str_contains(mb_strtoupper($nombre), $clave)) return $icono;
        }
        return 'fa-box';
    };
    // Qué modal reabrir si la validación falló.
    $modalConError = $errors->has('nombre') ? old('_modal', 'crear') : null;
@endphp

<div class="cat">
    <header class="cat-head">
        <div>
            <span class="cat-head__eyebrow">Inventario</span>
            <h1 class="cat-head__title">Categorías de productos</h1>
            <p class="cat-head__sub">Agrupa los productos para encontrarlos más rápido en el punto de venta y el inventario.</p>
        </div>
        @can('products.create')
            <button type="button" class="cat-btn cat-btn--primary" data-cat-open="crear">
                <i class="fas fa-plus"></i> Nueva categoría
            </button>
        @endcan
    </header>

    @if (session('success'))
        <div class="cat-toast cat-toast--ok" role="status"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if ($errors->has('categoria'))
        <div class="cat-toast cat-toast--err" role="alert"><i class="fas fa-exclamation-circle"></i> {{ $errors->first('categoria') }}</div>
    @endif

    <section class="cat-stats cat-stats--4">
        <div class="cat-stat">
            <span class="cat-sq cat-sq--blue"><i class="fas fa-tags"></i></span>
            <span class="cat-stat__value">{{ $categorias->count() }}</span>
            <span class="cat-stat__label">Categorías</span>
        </div>
        <div class="cat-stat">
            <span class="cat-sq cat-sq--purple"><i class="fas fa-box-open"></i></span>
            <span class="cat-stat__value">{{ number_format($totalProductos) }}</span>
            <span class="cat-stat__label">Productos clasificados</span>
        </div>
        <div class="cat-stat">
            <span class="cat-sq cat-sq--{{ $sinCategoria > 0 ? 'orange' : 'gray' }}"><i class="fas fa-question"></i></span>
            <span class="cat-stat__value">{{ number_format($sinCategoria) }}</span>
            <span class="cat-stat__label">Productos sin categoría</span>
        </div>
        <div class="cat-stat">
            <span class="cat-sq cat-sq--gray"><i class="fas fa-inbox"></i></span>
            <span class="cat-stat__value">{{ $vacias }}</span>
            <span class="cat-stat__label">Categorías vacías</span>
        </div>
    </section>

    @if ($categorias->isNotEmpty())
        <div class="cat-toolbar">
            <label class="cat-search">
                <i class="fas fa-search"></i>
                <input type="search" id="cat-buscar" placeholder="Buscar categoría" autocomplete="off" aria-label="Buscar categoría">
            </label>
            <span class="cat-toolbar__hint"><i class="fas fa-lock"></i> Una categoría con productos no se puede eliminar.</span>
        </div>
    @endif

    <section class="cat-grid" id="cat-grid">
        @forelse ($categorias as $i => $categoria)
            @php
                $color = $colores[$i % count($colores)];
                $n = (int) $categoria->productos_count;
                $pct = $totalProductos > 0 ? round($n * 100 / $totalProductos) : 0;
            @endphp
            <article class="cat-card" data-nombre="{{ mb_strtolower($categoria->nombre) }}">
                <div class="cat-card__top">
                    <span class="cat-sq cat-sq--lg cat-sq--{{ $color }}"><i class="fas {{ $iconoDe($categoria->nombre) }}"></i></span>
                    <div class="cat-card__actions">
                        @can('products.edit')
                            <button type="button" class="cat-icon cat-icon--orange" data-cat-open="editar"
                                    data-id="{{ $categoria->id }}" data-url="{{ route('categoria_productos.update', $categoria->id) }}" data-name="{{ $categoria->nombre }}"
                                    title="Editar" aria-label="Editar {{ $categoria->nombre }}"><i class="fas fa-pen"></i></button>
                        @endcan
                        @can('products.delete')
                            @if ($n === 0)
                                <form action="{{ route('categoria_productos.destroy', $categoria->id) }}" method="POST" class="cat-delete" data-name="{{ $categoria->nombre }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cat-icon cat-icon--red" title="Eliminar" aria-label="Eliminar {{ $categoria->nombre }}"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            @else
                                <span class="cat-icon cat-icon--off" title="Tiene productos: cámbialos de categoría antes de eliminarla"><i class="fas fa-lock"></i></span>
                            @endif
                        @endcan
                    </div>
                </div>

                <h3 class="cat-card__name" title="{{ $categoria->nombre }}">{{ $categoria->nombre }}</h3>
                <div class="cat-card__count">
                    <strong>{{ number_format($n) }}</strong>
                    <span>{{ $n === 1 ? 'producto' : 'productos' }}</span>
                    @if ($n > 0)<em>{{ $pct }}%</em>@endif
                </div>
                <div class="cat-bar"><i class="cat-bar--{{ $color }}" style="width: {{ $n > 0 ? max($pct, 2) : 0 }}%"></i></div>

                @if ($n > 0)
                    <a href="{{ route('productos.index', ['categoria_id' => $categoria->id]) }}" class="cat-card__link">
                        Ver productos <i class="fas fa-chevron-right"></i>
                    </a>
                @else
                    <span class="cat-card__link cat-card__link--muted">Aún sin productos</span>
                @endif
            </article>
        @empty
            <div class="cat-empty">
                <span class="cat-sq cat-sq--lg cat-sq--gray"><i class="fas fa-tags"></i></span>
                <strong>Todavía no hay categorías</strong>
                <p>Crea categorías como Bebidas, Dulces o Galletas para ordenar tus productos.</p>
                @can('products.create')
                    <button type="button" class="cat-btn cat-btn--primary" data-cat-open="crear"><i class="fas fa-plus"></i> Crear la primera</button>
                @endcan
            </div>
        @endforelse
    </section>

    <div class="cat-empty cat-empty--search" id="cat-sin-resultados" hidden>
        <span class="cat-sq cat-sq--lg cat-sq--gray"><i class="fas fa-search"></i></span>
        <strong>Sin resultados</strong>
        <p>Ninguna categoría coincide con la búsqueda.</p>
    </div>
</div>

@canany(['products.create', 'products.edit'])
@include('categorias.partials.modal', [
    'rutaGuardar' => route('categoria_productos.store'),
    'ejemplo' => 'Ej. Bebidas',
    'pistaCrear' => 'Se guardará en mayúsculas y aparecerá al registrar productos.',
    'pistaEditar' => 'El nuevo nombre se verá en todos sus productos.',
])
@endcanany
@stop

@section('css')
@include('categorias.partials.estilos')
@stop

@section('js')
@include('categorias.partials.scripts', [
    'rutaEditar' => 'categoria_productos.update',
    'textoEliminar' => 'La categoría está vacía, no afecta a ningún producto.',
])
@stop

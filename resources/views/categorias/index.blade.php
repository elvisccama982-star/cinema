@extends('layouts.admin')

@section('title', 'Categorías de películas')
@section('plugins.Sweetalert2', true)

@section('content')
@php
    $totalPeliculas = (int) $categorias->sum('peliculas_count');
    $vacias = $categorias->where('peliculas_count', 0)->count();
    $colores = ['blue', 'orange', 'purple', 'green', 'pink', 'teal', 'indigo', 'red'];
    // Icono según el género; las demás usan una claqueta.
    $iconos = [
        'ACCI' => 'fa-bolt', 'TERROR' => 'fa-ghost', 'MIEDO' => 'fa-ghost', 'AVENTURA' => 'fa-compass',
        'DORAMA' => 'fa-heart', 'ROMAN' => 'fa-heart', 'ANIME' => 'fa-dragon', 'ANIMA' => 'fa-magic',
        'CIENCIA' => 'fa-rocket', 'FICCI' => 'fa-rocket', 'COMEDIA' => 'fa-laugh-beam', 'INFANTIL' => 'fa-child',
        'DRAMA' => 'fa-theater-masks', 'SUSPENSO' => 'fa-user-secret', 'DOCUMENTAL' => 'fa-globe-americas',
        'MUSICAL' => 'fa-music', 'GUERRA' => 'fa-fighter-jet', 'FANTAS' => 'fa-hat-wizard', 'DEPORT' => 'fa-futbol',
    ];
    $iconoDe = function (string $nombre) use ($iconos) {
        foreach ($iconos as $clave => $icono) {
            if (str_contains(mb_strtoupper($nombre), $clave)) return $icono;
        }
        return 'fa-film';
    };
    // Qué modal reabrir si la validación falló.
    $modalConError = $errors->has('nombre') ? old('_modal', 'crear') : null;
@endphp

<div class="cat">
    <header class="cat-head">
        <div>
            <span class="cat-head__eyebrow">Catálogo</span>
            <h1 class="cat-head__title">Categorías</h1>
            <p class="cat-head__sub">Agrupa las películas por género para encontrarlas más rápido.</p>
        </div>
        @can('categories.create')
            <button type="button" class="cat-btn cat-btn--primary" data-cat-open="crear">
                <i class="fas fa-plus"></i> Nueva categoría
            </button>
        @endcan
    </header>

    @if (session('success'))
        <div class="cat-toast cat-toast--ok"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if ($errors->has('categoria'))
        <div class="cat-toast cat-toast--err"><i class="fas fa-exclamation-circle"></i> {{ $errors->first('categoria') }}</div>
    @endif

    <section class="cat-stats">
        <div class="cat-stat">
            <span class="cat-sq cat-sq--blue"><i class="fas fa-tags"></i></span>
            <span class="cat-stat__value">{{ $categorias->count() }}</span>
            <span class="cat-stat__label">Categorías</span>
        </div>
        <div class="cat-stat">
            <span class="cat-sq cat-sq--purple"><i class="fas fa-film"></i></span>
            <span class="cat-stat__value">{{ number_format($totalPeliculas) }}</span>
            <span class="cat-stat__label">Películas clasificadas</span>
        </div>
        <div class="cat-stat">
            <span class="cat-sq cat-sq--orange"><i class="fas fa-inbox"></i></span>
            <span class="cat-stat__value">{{ $vacias }}</span>
            <span class="cat-stat__label">Sin películas</span>
        </div>
    </section>

    @if ($categorias->isNotEmpty())
        <div class="cat-toolbar">
            <label class="cat-search">
                <i class="fas fa-search"></i>
                <input type="search" id="cat-buscar" placeholder="Buscar categoría" autocomplete="off">
            </label>
            <span class="cat-toolbar__hint"><i class="fas fa-lock"></i> Una categoría con películas no se puede eliminar.</span>
        </div>
    @endif

    <section class="cat-grid" id="cat-grid">
        @forelse ($categorias as $i => $categoria)
            @php
                $color = $colores[$i % count($colores)];
                $n = (int) $categoria->peliculas_count;
                $pct = $totalPeliculas > 0 ? round($n * 100 / $totalPeliculas) : 0;
            @endphp
            <article class="cat-card" data-nombre="{{ mb_strtolower($categoria->nombre) }}">
                <div class="cat-card__top">
                    <span class="cat-sq cat-sq--lg cat-sq--{{ $color }}"><i class="fas {{ $iconoDe($categoria->nombre) }}"></i></span>
                    <div class="cat-card__actions">
                        @can('categories.edit')
                            <button type="button" class="cat-icon cat-icon--orange" data-cat-open="editar"
                                    data-id="{{ $categoria->id }}" data-url="{{ route('categorias.update', $categoria) }}" data-name="{{ $categoria->nombre }}"
                                    title="Editar" aria-label="Editar {{ $categoria->nombre }}"><i class="fas fa-pen"></i></button>
                        @endcan
                        @can('categories.delete')
                            @if ($n === 0)
                                <form action="{{ route('categorias.destroy', $categoria) }}" method="POST" class="cat-delete" data-name="{{ $categoria->nombre }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cat-icon cat-icon--red" title="Eliminar" aria-label="Eliminar {{ $categoria->nombre }}"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            @else
                                <span class="cat-icon cat-icon--off" title="Tiene películas: reasígnalas antes de eliminarla"><i class="fas fa-lock"></i></span>
                            @endif
                        @endcan
                    </div>
                </div>

                <h3 class="cat-card__name" title="{{ $categoria->nombre }}">{{ $categoria->nombre }}</h3>
                <div class="cat-card__count">
                    <strong>{{ number_format($n) }}</strong>
                    <span>{{ $n === 1 ? 'película' : 'películas' }}</span>
                    @if ($n > 0)<em>{{ $pct }}%</em>@endif
                </div>
                <div class="cat-bar"><i class="cat-bar--{{ $color }}" style="width: {{ $n > 0 ? max($pct, 2) : 0 }}%"></i></div>

                @if ($n > 0)
                    <a href="{{ route('peliculas.index', ['categoria_id' => $categoria->id]) }}" class="cat-card__link">
                        Ver películas <i class="fas fa-chevron-right"></i>
                    </a>
                @else
                    <span class="cat-card__link cat-card__link--muted">Aún sin películas</span>
                @endif
            </article>
        @empty
            <div class="cat-empty">
                <span class="cat-sq cat-sq--lg cat-sq--gray"><i class="fas fa-tags"></i></span>
                <strong>Todavía no hay categorías</strong>
                <p>Crea categorías como Acción, Comedia o Infantil antes de registrar películas.</p>
                @can('categories.create')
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

{{-- Un solo modal para crear y editar --}}
@canany(['categories.create', 'categories.edit'])
@include('categorias.partials.modal', [
    'rutaGuardar' => route('categorias.store'),
    'ejemplo' => 'Ej. Comedia',
    'pistaCrear' => 'Se guardará en mayúsculas y aparecerá al registrar películas.',
    'pistaEditar' => 'El nuevo nombre se verá en todas sus películas.',
])
@endcanany
@stop

@section('css')
@include('categorias.partials.estilos')
@stop

@section('js')
@include('categorias.partials.scripts', [
    'rutaEditar' => 'categorias.update',
    'textoEliminar' => 'La categoría está vacía, no afecta a ninguna película.',
])
@stop

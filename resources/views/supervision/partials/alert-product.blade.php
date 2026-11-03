@php $puedeEditar = auth()->user()?->can('products.edit'); @endphp
<{{ $puedeEditar ? 'a href=' . route('productos.edit', $producto->id) : 'div' }} class="al-row">
    <span class="al-thumb">
        {{ mb_strtoupper(mb_substr($producto->nombre, 0, 1)) }}
        @if ($producto->imagen)
            <img src="{{ asset('storage/' . ltrim($producto->imagen, '/')) }}" alt="" loading="lazy" onerror="this.remove()">
        @endif
    </span>
    <span class="al-row__copy">
        <strong>{{ $producto->nombre }}</strong>
        <small>{{ $detalle }}</small>
    </span>
    <span class="al-pill al-pill--{{ $tono }}">{{ $etiqueta }}</span>
    @if ($puedeEditar)<i class="bi bi-chevron-right al-row__go" aria-hidden="true"></i>@endif
</{{ $puedeEditar ? 'a' : 'div' }}>

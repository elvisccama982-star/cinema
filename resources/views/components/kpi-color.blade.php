{{--
    Tarjeta de indicador de color.
    color: teal, green, orange, pink, blue, yellow, purple, red, indigo, cyan o slate
    icono: clase de Font Awesome (por ejemplo "fas fa-wallet")
    href: si se pasa, la tarjeta entera es un enlace y muestra "Ver →" (o el texto de enlace)
--}}
@props([
    'color' => 'teal',
    'icono' => 'fas fa-chart-line',
    'etiqueta',
    'valor',
    'detalle' => null,
    'href' => null,
    'enlace' => 'Ver',
    'chip' => null,
])

@php
    $etiquetaTag = $href ? 'a' : 'div';
    // Nombres de color que ya usaban las pantallas
    $color = ['gray' => 'slate', 'primary' => 'teal', 'success' => 'green', 'warning' => 'orange', 'danger' => 'red', 'info' => 'blue'][$color] ?? $color;
@endphp
<{{ $etiquetaTag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'cc cc--' . $color]) }}>
    <span class="cc__label">{{ $etiqueta }}</span>
    <span class="cc__value">{{ $valor }}{{ $slot }}</span>
    @if ($chip)
        <span class="cc__chip">{{ $chip }}</span>
    @endif
    @if ($detalle)
        <span class="cc__detail">{{ $detalle }}</span>
    @endif
    @if ($href)
        <span class="cc__link">{{ $enlace }} <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
    @endif
    <i class="{{ $icono }} cc__icon" aria-hidden="true"></i>
</{{ $etiquetaTag }}>

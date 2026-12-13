@php
    $fecha = fn ($valor) => \Carbon\Carbon::parse($valor)->format('d/m/Y');
    $color = fn ($cantidad, $tinta) => (int) $cantidad > 0 ? $tinta : '#15803d';
@endphp
@extends('emails.layouts.base', [
    'etiqueta' => 'Supervisión',
    'titulo' => 'Alertas operativas',
    'subtitulo' => 'Al ' . now('America/Lima')->format('d/m/Y') . ' a las ' . now('America/Lima')->format('h:i A'),
    'preheader' => $estado['titulo'] . ' · ' . $estado['detalle'],
    'enviadoPor' => $sentBy,
])

@section('contenido')
    @include('emails.partials.aviso', ['tono' => $estado['tono'], 'titulo' => $estado['titulo'], 'detalle' => $estado['detalle']])
    @include('emails.partials.nota', ['observacion' => $observacion])

    @include('emails.partials.cifras', ['cifras' => [
        ['Vencidos', $summary['vencidos'], $color($summary['vencidos'], '#b91c1c')],
        ['Por vencer', $summary['por_vencer'], $color($summary['por_vencer'], '#b45309')],
        ['Stock bajo', $summary['stock_bajo'], $color($summary['stock_bajo'], '#b45309')],
    ]])
    @include('emails.partials.cifras', ['cifras' => [
        ['Cajas abiertas', $summary['caja_extensa'], $color($summary['caja_extensa'], '#b91c1c')],
        ['Permisos altos', $summary['permisos_altos']],
        ['Inactivos', $summary['inactivos']],
    ]])

    @include('emails.partials.lista', [
        'titulo' => 'Productos vencidos',
        'items' => collect($alerts['productos_vencidos'])->map(fn ($p) => $p->nombre . ' · venció el ' . $fecha($p->fecha_vencimiento))->all(),
        'vacio' => 'Sin productos vencidos.',
    ])
    @include('emails.partials.lista', [
        'titulo' => 'Cajas abiertas demasiado tiempo',
        'items' => collect($alerts['cajas_extensas'])->map(fn ($c) => 'Ticket #' . $c->ticket . ' · ' . $c->usuario . ' · abierta hace ' . $c->duracion)->all(),
        'vacio' => 'Sin cajas abiertas de más.',
    ])
    @include('emails.partials.lista', [
        'titulo' => 'Productos por vencer',
        'items' => collect($alerts['productos_por_vencer'])->map(fn ($p) => $p->nombre . ' · vence el ' . $fecha($p->fecha_vencimiento))->all(),
        'vacio' => 'Sin vencimientos cercanos.',
    ])
    @include('emails.partials.lista', [
        'titulo' => 'Productos con stock bajo',
        'items' => collect($alerts['productos_stock_bajo'])->map(fn ($p) => $p->nombre . ' · quedan ' . $p->stock)->all(),
        'vacio' => 'Sin alertas de stock bajo.',
    ])
    @include('emails.partials.lista', [
        'titulo' => 'Usuarios con permisos altos',
        'items' => collect($alerts['usuarios_permisos_altos'])->map(fn ($u) => $u->name . ' · ' . $u->roles)->all(),
        'vacio' => 'Sin usuarios destacados.',
    ])
@endsection

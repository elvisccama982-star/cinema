@extends('layouts.admin')

@section('title', 'Editar cliente')

@section('content')
<div class="cf-page">
    <a href="{{ route('clientes.show', $cliente) }}" class="cf-back"><i class="fas fa-chevron-left"></i> Ficha del cliente</a>
    <h1 class="cf-title">Editar cliente</h1>

    <form action="{{ route('clientes.update', $cliente) }}" method="POST" novalidate>
        @csrf
        @method('PUT')
        @include('clientes.partials.form', ['submitLabel' => 'Guardar cambios'])
    </form>
</div>
@stop

@section('css')
    @include('clientes.partials.page-css')
@stop

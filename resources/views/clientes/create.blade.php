@extends('layouts.admin')

@section('title', 'Nuevo cliente')

@section('content')
<div class="cf-page">
    <a href="{{ route('clientes.index') }}" class="cf-back"><i class="fas fa-chevron-left"></i> Clientes</a>
    <h1 class="cf-title">Nuevo cliente</h1>

    <form action="{{ route('clientes.store') }}" method="POST" novalidate>
        @csrf
        @include('clientes.partials.form', ['submitLabel' => 'Guardar cliente'])
    </form>
</div>
@stop

@section('css')
    @include('clientes.partials.page-css')
@stop

@extends('layouts.admin')

@section('title', 'Crear rol')

@section('content')
<div class="rf">
    <header class="rf-head">
        <div>
            <a href="{{ route('roles.index') }}" class="rf-back"><i class="bi bi-chevron-left"></i> Roles</a>
            <h1 class="rf-head__title">Crear rol</h1>
            <p class="rf-head__sub">Dale un nombre y activa solo lo que este rol necesita.</p>
        </div>
    </header>

    <form action="{{ route('roles.store') }}" method="POST" id="rfForm">
        @csrf

        @include('roles._form', ['submitLabel' => 'Crear rol'])
    </form>
</div>
@stop

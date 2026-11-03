@extends('layouts.admin')

@section('title', 'Editar rol')

@section('content')
<div class="rf">
    <header class="rf-head">
        <div>
            <a href="{{ route('roles.index') }}" class="rf-back"><i class="bi bi-chevron-left"></i> Roles</a>
            <h1 class="rf-head__title">Editar rol</h1>
            <p class="rf-head__sub">Los cambios se aplican a todos los usuarios que tengan este rol.</p>
        </div>
    </header>

    <form action="{{ route('roles.update', $role) }}" method="POST" id="rfForm">
        @csrf
        @method('PUT')

        @include('roles._form', ['submitLabel' => 'Guardar cambios'])
    </form>
</div>
@stop

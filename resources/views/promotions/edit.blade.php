@extends('layouts.admin')

@section('title', 'Editar cupón')

@section('content')
    <form action="{{ route('promotions.update', $promotion) }}" method="POST" novalidate>
        @csrf
        @method('PUT')
        @include('promotions.partials.form', ['promotion' => $promotion])
    </form>
@stop

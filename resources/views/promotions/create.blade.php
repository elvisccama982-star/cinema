@extends('layouts.admin')

@section('title', 'Nuevo cupón')

@section('content')
    <form action="{{ route('promotions.store') }}" method="POST" novalidate>
        @csrf
        @include('promotions.partials.form')
    </form>
@stop

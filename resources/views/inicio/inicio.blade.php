@extends('layouts.app', ['seo' => $seo])

@section('body_class', 'is-home')

@section('content')
    @include('inicio.partials.hero')
    @include('inicio.partials.benefits')
    @include('inicio.partials.categories')

    @include('inicio.partials.bravo')

    @include('inicio.partials.catalog')
    @include('inicio.partials.brands')
    @include('inicio.partials.industries')
    @include('inicio.partials.how-to-quote')

    @include('inicio.partials.enterprise')
    @include('inicio.partials.cta')

@endsection

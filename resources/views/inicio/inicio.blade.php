@extends('layouts.app', ['seo' => $seo])

@section('body_class', 'is-home')

@section('content')
    @include('inicio.partials.hero')
    @include('inicio.partials.benefits')
    @include('inicio.partials.categories')
    @include('inicio.partials.catalog')
    @include('inicio.partials.brands')
    @include('inicio.partials.industries')
    @include('inicio.partials.how-to-quote')

    @if (config('obrava.ai.public_chat.enabled', true))
        @include('inicio.partials.bravo')
    @endif

    @include('inicio.partials.enterprise')
    @include('inicio.partials.cta')

    @if (config('obrava.ai.public_chat.enabled', true))
        <livewire:public-bravo-chat />
    @endif
@endsection

@extends('layouts.app', ['seo' => $seo])

@section('content')
    @include('inicio.partials.hero')
    @include('inicio.partials.benefits')
    @include('inicio.partials.catalog')
    @include('inicio.partials.how-to-quote')
    @include('inicio.partials.cta')

    @if (config('obrava.ai.public_chat.enabled', true))
        <livewire:public-bravo-chat />
    @endif
@endsection

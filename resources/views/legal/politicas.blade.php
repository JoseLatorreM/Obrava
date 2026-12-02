@extends('layouts.app', ['title' => $page?->title ?? 'Políticas de privacidad y despacho', 'metaDescription' => $page?->meta_description])

@section('content')
    <div class="bg-obrava-azul text-white py-10 border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL · Legal</p>
            <h1 class="text-3xl font-extrabold text-white mt-1">{{ $page?->title ?? 'Políticas de privacidad, despacho y devoluciones' }}</h1>
        </div>
    </div>

    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-12 prose-obrava">
        {!! $page?->content ?? '<p>Contenido en actualización.</p>' !!}
    </div>
@endsection

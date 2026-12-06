@extends('layouts.app', ['seo' => ['title' => 'Página no encontrada', 'robots' => 'noindex, nofollow']])

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-20 text-center space-y-5">
        <p class="text-xs font-extrabold uppercase tracking-widest text-obrava-gris">Error 404</p>
        <h1 class="text-4xl font-extrabold text-obrava-azul">Página no encontrada</h1>
        <p class="text-sm text-obrava-gris">
            La sección que buscas no existe o no está disponible para tu cuenta.
        </p>
        <div class="pt-3 flex justify-center gap-3">
            <x-button variant="primary" :href="route('inicio')">Volver al inicio</x-button>
            <x-button variant="outline" :href="route('catalogo')">Ir al catálogo</x-button>
        </div>
    </div>
@endsection

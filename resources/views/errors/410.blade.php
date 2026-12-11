@extends('layouts.app', ['seo' => ['title' => 'Página retirada', 'robots' => 'noindex, nofollow']])

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-20 text-center space-y-5">
        <p class="text-xs font-extrabold uppercase tracking-widest text-obrava-gris">Error 410</p>
        <h1 class="text-4xl font-extrabold text-obrava-azul">Página retirada</h1>
        <p class="text-sm text-obrava-gris">
            Este contenido ya no está publicado en el catálogo. Si lo necesitas, podemos buscarlo o cotizarlo por ti.
        </p>
        <div class="pt-3 flex justify-center gap-3">
            <x-button variant="primary" :href="route('catalogo')">Ir al catálogo</x-button>
            <x-button variant="outline" :href="route('rfq.public.create')">Solicitar cotización</x-button>
        </div>
    </div>
@endsection

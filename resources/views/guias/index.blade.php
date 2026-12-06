@extends('layouts.app', ['seo' => $seo])

@section('content')
    <div class="bg-obrava-azul text-white py-10 reticula-tecnica">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-white/70 mb-2 flex items-center gap-2" aria-label="Migas de pan">
                <a href="{{ route('inicio') }}" class="hover:text-obrava-amarillo">Inicio</a>
                <span>/</span>
                <span class="text-obrava-amarillo font-bold">Guías</span>
            </nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white">Guías de compra y abastecimiento</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">
                Cómo comprar, cotizar, registrar tu empresa y entender el despacho en OBRAVA.CL.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach ($guides as $guide)
                <article class="flex flex-col rounded-[8px] border border-obrava-linea bg-white p-6">
                    <h2 class="text-lg font-extrabold text-obrava-azul">
                        <a href="{{ route('guias.show', $guide['id']) }}" class="hover:underline">
                            {{ $guide['title'] }}
                        </a>
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-obrava-acero">{{ $guide['summary'] }}</p>
                    <a href="{{ route('guias.show', $guide['id']) }}"
                       class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-obrava-azul hover:underline">
                        Leer guía
                        <span aria-hidden="true">→</span>
                    </a>
                </article>
            @endforeach
        </div>
    </div>
@endsection

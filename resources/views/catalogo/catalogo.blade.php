@extends('layouts.app', ['seo' => $seo])

@section('content')
    <x-page-hero
        variant="feature"
        eyebrow="Abastecimiento industrial"
        title="Catálogo de productos"
        description="Herramientas, EPP, fijaciones, abrasivos, materiales y maquinaria para empresas y obras. Revisa disponibilidad y cotiza con tu ejecutivo. Precios y condiciones para empresas verificadas."
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Catálogo'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('rfq.public.create') }}"
               class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-obrava-amarillo underline decoration-obrava-amarillo/60 decoration-2 underline-offset-4 transition-colors hover:text-white">
                ¿Ya tienes tu lista? Solicita una cotización
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </a>
        </x-slot:actions>

        <x-slot:aside>
            <form action="{{ route('catalogo') }}" method="GET" role="search">
                <label for="catalog-hero-search" class="sr-only">Buscar productos por nombre, código o marca</label>
                <div class="flex overflow-hidden rounded-lg bg-white shadow-lg">
                    <div class="relative flex-1">
                        <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-obrava-acero" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.5"/>
                            <path d="m16 16 5 5"/>
                        </svg>
                        <input id="catalog-hero-search"
                               type="search"
                               name="q"
                               value="{{ is_string(request('q')) ? request('q') : '' }}"
                               autocomplete="off"
                               placeholder="Producto, código o marca"
                               class="h-12 w-full border-0 bg-white pl-11 pr-3 text-sm text-obrava-azul placeholder:text-obrava-acero focus:outline-none focus:ring-2 focus:ring-inset focus:ring-obrava-azul">
                    </div>
                    <button type="submit"
                            class="inline-flex shrink-0 items-center justify-center bg-obrava-amarillo px-5 text-xs font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        Buscar
                    </button>
                </div>
            </form>

            <div class="mt-4 grid grid-cols-3 gap-2 lg:grid-cols-1">
                <div class="rounded-lg border border-white/20 bg-obrava-azul-800 px-4 py-3">
                    <p class="text-2xl font-extrabold leading-none text-obrava-amarillo">{{ number_format($catalogTotal, 0, ',', '.') }}</p>
                    <p class="mt-1 text-[10px] font-bold uppercase tracking-wide text-white/70">Productos activos</p>
                </div>
                <div class="rounded-lg border border-white/20 bg-obrava-azul-800 px-4 py-3">
                    <p class="text-2xl font-extrabold leading-none text-obrava-amarillo">{{ $categoryTotal }}</p>
                    <p class="mt-1 text-[10px] font-bold uppercase tracking-wide text-white/70">Áreas de catálogo</p>
                </div>
                <div class="rounded-lg border border-white/20 bg-obrava-azul-800 px-4 py-3">
                    <p class="text-2xl font-extrabold leading-none text-obrava-amarillo">{{ $brandTotal }}</p>
                    <p class="mt-1 text-[10px] font-bold uppercase tracking-wide text-white/70">Marcas disponibles</p>
                </div>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <livewire:catalog-browser />
    </div>
@endsection

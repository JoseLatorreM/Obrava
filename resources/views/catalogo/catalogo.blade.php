@extends('layouts.app', ['seo' => $seo])

@section('content')
    <section class="relative overflow-hidden border-b-4 border-obrava-amarillo bg-obrava-azul text-white">
        <div class="absolute inset-0 bg-linear-to-br from-obrava-azul via-obrava-azul to-obrava-azul-800" aria-hidden="true"></div>
        <div class="absolute -right-24 top-1/2 h-72 w-72 -translate-y-1/2 rounded-full border border-white/10" aria-hidden="true"></div>
        <div class="absolute -right-10 top-1/2 h-96 w-96 -translate-y-1/2 rounded-full border border-white/5" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <nav aria-label="Ruta de navegación" class="flex items-center gap-2 text-xs text-white/70">
                <a href="{{ route('inicio') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Inicio</a>
                <span aria-hidden="true">/</span>
                <span class="font-bold text-obrava-amarillo">Catálogo</span>
            </nav>

            <div class="mt-6 grid gap-8 lg:grid-cols-[1.15fr_0.85fr] lg:items-end">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-amarillo">Catálogo industrial</p>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">Catálogo de productos</h1>
                    <p class="mt-4 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
                        Herramientas, EPP, fijaciones, abrasivos, materiales y maquinaria para empresas y obras.
                        Revisa disponibilidad y cotiza con tu ejecutivo. Precios y condiciones para empresas verificadas.
                    </p>

                    <form action="{{ route('catalogo') }}" method="GET" role="search" class="mt-6 max-w-xl">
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
                                       placeholder="Buscar por nombre, código, marca o medida"
                                       class="h-12 w-full border-0 bg-white pl-11 pr-3 text-sm text-obrava-azul placeholder:text-obrava-acero focus:outline-none focus:ring-2 focus:ring-inset focus:ring-obrava-amarillo">
                            </div>
                            <button type="submit"
                                    class="inline-flex shrink-0 items-center justify-center bg-obrava-amarillo px-5 text-xs font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                                Buscar
                            </button>
                        </div>
                    </form>

                    <p class="mt-3 text-xs text-white/65">
                        ¿Ya tienes tu lista?
                        <a href="{{ route('rfq.public.create') }}" class="font-bold text-obrava-amarillo underline decoration-obrava-amarillo/60 underline-offset-4 transition-colors hover:text-white">
                            Solicita una cotización
                        </a>.
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-3 lg:grid-cols-1">
                    <div class="rounded-lg border border-white/15 bg-white/5 px-4 py-3 backdrop-blur-sm">
                        <p class="text-2xl font-extrabold leading-none text-obrava-amarillo">{{ number_format($catalogTotal, 0, ',', '.') }}</p>
                        <p class="mt-1 text-[10px] font-bold uppercase tracking-wide text-white/65">Productos activos</p>
                    </div>
                    <div class="rounded-lg border border-white/15 bg-white/5 px-4 py-3 backdrop-blur-sm">
                        <p class="text-2xl font-extrabold leading-none text-obrava-amarillo">{{ $categoryTotal }}</p>
                        <p class="mt-1 text-[10px] font-bold uppercase tracking-wide text-white/65">Áreas de catálogo</p>
                    </div>
                    <div class="rounded-lg border border-white/15 bg-white/5 px-4 py-3 backdrop-blur-sm">
                        <p class="text-2xl font-extrabold leading-none text-obrava-amarillo">{{ $brandTotal }}</p>
                        <p class="mt-1 text-[10px] font-bold uppercase tracking-wide text-white/65">Marcas disponibles</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <livewire:catalog-browser />
    </div>
@endsection

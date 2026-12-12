@extends('layouts.app', ['seo' => $seo])

@php
    $technical = collect($guides)->where('group', 'tecnica')->values();
    $commercial = collect($guides)->where('group', 'compra')->values();
@endphp

@section('content')
    <x-page-hero
        eyebrow="Biblioteca técnica"
        title="Guías de compra y abastecimiento"
        description="Criterios técnicos para elegir productos, cotizar y coordinar el abastecimiento de tu empresa."
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Guías'],
        ]"
    />
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 space-y-12">
        @if ($technical->isNotEmpty())
            <section aria-labelledby="guias-tecnicas">
                <h2 id="guias-tecnicas" class="text-2xl font-extrabold text-obrava-azul">Guías técnicas</h2>
                <p class="mt-1 text-sm text-obrava-acero">Cómo especificar EPP, fijaciones, abrasivos y herramientas sin sobreproteger ni quedarse corto.</p>

                <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($technical as $guide)
                        <article class="flex flex-col rounded-[8px] border border-obrava-linea bg-white p-6">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-obrava-acero">{{ $guide['short'] }} · {{ $guide['reading_minutes'] ?? 5 }} min</p>
                            <h3 class="mt-2 text-lg font-extrabold text-obrava-azul">
                                <a href="{{ route('guias.show', $guide['id']) }}" class="hover:underline">{{ $guide['title'] }}</a>
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-obrava-acero">{{ $guide['summary'] }}</p>
                            <a href="{{ route('guias.show', $guide['id']) }}" class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-obrava-azul hover:underline">
                                Leer guía <span aria-hidden="true">→</span>
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($commercial->isNotEmpty())
            <section aria-labelledby="guias-compra">
                <h2 id="guias-compra" class="text-2xl font-extrabold text-obrava-azul">Cómo comprar en OBRAVA</h2>
                <p class="mt-1 text-sm text-obrava-acero">Registro, cotización, despacho y documentos tributarios.</p>

                <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-3">
                    @foreach ($commercial as $guide)
                        <article class="flex flex-col rounded-[8px] border border-obrava-linea bg-white p-6">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-obrava-acero">{{ $guide['short'] }} · {{ $guide['reading_minutes'] ?? 4 }} min</p>
                            <h3 class="mt-2 text-lg font-extrabold text-obrava-azul">
                                <a href="{{ route('guias.show', $guide['id']) }}" class="hover:underline">{{ $guide['title'] }}</a>
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-obrava-acero">{{ $guide['summary'] }}</p>
                            <a href="{{ route('guias.show', $guide['id']) }}" class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-obrava-azul hover:underline">
                                Leer guía <span aria-hidden="true">→</span>
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

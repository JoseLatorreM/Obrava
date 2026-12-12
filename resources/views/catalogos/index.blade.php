@extends('layouts.app', ['seo' => $seo])

@section('content')
    <x-page-hero
        eyebrow="PDF sin precios"
        title="Catálogos de referencia"
        description="Tres selecciones en PDF para preparar tu lista de materiales: EPP y seguridad, ferretería y fijaciones, materiales y maquinaria. Sin precios y con datos públicos verificados."
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Catálogos'],
        ]"
    />
    </div>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach ($catalogs as $catalog)
                <article class="flex flex-col rounded-[8px] border border-obrava-linea bg-white p-6">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-obrava-acero">
                        {{ $catalog['count'] }} productos de referencia
                    </p>
                    <h2 class="mt-2 text-lg font-extrabold text-obrava-azul">{{ $catalog['title'] }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-obrava-acero">{{ $catalog['subtitle'] }}</p>

                    <ul class="mt-4 space-y-1.5 text-xs text-obrava-acero">
                        @foreach ($catalog['root_labels'] as $rootLabel)
                            <li class="flex items-center gap-2">
                                <span class="h-1.5 w-1.5 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                                {{ $rootLabel }}
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-auto pt-6">
                        <a href="{{ route('catalogos.show', $catalog['key']) }}"
                           class="inline-flex w-full items-center justify-center rounded-[8px] bg-obrava-azul px-4 py-2.5 text-sm font-extrabold text-white hover:bg-obrava-azul-800">
                            Descargar catálogo →
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-10 rounded-[8px] border border-obrava-linea bg-white p-6">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-obrava-azul">Cómo usar estos catálogos</h2>
            <p class="mt-2 text-sm leading-relaxed text-obrava-acero">
                Son selecciones de referencia, no listas de precios. Para comprar o comparar condiciones,
                envía tu requerimiento o pide una cotización formal: el equipo comercial valida stock, plazo
                y alternativas equivalentes antes de confirmar.
            </p>
            <a href="{{ route('rfq.public.create') }}" class="mt-3 inline-block text-sm font-bold text-obrava-azul underline hover:text-obrava-azul-800">
                Solicitar una cotización formal →
            </a>
        </div>
    </div>
@endsection

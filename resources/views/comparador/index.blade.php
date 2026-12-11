@extends('layouts.app', ['seo' => $seo])

@php
    $availabilityEnum = \App\Enums\ProductAvailability::class;
    $count = $products->count();
@endphp

@section('content')
    <div class="bg-obrava-azul text-white py-10 reticula-tecnica">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="mb-2 flex flex-wrap items-center gap-2 text-xs text-white/70" aria-label="Migas de pan">
                <a href="{{ route('inicio') }}" class="hover:text-obrava-amarillo">Inicio</a>
                <span>/</span>
                <a href="{{ route('catalogo') }}" class="hover:text-obrava-amarillo">Catálogo</a>
                <span>/</span>
                <span class="font-bold text-obrava-amarillo">Comparador</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-white sm:text-4xl">Comparar productos</h1>
            <p class="mt-2 max-w-2xl text-sm text-white/80">
                Hasta 4 productos, lado a lado, con datos públicos verificados: marca, norma, unidad de venta,
                empaque, disponibilidad y especificaciones. Sin precios: la cotización la prepara el equipo comercial.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($count < 2)
            <section class="rounded-[8px] border border-obrava-linea bg-white p-8 text-center">
                <h2 class="text-lg font-extrabold text-obrava-azul">
                    {{ $count === 0 ? 'Tu comparador está vacío' : 'Agrega al menos un producto más' }}
                </h2>
                <p class="mx-auto mt-2 max-w-xl text-sm leading-relaxed text-obrava-acero">
                    Usa el botón <strong class="text-obrava-azul">Comparar</strong> en las tarjetas del catálogo o en la ficha de un producto.
                    Puedes comparar entre 2 y {{ \App\Services\Catalog\ProductComparator::MAX_PRODUCTS }} productos.
                </p>

                @if ($count === 1)
                    @php $product = $products->first(); @endphp
                    <div class="mx-auto mt-6 flex max-w-sm flex-col items-center gap-3 rounded-[8px] border border-obrava-linea p-5">
                        <a href="{{ route('producto.show', $product->slug) }}" class="block">
                            @if ($product->primaryImageUrl())
                                <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" class="h-28 w-28 object-contain">
                            @else
                                <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="" aria-hidden="true" class="h-16 w-16 opacity-45">
                            @endif
                        </a>
                        <p class="text-center text-sm font-bold text-obrava-azul">{{ $product->name }}</p>
                        <x-compare-button :product="$product" />
                    </div>
                @endif

                <a href="{{ route('catalogo') }}"
                   class="mt-6 inline-flex rounded-[8px] bg-obrava-azul px-5 py-2.5 text-sm font-extrabold text-white hover:bg-obrava-azul-800">
                    Ir al catálogo
                </a>
            </section>
        @else
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-obrava-acero">
                    Comparando <strong class="text-obrava-azul">{{ $count }} productos</strong>. Los datos vienen de la ficha pública y no incluyen precios internos.
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('catalogo') }}"
                       class="rounded-[8px] border border-obrava-linea px-3.5 py-2 text-xs font-bold text-obrava-azul hover:border-obrava-azul">
                        Seguir buscando
                    </a>
                    <form method="POST" action="{{ route('comparador.clear') }}">
                        @csrf
                        <button type="submit" class="cursor-pointer rounded-[8px] border border-obrava-linea px-3.5 py-2 text-xs font-bold text-obrava-acero hover:border-obrava-azul hover:text-obrava-azul">
                            Vaciar comparador
                        </button>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto rounded-[8px] border border-obrava-linea bg-white">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-obrava-linea bg-obrava-superficie">
                            <th scope="col" class="sticky left-0 z-10 min-w-40 bg-obrava-superficie px-4 py-4 text-left text-xs font-bold uppercase tracking-wider text-obrava-acero">
                                Atributo
                            </th>
                            @foreach ($products as $product)
                                <th scope="col" class="min-w-[220px] px-4 py-4 text-left align-top">
                                    <a href="{{ route('producto.show', $product->slug) }}" class="block">
                                        @if ($product->primaryImageUrl())
                                            <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" loading="lazy" class="mb-3 h-24 w-full object-contain">
                                        @else
                                            <span class="mb-3 flex h-24 items-center justify-center">
                                                <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="" aria-hidden="true" class="h-12 w-12 opacity-45">
                                            </span>
                                        @endif
                                        <span class="block text-sm font-bold leading-snug text-obrava-azul hover:underline">{{ $product->name }}</span>
                                    </a>
                                    <span class="mt-1 block font-mono text-[11px] text-obrava-acero">
                                        {{ $product->obrava_sku ?: $product->sku }}
                                    </span>
                                    @php $availability = $product->availability ?? $availabilityEnum::OnRequest; @endphp
                                    <span class="mt-2 inline-flex">
                                        <x-badge :variant="$availability->badgeVariant()">{{ $availability->label() }}</x-badge>
                                    </span>
                                    <span class="mt-3 block">
                                        <x-compare-button :product="$product" :compact="true" />
                                    </span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-obrava-linea">
                        @foreach ($rows as $row)
                            <tr>
                                <th scope="row" class="sticky left-0 z-10 bg-obrava-superficie px-4 py-3 text-left text-xs font-semibold text-obrava-acero">
                                    {{ $row['label'] }}
                                </th>
                                @foreach ($products as $product)
                                    <td class="px-4 py-3 text-sm font-medium text-obrava-azul">
                                        {{ $row['values'][$product->id] ?? '—' }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="bg-white">
                            <th scope="row" class="sticky left-0 z-10 bg-white px-4 py-4 text-left text-xs font-semibold text-obrava-acero">
                                Cotizar
                            </th>
                            @foreach ($products as $product)
                                <td class="px-4 py-4">
                                    <a href="{{ route('rfq.public.create', ['producto' => trim(($product->obrava_sku ?: $product->sku).' - '.$product->name)]) }}"
                                       class="inline-flex rounded-[8px] bg-obrava-amarillo px-3.5 py-2 text-xs font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600">
                                        Cotizar
                                    </a>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-[8px] border border-obrava-amarillo bg-obrava-amarillo-50 px-5 py-4">
                <p class="text-sm font-semibold text-obrava-azul">¿Quieres cotizar la selección completa?</p>
                <a href="{{ route('rfq.public.create', ['producto' => $quoteText, 'source' => 'comparador']) }}"
                   class="rounded-[8px] bg-obrava-azul px-5 py-2.5 text-sm font-extrabold text-white hover:bg-obrava-azul-800">
                    Enviar los {{ $count }} productos a cotización →
                </a>
            </div>
        @endif

        <aside class="mt-8 rounded-[8px] border border-obrava-linea bg-white p-6">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-obrava-azul">Cómo elegir guantes por nivel de corte</h2>
            <p class="mt-2 text-sm leading-relaxed text-obrava-acero">
                Si comparas EPP, revisa la tabla ANSI/ISEA 105 <strong class="text-obrava-azul">A1–A9</strong> y su equivalencia
                con los niveles de la EN 388 antes de decidir. El nivel más alto no siempre es el más adecuado para la tarea.
            </p>
            <a href="{{ route('guias.show', 'guantes') }}" class="mt-3 inline-block text-sm font-bold text-obrava-azul underline hover:text-obrava-azul-800">
                Leer la guía de guantes anticorte →
            </a>
        </aside>
    </div>
@endsection

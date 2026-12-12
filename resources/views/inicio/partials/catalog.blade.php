{{-- Catálogo de la home: búsqueda global + filtro por área de la selección. --}}
@php
    $visibleTotal = $products->count();
    $hasMore = $catalogTotal > $visibleTotal;

    // Los chips salen de los productos visibles: cada tarjeta siempre tiene
    // un área con la que filtrarse, sin depender del límite de categorías.
    $filterCategories = $products
        ->filter(fn ($product) => $product->category?->root() !== null)
        ->groupBy(fn ($product) => $product->category->root()->id)
        ->map(function ($group) {
            $root = $group->first()->category->root();

            return [
                'name' => $root->name,
                'slug' => $root->slug,
                'count' => $group->count(),
            ];
        })
        ->sortBy('name')
        ->values();
@endphp

<section id="catalogo" data-catalog class="scroll-mt-36 border-b border-obrava-linea bg-obrava-superficie py-14 sm:py-16 md:scroll-mt-32" aria-labelledby="catalogo-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-acero">Catálogo</p>
                <h2 id="catalogo-title" class="mt-2 text-3xl font-extrabold tracking-tight text-obrava-azul sm:text-4xl">
                    Encuentra lo que necesitas.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-obrava-acero sm:text-base">
                    Busca en todo el catálogo por nombre, código o marca. Si no aparece, envíanos tu requerimiento y lo cotizamos.
                </p>
            </div>

            <a href="{{ route('catalogo') }}"
               class="inline-flex w-fit items-center gap-2 text-sm font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4 transition-colors hover:text-obrava-azul-800">
                Ver catálogo completo
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </a>
        </div>

        <div class="mt-8 rounded-xl border border-obrava-linea bg-white p-4 sm:p-5">
            <form action="{{ route('catalogo') }}" method="GET" role="search">
                <label for="home-catalog-search" class="sr-only">Buscar en todo el catálogo por nombre, código o marca</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-obrava-acero" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="10.5" cy="10.5" r="6.5"/>
                        <path d="m16 16 5 5"/>
                    </svg>
                    <input id="home-catalog-search"
                           type="search"
                           name="q"
                           autocomplete="off"
                           placeholder="Producto o código"
                           class="h-12 w-full rounded-md border border-obrava-linea bg-obrava-superficie pl-11 pr-28 text-sm text-obrava-azul placeholder:text-obrava-acero focus:border-obrava-azul focus:bg-white focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                    <button type="submit"
                            class="absolute right-1.5 top-1/2 inline-flex h-9 -translate-y-1/2 items-center rounded-md bg-obrava-azul px-4 text-xs font-extrabold text-white transition-colors hover:bg-obrava-azul-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-obrava-amarillo">
                        Buscar
                    </button>
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar esta selección por área">
                <button type="button"
                        data-category-filter="all"
                        aria-pressed="true"
                        class="ob-filter-chip inline-flex min-h-9 items-center gap-2 rounded-full border border-obrava-linea bg-white px-3.5 py-1.5 text-xs font-bold text-obrava-azul transition-colors hover:border-obrava-azul">
                    Todas
                    <span class="ob-filter-count inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-obrava-superficie px-1.5 text-[10px] font-bold text-obrava-acero">
                        {{ $visibleTotal }}
                    </span>
                </button>

                @foreach ($filterCategories as $category)
                    <button type="button"
                            data-category-filter="{{ $category['slug'] }}"
                            aria-pressed="false"
                            class="ob-filter-chip inline-flex min-h-9 items-center gap-2 rounded-full border border-obrava-linea bg-white px-3.5 py-1.5 text-xs font-bold text-obrava-azul transition-colors hover:border-obrava-azul focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-obrava-azul">
                        {{ $category['name'] }}
                        <span class="ob-filter-count inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-obrava-superficie px-1.5 text-[10px] font-bold text-obrava-acero">
                            {{ $category['count'] }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-obrava-acero">
                <span data-catalog-count aria-live="polite" aria-atomic="true">{{ $visibleTotal }} {{ $visibleTotal === 1 ? 'producto' : 'productos' }}</span>
                <span class="text-obrava-acero">en esta selección</span>
            </p>

            <div class="flex flex-wrap items-center gap-4">
                <button type="button"
                        data-catalog-reset
                        class="inline-flex min-h-9 items-center rounded-sm px-1 text-xs font-bold text-obrava-acero underline decoration-obrava-linea underline-offset-4 transition-colors hover:text-obrava-azul hover:decoration-obrava-azul">
                    Limpiar filtros
                </button>
                <span class="text-xs text-obrava-acero">
                    {{ $catalogTotal }} {{ $catalogTotal === 1 ? 'producto activo' : 'productos activos' }} en el catálogo
                </span>
            </div>
        </div>

        <div data-catalog-grid class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" @if ($products->isEmpty()) hidden @endif>
            @foreach ($products as $product)
                <div data-card-reveal class="ob-card-reveal" style="--enter-delay: {{ min($loop->index, 10) * 55 }}ms">
                    <x-home-product-card :product="$product" />
                </div>
            @endforeach
        </div>

        <div data-catalog-empty
             @if ($products->isNotEmpty()) hidden @endif
             class="mt-6 rounded-xl border border-dashed border-obrava-linea bg-white px-6 py-12 text-center"
             role="status">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-obrava-superficie text-obrava-acero" aria-hidden="true">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <circle cx="10.5" cy="10.5" r="6.5"/>
                    <path d="m16 16 5 5M8 10.5h5"/>
                </svg>
            </span>
            <h3 class="mt-4 text-lg font-extrabold text-obrava-azul">No encontramos productos en esta área.</h3>
            <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-obrava-acero">
                Limpia el filtro o prueba con otro término en el catálogo completo.
            </p>
            <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                <button type="button"
                        data-catalog-reset
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-obrava-azul px-5 py-2.5 text-sm font-bold text-white transition-colors hover:bg-obrava-azul-800">
                    Ver toda la selección
                </button>
                <a href="{{ route('catalogo') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-md border border-obrava-azul px-5 py-2.5 text-sm font-bold text-obrava-azul transition-colors hover:bg-obrava-azul hover:text-white">
                    Ir al catálogo
                </a>
            </div>
        </div>

        @if ($hasMore)
            <p class="mt-6 text-center text-xs text-obrava-acero">
                Mostramos una selección de {{ $visibleTotal }} productos.
                <a href="{{ route('catalogo') }}" class="font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4">Ver los {{ $catalogTotal }} activos en el catálogo</a>.
            </p>
        @endif
    </div>
</section>

{{-- Catálogo de la home: búsqueda, filtros por categoría y conteo. --}}
@php
    // Los productos viven en familias/subcategorías; el filtro de la home
    // agrupa por área raíz para que los chips coincidan con la tarjeta.
    $visibleByCategory = $products
        ->groupBy(fn ($product) => $product->category?->root()?->id)
        ->map->count();
    $visibleTotal = $products->count();
    $hasMore = $catalogTotal > $visibleTotal;
@endphp

<section id="catalogo" data-catalog class="scroll-mt-36 border-b md:scroll-mt-32 border-obrava-linea bg-obrava-superficie py-14 sm:py-16" aria-labelledby="catalogo-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-acero">Catálogo</p>
                <h2 id="catalogo-title" class="mt-2 text-3xl font-extrabold tracking-tight text-obrava-azul sm:text-4xl">
                    Encuentra lo que necesitas.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-obrava-acero sm:text-base">
                    Busca por nombre o código y filtra por categoría. Si no aparece, envíanos tu requerimiento y lo cotizamos.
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
            <form data-catalog-form action="{{ route('catalogo') }}" method="GET" role="search" class="relative">
                <label for="home-catalog-search" class="sr-only">Buscar productos por nombre o código</label>
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-obrava-acero" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="10.5" cy="10.5" r="6.5"/>
                    <path d="m16 16 5 5"/>
                </svg>
                <input id="home-catalog-search"
                       type="search"
                       name="q"
                       data-catalog-search
                       autocomplete="off"
                       placeholder="Buscar por nombre o código, por ejemplo OBR-000001"
                       class="h-12 w-full rounded-md border border-obrava-linea bg-obrava-superficie pl-11 pr-4 text-sm text-obrava-azul placeholder:text-obrava-acero focus:border-obrava-azul focus:bg-white focus:outline-none focus:ring-2 focus:ring-obrava-amarillo">
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar por categoría">
                <button type="button"
                        data-category-filter="all"
                        aria-pressed="true"
                        class="ob-filter-chip inline-flex min-h-9 items-center gap-2 rounded-full border border-obrava-linea bg-white px-3.5 py-1.5 text-xs font-bold text-obrava-azul transition-colors hover:border-obrava-azul">
                    Todas
                    <span class="ob-filter-count inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-obrava-superficie px-1.5 text-[10px] font-bold text-obrava-acero">
                        {{ $visibleTotal }}
                    </span>
                </button>

                @foreach ($categories as $category)
                    @php($subcategories = $category->children)
                    <div class="relative" data-category-menu>
                        <button type="button"
                                data-category-filter="{{ $category->slug }}"
                                data-category-menu-trigger
                                aria-pressed="false"
                                @if ($subcategories->isNotEmpty())
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    aria-controls="category-menu-{{ $category->id }}"
                                @endif
                                class="ob-filter-chip inline-flex min-h-9 items-center gap-2 rounded-full border border-obrava-linea bg-white px-3.5 py-1.5 text-xs font-bold text-obrava-azul transition-colors hover:border-obrava-azul focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-obrava-azul">
                            {{ $category->name }}
                            <span class="ob-filter-count inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-obrava-superficie px-1.5 text-[10px] font-bold text-obrava-acero">
                                {{ $visibleByCategory[$category->id] ?? 0 }}
                            </span>
                            @if ($subcategories->isNotEmpty())
                                <svg data-category-menu-chevron class="h-3 w-3 shrink-0 text-current transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6"/>
                                </svg>
                            @endif
                        </button>

                        @if ($subcategories->isNotEmpty())
                            <div id="category-menu-{{ $category->id }}"
                                 data-category-menu-panel
                                 hidden
                                 class="absolute left-0 top-full z-30 w-64 max-w-[calc(100vw-3rem)] pt-2">
                                {{-- El padding superior mantiene abierto el panel al bajar el mouse. --}}
                                <div class="overflow-hidden rounded-lg border border-obrava-linea bg-white shadow-[0_18px_40px_rgba(11,31,59,0.16)]">
                                    <p class="border-b border-obrava-linea bg-obrava-superficie px-4 py-2.5 text-[11px] font-extrabold uppercase tracking-[0.14em] text-obrava-acero">
                                        Explorar {{ $category->name }}
                                    </p>
                                    <ul class="py-1.5">
                                        @foreach ($subcategories as $subcategory)
                                            <li>
                                                <a href="{{ route('categoria.show', $subcategory->slug) }}"
                                                   class="group flex items-center justify-between gap-3 px-4 py-2 text-sm font-semibold text-obrava-azul transition-colors hover:bg-obrava-superficie hover:text-obrava-azul-800">
                                                    {{ $subcategory->name }}
                                                    <svg class="h-3.5 w-3.5 shrink-0 text-obrava-acero transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-obrava-azul" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                                                    </svg>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <a href="{{ route('categoria.show', $category->slug) }}"
                                       class="block border-t border-obrava-linea px-4 py-2.5 text-xs font-extrabold text-obrava-azul transition-colors hover:bg-obrava-superficie">
                                        Ver todo {{ $category->name }}
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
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
            <h3 class="mt-4 text-lg font-extrabold text-obrava-azul">No encontramos productos con esos filtros.</h3>
            <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-obrava-acero">
                Prueba con otro nombre o código, limpia los filtros, o envíanos tu listado para cotizarlo con el equipo comercial.
            </p>
            <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                <button type="button"
                        data-catalog-reset
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-obrava-azul px-5 py-2.5 text-sm font-bold text-white transition-colors hover:bg-obrava-azul-800">
                    Limpiar filtros
                </button>
                <a href="{{ route('rfq.public.create') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-md border border-obrava-azul px-5 py-2.5 text-sm font-bold text-obrava-azul transition-colors hover:bg-obrava-azul hover:text-white">
                    Solicitar cotización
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

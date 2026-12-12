@php
    $selectedCategorySlug = $activeCategory?->slug;
    $isFixedCategory = (bool) $fixedCategoryId;
@endphp

<div x-data="{ filtersOpen: false }"
     x-effect="document.body.classList.toggle('overflow-hidden', filtersOpen)"
     @keydown.escape.window="if (filtersOpen) { filtersOpen = false; $nextTick(() => $refs.filtersToggle?.focus()); }">
    {{-- Barra de filtros móvil --}}
    <div class="mb-4 flex items-center justify-between gap-3 lg:hidden">
        <button type="button"
                x-ref="filtersToggle"
                @click="filtersOpen = true; $nextTick(() => $refs.filtersSearch?.focus())"
                :aria-expanded="filtersOpen ? 'true' : 'false'"
                aria-controls="catalog-filters"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-obrava-linea bg-white px-4 py-2 text-sm font-extrabold text-obrava-azul shadow-xs transition hover:border-obrava-azul"
                aria-label="Abrir filtros del catálogo">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M3 5h18M6 12h12M10 19h4"/>
            </svg>
            Filtros
            @if ($activeFilterCount > 0)
                <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-obrava-azul px-1.5 text-[10px] font-bold text-white">{{ $activeFilterCount }}</span>
            @endif
        </button>

        <p class="text-xs font-semibold text-obrava-acero">
            {{ $products->total() }} {{ $products->total() === 1 ? 'producto' : 'productos' }}
        </p>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-4">
        {{-- Fondo del panel móvil --}}
        <div x-show="filtersOpen"
             x-cloak
             @click="filtersOpen = false; $nextTick(() => $refs.filtersToggle?.focus())"
             class="fixed inset-0 z-40 bg-obrava-azul/50 lg:hidden"
             aria-hidden="true"></div>

        {{-- Panel de filtros --}}
        <aside id="catalog-filters"
               x-ref="filtersPanel"
               :role="filtersOpen ? 'dialog' : 'region'"
               :aria-modal="filtersOpen ? 'true' : null"
               aria-labelledby="catalog-filters-title"
               :class="filtersOpen
                   ? 'fixed inset-y-0 left-0 z-50 w-[min(20rem,90vw)] overflow-y-auto bg-white p-4 shadow-2xl lg:static lg:z-auto lg:w-auto lg:bg-transparent lg:p-0 lg:shadow-none'
                   : 'hidden lg:block'"
               @keydown.tab="if (filtersOpen) { const focusable = Array.from($el.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])')).filter((element) => element.offsetParent !== null); if (focusable.length) { const first = focusable[0]; const last = focusable[focusable.length - 1]; if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); } else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); } } }"
               class="lg:col-span-1">
            <div class="space-y-5 rounded-lg border border-obrava-linea bg-obrava-niebla p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="catalog-filters-title" class="text-sm font-extrabold uppercase tracking-wider text-obrava-azul">Filtros</h2>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                wire:click="resetFilters"
                                class="cursor-pointer text-xs font-semibold text-obrava-gris underline hover:text-obrava-azul">
                            Limpiar
                        </button>
                        <button type="button"
                                @click="filtersOpen = false; $nextTick(() => $refs.filtersToggle?.focus())"
                                class="cursor-pointer rounded p-1 text-obrava-gris hover:bg-white hover:text-obrava-azul lg:hidden"
                                aria-label="Cerrar filtros">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M6 18 18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="catalog-filter-search" class="mb-1.5 block text-xs font-bold text-obrava-azul">Buscar en catálogo</label>
                    <input id="catalog-filter-search"
                           x-ref="filtersSearch"
                           type="search"
                           wire:model.live.debounce.500ms="search"
                           placeholder="Nombre, SKU..."
                           class="w-full rounded-md border border-obrava-linea bg-white px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                </div>

                @if (! $isFixedCategory)
                    <div>
                        <p class="mb-1.5 text-xs font-bold text-obrava-azul">Categoría</p>

                        <div class="max-h-72 space-y-1 overflow-y-auto pr-1">
                            @if ($selectedCategorySlug)
                                <button type="button"
                                        wire:click="selectCategory(null)"
                                        class="mb-1 inline-flex w-full items-center gap-1 rounded-md px-2 py-1 text-left text-[11px] font-bold text-obrava-acero underline decoration-obrava-linea underline-offset-4 hover:text-obrava-azul">
                                    Ver todas las categorías
                                </button>
                            @endif

                            @foreach ($categories as $root)
                                @php($isRootActive = $activeRootSlug === $root->slug)
                                <div x-data="{ open: {{ $isRootActive ? 'true' : 'false' }} }"
                                     wire:key="catalog-root-{{ $root->id }}-{{ $isRootActive ? 'active' : 'idle' }}">
                                    <div class="flex items-center gap-1">
                                        <button type="button"
                                                wire:click="selectCategory('{{ $root->slug }}')"
                                                class="min-w-0 flex-1 rounded-md px-2 py-1.5 text-left text-xs font-bold transition-colors {{ $selectedCategorySlug === $root->slug ? 'bg-obrava-azul text-white' : ($isRootActive ? 'bg-white text-obrava-azul ring-1 ring-obrava-linea' : 'text-obrava-azul hover:bg-white') }}">
                                            {{ $root->name }}
                                        </button>

                                        @if ($root->children->isNotEmpty())
                                            <button type="button"
                                                    @click="open = !open"
                                                    :aria-expanded="open ? 'true' : 'false'"
                                                    aria-label="Ver subcategorías de {{ $root->name }}"
                                                    class="cursor-pointer rounded p-1 text-obrava-acero transition-colors hover:bg-white hover:text-obrava-azul">
                                                <svg :class="open ? 'rotate-180' : ''" class="h-3.5 w-3.5 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                    <path d="m6 9 6 6 6-6"/>
                                                </svg>
                                            </button>
                                        @endif
                                    </div>

                                    @if ($root->children->isNotEmpty())
                                        <ul x-show="open" x-cloak class="ml-2 mt-1 space-y-0.5 border-l border-obrava-linea pl-2">
                                            @foreach ($root->children as $child)
                                                <li wire:key="catalog-child-{{ $child->id }}">
                                                    <button type="button"
                                                            wire:click="selectCategory('{{ $child->slug }}')"
                                                            class="w-full rounded-md px-2 py-1 text-left text-[11px] font-semibold transition-colors {{ $selectedCategorySlug === $child->slug ? 'bg-obrava-amarillo-50 font-extrabold text-obrava-azul' : 'text-obrava-gris hover:bg-white hover:text-obrava-azul' }}">
                                                        {{ $child->name }}
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div>
                    <label for="catalog-filter-brand" class="mb-1.5 block text-xs font-bold text-obrava-azul">Marca</label>
                    <select id="catalog-filter-brand"
                            wire:model.live="brandSlug"
                            class="w-full rounded-md border border-obrava-linea bg-white px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                        <option value="">Todas las marcas</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->slug }}">{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-obrava-grafito">
                    <input type="checkbox"
                           wire:model.live="onlyInStock"
                           class="rounded border-obrava-linea text-obrava-azul focus:ring-obrava-azul">
                    <span>Solo disponibles en stock</span>
                </label>
            </div>
        </aside>

        {{-- Resultados --}}
        <div class="space-y-6 lg:col-span-3" :inert="filtersOpen || null">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-obrava-linea pb-4">
                <p class="text-sm text-obrava-gris" aria-live="polite">
                    @if ($products->total() > 0)
                        Mostrando <span class="font-bold text-obrava-azul">{{ $products->firstItem() }}–{{ $products->lastItem() }}</span>
                        de <span class="font-bold text-obrava-azul">{{ number_format($products->total(), 0, ',', '.') }}</span> productos
                    @else
                        0 productos
                    @endif
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    <div role="group" aria-label="Vista del catálogo" class="inline-flex items-center rounded-md border border-obrava-linea bg-white p-0.5">
                        <button type="button"
                                wire:click="setView('grid')"
                                aria-pressed="{{ $viewMode === 'grid' ? 'true' : 'false' }}"
                                title="Vista de tarjetas"
                                class="inline-flex h-8 w-9 items-center justify-center rounded {{ $viewMode === 'grid' ? 'bg-obrava-azul text-white' : 'text-obrava-acero hover:text-obrava-azul' }}">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>
                            </svg>
                            <span class="sr-only">Vista de tarjetas</span>
                        </button>
                        <button type="button"
                                wire:click="setView('table')"
                                aria-pressed="{{ $viewMode === 'table' ? 'true' : 'false' }}"
                                title="Vista de tabla"
                                class="inline-flex h-8 w-9 items-center justify-center rounded {{ $viewMode === 'table' ? 'bg-obrava-azul text-white' : 'text-obrava-acero hover:text-obrava-azul' }}">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M4 5h16M4 12h16M4 19h16"/>
                            </svg>
                            <span class="sr-only">Vista de tabla</span>
                        </button>
                    </div>

                    <label for="catalog-per-page" class="sr-only">Productos por página</label>
                    <select id="catalog-per-page"
                            wire:model.live="perPage"
                            class="rounded-md border border-obrava-linea bg-white px-3 py-1.5 text-sm font-medium text-obrava-grafito focus:border-obrava-azul focus:outline-none">
                        <option value="12">12 por página</option>
                        <option value="24">24 por página</option>
                        <option value="48">48 por página</option>
                    </select>

                    <label for="catalog-sort" class="sr-only">Ordenar productos</label>
                    <select id="catalog-sort"
                            wire:model.live="sort"
                            class="rounded-md border border-obrava-linea bg-white px-3 py-1.5 text-sm font-medium text-obrava-grafito focus:border-obrava-azul focus:outline-none">
                        <option value="featured">Destacados</option>
                        <option value="stock">Disponibles primero</option>
                        <option value="name_asc">Nombre A-Z</option>
                        @if ($showPrices)
                            <option value="price_asc">Menor precio</option>
                            <option value="price_desc">Mayor precio</option>
                        @endif
                    </select>
                </div>
            </div>

            @if ($activeFilterCount > 0)
                <div class="flex flex-wrap items-center gap-2" aria-label="Filtros activos">
                    @if ($search !== '')
                        <button type="button"
                                wire:click="clearSearch"
                                class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-obrava-linea bg-white px-3 py-1 text-xs font-bold text-obrava-azul hover:border-obrava-azul"
                                aria-label="Quitar búsqueda {{ $search }}">
                            “{{ \Illuminate\Support\Str::limit($search, 28) }}” <span aria-hidden="true">×</span>
                        </button>
                    @endif

                    @if ($activeCategory && ! $isFixedCategory)
                        <button type="button"
                                wire:click="clearCategory"
                                class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-obrava-linea bg-white px-3 py-1 text-xs font-bold text-obrava-azul hover:border-obrava-azul"
                                aria-label="Quitar categoría {{ $activeCategory->name }}">
                            {{ $activeCategory->name }} <span aria-hidden="true">×</span>
                        </button>
                    @endif

                    @if ($activeBrandName)
                        <button type="button"
                                wire:click="clearBrand"
                                class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-obrava-linea bg-white px-3 py-1 text-xs font-bold text-obrava-azul hover:border-obrava-azul"
                                aria-label="Quitar marca {{ $activeBrandName }}">
                            {{ $activeBrandName }} <span aria-hidden="true">×</span>
                        </button>
                    @endif

                    @if ($onlyInStock)
                        <button type="button"
                                wire:click="clearStock"
                                class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-obrava-linea bg-white px-3 py-1 text-xs font-bold text-obrava-azul hover:border-obrava-azul"
                                aria-label="Quitar filtro de stock">
                            Solo disponibles <span aria-hidden="true">×</span>
                        </button>
                    @endif

                    <button type="button"
                            wire:click="resetFilters"
                            class="min-h-8 px-1 text-xs font-bold text-obrava-acero underline decoration-obrava-linea underline-offset-4 hover:text-obrava-azul">
                        Limpiar todo
                    </button>
                </div>
            @endif

            @if ($products->isEmpty())
                <div class="space-y-3 rounded-lg border border-obrava-linea bg-obrava-niebla p-10 text-center">
                    <p class="text-base font-bold text-obrava-azul">No encontramos productos con esos filtros.</p>
                    <p class="text-sm text-obrava-gris">Prueba limpiando los filtros o escríbenos para cotizar lo que necesitas en tu obra.</p>
                    <div class="flex justify-center gap-3 pt-2">
                        <x-button variant="secondary" wire:click="resetFilters">Ver todo el catálogo</x-button>
                        <x-button variant="outline" :href="route('contacto')">Contactar ventas</x-button>
                    </div>
                </div>
            @else
                @if ($viewMode === 'table')
                    <div class="overflow-x-auto rounded-lg border border-obrava-linea bg-white" x-data>
                        <table class="w-full min-w-[880px] text-left text-sm">
                            <thead class="border-b border-obrava-linea bg-obrava-superficie text-[11px] font-extrabold uppercase tracking-wider text-obrava-acero">
                                <tr>
                                    <th class="px-4 py-3">SKU</th>
                                    <th class="px-4 py-3">Producto</th>
                                    <th class="px-4 py-3">Marca</th>
                                    <th class="px-4 py-3">Disponibilidad</th>
                                    <th class="px-4 py-3">Unidad</th>
                                    @if ($showPrices)
                                        <th class="px-4 py-3 text-right">Precio neto</th>
                                    @endif
                                    <th class="px-4 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-obrava-linea">
                                @foreach ($products as $product)
                                    <x-product-table-row :product="$product" :show-price="$showPrices" />
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                @endif

                <div class="pt-4">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

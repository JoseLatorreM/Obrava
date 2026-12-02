<div class="grid grid-cols-1 gap-8 lg:grid-cols-4">
    {{-- Panel de filtros --}}
    <aside class="space-y-6 lg:col-span-1">
        <div class="rounded-lg border border-obrava-linea bg-obrava-niebla p-5 space-y-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-obrava-azul">Filtros</h2>
                <button type="button" wire:click="resetFilters" class="text-xs font-semibold text-obrava-gris hover:text-obrava-azul underline cursor-pointer">
                    Limpiar
                </button>
            </div>

            <div>
                <label class="block text-xs font-bold text-obrava-azul mb-1.5">Buscar en catálogo</label>
                <input type="search"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Nombre, SKU..."
                       class="w-full rounded-md border border-obrava-linea bg-white px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
            </div>

            @if (! $fixedCategoryId)
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1.5">Categoría</label>
                    <select wire:model.live="categorySlug"
                            class="w-full rounded-md border border-obrava-linea bg-white px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        <option value="">Todas las categorías</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-obrava-azul mb-1.5">Marca</label>
                <select wire:model.live="brandSlug"
                        class="w-full rounded-md border border-obrava-linea bg-white px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    <option value="">Todas las marcas</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->slug }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>

            <label class="flex items-center gap-2.5 text-sm font-medium text-obrava-grafito cursor-pointer">
                <input type="checkbox" wire:model.live="onlyInStock" class="rounded border-obrava-linea text-obrava-azul focus:ring-obrava-azul">
                <span>Solo disponibles en stock</span>
            </label>
        </div>
    </aside>

    {{-- Resultados --}}
    <div class="lg:col-span-3 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-obrava-linea pb-4">
            <p class="text-sm text-obrava-gris">
                Mostrando <span class="font-bold text-obrava-azul">{{ $products->total() }}</span> productos
            </p>
            <div class="flex items-center gap-3">
                <select wire:model.live="sort"
                        aria-label="Ordenar productos"
                        class="rounded-md border border-obrava-linea bg-white px-3 py-1.5 text-sm font-medium text-obrava-grafito focus:border-obrava-azul focus:outline-none">
                    <option value="featured">Destacados</option>
                    @if ($showPrices)
                        <option value="price_asc">Menor precio</option>
                        <option value="price_desc">Mayor precio</option>
                    @endif
                    <option value="name_asc">Nombre A-Z</option>
                </select>
            </div>
        </div>

        @if ($products->isEmpty())
            <div class="rounded-lg border border-obrava-linea bg-obrava-niebla p-10 text-center space-y-3">
                <p class="text-base font-bold text-obrava-azul">No encontramos productos con esos filtros.</p>
                <p class="text-sm text-obrava-gris">Prueba limpiando los filtros o escríbenos para cotizar lo que necesitas en tu obra.</p>
                <div class="pt-2 flex justify-center gap-3">
                    <x-button variant="secondary" wire:click="resetFilters">Ver todo el catálogo</x-button>
                    <x-button variant="outline" :href="route('contacto')">Contactar ventas</x-button>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>

            <div class="pt-4">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>

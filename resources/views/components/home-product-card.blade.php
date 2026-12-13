@props(['product'])

@php
    $code = $product->obrava_sku ?: $product->sku;
    $categoryName = $product->category?->name ?? 'Catálogo';
    $categorySlug = $product->category?->slug ?? '';
    $rootCategorySlug = $product->category?->root()?->slug ?? '';
    $unit = $product->unit ?: 'unidad';
    $imageUrl = $product->primaryImageUrl();
    $availability = $product->availability ?? \App\Enums\ProductAvailability::OnRequest;
@endphp

<article x-data="{ qty: 1 }" data-product-card
         data-category="{{ $categorySlug }}"
         data-category-root="{{ $rootCategorySlug }}"
         data-search="{{ $product->name.' '.$code.' '.$categoryName.' '.($product->mpn ?? '') }}"
         class="ob-product-card group flex h-full flex-col overflow-hidden rounded-xl border border-obrava-linea bg-white">
    <div class="ob-card-visual relative flex aspect-[4/3] items-center justify-center overflow-hidden border-b border-obrava-linea/70 bg-[#edf1f6]">
        <span class="absolute left-4 top-4 z-10 rounded border border-obrava-linea bg-white/95 px-2 py-1 font-mono text-[11px] font-semibold tracking-wide text-obrava-acero">
            {{ $code ?: 'S/C' }}
        </span>

        @if ($imageUrl)
            <img src="{{ $imageUrl }}"
                 alt="{{ $product->name }}"
                 loading="lazy"
                 decoding="async"
                 class="ob-card-icon h-full w-full object-contain p-10">
        @else
            <x-category-icon :slug="$categorySlug"
                             class="ob-card-icon h-20 w-20 text-obrava-azul/70 transition-transform duration-300" />
            <span class="absolute bottom-4 right-4 h-2.5 w-2.5 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-obrava-acero">
            {{ $categoryName }}
        </p>

        <h3 class="mt-2 text-base font-bold leading-snug text-obrava-azul">
            <a href="{{ route('producto.show', $product->slug) }}"
               class="rounded-sm transition-colors hover:text-obrava-azul-800 hover:underline hover:decoration-obrava-amarillo hover:decoration-2 hover:underline-offset-4">
                {{ $product->name }}
            </a>
        </h3>

        <p class="mt-3 text-xs text-obrava-acero">
            Unidad de venta: <span class="font-semibold text-obrava-azul">{{ $unit }}</span>
        </p>

        <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-obrava-acero">
            <x-badge :variant="$availability->badgeVariant()" class="text-[10px]">{{ $availability->label() }}</x-badge>
            @if ($product->lead_time_days)
                <span>Plazo {{ $product->lead_time_days }} días hábiles</span>
            @endif
        </p>

        <div class="mt-auto space-y-2 border-t border-obrava-linea/70 pt-4">
            <div class="flex items-stretch gap-2">
                <div class="inline-flex items-center rounded-md border border-obrava-linea">
                    <button type="button"
                            @click="qty = Math.max(1, qty - 1)"
                            class="inline-flex h-10 w-9 items-center justify-center text-sm font-bold text-obrava-azul transition-colors hover:bg-obrava-superficie"
                            aria-label="Reducir cantidad de {{ $product->name }}">−</button>
                    <span class="w-8 text-center text-sm font-bold text-obrava-azul" x-text="qty">1</span>
                    <button type="button"
                            @click="qty = Math.min(9999, qty + 1)"
                            class="inline-flex h-10 w-9 items-center justify-center text-sm font-bold text-obrava-azul transition-colors hover:bg-obrava-superficie"
                            aria-label="Aumentar cantidad de {{ $product->name }}">+</button>
                </div>

                <button type="button"
                        @click="$dispatch('quote-add', { productId: {{ $product->id }}, quantity: qty })"
                        class="ob-quote-link inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-md bg-obrava-amarillo px-4 py-2.5 text-sm font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600"
                        aria-label="Agregar {{ $product->name }} a la cotización">
                    <span>+ Cotizar</span>
                    <svg class="ob-quote-arrow h-4 w-4 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 12h15m-5-5 5 5-5 5"/>
                    </svg>
                </button>
            </div>

            <div class="flex items-center justify-between gap-2">
                <x-compare-button :product="$product" :compact="true" />
                <a href="{{ route('producto.show', $product->slug) }}"
                   class="inline-flex min-h-10 items-center rounded-md px-2 text-xs font-bold text-obrava-acero underline decoration-obrava-linea underline-offset-4 transition-colors hover:text-obrava-azul hover:decoration-obrava-azul">
                    Ver ficha
                </a>
                <a href="{{ route('bravo.public') }}"
                   class="inline-flex min-h-10 items-center px-1 text-xs font-bold text-obrava-acero hover:text-obrava-azul">
                    Chat BRAVO
                </a>
            </div>
        </div>
    </div>
</article>

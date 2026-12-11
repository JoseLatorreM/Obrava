@props(['product'])

@php
    $settings = app(\App\Settings\SiteSettings::class);
    $showPrice = $settings->public_prices_enabled || (auth()->user()?->canViewPrivatePrices() ?? false);
    $availability = $product->availability ?? \App\Enums\ProductAvailability::OnRequest;
@endphp

<article class="group flex flex-col bg-white border border-obrava-linea rounded-[8px] overflow-hidden hover:border-obrava-azul transition">
    <a href="{{ route('producto.show', $product->slug) }}" class="relative aspect-square bg-obrava-superficie overflow-hidden flex items-center justify-center p-5 border-b border-obrava-linea/60">
        @if ($product->primaryImageUrl())
            <img src="{{ $product->primaryImageUrl() }}"
                 alt="{{ $product->name }}"
                 loading="lazy"
                 decoding="async"
                 class="h-full w-full object-contain group-hover:scale-105 transition duration-300">
        @else
            <div class="flex items-center justify-center text-obrava-acero" role="img" aria-label="Sin imagen disponible">
                <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="" aria-hidden="true" class="h-12 w-12 opacity-45">
            </div>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-4">
        <div class="flex items-center justify-between gap-2 text-xs text-obrava-acero mb-1.5">
            <span class="truncate font-semibold">{{ $product->category?->name ?? 'Catálogo' }}</span>
            <span class="font-mono text-[11px] shrink-0">{{ $product->obrava_sku ?: $product->sku }}</span>
        </div>

        <h3 class="text-sm font-bold text-obrava-azul leading-snug line-clamp-2 mb-3">
            <a href="{{ route('producto.show', $product->slug) }}" class="hover:underline">
                {{ $product->name }}
            </a>
        </h3>

        <div class="mt-auto pt-3 border-t border-obrava-linea/70 space-y-3">
            @if ($showPrice && $product->price > 0)
                <div class="flex items-baseline justify-between gap-2">
                    <div>
                        <p class="text-lg font-extrabold text-obrava-azul">
                            ${{ number_format($product->price, 0, ',', '.') }}
                        </p>
                        <p class="text-[11px] text-obrava-acero">Neto B2B / {{ $product->unit }} · + IVA</p>
                        @if ($product->lead_time_days)
                            <p class="text-[11px] text-obrava-acero">Plazo {{ $product->lead_time_days }} días hábiles</p>
                        @endif
                    </div>
                    <x-badge :variant="$availability->badgeVariant()">{{ $availability->label() }}</x-badge>
                </div>
            @else
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-obrava-acero">Precio B2B empresas verificadas</span>
                    <x-badge :variant="$availability->badgeVariant()" class="text-[10px]">{{ $availability->label() }}</x-badge>
                </div>
                @if ($product->lead_time_days)
                    <p class="text-[11px] text-obrava-acero">Plazo {{ $product->lead_time_days }} días hábiles</p>
                @endif
            @endif

            <div class="flex flex-wrap items-center gap-2">
                @if ($showPrice)
                    <livewire:add-to-cart-button :product-id="$product->id" :compact="true" :key="'card-atc-'.$product->id" />
                @else
                    <a href="{{ route('rfq.public.create', ['producto' => ($product->obrava_sku ?: $product->sku).' - '.$product->name]) }}"
                       class="flex-1 inline-flex items-center justify-center rounded-[8px] bg-obrava-amarillo px-3 py-2 text-xs font-bold text-obrava-azul hover:bg-obrava-amarillo-600 transition">
                        Cotizar
                    </a>
                @endif
                <a href="{{ route('producto.show', $product->slug) }}"
                   class="px-3 py-2 text-xs font-bold text-obrava-azul border border-obrava-linea rounded-[8px] hover:border-obrava-azul transition">
                    Ficha
                </a>
                <x-compare-button :product="$product" :compact="true" />
            </div>
        </div>
    </div>
</article>

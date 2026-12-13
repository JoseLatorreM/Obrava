@props(['product'])

@php
    $settings = app(\App\Settings\SiteSettings::class);
    $showPrice = $settings->public_prices_enabled || (auth()->user()?->canViewPrivatePrices() ?? false);
    $availability = $product->availability ?? \App\Enums\ProductAvailability::OnRequest;
    $imageUrl = $product->primaryImageUrl();
    $sku = $product->obrava_sku ?: $product->sku;
@endphp

<article x-data="{ qty: 1 }" class="group flex h-full flex-col overflow-hidden rounded-xl border border-obrava-linea bg-white transition duration-200 hover:border-obrava-azul hover:shadow-[0_14px_30px_rgba(11,31,59,0.10)] focus-within:border-obrava-azul focus-within:shadow-[0_14px_30px_rgba(11,31,59,0.10)] motion-safe:hover:-translate-y-0.5">
    <a href="{{ route('producto.show', $product->slug) }}"
       class="relative flex aspect-[4/3] items-center justify-center overflow-hidden border-b border-obrava-linea/70 bg-obrava-superficie p-5"
       aria-label="Ver ficha de {{ $product->name }}">
        <x-badge :variant="$availability->badgeVariant()" class="absolute left-3 top-3 z-10 text-[10px] shadow-xs">
            {{ $availability->label() }}
        </x-badge>

        <span class="absolute right-3 top-3 z-10 rounded border border-obrava-linea bg-white/95 px-2 py-1 font-mono text-[10px] font-semibold tracking-wide text-obrava-acero">
            {{ $sku ?: 'S/C' }}
        </span>

        @if ($imageUrl)
            <img src="{{ $imageUrl }}"
                 alt="{{ $product->name }}"
                 loading="lazy"
                 decoding="async"
                 class="h-full w-full object-contain transition-transform duration-300 motion-safe:group-hover:scale-105">
        @else
            <span class="flex flex-col items-center gap-2 text-obrava-acero" role="img" aria-label="Sin imagen disponible">
                <x-category-icon :slug="$product->category?->slug" class="h-14 w-14 text-obrava-acero/60" />
                <span class="text-[10px] font-bold uppercase tracking-wide">Sin imagen</span>
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-4">
        <p class="truncate text-[11px] font-bold uppercase tracking-wide text-obrava-acero">
            {{ $product->category?->name ?? 'Catálogo' }}
        </p>

        <h3 class="mt-1.5 text-sm font-bold leading-snug text-obrava-azul">
            <a href="{{ route('producto.show', $product->slug) }}"
               class="line-clamp-2 rounded-sm transition-colors hover:text-obrava-azul-800 hover:underline hover:decoration-obrava-amarillo hover:decoration-2 hover:underline-offset-4">
                {{ $product->name }}
            </a>
        </h3>

        <p class="mt-1.5 truncate text-[11px] text-obrava-acero">
            @if ($product->brand)
                {{ $product->brand->name }}
            @endif
            @if ($product->brand && $product->mpn)
                ·
            @endif
            @if ($product->mpn)
                MPN {{ $product->mpn }}
            @endif
            @if (! $product->brand && ! $product->mpn)
                Unidad de venta: {{ $product->unit ?: 'unidad' }}
            @endif
        </p>

        <div class="mt-auto space-y-3 border-t border-obrava-linea/70 pt-3">
            @if ($showPrice && $product->price > 0)
                <div class="flex items-end justify-between gap-2">
                    <div>
                        <p class="text-xl font-extrabold leading-none text-obrava-azul">
                            ${{ number_format($product->price, 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-[11px] text-obrava-acero">Neto B2B / {{ $product->unit }} · + IVA</p>
                    </div>

                    @if ($product->lead_time_days)
                        <p class="text-right text-[10px] font-semibold leading-tight text-obrava-acero">
                            Plazo<br>
                            <span class="text-obrava-azul">{{ $product->lead_time_days }} días</span>
                        </p>
                    @endif
                </div>
            @else
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold leading-snug text-obrava-acero">Precio y condiciones para empresas verificadas</span>
                </div>

                @if ($product->lead_time_days)
                    <p class="text-[11px] text-obrava-acero">Plazo {{ $product->lead_time_days }} días hábiles</p>
                @endif
            @endif

            <div class="space-y-2">
                <div class="flex items-stretch gap-2">
                    <div class="inline-flex items-center rounded-lg border border-obrava-linea">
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
                            class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-lg bg-obrava-amarillo px-3 py-2 text-xs font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600"
                            aria-label="Agregar {{ $product->name }} a la cotización">
                        + Cotizar
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('producto.show', $product->slug) }}"
                       class="inline-flex min-h-10 items-center justify-center rounded-lg border border-obrava-linea px-3 py-2 text-xs font-bold text-obrava-azul transition-colors hover:border-obrava-azul hover:bg-obrava-superficie">
                        Ver ficha
                    </a>

                    <a href="{{ route('bravo.public') }}"
                       class="inline-flex min-h-10 items-center px-1 text-xs font-bold text-obrava-acero underline decoration-obrava-linea underline-offset-4 hover:text-obrava-azul hover:decoration-obrava-azul"
                       aria-label="Hablar con BRAVO sobre {{ $product->name }}">
                        Chat BRAVO
                    </a>

                    <x-compare-button :product="$product" :compact="true" />
                </div>
            </div>
        </div>
    </div>
</article>

@props(['product', 'showPrice' => false])

@php
    $sku = $product->obrava_sku ?: $product->sku;
    $availability = $product->availability ?? \App\Enums\ProductAvailability::OnRequest;
    $imageUrl = $product->primaryImageUrl();
@endphp

<tr class="align-middle transition-colors hover:bg-obrava-superficie/70">
    <td class="px-4 py-3 font-mono text-xs text-obrava-acero">{{ $sku ?: 'S/C' }}</td>

    <td class="px-4 py-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('producto.show', $product->slug) }}"
               class="flex h-12 w-12 shrink-0 items-center justify-center rounded border border-obrava-linea bg-obrava-superficie p-1"
               aria-label="Ver ficha de {{ $product->name }}">
                @if ($imageUrl)
                    <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-contain">
                @else
                    <x-category-icon :slug="$product->category?->slug" class="h-6 w-6 text-obrava-acero" />
                @endif
            </a>
            <div class="min-w-0">
                <a href="{{ route('producto.show', $product->slug) }}"
                   class="line-clamp-2 text-sm font-bold text-obrava-azul hover:underline">
                    {{ $product->name }}
                </a>
                <p class="mt-0.5 truncate text-[11px] text-obrava-acero">{{ $product->category?->name ?? 'Catálogo' }}</p>
            </div>
        </div>
    </td>

    <td class="px-4 py-3 text-xs text-obrava-acero">{{ $product->brand?->name ?? '—' }}</td>

    <td class="px-4 py-3">
        <x-badge :variant="$availability->badgeVariant()" class="text-[10px]">{{ $availability->label() }}</x-badge>
    </td>

    <td class="px-4 py-3 text-xs text-obrava-acero">{{ $product->unit ?: 'unidad' }}</td>

    @if ($showPrice)
        <td class="px-4 py-3 text-right">
            @if ($product->price > 0)
                <span class="text-sm font-extrabold text-obrava-azul">${{ number_format($product->price, 0, ',', '.') }}</span>
                <span class="block text-[10px] text-obrava-acero">+ IVA</span>
            @else
                <span class="text-xs text-obrava-acero">—</span>
            @endif
        </td>
    @endif

    <td class="px-4 py-3">
        <div class="flex items-center justify-end gap-2">
            <button type="button"
                    @click="$dispatch('quote-add', { productId: {{ $product->id }}, quantity: 1 })"
                    class="inline-flex min-h-9 items-center justify-center rounded-md bg-obrava-amarillo px-3 py-1.5 text-xs font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600"
                    aria-label="Agregar {{ $product->name }} a la cotización">
                Cotizar
            </button>
            <a href="{{ route('producto.show', $product->slug) }}"
               class="inline-flex min-h-9 items-center text-xs font-bold text-obrava-azul underline decoration-obrava-linea underline-offset-4 hover:decoration-obrava-azul">
                Ficha
            </a>
            <x-compare-button :product="$product" :compact="true" />
        </div>
    </td>
</tr>

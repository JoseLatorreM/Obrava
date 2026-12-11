@props(['product', 'compact' => false])

@php
    $comparator = app(\App\Services\Catalog\ProductComparator::class);
    $inCompare = $comparator->contains($product->id);
    $action = $inCompare ? route('comparador.remove') : route('comparador.add');
    $label = $inCompare ? 'Quitar' : 'Comparar';
@endphp

<form method="POST" action="{{ $action }}" class="inline-flex">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <button type="submit"
            aria-label="{{ $label }} {{ $product->name }}"
            title="{{ $label }} {{ $product->name }}"
            class="inline-flex items-center justify-center gap-1.5 rounded-[8px] border px-3 py-2 text-xs font-bold transition-colors {{ $inCompare
                ? 'border-obrava-azul bg-obrava-azul text-white hover:bg-obrava-azul-800'
                : 'border-obrava-linea bg-white text-obrava-azul hover:border-obrava-azul' }}">
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M7 8h10M7 8l3-3M7 8l3 3M17 16H7m10 0-3-3m3 3-3 3"/>
        </svg>
        @unless ($compact)
            <span>{{ $label }}</span>
        @endunless
    </button>
</form>

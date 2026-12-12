<div class="{{ $compact ? 'flex-1' : 'flex flex-wrap items-center gap-3' }}">
    @if (! $compact)
        <div class="inline-flex items-center rounded-md border border-obrava-linea bg-white">
            <button type="button"
                    wire:click="$set('quantity', {{ max(1, $quantity - 1) }})"
                    class="px-3 py-2.5 text-sm font-bold text-obrava-azul hover:bg-obrava-niebla cursor-pointer"
                    aria-label="Disminuir cantidad">-</button>
            <input type="number"
                   min="1"
                   wire:model.live="quantity"
                   class="w-16 border-x border-obrava-linea py-2 text-center text-sm font-bold text-obrava-azul focus:outline-none">
            <button type="button"
                    wire:click="$set('quantity', {{ $quantity + 1 }})"
                    class="px-3 py-2.5 text-sm font-bold text-obrava-azul hover:bg-obrava-niebla cursor-pointer"
                    aria-label="Aumentar cantidad">+</button>
        </div>
    @endif

    <button type="button"
            wire:click="add"
            wire:loading.attr="disabled"
            class="{{ $compact ? 'w-full px-3 py-2 text-xs' : 'px-6 py-3 text-sm' }} inline-flex items-center justify-center gap-2 rounded-md border font-extrabold transition cursor-pointer {{ $variant === 'outline'
                ? 'border-obrava-azul bg-white text-obrava-azul hover:bg-obrava-superficie'
                : 'border-transparent bg-obrava-amarillo text-obrava-azul hover:bg-obrava-amarillo-600' }}">
        @if ($added)
            <span>Agregado</span>
        @else
            <span>{{ $compact ? 'Agregar' : 'Agregar al carrito' }}</span>
        @endif
    </button>
</div>

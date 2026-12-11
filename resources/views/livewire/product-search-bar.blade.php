<div class="relative w-full" x-data="{ open: true }" @click.outside="open = false">
    <form wire:submit="goToSearch" class="flex items-center rounded-[9px] bg-white text-obrava-azul px-3.5 py-2 gap-2.5">
        <svg class="h-5 w-5 text-obrava-acero shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="10.5" cy="10.5" r="6.5"/>
            <path d="m16 16 5 5"/>
        </svg>
        <input type="search"
               wire:model.live.debounce.500ms="query"
               @focus="open = true"
               placeholder="¿Qué necesitas? Busca por código, marca o especificación"
               aria-label="Buscar productos"
               class="w-full min-w-0 bg-transparent text-sm text-obrava-azul placeholder:text-obrava-acero focus:outline-none">
        <button type="submit"
                class="text-xs font-extrabold text-obrava-azul hover:underline shrink-0 px-2 py-1 cursor-pointer">
            Buscar
        </button>
    </form>

    @if ($results->isNotEmpty())
        <div x-show="open"
             class="absolute left-0 right-0 top-full mt-1.5 z-50 rounded-[8px] border border-obrava-linea bg-white text-obrava-azul shadow-lg divide-y divide-obrava-linea/70 overflow-hidden">
            @foreach ($results as $item)
                <a href="{{ route('producto.show', $item->slug) }}"
                   class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-obrava-superficie transition">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-obrava-azul truncate">{{ $item->name }}</p>
                        <p class="text-xs text-obrava-acero">
                            {{ $item->category?->name ?? 'Catálogo' }}
                            <span class="font-mono">· {{ $item->obrava_sku ?: $item->sku }}</span>
                        </p>
                    </div>
                    @if ($showPrices && $item->price > 0)
                        <span class="text-sm font-extrabold text-obrava-azul shrink-0">
                            ${{ number_format($item->price, 0, ',', '.') }}
                        </span>
                    @else
                        <span class="text-xs font-semibold text-obrava-acero shrink-0">Ver ficha</span>
                    @endif
                </a>
            @endforeach
            <a href="{{ route('catalogo', ['q' => $query]) }}"
               class="block bg-obrava-superficie px-4 py-2 text-center text-xs font-bold text-obrava-azul hover:underline">
                Ver todos los resultados para «{{ $query }}»
            </a>
        </div>
    @endif
</div>

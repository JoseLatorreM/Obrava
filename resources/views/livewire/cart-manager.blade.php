<div>
    @if ($items->isEmpty())
        <div class="rounded-lg border border-obrava-linea bg-obrava-niebla p-12 text-center space-y-4">
            <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="mx-auto h-14 w-14 opacity-50">
            <h2 class="text-xl font-extrabold text-obrava-azul">Tu carrito está vacío</h2>
            <p class="text-sm text-obrava-gris max-w-md mx-auto">
                Explora nuestro catálogo industrial, agrega productos y elige si quieres comprar online o solicitar una cotización formal en PDF.
            </p>
            <div class="pt-2">
                <x-button variant="primary" size="lg" :href="route('catalogo')">Explorar catálogo</x-button>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            {{-- Listado de productos --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="rounded-lg border border-obrava-linea bg-white divide-y divide-obrava-linea">
                    @foreach ($items as $item)
                        @if ($item->product)
                            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-start gap-4 min-w-0">
                                    <a href="{{ route('producto.show', $item->product->slug) }}"
                                       class="h-20 w-20 shrink-0 rounded border border-obrava-linea bg-obrava-niebla flex items-center justify-center p-2">
                                        @if ($item->product->primaryImageUrl())
                                            <img src="{{ $item->product->primaryImageUrl() }}" alt="{{ $item->product->name }}" class="h-full w-full object-contain">
                                        @else
                                            <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="h-8 w-8 opacity-40">
                                        @endif
                                    </a>
                                    <div class="min-w-0">
                                        <a href="{{ route('producto.show', $item->product->slug) }}" class="text-sm font-bold text-obrava-azul hover:underline">
                                            {{ $item->product->name }}
                                        </a>
                                        <p class="text-xs text-obrava-gris mt-0.5">
                                            @if ($item->product?->displaySku()) SKU {{ $item->product->displaySku() }} · @endif
                                            ${{ number_format($item->product->price, 0, ',', '.') }} / {{ $item->product->unit }}
                                        </p>
                                        <button type="button"
                                                wire:click="remove({{ $item->product_id }})"
                                                class="mt-2 text-xs font-semibold text-red-700 hover:underline cursor-pointer">
                                            Quitar
                                        </button>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0">
                                    <div class="inline-flex items-center rounded border border-obrava-linea">
                                        <button type="button" wire:click="decrement({{ $item->product_id }})" class="px-3 py-1.5 text-sm font-bold text-obrava-azul hover:bg-obrava-niebla cursor-pointer">-</button>
                                        <span class="px-3 py-1.5 text-sm font-bold text-obrava-azul">{{ $item->quantity }}</span>
                                        <button type="button" wire:click="increment({{ $item->product_id }})" class="px-3 py-1.5 text-sm font-bold text-obrava-azul hover:bg-obrava-niebla cursor-pointer">+</button>
                                    </div>
                                    <p class="w-28 text-right text-base font-extrabold text-obrava-azul">
                                        ${{ number_format($item->lineTotal(), 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="flex items-center justify-between">
                    <a href="{{ route('catalogo') }}" class="text-sm font-bold text-obrava-azul hover:underline">
                        &larr; Seguir buscando productos
                    </a>
                    <button type="button" wire:click="clear" class="text-xs font-semibold text-obrava-gris hover:text-red-700 underline cursor-pointer">
                        Vaciar carrito
                    </button>
                </div>
            </div>

            {{-- Resumen e híbrido: Pagar o Cotizar --}}
            <aside class="lg:col-span-1">
                <div class="rounded-lg border-2 border-obrava-azul bg-obrava-niebla p-6 space-y-5">
                    <h2 class="text-lg font-extrabold text-obrava-azul">Resumen</h2>

                    <dl class="space-y-2.5 text-sm border-b border-obrava-linea pb-4">
                        <div class="flex justify-between">
                            <dt class="text-obrava-gris">Neto referencial</dt>
                            <dd class="font-semibold text-obrava-grafito">${{ number_format($totals['subtotal'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-obrava-gris">IVA ({{ $totals['tax_rate'] }}%)</dt>
                            <dd class="font-semibold text-obrava-grafito">${{ number_format($totals['tax'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between text-base pt-2 border-t border-obrava-linea">
                            <dt class="font-extrabold text-obrava-azul">Total</dt>
                            <dd class="font-extrabold text-obrava-azul">${{ number_format($totals['total'], 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="space-y-3">
                        <x-button variant="primary" size="lg" :href="route('checkout.index')" class="w-full">
                            Comprar online
                        </x-button>
                        <x-button variant="secondary" size="lg" :href="route('cotizacion.create')" class="w-full">
                            Solicitar cotización (PDF)
                        </x-button>
                    </div>

                    <p class="text-xs text-obrava-gris leading-relaxed">
                        ¿Compras para empresa o volumen de obra? Solicita una cotización formal con RUT y recibe el respaldo en PDF de inmediato.
                    </p>
                </div>
            </aside>
        </div>
    @endif
</div>

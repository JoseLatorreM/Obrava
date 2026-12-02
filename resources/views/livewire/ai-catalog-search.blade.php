@php
    $aiActive = \App\Support\AiStatus::enabled();
@endphp

<div class="mb-6 rounded-lg border border-[#CBD5E1] bg-white p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-sm font-extrabold text-[#0B1F3B]">Buscar en catálogo con lenguaje natural</h2>
                <span class="rounded px-2 py-0.5 font-mono text-[10px] font-bold uppercase {{ $aiActive ? 'bg-[#F4C542] text-[#0B1F3B]' : 'bg-[#F8FAFC] text-[#64748B] border border-[#CBD5E1]' }}">
                    {{ $aiActive ? 'IA' : 'Búsqueda directa' }}
                </span>
            </div>
            <p class="mt-1 text-xs text-[#64748B]">
                Ej. “cascos dieléctricos para faena”, “pernos M12 caja 50”, “guantes anticorte talla L”.
            </p>
        </div>

        @if ($searched)
            <button type="button" wire:click="clear" class="cursor-pointer text-xs font-bold text-[#64748B] underline hover:text-[#0B1F3B]">
                Limpiar búsqueda
            </button>
        @endif
    </div>

    <form wire:submit="search" class="mt-4 flex flex-col gap-2 sm:flex-row">
        <label for="ai_catalog_query" class="sr-only">Buscar en catálogo con lenguaje natural</label>
        <input id="ai_catalog_query"
               type="search"
               wire:model="query"
               maxlength="300"
               placeholder="Describe lo que necesitas con tus palabras…"
               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2.5 text-sm text-[#0B1F3B] placeholder-[#64748B] focus:border-[#0B1F3B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#F4C542]">
        <button type="submit"
                wire:loading.attr="disabled"
                wire:target="search"
                class="cursor-pointer inline-flex shrink-0 items-center justify-center rounded-lg bg-[#F4C542] px-5 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834] disabled:opacity-50">
            <span wire:loading.remove wire:target="search">{{ $aiActive ? 'Buscar con IA →' : 'Buscar →' }}</span>
            <span wire:loading wire:target="search">Buscando…</span>
        </button>
    </form>

    @error('query')
        <p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
    @enderror

    @if ($error)
        <div role="alert" class="mt-3 rounded border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-800">
            {{ $error }}
        </div>
    @endif

    @if ($searched)
        <div class="mt-5 border-t border-[#CBD5E1] pt-4">
            @if ($summary)
                <p class="text-xs font-semibold text-[#64748B]">Interpretación: <span class="text-[#0B1F3B]">{{ $summary }}</span></p>
            @endif

            @if ($products->isEmpty())
                <div class="mt-3 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-5 text-center">
                    <p class="text-sm font-bold text-[#0B1F3B]">Sin coincidencias directas.</p>
                    <p class="mt-1 text-xs text-[#64748B]">Prueba con otra medida o envía el requerimiento para que lo busquemos con proveedores.</p>
                    <a href="{{ route('portal.cotizador') }}" class="mt-3 inline-flex rounded-lg bg-[#0B1F3B] px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">
                        Ir al Cotizador →
                    </a>
                </div>
            @else
                @php
                    $canViewPrices = auth()->user()?->canViewPrivatePrices() ?? false;
                    $membership = auth()->user()?->activeMembership();
                @endphp
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($products as $product)
                        <article class="flex flex-col justify-between rounded-lg border border-[#CBD5E1] bg-white p-5">
                            <div>
                                <div class="flex items-center justify-between gap-2 text-xs text-[#64748B]">
                                    <span class="font-mono font-semibold">{{ $product->obrava_sku ?: $product->sku }}</span>
                                    <span>{{ $product->category?->name ?? 'General' }}</span>
                                </div>

                                <h3 class="mt-2 text-sm font-extrabold text-[#0B1F3B]">
                                    <a href="{{ route('producto.show', $product->slug) }}" class="hover:underline">{{ $product->name }}</a>
                                </h3>

                                @if ($product->brand)
                                    <p class="mt-0.5 text-xs font-medium text-[#64748B]">Marca: {{ $product->brand->name }} · Unidad: {{ $product->unit }}</p>
                                @endif

                                @if ($product->short_description)
                                    <p class="mt-2 text-xs text-[#64748B] line-clamp-2">{{ $product->short_description }}</p>
                                @endif
                            </div>

                            <div class="mt-4 border-t border-[#CBD5E1] pt-4 space-y-3">
                                @if ($canViewPrices && $product->price > 0)
                                    <div>
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#64748B]">Precio neto B2B</span>
                                        <p class="font-mono text-lg font-extrabold text-[#0B1F3B]">
                                            ${{ number_format($product->price, 0, ',', '.') }}
                                            <span class="text-xs font-normal text-[#64748B]">+ IVA / {{ $product->unit }}</span>
                                        </p>
                                    </div>
                                @else
                                    <p class="rounded bg-[#F8FAFC] border border-[#CBD5E1] px-3 py-2 text-xs font-medium text-[#64748B]">
                                        Precio B2B visible tras verificación o permiso de rol.
                                    </p>
                                @endif

                                @if ($membership?->role->canCreateRfq())
                                    <form method="POST" action="{{ route('portal.catalogo.add') }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <label for="ai_qty_{{ $product->id }}" class="sr-only">Cantidad</label>
                                        <input id="ai_qty_{{ $product->id }}"
                                               type="number"
                                               name="quantity"
                                               value="1"
                                               min="1"
                                               max="10000"
                                               class="w-20 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-2.5 py-1.5 font-mono text-sm text-[#0B1F3B] focus:border-[#0B1F3B] focus:outline-none">
                                        <button type="submit"
                                                class="cursor-pointer flex-1 rounded-lg bg-[#F4C542] px-3 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                                            + Agregar a requerimiento
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>

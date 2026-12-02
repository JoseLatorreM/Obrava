@component('layouts.portal', [
    'title' => 'Catálogo B2B',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Catálogo industrial B2B',
    'pageSubheading' => 'Precios netos empresariales sujetos a verificación activa y vigencia de oferta.',
])
    {{-- Solicitud en borrador / Mínimo comercial $50.000 --}}
    @if (! empty($draftLines))
        @php
            $belowMin = $canViewPrices && $draftSubtotalNet < $settings->min_order_amount;
        @endphp
        <div class="mb-6 rounded-lg border border-[#0B1F3B] bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-extrabold text-[#0B1F3B]">Solicitud en preparación ({{ count($draftLines) }} {{ count($draftLines) === 1 ? 'ítem' : 'ítems' }})</h2>
                        @if ($belowMin)
                            <span class="rounded bg-amber-100 border border-amber-300 px-2 py-0.5 text-[11px] font-bold text-amber-900">
                                Bajo mínimo comercial (${{ number_format($settings->min_order_amount, 0, ',', '.') }} neto)
                            </span>
                        @elseif ($canViewPrices && $draftSubtotalNet > $settings->free_shipping_threshold && strtoupper((string) $company->region) === strtoupper($settings->launch_region))
                            <span class="rounded bg-emerald-100 border border-emerald-300 px-2 py-0.5 text-[11px] font-bold text-emerald-900">
                                Candidato a despacho estándar gratis en {{ $settings->launch_region }}
                            </span>
                        @endif
                    </div>
                    @if ($canViewPrices)
                        <p class="mt-1 text-xs text-[#64748B]">
                            Subtotal neto referencial: <strong class="font-mono text-[#0B1F3B]">${{ number_format($draftSubtotalNet, 0, ',', '.') }}</strong> + IVA
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    <form method="POST" action="{{ route('portal.catalogo.clear') }}">
                        @csrf
                        <button type="submit" class="cursor-pointer rounded-lg border border-[#CBD5E1] px-3 py-2 text-xs font-bold text-[#64748B] hover:text-[#0B1F3B]">
                            Vaciar
                        </button>
                    </form>
                    <a href="{{ route('portal.cotizador') }}"
                       class="inline-flex items-center rounded-lg bg-[#F4C542] px-4 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                        Continuar en Cotizador →
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Búsqueda asistida por IA sobre el catálogo real --}}
    @livewire('ai-catalog-search')

    {{-- Filtros --}}
    <form method="GET" action="{{ route('portal.catalogo') }}" class="mb-6 grid grid-cols-1 gap-3 rounded-lg border border-[#CBD5E1] bg-white p-4 sm:grid-cols-4">
        <div class="sm:col-span-2">
            <label for="cat_q" class="block text-xs font-bold text-[#0B1F3B] mb-1">Buscar producto, SKU o MPN</label>
            <input id="cat_q"
                   type="search"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Ej. Casco dieléctrico, EPP-001..."
                   class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
        </div>
        <div>
            <label for="cat_slug" class="block text-xs font-bold text-[#0B1F3B] mb-1">Categoría</label>
            <select id="cat_slug"
                    name="categoria"
                    class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                <option value="">Todas las familias</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->slug }}" @selected(request('categoria') === $cat->slug)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="cursor-pointer flex-1 rounded-lg bg-[#0B1F3B] px-4 py-2 text-sm font-bold text-white hover:bg-slate-800">
                Filtrar
            </button>
            @if (request()->filled('q') || request()->filled('categoria'))
                <a href="{{ route('portal.catalogo') }}" class="rounded-lg border border-[#CBD5E1] px-3 py-2 text-sm font-semibold text-[#64748B] hover:text-[#0B1F3B]">
                    Limpiar
                </a>
            @endif
        </div>
    </form>

    {{-- Grilla de productos maestros --}}
    @if ($products->isEmpty())
        <div class="rounded-lg border border-[#CBD5E1] bg-white p-10 text-center space-y-3">
            <p class="text-base font-extrabold text-[#0B1F3B]">¿No lo encuentras en el catálogo?</p>
            <p class="text-sm text-[#64748B]">En OBRAVA buscamos y cotizamos insumos fuera de catálogo con nuestra red de proveedores industriales.</p>
            <a href="{{ route('portal.cotizador') }}" class="inline-flex items-center rounded-lg bg-[#F4C542] px-5 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                Solicitar búsqueda por requerimiento →
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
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
                                {{ $company->isVerifiedActive() ? 'Precio sujeto a cotización vigente o permiso de rol.' : 'Precio B2B visible tras verificación empresarial.' }}
                            </p>
                        @endif

                        @if ($membership->role->canCreateRfq())
                            <form method="POST" action="{{ route('portal.catalogo.add') }}" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <label for="qty_{{ $product->id }}" class="sr-only">Cantidad</label>
                                <input id="qty_{{ $product->id }}"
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

        <div class="mt-6">
            {{ $products->links() }}
        </div>
    @endif
@endcomponent

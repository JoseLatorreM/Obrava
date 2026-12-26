@extends('layouts.app', ['seo' => $seo])

@php
    $settings = app(\App\Settings\SiteSettings::class);
    $showPrice = $settings->public_prices_enabled || (auth()->user()?->canViewPrivatePrices() ?? false);
    $availability = $product->availability ?? \App\Enums\ProductAvailability::OnRequest;
    $leadTime = $product->lead_time_days;
    $pack = max(1, (int) $product->pack_factor);
    $specifications = $sheet['specifications'] ?? [];
    $documents = $sheet['documents'] ?? [];
    $productCode = trim((string) ($product->obrava_sku ?: $product->sku));
    $quoteProduct = trim($productCode.' - '.$product->name);
@endphp

@php
    $productDescription = $product->displayDescription();
@endphp
@section('content')
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">
        <nav aria-label="Ruta de navegación" class="text-xs text-obrava-acero mb-6 flex flex-wrap items-center gap-2">
            <a href="{{ route('inicio') }}" class="hover:text-obrava-azul">Inicio</a>
            <span>/</span>
            <a href="{{ route('catalogo') }}" class="hover:text-obrava-azul">Catálogo</a>
            @if ($product->category)
                <span>/</span>
                <a href="{{ route('categoria.show', $product->category->slug) }}" class="hover:text-obrava-azul">{{ $product->category->name }}</a>
            @endif
            <span>/</span>
            <span class="font-semibold text-obrava-azul">{{ $product->name }}</span>
        </nav>

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <div class="aspect-square rounded-[8px] border border-obrava-linea bg-white flex items-center justify-center p-8">
                    @if ($product->primaryImageUrl())
                        <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->name }}" fetchpriority="high" decoding="async" class="max-h-full max-w-full object-contain">
                    @else
                        <div class="flex items-center justify-center" role="img" aria-label="Sin imagen disponible">
                            <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="" aria-hidden="true" class="h-20 w-20 opacity-45">
                        </div>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-6 space-y-6">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if ($product->category)
                            <x-badge variant="azul">{{ $product->category->name }}</x-badge>
                        @endif
                        @if ($product->brand)
                            <x-badge variant="neutral">{{ $product->brand->name }}</x-badge>
                        @endif
                        @if ($product->mpn)
                            <span class="font-mono text-obrava-acero">MPN {{ $product->mpn }}</span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-obrava-azul leading-tight">
                        {{ $product->name }}
                    </h1>

                    @if ($product->short_description)
                        <p class="text-sm text-obrava-acero leading-relaxed">{{ $product->short_description }}</p>
                    @endif
                </div>

                <div class="rounded-[8px] border border-obrava-linea bg-white p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-badge :variant="$availability->badgeVariant()">{{ $availability->label() }}</x-badge>
                        @if ($leadTime)
                            <span class="text-xs text-obrava-acero">Plazo estimado: {{ $leadTime }} días hábiles</span>
                        @endif
                    </div>

                    @if ($showPrice && $product->price > 0)
                        <div>
                            <p class="text-3xl font-extrabold text-obrava-azul">
                                ${{ number_format($product->price, 0, ',', '.') }}
                            </p>
                            <p class="text-xs text-obrava-acero mt-0.5">Precio neto B2B por {{ $product->unit }} · + IVA ({{ $settings->tax_rate }}%)</p>
                        </div>
                    @else
                        <p class="text-sm font-bold text-obrava-azul">
                            Precios privados para empresas registradas y verificadas.
                        </p>
                    @endif

                    <dl class="grid grid-cols-2 gap-3 border-t border-obrava-linea pt-3 text-xs">
                        <div>
                            <dt class="text-obrava-acero">Unidad de venta</dt>
                            <dd class="font-semibold text-obrava-azul">{{ $product->unit }}</dd>
                        </div>
                        <div>
                            <dt class="text-obrava-acero">Contenido por empaque</dt>
                            <dd class="font-semibold text-obrava-azul">{{ $pack }} {{ $pack === 1 ? 'unidad' : 'unidades' }}</dd>
                        </div>
                    </dl>

                    <div class="space-y-3">
                        <form method="GET" action="{{ route('bravo.send') }}" class="flex flex-wrap items-end gap-3">
                            <input type="hidden" name="producto" value="{{ $product->slug }}">

                            <div>
                                <label for="product_quantity" class="block text-xs font-bold text-obrava-azul">Cantidad</label>
                                <div class="mt-1 flex items-stretch">
                                    <input id="product_quantity"
                                           type="number"
                                           name="cantidad"
                                           data-quantity-source
                                           min="1"
                                           max="9999"
                                           step="1"
                                           value="1"
                                           inputmode="numeric"
                                           class="h-12 w-24 rounded-l-md border border-r-0 border-obrava-linea bg-white px-3 text-center font-mono text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                                    <span class="inline-flex h-12 items-center rounded-r-md border border-obrava-linea bg-obrava-superficie px-3 text-xs font-semibold text-obrava-acero">
                                        {{ $product->unit }}
                                    </span>
                                </div>
                            </div>

                            <x-button type="submit" variant="primary" size="lg">Cotizar con BRAVO</x-button>
                        </form>

                        <div class="flex flex-wrap items-center gap-3">
                            <x-compare-button :product="$product" />

                            <button type="button"
                                    x-data
                                    @click="$dispatch('quote-add', { productId: {{ $product->id }}, quantity: 1 })"
                                    class="inline-flex min-h-10 items-center rounded-md border border-obrava-azul px-3 py-2 text-xs font-bold text-obrava-azul hover:bg-obrava-superficie">
                                + Agregar a cotización
                            </button>

                            <a href="{{ route('bravo.public') }}"
                               class="inline-flex min-h-10 items-center text-xs font-bold text-obrava-acero underline decoration-obrava-linea underline-offset-4 hover:text-obrava-azul hover:decoration-obrava-azul">
                                Hablar con BRAVO
                            </a>

                            @if ($showPrice && $product->price > 0)
                                @if (auth()->user()?->activeMembership())
                                    <form id="portal-add-form" method="POST" action="{{ route('portal.catalogo.add') }}">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <input type="hidden" name="quantity" value="1" data-quantity-target>
                                        <x-button type="submit" variant="outline" size="lg">+ Agregar a requerimiento B2B</x-button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>

                    @guest
                        <p class="text-xs leading-relaxed text-obrava-acero">
                            @if (config('obrava.preview.company_registration_enabled', false))
                                ¿Empresa recurrente?
                                <a href="{{ route('empresa.registro') }}" class="font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4">Crea tu cuenta B2B</a>.
                            @else
                                ¿Empresa recurrente?
                                <a href="{{ route('contacto') }}" class="font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4">Solicita acceso empresa</a>.
                            @endif
                        </p>
                    @endguest
                </div>
            </div>
        </div>

        @if ($productDescription)
            <section class="mt-10 border-t border-obrava-linea pt-6">
                <h2 class="text-base font-extrabold text-obrava-azul mb-2">Descripción</h2>
                <p class="text-sm text-obrava-azul/90 leading-relaxed whitespace-pre-line">{{ $productDescription }}</p>
            </section>
        @endif

        @if ($specifications !== [])
            <section class="mt-10 border-t border-obrava-linea pt-6">
                <h2 class="text-base font-extrabold text-obrava-azul mb-3">Especificaciones técnicas</h2>
                <dl class="divide-y divide-obrava-linea rounded-[8px] border border-obrava-linea bg-white overflow-hidden text-sm">
                    @foreach ($specifications as $specification)
                        <div class="grid grid-cols-2 px-4 py-2.5 odd:bg-obrava-superficie">
                            <dt class="font-semibold text-obrava-acero">{{ $specification['name'] }}</dt>
                            <dd class="font-medium text-obrava-azul">{{ $specification['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($documents !== [])
            <section class="mt-10 border-t border-obrava-linea pt-6">
                <h2 class="text-base font-extrabold text-obrava-azul mb-3">Documentos y fichas técnicas</h2>
                <ul class="divide-y divide-obrava-linea rounded-[8px] border border-obrava-linea bg-white overflow-hidden">
                    @foreach ($documents as $document)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                            <span class="text-sm font-semibold text-obrava-azul">{{ $document['label'] }}</span>
                            <a href="{{ $document['url'] }}" target="_blank" rel="noopener" download
                               class="text-xs font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-2 hover:text-obrava-azul-800">
                                Abrir documento
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($guides !== [])
            <section class="mt-10 border-t border-obrava-linea pt-6">
                <h2 class="text-base font-extrabold text-obrava-azul mb-3">Guías para elegir mejor</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($guides as $guide)
                        <a href="{{ route('guias.show', $guide['id']) }}" class="rounded-[8px] border border-obrava-linea bg-white p-4 transition hover:border-obrava-azul">
                            <p class="text-xs font-bold uppercase tracking-wide text-obrava-acero">{{ $guide['short'] }}</p>
                            <p class="mt-1 text-sm font-extrabold text-obrava-azul">{{ $guide['title'] }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-obrava-acero">{{ $guide['summary'] }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($product->hasShippingDimensions())
            <section class="mt-10 border-t border-obrava-linea pt-6">
                <div class="rounded-[8px] border border-obrava-linea bg-obrava-superficie p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-obrava-azul">Ficha logística y despacho</h2>
                        @if ($product->origin_commune)
                            <span class="text-xs text-obrava-acero">Origen bodega: <strong class="text-obrava-azul">{{ $product->origin_commune }}{{ $product->origin_region ? ', '.$product->origin_region : '' }}</strong></span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs sm:grid-cols-3">
                        <div class="rounded bg-white border border-obrava-linea px-3 py-2">
                            <span class="block text-[11px] text-obrava-acero">Dimensiones bulto</span>
                            <strong class="font-mono text-obrava-azul">{{ $product->length_cm }} × {{ $product->width_cm }} × {{ $product->height_cm }} cm</strong>
                        </div>
                        <div class="rounded bg-white border border-obrava-linea px-3 py-2">
                            <span class="block text-[11px] text-obrava-acero">Peso bruto</span>
                            <strong class="font-mono text-obrava-azul">{{ $product->weight_kg }} kg</strong>
                        </div>
                        <div class="rounded bg-white border border-obrava-linea px-3 py-2">
                            <span class="block text-[11px] text-obrava-acero">Peso tarifable courier</span>
                            <strong class="font-mono text-obrava-azul">{{ $product->billableWeightKg() }} kg</strong>
                        </div>
                    </div>

                    @if ($product->is_fragile || $product->is_hazardous || ! $product->is_stackable || $product->requires_pallet_or_crane)
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @if ($product->is_fragile)
                                <span class="rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-900">Manipulación frágil</span>
                            @endif
                            @if ($product->is_hazardous)
                                <span class="rounded border border-red-300 bg-red-50 px-2 py-0.5 text-[11px] font-bold text-red-900">Carga peligrosa (IMO)</span>
                            @endif
                            @if (! $product->is_stackable)
                                <span class="rounded border border-obrava-linea bg-white px-2 py-0.5 text-[11px] font-semibold text-obrava-azul">No apilable</span>
                            @endif
                            @if ($product->requires_pallet_or_crane)
                                <span class="rounded border border-indigo-300 bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-900">Requiere pallet / grúa</span>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if ($related->isNotEmpty())
            <section class="mt-14 border-t border-obrava-linea pt-10">
                <h2 class="text-xl font-extrabold text-obrava-azul mb-5">Productos relacionados</h2>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif

        <p class="mt-10 border-t border-obrava-linea pt-6 text-xs text-obrava-acero">
            El stock informado no constituye reserva automática; disponibilidad, plazos y despacho se revalidan antes de comprometer.
        </p>
    </div>
@endsection

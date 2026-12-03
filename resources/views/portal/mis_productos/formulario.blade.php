@component('layouts.portal', [
    'title' => $offer ? 'Editar producto '.$offer->external_sku : 'Nuevo producto',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => $offer ? 'Editar producto '.$offer->external_sku : 'Cargar producto individual',
    'pageSubheading' => 'Completa los datos técnicos, comerciales y las dimensiones exactas del bulto para despacho.',
])
    <div x-data="{
            weight: {{ (float) old('weight_kg', $offer?->weight_kg ?? 1) }},
            length: {{ (float) old('length_cm', $offer?->length_cm ?? 30) }},
            width: {{ (float) old('width_cm', $offer?->width_cm ?? 20) }},
            height: {{ (float) old('height_cm', $offer?->height_cm ?? 15) }},
            get volumetric() {
                if (!this.length || !this.width || !this.height) return 0;
                return Math.round(((this.length * this.width * this.height) / 4000) * 1000) / 1000;
            },
            get billable() {
                return Math.max(Number(this.weight || 0), this.volumetric);
            }
         }"
         class="max-w-4xl">
        <form method="POST"
              action="{{ $offer ? route('portal.mis-productos.update', $offer) : route('portal.mis-productos.store') }}"
              enctype="multipart/form-data"
              class="space-y-6">
            @csrf
            @if ($offer)
                @method('PUT')
            @endif

            {{-- 1. Identificación técnica --}}
            <section class="rounded-lg border border-[#CBD5E1] bg-white p-6 space-y-4">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B] border-b border-[#CBD5E1] pb-2">
                    1. Identificación del producto
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">SKU Empresa *</label>
                        <input type="text" name="external_sku" value="{{ old('external_sku', $offer?->external_sku) }}" @disabled($offer !== null) required placeholder="Ej. FER-001"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm disabled:opacity-60">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Nombre técnico del producto *</label>
                        <input type="text" name="name" value="{{ old('name', $offer?->external_name) }}" required placeholder="Ej. Esmeril angular industrial 7 pulgadas 2200W"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Categoría *</label>
                        <select name="category" required class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">
                            @php $selectedCat = old('category', $offer?->category_name ?? $offer?->product?->category?->name); @endphp
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->name }}" @selected($selectedCat === $cat->name)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Marca *</label>
                        <input type="text" name="brand" value="{{ old('brand', $offer?->brand_name) }}" required placeholder="Ej. Makita, 3M, Propia"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Modelo / MPN (opcional)</label>
                        <input type="text" name="mpn" value="{{ old('mpn', $offer?->mpn) }}" placeholder="Código fabricante"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">GTIN / EAN (opcional)</label>
                        <input type="text" name="gtin" value="{{ old('gtin', $offer?->gtin) }}" placeholder="Código de barras"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Norma / Certificación (opcional)</label>
                        <input type="text" name="norm_standard" value="{{ old('norm_standard', $offer?->norm_standard) }}" placeholder="Ej. NCh 461 / SEC"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">
                    </div>

                    <div class="sm:col-span-3">
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Descripción técnica breve</label>
                        <textarea name="short_description" rows="2" placeholder="Características principales, materialidad y uso industrial."
                                  class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">{{ old('short_description', $offer?->short_description) }}</textarea>
                    </div>
                </div>
            </section>

            {{-- 2. Condiciones comerciales --}}
            <section class="rounded-lg border border-[#CBD5E1] bg-white p-6 space-y-4">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B] border-b border-[#CBD5E1] pb-2">
                    2. Costo neto, unidad y disponibilidad
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Tu costo neto venta a OBRAVA (CLP sin IVA) *</label>
                        <input type="number" name="net_cost" min="1" required value="{{ old('net_cost', $offer?->net_cost) }}"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                        <p class="mt-1 text-[11px] text-[#64748B]">Privado en servidor. OBRAVA calcula el precio de venta B2B.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Unidad de venta *</label>
                        <select name="unit" required class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">
                            @foreach ($units as $u)
                                <option value="{{ $u }}" @selected(old('unit', $offer?->unit ?? 'unidad') === $u)>{{ ucfirst($u) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Unidades por empaque (factor)</label>
                        <input type="number" name="pack_factor" min="1" value="{{ old('pack_factor', $offer?->pack_factor ?? 1) }}"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Stock disponible *</label>
                        <input type="number" name="stock_qty" min="0" required value="{{ old('stock_qty', $offer?->stock_qty ?? 0) }}"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Pedido mínimo (MOQ)</label>
                        <input type="number" name="moq" min="1" value="{{ old('moq', $offer?->moq ?? 1) }}"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Días hábiles de preparación *</label>
                        <input type="number" name="lead_time_days" min="0" max="120" required value="{{ old('lead_time_days', $offer?->lead_time_days ?? 1) }}"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>
                </div>
            </section>

            {{-- 3. Ficha logística y despacho obligatoria --}}
            <section class="rounded-lg border border-[#0B1F3B] bg-white p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#CBD5E1] pb-2">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">
                        3. Dimensiones del paquete y condiciones de despacho (obligatorio)
                    </h2>
                    <span class="rounded bg-[#0B1F3B] px-2.5 py-1 font-mono text-xs font-bold text-[#F4C542]">
                        Volumétrico: <span x-text="volumetric"></span> kg · Tarifable: <span x-text="billable"></span> kg
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Peso bruto bulto (kg) *</label>
                        <input type="number" step="0.01" min="0.01" name="weight_kg" x-model="weight" required
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Largo (cm) *</label>
                        <input type="number" step="0.1" min="0.1" name="length_cm" x-model="length" required
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Ancho (cm) *</label>
                        <input type="number" step="0.1" min="0.1" name="width_cm" x-model="width" required
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Alto (cm) *</label>
                        <input type="number" step="0.1" min="0.1" name="height_cm" x-model="height" required
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-4 sm:grid-cols-2">
                    <label class="flex items-start gap-2.5 text-xs text-[#0B1F3B] cursor-pointer">
                        <input type="checkbox" name="is_fragile" value="1" @checked(old('is_fragile', $offer?->is_fragile ?? false)) class="mt-0.5 rounded border-[#CBD5E1]">
                        <span><strong>Producto frágil:</strong> requiere cuidado especial contra golpes o vibración.</span>
                    </label>

                    <label class="flex items-start gap-2.5 text-xs text-[#0B1F3B] cursor-pointer">
                        <input type="checkbox" name="is_hazardous" value="1" @checked(old('is_hazardous', $offer?->is_hazardous ?? false)) class="mt-0.5 rounded border-[#CBD5E1]">
                        <span><strong>Carga peligrosa (IMO):</strong> químicos, inflamables, solventes, aerosoles o baterías litio.</span>
                    </label>

                    <label class="flex items-start gap-2.5 text-xs text-[#0B1F3B] cursor-pointer">
                        <input type="checkbox" name="is_stackable" value="1" @checked(old('is_stackable', $offer?->is_stackable ?? true)) class="mt-0.5 rounded border-[#CBD5E1]">
                        <span><strong>Bulto apilable:</strong> permite apilar carga encima durante consolidación.</span>
                    </label>

                    <label class="flex items-start gap-2.5 text-xs text-[#0B1F3B] cursor-pointer">
                        <input type="checkbox" name="requires_pallet_or_crane" value="1" @checked(old('requires_pallet_or_crane', $offer?->requires_pallet_or_crane ?? false)) class="mt-0.5 rounded border-[#CBD5E1]">
                        <span><strong>Requiere pallet / grúa horquilla:</strong> carga pesada o sobredimensionada.</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Región bodega retiro *</label>
                        <input type="text" name="origin_region" required value="{{ old('origin_region', $offer?->origin_region ?? $company->region ?: 'RM') }}"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Comuna bodega retiro *</label>
                        <input type="text" name="origin_commune" required value="{{ old('origin_commune', $offer?->origin_commune ?? $company->commune) }}" placeholder="Ej. Quilicura"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1F3B] mb-1">Dirección bodega (privada OBRAVA)</label>
                        <input type="text" name="origin_address" value="{{ old('origin_address', $offer?->origin_address ?? $company->dispatch_address) }}" placeholder="Calle y número"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm">
                    </div>
                </div>

                    @if ($offer)
                    <div class="border-t border-[#CBD5E1] pt-3">
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-[#0B1F3B] cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $offer->is_active)) class="rounded border-[#CBD5E1]">
                            <span>Oferta activa disponible para venta</span>
                        </label>
                    </div>
                @endif

                <div class="border-t border-[#CBD5E1] pt-4 space-y-2">
                    <label class="block text-xs font-bold text-[#0B1F3B]">Imagen referencial del producto (opcional, máx. 5 MB)</label>
                    @if ($offer?->product?->primaryImageUrl())
                        <div class="flex items-center gap-3 pb-1">
                            <img src="{{ $offer->product->primaryImageUrl() }}" alt="{{ $offer->external_name }}" class="h-14 w-14 rounded border border-[#CBD5E1] object-cover">
                            <span class="text-xs text-[#64748B]">Imagen actual cargada. Sube otra para reemplazarla.</span>
                        </div>
                    @endif
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                           class="block w-full text-xs text-[#64748B] file:mr-3 file:rounded-lg file:border-0 file:bg-[#0B1F3B] file:px-3 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-[#132F57]">
                </div>
            </section>

            <div class="flex items-center justify-between gap-4">
                <a href="{{ route('portal.mis-productos.index') }}" class="rounded-lg border border-[#CBD5E1] bg-white px-4 py-2.5 text-xs font-bold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                    Cancelar
                </a>
                <button type="submit"
                        class="cursor-pointer rounded-lg bg-[#F4C542] px-6 py-3 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                    {{ $offer ? 'Guardar cambios del producto →' : 'Guardar y publicar producto →' }}
                </button>
            </div>
        </form>
    </div>
@endcomponent

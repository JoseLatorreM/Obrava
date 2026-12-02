@component('layouts.portal', [
    'title' => 'Mis productos',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Mis productos para venta en OBRAVA.CL',
    'pageSubheading' => 'Carga masiva en formato oficial Excel/CSV o publicación individual con ficha logística de despacho.',
])
    @php
        $canManageCatalog = $membership->role->canManageCatalog();
    @endphp

    {{-- KPIs del catálogo empresa --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-[#CBD5E1] bg-white p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Productos cargados</p>
            <p class="mt-2 font-mono text-2xl font-bold text-[#0B1F3B]">{{ $stats['total'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Código proveedor: <span class="font-mono font-semibold text-[#0B1F3B]">{{ $supplier->code }}</span></p>
        </div>

        <div class="rounded-lg border border-[#CBD5E1] bg-white p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Publicados en catálogo</p>
            <p class="mt-2 font-mono text-2xl font-bold text-emerald-700">{{ $stats['published'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Precio B2B calculado según margen OBRAVA</p>
        </div>

        <div class="rounded-lg border border-[#CBD5E1] bg-white p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#64748B]">En revisión comercial / técnica</p>
            <p class="mt-2 font-mono text-2xl font-bold text-amber-700">{{ $stats['review'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Homologación de unidad o verificación de RUT</p>
        </div>
    </div>

    {{-- Panel de Carga Masiva (.xlsx / .csv) + Carga Individual --}}
    @if ($canManageCatalog)
        <section class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-lg border border-[#CBD5E1] bg-white p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex rounded bg-[#0B1F3B] px-2 py-0.5 font-mono text-[10px] font-bold text-[#F4C542]">FORMATO OFICIAL OBRAVA</span>
                        <h2 class="mt-1.5 text-base font-extrabold text-[#0B1F3B]">Carga masiva de catálogo (Excel .xlsx o .csv)</h2>
                        <p class="mt-1 text-xs text-[#64748B]">
                            1° Descarga nuestra plantilla oficial con las columnas comerciales y de despacho · 2° Completa tus productos · 3° Súbela para previsualizar fila por fila antes de publicar.
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('portal.mis-productos.template.xlsx') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg border border-[#0B1F3B] bg-[#F8FAFC] px-3.5 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-slate-100">
                            ↓ Plantilla Excel (.xlsx)
                        </a>
                        <a href="{{ route('portal.mis-productos.template.csv') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg border border-[#CBD5E1] bg-white px-3.5 py-2 text-xs font-bold text-[#64748B] hover:text-[#0B1F3B]">
                            ↓ Plantilla CSV (.csv)
                        </a>
                    </div>
                </div>

                <form method="POST" action="{{ route('portal.mis-productos.upload') }}" enctype="multipart/form-data" class="rounded-lg border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-4 space-y-3">
                    @csrf
                    <div>
                        <label for="catalog_file" class="block text-xs font-bold text-[#0B1F3B] mb-1.5">
                            Seleccionar planilla completada (.xlsx o .csv · hasta 1.000 productos por archivo)
                        </label>
                        <input id="catalog_file"
                               type="file"
                               name="catalog_file"
                               required
                               accept=".xlsx,.csv"
                               class="w-full text-xs text-[#64748B] file:mr-3 file:rounded-md file:border-0 file:bg-[#0B1F3B] file:px-3.5 file:py-2 file:text-xs file:font-bold file:text-white">
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <p class="text-[11px] text-[#64748B]">
                            Incluye peso (kg), largo×ancho×alto (cm), frágil, carga peligrosa, apilable, pallet/grúa y comuna de retiro.
                        </p>
                        <button type="submit"
                                class="cursor-pointer inline-flex items-center rounded-lg bg-[#F4C542] px-5 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                            Analizar y previsualizar planilla →
                        </button>
                    </div>
                </form>
            </div>

            <div class="rounded-lg border border-[#0B1F3B] bg-[#0B1F3B] p-6 text-white flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <span class="inline-flex rounded bg-[#F4C542] px-2 py-0.5 text-[10px] font-extrabold uppercase text-[#0B1F3B]">Carga puntual</span>
                    <h2 class="text-base font-extrabold">¿Quieres subir o ajustar un producto individual?</h2>
                    <p class="text-xs text-slate-200 leading-relaxed">
                        Usa el formulario asistido con cálculo automático de <strong>peso volumétrico y tarifable</strong> para publicar un ítem rápido sin abrir Excel.
                    </p>
                </div>

                <a href="{{ route('portal.mis-productos.create') }}"
                   class="inline-flex items-center justify-center rounded-lg bg-[#F4C542] px-4 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                    + Cargar producto individual
                </a>
            </div>
        </section>
    @endif

    {{-- Listado de productos cargados por la empresa --}}
    <section class="mt-6 rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#CBD5E1] px-5 py-4">
            <div>
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Catálogo cargado por {{ $company->business_name }}</h2>
                <p class="text-xs text-[#64748B]">Tus costos netos son confidenciales y nunca se muestran a otros clientes.</p>
            </div>

            <form method="GET" action="{{ route('portal.mis-productos.index') }}" class="flex items-center gap-2">
                <input type="search"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Buscar SKU o nombre..."
                       class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-1.5 text-xs text-[#0B1F3B] focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                <button type="submit" class="cursor-pointer rounded-lg bg-[#0B1F3B] px-3 py-1.5 text-xs font-bold text-white">Buscar</button>
            </form>
        </div>

        @if ($offers->isEmpty())
            <div class="p-10 text-center space-y-2">
                <p class="text-sm font-bold text-[#0B1F3B]">Tu empresa aún no ha cargado productos para la venta.</p>
                <p class="text-xs text-[#64748B]">Descarga arriba la plantilla oficial Excel (.xlsx) o agrega tu primer producto individual.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3">SKU Empresa / OBRAVA</th>
                            <th class="px-4 py-3">Producto</th>
                            <th class="px-4 py-3 text-right">Tu costo neto</th>
                            <th class="px-4 py-3 text-right">Stock</th>
                            <th class="px-4 py-3">Ficha despacho</th>
                            <th class="px-4 py-3">Estado</th>
                            @if ($canManageCatalog)
                                <th class="px-4 py-3 text-right">Acción</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#CBD5E1]">
                        @foreach ($offers as $offer)
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-4 py-3 font-mono text-xs">
                                    <p class="font-bold text-[#0B1F3B]">{{ $offer->external_sku }}</p>
                                    <p class="text-[#64748B]">{{ $offer->product?->obrava_sku ?? 'Pendiente SKU' }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-[#0B1F3B]">{{ $offer->external_name }}</p>
                                    <p class="text-xs text-[#64748B]">{{ $offer->brand_name ?: '—' }} · {{ $offer->unit }} · Prep. {{ $offer->lead_time_days ?? 1 }}d</p>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#0B1F3B]">
                                    ${{ number_format($offer->net_cost, 0, ',', '.') }}
                                    @if ($offer->product && $offer->product->price > 0)
                                        <p class="font-normal text-[11px] text-[#64748B]">Venta B2B: ${{ number_format($offer->product->price, 0, ',', '.') }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#0B1F3B]">
                                    {{ $offer->stock_qty ?? 0 }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($offer->weight_kg)
                                        <p class="font-mono text-[#0B1F3B]">
                                            {{ $offer->weight_kg }} kg · {{ $offer->length_cm }}×{{ $offer->width_cm }}×{{ $offer->height_cm }} cm
                                        </p>
                                        <p class="text-[11px] text-[#64748B]">
                                            Tarifable: <strong class="font-mono text-[#0B1F3B]">{{ $offer->billableWeightKg() }} kg</strong> · Retiro: {{ $offer->origin_commune ?: '—' }}
                                        </p>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @if ($offer->is_fragile)
                                                <span class="rounded bg-amber-50 border border-amber-300 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">Frágil</span>
                                            @endif
                                            @if ($offer->is_hazardous)
                                                <span class="rounded bg-red-50 border border-red-300 px-1.5 py-0.5 text-[10px] font-bold text-red-900">Peligrosa</span>
                                            @endif
                                            @if (! $offer->is_stackable)
                                                <span class="rounded bg-slate-100 border border-[#CBD5E1] px-1.5 py-0.5 text-[10px] font-semibold text-[#0B1F3B]">No apilable</span>
                                            @endif
                                            @if ($offer->requires_pallet_or_crane)
                                                <span class="rounded bg-indigo-50 border border-indigo-300 px-1.5 py-0.5 text-[10px] font-bold text-indigo-900">Pallet/Grúa</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-amber-700 font-semibold">Completar dimensiones</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if (! $offer->is_active)
                                        <span class="inline-flex rounded border border-[#CBD5E1] bg-slate-100 px-2 py-0.5 font-bold text-[#64748B]">Pausado</span>
                                    @elseif ($offer->needs_review)
                                        <span class="inline-flex rounded border border-amber-300 bg-amber-50 px-2 py-0.5 font-bold text-amber-900">En revisión</span>
                                        @if ($offer->review_reason)
                                            <p class="mt-1 text-[11px] text-[#64748B] max-w-48">{{ $offer->review_reason }}</p>
                                        @endif
                                    @else
                                        <span class="inline-flex rounded border border-emerald-300 bg-emerald-50 px-2 py-0.5 font-bold text-emerald-900">Publicado</span>
                                    @endif
                                </td>
                                @if ($canManageCatalog)
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('portal.mis-productos.edit', $offer) }}" class="text-xs font-extrabold text-[#0B1F3B] underline hover:text-[#64748B]">
                                            Editar
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4">
                {{ $offers->links() }}
            </div>
        @endif
    </section>

    {{-- Historial reciente de planillas subidas --}}
    @if ($recentImports->isNotEmpty())
        <section class="mt-6 rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
            <div class="border-b border-[#CBD5E1] px-5 py-3.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B]">Últimas cargas masivas</h3>
            </div>
            <div class="divide-y divide-[#CBD5E1] text-xs">
                @foreach ($recentImports as $imp)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                        <div>
                            <span class="font-bold text-[#0B1F3B]">{{ $imp->filename }}</span>
                            <span class="ml-2 text-[#64748B]">{{ $imp->created_at?->format('d/m/Y H:i') }} · {{ $imp->valid_rows }}/{{ $imp->total_rows }} filas válidas</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded border border-[#CBD5E1] bg-[#F8FAFC] px-2 py-0.5 font-bold text-[#0B1F3B]">
                                {{ $imp->status === 'imported' ? 'Importada' : 'Pendiente confirmar' }}
                            </span>
                            <a href="{{ route('portal.mis-productos.preview', $imp) }}" class="font-bold text-[#0B1F3B] underline">
                                Ver reporte fila por fila →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endcomponent

@component('layouts.portal', [
    'title' => 'Cotizador',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Cotizador de requerimientos',
    'pageSubheading' => 'Arma tu listado línea por línea o sube una planilla XLSX / CSV / PDF con validación fila por fila.',
])
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            @if (! $membership->role->canCreateRfq())
                <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                    Tu rol actual (<strong>{{ $membership->role->label() }}</strong>) es de consulta y no permite ingresar nuevos requerimientos.
                </div>
            @else
                {{-- Borrador multi-línea --}}
                <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#CBD5E1] px-5 py-4">
                        <div>
                            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">
                                Borrador de requerimiento ({{ count($lines) }} {{ count($lines) === 1 ? 'línea' : 'líneas' }})
                            </h2>
                            @if ($canViewPrices && ! empty($lines))
                                <p class="mt-1 text-xs text-[#64748B]">
                                    Subtotal neto referencial: <strong class="font-mono text-[#0B1F3B]">${{ number_format($lineSubtotalNet, 0, ',', '.') }}</strong> + IVA
                                </p>
                            @endif
                        </div>
                        @if (! empty($lines))
                            <form method="POST" action="{{ route('portal.catalogo.clear') }}">
                                @csrf
                                <button type="submit" class="cursor-pointer rounded-lg border border-[#CBD5E1] px-3 py-2 text-xs font-bold text-[#64748B] hover:text-[#0B1F3B]">
                                    Vaciar borrador
                                </button>
                            </form>
                        @endif
                    </div>

                    @if (empty($lines))
                        <div class="p-8 text-center space-y-2">
                            <p class="text-sm font-bold text-[#0B1F3B]">Tu borrador está vacío.</p>
                            <p class="text-xs text-[#64748B]">
                                Agrega productos desde el
                                <a href="{{ route('portal.catalogo') }}" class="font-bold underline text-[#0B1F3B]">catálogo</a>
                                o escribe una línea manual aquí abajo.
                            </p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                                <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                                    <tr>
                                        <th class="px-4 py-3">Ítem</th>
                                        <th class="px-4 py-3">Unidad</th>
                                        <th class="px-4 py-3">Cantidad</th>
                                        @if ($canViewPrices)
                                            <th class="px-4 py-3 text-right">Subtotal neto</th>
                                        @endif
                                        <th class="px-4 py-3 text-right">Quitar</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#CBD5E1]">
                                    @foreach ($lines as $line)
                                        <tr class="hover:bg-[#F8FAFC]">
                                            <td class="px-4 py-3">
                                                @if ($line['sku'])
                                                    <span class="block font-mono text-[11px] font-bold text-[#64748B]">{{ $line['sku'] }}</span>
                                                @endif
                                                <span class="font-semibold text-[#0B1F3B]">{{ $line['name'] }}</span>
                                                @if (! $line['product_id'])
                                                    <span class="ml-2 rounded bg-amber-100 border border-amber-300 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">Manual</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-xs text-[#64748B]">{{ $line['unit'] }}</td>
                                            <td class="px-4 py-3">
                                                <form method="POST" action="{{ route('portal.cotizador.lines.quantity', $line['key']) }}" class="flex items-center gap-2">
                                                    @csrf
                                                    <input type="number"
                                                           name="quantity"
                                                           value="{{ $line['quantity'] }}"
                                                           min="0"
                                                           max="10000"
                                                           aria-label="Cantidad de {{ $line['name'] }}"
                                                           class="w-20 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-2 py-1.5 text-sm text-[#0B1F3B] focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                                                    <button type="submit" class="cursor-pointer rounded-md border border-[#CBD5E1] px-2 py-1.5 text-[11px] font-bold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                                                        Actualizar
                                                    </button>
                                                </form>
                                            </td>
                                            @if ($canViewPrices)
                                                <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#0B1F3B]">
                                                    ${{ number_format($line['unit_net'] * $line['quantity'], 0, ',', '.') }}
                                                </td>
                                            @endif
                                            <td class="px-4 py-3 text-right">
                                                <form method="POST" action="{{ route('portal.cotizador.lines.remove', $line['key']) }}">
                                                    @csrf
                                                    <button type="submit" class="cursor-pointer text-xs font-bold text-red-700 underline hover:text-red-900">
                                                        Quitar
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    {{-- Línea manual --}}
                    <div class="border-t border-[#CBD5E1] bg-[#F8FAFC] p-5">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B]">Agregar línea manual</h3>
                        <p class="mt-1 text-[11px] text-[#64748B]">Para ítems que no encuentras en el catálogo o que vienen de una lista de materiales.</p>
                        <form method="POST" action="{{ route('portal.cotizador.lines.add') }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-12">
                            @csrf
                            <div class="sm:col-span-3">
                                <label for="line_sku" class="block text-[11px] font-bold text-[#0B1F3B] mb-1">Código / SKU</label>
                                <input id="line_sku" type="text" name="sku" maxlength="60" placeholder="Opcional"
                                       class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">
                            </div>
                            <div class="sm:col-span-5">
                                <label for="line_name" class="block text-[11px] font-bold text-[#0B1F3B] mb-1">Descripción técnica *</label>
                                <input id="line_name" type="text" name="name" maxlength="500" required placeholder="Ej. Guante anticorte nivel 5 talla L"
                                       class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="line_unit" class="block text-[11px] font-bold text-[#0B1F3B] mb-1">Unidad</label>
                                <select id="line_unit" name="unit"
                                        class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit }}" @selected($unit === 'unidad')>{{ ucfirst($unit) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-1">
                                <label for="line_qty" class="block text-[11px] font-bold text-[#0B1F3B] mb-1">Cant. *</label>
                                <input id="line_qty" type="number" name="quantity" value="1" min="1" max="10000" required
                                       class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">
                            </div>
                            <div class="sm:col-span-1 flex items-end">
                                <button type="submit" class="w-full cursor-pointer rounded-lg bg-[#0B1F3B] px-3 py-2 text-xs font-extrabold text-white hover:bg-[#14305a]">
                                    Agregar
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

                {{-- Envío del requerimiento --}}
                <section class="rounded-lg border border-[#CBD5E1] bg-white p-6">
                    @if ($bravoDraft !== '')
                        <div class="mb-5 rounded-lg border border-[#F4C542] bg-[#FFF7D9] px-4 py-3">
                            <p class="text-sm font-extrabold text-[#0B1F3B]">BRAVO preparó este requerimiento</p>
                            <p class="mt-1 text-xs text-[#64748B]">
                                Revisa cantidades, unidades, medidas y códigos antes de enviarlo. Puedes editar el listado o adjuntar una planilla.
                            </p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('portal.rfq.store') }}" enctype="multipart/form-data" class="space-y-5">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="rfq_title" class="block text-xs font-bold text-[#0B1F3B] mb-1">Nombre de obra o referencia</label>
                                <input id="rfq_title"
                                       type="text"
                                       name="title"
                                       value="{{ old('title') }}"
                                       placeholder="Ej. Obra Edificio Corporativo — Etapa Terminaciones"
                                       class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                            </div>

                            <div>
                                <label for="rfq_dept" class="block text-xs font-bold text-[#0B1F3B] mb-1">Departamento / Centro de costo</label>
                                <select id="rfq_dept"
                                        name="department_id"
                                        class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                                    <option value="">Sin departamento específico</option>
                                    @foreach ($departments as $dept)
                                        <option value="{{ $dept->id }}" @selected((int) old('department_id', $membership->department_id) === $dept->id)>
                                            {{ $dept->name }}{{ $dept->code ? " ({$dept->code})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label for="rfq_region" class="block text-xs font-bold text-[#0B1F3B] mb-1">Región de entrega *</label>
                                <select id="rfq_region"
                                        name="delivery_region"
                                        required
                                        class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                                    @php $selectedReg = old('delivery_region', $company->region ?: 'RM'); @endphp
                                    <option value="RM" @selected($selectedReg === 'RM')>Región Metropolitana (RM)</option>
                                    <option value="Valparaíso" @selected($selectedReg === 'Valparaíso')>Valparaíso</option>
                                    <option value="O'Higgins" @selected($selectedReg === "O'Higgins")>O'Higgins</option>
                                    <option value="Biobío" @selected($selectedReg === 'Biobío')>Biobío</option>
                                    <option value="Antofagasta" @selected($selectedReg === 'Antofagasta')>Antofagasta</option>
                                    <option value="Otra región" @selected(! in_array($selectedReg, ['RM', 'Valparaíso', "O'Higgins", 'Biobío', 'Antofagasta'], true))>Otra región (evaluación logística)</option>
                                </select>
                            </div>

                            <div>
                                <label for="rfq_commune" class="block text-xs font-bold text-[#0B1F3B] mb-1">Comuna de entrega</label>
                                <input id="rfq_commune"
                                       type="text"
                                       name="delivery_commune"
                                       value="{{ old('delivery_commune', $company->commune) }}"
                                       placeholder="Ej. Tiltil"
                                       class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                                <p class="mt-1 text-[11px] text-[#64748B]">Necesaria para validar cobertura y zona de despacho en RM.</p>
                            </div>

                            <div>
                                <label for="rfq_date" class="block text-xs font-bold text-[#0B1F3B] mb-1">Fecha requerida en obra</label>
                                <input id="rfq_date"
                                       type="date"
                                       name="required_date"
                                       value="{{ old('required_date') }}"
                                       class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                            </div>

                            <div>
                                <label for="rfq_address" class="block text-xs font-bold text-[#0B1F3B] mb-1">Dirección de despacho</label>
                                <input id="rfq_address"
                                       type="text"
                                       name="delivery_address"
                                       value="{{ old('delivery_address', $company->dispatch_address) }}"
                                       placeholder="Calle, número, comuna"
                                       class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="rfq_raw_text" class="block text-xs font-bold text-[#0B1F3B] mb-1">
                                Ítems adicionales (un ítem por línea: cantidad, unidad, código o descripción técnica)
                            </label>
                            <textarea id="rfq_raw_text"
                                      name="raw_text"
                                      rows="5"
                                      placeholder="Ejemplo:&#10;20 unidad EPP-001 Casco de seguridad dieléctrico NCh 461&#10;50 par Guante anticorte nivel 5 talla L"
                                      class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2.5 font-mono text-xs text-[#0B1F3B] focus:border-[#0B1F3B] focus:bg-white focus:outline-none">{{ old('raw_text', $bravoDraft) }}</textarea>
                            <p class="mt-1 text-[11px] text-[#64748B]">
                                Las {{ count($lines) }} {{ count($lines) === 1 ? 'línea' : 'líneas' }} del borrador se envían automáticamente junto con lo que escribas aquí.
                            </p>
                        </div>

                        <div class="rounded-lg border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <label for="rfq_file" class="text-xs font-bold text-[#0B1F3B]">Adjuntar planilla o listado técnico (XLSX, CSV o PDF · máx. 5 MB)</label>
                                <span class="flex items-center gap-3">
                                    <a href="{{ route('portal.cotizador.template.xlsx') }}" class="text-xs font-bold text-[#0B1F3B] underline hover:text-[#64748B]">
                                        Plantilla Excel
                                    </a>
                                    <a href="{{ route('portal.cotizador.template') }}" class="text-xs font-bold text-[#64748B] underline hover:text-[#0B1F3B]">
                                        CSV
                                    </a>
                                </span>
                            </div>
                            <input id="rfq_file"
                                   type="file"
                                   name="attachment"
                                   accept=".xlsx,.csv,.pdf"
                                   class="w-full text-xs text-[#64748B] file:mr-3 file:rounded-md file:border-0 file:bg-[#0B1F3B] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white">
                            <p class="mt-2 text-[11px] text-[#64748B]">
                                Por seguridad rechazamos archivos con macros (<code>.xlsm</code> / VBA) y sanitizamos fórmulas activas. Máximo {{ config('obrava.attachments.max_rows', 200) }} filas por carga.
                            </p>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit"
                                    class="cursor-pointer inline-flex items-center rounded-lg bg-[#F4C542] px-6 py-3 text-sm font-extrabold text-[#0B1F3B] hover:bg-[#E9B834] focus:outline-none focus:ring-2 focus:ring-[#0B1F3B]">
                                Analizar y enviar requerimiento →
                            </button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        <aside class="space-y-4">
            <div class="rounded-lg border border-[#CBD5E1] bg-[#0B1F3B] p-5 text-white space-y-3">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                         alt="BRAVO"
                         class="h-12 w-12 rounded-full border border-[#F4C542] object-cover">
                    <div>
                        <p class="text-sm font-extrabold">Guía de BRAVO</p>
                        <p class="text-[11px] text-[#F4C542] font-semibold">
                            {{ \App\Support\AiStatus::enabled() ? 'Asistencia IA activa' : 'Modo determinístico validado' }}
                        </p>
                    </div>
                </div>
                <ul class="space-y-2 text-xs text-slate-200">
                    <li>• Indica siempre <strong>cantidad, unidad y medida o norma</strong> cuando aplique.</li>
                    <li>• Si un código coincide exactamente con oferta vigente, preparamos vista previa inmediata.</li>
                    <li>• Ítems ambiguos o fuera de catálogo nunca se inventan: nuestro equipo de abastecimiento los cotiza con proveedores homologados.</li>
                </ul>
            </div>

            <div class="rounded-lg border border-[#CBD5E1] bg-white p-5 space-y-2 text-xs text-[#64748B]">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B]">Reglas comerciales vigentes</h3>
                <p>• Pedido mínimo comercial: <strong class="font-mono text-[#0B1F3B]">${{ number_format($commercial->minOrderAmount, 0, ',', '.') }}</strong> neto.</p>
                <p>• Despacho: <strong class="text-[#0B1F3B]">se cobra por defecto según la zona de entrega</strong>. No existe liberación automática por monto.</p>
                @foreach ($shippingZones as $zone)
                    @if ($zone->threshold_net)
                        <p>• {{ $zone->name }}: sobre <strong class="font-mono text-[#0B1F3B]">${{ number_format($zone->threshold_net, 0, ',', '.') }}</strong> neto la condición queda <strong class="text-[#0B1F3B]">negociable</strong>; el cargo se mantiene hasta aprobación de Dirección.</p>
                    @else
                        <p>• {{ $zone->name }}: requiere cotización logística manual.</p>
                    @endif
                @endforeach
                <p>• Condición de pago predeterminada: <strong class="text-[#0B1F3B]">Contado</strong> (crédito sujeto a evaluación formal).</p>
            </div>
        </aside>
    </div>
@endcomponent

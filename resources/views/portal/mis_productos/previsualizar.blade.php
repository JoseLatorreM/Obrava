@component('layouts.portal', [
    'title' => 'Previsualización de carga',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Revisión fila por fila: '.$import->filename,
    'pageSubheading' => 'Verifica dimensiones, peso volumétrico y observaciones antes de confirmar la carga.',
])
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-[#CBD5E1] bg-white p-5">
        <div class="flex flex-wrap items-center gap-4 text-xs">
            <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2">
                <span class="text-[#64748B]">Total leídas:</span>
                <strong class="ml-1 font-mono text-sm text-[#0B1F3B]">{{ $import->total_rows }}</strong>
            </div>
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2">
                <span class="text-emerald-900">Filas válidas:</span>
                <strong class="ml-1 font-mono text-sm text-emerald-900">{{ $import->valid_rows }}</strong>
            </div>
            <div class="rounded-lg border {{ $import->invalid_rows > 0 ? 'border-red-300 bg-red-50 text-red-900' : 'border-[#CBD5E1] bg-[#F8FAFC] text-[#64748B]' }} px-3.5 py-2">
                <span>Con errores (omitidas):</span>
                <strong class="ml-1 font-mono text-sm">{{ $import->invalid_rows }}</strong>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('portal.mis-productos.index') }}" class="rounded-lg border border-[#CBD5E1] px-4 py-2.5 text-xs font-bold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                ← Volver a Mis productos
            </a>

            @if ($import->status !== 'imported' && $import->valid_rows > 0 && $membership->role->canManageCatalog())
                <form method="POST" action="{{ route('portal.mis-productos.commit', $import) }}">
                    @csrf
                    <button type="submit"
                            class="cursor-pointer rounded-lg bg-[#F4C542] px-5 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                        Confirmar e importar {{ $import->valid_rows }} {{ $import->valid_rows === 1 ? 'producto válido' : 'productos válidos' }} →
                    </button>
                </form>
            @elseif ($import->status === 'imported')
                <span class="rounded-lg bg-emerald-100 border border-emerald-300 px-4 py-2 text-xs font-extrabold text-emerald-900">
                    ✓ Planilla importada el {{ $import->imported_at?->format('d/m/Y H:i') }}
                </span>
            @endif
        </div>
    </div>

    <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#CBD5E1] text-xs">
                <thead class="bg-[#F8FAFC] text-left font-bold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">Fila</th>
                        <th class="px-4 py-3">SKU / Producto</th>
                        <th class="px-4 py-3 text-right">Costo neto → Venta B2B est.</th>
                        <th class="px-4 py-3 text-right">Stock</th>
                        <th class="px-4 py-3">Bulto y Peso Tarifable</th>
                        <th class="px-4 py-3">Condiciones / Origen</th>
                        <th class="px-4 py-3">Resultado validación</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#CBD5E1]">
                    @foreach ($import->preview_rows ?? [] as $row)
                        <tr class="{{ $row['valid'] ? 'bg-white' : 'bg-red-50/50' }}">
                            <td class="px-4 py-3 font-mono font-semibold text-[#64748B]">#{{ $row['row_number'] }}</td>
                            <td class="px-4 py-3">
                                <p class="font-mono font-bold text-[#0B1F3B]">{{ $row['sku'] ?: '(Sin SKU)' }}</p>
                                <p class="font-semibold text-[#0B1F3B]">{{ $row['name'] ?: '(Sin nombre)' }}</p>
                                <p class="text-[#64748B]">{{ $row['category'] ?: '—' }} · {{ $row['brand'] ?: '—' }} · {{ $row['unit'] ?: '—' }}</p>
                            </td>
                            <td class="px-4 py-3 text-right font-mono">
                                @if ($row['net_cost'])
                                    <p class="font-bold text-[#0B1F3B]">${{ number_format($row['net_cost'], 0, ',', '.') }}</p>
                                    @if ($row['estimated_b2b_net'])
                                        <p class="text-[11px] text-[#64748B]">B2B: ${{ number_format($row['estimated_b2b_net'], 0, ',', '.') }}</p>
                                    @endif
                                @else
                                    <span class="text-red-700 font-bold">Inválido</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-[#0B1F3B]">
                                {{ $row['stock_qty'] ?? '—' }}
                            </td>
                            <td class="px-4 py-3 font-mono">
                                <p class="text-[#0B1F3B]">{{ $row['dimensions_label'] }}</p>
                                <p class="text-[#64748B]">
                                    Real: {{ $row['weight_kg'] ?? '—' }} kg · Vol: {{ $row['volumetric_weight_kg'] ?? '—' }} kg
                                </p>
                                @if ($row['billable_weight_kg'])
                                    <p class="font-bold text-[#0B1F3B]">Tarifable: {{ $row['billable_weight_kg'] }} kg</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-[#0B1F3B]">Retiro: {{ $row['origin_commune'] ?: '—' }}</p>
                                @if (! empty($row['flags']))
                                    <p class="mt-0.5 text-[11px] text-amber-800 font-medium">{{ implode(' · ', $row['flags']) }}</p>
                                @else
                                    <p class="text-[11px] text-[#64748B]">Manipulación estándar</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($row['valid'])
                                    <span class="inline-flex rounded border border-emerald-300 bg-emerald-50 px-2 py-0.5 font-bold text-emerald-900">
                                        {{ match ($row['publication_mode']) {
                                            'actualizar_publicar' => 'Actualiza y publica',
                                            'en_revision_empresa' => 'Válida (en revisión RUT)',
                                            default => 'Lista para publicar',
                                        } }}
                                    </span>
                                @else
                                    <span class="inline-flex rounded border border-red-300 bg-red-100 px-2 py-0.5 font-bold text-red-900">
                                        Con errores
                                    </span>
                                    <ul class="mt-1 space-y-0.5 text-[11px] text-red-800">
                                        @foreach ($row['errors'] as $err)
                                            <li>• {{ $err }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endcomponent

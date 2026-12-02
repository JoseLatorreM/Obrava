@component('layouts.portal', [
    'title' => 'Detalle '.$rfq->folio,
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Requerimiento '.$rfq->folio,
    'pageSubheading' => ($rfq->title ?: 'Solicitud de abastecimiento').' · Ingresado el '.$rfq->created_at?->format('d/m/Y H:i'),
])
    @php
        $ambiguousCount = $rfq->lines->where('match_status', '!=', 'exacta')->count();
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-[#CBD5E1] bg-white p-5">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-sm font-bold text-[#0B1F3B]">{{ $rfq->folio }}</span>
                <span class="rounded-full bg-[#F8FAFC] border border-[#CBD5E1] px-3 py-0.5 text-xs font-bold text-[#0B1F3B]">
                    {{ $rfq->status->label() }}
                </span>
                <span class="text-xs text-[#64748B]">Región entrega: <strong class="text-[#0B1F3B]">{{ $rfq->delivery_region }}</strong>@if ($rfq->delivery_commune) · Comuna: <strong class="text-[#0B1F3B]">{{ $rfq->delivery_commune }}</strong>@endif</span>
            </div>
            @if ($rfq->exception_reason)
                <p class="text-xs font-medium text-amber-800">{{ $rfq->exception_reason }}</p>
            @endif
        </div>

        <a href="{{ route('portal.cotizador') }}" class="rounded-lg border border-[#CBD5E1] px-4 py-2 text-xs font-bold text-[#0B1F3B] hover:bg-[#F8FAFC]">
            + Nueva solicitud
        </a>
    </div>

    @if ($ambiguousCount > 0)
        <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950">
            <p class="font-bold">Revisión humana de abastecimiento activada ({{ $ambiguousCount }} {{ $ambiguousCount === 1 ? 'línea' : 'líneas' }})</p>
            <p class="mt-1">
                Las filas con especificaciones abiertas, fuera de catálogo o sin oferta vigente no se cotizan automáticamente para evitar errores técnicos. Un especialista OBRAVA emitirá tu cotización formal verificada.
            </p>
        </div>
    @endif

    {{-- Cotizaciones formales emitidas desde este RFQ --}}
    @if ($rfq->quotes->isNotEmpty())
        <section class="mb-6 rounded-lg border border-[#0B1F3B] bg-white p-5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B] mb-3">Cotizaciones formales emitidas</h2>
            <div class="space-y-2">
                @foreach ($rfq->quotes as $q)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-4 py-3">
                        <div>
                            <span class="font-mono text-sm font-bold text-[#0B1F3B]">{{ $q->number }}</span>
                            <span class="ml-2 text-xs text-[#64748B]">Versión V{{ $q->version }} · {{ $q->status->label() }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            @if ($canViewPrices)
                                <span class="font-mono text-sm font-extrabold text-[#0B1F3B]">${{ number_format($q->total, 0, ',', '.') }} IVA incl.</span>
                            @endif
                            <a href="{{ route('portal.cotizaciones.show', $q) }}"
                               class="rounded-lg bg-[#F4C542] px-3.5 py-1.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                                Revisar cotización →
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Vista previa fila por fila --}}
    <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="border-b border-[#CBD5E1] px-5 py-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Validación fila por fila ({{ $rfq->lines->count() }})</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Ítem solicitado</th>
                        <th class="px-4 py-3">Cant. / Unidad</th>
                        <th class="px-4 py-3">Homologación catálogo</th>
                        <th class="px-4 py-3">Estado validación</th>
                        @if ($canViewPrices)
                            <th class="px-4 py-3 text-right">Neto ref. unitario</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#CBD5E1]">
                    @foreach ($rfq->lines as $line)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-[#64748B]">{{ $line->source_row ?: $loop->iteration }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-[#0B1F3B]">{{ $line->original_text }}</p>
                                @if (! empty($line->validation_errors))
                                    <ul class="mt-1 space-y-0.5 text-xs text-amber-800">
                                        @foreach ($line->validation_errors as $err)
                                            <li>• {{ $err }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-[#0B1F3B]">{{ $line->quantity }} {{ $line->unit }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($line->matchedProduct)
                                    <span class="font-mono font-semibold text-[#0B1F3B]">{{ $line->matchedProduct->obrava_sku ?: $line->matchedProduct->sku }}</span>
                                    <p class="text-[#64748B]">{{ $line->matchedProduct->name }}</p>
                                @else
                                    <span class="text-[#64748B]">Búsqueda con proveedores</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @php
                                    $statusBadge = match ($line->match_status) {
                                        'exacta' => ['Coincidencia exacta', 'bg-emerald-50 text-emerald-900 border-emerald-300'],
                                        'oferta_vencida' => ['Oferta por revalidar', 'bg-amber-50 text-amber-900 border-amber-300'],
                                        'datos_incompletos' => ['Requiere aclaración', 'bg-amber-50 text-amber-900 border-amber-300'],
                                        default => ['Revisión comercial', 'bg-slate-100 text-[#0B1F3B] border-[#CBD5E1]'],
                                    };
                                @endphp
                                <span class="inline-flex rounded border px-2 py-0.5 font-bold {{ $statusBadge[1] }}">
                                    {{ $statusBadge[0] }}
                                </span>
                            </td>
                            @if ($canViewPrices)
                                <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#0B1F3B]">
                                    @if ($line->unit_net_price_preview)
                                        ${{ number_format($line->unit_net_price_preview, 0, ',', '.') }}
                                    @else
                                        Por cotizar
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endcomponent

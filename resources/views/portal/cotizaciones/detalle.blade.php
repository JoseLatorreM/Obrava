@component('layouts.portal', [
    'title' => 'Cotización '.$quote->number,
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Cotización '.$quote->number,
    'pageSubheading' => 'Versión V'.$quote->version.' · Condición: '.($quote->payment_terms ?: 'Contado').' · Vigencia: '.($quote->valid_until?->format('d/m/Y') ?? 'Por confirmar'),
])
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-[#CBD5E1] bg-white p-5">
        <div class="flex flex-wrap items-center gap-3">
            <span class="rounded-full bg-[#F8FAFC] border border-[#CBD5E1] px-3 py-1 text-xs font-extrabold text-[#0B1F3B]">
                Estado: {{ $quote->status->label() }}
            </span>
            @if ($quote->shipping_status && $quote->shipping_status !== \App\Enums\ShippingStatus::NoAplica)
                @php
                    $shippingBadgeClass = match ($quote->shipping_status) {
                        \App\Enums\ShippingStatus::PendienteDespacho => 'bg-amber-50 border-amber-300 text-amber-900',
                        \App\Enums\ShippingStatus::Negociable => 'bg-[#FFF7D9] border-[#F4C542] text-[#0B1F3B]',
                        \App\Enums\ShippingStatus::BeneficioAprobado => 'bg-emerald-50 border-emerald-300 text-emerald-900',
                        \App\Enums\ShippingStatus::BeneficioRechazado => 'bg-red-50 border-red-300 text-red-900',
                        default => 'bg-[#F8FAFC] border-[#CBD5E1] text-[#0B1F3B]',
                    };
                @endphp
                <span class="rounded border px-2.5 py-1 text-xs font-bold {{ $shippingBadgeClass }}">
                    {{ $quote->shipping_status->label() }}{{ $quote->shipping_zone_name ? ' · '.$quote->shipping_zone_name : '' }}
                </span>
            @endif
        </div>

        <div class="flex items-center gap-3">
            @if ($membership->role->canCreateRfq())
                <form method="POST" action="{{ route('portal.cotizaciones.repeat', $quote) }}">
                    @csrf
                    <button type="submit"
                            class="cursor-pointer inline-flex items-center rounded-lg border border-[#CBD5E1] px-4 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                        Repetir cotización
                    </button>
                </form>
            @endif
            @if ($canViewPrices)
                <a href="{{ route('portal.cotizaciones.pdf', $quote) }}"
                   class="inline-flex items-center rounded-lg border border-[#0B1F3B] px-4 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                    Descargar PDF oficial
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
            <div class="border-b border-[#CBD5E1] px-5 py-4">
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Detalle de líneas cotizadas</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3">SKU</th>
                            <th class="px-4 py-3">Descripción</th>
                            <th class="px-4 py-3">Cant.</th>
                            <th class="px-4 py-3">Plazo est.</th>
                            @if ($canViewPrices)
                                <th class="px-4 py-3 text-right">Neto unit.</th>
                                <th class="px-4 py-3 text-right">Subtotal neto</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#CBD5E1]">
                        @foreach ($quote->items as $item)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-[#0B1F3B]">{{ $item->displaySku() ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-[#0B1F3B]">{{ $item->name }}</p>
                                    @if ($item->brand_name)
                                        <p class="text-xs text-[#64748B]">Marca: {{ $item->brand_name }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $item->quantity }} {{ $item->unit ?: 'un' }}</td>
                                <td class="px-4 py-3 text-xs text-[#64748B]">
                                    {{ $item->lead_time_days !== null ? $item->lead_time_days.' días hábiles' : 'A confirmar' }}
                                </td>
                                @if ($canViewPrices)
                                    <td class="px-4 py-3 text-right font-mono text-xs">
                                        ${{ number_format($item->unit_net_price ?: $item->unit_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-xs font-bold text-[#0B1F3B]">
                                        ${{ number_format($item->line_net_total ?: $item->line_total, 0, ',', '.') }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <aside class="space-y-4">
            @if ($canViewPrices)
                <div class="rounded-lg border border-[#CBD5E1] bg-white p-5 space-y-2.5 text-sm">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B]">Resumen comercial</h3>
                    <div class="flex justify-between text-[#64748B]">
                        <span>Subtotal productos neto</span>
                        <span class="font-mono font-semibold text-[#0B1F3B]">${{ number_format(max(0, $quote->subtotal - $quote->shipping_cost), 0, ',', '.') }}</span>
                    </div>
                    @if ($quote->discounts_net > 0)
                        <div class="flex justify-between text-emerald-700">
                            <span>Descuentos aplicados</span>
                            <span class="font-mono">-${{ number_format($quote->discounts_net, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-[#64748B]">
                        <span>Despacho neto</span>
                        <span class="font-mono text-[#0B1F3B]">
                            @if ($quote->shipping_status === \App\Enums\ShippingStatus::PendienteDespacho)
                                Por confirmar
                            @elseif ($quote->shipping_cost > 0)
                                ${{ number_format($quote->shipping_cost, 0, ',', '.') }}
                            @else
                                $0
                            @endif
                        </span>
                    </div>
                    @if ($quote->shipping_benefit_net > 0)
                        <div class="flex justify-between text-emerald-700">
                            <span>Beneficio de despacho aprobado</span>
                            <span class="font-mono">-${{ number_format($quote->shipping_benefit_net, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-[#64748B]">
                        <span>IVA (19%)</span>
                        <span class="font-mono text-[#0B1F3B]">${{ number_format($quote->tax, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between border-t border-[#CBD5E1] pt-2.5 text-base font-extrabold text-[#0B1F3B]">
                        <span>Total</span>
                        <span class="font-mono">${{ number_format($quote->total, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endif

            {{-- Bloque de aprobación con revalidación en vivo (AC06) --}}
            @if ($quote->shipping_status?->blocksConfirmation())
                <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900">
                    <p class="font-extrabold">Despacho pendiente de resolución</p>
                    <p class="mt-1">
                        {{ $quote->shipping_status->label() }}.
                        @if ($quote->shipping_status === \App\Enums\ShippingStatus::Negociable)
                            El cargo se mantiene y la condición requiere aprobación de Dirección antes de confirmar.
                        @elseif ($quote->shipping_status === \App\Enums\ShippingStatus::PendienteDespacho)
                            Estamos validando cobertura, tarifa y costo logístico.
                        @else
                            La condición de despacho fue rechazada; requiere una nueva aprobación.
                        @endif
                    </p>
                </div>
            @endif

            @if ($quote->isAcceptable())
                @if ($membership->canApproveAmount($quote->total))
                    <form method="POST" action="{{ route('portal.cotizaciones.approve', $quote) }}" class="rounded-lg border border-[#0B1F3B] bg-[#0B1F3B] p-5 text-white space-y-4">
                        @csrf
                        <div>
                            <h3 class="text-sm font-extrabold text-[#F4C542]">Aprobar versión V{{ $quote->version }}</h3>
                            <p class="mt-1 text-xs text-slate-200">
                                Al aprobar revalidamos vigencia y disponibilidad de stock en vivo y generamos tu Orden de Compra trazable.
                            </p>
                        </div>

                        <div>
                            <label for="client_po_number" class="block text-xs font-bold text-white mb-1">N° Orden de Compra interna (OC cliente · opcional)</label>
                            <input id="client_po_number"
                                   type="text"
                                   name="client_po_number"
                                   placeholder="Ej. OC-2026-0891"
                                   class="w-full rounded-lg border border-white/20 bg-white px-3 py-2 font-mono text-xs text-[#0B1F3B] focus:outline-none focus:ring-2 focus:ring-[#0B1F3B]">
                        </div>

                        <button type="submit"
                                class="cursor-pointer w-full rounded-lg bg-[#F4C542] px-4 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                            Confirmar y generar orden →
                        </button>
                    </form>
                @else
                    <div class="rounded-lg border border-[#CBD5E1] bg-white p-4 text-xs text-[#64748B]">
                        Tu rol o tope de aprobación no permite aprobar directamente este monto. Solicita la aprobación a un <strong>Aprobador</strong> o <strong>Administrador empresa</strong>.
                    </div>
                @endif
            @endif
        </aside>
    </div>
@endcomponent

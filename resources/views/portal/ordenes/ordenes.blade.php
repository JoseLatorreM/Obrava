@component('layouts.portal', [
    'title' => 'Órdenes',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Órdenes de compra y pagos Webpay',
    'pageSubheading' => 'Estados operativos, pago Webpay Plus y facturación electrónica SII desacoplados.',
])
    <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="border-b border-[#CBD5E1] px-5 py-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Historial de órdenes</h2>
        </div>

        @if ($orders->isEmpty())
            <div class="p-10 text-center space-y-2">
                <p class="text-sm font-bold text-[#0B1F3B]">Aún no tienes órdenes confirmadas.</p>
                <p class="text-xs text-[#64748B]">Cuando apruebes una cotización vigente, tu orden aparecerá aquí lista para pago con Webpay Plus o condición comercial.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3">N° Orden</th>
                            <th class="px-5 py-3">OC Cliente</th>
                            <th class="px-5 py-3">Cotización</th>
                            <th class="px-5 py-3">Estado operativo</th>
                            <th class="px-5 py-3">Pago</th>
                            <th class="px-5 py-3">Facturación SII</th>
                            @if ($canViewPrices)
                                <th class="px-5 py-3 text-right">Total</th>
                                <th class="px-5 py-3 text-right">Acción</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#CBD5E1]">
                        @foreach ($orders as $order)
                            @php
                                $webpayEnabled = (bool) config('transbank.enabled', false);
                                $siiEnabled = (bool) config('sii.enabled', false);
                                $canPayWebpay = $webpayEnabled
                                    && $canViewPrices
                                    && ! in_array($order->payment_status, ['pagado', 'credito_aprobado'], true)
                                    && ! in_array($order->status, [\App\Enums\OrderStatus::Pagado, \App\Enums\OrderStatus::Cancelado], true);
                            @endphp
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-5 py-3 font-mono font-bold text-[#0B1F3B]">{{ $order->number }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-[#64748B]">{{ $order->client_po_number ?: '—' }}</td>
                                <td class="px-5 py-3 font-mono text-xs">
                                    @if ($order->quote)
                                        <a href="{{ route('portal.cotizaciones.show', $order->quote) }}" class="underline text-[#0B1F3B]">{{ $order->quote->number }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full bg-[#F8FAFC] border border-[#CBD5E1] px-2.5 py-0.5 text-xs font-bold text-[#0B1F3B]">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-xs font-semibold text-[#0B1F3B]">{{ ucfirst(str_replace('_', ' ', $order->payment_status ?: 'pendiente')) }}</td>
                                <td class="px-5 py-3 text-xs text-[#64748B]">{{ ucfirst(str_replace('_', ' ', $order->invoice_status ?: 'pendiente')) }}</td>
                                @if ($canViewPrices)
                                    <td class="px-5 py-3 text-right font-mono font-bold text-[#0B1F3B]">
                                        ${{ number_format($order->total, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($canPayWebpay)
                                            <form method="POST" action="{{ route('portal.ordenes.webpay', $order) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="cursor-pointer inline-flex items-center rounded-lg bg-[#F4C542] px-3 py-1.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                                                    Pagar con Webpay →
                                                </button>
                                            </form>
                                        @elseif ($siiEnabled && $canViewInvoices && $order->invoice_status === 'emitida')
                                            <a href="{{ route('portal.facturas') }}" class="text-xs font-bold text-[#0B1F3B] underline">
                                                Ver DTE →
                                            </a>
                                        @else
                                            <span class="text-xs text-[#64748B]">Coordinación comercial</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">
                {{ $orders->links() }}
            </div>
        @endif
    </section>
@endcomponent

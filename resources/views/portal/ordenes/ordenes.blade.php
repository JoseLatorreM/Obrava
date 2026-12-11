@component('layouts.portal', [
    'title' => 'Órdenes',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Órdenes de compra y pagos',
    'pageSubheading' => 'Estados operativos, pago por transferencia bancaria, Webpay Plus (próximamente) y facturación electrónica SII.',
])
    <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="border-b border-[#CBD5E1] px-5 py-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Historial de órdenes</h2>
        </div>

        @if ($orders->isEmpty())
            <div class="p-10 text-center space-y-2">
                <p class="text-sm font-bold text-[#0B1F3B]">Aún no tienes órdenes confirmadas.</p>
                <p class="text-xs text-[#64748B]">Cuando apruebes una cotización vigente, tu orden aparecerá aquí lista para pago por transferencia bancaria o condición comercial.</p>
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
                            <th class="px-5 py-3 text-right">Repetir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#CBD5E1]">
                        @foreach ($orders as $order)
                            @php
                                $siiEnabled = (bool) config('sii.enabled', false);
                                $pendingTransfer = $order->payments->first(
                                    fn ($payment) => $payment->gateway === \App\Models\Payment::GATEWAY_BANK_TRANSFER
                                        && $payment->status === \App\Models\Payment::STATUS_PENDING_VERIFICATION
                                );
                                $isPaid = $order->payment_status === 'pagado' || $order->status === \App\Enums\OrderStatus::Pagado;
                                $isCredit = $order->payment_status === 'credito_aprobado';
                                $isCancelled = $order->status === \App\Enums\OrderStatus::Cancelado;
                                $canPayTransfer = $bankTransferAvailable && $canViewPrices && ! $isPaid && ! $isCredit && ! $isCancelled;
                                $canPayWebpay = $webpayEnabled
                                    && $canViewPrices
                                    && ! $isPaid
                                    && ! $isCredit
                                    && ! in_array($order->status, [\App\Enums\OrderStatus::Pagado, \App\Enums\OrderStatus::Cancelado], true);
                                $paymentLabels = [
                                    'pendiente' => 'Pendiente',
                                    'verificando_transferencia' => 'Verificando transferencia',
                                    'credito_aprobado' => 'Crédito aprobado',
                                    'pagado' => 'Pagado',
                                    'rechazado' => 'Rechazado',
                                    'reembolsado' => 'Reembolsado',
                                ];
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
                                <td class="px-5 py-3 text-xs font-semibold text-[#0B1F3B]">{{ $paymentLabels[$order->payment_status] ?? ucfirst(str_replace('_', ' ', $order->payment_status ?: 'pendiente')) }}</td>
                                <td class="px-5 py-3 text-xs text-[#64748B]">{{ ucfirst(str_replace('_', ' ', $order->invoice_status ?: 'pendiente')) }}</td>
                                @if ($canViewPrices)
                                    <td class="px-5 py-3 text-right font-mono font-bold text-[#0B1F3B]">
                                        ${{ number_format($order->total, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <div class="flex flex-col items-end gap-2">
                                            @if ($pendingTransfer && ! $isPaid)
                                                <a href="{{ route('portal.ordenes.transferencia', $order) }}"
                                                   class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-extrabold text-amber-900 hover:bg-amber-100">
                                                    Transferencia en revisión →
                                                </a>
                                            @elseif ($canPayTransfer)
                                                <a href="{{ route('portal.ordenes.transferencia', $order) }}"
                                                   class="inline-flex items-center rounded-lg bg-[#F4C542] px-3 py-1.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                                                    Pagar por transferencia →
                                                </a>
                                            @endif

                                            @if ($canPayWebpay)
                                                <form method="POST" action="{{ route('portal.ordenes.webpay', $order) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="cursor-pointer inline-flex items-center rounded-lg border border-[#0B1F3B] px-3 py-1.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                                                        Pagar con Webpay →
                                                    </button>
                                                </form>
                                            @elseif (! $webpayEnabled && ! $isPaid && ! $isCredit && ! $isCancelled)
                                                <span class="inline-flex items-center rounded-full border border-[#CBD5E1] bg-[#F8FAFC] px-2.5 py-1 text-[11px] font-bold text-[#64748B]">
                                                    Webpay Plus · Próximamente
                                                </span>
                                            @endif

                                            @if ($siiEnabled && $canViewInvoices && $order->invoice_status === 'emitida')
                                                <a href="{{ route('portal.facturas') }}" class="text-xs font-bold text-[#0B1F3B] underline">
                                                    Ver DTE →
                                                </a>
                                            @endif

                                            @if (! $pendingTransfer && ! $canPayTransfer && ! $canPayWebpay && ! ($siiEnabled && $canViewInvoices && $order->invoice_status === 'emitida') && ! $isPaid)
                                                <span class="text-xs text-[#64748B]">Coordinación comercial</span>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                                <td class="px-5 py-3 text-right">
                                    @if ($membership->role->canCreateRfq())
                                        <form method="POST" action="{{ route('portal.ordenes.repeat', $order) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="cursor-pointer rounded-lg border border-[#CBD5E1] px-3 py-1.5 text-xs font-bold text-[#0B1F3B] hover:bg-[#F8FAFC]"
                                                    title="Copiar las líneas de esta orden al borrador del cotizador">
                                                Repetir pedido
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-[#64748B]">—</span>
                                    @endif
                                </td>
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

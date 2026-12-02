@component('layouts.portal', [
    'title' => 'Despachos',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Despachos y entregas en obra',
    'pageSubheading' => 'Coordinación logística por orden confirmada.',
])
    <div class="mb-6 rounded-lg border border-[#CBD5E1] bg-white p-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <span class="rounded bg-[#0B1F3B] px-2 py-0.5 font-mono text-[10px] font-bold text-[#F4C542]">ETAPA P1</span>
                <h2 class="mt-1.5 text-sm font-extrabold text-[#0B1F3B]">Trazabilidad avanzada con prueba de entrega (POD) en despliegue progresivo</h2>
                <p class="mt-1 text-xs text-[#64748B]">
                    Los despachos coordinados manualmente por Operaciones ya se reflejan abajo con ETA confirmada. El tracking automático multi-bulto y descarga directa de POD se incorporan en la fase P1.
                </p>
            </div>
        </div>
    </div>

    <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        @if ($shipments->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm font-bold text-[#0B1F3B]">No hay despachos programados todavía.</p>
                <p class="mt-1 text-xs text-[#64748B]">Los envíos confirmados para tus órdenes activas se publicarán en esta sección.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3">Código envío</th>
                            <th class="px-5 py-3">Orden</th>
                            <th class="px-5 py-3">Transporte / Guía</th>
                            <th class="px-5 py-3">ETA confirmada</th>
                            <th class="px-5 py-3">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#CBD5E1]">
                        @foreach ($shipments as $shipment)
                            <tr>
                                <td class="px-5 py-3 font-mono font-bold text-[#0B1F3B]">{{ $shipment->code }}</td>
                                <td class="px-5 py-3 font-mono text-xs">{{ $shipment->order?->number ?? '—' }}</td>
                                <td class="px-5 py-3 text-xs text-[#64748B]">{{ $shipment->carrier ?: 'Coordinación OBRAVA' }} {{ $shipment->tracking_code ? '· '.$shipment->tracking_code : '' }}</td>
                                <td class="px-5 py-3 text-xs">{{ $shipment->eta_confirmed_date?->format('d/m/Y') ?? 'Por confirmar' }}</td>
                                <td class="px-5 py-3 text-xs font-bold text-[#0B1F3B]">{{ ucfirst($shipment->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endcomponent

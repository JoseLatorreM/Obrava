@component('layouts.portal', [
    'title' => 'Cotizaciones',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Cotizaciones formales',
    'pageSubheading' => 'Versiones inmutables emitidas, vigencia comercial y descarga de PDF oficial.',
])
    <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="flex items-center justify-between border-b border-[#CBD5E1] px-5 py-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Cotizaciones emitidas</h2>
            @if ($membership->role->canCreateRfq())
                <a href="{{ route('portal.cotizador') }}" class="rounded-lg bg-[#F4C542] px-3.5 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                    + Solicitar cotización
                </a>
            @endif
        </div>

        @if ($quotes->isEmpty())
            <div class="p-10 text-center space-y-2">
                <p class="text-sm font-bold text-[#0B1F3B]">Aún no hay cotizaciones formales emitidas para {{ $company->business_name }}.</p>
                <p class="text-xs text-[#64748B]">Ingresa un requerimiento en el Cotizador para recibir tu propuesta formal versionada.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3">Folio / Versión</th>
                            <th class="px-5 py-3">RFQ origen</th>
                            <th class="px-5 py-3">Vigencia</th>
                            <th class="px-5 py-3">Estado</th>
                            @if ($canViewPrices)
                                <th class="px-5 py-3 text-right">Total (IVA incl.)</th>
                            @endif
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#CBD5E1]">
                        @foreach ($quotes as $quote)
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-5 py-3 font-mono font-bold text-[#0B1F3B]">
                                    {{ $quote->number }}
                                    <span class="ml-1 text-xs font-normal text-[#64748B]">(V{{ $quote->version }})</span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-[#64748B]">
                                    @if ($quote->rfq)
                                        <a href="{{ route('portal.rfq.show', $quote->rfq) }}" class="underline hover:text-[#0B1F3B]">{{ $quote->rfq->folio }}</a>
                                    @else
                                        Directa
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-[#64748B]">
                                    {{ $quote->valid_until?->format('d/m/Y') ?? 'Según oferta' }}
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full bg-[#F8FAFC] border border-[#CBD5E1] px-2.5 py-0.5 text-xs font-bold text-[#0B1F3B]">
                                        {{ $quote->status->label() }}
                                    </span>
                                </td>
                                @if ($canViewPrices)
                                    <td class="px-5 py-3 text-right font-mono font-bold text-[#0B1F3B]">
                                        ${{ number_format($quote->total, 0, ',', '.') }}
                                    </td>
                                @endif
                                <td class="px-5 py-3 text-right space-x-3">
                                    @if ($membership->role->canCreateRfq())
                                        <form method="POST" action="{{ route('portal.cotizaciones.repeat', $quote) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="cursor-pointer text-xs font-semibold text-[#64748B] underline hover:text-[#0B1F3B]">
                                                Repetir
                                            </button>
                                        </form>
                                    @endif
                                    @if ($canViewPrices)
                                        <a href="{{ route('portal.cotizaciones.pdf', $quote) }}" class="text-xs font-semibold text-[#64748B] hover:text-[#0B1F3B]">
                                            PDF
                                        </a>
                                    @endif
                                    <a href="{{ route('portal.cotizaciones.show', $quote) }}" class="text-xs font-extrabold text-[#0B1F3B] underline">
                                        Detalle →
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4">
                {{ $quotes->links() }}
            </div>
        @endif
    </section>
@endcomponent

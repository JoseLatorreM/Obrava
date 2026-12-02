@component('layouts.portal', [
    'title' => 'Facturas',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => config('sii.enabled') ? 'Facturación Electrónica Legal (SII Chile)' : 'Facturación electrónica',
    'pageSubheading' => config('sii.enabled')
        ? 'Documentos Tributarios Electrónicos (DTE) timbrados y firmados asociados a tus órdenes.'
        : 'Referencias tributarias asociadas a tus órdenes confirmadas.',
])
    @if (! config('sii.enabled', false))
        <div class="rounded-lg border border-[#CBD5E1] bg-white p-8 max-w-3xl space-y-3">
            <span class="inline-flex rounded bg-[#0B1F3B] px-2.5 py-1 font-mono text-xs font-bold text-[#F4C542]">EN HABILITACIÓN COMERCIAL</span>
            <h2 class="text-lg font-extrabold text-[#0B1F3B]">Módulo de facturación electrónica en despliegue</h2>
            <p class="text-sm text-[#64748B]">
                En esta etapa de demostración, los documentos tributarios oficiales emitidos para <strong>{{ $company->rut_display }}</strong> se coordinan y envían directamente a través de tu ejecutivo comercial por correo electrónico.
            </p>
        </div>
    @else
        @if (! $canViewInvoices)
            <div class="rounded-lg border border-[#CBD5E1] bg-white p-8 max-w-3xl space-y-2">
                <h2 class="text-lg font-extrabold text-[#0B1F3B]">Sin permiso para ver facturas</h2>
                <p class="text-sm text-[#64748B]">
                    Tu membresía en {{ $company->business_name }} no tiene habilitada la visibilidad de documentos tributarios. Solicita acceso al administrador de la empresa.
                </p>
            </div>
        @else
        <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
            <div class="border-b border-[#CBD5E1] px-5 py-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Documentos tributarios emitidos (RUT {{ $company->rut_display }})</h2>
                    <p class="text-xs text-[#64748B]">Descarga de representación impresa PDF (con timbre electrónico PDF417) y XML firmado SII.</p>
                </div>
            </div>

            @if ($invoices->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-sm font-bold text-[#0B1F3B]">Sin documentos tributarios emitidos todavía.</p>
                    <p class="mt-1 text-xs text-[#64748B]">Cada Factura Electrónica (33), Guía de Despacho (52) o Nota de Crédito (61) emitida para {{ $company->rut_display }} aparecerá aquí con su PDF y XML legal.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                        <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                            <tr>
                                <th class="px-5 py-3">Tipo / Folio DTE</th>
                                <th class="px-5 py-3">Orden</th>
                                <th class="px-5 py-3">Emisión</th>
                                <th class="px-5 py-3">Estado SII / TrackID</th>
                                @if ($canViewPrices)
                                    <th class="px-5 py-3 text-right">Neto / IVA / Total</th>
                                @endif
                                @if ($canViewInvoices)
                                    <th class="px-5 py-3 text-right">Descargas</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#CBD5E1]">
                            @foreach ($invoices as $inv)
                                <tr class="hover:bg-[#F8FAFC]">
                                    <td class="px-5 py-3">
                                        <p class="font-mono font-bold text-[#0B1F3B]">DTE {{ $inv->dte_type }} · Folio {{ $inv->folio }}</p>
                                        <p class="text-xs text-[#64748B]">{{ $inv->dteTypeName() }}</p>
                                    </td>
                                    <td class="px-5 py-3 font-mono text-xs text-[#0B1F3B]">{{ $inv->order?->number ?? '—' }}</td>
                                    <td class="px-5 py-3 text-xs text-[#64748B]">{{ $inv->issued_date?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="px-5 py-3 text-xs">
                                        <span class="inline-flex rounded border border-[#CBD5E1] bg-[#F8FAFC] px-2 py-0.5 font-bold text-[#0B1F3B]">
                                            {{ strtoupper(str_replace('_', ' ', $inv->sii_status ?: $inv->status)) }}
                                        </span>
                                        @if ($inv->sii_track_id)
                                            <p class="mt-0.5 font-mono text-[11px] text-[#64748B]">TrackID: {{ $inv->sii_track_id }}</p>
                                        @endif
                                    </td>
                                    @if ($canViewPrices)
                                        <td class="px-5 py-3 text-right font-mono text-xs">
                                            <p class="font-bold text-[#0B1F3B]">${{ number_format($inv->total_amount, 0, ',', '.') }}</p>
                                            <p class="text-[11px] text-[#64748B]">Neto ${{ number_format($inv->net_amount, 0, ',', '.') }} · IVA ${{ number_format($inv->tax_amount, 0, ',', '.') }}</p>
                                        </td>
                                    @endif
                                    @if ($canViewInvoices)
                                        <td class="px-5 py-3 text-right space-x-2">
                                            @if ($inv->private_pdf_path)
                                                <a href="{{ route('portal.facturas.pdf', $inv) }}"
                                                   class="inline-flex items-center rounded border border-[#0B1F3B] px-2.5 py-1 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                                                    PDF
                                                </a>
                                            @endif
                                            @if ($inv->private_xml_path)
                                                <a href="{{ route('portal.facturas.xml', $inv) }}"
                                                   class="inline-flex items-center rounded border border-[#CBD5E1] px-2.5 py-1 font-mono text-xs font-semibold text-[#64748B] hover:text-[#0B1F3B]">
                                                    XML
                                                </a>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
        @endif
    @endif
@endcomponent

@component('layouts.portal', [
    'title' => 'Resumen',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Resumen operativo',
    'pageSubheading' => 'Compra. Cotiza. Abastece. · Estado consolidado de tu cuenta empresarial.',
])
    {{-- 4 KPIs reales --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-lg border border-[#CBD5E1] bg-white p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Compras del mes (neto)</p>
            <p class="mt-2 font-mono text-2xl font-bold text-[#0B1F3B]">
                @if ($canViewPrices)
                    ${{ number_format($metrics['month_purchases'], 0, ',', '.') }}
                @else
                    Restringido por rol
                @endif
            </p>
            <p class="mt-1 text-xs text-[#64748B]">Órdenes activas emitidas este mes</p>
        </div>

        <div class="rounded-lg border border-[#CBD5E1] bg-white p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Cotizaciones emitidas</p>
            <p class="mt-2 font-mono text-2xl font-bold text-[#0B1F3B]">{{ $metrics['quotes_count'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Versiones trazables en historial</p>
        </div>

        <div class="rounded-lg border border-[#CBD5E1] bg-white p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#64748B]">En preparación / tránsito</p>
            <p class="mt-2 font-mono text-2xl font-bold text-[#0B1F3B]">{{ $metrics['in_transit_count'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Coordinación logística OBRAVA</p>
        </div>

        <div class="rounded-lg border border-[#CBD5E1] bg-white p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Órdenes por validar / pago</p>
            <p class="mt-2 font-mono text-2xl font-bold text-[#0B1F3B]">{{ $metrics['pending_orders_count'] }}</p>
            <p class="mt-1 text-xs text-[#64748B]">Condición: {{ $company->hasApprovedCredit() ? 'Crédito aprobado' : 'Contado' }}</p>
        </div>
    </div>

    {{-- Asistente BRAVO / Ingreso rápido de requerimiento --}}
    @if ($membership->role->canCreateRfq())
        <section class="mt-6 rounded-lg border border-[#CBD5E1] bg-white p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start">
                <div class="flex items-center gap-4 lg:w-80 lg:shrink-0">
                    <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                         alt="BRAVO — Asistente de cotización OBRAVA"
                         class="h-16 w-16 rounded-full border-2 border-[#F4C542] bg-[#0B1F3B] object-cover">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-extrabold text-[#0B1F3B]">Hola, soy BRAVO</h2>
                            <span class="rounded bg-[#F8FAFC] border border-[#CBD5E1] px-2 py-0.5 text-[10px] font-bold uppercase text-[#64748B]">
                                {{ \App\Support\AiStatus::enabled() ? 'IA activa' : 'Recepción estructurada' }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-[#64748B]">
                            ¿Qué necesita cotizar tu empresa hoy? Pega tu listado o sube tu planilla XLSX/CSV/PDF. Nunca invento stock ni precios: toda línea dudosa pasa a revisión comercial.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('portal.rfq.store') }}" enctype="multipart/form-data" class="flex-1 space-y-3">
                    @csrf
                    <input type="hidden" name="delivery_region" value="{{ $company->region ?: 'RM' }}">
                    <input type="hidden" name="delivery_commune" value="{{ $company->commune }}">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="quick_rfq_title" class="block text-xs font-bold text-[#0B1F3B] mb-1">Referencia / Obra</label>
                            <input id="quick_rfq_title"
                                   type="text"
                                   name="title"
                                   placeholder="Ej. Abastecimiento Obra Parque Central"
                                   class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm focus:border-[#0B1F3B] focus:bg-white focus:outline-none">
                        </div>
                        <div>
                            <label for="quick_rfq_attachment" class="block text-xs font-bold text-[#0B1F3B] mb-1">Planilla o documento (XLSX, CSV o PDF · máx. 5 MB)</label>
                            <input id="quick_rfq_attachment"
                                   type="file"
                                   name="attachment"
                                   accept=".xlsx,.csv,.pdf"
                                   class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-1.5 text-xs text-[#64748B] file:mr-3 file:rounded file:border-0 file:bg-[#0B1F3B] file:px-2.5 file:py-1 file:text-xs file:font-bold file:text-white">
                        </div>
                    </div>

                    <div>
                        <label for="quick_rfq_text" class="sr-only">Listado de productos a cotizar</label>
                        <textarea id="quick_rfq_text"
                                  name="raw_text"
                                  rows="3"
                                  placeholder="Ej.: 20 unidad EPP-001 Casco seguridad dieléctrico&#10;50 par Guante anticorte nivel 5 talla L"
                                  class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2.5 text-sm text-[#0B1F3B] placeholder-[#64748B] focus:border-[#0B1F3B] focus:bg-white focus:outline-none"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <a href="{{ route('portal.cotizador.template') }}" class="text-xs font-semibold text-[#0B1F3B] underline hover:text-[#64748B]">
                            Descargar plantilla CSV oficial
                        </a>
                        <button type="submit"
                                class="cursor-pointer inline-flex items-center rounded-lg bg-[#F4C542] px-5 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834] focus:outline-none focus:ring-2 focus:ring-[#0B1F3B]">
                            Procesar requerimiento →
                        </button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    {{-- Tabla de requerimientos recientes --}}
    <section class="mt-6 rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="flex items-center justify-between border-b border-[#CBD5E1] px-5 py-4">
            <div>
                <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Requerimientos recientes (RFQ)</h2>
                <p class="text-xs text-[#64748B]">Seguimiento de solicitudes ingresadas por tu empresa</p>
            </div>
            <a href="{{ route('portal.cotizaciones') }}" class="text-xs font-bold text-[#0B1F3B] underline hover:text-[#64748B]">
                Ver todas las cotizaciones →
            </a>
        </div>

        @if ($recentRfqs->isEmpty())
            <div class="p-8 text-center">
                <p class="text-sm font-bold text-[#0B1F3B]">Aún no registras requerimientos en esta empresa.</p>
                <p class="mt-1 text-xs text-[#64748B]">Usa el cuadro superior o explora el catálogo para armar tu primera solicitud.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                    <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-5 py-3">Folio</th>
                            <th class="px-5 py-3">Referencia</th>
                            <th class="px-5 py-3">Fecha</th>
                            <th class="px-5 py-3">Región</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#CBD5E1] bg-white">
                        @foreach ($recentRfqs as $rfq)
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-5 py-3 font-mono font-semibold text-[#0B1F3B]">{{ $rfq->folio }}</td>
                                <td class="px-5 py-3 text-[#0B1F3B]">{{ $rfq->title ?: 'Solicitud general de abastecimiento' }}</td>
                                <td class="px-5 py-3 text-xs text-[#64748B]">{{ $rfq->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-[#0B1F3B]">{{ $rfq->delivery_region }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full bg-[#F8FAFC] border border-[#CBD5E1] px-2.5 py-0.5 text-xs font-bold text-[#0B1F3B]">
                                        {{ $rfq->status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('portal.rfq.show', $rfq) }}" class="text-xs font-bold text-[#0B1F3B] underline hover:text-[#64748B]">
                                        Ver detalle →
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endcomponent

@component('layouts.portal', [
    'title' => 'Reportes',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Reportes ejecutivos de abastecimiento',
    'pageSubheading' => 'Analítica de compras por familia industrial, obra y cumplimiento de entrega.',
])
    <div class="rounded-lg border border-[#CBD5E1] bg-white p-8 max-w-3xl space-y-4">
        <span class="inline-flex rounded bg-[#0B1F3B] px-2.5 py-1 font-mono text-xs font-bold text-[#F4C542]">PRÓXIMAMENTE · ETAPA P2</span>
        <h2 class="text-lg font-extrabold text-[#0B1F3B]">Reportería descargable para gestión de adquisiciones</h2>
        <p class="text-sm text-[#64748B]">
            En la etapa P2 podrás exportar consolidados mensuales por partida, tiempos de ciclo de cotización y ahorros logrados en abastecimiento gestionado. Mientras tanto, revisa tus indicadores vigentes en tiempo real en <strong>Resumen</strong> y <strong>Órdenes</strong>.
        </p>
        <div class="pt-2 flex flex-wrap gap-3">
            <a href="{{ route('portal.resumen') }}"
               class="inline-flex items-center rounded-lg bg-[#0B1F3B] px-4 py-2.5 text-xs font-bold text-white hover:bg-slate-800">
                Ir a Resumen operativo
            </a>
            <a href="{{ route('portal.ordenes') }}"
               class="inline-flex items-center rounded-lg border border-[#CBD5E1] px-4 py-2.5 text-xs font-bold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                Revisar Órdenes
            </a>
        </div>
    </div>
@endcomponent

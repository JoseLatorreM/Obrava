@component('layouts.portal', [
    'title' => 'Presupuestos',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Presupuestos por obra y departamento',
    'pageSubheading' => 'Control presupuestario corporativo y alertas por centro de costo.',
])
    <div class="rounded-lg border border-[#CBD5E1] bg-white p-8 max-w-3xl space-y-4">
        <span class="inline-flex rounded bg-[#0B1F3B] px-2.5 py-1 font-mono text-xs font-bold text-[#F4C542]">PRÓXIMAMENTE · ETAPA P2</span>
        <h2 class="text-lg font-extrabold text-[#0B1F3B]">Control presupuestario multi-obra en hoja de ruta V1.2</h2>
        <p class="text-sm text-[#64748B]">
            Este módulo permitirá definir techos mensuales por departamento u obra, alertas de consumo y reglas de aprobación escalonadas. Hoy ya puedes configurar <strong>departamentos</strong> y <strong>límites individuales de aprobación</strong> por usuario en Configuración.
        </p>
        <div class="pt-2">
            <a href="{{ route('portal.configuracion') }}"
               class="inline-flex items-center rounded-lg bg-[#F4C542] px-4 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                Configurar departamentos y aprobadores →
            </a>
        </div>
    </div>
@endcomponent

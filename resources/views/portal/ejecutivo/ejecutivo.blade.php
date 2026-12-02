@component('layouts.portal', [
    'title' => 'Mi ejecutivo',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Mi ejecutivo OBRAVA',
    'pageSubheading' => 'Atención comercial directa y coordinación de abastecimiento para tu empresa.',
])
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-[#CBD5E1] bg-white p-6 space-y-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Canal comercial asignado</h2>

            @if ($company->assignedExecutive)
                <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-4 space-y-1">
                    <p class="text-base font-extrabold text-[#0B1F3B]">{{ $company->assignedExecutive->name }}</p>
                    <p class="text-xs text-[#64748B]">Ejecutivo comercial B2B · OBRAVA.CL</p>
                    <p class="pt-2 font-mono text-xs text-[#0B1F3B]">{{ $company->assignedExecutive->email }}</p>
                    @if ($company->assignedExecutive->phone)
                        <p class="font-mono text-xs text-[#0B1F3B]">{{ $company->assignedExecutive->phone }}</p>
                    @endif
                </div>
            @else
                <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-4 space-y-2">
                    <p class="text-sm font-bold text-[#0B1F3B]">Mesa de Abastecimiento Empresas OBRAVA</p>
                    <p class="text-xs text-[#64748B]">
                        Atendemos tus requerimientos multi-ítem, homologación técnica y coordinación de entregas en Región Metropolitana.
                    </p>
                </div>
            @endif

            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('portal.cotizador') }}"
                   class="inline-flex items-center rounded-lg bg-[#F4C542] px-4 py-2.5 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                    Ingresar requerimiento →
                </a>
                <a href="{{ route('contacto') }}"
                   class="inline-flex items-center rounded-lg border border-[#CBD5E1] px-4 py-2.5 text-xs font-bold text-[#0B1F3B] hover:bg-[#F8FAFC]">
                    Formulario de contacto directo
                </a>
            </div>
        </section>

        <section class="rounded-lg border border-[#0B1F3B] bg-[#0B1F3B] p-6 text-white space-y-3">
            <span class="inline-flex rounded bg-[#F4C542] px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-[#0B1F3B]">OBRAVA Empresas</span>
            <h2 class="text-lg font-extrabold">Simplificamos tus compras.</h2>
            <p class="text-xs text-slate-200 leading-relaxed">
                ¿Tu constructora o industria necesita consolidar múltiples proveedores en una sola gestión documental y logística? Evaluamos junto a tu equipo un esquema de abastecimiento recurrente a medida, separando siempre la gestión profesional del costo real de los materiales.
            </p>
            <div class="pt-2">
                <a href="{{ route('empresas.info') }}" class="text-xs font-extrabold text-[#F4C542] underline hover:text-white">
                    Conocer alcance de OBRAVA Empresas →
                </a>
            </div>
        </section>
    </div>
@endcomponent

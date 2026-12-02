@php($aiActive = \App\Support\AiStatus::enabled())

@component('layouts.portal', [
    'title' => 'BRAVO · Asistente IA',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'BRAVO · Asistente de abastecimiento',
    'pageSubheading' => 'Consulta catálogo, órdenes y requerimientos con IA sobre datos reales de tu empresa.',
])
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div>
            @if ($aiActive)
                <livewire:bravo-chat />
            @else
                <div class="rounded-lg border border-[#F4C542] bg-white p-6">
                    <span class="inline-flex rounded bg-[#0B1F3B] px-2.5 py-1 font-mono text-[10px] font-bold uppercase text-[#F4C542]">IA en configuración</span>
                    <h2 class="mt-3 text-lg font-extrabold text-[#0B1F3B]">BRAVO todavía no tiene IA conectada</h2>
                    <p class="mt-2 text-sm text-[#64748B]">
                        El asistente conversacional se habilita cuando OBRAVA activa MiniMax. Mientras tanto, puedes usar el
                        <a href="{{ route('portal.cotizador') }}" class="font-bold text-[#0B1F3B] underline">Cotizador</a>
                        y la búsqueda del catálogo, que funcionan en modo determinístico.
                    </p>
                </div>
            @endif
        </div>

        <aside class="space-y-4">
            <div class="rounded-lg border border-[#CBD5E1] bg-white p-5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B]">Qué puede hacer BRAVO</h3>
                <ul class="mt-2 space-y-2 text-xs text-[#64748B]">
                    <li>• Buscar insumos por nombre, medida, marca o uso.</li>
                    <li>• Recomendar productos del catálogo con precio y stock reales.</li>
                    <li>• Resumir tus órdenes, cotizaciones y requerimientos.</li>
                    <li>• Guiarte para cargar un requerimiento o una planilla.</li>
                </ul>
            </div>

            <div class="rounded-lg border border-[#0B1F3B] bg-[#0B1F3B] p-5 text-white">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#F4C542]">Límites de seguridad</p>
                <ul class="mt-2 space-y-2 text-xs text-slate-200">
                    <li>• No revela costos internos, márgenes ni datos de otras empresas.</li>
                    <li>• No inventa precios, stock ni plazos.</li>
                    <li>• No reemplaza la validación comercial ni la emisión de DTE.</li>
                </ul>
            </div>

            <div class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-5 text-xs text-[#64748B]">
                <p class="font-bold text-[#0B1F3B]">Modelo</p>
                <p class="mt-1 font-mono">{{ \App\Support\AiStatus::model() }}</p>
                <p class="mt-1">Proveedor: {{ ucfirst(\App\Support\AiStatus::provider()) }}</p>
            </div>
        </aside>
    </div>
@endcomponent

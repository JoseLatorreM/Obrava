{{-- Franja de beneficios B2B --}}
<section id="beneficios" class="scroll-mt-36 border-b border-obrava-linea bg-white md:scroll-mt-32" aria-labelledby="beneficios-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 id="beneficios-title" class="sr-only">Beneficios de abastecer con OBRAVA.CL</h2>

        <ul class="grid grid-cols-1 divide-y divide-obrava-linea/80 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <li class="flex items-start gap-4 py-6 sm:px-6 sm:py-7 sm:first:pl-0 sm:last:pr-0">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-md bg-obrava-amarillo/25 text-obrava-azul" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="m12 2 9 5v10l-9 5-9-5V7z"/>
                        <path d="m3 7 9 5 9-5M12 12v10"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-extrabold text-obrava-azul">Un solo punto de abastecimiento</h3>
                    <p class="mt-1 text-xs leading-relaxed text-obrava-acero sm:text-[13px]">
                        @php($areaCount = $categories->count())
                        {{ $areaCount }} {{ $areaCount === 1 ? 'área industrial' : 'áreas industriales' }} para consolidar las compras de tu obra o empresa.
                    </p>
                </div>
            </li>

            <li class="flex items-start gap-4 py-6 sm:px-6 sm:py-7">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-md bg-obrava-amarillo/25 text-obrava-azul" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M7 3h10l4 4v14H3V3z"/>
                        <path d="M7 3v5h8M7 13h10M7 17h6"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-extrabold text-obrava-azul">Cotización a medida</h3>
                    <p class="mt-1 text-xs leading-relaxed text-obrava-acero sm:text-[13px]">
                        Productos de catálogo o un listado completo para revisar con el equipo comercial.
                    </p>
                </div>
            </li>

            <li class="flex items-start gap-4 py-6 sm:px-6 sm:py-7 sm:last:pr-0">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-md bg-obrava-amarillo/25 text-obrava-azul" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/>
                        <path d="M16 9h2a2 2 0 0 1 2 2v10M8 7h4M8 11h4M8 15h4M3 21h18"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-extrabold text-obrava-azul">Condiciones para empresas</h3>
                    <p class="mt-1 text-xs leading-relaxed text-obrava-acero sm:text-[13px]">
                        Acceso por RUT, usuarios por departamento y precios privados para empresas activas.
                    </p>
                </div>
            </li>
        </ul>
    </div>
</section>

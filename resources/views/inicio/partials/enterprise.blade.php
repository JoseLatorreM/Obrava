{{-- Resumen del programa B2B. Sin cifras ni estados demo. --}}
<section id="empresas-home" class="scroll-mt-28 border-b border-obrava-linea bg-white py-14 sm:py-16 md:scroll-mt-24" aria-labelledby="empresas-home-title">
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:items-center lg:gap-14 lg:px-8">
        <div class="lg:col-span-6">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-obrava-acero">OBRAVA Empresas</p>
            <h2 id="empresas-home-title" class="mt-3 text-3xl font-extrabold tracking-tight text-obrava-azul sm:text-4xl lg:text-5xl">
                Menos gestión.<br>
                <span class="text-obrava-acero">Más control.</span>
            </h2>
            <p class="mt-4 max-w-lg text-sm leading-relaxed text-obrava-acero sm:text-base">
                Una experiencia de compra pensada para equipos de adquisiciones: solicitudes, seguimiento y documentación en un solo lugar.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <x-button variant="primary" size="lg" :href="route('empresas.info')">Conocer el programa</x-button>
                <x-button variant="outline" size="lg" :href="route('login')">Ya tengo cuenta</x-button>
            </div>
        </div>

        <div class="lg:col-span-6">
            <div class="rounded-lg border border-obrava-linea bg-obrava-superficie p-6">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-obrava-acero">El programa incluye</h3>
                <ul class="mt-4 space-y-3">
                    @foreach ([
                        'Precios y condiciones privadas por empresa.',
                        'Usuarios y roles por departamento.',
                        'Cotizaciones, órdenes y documentos tributarios en el portal.',
                        'Seguimiento con ejecutivo comercial.',
                    ] as $item)
                        <li class="flex items-start gap-3 text-sm text-obrava-azul">
                            <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-obrava-amarillo/40 text-obrava-azul" aria-hidden="true">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <path d="m5 12 4 4 10-10"/>
                                </svg>
                            </span>
                            {{ $item }}
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 border-t border-obrava-linea pt-3 text-[11px] leading-relaxed text-obrava-acero">
                    El registro es por RUT y la habilitación de precios requiere verificación comercial.
                </p>
            </div>
        </div>
    </div>
</section>

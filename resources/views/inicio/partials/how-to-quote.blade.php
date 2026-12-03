{{-- Explica el flujo de cotización y cumple el ancla del menú. --}}
@php
    $siteSettings = app(\App\Settings\SiteSettings::class);
@endphp

<section id="como-cotizar" class="scroll-mt-36 border-b md:scroll-mt-32 border-obrava-linea bg-white py-14 sm:py-16" aria-labelledby="como-cotizar-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
            <div class="lg:col-span-5">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-acero">Cómo cotizar</p>
                <h2 id="como-cotizar-title" class="mt-2 text-3xl font-extrabold tracking-tight text-obrava-azul sm:text-4xl">
                    De tu lista a una propuesta clara.
                </h2>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-obrava-acero sm:text-base">
                    Cotiza productos del catálogo o envíanos un requerimiento completo. El equipo comercial revisa tu solicitud y consolida la oferta de proveedores.
                </p>

                <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('rfq.public.create') }}"
                       class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-obrava-azul px-5 py-3 text-sm font-bold text-white transition-colors hover:bg-obrava-azul-800">
                        Enviar requerimiento
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <a href="mailto:{{ $siteSettings->sales_email }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-md border border-obrava-linea px-5 py-3 text-sm font-bold text-obrava-azul transition-colors hover:border-obrava-azul">
                        Escribir a ventas
                    </a>
                </div>
            </div>

            <ol class="space-y-4 lg:col-span-7">
                <li class="flex gap-4 rounded-xl border border-obrava-linea bg-obrava-superficie p-5 sm:gap-5 sm:p-6">
                    <span class="font-mono text-lg font-semibold text-obrava-acero" aria-hidden="true">01</span>
                    <div>
                        <h3 class="text-base font-extrabold text-obrava-azul">Cuéntanos qué necesitas</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-obrava-acero">
                            Busca en el catálogo o comparte tu listado en texto, Excel/CSV o PDF, indicando cantidades y especificaciones.
                        </p>
                    </div>
                </li>

                <li class="flex gap-4 rounded-xl border border-obrava-linea bg-obrava-superficie p-5 sm:gap-5 sm:p-6">
                    <span class="font-mono text-lg font-semibold text-obrava-acero" aria-hidden="true">02</span>
                    <div>
                        <h3 class="text-base font-extrabold text-obrava-azul">Revisamos y cotizamos</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-obrava-acero">
                            Consolidamos oferta de proveedores y revisamos disponibilidad, plazos y condiciones de tu requerimiento.
                        </p>
                    </div>
                </li>

                <li class="flex gap-4 rounded-xl border border-obrava-linea bg-obrava-superficie p-5 sm:gap-5 sm:p-6">
                    <span class="font-mono text-lg font-semibold text-obrava-acero" aria-hidden="true">03</span>
                    <div>
                        <h3 class="text-base font-extrabold text-obrava-azul">Coordina el abastecimiento</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-obrava-acero">
                            Recibe tu propuesta y da seguimiento con el equipo comercial para abastecer tu obra u operación.
                        </p>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</section>

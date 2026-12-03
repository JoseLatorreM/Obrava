{{-- Hero de la home: mensaje, propuesta de valor y botones. --}}
@php
    $siteSettings = app(\App\Settings\SiteSettings::class);
@endphp

<section class="relative overflow-hidden bg-obrava-azul text-white" aria-labelledby="home-hero-title">
    <div class="ob-home-hero-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-24 top-10 h-72 w-72 rounded-full bg-obrava-amarillo/10 blur-3xl" aria-hidden="true"></div>

    <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-10">
            <div class="lg:col-span-7">
                <p class="inline-flex items-center gap-3 text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-amarillo">
                    <span class="h-px w-8 bg-obrava-amarillo" aria-hidden="true"></span>
                    Abastecimiento industrial B2B
                </p>

                <h1 id="home-hero-title" class="mt-5 text-[2.9rem] font-extrabold leading-[0.98] tracking-[-0.03em] text-white sm:text-6xl lg:text-[5.2rem]">
                    Compra. Cotiza.<br>
                    <span class="text-obrava-amarillo">Abastece.</span>
                </h1>

                <p class="mt-5 text-lg font-semibold text-white sm:text-xl">
                    Tu aliado de abastecimiento.
                </p>

                <p class="mt-3 max-w-xl text-sm leading-relaxed text-[#d5e0ea] sm:text-base">
                    Centralizamos herramientas, seguridad y EPP, pernos y fijaciones, consumibles, materiales y maquinaria para obras y empresas. Un solo lugar para cotizar y coordinar tu operación.
                </p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <a href="{{ route('catalogo') }}"
                       class="inline-flex min-h-12 items-center justify-center gap-2.5 rounded-md bg-obrava-amarillo px-6 py-3.5 text-sm font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600">
                        Explorar catálogo
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                    <a href="{{ route('rfq.public.create') }}"
                       class="inline-flex min-h-12 items-center justify-center gap-2.5 rounded-md border border-white/40 px-6 py-3.5 text-sm font-bold text-white transition-colors hover:border-white hover:bg-white/10">
                        Solicitar cotización
                    </a>
                </div>

                <p class="mt-7 flex max-w-xl items-start gap-2.5 text-xs leading-relaxed text-white/55">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11v5M12 7.5v.5"/>
                    </svg>
                    <span>{{ $siteSettings->delivery_notice }}</span>
                </p>
            </div>

            <div class="lg:col-span-5">
                <figure class="mx-auto max-w-lg">
                    @include('inicio.partials.hero-art')
                    <figcaption class="mt-3 text-right font-mono text-[10px] uppercase tracking-[0.16em] text-white/60">
                        Ilustración técnica · Catálogo industrial
                    </figcaption>
                </figure>
            </div>
        </div>
    </div>
</section>

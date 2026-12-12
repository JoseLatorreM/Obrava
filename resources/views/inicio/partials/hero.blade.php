@php
    $siteSettings = app(\App\Settings\SiteSettings::class);
@endphp

<section data-home-hero
         class="ob-home-hero relative overflow-hidden border-b-4 border-obrava-amarillo bg-obrava-azul text-white"
         aria-labelledby="home-hero-title">
    <div class="ob-home-hero-inner relative mx-auto grid w-full max-w-7xl grid-cols-1 px-4 sm:px-6 lg:grid-cols-[1.05fr_1fr] lg:px-8">
        <div class="ob-home-hero-copy relative z-10 max-w-2xl py-5 sm:py-12 lg:py-14 lg:pr-8">
            <p class="flex items-center gap-3 text-[10px] font-extrabold uppercase tracking-[0.18em] text-obrava-amarillo sm:text-[11px]">
                <span class="h-px w-8 bg-obrava-amarillo" aria-hidden="true"></span>
                Abastecimiento industrial B2B / Chile
            </p>

            <h1 id="home-hero-title"
                aria-label="Tu operación no se detiene. Nosotros tampoco."
                class="mt-4 text-[2.4rem] font-extrabold leading-[0.98] tracking-[-0.055em] text-white sm:text-[3.4rem] lg:text-[4.5rem] xl:text-[5rem]">
                <span aria-hidden="true" class="block">Tu operación</span>
                <span aria-hidden="true" class="block">no se detiene.</span>
                <span aria-hidden="true" class="block text-obrava-amarillo">Nosotros</span>
                <span aria-hidden="true" class="block text-obrava-amarillo">tampoco.</span>
            </h1>

            <p class="mt-4 max-w-lg text-sm leading-relaxed text-white/80 sm:text-base">
                Herramientas, protección y componentes para mantener tu operación en marcha. Encuentra lo que necesitas y prepara tu cotización con tu empresa.
            </p>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                <a href="{{ route('catalogo') }}"
                   class="inline-flex min-h-12 items-center justify-center gap-2.5 rounded-sm bg-obrava-amarillo px-6 py-3.5 text-sm font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600 active:scale-[0.99] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-obrava-amarillo">
                    Explorar catálogo
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                    </svg>
                </a>
                <a href="{{ route('rfq.public.create') }}"
                   class="inline-flex min-h-12 items-center justify-center rounded-sm border border-white/45 px-6 py-3.5 text-sm font-bold text-white transition-colors hover:border-white hover:bg-white/10 active:scale-[0.99] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    Solicitar cotización
                </a>
            </div>

            <p class="mt-6 hidden max-w-lg items-start gap-2.5 text-xs leading-relaxed text-white/60 sm:flex">
                <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v5M12 7.5v.5"/>
                </svg>
                <span>{{ $siteSettings->delivery_notice }}</span>
            </p>
        </div>

        <div class="ob-home-hero-art relative z-0 flex items-center justify-center lg:py-10">
            @include('inicio.partials.hero-art')
        </div>

        <span class="ob-home-hero-index" aria-hidden="true">01 / SISTEMA DE ABASTECIMIENTO</span>

        <a href="#areas"
           class="ob-home-hero-scroll">
            <span class="inline-flex h-9 w-9 items-center justify-center border border-white/35" aria-hidden="true">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M12 4v15m-6-6 6 6 6-6"/>
                </svg>
            </span>
            Desliza para explorar
        </a>
    </div>
</section>

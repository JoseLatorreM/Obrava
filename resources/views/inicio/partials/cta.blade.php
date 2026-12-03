{{-- Bloque de conversión con datos de contacto verificados en SiteSettings. --}}
@php
    $siteSettings = app(\App\Settings\SiteSettings::class);
    $phoneHref = preg_replace('/[^\d+]/', '', $siteSettings->contact_phone);
@endphp

<section class="bg-obrava-amarillo" aria-labelledby="cta-cotizar-title">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-14 lg:px-8">
        <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-azul/70">Requerimientos</p>
                <h2 id="cta-cotizar-title" class="mt-2 max-w-3xl text-3xl font-extrabold tracking-tight text-obrava-azul sm:text-4xl">
                    ¿Tienes un listado o un producto fuera de catálogo?
                </h2>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-obrava-azul/80 sm:text-base">
                    Envíanos tu detalle y el equipo comercial revisa la mejor forma de abastecer tu obra o empresa.
                </p>
            </div>

            <div class="flex flex-col gap-3 lg:col-span-4">
                <a href="{{ route('rfq.public.create') }}"
                   class="inline-flex min-h-12 items-center justify-center gap-2.5 rounded-md bg-obrava-azul px-5 py-3.5 text-sm font-extrabold text-white transition-colors hover:bg-obrava-azul-800">
                    Solicitar cotización
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                    </svg>
                </a>
                <a href="mailto:{{ $siteSettings->sales_email }}"
                   class="inline-flex min-h-12 items-center justify-center rounded-md border border-obrava-azul/40 px-5 py-3.5 text-sm font-bold text-obrava-azul transition-colors hover:border-obrava-azul hover:bg-obrava-azul/5">
                    {{ $siteSettings->sales_email }}
                </a>
            </div>
        </div>

        <div class="mt-9 flex flex-wrap gap-x-7 gap-y-2 border-t border-obrava-azul/20 pt-5 text-xs font-semibold text-obrava-azul/80">
            <span class="inline-flex items-center gap-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M3 6h18v12H3zM3 7l9 6 9-6"/>
                </svg>
                Ventas: <a href="mailto:{{ $siteSettings->sales_email }}" class="underline underline-offset-4 hover:text-obrava-azul">{{ $siteSettings->sales_email }}</a>
            </span>
            <span class="inline-flex items-center gap-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M5 3h4l2 5-2.5 1.5a12 12 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z"/>
                </svg>
                Teléfono: <a href="tel:{{ $phoneHref }}" class="underline underline-offset-4 hover:text-obrava-azul">{{ $siteSettings->contact_phone }}</a>
            </span>
            <span class="inline-flex items-center gap-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7v5l3 2"/>
                </svg>
                {{ $siteSettings->business_hours }}
            </span>
        </div>
    </div>
</section>

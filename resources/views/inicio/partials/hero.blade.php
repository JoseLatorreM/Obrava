{{-- Carrusel del hero: mensajes indexables, imagen de ambiente y controles accesibles. --}}
@php
    $siteSettings = app(\App\Settings\SiteSettings::class);

    $slides = [
        [
            'eyebrow' => 'Abastecimiento industrial B2B',
            'heading' => 'Compra. Cotiza.',
            'highlight' => 'Abastece.',
            'lead' => 'Tu aliado de abastecimiento.',
            'body' => 'Centralizamos herramientas, seguridad y EPP, pernos y fijaciones, consumibles, materiales y maquinaria para obras y empresas. Un solo lugar para cotizar y coordinar tu operación.',
            'points' => ['Catálogo multi-proveedor', 'Cotización formal', 'Facturación electrónica'],
            'primary' => ['label' => 'Explorar catálogo', 'url' => route('catalogo')],
            'secondary' => ['label' => 'Solicitar cotización', 'url' => route('rfq.public.create')],
            'image' => 'images/hero/abastecimiento-industrial.jpg',
            'alt' => 'Supervisor de obra con casco y guantes revisando una tablet frente a andamios industriales',
            'note' => true,
        ],
        [
            'eyebrow' => 'Catálogo multi-proveedor',
            'heading' => 'Un catálogo,',
            'highlight' => 'todos tus proveedores.',
            'lead' => null,
            'body' => 'Miles de productos de seguridad, ferretería, fijaciones y consumibles con stock y costos revalidados antes de emitir una cotización.',
            'points' => ['Seguridad y EPP', 'Pernos y fijaciones', 'Consumibles y materiales'],
            'primary' => ['label' => 'Ver catálogo', 'url' => route('catalogo')],
            'secondary' => ['label' => 'Conocer OBRAVA Empresas', 'url' => route('empresas.info')],
            'image' => 'images/hero/herramientas-epp.jpg',
            'alt' => 'Herramientas industriales, pernos, brocas y guantes de seguridad sobre una mesa de acero',
            'note' => false,
        ],
        [
            'eyebrow' => 'Cotización formal y DTE',
            'heading' => 'Cotiza, aprueba',
            'highlight' => 'y factura.',
            'lead' => null,
            'body' => 'Cotización versionada, orden de compra, factura electrónica y guía de despacho en un mismo flujo, con trazabilidad para tu empresa.',
            'points' => ['Cotización versionada', 'Orden de compra', 'Factura y guía de despacho'],
            'primary' => ['label' => 'Solicitar cotización', 'url' => route('rfq.public.create')],
            'secondary' => ['label' => 'Cómo funciona', 'url' => route('inicio').'#como-cotizar'],
            'image' => 'images/hero/cotizacion-dte.jpg',
            'alt' => 'Escritorio de compras con laptop, casco de seguridad y guantes frente a una ventana con contenedores portuarios',
            'note' => false,
        ],
        [
            'eyebrow' => 'Despacho coordinado',
            'heading' => 'De la cotización',
            'highlight' => 'a la obra.',
            'lead' => null,
            'body' => 'Despacho por zona, seguimiento y documentos tributarios disponibles en el portal de tu empresa. Coordinamos la entrega con tu operación.',
            'points' => ['Cobertura por zona', 'Seguimiento de despacho', 'Documentos en el portal'],
            'primary' => ['label' => 'Hablar con ventas', 'url' => route('contacto')],
            'secondary' => ['label' => 'Ver OBRAVA Empresas', 'url' => route('empresas.info')],
            'image' => 'images/hero/despacho-logistica.jpg',
            'alt' => 'Bodega industrial con estanterías, cajas y un montacargas al fondo',
            'note' => false,
        ],
    ];
@endphp

<section data-hero-carousel
         class="ob-hero-carousel text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-obrava-amarillo"
         role="region"
         aria-roledescription="carrusel"
         aria-label="Destacados de OBRAVA.CL"
         tabindex="0">
    <div class="ob-hero-slides">
        @foreach ($slides as $index => $slide)
            <article data-hero-slide
                     class="ob-hero-slide {{ $index === 0 ? 'is-active' : '' }}"
                     role="group"
                     aria-roledescription="diapositiva"
                     aria-label="{{ $index + 1 }} de {{ count($slides) }}"
                     aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                     @if ($index !== 0) inert @endif>
                <div class="absolute inset-0" aria-hidden="true">
                    <img src="{{ asset($slide['image']) }}"
                         alt="{{ $slide['alt'] }}"
                         width="1600"
                         height="900"
                         loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                         fetchpriority="{{ $index === 0 ? 'high' : 'auto' }}"
                         decoding="async"
                         class="h-full w-full object-cover object-[68%_center]">
                    <div class="absolute inset-0 bg-obrava-azul/20"></div>
                    <div class="absolute inset-0 bg-linear-to-r from-obrava-azul via-obrava-azul/95 to-obrava-azul/80 sm:via-obrava-azul/85 sm:to-obrava-azul/25"></div>
                    <div class="ob-home-hero-grid absolute inset-0 opacity-70"></div>
                </div>

                <div class="relative mx-auto flex min-h-[600px] max-w-7xl items-center px-4 py-14 sm:min-h-[640px] sm:px-6 sm:py-16 lg:min-h-[680px] lg:px-8">
                    <div class="w-full max-w-xl lg:max-w-[34rem]">
                        <p class="inline-flex items-center gap-3 text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-amarillo">
                            <span class="h-px w-8 bg-obrava-amarillo" aria-hidden="true"></span>
                            {{ $slide['eyebrow'] }}
                        </p>

                        @php($tag = $index === 0 ? 'h1' : 'h2')
                        <{{ $tag }} @if ($index === 0) id="home-hero-title" @endif class="mt-5 text-[2.35rem] font-extrabold leading-[1.02] tracking-[-0.03em] text-white sm:text-[3.4rem] lg:text-[4.4rem]">
                            {{ $slide['heading'] }}<br>
                            <span class="text-obrava-amarillo">{{ $slide['highlight'] }}</span>
                        </{{ $tag }}>

                        @if ($slide['lead'])
                            <p class="mt-4 text-lg font-semibold text-white sm:text-xl">{{ $slide['lead'] }}</p>
                        @endif

                        <p class="mt-3 max-w-xl text-sm leading-relaxed text-[#cfdbe7] sm:text-base">
                            {{ $slide['body'] }}
                        </p>

                        <ul class="mt-6 flex flex-wrap gap-2">
                            @foreach ($slide['points'] as $point)
                                <li class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/5 px-3 py-1.5 text-[11px] font-semibold text-white/80">
                                    <svg class="h-3 w-3 text-obrava-amarillo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                                        <path d="m5 12 4 4 10-10"/>
                                    </svg>
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <a href="{{ $slide['primary']['url'] }}"
                               class="inline-flex min-h-12 items-center justify-center gap-2.5 rounded-md bg-obrava-amarillo px-6 py-3.5 text-sm font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-obrava-amarillo">
                                {{ $slide['primary']['label'] }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                                </svg>
                            </a>
                            <a href="{{ $slide['secondary']['url'] }}"
                               class="inline-flex min-h-12 items-center justify-center rounded-md border border-white/40 px-6 py-3.5 text-sm font-bold text-white transition-colors hover:border-white hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                                {{ $slide['secondary']['label'] }}
                            </a>
                        </div>

                        @if ($slide['note'])
                            <p class="mt-6 flex max-w-xl items-start gap-2.5 text-xs leading-relaxed text-white/65">
                                <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 11v5M12 7.5v.5"/>
                                </svg>
                                <span>{{ $siteSettings->delivery_notice }}</span>
                            </p>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="relative z-20 border-t border-white/15 bg-obrava-azul">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="flex items-center gap-4">
                <span class="font-mono text-[11px] tracking-widest text-white/60">
                    <span data-hero-current>01</span> / {{ str_pad((string) count($slides), 2, '0', STR_PAD_LEFT) }}
                </span>

                <div class="flex items-center gap-1.5" role="group" aria-label="Ir a una diapositiva">
                    @foreach ($slides as $index => $slide)
                        <button type="button"
                                data-hero-dot
                                class="ob-hero-dot h-1.5 w-1.5 rounded-full bg-white/35 transition-all {{ $index === 0 ? 'is-active' : '' }}"
                                aria-label="Ir a la diapositiva {{ $index + 1 }}"
                                aria-current="{{ $index === 0 ? 'true' : 'false' }}"></button>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="button"
                        data-hero-pause
                        data-paused="false"
                        aria-pressed="false"
                        aria-label="Pausar carrusel"
                        class="grid h-10 w-10 place-items-center rounded-md border border-white/25 text-white transition-colors hover:border-white hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <svg data-pause-icon class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <rect x="6" y="4" width="4" height="16" rx="1"/>
                        <rect x="14" y="4" width="4" height="16" rx="1"/>
                    </svg>
                    <svg data-play-icon class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                </button>

                <button type="button"
                        data-hero-prev
                        aria-label="Diapositiva anterior"
                        class="grid h-10 w-10 place-items-center rounded-md border border-white/25 text-white transition-colors hover:border-white hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M19 12H5m5-5-5 5 5 5"/>
                    </svg>
                </button>
                <button type="button"
                        data-hero-next
                        aria-label="Siguiente diapositiva"
                        class="grid h-10 w-10 place-items-center rounded-md border border-white/25 text-white transition-colors hover:border-white hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <p data-hero-live class="sr-only" aria-live="off"></p>
</section>

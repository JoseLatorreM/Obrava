@php
    $siteSettings = app(\App\Settings\SiteSettings::class);

    $scenes = [
        [
            'id' => 'continuidad',
            'label' => 'Continuidad operacional',
            'heading' => 'h1',
            'lines' => [
                ['text' => 'Tu operación', 'accent' => false],
                ['text' => 'no se detiene.', 'accent' => false],
                ['text' => 'Nosotros', 'accent' => true],
                ['text' => 'tampoco.', 'accent' => true],
            ],
            'description' => 'Soluciones de abastecimiento industrial para mantener tu operación en movimiento.',
            'actions' => [
                ['label' => 'Explorar catálogo', 'url' => route('catalogo'), 'primary' => true],
                ['label' => 'Solicitar cotización', 'url' => route('rfq.public.create'), 'primary' => false],
            ],
            'gif' => 'media/hero/continuidad.gif',
            'poster' => 'media/hero/continuidad-poster.webp',
            'poster_small' => 'media/hero/continuidad-poster-800.webp',
            'poster_jpg' => 'media/hero/continuidad-poster.jpg',
            'poster_jpg_small' => 'media/hero/continuidad-poster-800.jpg',
        ],
        [
            'id' => 'abastecimiento',
            'label' => 'Abastecimiento industrial',
            'heading' => 'h2',
            'lines' => [
                ['text' => 'Todo lo que tu', 'accent' => false],
                ['text' => 'industria necesita.', 'accent' => false],
                ['text' => 'En un solo lugar.', 'accent' => false],
            ],
            'description' => 'Encuentra herramientas, equipamiento y suministros para las necesidades de tu operación.',
            'actions' => [
                ['label' => 'Explorar categorías', 'url' => route('inicio').'#areas', 'primary' => true],
                ['label' => 'Ver productos', 'url' => route('catalogo'), 'primary' => false],
            ],
            'gif' => null,
            'poster' => 'media/hero/abastecimiento-poster.webp',
            'poster_small' => 'media/hero/abastecimiento-poster-800.webp',
            'poster_jpg' => 'media/hero/abastecimiento-poster.jpg',
            'poster_jpg_small' => 'media/hero/abastecimiento-poster-800.jpg',
        ],
        [
            'id' => 'seguridad',
            'label' => 'Seguridad y productividad',
            'heading' => 'h2',
            'lines' => [
                ['text' => 'El trabajo bien hecho', 'accent' => false],
                ['text' => 'comienza con lo correcto.', 'accent' => false],
            ],
            'description' => 'Equipamiento y soluciones para trabajar con seguridad, precisión y eficiencia.',
            'actions' => [
                ['label' => 'Ver equipamiento', 'url' => route('categoria.show', 'seguridad-industrial'), 'primary' => true],
                ['label' => 'Solicitar asesoría', 'url' => route('contacto'), 'primary' => false],
            ],
            'gif' => 'media/hero/seguridad.gif',
            'poster' => 'media/hero/seguridad-poster.webp',
            'poster_small' => 'media/hero/seguridad-poster-800.webp',
            'poster_jpg' => 'media/hero/seguridad-poster.jpg',
            'poster_jpg_small' => 'media/hero/seguridad-poster-800.jpg',
        ],
    ];
@endphp

<section data-home-hero
         data-hero-duration="7500"
         class="ob-hero relative isolate flex min-h-[100svh] flex-col justify-end overflow-hidden bg-obrava-azul text-white"
         aria-label="OBRAVA.CL — Abastecimiento industrial para empresas y obras">

    <div class="ob-hero__media" aria-hidden="true">
        @foreach ($scenes as $index => $scene)
            <div class="ob-hero__scene {{ $index === 0 ? 'is-active' : '' }}"
                 data-hero-media="{{ $index }}">
                <picture class="ob-hero__picture">
                    <source type="image/webp"
                            srcset="{{ asset($scene['poster_small']) }} 800w, {{ asset($scene['poster']) }} 1600w"
                            sizes="100vw">
                    <img src="{{ asset($scene['poster_jpg']) }}"
                         srcset="{{ asset($scene['poster_jpg_small']) }} 800w, {{ asset($scene['poster_jpg']) }} 1600w"
                         sizes="100vw"
                         alt=""
                         width="1600"
                         height="900"
                         class="ob-hero__poster"
                         loading="eager"
                         fetchpriority="{{ $index === 0 ? 'high' : 'low' }}"
                         decoding="async">
                </picture>

                @if ($scene['gif'])
                    <span class="ob-hero__gif"
                          data-src="{{ asset($scene['gif']) }}"
                          aria-hidden="true"></span>
                @endif
            </div>
        @endforeach
    </div>

    <div class="ob-hero__scrim" aria-hidden="true"></div>
    <div class="ob-hero__grain" aria-hidden="true"></div>

    <div class="ob-hero__inner relative z-10 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="ob-hero__copy">
            <p class="ob-hero__eyebrow">
                <span class="ob-hero__eyebrow-line" aria-hidden="true"></span>
                Abastecimiento industrial B2B / Chile
            </p>

            <div class="ob-hero__stack">
                @foreach ($scenes as $index => $scene)
                    <div class="ob-hero__slide {{ $index === 0 ? 'is-active' : '' }}"
                         data-hero-slide="{{ $index }}"
                         data-hero-label="{{ $scene['label'] }}"
                         @if ($index !== 0) inert aria-hidden="true" @else aria-hidden="false" @endif>
                        <{{ $scene['heading'] }} @if ($scene['heading'] === 'h1') id="home-hero-title" @endif
                            class="ob-hero__title">
                            @foreach ($scene['lines'] as $lineIndex => $line)
                                <span class="ob-hero__line">
                                    <span class="ob-hero__line-inner {{ $line['accent'] ? 'is-accent' : '' }}"
                                          style="--hero-line-delay: {{ 60 + ($lineIndex * 70) }}ms">{{ $line['text'] }}</span>
                                </span>
                            @endforeach
                        </{{ $scene['heading'] }}>

                        <p class="ob-hero__description" style="--hero-reveal-delay: 340ms">
                            {{ $scene['description'] }}
                        </p>

                        <div class="ob-hero__actions" style="--hero-reveal-delay: 430ms">
                            @foreach ($scene['actions'] as $action)
                                <a href="{{ $action['url'] }}"
                                   class="ob-hero__action {{ $action['primary'] ? 'ob-hero__action--primary' : 'ob-hero__action--secondary' }}">
                                    {{ $action['label'] }}
                                    @if ($action['primary'])
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                                        </svg>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="ob-hero__footer mx-auto flex w-full max-w-7xl items-end justify-between gap-4 px-4 sm:px-6 lg:px-8">
        <div class="min-w-0">
            <p class="ob-hero__scene-label">
                <span data-hero-scene-number>01</span>
                <span class="ob-hero__scene-dash" aria-hidden="true">—</span>
                <span data-hero-scene-label>{{ $scenes[0]['label'] }}</span>
            </p>

            <a href="#areas" class="ob-hero__scroll" aria-label="Ir a las áreas de abastecimiento">
                <span class="ob-hero__scroll-box" aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 4v15m-6-6 6 6 6-6"/>
                    </svg>
                </span>
                <span class="hidden sm:inline">Desliza para explorar</span>
            </a>
        </div>

        <div class="ob-hero__controls" role="group" aria-label="Controles del carrusel de portada">
            <button type="button" data-hero-prev class="ob-hero__control" aria-label="Escena anterior">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M19 12H5m5 5-5-5 5-5"/>
                </svg>
            </button>

            <button type="button" data-hero-toggle class="ob-hero__control" aria-label="Pausar carrusel" aria-pressed="false">
                <svg data-hero-icon-pause class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <rect x="7" y="5" width="3.5" height="14" rx="0.5"/>
                    <rect x="13.5" y="5" width="3.5" height="14" rx="0.5"/>
                </svg>
                <svg data-hero-icon-play class="hidden h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M8 5.5v13l11-6.5z"/>
                </svg>
            </button>

            <button type="button" data-hero-next class="ob-hero__control" aria-label="Escena siguiente">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </button>

            <p class="ob-hero__counter" aria-hidden="true">
                <span data-hero-current>01</span><span class="ob-hero__counter-total">/ {{ str_pad((string) count($scenes), 2, '0', STR_PAD_LEFT) }}</span>
            </p>
        </div>
    </div>

    <div class="ob-hero__progress" aria-hidden="true">
        @foreach ($scenes as $index => $scene)
            <span class="ob-hero__progress-track">
                <span class="ob-hero__progress-fill" data-hero-progress="{{ $index }}"></span>
            </span>
        @endforeach
    </div>

    <p class="sr-only">
        Portada con tres escenas: continuidad operacional, abastecimiento industrial y seguridad.
        Usa los controles para avanzar, retroceder o pausar. {{ $siteSettings->delivery_notice }}
    </p>
</section>

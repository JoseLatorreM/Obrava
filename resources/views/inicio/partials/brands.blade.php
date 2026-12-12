{{-- Marcas con copy propio y productos activos. Sin precios ni claims inventados. --}}
<section id="marcas" class="scroll-mt-36 border-b border-obrava-linea bg-white py-14 sm:py-16 md:scroll-mt-32" aria-labelledby="marcas-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-acero">Marcas</p>
                <h2 id="marcas-title" class="mt-2 text-3xl font-extrabold tracking-tight text-obrava-azul sm:text-4xl">
                    Marcas disponibles para tu operación.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-obrava-acero sm:text-base">
                    Trabajamos con marcas de herramientas, seguridad, fijaciones y consumibles. Revisa sus productos o pide una alternativa equivalente.
                </p>
            </div>

            <a href="{{ route('catalogo') }}"
               class="inline-flex w-fit items-center gap-2 text-sm font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4 transition-colors hover:text-obrava-azul-800">
                Explorar catálogo
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </a>
        </div>

        <ul class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            @foreach ($brands as $brand)
                @php
                    $logoPath = $brand->logo_path;
                    $logoUrl = null;

                    if (is_string($logoPath) && $logoPath !== '') {
                        $logoUrl = \App\Support\MediaUrl::isHttp($logoPath)
                            ? (\App\Support\MediaUrl::isOwn($logoPath) ? $logoPath : null)
                            : (is_file(public_path($logoPath)) ? asset($logoPath) : null);
                    }

                    // Convención versionada: public/images/brands/{slug}.{ext}
                    if (! $logoUrl) {
                        foreach (['svg', 'png', 'webp', 'jpg', 'jpeg'] as $extension) {
                            $candidate = 'images/brands/'.$brand->slug.'.'.$extension;

                            if (is_file(public_path($candidate))) {
                                $logoUrl = asset($candidate);
                                break;
                            }
                        }
                    }
                @endphp

                <li>
                    <a href="{{ route('marca.show', $brand->slug) }}"
                       class="group flex h-full items-center justify-between gap-3 rounded-lg border border-obrava-linea bg-white p-4 transition-colors hover:border-obrava-azul hover:bg-obrava-superficie focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-obrava-azul">
                        <span class="min-w-0">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}"
                                     alt="{{ $brand->name }}"
                                     loading="lazy"
                                     decoding="async"
                                     class="max-h-12 w-auto max-w-[11rem] object-contain">
                            @else
                                <span class="block truncate text-sm font-extrabold text-obrava-azul group-hover:text-obrava-azul-800">
                                    {{ $brand->name }}
                                </span>
                            @endif
                            <span class="mt-1 block font-mono text-[11px] font-medium text-obrava-acero">
                                {{ $brand->products_count }} {{ $brand->products_count === 1 ? 'producto' : 'productos' }}
                            </span>
                        </span>

                        <svg class="h-4 w-4 shrink-0 text-obrava-acero transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-obrava-azul" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- Sectores de uso. Copy descriptivo, sin cifras ni certificaciones inventadas. --}}
@php
    $industries = [
        ['name' => 'Minería', 'description' => 'Insumos, EPP y consumibles para faenas y mantención.', 'icon' => 'mine'],
        ['name' => 'Construcción', 'description' => 'Herramientas, fijaciones, seguridad y materiales para obra.', 'icon' => 'construction'],
        ['name' => 'Manufactura', 'description' => 'Herramientas, abrasivos e insumos para producción y mantenimiento.', 'icon' => 'factory'],
        ['name' => 'Logística', 'description' => 'Equipos, embalaje y consumibles para bodega y transporte.', 'icon' => 'truck'],
        ['name' => 'Energía e infraestructura', 'description' => 'Equipamiento y seguridad para instalaciones y terreno.', 'icon' => 'energy'],
        ['name' => 'Servicios generales', 'description' => 'Aseo, higiene y consumibles para la operación diaria.', 'icon' => 'services'],
    ];
@endphp

<section id="industrias" class="scroll-mt-36 border-b border-obrava-linea bg-obrava-superficie py-14 sm:py-16 md:scroll-mt-32" aria-labelledby="industrias-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-4">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-acero">Sectores</p>
                <h2 id="industrias-title" class="mt-2 text-3xl font-extrabold tracking-tight text-obrava-azul sm:text-4xl">
                    Abastecimiento según tu operación.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-obrava-acero sm:text-base">
                    El catálogo cubre insumos y equipamiento para distintos tipos de faena. Cuéntanos qué necesitas y armamos el requerimiento.
                </p>
                <a href="{{ route('rfq.public.create', ['source' => 'industrias']) }}"
                   class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-md bg-obrava-azul px-5 py-3 text-sm font-bold text-white transition-colors hover:bg-obrava-azul-800">
                    Solicitar cotización
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                    </svg>
                </a>
            </div>

            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:col-span-8">
                @foreach ($industries as $industry)
                    <li class="flex items-start gap-3 rounded-lg border border-obrava-linea bg-white p-5">
                        <span class="mt-0.5 grid h-10 w-10 shrink-0 place-items-center rounded-md bg-obrava-amarillo/25 text-obrava-azul" aria-hidden="true">
                            @switch($industry['icon'])
                                @case('mine')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 20h18M5 20l4-9 4 3 3-7 3 13"/><path d="m9 11 1.5-3 3.5 2.5"/></svg>
                                    @break
                                @case('construction')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 21V8l8-5 8 5v13"/><path d="M9 21v-7h6v7"/><path d="M9 11h.01M15 11h.01"/></svg>
                                    @break
                                @case('factory')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 21V9l6 3V9l6 3V6h6v15z"/><path d="M7 17h.01M12 17h.01M17 17h.01"/></svg>
                                    @break
                                @case('truck')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 16V8h10l3 4h5v4"/><path d="M3 16h1.5M9.5 16h5M18.5 16H21"/><circle cx="6.5" cy="17.5" r="1.6"/><circle cx="16.5" cy="17.5" r="1.6"/></svg>
                                    @break
                                @case('energy')
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m13 2-8 11h6l-1 9 8-11h-6z"/></svg>
                                    @break
                                @default
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="8" cy="8" r="2.5"/><circle cx="16" cy="8" r="2.5"/><path d="M3 20v-1a5 5 0 0 1 10 0v1M11 20v-1a5 5 0 0 1 10 0v1"/></svg>
                            @endswitch
                        </span>
                        <div>
                            <h3 class="text-sm font-extrabold text-obrava-azul">{{ $industry['name'] }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-obrava-acero">{{ $industry['description'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>

{{-- Áreas V4.3: acceso por categoría con conteo real de productos activos. --}}
@php
    $totalAreas = $categories->count();
@endphp

<section id="areas" class="scroll-mt-36 border-b border-obrava-linea bg-white py-14 sm:py-16 md:scroll-mt-32" aria-labelledby="areas-title">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-obrava-acero">Áreas de abastecimiento</p>
                <h2 id="areas-title" class="mt-2 text-3xl font-extrabold tracking-tight text-obrava-azul sm:text-4xl">
                    Explora por área industrial.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-obrava-acero sm:text-base">
                    {{ $totalAreas }} áreas del catálogo V4.3. Entra a la que necesitas o busca por nombre, código o marca.
                </p>
            </div>

            <a href="{{ route('catalogo') }}"
               class="inline-flex w-fit items-center gap-2 text-sm font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4 transition-colors hover:text-obrava-azul-800">
                Ver catálogo completo
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </a>
        </div>

        <ul class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            @foreach ($categories as $category)
                @php($count = (int) ($categoryProductCounts[$category->id] ?? 0))
                <li>
                    <a href="{{ route('categoria.show', $category->slug) }}"
                       class="group flex h-full items-start gap-3 rounded-lg border border-obrava-linea bg-white p-5 transition-colors hover:border-obrava-azul hover:bg-obrava-superficie focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-obrava-azul">
                        <x-category-icon :slug="$category->slug" class="mt-0.5 h-8 w-8 shrink-0 text-obrava-azul/80" />

                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-extrabold leading-snug text-obrava-azul group-hover:text-obrava-azul-800">
                                {{ $category->name }}
                            </span>
                            <span class="mt-1 block font-mono text-[11px] font-medium text-obrava-acero">
                                {{ $count === 0 ? 'Sin productos publicados' : $count.' '.($count === 1 ? 'producto' : 'productos') }}
                            </span>
                        </span>

                        <svg class="mt-1 h-4 w-4 shrink-0 text-obrava-acero transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-obrava-azul" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>

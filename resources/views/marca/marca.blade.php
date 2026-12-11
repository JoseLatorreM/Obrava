@extends('layouts.app', ['seo' => $seo])

@section('content')
    <div class="bg-obrava-azul text-white py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-white/70 mb-2 flex flex-wrap items-center gap-2" aria-label="Migas de pan">
                <a href="{{ route('inicio') }}" class="hover:text-obrava-amarillo">Inicio</a>
                <span>/</span>
                <a href="{{ route('catalogo') }}" class="hover:text-obrava-amarillo">Catálogo</a>
                <span>/</span>
                <span class="text-obrava-amarillo font-bold">{{ $brand->name }}</span>
            </nav>
            <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-obrava-amarillo">{{ $copy['tagline'] }}</p>
            <h1 class="mt-2 text-3xl sm:text-4xl font-extrabold text-white">{{ $brand->name }}</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">
                {{ $products->total() }} productos disponibles para cotizar con tu empresa.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 space-y-10">
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-3" aria-labelledby="marca-copy">
            <div class="lg:col-span-2 space-y-3">
                <h2 id="marca-copy" class="text-xl font-extrabold text-obrava-azul">Sobre {{ $brand->name }}</h2>
                @foreach ($copy['intro'] as $paragraph)
                    <p class="text-sm leading-relaxed text-obrava-acero">{{ $paragraph }}</p>
                @endforeach
            </div>

            <div class="rounded-[10px] border border-obrava-linea bg-obrava-superficie p-5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-obrava-azul">Qué revisar al comprar</h3>
                <ul class="mt-3 space-y-2">
                    @foreach ($copy['highlights'] as $highlight)
                        <li class="flex gap-2 text-sm text-obrava-azul/90">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                            <span>{{ $highlight }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section aria-labelledby="marca-productos">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 id="marca-productos" class="text-xl font-extrabold text-obrava-azul">Productos {{ $brand->name }}</h2>
                    <p class="mt-1 text-sm text-obrava-acero">Precios privados para empresas. Solicita cotización formal.</p>
                </div>

                @if ($categories->isNotEmpty())
                    <form method="GET" action="{{ route('marca.show', $brand->slug) }}" class="flex items-end gap-2">
                        <div>
                            <label for="marca-categoria" class="block text-xs font-bold text-obrava-azul">Filtrar por categoría</label>
                            <select id="marca-categoria" name="categoria" onchange="this.form.submit()"
                                    class="mt-1 rounded-md border border-obrava-linea bg-white px-3 py-2 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none">
                                <option value="">Todas las categorías</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->slug }}" @selected($selectedCategory?->id === $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <noscript>
                            <button type="submit" class="rounded-md border border-obrava-linea px-3 py-2 text-sm font-bold text-obrava-azul">Filtrar</button>
                        </noscript>
                    </form>
                @endif
            </div>

            @if ($selectedCategory)
                <p class="mt-3 text-xs text-obrava-acero">
                    Mostrando {{ $products->total() }} productos en {{ $selectedCategory->name }}.
                    <a href="{{ route('marca.show', $brand->slug) }}" class="font-semibold text-obrava-azul underline">Quitar filtro</a>
                </p>
            @endif

            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $products->links() }}
            </div>
        </section>

        <section class="rounded-[10px] border border-obrava-linea bg-obrava-azul p-8 text-white">
            <h2 class="text-2xl font-extrabold">¿Buscas un producto {{ $brand->name }} que no aparece?</h2>
            <p class="mt-2 max-w-2xl text-sm text-white/80">Envía tu listado y lo buscamos con nuestros proveedores. También podemos cotizar alternativas equivalentes.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <x-button variant="primary" size="lg" :href="route('rfq.public.create')">Enviar requerimiento</x-button>
                <x-button variant="outline" size="lg" :href="route('contacto')" class="!border-white !text-white hover:!bg-white hover:!text-obrava-azul">Hablar con ventas</x-button>
            </div>
        </section>
    </div>
@endsection

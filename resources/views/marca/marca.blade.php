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
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white">Productos {{ $brand->name }}</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">
                {{ $products->total() }} productos de {{ $brand->name }} disponibles para cotizar con tu empresa.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $products->links() }}
        </div>
    </div>
@endsection

@extends('layouts.app', ['title' => $category->name])

@section('content')
    <div class="bg-obrava-azul text-white py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-white/70 mb-2 flex items-center gap-2">
                <a href="{{ route('inicio') }}" class="hover:text-obrava-amarillo">Inicio</a>
                <span>/</span>
                <a href="{{ route('catalogo') }}" class="hover:text-obrava-amarillo">Catálogo</a>
                <span>/</span>
                <span class="text-obrava-amarillo font-bold">{{ $category->name }}</span>
            </nav>
            <h1 class="text-3xl font-extrabold text-white">{{ $category->name }}</h1>
            @if ($category->description)
                <p class="text-sm text-white/80 mt-2 max-w-2xl">{{ $category->description }}</p>
            @endif
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        @if ($category->children->isNotEmpty())
            <div class="flex flex-wrap gap-2">
                @foreach ($category->children as $child)
                    <a href="{{ route('categoria.show', $child->slug) }}"
                       class="rounded-md border border-obrava-linea bg-obrava-niebla px-3.5 py-2 text-xs font-bold text-obrava-azul hover:border-obrava-azul transition">
                        {{ $child->name }}
                    </a>
                @endforeach
            </div>
        @endif

        <livewire:catalog-browser :fixed-category-id="$category->id" />
    </div>
@endsection

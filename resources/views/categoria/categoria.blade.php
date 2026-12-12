@extends('layouts.app', ['seo' => $seo])

@section('content')
    <x-page-hero
        eyebrow="Área de catálogo"
        title="{{ $category->name }}"
        :description="$category->description"
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Catálogo', 'url' => route('catalogo')],
            ['label' => $category->name],
        ]"
    />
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

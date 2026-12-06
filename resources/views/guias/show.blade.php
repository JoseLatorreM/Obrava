@extends('layouts.app', ['seo' => $seo])

@section('content')
    <div class="bg-obrava-azul text-white py-10 reticula-tecnica">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav class="text-xs text-white/70 mb-2 flex flex-wrap items-center gap-2" aria-label="Migas de pan">
                <a href="{{ route('inicio') }}" class="hover:text-obrava-amarillo">Inicio</a>
                <span>/</span>
                <a href="{{ route('guias.index') }}" class="hover:text-obrava-amarillo">Guías</a>
                <span>/</span>
                <span class="text-obrava-amarillo font-bold">{{ $guide['title'] }}</span>
            </nav>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white">{{ $guide['title'] }}</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">{{ $guide['summary'] }}</p>
        </div>
    </div>

    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 py-12">
        <ol class="space-y-5">
            @foreach ($guide['steps'] as $index => $step)
                <li class="flex gap-4 rounded-[8px] border border-obrava-linea bg-white p-5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-obrava-azul font-mono text-sm font-bold text-white">
                        {{ $index + 1 }}
                    </span>
                    <p class="text-sm leading-relaxed text-obrava-azul">{{ $step }}</p>
                </li>
            @endforeach
        </ol>

        <div class="mt-10 rounded-[8px] border border-obrava-amarillo bg-obrava-amarillo-50 p-6">
            <p class="text-sm font-semibold text-obrava-azul">¿Listo para avanzar?</p>
            <a href="{{ route($guide['cta_route']) }}"
               class="mt-3 inline-flex items-center rounded-md bg-obrava-azul px-4 py-2.5 text-sm font-bold text-white hover:bg-obrava-azul/90">
                {{ $guide['cta_label'] }}
            </a>
        </div>

        <p class="mt-8 text-sm text-obrava-acero">
            <a href="{{ route('guias.index') }}" class="font-semibold text-obrava-azul hover:underline">← Volver a todas las guías</a>
        </p>
    </div>
@endsection

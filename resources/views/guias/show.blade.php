@extends('layouts.app', ['seo' => $seo])

@php
    $hasSections = ($guide['sections'] ?? []) !== [];
    $hasIntro = ($guide['intro'] ?? []) !== [];
    $steps = $guide['steps'] ?? [];
    $faq = $guide['faq'] ?? [];
@endphp

@section('content')
    <x-page-hero
        eyebrow="Guía técnica"
        title="{{ $guide['title'] }}"
        description="{{ $guide['summary'] }}"
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Guías', 'url' => route('guias.index')],
            ['label' => $guide['title']],
        ]"
    >
        <x-slot:meta>
            Actualizado el {{ \Carbon\Carbon::parse($updatedAt)->format('d/m/Y') }} · {{ $guide['reading_minutes'] ?? 4 }} min de lectura
        </x-slot:meta>
    </x-page-hero>
    </div>

    <article class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 py-12">
        @if ($hasIntro)
            <div class="space-y-4">
                @foreach ($guide['intro'] as $paragraph)
                    <p class="text-base leading-relaxed text-obrava-azul/90">{{ $paragraph }}</p>
                @endforeach
            </div>
        @endif

        @if ($hasSections)
            <div class="mt-10 space-y-10">
                @foreach ($guide['sections'] as $section)
                    <section>
                        <h2 class="text-xl font-extrabold text-obrava-azul">{{ $section['title'] }}</h2>

                        <div class="mt-3 space-y-3">
                            @foreach (($section['paragraphs'] ?? []) as $paragraph)
                                <p class="text-sm leading-relaxed text-obrava-azul/90">{{ $paragraph }}</p>
                            @endforeach

                            @if (($section['bullets'] ?? []) !== [])
                                <ul class="mt-3 space-y-2 rounded-[8px] border border-obrava-linea bg-obrava-superficie p-4">
                                    @foreach ($section['bullets'] as $bullet)
                                        <li class="flex gap-2 text-sm text-obrava-azul/90">
                                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                                            <span>{{ $bullet }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if (($section['table'] ?? []) !== [])
                                <div class="mt-4 overflow-x-auto rounded-[8px] border border-obrava-linea">
                                    <table class="min-w-full text-sm">
                                        <thead class="bg-obrava-azul text-white">
                                            <tr>
                                                @foreach ($section['table']['headers'] as $header)
                                                    <th scope="col" class="px-4 py-2.5 text-left text-xs font-bold uppercase tracking-wider">
                                                        {{ $header }}
                                                    </th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-obrava-linea bg-white">
                                            @foreach ($section['table']['rows'] as $row)
                                                <tr>
                                                    @foreach ($row as $cell)
                                                        <td class="px-4 py-2.5 text-obrava-azul/90">{{ $cell }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        @endif

        @if ($steps !== [])
            <section class="mt-10" aria-labelledby="checklist">
                <h2 id="checklist" class="text-xl font-extrabold text-obrava-azul">{{ $hasSections ? 'Checklist rápido' : 'Paso a paso' }}</h2>
                <ol class="mt-4 space-y-4">
                    @foreach ($steps as $index => $step)
                        <li class="flex gap-4 rounded-[8px] border border-obrava-linea bg-white p-5">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-obrava-azul font-mono text-sm font-bold text-white">
                                {{ $index + 1 }}
                            </span>
                            <p class="text-sm leading-relaxed text-obrava-azul">{{ $step }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if ($faq !== [])
            <section class="mt-10" aria-labelledby="preguntas">
                <h2 id="preguntas" class="text-xl font-extrabold text-obrava-azul">Preguntas frecuentes</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($faq as $item)
                        <details class="rounded-[8px] border border-obrava-linea bg-white px-5 py-4">
                            <summary class="cursor-pointer list-none text-sm font-bold text-obrava-azul">{{ $item['question'] }}</summary>
                            <p class="mt-2 text-sm leading-relaxed text-obrava-acero">{{ $item['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="mt-10 rounded-[8px] border border-obrava-amarillo bg-obrava-amarillo-50 p-6">
            <p class="text-sm font-semibold text-obrava-azul">¿Listo para avanzar?</p>
            <a href="{{ route($guide['cta_route']) }}"
               class="mt-3 inline-flex items-center rounded-md bg-obrava-azul px-4 py-2.5 text-sm font-bold text-white hover:bg-obrava-azul/90">
                {{ $guide['cta_label'] }}
            </a>
        </div>

        @if ($related !== [])
            <section class="mt-10 border-t border-obrava-linea pt-6">
                <h2 class="text-lg font-extrabold text-obrava-azul">Guías relacionadas</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($related as $item)
                        <li>
                            <a href="{{ route('guias.show', $item['id']) }}" class="text-sm font-semibold text-obrava-azul hover:underline">
                                {{ $item['title'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <p class="mt-8 text-sm text-obrava-acero">
            <a href="{{ route('guias.index') }}" class="font-semibold text-obrava-azul hover:underline">← Volver a todas las guías</a>
        </p>
    </article>
@endsection

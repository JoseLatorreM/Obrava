@extends('layouts.app', ['seo' => $seo])

@php
    $hasSections = ($guide['sections'] ?? []) !== [];
    $hasIntro = ($guide['intro'] ?? []) !== [];
    $steps = $guide['steps'] ?? [];
    $faq = $guide['faq'] ?? [];
@endphp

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
            <p class="mt-3 text-xs text-white/60">
                Actualizado el {{ \Carbon\Carbon::parse($updatedAt)->format('d/m/Y') }} · {{ $guide['reading_minutes'] ?? 4 }} min de lectura
            </p>
        </div>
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

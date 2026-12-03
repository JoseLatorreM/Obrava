@extends('layouts.app')

@section('content')
    {{-- Hero V4.2: Soluciones industriales / Compra. Cotiza. Abastece. / Geometría de conexión --}}
    <section class="ob-hero-v42 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14 sm:py-16 relative z-10">
            <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7 space-y-5">
                    <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-obrava-amarillo">
                        Soluciones industriales
                    </p>

                    <h1 class="text-5xl sm:text-6xl lg:text-7xl font-extrabold text-white leading-[1.02] tracking-tight">
                        Compra. Cotiza.<br>
                        <span class="text-obrava-amarillo">Abastece.</span>
                    </h1>

                    <p class="text-lg text-[#dce5ee] max-w-xl">
                        Tu aliado de abastecimiento.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('catalogo') }}"
                           class="inline-flex items-center justify-center gap-2.5 rounded-[8px] bg-obrava-amarillo px-5 py-3.5 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600 transition">
                            <span>Ver catálogo</span>
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M3 12h17m-6-6 6 6-6 6"/>
                            </svg>
                        </a>
                        <a href="{{ route('rfq.public.create') }}"
                           class="inline-flex items-center justify-center rounded-[8px] border border-white/45 px-5 py-3.5 text-sm font-bold text-white hover:bg-white/10 transition">
                            Solicitar cotización
                        </a>
                        @if (config('obrava.ai.public_chat.enabled', true))
                            <button type="button"
                                    x-data
                                    @click="$dispatch('open-bravo-chat')"
                                    class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-[8px] border border-obrava-amarillo/70 px-5 py-3.5 text-sm font-bold text-obrava-amarillo hover:bg-white/10 transition">
                                <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                                     alt=""
                                     class="h-6 w-6 rounded-full border border-obrava-amarillo object-cover">
                                Preguntar a BRAVO
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Arte geométrico maestro V4.2: Hexágono cerrado + cubo central de tres caras --}}
                <div class="lg:col-span-5 flex justify-center" aria-hidden="true">
                    <svg viewBox="0 0 400 310" class="w-full max-w-[360px] h-auto drop-shadow-xl">
                        <g fill="none" stroke="#8da7c0" stroke-width="1.2" opacity=".45">
                            <path d="M200 5 335 82 335 232 200 308 65 232 65 82Z"/>
                            <path d="M200 32 310 96 310 216 200 280 90 216 90 96Z"/>
                            <path d="M30 155h42m258 0h40M200 0v35m0 240v30"/>
                            <circle cx="200" cy="155" r="147" stroke-dasharray="3 7"/>
                        </g>
                        <g transform="translate(100 54)">
                            <path d="M100 16 L174 59 L174 141 L100 184 L26 141 L26 59 Z" fill="none" stroke="#FFFFFF" stroke-width="10"/>
                            <path d="M100 53 L148 80 L100 107 L52 80 Z" fill="#F4C542"/>
                            <path d="M52 87 L95 112 L95 163 L52 138 Z" fill="#64748B"/>
                            <path d="M105 112 L148 87 L148 138 L105 163 Z" fill="#FFFFFF"/>
                        </g>
                    </svg>
                </div>
            </div>
        </div>
    </section>

    {{-- Franja rápida de valor V4.2 --}}
    <section class="bg-white border-b border-obrava-linea">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4 text-xs sm:text-sm font-bold text-obrava-azul">
            <span class="inline-flex items-center gap-2.5">
                <svg class="h-5 w-5 text-obrava-acero" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 2 9 5v10l-9 5-9-5V7zM3 7l9 5 9-5M12 12v10"/></svg>
                Un solo lugar
            </span>
            <span class="inline-flex items-center gap-2.5">
                <svg class="h-5 w-5 text-obrava-acero" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 2h10l4 4v16H5zM15 2v5h4M8 12h8m-8 4h8"/></svg>
                Cotización a medida
            </span>
            <span class="inline-flex items-center gap-2.5">
                <svg class="h-5 w-5 text-obrava-acero" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 2 10 5-10 5L2 7zM2 12l10 5 10-5M2 17l10 5 10-5"/></svg>
                Abastecimiento B2B
            </span>
        </div>
    </section>

    {{-- Categorías oficiales V4.2 --}}
    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-12 pb-8">
        <div class="flex items-baseline justify-between gap-4 mb-5">
            <h2 class="text-2xl sm:text-3xl font-extrabold text-obrava-azul">Encuentra lo que necesitas.</h2>
            <span class="text-xs font-semibold text-obrava-acero hidden sm:inline">Explora por categoría</span>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                <a href="{{ route('categoria.show', $category->slug) }}"
                   class="group flex items-center gap-3.5 rounded-[12px] border border-obrava-linea bg-white p-4 hover:border-obrava-azul transition">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-[10px] bg-[#edf1f6] text-obrava-azul">
                        <img src="{{ asset('images/brand/isotipo/Isotipo_Mono_azul.svg') }}" alt="" class="h-6 w-6">
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-obrava-azul truncate">{{ $category->name }}</p>
                        <p class="text-xs text-obrava-acero">{{ $category->products_count }} {{ $category->products_count === 1 ? 'ítem' : 'ítems' }}</p>
                    </div>
                    <svg class="h-4 w-4 text-obrava-acero group-hover:text-obrava-azul transition shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M3 12h17m-6-6 6 6-6 6"/>
                    </svg>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Selección del catálogo técnico --}}
    @if ($featuredProducts->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex items-end justify-between gap-4 mb-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-obrava-acero">Catálogo homologado</p>
                    <h2 class="text-2xl font-extrabold text-obrava-azul mt-0.5">Productos industriales</h2>
                </div>
                <a href="{{ route('catalogo') }}" class="text-sm font-bold text-obrava-azul hover:underline">
                    Ver catálogo completo &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featuredProducts as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Dos bloques de conversión oficiales V4.2: Requerimientos + OBRAVA Empresas --}}
    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <article class="rounded-[13px] bg-obrava-amarillo p-7 sm:p-8 text-obrava-azul flex flex-col justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-obrava-azul">Requerimientos</p>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-obrava-azul leading-tight mt-2 mb-3">
                        ¿No lo encuentras?<br>Lo buscamos.
                    </h2>
                    <p class="text-sm text-obrava-azul/85 mb-6 max-w-md">
                        Envíanos tu listado en texto o Excel/CSV/PDF. Buscamos, comparamos y consolidamos una cotización para tu obra o empresa.
                    </p>
                </div>
                <div>
                    <a href="{{ route('rfq.public.create') }}"
                       class="inline-flex items-center gap-2 rounded-[8px] bg-obrava-azul px-5 py-3 text-sm font-extrabold text-white hover:bg-obrava-azul-800 transition">
                        <span>Cotizar</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 12h17m-6-6 6 6-6 6"/></svg>
                    </a>
                </div>
            </article>

            <article id="empresas" class="rounded-[13px] bg-obrava-azul p-7 sm:p-8 text-white flex flex-col justify-between">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-obrava-amarillo">OBRAVA Empresas</p>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-white leading-tight mt-2 mb-3">
                        Simplificamos tus compras.
                    </h2>
                    <p class="text-sm text-white/80 mb-6 max-w-md">
                        Registro gratuito por RUT con precios privados B2B, usuarios por departamento y opción de gestión externalizada de adquisiciones bajo contrato.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    @if (config('obrava.preview.company_registration_enabled', false))
                        <a href="{{ route('empresa.registro') }}"
                           class="inline-flex items-center gap-2 rounded-[8px] bg-obrava-amarillo px-5 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600 transition">
                            <span>Crear cuenta empresa</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 12h17m-6-6 6 6-6 6"/></svg>
                        </a>
                    @else
                        <a href="{{ route('contacto') }}"
                           class="inline-flex items-center gap-2 rounded-[8px] bg-obrava-amarillo px-5 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600 transition">
                            <span>Solicitar acceso empresa</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 12h17m-6-6 6 6-6 6"/></svg>
                        </a>
                    @endif
                    <a href="{{ route('contacto') }}"
                       class="inline-flex items-center gap-2 rounded-[8px] border border-white/40 px-5 py-3 text-sm font-bold text-white hover:bg-white/10 transition">
                        Conversemos
                    </a>
                </div>
            </article>
        </div>
    </section>

    @if (config('obrava.ai.public_chat.enabled', true))
        <livewire:public-bravo-chat />
    @endif
@endsection

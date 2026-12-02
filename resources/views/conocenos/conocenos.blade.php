@extends('layouts.app', ['title' => $page?->title ?? 'Conócenos', 'metaDescription' => $page?->meta_description])

@section('content')
    <div class="bg-obrava-azul text-white py-12 border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL · Soluciones industriales</p>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white mt-2">{{ $page?->title ?? 'Conócenos' }}</h1>
            <p class="text-sm sm:text-base text-white/85 font-semibold mt-2">
                Tu aliado de abastecimiento.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-12">
        <div class="prose-obrava">
            @if ($page?->content)
                {!! $page->content !!}
            @else
                <h2>Una marca que resuelve</h2>
                <p><strong>OBRAVA.CL</strong> centraliza la oferta de proveedores industriales. Buscamos, cotizamos y coordinamos requerimientos para obras y empresas.</p>
            @endif
        </div>

        <div class="mt-10 rounded-[8px] bg-white border border-obrava-linea p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-extrabold text-obrava-azul">¿Quieres registrar tu empresa o enviar un requerimiento?</h3>
                <p class="text-sm text-obrava-acero mt-1">Registro gratuito por RUT y precios B2B privados para empresas verificadas.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @if (config('obrava.preview.company_registration_enabled', false))
                    <x-button variant="primary" :href="route('empresa.registro')">Crear cuenta empresa</x-button>
                @else
                    <x-button variant="primary" :href="route('contacto')">Solicitar acceso empresa</x-button>
                @endif
                <x-button variant="outline" :href="route('rfq.public.create')">Solicitar cotización</x-button>
            </div>
        </div>
    </div>
@endsection

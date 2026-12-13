@extends('layouts.app', ['title' => 'Seguimiento detenido — OBRAVA.CL'])

@section('content')
    <section class="bg-obrava-superficie py-16 sm:py-24">
        <div class="mx-auto max-w-2xl px-4 sm:px-6">
            <div class="rounded-lg border border-obrava-linea bg-white p-6 sm:p-8">
                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-obrava-acero">
                    Cotización {{ $quote->folio }}
                </p>
                <h1 class="mt-3 text-2xl font-extrabold text-obrava-azul sm:text-3xl">Detuvimos el seguimiento.</h1>
                <p class="mt-3 text-sm leading-relaxed text-obrava-acero">
                    No volveremos a enviarte recordatorios de esta cotización. Si más adelante necesitas retomarla,
                    puedes escribirnos a
                    <a href="mailto:{{ config('obrava.bravo_quotes.executive.email') }}"
                       class="font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4">
                        {{ config('obrava.bravo_quotes.executive.email') }}
                    </a>.
                </p>
                <p class="mt-2 text-sm leading-relaxed text-obrava-acero">
                    La cotización sigue disponible en el enlace que recibiste.
                </p>
                <a href="{{ route('inicio') }}"
                   class="mt-6 inline-flex min-h-11 items-center rounded-md bg-obrava-amarillo px-5 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600">
                    Volver a OBRAVA.CL
                </a>
            </div>
        </div>
    </section>
@endsection

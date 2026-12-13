@extends('layouts.app', ['seo' => $seo])

@section('content')
    <section class="border-b-4 border-obrava-amarillo bg-obrava-azul text-white">
        <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="min-w-0">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-obrava-amarillo">Asistente BRAVO</p>
                <h1 class="mt-1 text-xl font-extrabold tracking-tight text-white sm:text-2xl">Habla con BRAVO</h1>
                <p class="mt-1 hidden text-xs leading-relaxed text-white/65 sm:block">
                    Conversa, revisa productos y arma tu cotización. Lo que agregues queda en tu ventana de cotización.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button"
                        x-data
                        @click="$dispatch('quote-open')"
                        class="inline-flex min-h-10 items-center gap-2 rounded-md bg-obrava-amarillo px-4 py-2 text-xs font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600">
                    Ver mi cotización
                </button>
                <a href="{{ route('bravo.send') }}"
                   class="inline-flex min-h-10 items-center rounded-md border border-white/35 px-4 py-2 text-xs font-bold text-white hover:border-white hover:bg-white/10">
                    Enviar por correo o WhatsApp
                </a>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-5xl px-4 py-4 sm:px-6 lg:px-8">
        <livewire:public-bravo-chat mode="page" />
    </div>
@endsection

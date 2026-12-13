@extends('layouts.app', ['seo' => $seo])

@section('content')
    <x-page-hero
        variant="compact"
        eyebrow="Enviar cotización"
        title="Revisa y recibe tu cotización"
        description="Ajusta productos y cantidades, deja tu correo o WhatsApp y recibe el PDF."
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Habla con BRAVO', 'url' => route('bravo.public')],
            ['label' => 'Enviar cotización'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('bravo.public') }}"
               class="inline-flex min-h-11 items-center gap-2 rounded-md border border-white/35 px-5 py-3 text-sm font-bold text-white hover:border-white hover:bg-white/10">
                Volver al chat con BRAVO
            </a>
        </x-slot:actions>
    </x-page-hero>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <livewire:public-bravo-workspace />
    </div>
@endsection

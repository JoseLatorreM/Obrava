@extends('layouts.app', ['seo' => $seo])

@section('content')
    <x-page-hero
        variant="compact"
        eyebrow="Cotizador BRAVO"
        title="Cotiza con BRAVO"
        description="Describe lo que necesitas, revisa productos y cantidades, y recibe tu cotización en PDF por correo o WhatsApp."
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Cotiza con BRAVO'],
        ]"
    />

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <livewire:public-bravo-workspace />
    </div>
@endsection

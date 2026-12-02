@extends('layouts.app', ['title' => 'Requerimiento recibido'])

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-16 text-center space-y-5">
        <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="mx-auto h-14 w-14">
        <x-badge variant="amarillo">Folio {{ $folio ?: 'Registrado' }}</x-badge>
        <h1 class="text-3xl font-extrabold text-obrava-azul">Recibimos tu requerimiento</h1>
        <p class="text-sm text-obrava-acero leading-relaxed">
            Nuestro motor y equipo comercial validarán existencias, unidades y condiciones vigentes antes de enviarte tu cotización formal en PDF. No emitimos promesas automáticas sobre stock no confirmado.
        </p>
        <div class="pt-3 flex flex-wrap justify-center gap-3">
            <x-button variant="primary" :href="route('catalogo')">Volver al catálogo</x-button>
            @guest
                @if (config('obrava.preview.company_registration_enabled', false))
                    <x-button variant="secondary" :href="route('empresa.registro')">Crear cuenta empresa B2B</x-button>
                @else
                    <x-button variant="secondary" :href="route('contacto')">Solicitar acceso empresa</x-button>
                @endif
            @else
                @if (auth()->user()->activeMembership())
                    <x-button variant="secondary" :href="route('portal.resumen')">Ir a Mi Empresa</x-button>
                @endif
            @endguest
        </div>
    </div>
@endsection

@extends('layouts.app', ['title' => 'OBRAVA Empresas — Abastecimiento y compras externalizadas'])

@section('content')
    <section class="bg-obrava-azul text-white py-14 border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-obrava-amarillo">OBRAVA Empresas</p>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-white mt-2">Simplificamos tus compras.</h1>
            <p class="text-base text-white/80 mt-3 max-w-2xl">
                Una plataforma empresarial por RUT para centralizar cotizaciones, controlar permisos por departamento y coordinar el abastecimiento industrial de tus obras y operaciones.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                @if (config('obrava.preview.company_registration_enabled', false))
                    <x-button variant="primary" size="lg" :href="route('empresa.registro')">Crear cuenta empresa gratis</x-button>
                @else
                    <x-button variant="primary" size="lg" :href="route('contacto')">Solicitar acceso empresa</x-button>
                @endif
                <x-button variant="outline" size="lg" :href="route('contacto')" class="!border-white !text-white hover:!bg-white hover:!text-obrava-azul">Conversemos</x-button>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14 space-y-10">
        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            <div class="rounded-[10px] border border-obrava-linea bg-white p-6 border-t-4 border-t-obrava-amarillo space-y-2">
                <h2 class="text-lg font-extrabold text-obrava-azul">Portal B2B por RUT</h2>
                <p class="text-sm text-obrava-acero leading-relaxed">
                    Registro gratuito, precios privados para empresas activas y separación de roles por departamento (solicitante, aprobador, finanzas y lector).
                </p>
            </div>
            <div class="rounded-[10px] border border-obrava-linea bg-white p-6 border-t-4 border-t-obrava-amarillo space-y-2">
                <h2 class="text-lg font-extrabold text-obrava-azul">Abastecimiento bajo requerimiento</h2>
                <p class="text-sm text-obrava-acero leading-relaxed">
                    Envía tu listado en texto o Excel/CSV/PDF. Consolidamos ofertas reales de proveedores y gestionamos requerimientos fuera de catálogo.
                </p>
            </div>
            <div class="rounded-[10px] border border-obrava-linea bg-white p-6 border-t-4 border-t-obrava-amarillo space-y-2">
                <h2 class="text-lg font-extrabold text-obrava-azul">Compras externalizadas</h2>
                <p class="text-sm text-obrava-acero leading-relaxed">
                    Servicio profesional de gestión de adquisiciones bajo contrato con ejecutivo asignado, planificación y rendición transparente. Mercaderías y servicios de terceros se cotizan y facturan por separado.
                </p>
            </div>
        </div>
    </section>
@endsection

@extends('layouts.app', ['title' => 'Acceso empresas por invitación'])

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-14">
        <div class="rounded-[10px] border border-obrava-linea bg-white p-8 space-y-6">
            <div class="space-y-2">
                <span class="inline-flex rounded bg-obrava-azul px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wider text-obrava-amarillo">
                    Incorporación B2B asistida
                </span>
                <h1 class="text-2xl font-extrabold text-obrava-azul">Suma a tu empresa en OBRAVA.CL</h1>
                <p class="text-sm text-obrava-acero leading-relaxed">
                    Para mantener la seguridad de nuestra red industrial y evitar registros automatizados, la habilitación de nuevas cuentas empresariales se realiza directamente con nuestro equipo comercial.
                </p>
            </div>

            <div class="rounded-[8px] border border-obrava-linea bg-obrava-superficie p-4 text-xs text-obrava-azul space-y-1.5">
                <p class="font-bold">¿Qué incluye tu cuenta empresarial?</p>
                <p>• Catálogo técnico B2B con precios netos privados tras verificación por RUT.</p>
                <p>• Cotizador de requerimientos desde texto o planilla Excel/CSV.</p>
                <p>• Posibilidad de comprar insumos y cargar tu propio catálogo para vender en OBRAVA.CL.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <x-button variant="primary" :href="route('contacto')">Solicitar alta comercial →</x-button>
                <x-button variant="secondary" :href="route('login')">Ya tengo cuenta</x-button>
            </div>
        </div>
    </div>
@endsection

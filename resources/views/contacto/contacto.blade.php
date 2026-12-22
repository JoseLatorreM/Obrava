@extends('layouts.app', ['seo' => $seo])

@section('content')
    <x-page-hero
        eyebrow="OBRAVA.CL · Atención comercial"
        title="Contacto"
        description="Consultas comerciales, cotizaciones por volumen o integración de catálogos de proveedores por API."
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Contacto'],
        ]"
    />
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 gap-10 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <form method="POST" action="{{ route('contacto.store') }}" class="rounded-lg border border-obrava-linea bg-white p-6 sm:p-8 space-y-5">
                @csrf
                <h2 class="text-xl font-extrabold text-obrava-azul">Envíanos un mensaje</h2>

                @if ($errors->any())
                    <div class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-xs font-bold text-obrava-azul mb-1">Nombre *</label>
                        <input id="name" type="text" name="name" autocomplete="name" required value="{{ old('name') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    </div>
                    <div>
                        <label for="email" class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico *</label>
                        <input id="email" type="email" name="email" autocomplete="email" required value="{{ old('email') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-bold text-obrava-azul mb-1">Teléfono</label>
                        <input id="phone" type="text" name="phone" autocomplete="tel" value="{{ old('phone') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    </div>
                    <div>
                        <label for="company" class="block text-xs font-bold text-obrava-azul mb-1">Empresa</label>
                        <input id="company" type="text" name="company" autocomplete="organization" value="{{ old('company') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="subject" class="block text-xs font-bold text-obrava-azul mb-1">Asunto *</label>
                    <input id="subject" type="text" name="subject" required value="{{ old('subject') }}" placeholder="Ej: Cotización por volumen / Integración API proveedor" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                </div>

                <div>
                    <label for="message" class="block text-xs font-bold text-obrava-azul mb-1">Mensaje *</label>
                    <textarea id="message" name="message" rows="5" required class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">{{ old('message') }}</textarea>
                </div>

                <x-button type="submit" variant="primary" size="lg">Enviar mensaje</x-button>
            </form>
        </div>

        <aside class="lg:col-span-5 space-y-6">
            <div class="rounded-lg bg-obrava-niebla border border-obrava-linea p-6 space-y-4">
                <h2 class="text-lg font-extrabold text-obrava-azul">Canales directos</h2>
                <dl class="space-y-3 text-sm">
                    @if ($settings->contact_email !== '' && $settings->contact_email !== $settings->sales_email)
                        <div>
                            <dt class="text-xs font-bold uppercase text-obrava-gris">Correo general</dt>
                            <dd class="font-semibold text-obrava-azul">{{ $settings->contact_email }}</dd>
                        </div>
                    @endif
                    @if ($settings->sales_email !== '')
                        <div>
                            <dt class="text-xs font-bold uppercase text-obrava-gris">Ventas y cotizaciones</dt>
                            <dd class="font-semibold text-obrava-azul">{{ $settings->sales_email }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-bold uppercase text-obrava-gris">Teléfono</dt>
                        <dd class="font-semibold text-obrava-azul">{{ $settings->contact_phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-obrava-gris">Horario de atención</dt>
                        <dd class="font-medium text-obrava-grafito">{{ $settings->business_hours }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-obrava-gris">Ubicación</dt>
                        <dd class="font-medium text-obrava-grafito">{{ $settings->address }}</dd>
                    </div>
                </dl>
            </div>
        </aside>
    </div>
@endsection

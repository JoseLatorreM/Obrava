@extends('layouts.app', ['title' => 'Contacto'])

@section('content')
    <div class="bg-obrava-azul text-white py-12 reticula-tecnica border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL · Atención comercial</p>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white mt-2">Contacto</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">
                Consultas comerciales, cotizaciones por volumen o integración de catálogos de proveedores por API.
            </p>
        </div>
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
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Nombre *</label>
                        <input type="text" name="name" required value="{{ old('name') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico *</label>
                        <input type="email" name="email" required value="{{ old('email') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Teléfono</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Empresa</label>
                        <input type="text" name="company" value="{{ old('company') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Asunto *</label>
                    <input type="text" name="subject" required value="{{ old('subject') }}" placeholder="Ej: Cotización por volumen / Integración API proveedor" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Mensaje *</label>
                    <textarea name="message" rows="5" required class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">{{ old('message') }}</textarea>
                </div>

                <x-button type="submit" variant="primary" size="lg">Enviar mensaje</x-button>
            </form>
        </div>

        <aside class="lg:col-span-5 space-y-6">
            <div class="rounded-lg bg-obrava-niebla border border-obrava-linea p-6 space-y-4">
                <h2 class="text-lg font-extrabold text-obrava-azul">Canales directos</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-bold uppercase text-obrava-gris">Correo general</dt>
                        <dd class="font-semibold text-obrava-azul">{{ $settings->contact_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-obrava-gris">Ventas y cotizaciones</dt>
                        <dd class="font-semibold text-obrava-azul">{{ $settings->sales_email }}</dd>
                    </div>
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

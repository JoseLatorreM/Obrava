@extends('layouts.app', ['title' => 'Solicitar cotización'])

@section('content')
    <div class="bg-obrava-azul text-white py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL · Ventas</p>
            <h1 class="text-3xl font-extrabold text-white mt-1">Solicitar cotización formal</h1>
            <p class="text-sm text-white/80 mt-2">
                Completa tus datos para generar tu cotización en PDF y recibir atención directa de nuestro equipo comercial.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
        <form method="POST"
              action="{{ route('cotizacion.store') }}"
              x-data="{
                  customerType: '{{ old('customer_type', $user?->customer_type?->value ?? 'empresa') }}',
                  deliveryMethod: '{{ old('delivery_method', 'retiro') }}'
              }"
              class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            @csrf

            <div class="lg:col-span-2 space-y-6">
                @if ($errors->any())
                    <div class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <p class="font-bold mb-1">Revisa los siguientes campos:</p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="rounded-lg border border-obrava-linea bg-white p-6 space-y-5">
                    <h2 class="text-lg font-extrabold text-obrava-azul">1. Datos del solicitante</h2>

                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-2.5 rounded-md border p-3 cursor-pointer" :class="customerType === 'empresa' ? 'border-obrava-azul bg-obrava-niebla' : 'border-obrava-linea'">
                            <input type="radio" name="customer_type" value="empresa" x-model="customerType">
                            <span class="text-sm font-bold text-obrava-azul">Empresa (B2B)</span>
                        </label>
                        <label class="flex items-center gap-2.5 rounded-md border p-3 cursor-pointer" :class="customerType === 'persona' ? 'border-obrava-azul bg-obrava-niebla' : 'border-obrava-linea'">
                            <input type="radio" name="customer_type" value="persona" x-model="customerType">
                            <span class="text-sm font-bold text-obrava-azul">Persona natural</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Nombre y apellido *</label>
                            <input type="text" name="customer_name" required value="{{ old('customer_name', $user?->name) }}"
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico *</label>
                            <input type="email" name="customer_email" required value="{{ old('customer_email', $user?->email) }}"
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Teléfono *</label>
                            <input type="text" name="customer_phone" required value="{{ old('customer_phone', $user?->phone) }}" placeholder="+56 9 ..."
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">RUT <span x-show="customerType === 'empresa'">*</span></label>
                            <input type="text" name="customer_rut" value="{{ old('customer_rut', $user?->rut) }}" placeholder="76.123.456-K"
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                    </div>

                    <div x-show="customerType === 'empresa'" class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2 border-t border-obrava-linea">
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Razón social *</label>
                            <input type="text" name="business_name" value="{{ old('business_name', $user?->business_name) }}"
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Giro *</label>
                            <input type="text" name="business_activity" value="{{ old('business_activity', $user?->business_activity) }}"
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-obrava-linea bg-white p-6 space-y-5">
                    <h2 class="text-lg font-extrabold text-obrava-azul">2. Modalidad de entrega</h2>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex items-start gap-2.5 rounded-md border p-3.5 cursor-pointer" :class="deliveryMethod === 'retiro' ? 'border-obrava-azul bg-obrava-niebla' : 'border-obrava-linea'">
                            <input type="radio" name="delivery_method" value="retiro" x-model="deliveryMethod" class="mt-0.5">
                            <div>
                                <p class="text-sm font-bold text-obrava-azul">Retiro en bodega</p>
                                <p class="text-xs text-obrava-gris">Sin costo de despacho. Coordinamos fecha de retiro.</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 rounded-md border p-3.5 cursor-pointer" :class="deliveryMethod === 'despacho' ? 'border-obrava-azul bg-obrava-niebla' : 'border-obrava-linea'">
                            <input type="radio" name="delivery_method" value="despacho" x-model="deliveryMethod" class="mt-0.5">
                            <div>
                                <p class="text-sm font-bold text-obrava-azul">Despacho a coordinar</p>
                                <p class="text-xs text-obrava-gris">Confirmamos cobertura, costo y fecha según tu obra.</p>
                            </div>
                        </label>
                    </div>

                    <div x-show="deliveryMethod === 'despacho'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2">
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Región *</label>
                            <input type="text" name="region" value="{{ old('region') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Comuna *</label>
                            <input type="text" name="commune" value="{{ old('commune') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Calle *</label>
                            <input type="text" name="street" value="{{ old('street') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-obrava-azul mb-1">Número *</label>
                            <input type="text" name="number" value="{{ old('number') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Notas o requerimientos de obra</label>
                        <textarea name="notes" rows="3" placeholder="Indica obra, orden de compra, plazos requeridos o consultas técnicas..."
                                  class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Resumen --}}
            <aside class="lg:col-span-1">
                <div class="rounded-lg border-2 border-obrava-azul bg-obrava-niebla p-6 space-y-4 sticky top-28">
                    <h2 class="text-lg font-extrabold text-obrava-azul">Productos a cotizar</h2>
                    <ul class="divide-y divide-obrava-linea text-sm">
                        @foreach ($items as $item)
                            @if ($item->product)
                                <li class="py-2.5 flex justify-between gap-3">
                                    <span class="text-obrava-grafito">{{ $item->quantity }}x {{ $item->product->name }}</span>
                                    <span class="font-bold text-obrava-azul shrink-0">${{ number_format($item->lineTotal(), 0, ',', '.') }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>

                    <dl class="space-y-2 text-sm border-t border-obrava-linea pt-4">
                        <div class="flex justify-between">
                            <dt class="text-obrava-gris">Neto referencial</dt>
                            <dd class="font-semibold">${{ number_format($totals['subtotal'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-obrava-gris">IVA ({{ $totals['tax_rate'] }}%)</dt>
                            <dd class="font-semibold">${{ number_format($totals['tax'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between text-base pt-2 border-t border-obrava-linea">
                            <dt class="font-extrabold text-obrava-azul">Total referencial</dt>
                            <dd class="font-extrabold text-obrava-azul">${{ number_format($totals['total'], 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <x-button type="submit" variant="primary" size="lg" class="w-full">
                        Generar cotización
                    </x-button>
                </div>
            </aside>
        </form>
    </div>
@endsection

@extends('layouts.app', ['title' => 'Checkout — Pago online'])

@section('content')
    <div class="bg-obrava-azul text-white py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL · Compra online</p>
            <h1 class="text-3xl font-extrabold text-white mt-1">Finalizar compra</h1>
            <p class="text-sm text-white/80 mt-2">
                Compra directa para empresas verificadas. Confirma los datos de contacto y entrega; la factura se emitirá a nombre de {{ $company->business_name }}.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
        <form method="POST"
              action="{{ route('checkout.store') }}"
              x-data="{
                  deliveryMethod: '{{ old('delivery_method', 'retiro') }}'
              }"
              class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            @csrf

            <div class="lg:col-span-2 space-y-6">
                @if ($errors->any())
                    <div class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <p class="font-bold mb-1">Revisa los siguientes campos:</p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="rounded-lg border border-obrava-linea bg-white p-6 space-y-5">
                    <h2 class="text-lg font-extrabold text-obrava-azul">1. Datos de facturación y contacto</h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="customer_name" class="block text-xs font-bold text-obrava-azul mb-1">Nombre de contacto *</label>
                            <input type="text" id="customer_name" name="customer_name" aria-invalid="{{ $errors->has('customer_name') ? 'true' : 'false' }}" aria-describedby="customer_name_error" required value="{{ old('customer_name', $company->contact_name ?? $user?->name) }}"
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                            <x-field-error name="customer_name" />
                        </div>
                        <div>
                            <label for="customer_email" class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico *</label>
                            <input type="email" id="customer_email" name="customer_email" aria-invalid="{{ $errors->has('customer_email') ? 'true' : 'false' }}" aria-describedby="customer_email_error" required value="{{ old('customer_email', $company->contact_email ?? $user?->email) }}"
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                            <x-field-error name="customer_email" />
                        </div>
                        <div>
                            <label for="customer_phone" class="block text-xs font-bold text-obrava-azul mb-1">Teléfono *</label>
                            <input type="text" id="customer_phone" name="customer_phone" aria-invalid="{{ $errors->has('customer_phone') ? 'true' : 'false' }}" aria-describedby="customer_phone_error" required value="{{ old('customer_phone', $company->contact_phone ?? $user?->phone) }}"
                                   class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                            <x-field-error name="customer_phone" />
                        </div>
                        <div>
                            <label for="rut_display" class="block text-xs font-bold text-obrava-azul mb-1">RUT empresa</label>
                            <input id="rut_display" type="text" value="{{ $company->rut_display }}" readonly
                                   class="w-full rounded-md border border-obrava-linea bg-obrava-niebla px-3 py-2 text-sm text-obrava-gris">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2 border-t border-obrava-linea">
                        <div>
                            <label for="business_name" class="block text-xs font-bold text-obrava-azul mb-1">Razón social</label>
                            <input id="business_name" type="text" value="{{ $company->business_name }}" readonly
                                   class="w-full rounded-md border border-obrava-linea bg-obrava-niebla px-3 py-2 text-sm text-obrava-gris">
                        </div>
                        <div>
                            <label for="business_activity" class="block text-xs font-bold text-obrava-azul mb-1">Giro</label>
                            <input id="business_activity" type="text" value="{{ $company->business_activity }}" readonly
                                   class="w-full rounded-md border border-obrava-linea bg-obrava-niebla px-3 py-2 text-sm text-obrava-gris">
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-obrava-linea bg-white p-6 space-y-5">
                    <h2 class="text-lg font-extrabold text-obrava-azul">2. Entrega</h2>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex items-start gap-2.5 rounded-md border p-3.5 cursor-pointer" :class="deliveryMethod === 'retiro' ? 'border-obrava-azul bg-obrava-niebla' : 'border-obrava-linea'">
                            <input type="radio" name="delivery_method" value="retiro" x-model="deliveryMethod" class="mt-0.5">
                            <div>
                                <p class="text-sm font-bold text-obrava-azul">Retiro en bodega</p>
                                <p class="text-xs text-obrava-gris">Te avisaremos cuando tu pedido esté listo para retiro.</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 rounded-md border p-3.5 cursor-pointer" :class="deliveryMethod === 'despacho' ? 'border-obrava-azul bg-obrava-niebla' : 'border-obrava-linea'">
                            <input type="radio" name="delivery_method" value="despacho" x-model="deliveryMethod" class="mt-0.5">
                            <div>
                                <p class="text-sm font-bold text-obrava-azul">Despacho a coordinar</p>
                                <p class="text-xs text-obrava-gris">Costo y fecha de despacho confirmados por nuestro equipo.</p>
                            </div>
                        </label>
                    </div>

                    <div x-show="deliveryMethod === 'despacho'" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2">
                        <div>
                            <label for="region" class="block text-xs font-bold text-obrava-azul mb-1">Región *</label>
                            <input type="text" id="region" name="region" aria-invalid="{{ $errors->has('region') ? 'true' : 'false' }}" aria-describedby="region_error" value="{{ old('region') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                            <x-field-error name="region" />
                        </div>
                        <div>
                            <label for="commune" class="block text-xs font-bold text-obrava-azul mb-1">Comuna *</label>
                            <input type="text" id="commune" name="commune" aria-invalid="{{ $errors->has('commune') ? 'true' : 'false' }}" aria-describedby="commune_error" value="{{ old('commune') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                            <x-field-error name="commune" />
                        </div>
                        <div>
                            <label for="street" class="block text-xs font-bold text-obrava-azul mb-1">Calle *</label>
                            <input type="text" id="street" name="street" aria-invalid="{{ $errors->has('street') ? 'true' : 'false' }}" aria-describedby="street_error" value="{{ old('street') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                            <x-field-error name="street" />
                        </div>
                        <div>
                            <label for="number" class="block text-xs font-bold text-obrava-azul mb-1">Número *</label>
                            <input type="text" id="number" name="number" aria-invalid="{{ $errors->has('number') ? 'true' : 'false' }}" aria-describedby="number_error" value="{{ old('number') }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">
                            <x-field-error name="number" />
                        </div>
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-bold text-obrava-azul mb-1">Notas de entrega</label>
                        <textarea id="notes" name="notes" rows="2" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm focus:border-obrava-azul focus:outline-none">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <aside class="lg:col-span-1">
                <div class="rounded-lg border-2 border-obrava-azul bg-obrava-niebla p-6 space-y-4 sticky top-28">
                    <h2 class="text-lg font-extrabold text-obrava-azul">Resumen del pedido</h2>
                    <ul class="divide-y divide-obrava-linea text-sm">
                        @foreach ($items as $item)
                            @if ($item->product)
                                <li class="py-2.5 flex justify-between gap-3">
                                    <span>{{ $item->quantity }}x {{ $item->product->name }}</span>
                                    <span class="font-bold text-obrava-azul shrink-0">${{ number_format($item->lineTotal(), 0, ',', '.') }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>

                    <dl class="space-y-2 text-sm border-t border-obrava-linea pt-4">
                        <div class="flex justify-between">
                            <dt class="text-obrava-gris">Neto</dt>
                            <dd class="font-semibold">${{ number_format($totals['subtotal'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-obrava-gris">IVA ({{ $totals['tax_rate'] }}%)</dt>
                            <dd class="font-semibold">${{ number_format($totals['tax'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between text-base pt-2 border-t border-obrava-linea">
                            <dt class="font-extrabold text-obrava-azul">Total a pagar</dt>
                            <dd class="font-extrabold text-obrava-azul">${{ number_format($totals['total'], 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    @if (config('transbank.enabled', false))
                        <x-button type="submit" variant="primary" size="lg" class="w-full">
                            Pagar con Webpay Plus
                        </x-button>
                    @else
                        <div class="rounded-md border border-obrava-linea bg-obrava-niebla px-4 py-3 text-center">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-azul">Webpay Plus</p>
                            <p class="mt-1 text-xs text-obrava-gris">Próximamente. Para pagar hoy, solicita tu cotización y paga por transferencia bancaria desde el portal empresa.</p>
                        </div>
                    @endif

                    <p class="text-center text-xs text-obrava-gris">
                        El despacho se calcula y cobra según la zona de entrega. Si requiere cotización o aprobación, el pedido se deriva al cotizador.
                    </p>
                    <p class="text-center text-xs text-obrava-gris">
                        ¿Prefieres cotizar primero? <a href="{{ route('cotizacion.create') }}" class="font-bold text-obrava-azul underline">Solicitar cotización</a>
                    </p>
                </div>
            </aside>
        </form>
    </div>
@endsection

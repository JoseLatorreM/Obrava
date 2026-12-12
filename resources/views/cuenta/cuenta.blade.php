@extends('layouts.app', ['title' => 'Mi cuenta'])

@section('content')
    <x-page-hero
        variant="compact"
        eyebrow="OBRAVA.CL"
        title="Mi cuenta"
        description="{{ $user->name }} · {{ $user->email }}"
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Mi cuenta'],
        ]"
    >
        <x-slot:actions>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="primary" size="sm">Cerrar sesión</x-button>
            </form>
        </x-slot:actions>
    </x-page-hero>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="primary" size="sm">Cerrar sesión</x-button>
            </form>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 gap-8 lg:grid-cols-3">
        {{-- Perfil y datos empresa --}}
        <div class="lg:col-span-1 space-y-6">
            <form method="POST" action="{{ route('cuenta.perfil.update') }}" class="rounded-lg border border-obrava-linea bg-white p-6 space-y-4">
                @csrf
                @method('PUT')
                <h2 class="text-base font-extrabold text-obrava-azul">Datos personales y empresa</h2>

                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Tipo de cliente</label>
                    <select name="customer_type" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm">
                        <option value="persona" @selected($user->customer_type?->value === 'persona')>Persona natural</option>
                        <option value="empresa" @selected($user->customer_type?->value === 'empresa')>Empresa</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Nombre</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Teléfono</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">RUT</label>
                    <input type="text" name="rut" value="{{ old('rut', $user->rut) }}" placeholder="76.123.456-K" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Razón social</label>
                    <input type="text" name="business_name" value="{{ old('business_name', $user->business_name) }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Giro</label>
                    <input type="text" name="business_activity" value="{{ old('business_activity', $user->business_activity) }}" class="w-full rounded-md border border-obrava-linea px-3 py-2 text-sm">
                </div>

                <x-button type="submit" variant="secondary" class="w-full">Guardar datos</x-button>
            </form>
        </div>

        {{-- Pedidos, Cotizaciones y Direcciones --}}
        <div class="lg:col-span-2 space-y-8">
            <section class="rounded-lg border border-obrava-linea bg-white overflow-hidden">
                <div class="bg-obrava-niebla px-6 py-3.5 border-b border-obrava-linea">
                    <h2 class="text-base font-extrabold text-obrava-azul">Mis cotizaciones</h2>
                </div>
                @if ($quotes->isEmpty())
                    <p class="p-6 text-sm text-obrava-gris">Aún no tienes cotizaciones registradas.</p>
                @else
                    <div class="divide-y divide-obrava-linea">
                        @foreach ($quotes as $quote)
                            <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                                <div>
                                    <p class="font-bold text-obrava-azul">{{ $quote->number }}</p>
                                    <p class="text-xs text-obrava-gris">{{ $quote->created_at->format('d/m/Y H:i') }} · {{ $quote->status->label() }}</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-extrabold text-obrava-azul">${{ number_format($quote->total, 0, ',', '.') }}</span>
                                    <a href="{{ route('cotizacion.pdf', $quote) }}" class="text-xs font-bold text-obrava-azul underline">PDF</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-lg border border-obrava-linea bg-white overflow-hidden">
                <div class="bg-obrava-niebla px-6 py-3.5 border-b border-obrava-linea">
                    <h2 class="text-base font-extrabold text-obrava-azul">Mis pedidos</h2>
                </div>
                @if ($orders->isEmpty())
                    <p class="p-6 text-sm text-obrava-gris">Aún no tienes pedidos registrados.</p>
                @else
                    <div class="divide-y divide-obrava-linea">
                        @foreach ($orders as $order)
                            <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                                <div>
                                    <p class="font-bold text-obrava-azul">{{ $order->number }}</p>
                                    <p class="text-xs text-obrava-gris">{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->status->label() }}</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-extrabold text-obrava-azul">${{ number_format($order->total, 0, ',', '.') }}</span>
                                    <a href="{{ route('checkout.confirmacion', $order) }}" class="text-xs font-bold text-obrava-azul underline">Ver</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

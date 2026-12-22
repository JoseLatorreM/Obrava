@extends('layouts.app', ['title' => 'Cotización ' . $quote->number])

@section('content')
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-12 space-y-8">
        <div class="rounded-lg border-2 border-obrava-azul bg-obrava-niebla p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <x-badge variant="amarillo">{{ $quote->status->label() }}</x-badge>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-obrava-azul mt-2">
                        Cotización {{ $quote->number }}
                    </h1>
                    <p class="text-sm text-obrava-gris mt-1">
                        Enviamos una copia al correo <strong>{{ $quote->customer_email }}</strong>. Nuestro equipo comercial revisará disponibilidad y despacho.
                    </p>
                </div>
                <x-button variant="primary" size="lg" :href="route('cotizacion.pdf', $quote)">
                    Descargar PDF
                </x-button>
            </div>
        </div>

        <div class="rounded-lg border border-obrava-linea bg-white overflow-hidden">
            <div class="bg-obrava-azul px-6 py-3 text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">
                Detalle de productos
            </div>
            <div class="divide-y divide-obrava-linea">
                @foreach ($quote->items as $item)
                    <div class="px-6 py-4 flex items-center justify-between gap-4 text-sm">
                        <div>
                            <p class="font-bold text-obrava-azul">{{ $item->name }}</p>
                            <p class="text-xs text-obrava-gris">
                                @if ($item->displaySku()) SKU {{ $item->displaySku() }} · @endif
                                {{ $item->quantity }} u. x ${{ number_format($item->unit_price, 0, ',', '.') }}
                            </p>
                        </div>
                        <p class="font-extrabold text-obrava-azul">${{ number_format($item->line_total, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>
            <div class="bg-obrava-niebla px-6 py-4 flex items-center justify-between text-base font-extrabold text-obrava-azul">
                <span>Total referencial (IVA incluido)</span>
                <span>${{ number_format($quote->total, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button variant="secondary" :href="route('catalogo')">Seguir viendo el catálogo</x-button>
            @auth
                <x-button variant="outline" :href="route('cuenta.index')">Ir a Mi cuenta</x-button>
            @endauth
        </div>
    </div>
@endsection

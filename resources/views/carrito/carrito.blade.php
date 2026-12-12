@extends('layouts.app', ['title' => 'Carrito de compras y cotizaciones'])

@section('content')
    <x-page-hero
        variant="compact"
        eyebrow="Compra y cotización"
        title="Tu carrito"
        description="Revisa tus productos y decide si quieres comprar online o generar una cotización formal en PDF."
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Carrito'],
        ]"
    />
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
        <livewire:cart-manager />
    </div>
@endsection

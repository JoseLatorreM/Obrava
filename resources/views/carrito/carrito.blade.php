@extends('layouts.app', ['title' => 'Carrito de compras y cotizaciones'])

@section('content')
    <div class="bg-obrava-azul text-white py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL</p>
            <h1 class="text-3xl font-extrabold text-white mt-1">Tu carrito</h1>
            <p class="text-sm text-white/80 mt-2">
                Revisa tus productos y decide si quieres comprar online o generar una cotización formal en PDF.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
        <livewire:cart-manager />
    </div>
@endsection

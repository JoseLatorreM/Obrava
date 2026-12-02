@extends('layouts.app', ['title' => 'Catálogo de productos'])

@section('content')
    <div class="bg-obrava-azul text-white py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">OBRAVA.CL</p>
            <h1 class="text-3xl font-extrabold text-white mt-1">Catálogo de productos</h1>
            <p class="text-sm text-white/80 mt-2 max-w-2xl">
                Encuentra herramientas, materiales, repuestos y equipos. Agrega al carrito para comprar online o generar una cotización formal.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
        <livewire:catalog-browser />
    </div>
@endsection

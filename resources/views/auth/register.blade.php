@extends('layouts.app', ['title' => 'Crear cuenta'])

@section('content')
    <div class="mx-auto max-w-lg px-4 py-14">
        <div class="rounded-[10px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-6"
             x-data="{ customerType: '{{ old('customer_type', 'empresa') }}' }">
            <div class="text-center space-y-2">
                <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="mx-auto h-12 w-12">
                <h1 class="text-2xl font-extrabold text-obrava-azul">Crear cuenta en OBRAVA.CL</h1>
                <p class="text-xs text-obrava-acero">
                    Para precios privados B2B y departamentos, usa el <a href="{{ route('empresa.registro') }}" class="font-bold text-obrava-azul underline">registro empresarial completo por RUT</a>.
                </p>
            </div>

            @if ($errors->any())
                <div class="rounded-[8px] border border-red-200 bg-red-50 p-3 text-xs text-red-800">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="customer_type" :value="customerType">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Nombre completo *</label>
                        <input type="text" name="name" required value="{{ old('name') }}" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico *</label>
                        <input type="email" name="email" required value="{{ old('email') }}" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Teléfono</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">RUT *</label>
                        <input type="text" name="rut" value="{{ old('rut') }}" placeholder="76.123.456-0" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Razón social *</label>
                        <input type="text" name="business_name" value="{{ old('business_name') }}" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Giro *</label>
                        <input type="text" name="business_activity" value="{{ old('business_activity') }}" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Contraseña *</label>
                        <input type="password" name="password" required class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-obrava-azul mb-1">Confirmar contraseña *</label>
                        <input type="password" name="password_confirmation" required class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                    </div>
                </div>

                <x-button type="submit" variant="primary" size="lg" class="w-full">Crear cuenta</x-button>
            </form>
        </div>
    </div>
@endsection

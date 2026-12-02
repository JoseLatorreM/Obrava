@extends('layouts.app', ['title' => 'Aceptar invitación empresarial'])

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-[10px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-5">
            <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="h-12 w-12">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-obrava-acero">Invitación empresarial</p>
                <h1 class="text-2xl font-extrabold text-obrava-azul mt-1">{{ $membership->company->business_name }}</h1>
                <p class="text-xs text-obrava-acero mt-1">
                    Correo invitado: <strong>{{ $membership->invited_email }}</strong> · Rol: <strong>{{ $membership->role->label() }}</strong>
                </p>
            </div>

            @if ($errors->any())
                <div class="rounded-[8px] border border-red-200 bg-red-50 p-3 text-xs text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('empresa.invitacion.accept', $token) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Nombre completo</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Teléfono</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Crear contraseña</label>
                    <input type="password" name="password" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Confirmar contraseña</label>
                    <input type="password" name="password_confirmation" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2 text-sm">
                </div>
                <x-button type="submit" variant="primary" size="lg" class="w-full">Activar acceso empresarial</x-button>
            </form>
        </div>
    </div>
@endsection

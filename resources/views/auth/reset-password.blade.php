@extends('layouts.app', ['title' => 'Restablecer contraseña'])

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-[10px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-5">
            <div class="text-center space-y-2">
                <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="mx-auto h-11 w-11">
                <h1 class="text-xl font-extrabold text-obrava-azul">Crear nueva contraseña</h1>
                <p class="text-xs text-obrava-acero">Define una contraseña segura de al menos 8 caracteres para tu cuenta en OBRAVA.CL.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="rounded-[8px] border border-red-200 bg-red-50 p-3 text-xs font-medium text-red-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">
                <div>
                    <label for="new_pw_email" class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico</label>
                    <input id="new_pw_email"
                           type="email"
                           name="email"
                           required
                           value="{{ old('email', $request->email) }}"
                           class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none">
                </div>
                <div>
                    <label for="new_pw" class="block text-xs font-bold text-obrava-azul mb-1">Nueva contraseña</label>
                    <input id="new_pw"
                           type="password"
                           name="password"
                           required
                           autofocus
                           class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none">
                </div>
                <div>
                    <label for="new_pw_confirm" class="block text-xs font-bold text-obrava-azul mb-1">Confirmar contraseña</label>
                    <input id="new_pw_confirm"
                           type="password"
                           name="password_confirmation"
                           required
                           class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none">
                </div>
                <x-button type="submit" variant="primary" size="lg" class="w-full">Actualizar contraseña</x-button>
            </form>
        </div>
    </div>
@endsection

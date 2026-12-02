@extends('layouts.app', ['title' => 'Recuperar contraseña'])

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-[10px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-5">
            <div class="text-center space-y-2">
                <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="mx-auto h-11 w-11">
                <h1 class="text-xl font-extrabold text-obrava-azul">Recuperar contraseña</h1>
                <p class="text-xs text-obrava-acero">Ingresa tu correo electrónico registrado y te enviaremos un enlace seguro para restablecer tu clave.</p>
            </div>

            @if (session('status'))
                <div role="status" class="rounded-[8px] border border-emerald-300 bg-emerald-50 p-3 text-xs font-medium text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-[8px] border border-red-200 bg-red-50 p-3 text-xs font-medium text-red-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="reset_email" class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico</label>
                    <input id="reset_email"
                           type="email"
                           name="email"
                           required
                           autofocus
                           value="{{ old('email') }}"
                           placeholder="correo@empresa.cl"
                           class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none">
                </div>
                <x-button type="submit" variant="primary" size="lg" class="w-full">Enviar enlace de recuperación</x-button>
            </form>

            <div class="border-t border-obrava-linea pt-4 text-center text-xs">
                <a href="{{ route('login') }}" class="font-semibold text-obrava-azul hover:underline">&larr; Volver a iniciar sesión</a>
            </div>
        </div>
    </div>
@endsection

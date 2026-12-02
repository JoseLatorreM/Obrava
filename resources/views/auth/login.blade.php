@extends('layouts.app', ['title' => 'Acceso empresas'])

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-[10px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-6">
            <div class="text-center space-y-2">
                <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="mx-auto h-12 w-12">
                <h1 class="text-2xl font-extrabold text-obrava-azul">Ingresar a Mi Empresa</h1>
                <p class="text-xs text-obrava-acero">Accede al portal empresarial B2B de OBRAVA.CL.</p>
            </div>

            @if (session('status'))
                <div role="status" class="rounded-[8px] border border-emerald-300 bg-emerald-50 p-3 text-xs font-medium text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-[8px] border border-red-200 bg-red-50 p-3 text-xs text-red-800">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico</label>
                    <input type="email" name="email" required autofocus value="{{ old('email') }}" class="w-full rounded-[8px] border border-obrava-linea px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Contraseña</label>
                    <input type="password" name="password" required class="w-full rounded-[8px] border border-obrava-linea px-3 py-2.5 text-sm">
                </div>
                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="remember">
                        <span>Recordarme</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="font-semibold text-obrava-azul hover:underline">¿Olvidaste tu clave?</a>
                </div>
                <x-button type="submit" variant="primary" size="lg" class="w-full">Ingresar</x-button>
            </form>

            <div class="text-center text-xs text-obrava-acero border-t border-obrava-linea pt-4 space-y-1.5">
                <p>¿Tu empresa aún no tiene cuenta?</p>
                <a href="{{ route('empresa.registro') }}" class="inline-block font-bold text-obrava-azul underline">Registrar empresa por RUT gratis &rarr;</a>
            </div>
        </div>
    </div>
@endsection

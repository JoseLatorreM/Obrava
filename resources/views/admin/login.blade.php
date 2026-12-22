<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Acceso Administrativo — OBRAVA.CL</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-obrava-azul flex items-center justify-center p-4">
    <div class="w-full max-w-md space-y-6">
        <div class="text-center space-y-3">
            <a href="{{ route('inicio') }}" class="inline-flex items-center justify-center" aria-label="OBRAVA.CL">
                <img src="{{ asset('images/brand/logos/Horizontal_compacto_azul.svg') }}" alt="OBRAVA.CL — Abastecimiento industrial B2B" class="h-12 w-auto">
            </a>
            <p class="text-xs font-extrabold uppercase tracking-widest text-obrava-amarillo">
                Acceso Panel Administrativo
            </p>
        </div>

        <div class="rounded-[12px] bg-white p-6 sm:p-8 shadow-2xl border-t-4 border-obrava-amarillo space-y-6">
            <div>
                <h1 class="text-xl font-extrabold text-obrava-azul">Iniciar sesión</h1>
                <p class="text-xs text-obrava-acero mt-1">Ingresa con tus credenciales autorizadas de administración OBRAVA.</p>
            </div>

            @if ($errors->any())
                <div class="rounded-[8px] border border-red-200 bg-red-50 p-3 text-xs font-medium text-red-800 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="admin@obrava.cl"
                           class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-obrava-azul mb-1">Contraseña</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2 text-obrava-acero cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-obrava-linea text-obrava-azul">
                        <span>Mantener sesión iniciada</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="font-semibold text-obrava-azul hover:underline">¿Olvidaste tu clave?</a>
                </div>

                <button type="submit"
                        class="w-full rounded-[8px] bg-obrava-amarillo px-4 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600 transition cursor-pointer">
                    Ingresar al panel
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-white/70">
            <a href="{{ route('inicio') }}" class="hover:text-obrava-amarillo transition">&larr; Volver a OBRAVA.CL</a>
        </p>
    </div>
</body>
</html>

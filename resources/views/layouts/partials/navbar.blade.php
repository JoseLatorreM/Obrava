<header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-obrava-azul text-white shadow-sm">
    {{-- Cabecera principal V4.2 --}}
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex min-h-[82px] items-center justify-between gap-4 py-3">
            {{-- Logo maestro horizontal compacto sobre azul (SVG oficial V4.2) --}}
            <a href="{{ route('inicio') }}" class="shrink-0 block" aria-label="OBRAVA.CL — Soluciones industriales">
                <img src="{{ asset('images/brand/logos/Horizontal_compacto_azul.svg') }}"
                     alt="OBRAVA.CL — Soluciones industriales"
                     class="h-10 sm:h-11 w-auto">
            </a>

            {{-- Buscador blanco amplio --}}
            <div class="hidden md:block flex-1 max-w-2xl">
                <livewire:product-search-bar />
            </div>

            {{-- Accesos Mi empresa y Carro --}}
            <div class="flex items-center gap-2 sm:gap-4">
                @auth
                    @if (auth()->user()->isStaff())
                        <a href="{{ route('admin.shortcut') }}"
                           class="hidden lg:inline-flex items-center px-2.5 py-1.5 rounded text-xs font-bold bg-white/10 text-obrava-amarillo hover:bg-white/20 transition">
                            Admin OBRAVA
                        </a>
                    @endif

                    <a href="{{ auth()->user()->activeMembership() ? route('portal.resumen') : route('cuenta.index') }}"
                       class="inline-flex items-center gap-2 px-3 py-2 text-xs sm:text-sm font-semibold text-white hover:text-obrava-amarillo transition">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="7" r="3.5"/>
                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                        </svg>
                        <span class="hidden sm:inline">Mi empresa</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-2 px-3 py-2 text-xs sm:text-sm font-semibold text-white hover:text-obrava-amarillo transition">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="7" r="3.5"/>
                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                        </svg>
                        <span class="hidden sm:inline">Mi empresa</span>
                    </a>
                @endauth

                <livewire:cart-counter />

                <button type="button"
                        @click="mobileOpen = !mobileOpen"
                        class="md:hidden inline-flex items-center justify-center rounded-md p-2 text-white hover:bg-white/10"
                        aria-label="Abrir menú">
                    <svg x-show="!mobileOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg x-show="mobileOpen" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Buscador móvil --}}
        <div class="pb-3 md:hidden">
            <livewire:product-search-bar />
        </div>
    </div>

    {{-- Segunda barra de navegación V4.2 --}}
    <nav class="border-t border-white/15 bg-obrava-azul" aria-label="Navegación principal">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-6 overflow-x-auto py-3 text-xs sm:text-[13px] font-semibold whitespace-nowrap">
                <a href="{{ route('catalogo') }}" class="text-white hover:text-obrava-amarillo transition">Catálogo</a>
                <a href="{{ route('rfq.public.create') }}" class="text-white hover:text-obrava-amarillo transition">Cotizar</a>
                <a href="{{ route('empresas.info') }}" class="text-white hover:text-obrava-amarillo transition">OBRAVA Empresas</a>
                <a href="{{ route('conocenos') }}" class="hidden sm:inline text-white/80 hover:text-obrava-amarillo transition">Conócenos</a>
                <a href="{{ route('contacto') }}" class="hidden sm:inline text-white/80 hover:text-obrava-amarillo transition">Contacto</a>

                @guest
                    @if (config('obrava.preview.company_registration_enabled', false))
                        <a href="{{ route('empresa.registro') }}" class="ml-auto text-obrava-amarillo font-bold hover:underline">
                            Crear cuenta empresa &rarr;
                        </a>
                    @else
                        <a href="{{ route('contacto') }}" class="ml-auto text-obrava-amarillo font-bold hover:underline">
                            Solicitar acceso empresa &rarr;
                        </a>
                    @endif
                @else
                    @if (auth()->user()->activeMembership())
                        <a href="{{ route('portal.cotizador') }}" class="ml-auto text-obrava-amarillo font-bold hover:underline">
                            Ir al Cotizador B2B &rarr;
                        </a>
                    @elseif (config('obrava.preview.company_registration_enabled', false))
                        <a href="{{ route('empresa.registro') }}" class="ml-auto text-obrava-amarillo font-bold hover:underline">
                            Registrar empresa por RUT &rarr;
                        </a>
                    @else
                        <a href="{{ route('contacto') }}" class="ml-auto text-obrava-amarillo font-bold hover:underline">
                            Solicitar acceso empresa &rarr;
                        </a>
                    @endif
                @endguest
            </div>
        </div>
    </nav>

    {{-- Menú móvil desplegable --}}
    <div x-show="mobileOpen" x-cloak class="md:hidden border-t border-white/15 bg-obrava-azul-800 px-4 py-3 space-y-2 text-sm font-semibold">
        <a href="{{ route('catalogo') }}" class="block py-1.5 text-white">Catálogo</a>
        <a href="{{ route('rfq.public.create') }}" class="block py-1.5 text-white">Solicitar cotización</a>
        <a href="{{ route('empresas.info') }}" class="block py-1.5 text-white">OBRAVA Empresas</a>
        <a href="{{ route('conocenos') }}" class="block py-1.5 text-white/85">Conócenos</a>
        <a href="{{ route('contacto') }}" class="block py-1.5 text-white/85">Contacto</a>
        @guest
            @if (config('obrava.preview.company_registration_enabled', false))
                <a href="{{ route('empresa.registro') }}" class="block py-1.5 text-obrava-amarillo font-bold">Crear cuenta empresa &rarr;</a>
            @else
                <a href="{{ route('contacto') }}" class="block py-1.5 text-obrava-amarillo font-bold">Solicitar acceso empresa &rarr;</a>
            @endif
        @endguest
    </div>
</header>

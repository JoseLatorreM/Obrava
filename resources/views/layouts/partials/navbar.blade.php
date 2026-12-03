@php
    $siteSettings = app(\App\Settings\SiteSettings::class);

    $navLinkBase = 'inline-flex items-center rounded-sm px-3 py-3 text-[13px] font-semibold transition-colors';
    $navLinkIdle = 'text-white/85 hover:text-obrava-amarillo';
    $navLinkActive = 'text-obrava-amarillo';

    $isCatalog = request()->routeIs('catalogo') || request()->routeIs('categoria.show') || request()->routeIs('producto.show');
    $isCompanies = request()->routeIs('empresas.info') || request()->routeIs('empresa.registro');
    $isAbout = request()->routeIs('conocenos');
    $isContact = request()->routeIs('contacto');
@endphp

{{-- Barra de abastecimiento --}}
<div class="bg-obrava-amarillo text-obrava-azul">
    <div class="mx-auto flex min-h-9 max-w-7xl items-center justify-between gap-4 px-4 text-[11px] font-semibold sm:px-6 sm:text-xs lg:px-8">
        <p class="inline-flex items-center gap-2">
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M13 2 4.5 13H11l-1 9 8.5-11H12z"/>
            </svg>
            Abastecimiento industrial para empresas y obras
        </p>

        <div class="hidden items-center gap-5 sm:flex">
            <a href="{{ route('inicio') }}#como-cotizar" class="rounded-sm hover:underline hover:underline-offset-4">
                Cómo cotizar
            </a>
            <a href="mailto:{{ $siteSettings->sales_email }}" class="rounded-sm hover:underline hover:underline-offset-4">
                {{ $siteSettings->sales_email }}
            </a>
            <a href="{{ route('catalogo') }}" class="inline-flex items-center gap-1 rounded-sm font-extrabold hover:underline hover:underline-offset-4">
                Catálogo
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </a>
        </div>
    </div>
</div>

<header class="sticky top-0 z-50 bg-obrava-azul text-white shadow-[0_10px_30px_rgba(11,31,59,0.18)]" data-site-header>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex min-h-[76px] items-center justify-between gap-3 py-3">
            <a href="{{ route('inicio') }}" class="block shrink-0 rounded-sm" aria-label="OBRAVA.CL — Inicio">
                <img src="{{ asset('images/brand/logos/Horizontal_Color_fondo_azul.svg') }}"
                     alt="OBRAVA.CL — Soluciones industriales"
                     class="h-9 w-auto sm:h-11">
            </a>

            <div class="hidden max-w-2xl flex-1 md:block">
                <livewire:product-search-bar />
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2">
                <a href="{{ route('catalogo') }}"
                   class="hidden items-center gap-2 rounded-md px-3 py-2 text-xs font-bold text-white/90 transition-colors hover:bg-white/10 hover:text-obrava-amarillo lg:inline-flex">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>
                    </svg>
                    Catálogo
                </a>

                @auth
                    <a href="{{ auth()->user()->activeMembership() ? route('portal.resumen') : route('cuenta.index') }}"
                       class="inline-flex min-h-10 items-center gap-2 rounded-md px-2.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-white/10 hover:text-obrava-amarillo sm:text-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="7" r="3.5"/>
                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                        </svg>
                        <span class="sr-only sm:not-sr-only">Mi empresa</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex min-h-10 items-center gap-2 rounded-md px-2.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-white/10 hover:text-obrava-amarillo sm:text-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="7" r="3.5"/>
                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                        </svg>
                        <span class="sr-only sm:not-sr-only">Acceso empresa</span>
                    </a>
                @endauth

                <livewire:cart-counter />

                <button type="button"
                        data-mobile-menu-toggle
                        aria-expanded="false"
                        aria-controls="mobile-nav"
                        aria-label="Abrir menú"
                        class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-md text-white transition-colors hover:bg-white/10 md:hidden">
                    <svg data-menu-icon-open class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                    <svg data-menu-icon-close class="hidden h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="pb-3 md:hidden">
            <livewire:product-search-bar />
        </div>
    </div>

    {{-- Navegación de escritorio --}}
    <nav aria-label="Navegación principal" class="hidden border-t border-white/15 bg-obrava-azul-800 md:block">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <ul class="flex items-center gap-1">
                <li>
                    <a href="{{ route('catalogo') }}"
                       @if ($isCatalog) aria-current="page" @endif
                       class="{{ $navLinkBase }} {{ $isCatalog ? $navLinkActive : $navLinkIdle }}">
                        Catálogo
                    </a>
                </li>
                <li>
                    <a href="{{ route('inicio') }}#como-cotizar" class="{{ $navLinkBase }} {{ $navLinkIdle }}">
                        Cómo cotizar
                    </a>
                </li>
                <li>
                    <a href="{{ route('empresas.info') }}"
                       @if ($isCompanies) aria-current="page" @endif
                       class="{{ $navLinkBase }} {{ $isCompanies ? $navLinkActive : $navLinkIdle }}">
                        OBRAVA Empresas
                    </a>
                </li>
                <li>
                    <a href="{{ route('conocenos') }}"
                       @if ($isAbout) aria-current="page" @endif
                       class="{{ $navLinkBase }} {{ $isAbout ? $navLinkActive : $navLinkIdle }}">
                        Conócenos
                    </a>
                </li>
                <li>
                    <a href="{{ route('contacto') }}"
                       @if ($isContact) aria-current="page" @endif
                       class="{{ $navLinkBase }} {{ $isContact ? $navLinkActive : $navLinkIdle }}">
                        Contacto
                    </a>
                </li>
            </ul>

            <a href="{{ route('rfq.public.create') }}"
               class="inline-flex items-center gap-2 rounded-md bg-obrava-amarillo px-4 py-2 text-xs font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600">
                Solicitar cotización
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </a>
        </div>
    </nav>

    {{-- Panel móvil: se muestra con JavaScript sin depender de hover --}}
    <div id="mobile-nav" data-mobile-panel hidden class="border-t border-white/15 bg-obrava-azul-800 md:hidden">
        <nav aria-label="Navegación móvil" class="mx-auto max-w-7xl px-4 py-3 sm:px-6">
            <ul class="divide-y divide-white/10">
                <li>
                    <a href="{{ route('catalogo') }}"
                       @if ($isCatalog) aria-current="page" @endif
                       class="flex min-h-12 items-center justify-between py-3 text-sm font-semibold {{ $isCatalog ? 'text-obrava-amarillo' : 'text-white' }}">
                        Catálogo
                        <svg class="h-4 w-4 text-white/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
                    </a>
                </li>
                <li>
                    <a href="{{ route('inicio') }}#como-cotizar" class="flex min-h-12 items-center justify-between py-3 text-sm font-semibold text-white">
                        Cómo cotizar
                        <svg class="h-4 w-4 text-white/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
                    </a>
                </li>
                <li>
                    <a href="{{ route('empresas.info') }}"
                       @if ($isCompanies) aria-current="page" @endif
                       class="flex min-h-12 items-center justify-between py-3 text-sm font-semibold {{ $isCompanies ? 'text-obrava-amarillo' : 'text-white' }}">
                        OBRAVA Empresas
                        <svg class="h-4 w-4 text-white/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
                    </a>
                </li>
                <li>
                    <a href="{{ route('conocenos') }}"
                       @if ($isAbout) aria-current="page" @endif
                       class="flex min-h-12 items-center justify-between py-3 text-sm font-semibold {{ $isAbout ? 'text-obrava-amarillo' : 'text-white' }}">
                        Conócenos
                        <svg class="h-4 w-4 text-white/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
                    </a>
                </li>
                <li>
                    <a href="{{ route('contacto') }}"
                       @if ($isContact) aria-current="page" @endif
                       class="flex min-h-12 items-center justify-between py-3 text-sm font-semibold {{ $isContact ? 'text-obrava-amarillo' : 'text-white' }}">
                        Contacto
                        <svg class="h-4 w-4 text-white/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
                    </a>
                </li>
            </ul>

            <div class="grid gap-2 py-4">
                <a href="{{ route('rfq.public.create') }}"
                   class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-obrava-amarillo px-4 py-3 text-sm font-extrabold text-obrava-azul">
                    Solicitar cotización
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                </a>

                @auth
                    <a href="{{ auth()->user()->activeMembership() ? route('portal.resumen') : route('cuenta.index') }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-md border border-white/25 px-4 py-3 text-sm font-semibold text-white">
                        Mi empresa
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-md border border-white/25 px-4 py-3 text-sm font-semibold text-white">
                        Acceso empresa
                    </a>
                @endauth
            </div>
        </nav>
    </div>
</header>

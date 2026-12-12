<header class="sticky top-0 z-20 border-b border-[#CBD5E1] bg-white px-4 py-3.5 sm:px-6 lg:px-8">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <button type="button"
                    x-ref="menuToggle"
                    @click="mobileMenuOpen = true"
                    :aria-expanded="mobileMenuOpen ? 'true' : 'false'"
                    aria-controls="portal-sidebar"
                    class="inline-flex items-center justify-center rounded-lg border border-[#CBD5E1] p-2 text-[#0B1F3B] hover:bg-[#F8FAFC] lg:hidden"
                    aria-label="Abrir menú del portal">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div>
                <h1 class="text-lg font-extrabold tracking-tight text-[#0B1F3B] sm:text-xl">{{ $pageHeading }}</h1>
                @if (! empty($pageSubheading))
                    <p class="text-xs text-[#64748B]">{{ $pageSubheading }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-1 items-center justify-end gap-3 sm:flex-initial">
            <form method="GET" action="{{ route('portal.catalogo') }}" class="hidden md:block">
                <label for="portal_quick_search" class="sr-only">Buscar en catálogo empresa</label>
                <input id="portal_quick_search"
                       type="search"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Buscar SKU, norma o insumo..."
                       class="w-64 rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3.5 py-2 text-sm text-[#0B1F3B] placeholder-[#64748B] focus:border-[#0B1F3B] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0B1F3B]">
            </form>

            @if ($membership->role->canCreateRfq())
                <a href="{{ route('portal.cotizador') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-[#F4C542] px-4 py-2 text-xs font-extrabold text-[#0B1F3B] shadow-xs hover:bg-[#E9B834] focus:outline-none focus:ring-2 focus:ring-[#0B1F3B]">
                    <span>+ Cotizar requerimiento</span>
                </a>
            @endif
        </div>
    </div>
</header>

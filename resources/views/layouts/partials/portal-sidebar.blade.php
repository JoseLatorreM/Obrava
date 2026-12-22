@php
    $activeMemberships = auth()->user()
        ->memberships()
        ->where('status', 'activa')
        ->whereNull('revoked_at')
        ->with('company')
        ->get();

    $navItems = [
        ['label' => 'Resumen', 'route' => 'portal.resumen', 'match' => ['portal.resumen'], 'stage' => null],
        ['label' => 'BRAVO IA', 'route' => 'portal.bravo', 'match' => ['portal.bravo'], 'stage' => 'IA'],
        ['label' => 'Catálogo', 'route' => 'portal.catalogo', 'match' => ['portal.catalogo'], 'stage' => null],
        ['label' => 'Mis productos', 'route' => 'portal.mis-productos.index', 'match' => ['portal.mis-productos.*'], 'stage' => 'Vender'],
        ['label' => 'Cotizador IA', 'route' => 'portal.cotizador', 'match' => ['portal.cotizador', 'portal.rfq.show'], 'stage' => null],
        ['label' => 'Cotizaciones', 'route' => 'portal.cotizaciones', 'match' => ['portal.cotizaciones', 'portal.cotizaciones.show'], 'stage' => null],
        ['label' => 'Órdenes', 'route' => 'portal.ordenes', 'match' => ['portal.ordenes'], 'stage' => null],
        ['label' => 'Despachos', 'route' => 'portal.despachos', 'match' => ['portal.despachos'], 'stage' => 'P1'],
        ['label' => 'Facturas', 'route' => 'portal.facturas', 'match' => ['portal.facturas'], 'stage' => config('sii.enabled') ? 'SII' : 'P1'],
        ['label' => 'Presupuestos', 'route' => 'portal.presupuestos', 'match' => ['portal.presupuestos'], 'stage' => 'P2'],
        ['label' => 'Reportes', 'route' => 'portal.reportes', 'match' => ['portal.reportes'], 'stage' => 'P2'],
        ['label' => 'Mi ejecutivo', 'route' => 'portal.ejecutivo', 'match' => ['portal.ejecutivo'], 'stage' => null],
        ['label' => 'Configuración', 'route' => 'portal.configuracion', 'match' => ['portal.configuracion'], 'stage' => null],
    ];
@endphp

<div x-cloak x-show="mobileMenuOpen" @click="mobileMenuOpen = false" class="fixed inset-0 z-30 bg-slate-950/60 lg:hidden"></div>

<aside id="portal-sidebar"
       :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       :aria-hidden="(! mobileMenuOpen && ! isDesktop) ? 'true' : 'false'"
       :inert="(! mobileMenuOpen && ! isDesktop) || null"
       class="fixed inset-y-0 left-0 z-40 flex w-72 shrink-0 flex-col bg-[#0B1F3B] text-white transition-transform duration-200 lg:static">
    {{-- Brand Header --}}
    <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
        <a href="{{ route('portal.resumen') }}" class="inline-flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-[#F4C542] rounded">
            <img src="{{ asset('images/brand/logos/Horizontal_compacto_azul.svg') }}"
                 alt="OBRAVA.CL — Abastecimiento industrial B2B"
                 class="h-8 w-auto">
        </a>
        <button type="button" @click="mobileMenuOpen = false; $nextTick(() => $refs.menuToggle?.focus())" class="rounded p-1 text-slate-300 hover:text-white lg:hidden" aria-label="Cerrar menú">
            ✕
        </button>
    </div>

    {{-- Company Context & Switcher --}}
    <div class="border-b border-white/10 px-5 py-4 space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-300">Empresa activa</span>
            <span class="inline-flex items-center rounded px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $company->isVerifiedActive() ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-[#F4C542]/20 text-[#F4C542] border border-[#F4C542]/40' }}">
                {{ $company->isVerifiedActive() ? 'Verificada' : 'En revisión' }}
            </span>
        </div>

        <div>
            <p class="truncate text-sm font-bold text-white">{{ $company->business_name }}</p>
            <p class="font-mono text-xs text-slate-300">RUT {{ $company->rut_display }}</p>
        </div>

        @if ($activeMemberships->count() > 1)
            <form method="POST" action="{{ route('portal.switch-company') }}" class="pt-1">
                @csrf
                <label for="company_switcher" class="sr-only">Cambiar empresa activa</label>
                <select id="company_switcher"
                        name="company_id"
                        onchange="this.form.submit()"
                        class="w-full rounded-md border border-white/20 bg-slate-900/70 px-2.5 py-1.5 text-xs font-medium text-white focus:border-[#F4C542] focus:outline-none">
                    @foreach ($activeMemberships as $m)
                        @if ($m->company)
                            <option value="{{ $m->company_id }}" @selected($m->company_id === $company->id)>
                                {{ $m->company->business_name }} ({{ $m->company->rut_display }})
                            </option>
                        @endif
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    {{-- 11 Official Menu Sections --}}
    <nav aria-label="Menú Portal Empresa" class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        @foreach ($navItems as $item)
            @php
                $isActive = request()->routeIs(...$item['match']);
            @endphp
            <a href="{{ route($item['route']) }}"
               class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-semibold transition {{ $isActive ? 'bg-[#F4C542] text-[#0B1F3B]' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                <span>{{ $item['label'] }}</span>
                @if ($item['stage'])
                    <span class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold {{ $isActive ? 'bg-[#0B1F3B] text-[#F4C542]' : 'bg-white/10 text-slate-300' }}">
                        {{ $item['stage'] }}
                    </span>
                @endif
            </a>
        @endforeach
    </nav>

    {{-- User & Role Footer --}}
    <div class="border-t border-white/10 px-5 py-4 space-y-3">
        <div class="text-xs">
            <p class="font-bold text-white truncate">{{ auth()->user()->name }}</p>
            <p class="text-slate-300">{{ $membership->role->label() }}{{ $membership->department ? ' · '.$membership->department->name : '' }}</p>
        </div>

        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('inicio') }}" class="text-xs font-semibold text-slate-300 hover:text-[#F4C542]">
                ← Sitio público
            </a>
            <form method="POST" action="{{ url('/logout') }}">
                @csrf
                <button type="submit" class="cursor-pointer rounded border border-white/20 px-2.5 py-1 text-xs font-semibold text-slate-200 hover:border-[#F4C542] hover:text-[#F4C542]">
                    Salir
                </button>
            </form>
        </div>
    </div>
</aside>

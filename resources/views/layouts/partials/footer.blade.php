@php
    $siteSettings = app(\App\Settings\SiteSettings::class);
    $visibleRootSlugs = app(\App\Services\Catalog\RootCategoryVisibility::class)->visibleRootSlugs();
    $footerCategories = \App\Models\Category::query()
        ->whereNull('parent_id')
        ->where('is_active', true)
        ->whereIn('slug', $visibleRootSlugs)
        ->orderBy('sort_order')
        ->get();
    $phoneHref = preg_replace('/[^\d+]/', '', $siteSettings->contact_phone);
@endphp

<footer class="border-t-4 border-obrava-amarillo bg-obrava-azul text-white">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <a href="{{ route('inicio') }}" class="inline-block rounded-sm" aria-label="OBRAVA.CL — Inicio">
                    <img src="{{ asset('images/brand/logos/Horizontal_Color_fondo_azul.svg') }}"
                         alt="OBRAVA.CL — Abastecimiento industrial B2B"
                         class="h-12 w-auto">
                </a>
                <p class="mt-4 max-w-xs text-sm leading-relaxed text-white/70">
                    Centralizamos oferta de proveedores industriales. Buscamos, cotizamos y coordinamos requerimientos para obras y empresas.
                </p>
                <p class="mt-4 text-xs leading-relaxed text-white/65">
                    {{ $siteSettings->delivery_notice }}
                </p>
            </div>

            <nav aria-label="Navegación del sitio">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">Navegación</h2>
                <ul class="mt-4 space-y-2.5 text-sm text-white/75">
                    <li><a href="{{ route('catalogo') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Catálogo</a></li>
                    <li><a href="{{ route('comparador.index') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Comparador</a></li>
                    <li><a href="{{ route('inicio') }}#como-cotizar" class="rounded-sm transition-colors hover:text-obrava-amarillo">Cómo cotizar</a></li>
                    <li><a href="{{ route('guias.index') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Guías</a></li>
                    <li><a href="{{ route('newsletter.index') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Newsletter</a></li>
                    <li><a href="{{ route('catalogos.index') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Catálogos PDF</a></li>
                    <li><a href="{{ route('empresas.info') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">OBRAVA Empresas</a></li>
                    <li><a href="{{ route('conocenos') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Conócenos</a></li>
                    <li><a href="{{ route('contacto') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Contacto</a></li>
                    <li><a href="{{ route('bravo.public') }}" class="rounded-sm font-semibold text-obrava-amarillo transition-colors hover:underline">Cotizar con BRAVO</a></li>
                    <li><a href="{{ route('rfq.public.create') }}" class="rounded-sm text-white/70 transition-colors hover:text-obrava-amarillo">Enviar un listado</a></li>
                </ul>
            </nav>

            <nav aria-label="Categorías del catálogo">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">Categorías</h2>
                <ul class="mt-4 space-y-2.5 text-sm text-white/75">
                    @foreach ($footerCategories as $category)
                        <li>
                            <a href="{{ route('categoria.show', $category->slug) }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">
                                {{ $category->name }}
                            </a>
                        </li>
                    @endforeach
                    <li>
                        <a href="{{ route('catalogo') }}" class="rounded-sm font-semibold text-white transition-colors hover:text-obrava-amarillo">
                            Ver todo el catálogo
                        </a>
                    </li>
                </ul>
            </nav>

            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">Contacto comercial</h2>
                <ul class="mt-4 space-y-3 text-sm text-white/75">
                    @if ($siteSettings->contact_email !== '' && $siteSettings->contact_email !== $siteSettings->sales_email)
                        <li>
                            <span class="block text-[11px] uppercase tracking-wide text-white/65">Correo general</span>
                            <a href="mailto:{{ $siteSettings->contact_email }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">{{ $siteSettings->contact_email }}</a>
                        </li>
                    @endif
                    @if ($siteSettings->sales_email !== '')
                        <li>
                            <span class="block text-[11px] uppercase tracking-wide text-white/65">Ventas y cotizaciones</span>
                            <a href="mailto:{{ $siteSettings->sales_email }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">{{ $siteSettings->sales_email }}</a>
                        </li>
                    @endif
                    <li>
                        <span class="block text-[11px] uppercase tracking-wide text-white/65">Teléfono</span>
                        <a href="tel:{{ $phoneHref }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">{{ $siteSettings->contact_phone }}</a>
                    </li>
                    <li>
                        <span class="block text-[11px] uppercase tracking-wide text-white/65">Horario</span>
                        {{ $siteSettings->business_hours }}
                    </li>
                    <li>
                        <span class="block text-[11px] uppercase tracking-wide text-white/65">Operación</span>
                        {{ $siteSettings->address }}
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="border-t border-white/15">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-5">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">Newsletter mensual</h2>
                    <p class="mt-2 text-sm leading-relaxed text-white/75">
                        Una selección al mes de productos, criterios técnicos y novedades para abastecer tu obra.
                    </p>
                    <a href="{{ route('newsletter.index') }}" class="mt-2 inline-block text-xs font-semibold text-white/70 underline transition-colors hover:text-obrava-amarillo">
                        Ver qué incluye y elegir tu área →
                    </a>
                </div>
                <div class="lg:col-span-7">
                    @include('newsletter.partials.form', ['showStatus' => ! request()->routeIs('newsletter.index')])
                </div>
            </div>
        </div>
    </div>

    <div class="border-t border-white/15">
        <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-3 px-4 py-5 text-xs text-white/60 sm:flex-row sm:items-center sm:px-6 lg:px-8">
            <p><strong class="font-semibold text-white/80">OBRAVA.CL</strong> · Tu operación no se detiene. Nosotros tampoco. · {{ now()->year }}</p>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <a href="{{ route('legal.terminos') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Términos y condiciones</a>
                <a href="{{ route('legal.politicas') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Políticas de privacidad</a>
                @if (config('obrava.preview.company_registration_enabled', false))
                    <a href="{{ route('empresa.registro') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Crear cuenta empresa</a>
                @else
                    <a href="{{ route('contacto') }}" class="rounded-sm transition-colors hover:text-obrava-amarillo">Solicitar acceso empresa</a>
                @endif
            </div>
        </div>
    </div>
</footer>

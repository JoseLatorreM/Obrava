@php
    $siteSettings = app(\App\Settings\SiteSettings::class);
    $footerCategories = \App\Models\Category::query()
        ->whereNull('parent_id')
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->limit(6)
        ->get();
@endphp

<footer class="bg-obrava-azul text-white mt-14 border-t-4 border-obrava-amarillo">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 gap-10 md:grid-cols-2 lg:grid-cols-4">
            <div class="space-y-4">
                <a href="{{ route('inicio') }}" class="inline-block" aria-label="OBRAVA.CL">
                    <img src="{{ asset('images/brand/logos/Horizontal_Color_fondo_azul.svg') }}"
                         alt="OBRAVA.CL — Soluciones industriales. Tu aliado de abastecimiento."
                         class="h-14 w-auto">
                </a>
                <p class="text-sm text-white/75 leading-relaxed">
                    Centralizamos oferta de proveedores industriales. Buscamos, cotizamos y coordinamos requerimientos para obras y empresas.
                </p>
            </div>

            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo mb-4">Categorías</h3>
                <ul class="space-y-2 text-sm text-white/80">
                    <li><a href="{{ route('catalogo') }}" class="hover:text-obrava-amarillo transition">Ver todo el catálogo</a></li>
                    @foreach ($footerCategories as $category)
                        <li>
                            <a href="{{ route('categoria.show', $category->slug) }}" class="hover:text-obrava-amarillo transition">
                                {{ $category->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo mb-4">Plataforma B2B</h3>
                <ul class="space-y-2 text-sm text-white/80">
                    @if (config('obrava.preview.company_registration_enabled', false))
                        <li><a href="{{ route('empresa.registro') }}" class="hover:text-obrava-amarillo transition">Crear cuenta empresa (RUT)</a></li>
                    @else
                        <li><a href="{{ route('contacto') }}" class="hover:text-obrava-amarillo transition">Solicitar acceso empresa</a></li>
                    @endif
                    <li><a href="{{ route('rfq.public.create') }}" class="hover:text-obrava-amarillo transition">Solicitar cotización / fuera de catálogo</a></li>
                    <li><a href="{{ route('empresas.info') }}" class="hover:text-obrava-amarillo transition">OBRAVA Empresas</a></li>
                    <li><a href="{{ route('conocenos') }}" class="hover:text-obrava-amarillo transition">Conócenos</a></li>
                    <li><a href="{{ route('legal.terminos') }}" class="hover:text-obrava-amarillo transition">Términos y condiciones</a></li>
                    <li><a href="{{ route('legal.politicas') }}" class="hover:text-obrava-amarillo transition">Políticas de privacidad y despacho</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo mb-4">Contacto comercial</h3>
                <ul class="space-y-2 text-sm text-white/80">
                    <li><span class="text-white/55">Correo:</span> <a href="mailto:{{ $siteSettings->contact_email }}" class="hover:text-obrava-amarillo">{{ $siteSettings->contact_email }}</a></li>
                    <li><span class="text-white/55">Ventas:</span> <a href="mailto:{{ $siteSettings->sales_email }}" class="hover:text-obrava-amarillo">{{ $siteSettings->sales_email }}</a></li>
                    <li><span class="text-white/55">Teléfono:</span> {{ $siteSettings->contact_phone }}</li>
                    <li><span class="text-white/55">Horario:</span> {{ $siteSettings->business_hours }}</li>
                    <li><span class="text-white/55">Operación:</span> {{ $siteSettings->address }}</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="border-t border-white/15">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-white/70">
            <strong>OBRAVA.CL · Soluciones industriales</strong>
            <span>Tu aliado de abastecimiento.</span>
        </div>
    </div>
</footer>

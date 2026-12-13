{{-- Entrada al cotizador BRAVO. La pantalla completa vive en /bravo. --}}
<section id="bravo" class="scroll-mt-28 border-b border-obrava-linea bg-obrava-azul py-14 text-white sm:py-16 md:scroll-mt-24" aria-labelledby="bravo-title">
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:items-center lg:gap-14 lg:px-8">
        <div class="lg:col-span-5">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-obrava-amarillo">BRAVO / Cotizador</p>
            <h2 id="bravo-title" class="mt-3 text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                Cotiza con nuestro<br>
                <span class="text-obrava-amarillo">agente BRAVO.</span>
            </h2>
            <p class="mt-4 max-w-md text-sm leading-relaxed text-white/75 sm:text-base">
                Cuéntale qué necesitas, revisa productos y cantidades, y recibe tu cotización en PDF por correo o WhatsApp.
                Sin carrito y sin recorrer decenas de páginas.
            </p>
            <a href="{{ route('rfq.public.create') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-obrava-amarillo underline decoration-obrava-amarillo/60 decoration-2 underline-offset-4 hover:text-white">
                ¿Ya tienes una lista? Envíala aquí
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5"/>
                </svg>
            </a>
        </div>

        <div class="lg:col-span-7" x-data="{ message: '' }">
            <form method="GET" action="{{ route('bravo.public') }}" class="rounded-lg border border-white/15 bg-white p-5 text-obrava-azul sm:p-6">
                <label for="home_bravo_message" class="block text-sm font-extrabold text-obrava-azul">¿Qué necesitas cotizar?</label>
                <textarea id="home_bravo_message"
                          name="q"
                          x-model="message"
                          rows="3"
                          maxlength="1000"
                          placeholder="Ej.: 30 cascos de seguridad y 20 taladros para una obra..."
                          class="mt-2 w-full rounded-md border border-obrava-linea bg-obrava-superficie px-3.5 py-3 text-sm text-obrava-azul placeholder:text-obrava-acero focus:border-obrava-azul focus:bg-white focus:outline-none focus:ring-2 focus:ring-obrava-azul"></textarea>

                <div class="mt-3 flex flex-wrap gap-2" aria-label="Ejemplos de solicitud">
                    <button type="button"
                            @click="message = 'Necesito 30 cascos de seguridad y 50 pares de guantes anticorte.'"
                            class="inline-flex min-h-9 items-center rounded border border-obrava-linea bg-obrava-superficie px-3 py-1.5 text-xs font-semibold text-obrava-azul hover:border-obrava-azul">
                        Equipo de protección
                    </button>
                    <button type="button"
                            @click="message = 'Necesito 10 taladros industriales de 18 V y repuestos.'"
                            class="inline-flex min-h-9 items-center rounded border border-obrava-linea bg-obrava-superficie px-3 py-1.5 text-xs font-semibold text-obrava-azul hover:border-obrava-azul">
                        Herramientas
                    </button>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[11px] leading-relaxed text-obrava-acero">
                        BRAVO interpreta y tú revisas antes de enviar. Precios referenciales.
                    </p>
                    <button type="submit"
                            class="inline-flex min-h-11 items-center gap-2 rounded-md bg-obrava-amarillo px-4 py-2.5 text-sm font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600">
                        Cotizar con BRAVO
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

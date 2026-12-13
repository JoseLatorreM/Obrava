<div class="ob-bravo-workspace">
    <ol class="mb-8 grid grid-cols-3 gap-2 border-y border-obrava-linea py-3 text-[10px] font-extrabold uppercase tracking-[0.14em] text-obrava-acero sm:gap-4 sm:text-[11px]" aria-label="Etapas de la cotización">
        <li class="flex items-center gap-2 {{ $step === 'start' ? 'text-obrava-azul' : '' }}">
            <span class="grid h-6 w-6 place-items-center border {{ $step === 'start' ? 'border-obrava-azul bg-obrava-azul text-white' : 'border-obrava-linea' }}">1</span>
            Necesidad
        </li>
        <li class="flex items-center gap-2 {{ $step === 'review' ? 'text-obrava-azul' : '' }}">
            <span class="grid h-6 w-6 place-items-center border {{ $step === 'review' ? 'border-obrava-azul bg-obrava-azul text-white' : 'border-obrava-linea' }}">2</span>
            Revisión
        </li>
        <li class="flex items-center gap-2 {{ $step === 'contact' || $step === 'sent' ? 'text-obrava-azul' : '' }}">
            <span class="grid h-6 w-6 place-items-center border {{ $step === 'contact' || $step === 'sent' ? 'border-obrava-azul bg-obrava-azul text-white' : 'border-obrava-linea' }}">3</span>
            Entrega
        </li>
    </ol>

    @if ($errorMessage)
        <div role="alert" class="mb-6 border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($step === 'start')
        <div class="grid gap-8 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-7">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-obrava-acero">Paso 1 de 3</p>
                <h2 class="mt-2 text-2xl font-extrabold text-obrava-azul sm:text-3xl">Cuéntale a BRAVO qué necesitas.</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-obrava-acero">
                    Escribe productos y cantidades, o pega tu lista. BRAVO interpreta la solicitud y tú revisas cada línea antes de enviarla.
                </p>

                <div class="mt-6">
                    <label for="bravo_raw_text" class="block text-sm font-extrabold text-obrava-azul">Tu requerimiento</label>
                    <textarea id="bravo_raw_text"
                              wire:model="rawText"
                              rows="6"
                              maxlength="10000"
                              placeholder="Ej.: 30 cascos de seguridad, 50 pares de guantes anticorte y 10 taladros de 18 V."
                              class="mt-2 w-full rounded-md border border-obrava-linea bg-white px-3.5 py-3 text-sm text-obrava-azul placeholder:text-obrava-acero focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul"></textarea>
                    @error('rawText')
                        <p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-3 flex flex-wrap gap-2" aria-label="Ejemplos de solicitud">
                    <button type="button" wire:click="useExample('30 cascos de seguridad, 50 pares de guantes anticorte y 10 taladros de 18 V.')"
                            class="inline-flex min-h-9 items-center rounded border border-obrava-linea bg-white px-3 py-1.5 text-xs font-semibold text-obrava-azul hover:border-obrava-azul">
                        EPP y herramientas
                    </button>
                    <button type="button" wire:click="useExample('20 extintores de 6 kg y 12 señales de seguridad para una obra.')"
                            class="inline-flex min-h-9 items-center rounded border border-obrava-linea bg-white px-3 py-1.5 text-xs font-semibold text-obrava-azul hover:border-obrava-azul">
                        Seguridad en obra
                    </button>
                </div>

                <button type="button" wire:click="prepare" wire:loading.attr="disabled" wire:target="prepare"
                        class="mt-6 inline-flex min-h-12 items-center gap-2 rounded-md bg-obrava-amarillo px-6 py-3.5 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600 disabled:opacity-60">
                    <span wire:loading.remove wire:target="prepare">Preparar cotización</span>
                    <span wire:loading wire:target="prepare">Interpretando…</span>
                    <svg wire:loading.remove wire:target="prepare" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14m-5-5 5 5-5 5"/>
                    </svg>
                </button>

                <p class="mt-4 text-xs text-obrava-acero">
                    ¿Tienes una lista en Excel, CSV o PDF?
                    <a href="{{ route('rfq.public.create') }}" class="font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4">Envíala por el formulario</a>.
                </p>
            </div>

            <aside class="lg:col-span-5">
                <div class="border border-obrava-linea bg-obrava-superficie p-5">
                    <p class="text-sm font-extrabold text-obrava-azul">Qué hace BRAVO</p>
                    <ul class="mt-3 space-y-3 text-xs leading-relaxed text-obrava-acero">
                        <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 bg-obrava-amarillo"></span> Busca los productos en el catálogo activo y arma las líneas.</li>
                        <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 bg-obrava-amarillo"></span> No fija precios, stock, plazos ni descuentos: los precios son referenciales.</li>
                        <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 bg-obrava-amarillo"></span> Tú revisas cantidades y confirmas el contacto antes del envío.</li>
                        <li class="flex gap-2"><span class="mt-1 h-1.5 w-1.5 shrink-0 bg-obrava-amarillo"></span> Recibes el PDF por correo o un enlace por WhatsApp.</li>
                    </ul>
                </div>
            </aside>
        </div>
    @endif

    @if ($step === 'review')
        <div>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-obrava-acero">Paso 2 de 3</p>
                    <h2 class="mt-2 text-2xl font-extrabold text-obrava-azul sm:text-3xl">Revisa tu cotización.</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-obrava-acero">
                        Ajusta cantidades, elimina líneas o agrega productos. Los precios son netos de referencia; el IVA se calcula al final.
                    </p>
                </div>
                <button type="button" wire:click="$set('step', 'start')" class="text-xs font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4">
                    Volver al texto
                </button>
            </div>

            <div class="mt-6 overflow-hidden border border-obrava-linea bg-white">
                <div class="divide-y divide-obrava-linea md:hidden">
                    @foreach ($lines as $index => $line)
                        <div wire:key="bravo-line-mobile-{{ $index }}" class="p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    @if (! empty($line['image_url']))
                                        <img src="{{ $line['image_url'] }}" alt="" loading="lazy" class="h-11 w-11 shrink-0 border border-obrava-linea bg-white object-contain p-1">
                                    @endif
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-obrava-azul">{{ $line['description'] }}</p>
                                        <p class="mt-0.5 text-[11px] text-obrava-acero">{{ $line['sku'] ?: 'S/C' }} · {{ $line['unit'] }}</p>
                                    </div>
                                </div>
                                <button type="button" wire:click="removeLine({{ $index }})"
                                        class="shrink-0 text-xs font-bold text-red-700 underline decoration-red-200 underline-offset-4 hover:decoration-red-700"
                                        aria-label="Quitar {{ $line['description'] }} de la cotización">
                                    Quitar
                                </button>
                            </div>

                            <div class="mt-3 flex items-end justify-between gap-3">
                                <div>
                                    <label for="quantity-{{ $index }}" class="block text-[10px] font-extrabold uppercase tracking-wider text-obrava-acero">Cantidad</label>
                                    <input id="quantity-{{ $index }}"
                                           type="number"
                                           min="1"
                                           max="9999"
                                           wire:model="lines.{{ $index }}.quantity"
                                           class="mt-1 h-10 w-24 rounded border border-obrava-linea bg-white px-2 text-right font-mono text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                                    @error("lines.{$index}.quantity")
                                        <p class="mt-1 text-[10px] font-semibold text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="text-right">
                                    <p class="text-[11px] text-obrava-acero">Neto unit. {{ $line['unit_price'] !== null ? '$'.number_format((int) $line['unit_price'], 0, ',', '.') : 'a confirmar' }}</p>
                                    <p class="text-sm font-extrabold text-obrava-azul">{{ $line['unit_price'] !== null && ! empty($line['quantity']) ? '$'.number_format((int) $line['unit_price'] * (int) $line['quantity'], 0, ',', '.') : 'A confirmar' }}</p>
                                </div>
                            </div>
                            @if (empty($line['in_catalog']))
                                <p class="mt-2 text-[11px] font-semibold text-amber-700">Fuera de catálogo: lo valida ventas.</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead class="border-b border-obrava-linea bg-obrava-superficie text-[10px] font-extrabold uppercase tracking-wider text-obrava-acero">
                            <tr>
                                <th class="px-4 py-3">Producto</th>
                                <th class="px-4 py-3">SKU</th>
                                <th class="px-4 py-3">Unidad</th>
                                <th class="px-4 py-3 text-right">Cantidad</th>
                                <th class="px-4 py-3 text-right">Neto unit.</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                                <th class="px-4 py-3">Disponibilidad</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-obrava-linea">
                            @foreach ($lines as $index => $line)
                                <tr wire:key="bravo-line-{{ $index }}" class="align-top">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            @if (! empty($line['image_url']))
                                                <img src="{{ $line['image_url'] }}" alt="" loading="lazy" class="h-11 w-11 shrink-0 border border-obrava-linea bg-white object-contain p-1">
                                            @endif
                                            <div>
                                                <p class="font-bold text-obrava-azul">{{ $line['description'] }}</p>
                                                @if (empty($line['in_catalog']))
                                                    <p class="mt-0.5 text-[11px] font-semibold text-amber-700">Fuera de catálogo: lo valida ventas.</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-obrava-acero">{{ $line['sku'] ?: '—' }}</td>
                                    <td class="px-4 py-3 text-xs text-obrava-acero">{{ $line['unit'] }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <input type="number"
                                               min="1"
                                               max="9999"
                                               wire:model="lines.{{ $index }}.quantity"
                                               class="h-10 w-20 rounded border border-obrava-linea bg-white px-2 text-right font-mono text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                                        @error("lines.{$index}.quantity")
                                            <p class="mt-1 text-[10px] font-semibold text-red-700">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        {{ $line['unit_price'] !== null ? '$'.number_format((int) $line['unit_price'], 0, ',', '.') : 'A confirmar' }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-obrava-azul">
                                        {{ $line['unit_price'] !== null && ! empty($line['quantity']) ? '$'.number_format((int) $line['unit_price'] * (int) $line['quantity'], 0, ',', '.') : 'A confirmar' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-obrava-acero">
                                        {{ empty($line['in_catalog']) ? 'A confirmar' : (! empty($line['available']) ? 'Referencial' : 'Sujeto a confirmación') }}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button type="button" wire:click="removeLine({{ $index }})"
                                                class="text-xs font-bold text-red-700 underline decoration-red-200 underline-offset-4 hover:decoration-red-700"
                                                aria-label="Quitar {{ $line['description'] }} de la cotización">
                                            Quitar
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <div class="border border-obrava-linea bg-white p-4">
                        <p class="text-sm font-extrabold text-obrava-azul">Agregar un producto del catálogo</p>
                        <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                            <label for="bravo_search" class="sr-only">Buscar producto</label>
                            <input id="bravo_search"
                                   type="search"
                                   wire:model="search"
                                   wire:keydown.enter.prevent="searchProducts"
                                   placeholder="Nombre, marca o SKU"
                                   class="min-h-11 flex-1 rounded-md border border-obrava-linea bg-white px-3 text-sm text-obrava-azul placeholder:text-obrava-acero focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                            <button type="button" wire:click="searchProducts" wire:loading.attr="disabled" wire:target="searchProducts"
                                    class="inline-flex min-h-11 items-center justify-center rounded-md border border-obrava-azul px-4 text-sm font-bold text-obrava-azul hover:bg-obrava-superficie disabled:opacity-60">
                                Buscar
                            </button>
                        </div>
                        @error('search')
                            <p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
                        @enderror

                        @if ($searchResults !== [])
                            <ul class="mt-3 divide-y divide-obrava-linea border-t border-obrava-linea">
                                @foreach ($searchResults as $result)
                                    <li wire:key="bravo-result-{{ $result['id'] }}" class="flex items-center justify-between gap-3 py-2.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-obrava-azul">{{ $result['name'] }}</p>
                                            <p class="text-[11px] text-obrava-acero">{{ $result['sku'] ?: 'S/C' }} · {{ $result['unit'] }} · {{ $result['price'] !== null ? '$'.number_format((int) $result['price'], 0, ',', '.') : 'Precio a confirmar' }}</p>
                                        </div>
                                        <button type="button" wire:click="addProduct({{ $result['id'] }})"
                                                class="shrink-0 rounded border border-obrava-azul px-3 py-1.5 text-xs font-extrabold text-obrava-azul hover:bg-obrava-superficie">
                                            Agregar
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="border border-obrava-linea bg-white p-5">
                        <p class="text-sm font-extrabold text-obrava-azul">Resumen</p>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-obrava-acero">Subtotal neto</dt><dd class="font-bold text-obrava-azul">${{ number_format($netSubtotal, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-obrava-acero">IVA ({{ $taxRate }}%)</dt><dd class="font-bold text-obrava-azul">${{ number_format($tax, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between gap-4 border-t border-obrava-linea pt-2 text-base"><dt class="font-extrabold text-obrava-azul">{{ $hasUnpriced ? 'Total parcial' : 'Total referencial' }}</dt><dd class="font-extrabold text-obrava-azul">${{ number_format($total, 0, ',', '.') }}</dd></div>
                        </dl>
                        @if ($hasUnpriced)
                            <p class="mt-2 text-[11px] text-obrava-acero">Hay líneas sin precio o cantidad: ventas las valida.</p>
                        @endif
                        <button type="button" wire:click="continueToContact"
                                class="mt-5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-md bg-obrava-amarillo px-5 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600">
                            Continuar con mis datos
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($step === 'contact')
        <div class="grid gap-8 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-7">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-obrava-acero">Paso 3 de 3</p>
                <h2 class="mt-2 text-2xl font-extrabold text-obrava-azul sm:text-3xl">¿Dónde enviamos tu cotización?</h2>
                <p class="mt-2 text-sm leading-relaxed text-obrava-acero">
                    Usaremos estos datos solo para enviar la cotización y su seguimiento. Puedes pedir la baja en cualquier momento.
                </p>

                <form wire:submit="send" class="mt-6 space-y-5">
                    <input type="text" wire:model="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="bravo_contact_name" class="block text-sm font-bold text-obrava-azul">Nombre</label>
                            <input id="bravo_contact_name" type="text" wire:model="contactName" autocomplete="name"
                                   class="mt-1 min-h-11 w-full rounded-md border border-obrava-linea bg-white px-3 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                            @error('contactName')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="bravo_contact_company" class="block text-sm font-bold text-obrava-azul">Empresa <span class="font-normal text-obrava-acero">(opcional)</span></label>
                            <input id="bravo_contact_company" type="text" wire:model="company" autocomplete="organization"
                                   class="mt-1 min-h-11 w-full rounded-md border border-obrava-linea bg-white px-3 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                            @error('company')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="bravo_contact_email" class="block text-sm font-bold text-obrava-azul">Correo</label>
                            <input id="bravo_contact_email" type="email" wire:model="contactEmail" autocomplete="email"
                                   class="mt-1 min-h-11 w-full rounded-md border border-obrava-linea bg-white px-3 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                            @error('contactEmail')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="bravo_contact_phone" class="block text-sm font-bold text-obrava-azul">WhatsApp</label>
                            <input id="bravo_contact_phone" type="tel" wire:model="contactPhone" autocomplete="tel" placeholder="+56 9 1234 5678"
                                   class="mt-1 min-h-11 w-full rounded-md border border-obrava-linea bg-white px-3 text-sm text-obrava-azul placeholder:text-obrava-acero focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                            @error('contactPhone')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <fieldset>
                        <legend class="text-sm font-bold text-obrava-azul">¿Cómo quieres recibirla?</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-center gap-3 rounded-md border border-obrava-linea bg-white px-3 py-3 text-sm {{ $channel === 'email' ? 'border-obrava-azul bg-obrava-superficie' : '' }}">
                                <input type="radio" wire:model="channel" value="email" class="text-obrava-azul focus:ring-obrava-azul">
                                <span><strong class="block text-obrava-azul">Correo electrónico</strong><span class="text-xs text-obrava-acero">PDF adjunto</span></span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-3 rounded-md border border-obrava-linea bg-white px-3 py-3 text-sm {{ $channel === 'whatsapp' ? 'border-obrava-azul bg-obrava-superficie' : '' }}">
                                <input type="radio" wire:model="channel" value="whatsapp" class="text-obrava-azul focus:ring-obrava-azul">
                                <span><strong class="block text-obrava-azul">WhatsApp</strong><span class="text-xs text-obrava-acero">Enlace al PDF</span></span>
                            </label>
                        </div>
                        @error('channel')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                    </fieldset>

                    <label class="flex items-start gap-3 text-xs leading-relaxed text-obrava-acero">
                        <input type="checkbox" wire:model="consent" class="mt-0.5 rounded border-obrava-linea text-obrava-azul focus:ring-obrava-azul">
                        <span>
                            Acepto recibir esta cotización y un seguimiento comercial por el canal elegido.
                            Puedo solicitar la baja en cualquier momento. Ver
                            <a href="{{ route('legal.politicas') }}" class="font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4">política de privacidad</a>.
                        </span>
                    </label>
                    @error('consent')<p class="text-xs font-semibold text-red-700">{{ $message }}</p>@enderror

                    <div class="flex flex-wrap gap-3">
                        <button type="button" wire:click="$set('step', 'review')"
                                class="inline-flex min-h-12 items-center rounded-md border border-obrava-linea px-5 py-3 text-sm font-bold text-obrava-azul hover:bg-obrava-superficie">
                            Volver
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="send"
                                class="inline-flex min-h-12 items-center gap-2 rounded-md bg-obrava-amarillo px-6 py-3.5 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600 disabled:opacity-60">
                            <span wire:loading.remove wire:target="send">Enviar cotización</span>
                            <span wire:loading wire:target="send">Enviando…</span>
                            <svg wire:loading.remove wire:target="send" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                        </button>
                    </div>
                </form>
            </div>

            <aside class="lg:col-span-5">
                <div class="border border-obrava-linea bg-white p-5">
                    <p class="text-sm font-extrabold text-obrava-azul">Tu cotización</p>
                    <p class="mt-1 text-xs text-obrava-acero">{{ count($lines) }} línea(s) · {{ $hasUnpriced ? 'total parcial' : 'total referencial' }}</p>
                    <p class="mt-4 text-3xl font-extrabold text-obrava-azul">${{ number_format($total, 0, ',', '.') }}</p>
                    <p class="text-xs text-obrava-acero">IVA incluido ({{ $taxRate }}%)</p>
                    <div class="mt-4 border-t border-obrava-linea pt-4 text-xs leading-relaxed text-obrava-acero">
                        Recibirás un PDF con el detalle. Si eliges WhatsApp, te enviaremos un enlace seguro al PDF.
                    </div>
                </div>
            </aside>
        </div>
    @endif

    @if ($step === 'sent' && $sentToken)
        <div class="mx-auto max-w-2xl">
            <div class="border border-obrava-linea bg-white p-6 sm:p-8">
                <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-obrava-acero">Cotización {{ $sentFolio }}</p>
                <h2 class="mt-3 text-2xl font-extrabold text-obrava-azul sm:text-3xl">Cotización enviada.</h2>
                <p class="mt-3 text-sm leading-relaxed text-obrava-acero">
                    Enviamos tu cotización a <strong class="text-obrava-azul">{{ $sentTo }}</strong>.
                    Si no la ves en unos minutos, revisa spam o escríbenos.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('cotizacion.publica.pdf', $sentToken) }}"
                       class="inline-flex min-h-11 items-center gap-2 rounded-md bg-obrava-amarillo px-5 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600">
                        Descargar PDF
                    </a>
                    <button type="button" wire:click="startOver"
                            class="inline-flex min-h-11 items-center rounded-md border border-obrava-linea px-5 py-3 text-sm font-bold text-obrava-azul hover:bg-obrava-superficie">
                        Cotizar otra lista
                    </button>
                </div>
                <div class="mt-6 border-t border-obrava-linea pt-4 text-xs leading-relaxed text-obrava-acero">
                    ¿Necesitas ayuda? Escríbele a
                    <a href="mailto:{{ $executive['email'] }}" class="font-bold text-obrava-azul underline decoration-obrava-amarillo decoration-2 underline-offset-4">
                        {{ $executive['name'] }}, {{ $executive['title'] }} — {{ $executive['email'] }}
                    </a>.
                </div>
            </div>
        </div>
    @endif
</div>

<div x-data="{ open: false }"
     x-on:open-bravo-chat.window="open = true; $nextTick(() => $refs.messageInput?.focus())"
     @keydown.escape.window="open = false"
     class="fixed bottom-4 right-4 z-50 flex flex-col items-end gap-3 print:hidden">
    <section x-show="open"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-3"
             role="dialog"
             aria-label="Chat con BRAVO, asistente de abastecimiento"
             class="max-h-[calc(100dvh-2rem)] w-[calc(100vw-2rem)] max-w-md overflow-y-auto rounded-2xl border border-obrava-linea bg-white shadow-2xl">
        <header class="flex items-center justify-between gap-3 bg-obrava-azul px-4 py-3.5 text-white">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                     alt=""
                     class="h-10 w-10 shrink-0 rounded-full border-2 border-obrava-amarillo object-cover">
                <div class="min-w-0">
                    <p class="truncate text-sm font-extrabold">BRAVO · Asistente de abastecimiento</p>
                    <p class="text-[11px] font-semibold {{ $aiActive ? 'text-obrava-amarillo' : 'text-slate-300' }}">
                        {{ $aiActive ? 'En línea · responde con IA' : 'Modo guiado · información oficial' }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1">
                @if (count($messages) > 0)
                    <button type="button"
                            wire:click="clear"
                            wire:loading.attr="disabled"
                            wire:target="clear"
                            class="cursor-pointer rounded border border-white/25 px-2 py-1 text-[10px] font-bold text-slate-200 hover:border-obrava-amarillo hover:text-obrava-amarillo disabled:opacity-50"
                            aria-label="Limpiar conversación con BRAVO">
                        Limpiar
                    </button>
                @endif
                <button type="button"
                        @click="open = false; $nextTick(() => $refs.launcher?.focus())"
                        class="cursor-pointer rounded p-1.5 text-slate-200 hover:bg-white/10 hover:text-white"
                        aria-label="Cerrar chat con BRAVO">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>
        </header>

        <div id="public-bravo-thread"
             @if (count($messages) > 0) x-init="$nextTick(() => $el.scrollTop = $el.scrollHeight)" @endif
             aria-live="polite"
             class="h-64 space-y-3 overflow-y-auto bg-obrava-superficie px-4 py-4 sm:h-72">
            @forelse ($messages as $index => $item)
                <div wire:key="public-bravo-{{ $index }}" class="flex {{ $item['role'] === 'user' ? 'justify-end' : 'justify-start' }}">
                    @if ($item['role'] !== 'user')
                        <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
                             alt=""
                             class="mr-2 mt-1 h-7 w-7 shrink-0 rounded-full border border-obrava-linea object-cover">
                    @endif

                    <div class="max-w-[85%] rounded-xl px-3.5 py-2.5 text-sm shadow-xs {{ $item['role'] === 'user' ? 'bg-obrava-amarillo text-obrava-azul' : 'border border-obrava-linea bg-white text-obrava-azul' }}">
                        <p class="whitespace-pre-line leading-relaxed">{!! nl2br(e($item['content'])) !!}</p>
                        @if (! empty($item['at']))
                            <p class="mt-1 text-[10px] font-medium {{ $item['role'] === 'user' ? 'text-obrava-azul/60' : 'text-obrava-acero' }}">{{ $item['at'] }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <div class="space-y-3">
                    <div class="rounded-xl border border-obrava-linea bg-white p-4">
                        <p class="text-sm font-extrabold text-obrava-azul">Hola, soy BRAVO</p>
                        <p class="mt-1 text-xs leading-relaxed text-obrava-acero">
                            Te orienta sobre compras, registro de empresa y despacho. Puedes ver precios netos de referencia (+ IVA);
                            al registrar tu empresa accedes a descuentos y condiciones especiales.
                        </p>
                    </div>

                    <p class="px-1 text-[11px] font-extrabold uppercase tracking-wider text-obrava-acero">Elige una guía</p>

                    <div class="grid gap-2">
                        @foreach ($guides as $guide)
                            <button type="button"
                                    wire:click="openGuide('{{ $guide['id'] }}')"
                                    class="group flex items-start gap-3 rounded-xl border border-obrava-linea bg-white p-3 text-left transition hover:border-obrava-azul hover:shadow-sm"
                                    aria-label="Ver {{ $guide['title'] }}">
                                <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-obrava-azul text-obrava-amarillo">
                                    <span class="font-mono text-[11px] font-bold">{{ $loop->iteration }}</span>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-xs font-extrabold text-obrava-azul">{{ $guide['title'] }}</span>
                                    <span class="mt-0.5 block text-[11px] leading-snug text-obrava-acero">{{ $guide['summary'] }}</span>
                                </span>
                                <svg class="ml-auto mt-1 h-4 w-4 shrink-0 text-obrava-acero group-hover:text-obrava-azul" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M3 12h17m-6-6 6 6-6 6"/>
                                </svg>
                            </button>
                        @endforeach
                    </div>

                    <a href="{{ route('rfq.public.create') }}"
                       class="block rounded-xl border border-obrava-linea bg-white px-3 py-2.5 text-center text-[11px] font-extrabold text-obrava-azul hover:border-obrava-azul hover:bg-obrava-superficie">
                        ¿Prefieres subir tu planilla? Solicitar cotización →
                    </a>
                </div>
            @endforelse

            <div wire:loading wire:target="send" class="flex items-center gap-2 text-xs font-semibold text-obrava-acero">
                <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-obrava-amarillo"></span>
                BRAVO está revisando el catálogo…
            </div>
        </div>

        @if (count($messages) > 0)
            <div class="flex gap-1.5 overflow-x-auto border-t border-obrava-linea bg-white px-4 py-2">
                @foreach ($guides as $guide)
                    <button type="button"
                            wire:click="openGuide('{{ $guide['id'] }}')"
                            class="shrink-0 cursor-pointer rounded-full border border-obrava-linea px-2.5 py-1 text-[10px] font-bold text-obrava-azul hover:border-obrava-azul hover:bg-obrava-superficie"
                            aria-label="Ver {{ $guide['title'] }}">
                        {{ $guide['short'] }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($error)
            <div role="alert" class="border-t border-red-200 bg-red-50 px-4 py-2.5 text-[11px] font-semibold text-red-800">
                {{ $error }}
            </div>
        @endif

        @if ($canQuote)
            <div class="border-t border-obrava-linea bg-obrava-amarillo-50 px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-[11px] leading-snug text-obrava-azul">
                        <strong>Genera una cotización referencial</strong><br>
                        Con precios netos de referencia; descuentos al registrar.
                    </p>
                    <button type="button"
                            wire:click="generateQuote"
                            wire:loading.attr="disabled"
                            wire:target="generateQuote"
                            class="inline-flex shrink-0 cursor-pointer items-center rounded-lg bg-obrava-azul px-3.5 py-2 text-xs font-extrabold text-white hover:bg-obrava-azul-800 disabled:opacity-50">
                        <span wire:loading.remove wire:target="generateQuote">Generar cotización</span>
                        <span wire:loading wire:target="generateQuote">Generando…</span>
                    </button>
                </div>
            </div>
        @endif

        <form wire:submit="send" class="border-t border-obrava-linea bg-white px-4 py-3.5">
            <label for="public_bravo_message" class="sr-only">Mensaje para BRAVO</label>
            <div class="flex items-end gap-2">
                <textarea id="public_bravo_message"
                          x-ref="messageInput"
                          wire:model="draft"
                          rows="2"
                          maxlength="1000"
                          placeholder="Ej: necesito 20 cascos dieléctricos y 10 pares de guantes anticorte"
                          class="min-h-[3rem] w-full resize-y rounded-lg border border-obrava-linea bg-obrava-superficie px-3 py-2.5 text-sm text-obrava-azul placeholder-obrava-acero focus:border-obrava-azul focus:bg-white focus:outline-none focus:ring-2 focus:ring-obrava-amarillo"></textarea>
                <button type="submit"
                        wire:loading.attr="disabled"
                        wire:target="send"
                        class="inline-flex h-[3rem] shrink-0 cursor-pointer items-center rounded-lg bg-obrava-azul px-4 text-xs font-extrabold text-white hover:bg-obrava-azul-800 disabled:opacity-50"
                        aria-label="Enviar mensaje a BRAVO">
                    Enviar
                </button>
            </div>
            @error('draft')
                <p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>
            @enderror
            <p class="mt-2 text-[10px] leading-snug text-obrava-acero">
                BRAVO puede equivocarse. Verifica productos, precios y plazos antes de confirmar.
                {{ $aiActive ? 'Al enviar un mensaje aceptas el uso de IA para responder; no compartas datos sensibles.' : 'Chat informativo con respuestas guiadas; no compartas datos sensibles.' }}
                ¿Buscas descuentos?
                <a href="{{ $registration['url'] }}" class="font-bold text-obrava-azul underline">{{ $registration['label'] }}</a>.
            </p>
        </form>
    </section>

    <button type="button"
            x-ref="launcher"
            x-show="!open"
            @click="open = true; $nextTick(() => $refs.messageInput?.focus())"
            class="inline-flex cursor-pointer items-center gap-2.5 rounded-full bg-obrava-azul py-2.5 pl-2.5 pr-4 text-white shadow-xl ring-2 ring-obrava-amarillo transition hover:bg-obrava-azul-800"
            aria-label="Abrir chat con BRAVO para cotizar o resolver dudas">
        <img src="{{ asset('images/brand/bravo/Avatar_chat_320.webp') }}"
             alt=""
             class="h-9 w-9 rounded-full border-2 border-obrava-amarillo object-cover">
        <span class="text-left">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-obrava-amarillo">BRAVO IA</span>
            <span class="block text-xs font-extrabold">Cotiza o pregunta</span>
        </span>
    </button>

    <script>
        if (! window.__obravaPublicChatBound) {
            window.__obravaPublicChatBound = true;
            document.addEventListener('livewire:init', () => {
                Livewire.on('public-bravo-message', () => {
                    const thread = document.getElementById('public-bravo-thread');
                    if (thread) {
                        thread.scrollTop = thread.scrollHeight;
                    }
                });

                Livewire.on('public-bravo-cleared', () => {
                    const thread = document.getElementById('public-bravo-thread');
                    if (thread) {
                        thread.scrollTop = 0;
                    }
                });
            });
        }
    </script>
</div>

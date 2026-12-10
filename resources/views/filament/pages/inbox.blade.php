<x-filament-panels::page>
    @php
        $threads = $this->threads();
        $thread = $this->selectedThread();
    @endphp

    <div class="grid min-h-[32rem] grid-cols-1 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900 lg:h-[calc(100dvh-13rem)] lg:grid-cols-[23rem_minmax(0,1fr)]">
        {{-- Lista de conversaciones --}}
        <aside class="flex min-h-0 flex-col border-b border-slate-200 dark:border-slate-700 lg:border-b-0 lg:border-r">
            <div class="flex items-center gap-2 border-b border-slate-200 px-3 py-2.5 dark:border-slate-700">
                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Buscar remitente o asunto…"
                    class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-sm text-slate-700 placeholder-slate-400 focus:border-primary-500 focus:bg-white focus:outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"
                >
                <button
                    type="button"
                    wire:click="syncNow"
                    wire:loading.attr="disabled"
                    wire:target="syncNow"
                    title="Buscar correos nuevos"
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-slate-300 text-slate-500 transition hover:bg-slate-50 hover:text-slate-700 disabled:opacity-50 dark:border-slate-600 dark:hover:bg-slate-800"
                >
                    <svg wire:loading.remove wire:target="syncNow" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 4v6h6M20 20v-6h-6"/>
                        <path d="M20 9A8 8 0 0 0 6.6 6.6L4 9m16 6-2.6 2.4A8 8 0 0 1 4 15"/>
                    </svg>
                    <svg wire:loading wire:target="syncNow" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-opacity=".25"/>
                        <path d="M21 12a9 9 0 0 0-9-9"/>
                    </svg>
                </button>
            </div>

            <div class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                @forelse ($threads as $item)
                    @php
                        $address = $item->contact?->email ?? $item->messages->first()?->from_email ?? '?';
                        $name = $item->contact?->name ?: ($item->contact?->company_name ?: $address);
                        $last = $item->messages->last();
                        $snippet = $last
                            ? \Illuminate\Support\Str::limit(trim($last->body_text ?: strip_tags((string) $last->body_html)), 70)
                            : '';
                        $isActive = $selectedThreadId === $item->id;
                        $isUnread = $item->unread_count > 0;
                    @endphp

                    <button
                        type="button"
                        wire:key="thread-{{ $item->id }}"
                        wire:click="selectThread({{ $item->id }})"
                        class="flex w-full items-start gap-3 px-3 py-3 text-left transition @if ($isActive) bg-primary-50 dark:bg-slate-800 @else hover:bg-slate-50 dark:hover:bg-slate-800/60 @endif"
                    >
                        <span class="relative grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-200 text-xs font-bold text-slate-600 dark:bg-slate-700 dark:text-slate-200">
                            {{ mb_strtoupper(mb_substr($address, 0, 1)) }}
                            @if ($isUnread)
                                <span class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-primary-600 ring-2 ring-white dark:ring-slate-900"></span>
                            @endif
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-2">
                                <span class="truncate text-sm @if ($isUnread) font-bold @else font-semibold @endif text-slate-900 dark:text-white">{{ $name }}</span>
                                <span class="shrink-0 text-[11px] text-slate-400">{{ $item->last_message_at?->format('d/m') }}</span>
                            </span>
                            <span class="mt-0.5 block truncate text-xs font-medium text-slate-700 dark:text-slate-300">{{ $item->subject }}</span>
                            <span class="mt-0.5 block truncate text-[11px] text-slate-400">{{ $snippet }}</span>
                        </span>
                    </button>
                @empty
                    <div class="p-6 text-center">
                        <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">No hay conversaciones</p>
                        <p class="mt-1 text-xs text-slate-400">
                            {{ trim($search) !== '' ? 'Prueba con otra búsqueda.' : 'Cuando alguien responda a ventas@obrava.cl aparecerá acá.' }}
                        </p>
                    </div>
                @endforelse
            </div>
        </aside>

        {{-- Conversación --}}
        <section class="flex min-h-0 flex-col">
            @if ($thread)
                <header class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                    <div class="min-w-0">
                        <h2 class="truncate text-base font-bold text-slate-900 dark:text-white">{{ $thread->subject }}</h2>
                        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                            <span class="truncate">{{ $thread->contact?->email ?? $thread->messages->first()?->from_email }}</span>
                            @if ($thread->campaign)
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    Campaña: {{ $thread->campaign->name }}
                                </span>
                            @endif
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold @if ($thread->status->value === 'open') bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 @else bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400 @endif">
                                {{ $thread->status->label() }}
                            </span>
                        </div>
                    </div>

                    <button
                        type="button"
                        wire:click="toggleThread"
                        class="shrink-0 rounded-lg border border-slate-300 px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        {{ $thread->status->value === 'open' ? 'Cerrar hilo' : 'Reabrir hilo' }}
                    </button>
                </header>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto bg-slate-50 px-4 py-4 dark:bg-slate-950/40">
                    @foreach ($thread->messages as $message)
                        @php
                            $outbound = $message->direction->value === 'outbound';
                            $when = $message->received_at ?? $message->sent_at;
                            $text = $message->body_text ?: strip_tags((string) $message->body_html);
                        @endphp

                        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900 @if ($outbound) border-l-4 border-l-primary-500 @endif">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5 dark:border-slate-800">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-slate-200 text-[11px] font-bold text-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                        {{ mb_strtoupper(mb_substr($outbound ? 'Obrava' : $message->from_email, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-slate-800 dark:text-slate-100">
                                            {{ $outbound ? 'OBRAVA (tú)' : ($message->from_name ?: $message->from_email) }}
                                        </p>
                                        <p class="truncate text-[11px] text-slate-400">
                                            {{ $outbound ? 'para '.($message->to_email ?? 'contacto') : 'para ventas@obrava.cl' }}
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-[11px] text-slate-400">{{ $when?->format('d/m/Y H:i') }}</span>
                            </div>

                            <div class="px-4 py-3">
                                <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ $text }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>

                <footer class="border-t border-slate-200 bg-white px-4 py-3 dark:border-slate-700 dark:bg-slate-900">
                    <textarea
                        wire:model="replyBody"
                        rows="3"
                        placeholder="Escribe tu respuesta…"
                        class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100"
                    ></textarea>

                    @error('replyBody')
                        <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-2 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">
                            Sale desde ventas@obrava.cl · responde al hilo original
                        </span>
                        <button
                            type="button"
                            wire:click="sendReply"
                            wire:loading.attr="disabled"
                            wire:target="sendReply"
                            class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-primary-500 disabled:opacity-50"
                        >
                            <svg wire:loading wire:target="sendReply" class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" stroke-opacity=".25"/>
                                <path d="M21 12a9 9 0 0 0-9-9"/>
                            </svg>
                            Enviar respuesta
                        </button>
                    </div>
                </footer>
            @else
                <div class="flex h-full flex-col items-center justify-center p-8 text-center">
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M3 7.5 12 13l9-5.5"/>
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                        </svg>
                    </span>
                    <p class="mt-3 text-sm font-semibold text-slate-600 dark:text-slate-300">Ninguna conversación seleccionada</p>
                    <p class="mt-1 max-w-xs text-xs text-slate-400">
                        Elige un correo de la lista o pulsa actualizar para buscar respuestas nuevas en ventas@obrava.cl.
                    </p>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>

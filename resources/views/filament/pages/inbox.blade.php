<x-filament-panels::page>
    @php
        $threads = $this->threads();
        $thread = $this->selectedThread();
    @endphp

    <div class="grid gap-4 lg:grid-cols-[22rem_minmax(0,1fr)]">
        <div class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-200 px-3 py-2 dark:border-slate-700">
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Conversaciones</p>
                <button type="button" wire:click="syncNow" class="text-xs font-semibold text-primary-600 hover:underline">
                    Actualizar
                </button>
            </div>

            <div class="max-h-[34rem] overflow-y-auto">
                @forelse ($threads as $item)
                    <button
                        type="button"
                        wire:key="thread-{{ $item->id }}"
                        wire:click="selectThread({{ $item->id }})"
                        class="block w-full border-b border-slate-100 px-3 py-2 text-left transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800 @if ($selectedThreadId === $item->id) bg-slate-100 dark:bg-slate-800 @endif"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $item->subject }}</p>
                            @if ($item->unread_count > 0)
                                <span class="shrink-0 rounded-full bg-primary-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $item->unread_count }}</span>
                            @endif
                        </div>
                        <p class="truncate text-xs text-slate-500">{{ $item->contact?->email ?? 'Contacto desconocido' }}</p>
                        @if ($item->last_message_at)
                            <p class="text-[11px] text-slate-400">{{ $item->last_message_at->format('d/m/Y H:i') }}</p>
                        @endif
                    </button>
                @empty
                    <p class="p-4 text-sm text-slate-500">Sin conversaciones todavía.</p>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-lg border border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900">
            @if ($thread)
                <div class="border-b border-slate-200 px-4 py-3 dark:border-slate-700">
                    <p class="text-sm font-bold text-slate-900 dark:text-white">{{ $thread->subject }}</p>
                    <p class="text-xs text-slate-500">
                        {{ $thread->contact?->email ?? 'Contacto desconocido' }}
                        @if ($thread->campaign)
                            · Campaña: {{ $thread->campaign->name }}
                        @endif
                        · {{ $thread->status->label() }}
                    </p>
                </div>

                <div class="max-h-[26rem] space-y-3 overflow-y-auto p-4">
                    @foreach ($thread->messages as $message)
                        @php
                            $outbound = $message->direction->value === 'outbound';
                            $when = $message->received_at ?? $message->sent_at;
                            $text = $message->body_text ?: strip_tags((string) $message->body_html);
                        @endphp

                        <div class="rounded-lg p-3 text-sm @if ($outbound) ml-8 bg-primary-50 dark:bg-primary-950 @else mr-8 bg-slate-100 dark:bg-slate-800 @endif">
                            <p class="text-[11px] font-semibold text-slate-500">
                                {{ $outbound ? 'Tú' : $message->from_email }}
                                @if ($when) · {{ $when->format('d/m/Y H:i') }} @endif
                            </p>
                            <p class="mt-1 whitespace-pre-line text-slate-800 dark:text-slate-100">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-slate-200 p-3 dark:border-slate-700">
                    <textarea
                        wire:model="replyBody"
                        rows="4"
                        placeholder="Escribe la respuesta…"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-primary-500 focus:outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-white"
                    ></textarea>
                    @error('replyBody')
                        <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-2 flex items-center justify-between">
                        <button type="button" wire:click="closeThread" class="text-xs font-semibold text-slate-500 hover:underline">
                            Cerrar hilo
                        </button>
                        <x-filament::button type="button" wire:click="sendReply" size="sm">
                            Responder
                        </x-filament::button>
                    </div>
                </div>
            @else
                <p class="p-6 text-sm text-slate-500">Selecciona una conversación para verla.</p>
            @endif
        </div>
    </div>
</x-filament-panels::page>

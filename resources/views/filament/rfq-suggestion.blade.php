@php
    $actionLabels = [
        'confirm' => 'Confirmar',
        'ask' => 'Pedir aclaración',
        'alternative' => 'Alternativa',
        'out_of_catalog' => 'Fuera de catálogo',
    ];
@endphp

<div class="space-y-5 text-sm">
    <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
        <span>Generado {{ $suggestion->created_at?->format('d/m/Y H:i') }}</span>
        <span>·</span>
        <span>{{ $suggestion->model ?: 'Modelo no informado' }}</span>
        <span>·</span>
        <span>{{ $suggestion->status?->label() }}</span>
    </div>

    @if (filled($suggestion->summary))
        <div>
            <h3 class="font-semibold text-gray-950 dark:text-white">Resumen</h3>
            <p class="mt-1 text-gray-700 dark:text-gray-300">{{ $suggestion->summary }}</p>
        </div>
    @endif

    @if (! empty($suggestion->clarifying_questions))
        <div>
            <h3 class="font-semibold text-gray-950 dark:text-white">Preguntas para el cliente</h3>
            <ul class="mt-1 list-disc space-y-1 pl-5 text-gray-700 dark:text-gray-300">
                @foreach ($suggestion->clarifying_questions as $question)
                    <li>{{ $question }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! empty($suggestion->line_suggestions))
        <div>
            <h3 class="font-semibold text-gray-950 dark:text-white">Líneas</h3>
            <div class="mt-2 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        <tr>
                            <th class="py-2 pr-3 font-medium">Solicitado</th>
                            <th class="py-2 pr-3 font-medium">Acción</th>
                            <th class="py-2 pr-3 font-medium">Producto sugerido</th>
                            <th class="py-2 font-medium">Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suggestion->line_suggestions as $line)
                            <tr class="border-b border-gray-100 align-top dark:border-gray-800">
                                <td class="py-2 pr-3 text-gray-700 dark:text-gray-300">{{ $line['requested'] ?? '—' }}</td>
                                <td class="py-2 pr-3 text-gray-700 dark:text-gray-300">
                                    {{ $actionLabels[$line['action'] ?? 'ask'] ?? 'Revisar' }}
                                </td>
                                <td class="py-2 pr-3 text-gray-700 dark:text-gray-300">
                                    @if (filled($line['product_name'] ?? null))
                                        {{ $line['product_name'] }}
                                        @if (filled($line['product_sku'] ?? null))
                                            <span class="text-gray-500 dark:text-gray-400">· {{ $line['product_sku'] }}</span>
                                        @endif
                                        @if (filled($line['product_category'] ?? null))
                                            <div class="text-gray-500 dark:text-gray-400">{{ $line['product_category'] }}</div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-2 text-gray-700 dark:text-gray-300">{{ $line['reason'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if (filled($suggestion->draft_response))
        <div>
            <h3 class="font-semibold text-gray-950 dark:text-white">Borrador de respuesta</h3>
            <textarea readonly rows="10"
                class="mt-2 w-full rounded-lg border border-gray-300 bg-gray-50 p-3 font-mono text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200"
            >{{ $suggestion->draft_response }}</textarea>
        </div>
    @endif

    @if (! filled($suggestion->summary) && ! filled($suggestion->draft_response) && empty($suggestion->line_suggestions))
        <p class="text-gray-500 dark:text-gray-400">El borrador no tiene contenido.</p>
    @endif
</div>

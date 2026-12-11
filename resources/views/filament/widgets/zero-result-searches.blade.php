<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Búsquedas sin resultados (30 días)
        </x-slot>

        <x-slot name="description">
            Términos que los visitantes buscaron y no encontraron. Sirven para crear sinónimos, renombrar productos o sumar catálogo.
        </x-slot>

        @if ($terms->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">
                No hay búsquedas sin resultados registradas.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-white/10 dark:text-gray-400">
                            <th class="py-2 pr-4 font-semibold">Término</th>
                            <th class="py-2 text-right font-semibold">Búsquedas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($terms as $term)
                            <tr>
                                <td class="py-2 pr-4 font-medium text-gray-900 dark:text-white">{{ $term['term'] }}</td>
                                <td class="py-2 text-right font-mono text-gray-700 dark:text-gray-300">{{ $term['total'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

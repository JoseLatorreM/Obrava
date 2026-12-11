<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use Filament\Widgets\Widget;

/**
 * Términos buscados sin resultados en los últimos 30 días. Es la señal más
 * directa para decidir qué productos, sinónimos o nombres de categoría faltan.
 */
class ZeroResultSearchesWidget extends Widget
{
    protected static ?int $sort = 3;

    protected string $view = 'filament.widgets.zero-result-searches';

    protected function getViewData(): array
    {
        $events = AnalyticsEvent::query()
            ->where('event', 'search')
            ->where('created_at', '>=', now()->subDays(30))
            ->latest('id')
            ->limit(5000)
            ->get(['properties']);

        $terms = $events
            ->map(fn (AnalyticsEvent $event): array => [
                'term' => trim((string) ($event->properties['search_term'] ?? '')),
                'results' => (int) ($event->properties['results_count'] ?? 0),
            ])
            ->filter(fn (array $row): bool => $row['term'] !== '' && $row['results'] === 0)
            ->groupBy(fn (array $row): string => mb_strtolower($row['term']))
            ->map(fn ($group): array => [
                'term' => $group->first()['term'],
                'total' => $group->count(),
            ])
            ->sortByDesc('total')
            ->take(10)
            ->values();

        return ['terms' => $terms];
    }
}

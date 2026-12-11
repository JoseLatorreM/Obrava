<?php

namespace App\Filament\Widgets;

use App\Models\AnalyticsEvent;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Resumen de la analítica propia de los últimos 7 días. Convive con los
 * eventos de GA4 cuando se conecte GTM, sin depender de ellos.
 */
class AnalyticsOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $since = now()->subDays(7);
        $searches = AnalyticsEvent::query()->where('event', 'search')->where('created_at', '>=', $since)->count();
        $zeroResults = AnalyticsEvent::query()
            ->where('event', 'search')
            ->where('created_at', '>=', $since)
            ->where('properties->results_count', 0)
            ->count();
        $views = AnalyticsEvent::query()->where('event', 'view_item')->where('created_at', '>=', $since)->count();
        $quoteClicks = AnalyticsEvent::query()->where('event', 'click_quote')->where('created_at', '>=', $since)->count();
        $leads = AnalyticsEvent::query()->where('event', 'generate_lead')->where('created_at', '>=', $since)->count();
        $signUps = AnalyticsEvent::query()->where('event', 'sign_up')->where('created_at', '>=', $since)->count();

        return [
            Stat::make('Búsquedas', (string) $searches)
                ->description($searches > 0
                    ? round($zeroResults / $searches * 100).'% sin resultados'
                    : 'Sin búsquedas registradas')
                ->color($zeroResults > 0 ? 'warning' : 'success'),
            Stat::make('Fichas vistas', (string) $views)
                ->description('Eventos view_item')
                ->color('info'),
            Stat::make('Clics en cotizar', (string) $quoteClicks)
                ->description('Llegadas al formulario desde catálogo')
                ->color('primary'),
            Stat::make('Leads', (string) $leads)
                ->description('Requerimientos enviados')
                ->color('success'),
            Stat::make('Registros de empresa', (string) $signUps)
                ->description('Altas por RUT')
                ->color('success'),
        ];
    }
}

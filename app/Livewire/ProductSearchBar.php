<?php

namespace App\Livewire;

use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;
use App\Settings\SiteSettings;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ProductSearchBar extends Component
{
    public string $query = '';

    public function goToSearch(): mixed
    {
        $term = trim($this->query);

        if (mb_strlen($term) >= 2) {
            $resultsCount = app(CatalogSearchService::class)
                ->search($term, new SearchOptions(limit: 300, minScore: 20))
                ->count();

            app(AnalyticsRecorder::class)->record('search', [
                'search_term' => $term,
                'results_count' => $resultsCount,
                'source' => 'navbar',
            ], request(), dedupeKey: 'search:navbar:'.$term, dedupeSeconds: 300);
        }

        return redirect()->route('catalogo', ['q' => $term]);
    }

    public function render(): View
    {
        $results = collect();
        $term = trim($this->query);

        if (mb_strlen($term) >= 2) {
            $results = app(CatalogSearchService::class)->search($term, new SearchOptions(
                limit: 6,
                minScore: 20,
            ));
        }

        $settings = app(SiteSettings::class);
        $showPrices = $settings->public_prices_enabled || (auth()->user()?->canViewPrivatePrices() ?? false);

        return view('livewire.product-search-bar', [
            'results' => $results,
            'showPrices' => $showPrices,
        ]);
    }
}

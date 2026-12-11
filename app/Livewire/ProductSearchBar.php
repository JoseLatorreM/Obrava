<?php

namespace App\Livewire;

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
        return redirect()->route('catalogo', ['q' => trim($this->query)]);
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

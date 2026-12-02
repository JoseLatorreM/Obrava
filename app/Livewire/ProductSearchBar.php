<?php

namespace App\Livewire;

use App\Models\Product;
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

        if (mb_strlen(trim($this->query)) >= 2) {
            $term = trim($this->query);
            $results = Product::query()
                ->where('is_active', true)
                ->where(function ($q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('obrava_sku', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('mpn', 'like', "%{$term}%")
                        ->orWhere('short_description', 'like', "%{$term}%");
                })
                ->with('category')
                ->limit(6)
                ->get();
        }

        $settings = app(SiteSettings::class);
        $showPrices = $settings->public_prices_enabled || (auth()->user()?->canViewPrivatePrices() ?? false);

        return view('livewire.product-search-bar', [
            'results' => $results,
            'showPrices' => $showPrices,
        ]);
    }
}

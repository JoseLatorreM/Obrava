<?php

namespace App\Livewire;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Settings\SiteSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CatalogBrowser extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'categoria')]
    public ?string $categorySlug = null;

    #[Url(as: 'marca')]
    public ?string $brandSlug = null;

    #[Url(as: 'orden')]
    public string $sort = 'featured';

    #[Url(as: 'disponible')]
    public bool $onlyInStock = false;

    public ?int $fixedCategoryId = null;

    public string $viewMode = 'grid';

    public function mount(?int $fixedCategoryId = null): void
    {
        $this->fixedCategoryId = $fixedCategoryId;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategorySlug(): void
    {
        $this->resetPage();
    }

    public function updatingBrandSlug(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function updatingOnlyInStock(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'categorySlug', 'brandSlug', 'sort', 'onlyInStock']);
        $this->resetPage();
    }

    public function render(): View
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['category', 'brand', 'images']);

        if ($this->fixedCategoryId) {
            $childIds = Category::where('parent_id', $this->fixedCategoryId)->pluck('id')->all();
            $query->whereIn('category_id', array_merge([$this->fixedCategoryId], $childIds));
        } elseif ($this->categorySlug) {
            $category = Category::where('slug', $this->categorySlug)->first();
            if ($category) {
                $childIds = $category->children()->pluck('id')->all();
                $query->whereIn('category_id', array_merge([$category->id], $childIds));
            }
        }

        if ($this->brandSlug) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $this->brandSlug));
        }

        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('obrava_sku', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('mpn', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        if ($this->onlyInStock) {
            $query->where('stock', '>', 0);
        }

        $settings = app(SiteSettings::class);
        $showPrices = $settings->public_prices_enabled
            || (auth()->check() && auth()->user()->canViewPrivatePrices());

        if (! $showPrices && in_array($this->sort, ['price_asc', 'price_desc'], true)) {
            $this->sort = 'featured';
        }

        match ($this->sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderBy('name'),
        };

        return view('livewire.catalog-browser', [
            'products' => $query->paginate(12),
            'categories' => Category::whereNull('parent_id')->where('is_active', true)->orderBy('sort_order')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'showPrices' => $showPrices,
        ]);
    }
}

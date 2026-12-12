<?php

namespace App\Livewire;

use App\Enums\ProductAvailability;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;
use App\Settings\SiteSettings;
use App\Support\TaxonomyV43;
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

    #[Url(as: 'por')]
    public int $perPage = 12;

    #[Url(as: 'disponible')]
    public bool $onlyInStock = false;

    public ?int $fixedCategoryId = null;

    #[Url(as: 'vista')]
    public string $viewMode = 'grid';

    public function mount(?int $fixedCategoryId = null): void
    {
        $this->fixedCategoryId = $fixedCategoryId;
        $this->perPage = in_array($this->perPage, [12, 24, 48], true) ? $this->perPage : 12;
        $this->viewMode = in_array($this->viewMode, ['grid', 'table'], true) ? $this->viewMode : 'grid';
    }

    public function setView(string $view): void
    {
        $this->viewMode = in_array($view, ['grid', 'table'], true) ? $view : 'grid';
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

    public function updatedPerPage(mixed $value): void
    {
        $value = (int) $value;
        $this->perPage = in_array($value, [12, 24, 48], true) ? $value : 12;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'categorySlug', 'brandSlug', 'sort', 'onlyInStock']);
        $this->resetPage();
    }

    public function selectCategory(?string $slug): void
    {
        $this->categorySlug = $slug !== null && $slug !== '' ? $slug : null;
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function clearCategory(): void
    {
        $this->categorySlug = null;
        $this->resetPage();
    }

    public function clearBrand(): void
    {
        $this->brandSlug = null;
        $this->resetPage();
    }

    public function clearStock(): void
    {
        $this->onlyInStock = false;
        $this->resetPage();
    }

    public function activeFilterCount(): int
    {
        return (int) ($this->search !== '')
            + (int) ($this->categorySlug !== null)
            + (int) ($this->brandSlug !== null)
            + (int) $this->onlyInStock;
    }

    public function render(): View
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with(['category', 'brand', 'images']);

        $activeCategory = null;

        if ($this->fixedCategoryId) {
            $activeCategory = Category::query()->find($this->fixedCategoryId);
            $categoryIds = $activeCategory?->descendantIds() ?? [$this->fixedCategoryId];
            $query->whereIn('category_id', $categoryIds);
        } elseif ($this->categorySlug) {
            $activeCategory = Category::where('slug', $this->categorySlug)->first();
            if ($activeCategory) {
                $query->whereIn('category_id', $activeCategory->descendantIds());
            }
        }

        if ($this->brandSlug) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $this->brandSlug));
        }

        $searchOrder = null;
        $searchTerm = trim($this->search);
        $searchResultCount = null;

        if (mb_strlen($searchTerm) >= 2) {
            $matchedIds = app(CatalogSearchService::class)
                ->search($searchTerm, new SearchOptions(limit: 300, minScore: 20))
                ->pluck('id')
                ->all();

            $searchResultCount = count($matchedIds);

            if ($matchedIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('id', $matchedIds);
                $searchOrder = collect($matchedIds)
                    ->map(static fn (int $id, int $index): string => 'WHEN '.(int) $id.' THEN '.$index)
                    ->implode(' ');
            }
        }

        if ($this->onlyInStock) {
            $query->where('availability', ProductAvailability::InStock->value);
        }

        $settings = app(SiteSettings::class);
        $showPrices = $settings->public_prices_enabled
            || (auth()->check() && auth()->user()->canViewPrivatePrices());

        if (! $showPrices && in_array($this->sort, ['price_asc', 'price_desc'], true)) {
            $this->sort = 'featured';
        }

        if ($searchOrder !== null && $this->sort === 'featured') {
            $query->orderByRaw('CASE id '.$searchOrder.' END');
        } else {
            match ($this->sort) {
                'price_asc' => $query->orderBy('price'),
                'price_desc' => $query->orderByDesc('price'),
                'name_asc' => $query->orderBy('name'),
                'stock' => $query
                    ->orderByRaw('CASE WHEN availability = ? THEN 0 ELSE 1 END', [ProductAvailability::InStock->value])
                    ->orderBy('name'),
                default => $query->orderByDesc('is_featured')->orderBy('name'),
            };
        }

        if ($searchResultCount !== null) {
            app(AnalyticsRecorder::class)->record('search', [
                'search_term' => $searchTerm,
                'results_count' => $searchResultCount,
                'source' => 'catalogo',
            ], request(), dedupeKey: 'search:'.$searchTerm, dedupeSeconds: 300);
        }

        $categories = Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->whereIn('slug', TaxonomyV43::rootSlugs())
            ->with(['children' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return view('livewire.catalog-browser', [
            'products' => $query->paginate($this->perPage),
            'categories' => $categories,
            'brands' => Brand::orderBy('name')->get(),
            'showPrices' => $showPrices,
            'activeCategory' => $activeCategory,
            'activeRootSlug' => $activeCategory?->root()?->slug,
            'activeBrandName' => $this->brandSlug ? Brand::where('slug', $this->brandSlug)->value('name') : null,
            'activeFilterCount' => $this->activeFilterCount(),
        ]);
    }
}

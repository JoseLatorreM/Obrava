<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\Ai\Catalog\AiCatalogSearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Throwable;

class AiCatalogSearch extends Component
{
    public string $query = '';

    /** @var list<int> */
    public array $productIds = [];

    public ?string $summary = null;

    public bool $searched = false;

    public ?string $error = null;

    public function search(AiCatalogSearchService $search): void
    {
        $this->validate([
            'query' => ['required', 'string', 'min:3', 'max:300'],
        ]);

        $user = auth()->user();
        abort_unless($user, 403);

        $rateKey = 'ai-catalog-search:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateKey, 30)) {
            $this->error = 'Demasiadas búsquedas seguidas. Espera un minuto.';

            return;
        }

        RateLimiter::hit($rateKey, 60);
        $this->error = null;

        try {
            $result = $search->search($this->query);

            $this->productIds = $result['products']->pluck('id')->all();
            $this->summary = $result['intent']->summary;
            $this->searched = true;
        } catch (Throwable $e) {
            report($e);
            $this->error = 'No pude interpretar la búsqueda. Prueba con menos palabras o usa los filtros.';
        }
    }

    public function clear(): void
    {
        $this->query = '';
        $this->productIds = [];
        $this->summary = null;
        $this->searched = false;
        $this->error = null;
    }

    public function render(): View
    {
        $products = collect();

        if ($this->productIds !== []) {
            $products = Product::query()
                ->with(['category', 'brand', 'images'])
                ->whereIn('id', $this->productIds)
                ->get()
                ->sortBy(fn (Product $product): int => (int) array_search($product->id, $this->productIds))
                ->values();
        }

        return view('livewire.ai-catalog-search', [
            'products' => $products,
        ]);
    }
}

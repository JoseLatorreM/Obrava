<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\SupplierImportBatch;
use App\Services\Taxonomy\TaxonomyProposalClassifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Genera propuestas de categoría para los productos que aún no tienen una
 * categoría V4.3. No publica: deja todo pendiente de aprobación humana.
 */
class ProposeTaxonomyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1200;

    public function __construct(
        private readonly ?int $batchId = null,
        private readonly int $limit = 0,
        private readonly bool $useAi = true,
    ) {}

    public function handle(TaxonomyProposalClassifier $classifier): void
    {
        $limit = $this->limit > 0
            ? $this->limit
            : max(1, (int) config('obrava.taxonomy_agent.max_per_run', 200));

        $batch = $this->batchId !== null
            ? SupplierImportBatch::query()->find($this->batchId)
            : null;

        $processed = 0;

        $query = Product::query()
            ->where(function ($query): void {
                $query->whereNull('category_id')
                    ->orWhereHas('category', fn ($category) => $category->whereNull('taxonomy_code'));
            })
            ->whereDoesntHave('taxonomyProposal')
            ->with(['brand:id,name', 'offers:id,product_id,category_name'])
            ->orderBy('id');

        $query->chunkById(50, function ($products) use ($classifier, $batch, $limit, &$processed): bool {
            foreach ($products as $product) {
                if ($processed >= $limit) {
                    return false;
                }

                $classifier->proposeForProduct($product, $batch, $this->useAi);
                $processed++;
            }

            return true;
        });

        // Si quedaron productos por proponer, continúa en una corrida nueva.
        if ($processed >= $limit) {
            $hasMore = Product::query()
                ->where(function ($query): void {
                    $query->whereNull('category_id')
                        ->orWhereHas('category', fn ($category) => $category->whereNull('taxonomy_code'));
                })
                ->whereDoesntHave('taxonomyProposal')
                ->exists();

            if ($hasMore && config('queue.default') !== 'sync') {
                self::dispatch($this->batchId, 0, $this->useAi)->delay(now()->addSeconds(30));
            }
        }
    }
}

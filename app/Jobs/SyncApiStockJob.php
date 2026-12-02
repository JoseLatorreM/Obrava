<?php

namespace App\Jobs;

use App\Models\ApiSource;
use App\Services\ProductSync\ProductSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncApiStockJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public readonly int $apiSourceId,
    ) {}

    public function handle(ProductSyncService $service): void
    {
        $source = ApiSource::find($this->apiSourceId);

        if ($source && $source->is_active) {
            $service->syncStockAndPrices($source);
        }
    }
}

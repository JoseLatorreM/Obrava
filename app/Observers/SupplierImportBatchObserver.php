<?php

namespace App\Observers;

use App\Jobs\ProposeTaxonomyJob;
use App\Models\SupplierImportBatch;

final class SupplierImportBatchObserver
{
    public function updated(SupplierImportBatch $batch): void
    {
        if (! (bool) config('obrava.taxonomy_agent.enabled', true)) {
            return;
        }

        if (! $batch->wasChanged('status') || $batch->status !== 'completed') {
            return;
        }

        ProposeTaxonomyJob::dispatch($batch->id)->afterCommit();
    }
}

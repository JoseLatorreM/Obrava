<?php

namespace App\Jobs;

use App\Models\Supplier;
use App\Services\SupplierImport\Segma\SegmaCatalogImporter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ImportSegmaCatalogJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1500;

    public int $tries = 1;

    public function __construct(
        private readonly string $filePath,
        private readonly bool $withMedia = true,
        private readonly ?int $userId = null,
    ) {}

    public function handle(SegmaCatalogImporter $importer): void
    {
        $supplier = Supplier::firstOrCreate(
            ['code' => 'SEGMA'],
            [
                'name' => 'SEGMA',
                'commercial_status' => 'activo',
                'technical_status' => 'planilla_manual',
                'connector_driver' => 'manual_xlsx',
                'ttl_minutes' => 1440,
                'stock_buffer' => 0,
                'is_authorized_for_publication' => true,
                'is_active' => true,
            ],
        );

        $importer->import(
            Storage::disk('local')->path($this->filePath),
            $supplier,
            $this->withMedia,
            $this->userId,
        );
    }
}

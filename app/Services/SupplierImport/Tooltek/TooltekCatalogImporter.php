<?php

namespace App\Services\SupplierImport\Tooltek;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierImportBatch;
use App\Models\SupplierOffer;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Orquesta la carga controlada Tooltek en staging.
 *
 * No publica, no asigna stock y deja todo en borrador con revisión pendiente.
 */
final class TooltekCatalogImporter
{
    public function __construct(
        private readonly TooltekStagingRowWriter $writer,
        private readonly TooltekImportContext $context,
        private readonly TooltekImportValidator $validator,
        private readonly TooltekImportReport $report,
        private readonly TooltekProductMatcher $matcher,
    ) {}

    public function import(
        string $csvPath,
        string $costsPath,
        Supplier $supplier,
        int $limit = 0,
        ?int $userId = null,
    ): SupplierImportBatch {
        $batch = SupplierImportBatch::create([
            'supplier_id' => $supplier->id,
            'user_id' => $userId,
            'filename' => basename($csvPath),
            'status' => 'running',
        ]);

        try {
            $rows = (new TooltekCsvReader)->rows($csvPath);

            if ($limit > 0) {
                $rows = array_slice($rows, 0, $limit);
            }

            $costs = (new TooltekPrivateWorkbook($costsPath))->rows();
            [$stats, $results, $errors] = $this->processRows($rows, $costs, $supplier);
            $this->complete($batch, count($rows), $stats, $results, $errors);
        } catch (Throwable $exception) {
            $this->fail($batch, $exception);

            throw $exception;
        }

        return $batch->fresh();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, array{cost_net: float, public_price: float, discount_fraction: float}>  $costs
     * @return array{0: array<string, int>, 1: list<array<string, mixed>>, 2: list<array<string, mixed>>}
     */
    private function processRows(array $rows, array $costs, Supplier $supplier): array
    {
        $context = $this->context->build($rows, $supplier);
        $stats = $this->emptyStats();
        $results = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $outcome = $this->processRow($row, $costs, $supplier, $context, $seen);
            $results[] = $this->resultRow($outcome);

            if ($outcome['result'] === 'RETENIDO') {
                $stats['retained']++;
                $errors[] = [
                    'line' => $outcome['line'],
                    'sku' => $outcome['sku'],
                    'reason' => $outcome['reason'],
                ];

                continue;
            }

            $this->accumulate($stats, $outcome);
        }

        return [$stats, $results, $errors];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, array{cost_net: float, public_price: float, discount_fraction: float}>  $costs
     * @param  array<string, mixed>  $context
     * @param  array<string, bool>  $seen
     * @return array<string, mixed>
     */
    private function processRow(array $row, array $costs, Supplier $supplier, array $context, array &$seen): array
    {
        $sku = (string) $row['sku'];

        if ($sku !== '' && isset($seen[$sku])) {
            return $this->validator->retained($row, 'SKU duplicado en el archivo');
        }

        if ($sku !== '') {
            $seen[$sku] = true;
        }

        $reason = $this->validator->validate($row, $costs, $context);

        if ($reason !== null) {
            return $this->validator->retained($row, $reason);
        }

        $presentation = TooltekPresentation::parse((string) $row['presentation']);

        if ($presentation === null) {
            return $this->validator->retained($row, 'Presentación no reconocida');
        }

        $brand = $context['brands'][$row['brand']];
        $existingOffer = $context['offers'][$sku] ?? null;
        $match = $this->resolveExistingProduct($brand, $row, $presentation, $existingOffer, $context['product_index']);

        if ($match['multiple']) {
            return $this->validator->retained($row, 'Coincidencia múltiple de productos para marca + SKU + presentación');
        }

        $outcome = DB::transaction(fn (): array => $this->writer->write(
            $row,
            $supplier,
            $context['categories'][$row['family_code']],
            $brand,
            $presentation,
            $costs[$sku],
            $match['product'],
            $existingOffer,
        ));

        return array_merge(['line' => $row['line'], 'sku' => $sku, 'reason' => null], $outcome);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{unit: string, pack_factor: int}  $presentation
     * @param  array<string, list<Product>>  $productIndex
     * @return array{product: ?Product, multiple: bool}
     */
    private function resolveExistingProduct(
        Brand $brand,
        array $row,
        array $presentation,
        ?SupplierOffer $existingOffer,
        array $productIndex,
    ): array {
        if ($existingOffer?->product !== null) {
            return ['product' => $existingOffer->product, 'multiple' => false];
        }

        return $this->matcher->match(
            $productIndex,
            $brand,
            (string) $row['sku'],
            (string) $row['presentation'],
            $presentation['unit'],
            $presentation['pack_factor'],
        );
    }

    /**
     * @param  array<string, mixed>  $outcome
     * @return array<string, mixed>
     */
    private function resultRow(array $outcome): array
    {
        return [
            'line' => $outcome['line'],
            'sku' => $outcome['sku'],
            'result' => $outcome['result'],
            'product_id' => $outcome['product_id'],
            'offer_id' => $outcome['offer_id'],
            'reason' => $outcome['reason'],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function emptyStats(): array
    {
        return [
            'new' => 0,
            'existing' => 0,
            'retained' => 0,
            'created_products' => 0,
            'updated_draft_products' => 0,
            'created_offers' => 0,
            'updated_offers' => 0,
        ];
    }

    /**
     * @param  array<string, int>  $stats
     * @param  array<string, mixed>  $outcome
     */
    private function accumulate(array &$stats, array $outcome): void
    {
        $stats[$outcome['result'] === 'NUEVO' ? 'new' : 'existing']++;

        if ($outcome['created_product']) {
            $stats['created_products']++;
        }

        if ($outcome['updated_draft']) {
            $stats['updated_draft_products']++;
        }

        if ($outcome['created_offer']) {
            $stats['created_offers']++;
        }

        if ($outcome['updated_offer']) {
            $stats['updated_offers']++;
        }
    }

    /**
     * @param  array<string, int>  $stats
     * @param  list<array<string, mixed>>  $results
     * @param  list<array<string, mixed>>  $errors
     */
    private function complete(
        SupplierImportBatch $batch,
        int $totalRows,
        array $stats,
        array $results,
        array $errors,
    ): void {
        $reportPath = $this->report->write((int) $batch->id, $stats, $results);

        $batch->update([
            'status' => 'completed',
            'total_rows' => $totalRows,
            'valid_rows' => $totalRows - count($errors),
            'rejected_rows' => count($errors),
            'imported_products' => $stats['created_products'],
            'imported_offers' => $stats['created_offers'] + $stats['updated_offers'],
            'media_count' => 0,
            'stats' => array_merge($stats, ['report_path' => $reportPath]),
            'errors' => array_slice($errors, 0, 100),
            'imported_at' => now(),
        ]);
    }

    private function fail(SupplierImportBatch $batch, Throwable $exception): void
    {
        $batch->update([
            'status' => 'failed',
            'errors' => [$exception->getMessage()],
            'imported_at' => now(),
        ]);
    }
}

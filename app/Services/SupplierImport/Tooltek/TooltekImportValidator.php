<?php

namespace App\Services\SupplierImport\Tooltek;

use App\Support\TaxonomyV43;

/**
 * Valida una fila de la carga Tooltek contra el maestro V4.3 y el archivo
 * privado 02. Cualquier discrepancia retiene la fila sin escribir.
 */
final class TooltekImportValidator
{
    private const VAT_RATE = 19.0;

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, array{cost_net: float, public_price: float, discount_fraction: float}>  $costs
     * @param  array<string, mixed>  $context
     */
    public function validate(array $row, array $costs, array $context): ?string
    {
        if ($row['sku'] === '' || $row['brand'] === '' || $row['name'] === '' || $row['presentation'] === '') {
            return 'SKU, marca, nombre o presentación vacíos';
        }

        if ($row['supplier_code'] !== 'TOOLTEK') {
            return 'Proveedor distinto de TOOLTEK';
        }

        if ($row['currency'] !== 'CLP') {
            return 'Moneda distinta de CLP';
        }

        if ((int) $row['net_price'] <= 0) {
            return 'Precio neto de venta inválido';
        }

        $expectedGross = (int) round($row['net_price'] * (1 + self::VAT_RATE / 100));

        if (abs($expectedGross - (int) $row['gross_price']) > 1) {
            return 'IVA no coincide con 19%';
        }

        if (TooltekPresentation::parse((string) $row['presentation']) === null) {
            return 'Presentación no reconocida';
        }

        $categoryError = $this->categoryError($row, $context);

        if ($categoryError !== null) {
            return $categoryError;
        }

        if (! isset($context['brands'][$row['brand']])) {
            return 'No se pudo resolver la marca';
        }

        return $this->costError($row, $costs);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $context
     */
    private function categoryError(array $row, array $context): ?string
    {
        $node = TaxonomyV43::byCode((string) $row['family_code']);

        if ($node === null) {
            return 'Familia V4.3 desconocida';
        }

        if (trim((string) ($node['path'] ?? '')) !== trim((string) $row['category_path'])) {
            return 'Ruta de categoría no coincide con V4.3';
        }

        if (! isset($context['categories'][$row['family_code']])) {
            return 'Familia V4.3 no registrada en categorías';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, array{cost_net: float, public_price: float, discount_fraction: float}>  $costs
     */
    private function costError(array $row, array $costs): ?string
    {
        $cost = $costs[$row['sku']] ?? null;

        if ($cost === null) {
            return 'SKU sin fila en el archivo privado de costos';
        }

        if ($cost['cost_net'] <= 0) {
            return 'Costo privado inválido';
        }

        if (abs($cost['public_price'] - (float) $row['net_price']) > 0.5) {
            return 'Precio público no coincide con archivo privado 02';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function retained(array $row, string $reason): array
    {
        return [
            'line' => $row['line'],
            'sku' => $row['sku'],
            'result' => 'RETENIDO',
            'product_id' => null,
            'offer_id' => null,
            'reason' => $reason,
            'created_product' => false,
            'updated_draft' => false,
            'created_offer' => false,
            'updated_offer' => false,
        ];
    }
}

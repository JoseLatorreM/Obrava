<?php

namespace App\Services\SupplierImport\Tooltek;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Support\ProductAttributeVisibility;

/**
 * Atributos y huella privada de una fila Tooltek.
 *
 * La presentación es pública; los estados de la carga y el QR de serie
 * quedan siempre ocultos como datos internos de abastecimiento.
 */
final class TooltekStagingMetadata
{
    /**
     * @param  array<string, mixed>  $row
     */
    public function syncAttributes(Product $product, array $row): void
    {
        $attributes = [
            ['name' => 'Presentación', 'value' => (string) $row['presentation'], 'is_public' => true, 'sort_order' => 50],
            ['name' => 'Estado de carga Tooltek', 'value' => (string) $row['status'], 'is_public' => false, 'sort_order' => 301],
            ['name' => 'Estado de precio Tooltek', 'value' => (string) $row['price_status'], 'is_public' => false, 'sort_order' => 302],
            ['name' => 'Estado de imagen Tooltek', 'value' => (string) $row['image_status'], 'is_public' => false, 'sort_order' => 303],
            ['name' => 'Validación SKU PDF Tooltek', 'value' => (string) $row['sku_pdf_status'], 'is_public' => false, 'sort_order' => 304],
            ['name' => 'Referencia catálogo Tooltek', 'value' => $this->reference($row), 'is_public' => false, 'sort_order' => 305],
            ['name' => 'QR serie Tooltek', 'value' => (string) $row['series_qr'], 'is_public' => false, 'sort_order' => 306],
        ];

        foreach ($attributes as $attribute) {
            $value = trim($attribute['value']);

            if ($value === '') {
                continue;
            }

            ProductAttribute::updateOrCreate(
                ['product_id' => $product->id, 'name' => $attribute['name']],
                [
                    'value' => mb_substr($value, 0, 255),
                    'is_public' => $attribute['is_public']
                        && ProductAttributeVisibility::isPublic($attribute['name'], $value),
                    'sort_order' => $attribute['sort_order'],
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function costNotes(array $row): string
    {
        $parts = ['Carga controlada Tooltek 22-12-2026'];

        if ($row['reference'] !== '') {
            $parts[] = 'ref '.$row['reference'];
        }

        if ($row['page'] !== '' || $row['pdf_page'] !== '') {
            $parts[] = 'pág '.$row['page'].'/'.$row['pdf_page'];
        }

        if ($row['price_status'] !== '') {
            $parts[] = (string) $row['price_status'];
        }

        $parts[] = 'stock por confirmar';

        return implode('; ', $parts);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{unit: string, pack_factor: int}  $presentation
     * @param  array{cost_net: float, public_price: float, discount_fraction: float}  $cost
     */
    public function importHash(array $row, array $presentation, array $cost): string
    {
        return hash('sha256', (string) json_encode([
            'sku' => $row['sku'],
            'name' => $row['name'],
            'presentation' => $row['presentation'],
            'unit' => $presentation['unit'],
            'pack_factor' => $presentation['pack_factor'],
            'net_price' => $row['net_price'],
            'cost_net' => $cost['cost_net'],
            'family_code' => $row['family_code'],
            'reference' => $row['reference'],
            'page' => $row['page'],
            'pdf_page' => $row['pdf_page'],
        ], JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function reference(array $row): string
    {
        $parts = [];

        if ($row['page'] !== '') {
            $parts[] = 'Pág. '.$row['page'];
        }

        if ($row['pdf_page'] !== '') {
            $parts[] = 'PDF '.$row['pdf_page'];
        }

        if ($row['reference'] !== '') {
            $parts[] = 'Ref. '.$row['reference'];
        }

        return implode(' · ', $parts);
    }
}

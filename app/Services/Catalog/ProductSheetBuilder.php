<?php

namespace App\Services\Catalog;

use App\Enums\ProductAvailability;
use App\Models\Product;
use App\Support\CatalogTextSanitizer;
use App\Support\MediaUrl;
use Illuminate\Support\Str;

/**
 * Arma la ficha pública de un producto: filas de especificación normalizadas
 * y documentos propios descargados. Nada de placeholders ni URLs externas.
 */
final class ProductSheetBuilder
{
    /**
     * @return array{
     *   specifications: list<array{name: string, value: string}>,
     *   documents: list<array{label: string, url: string}>
     * }
     */
    public function build(Product $product): array
    {
        $documents = [];
        $attributeRows = [];
        $reserved = [
            'marca', 'codigo fabricante', 'sku', 'sku obrava', 'unidad de venta',
            'contenido por empaque', 'norma', 'norma / certificacion', 'categoria',
            'disponibilidad', 'plazo estimado',
        ];

        foreach ($product->publicAttributes as $attribute) {
            $name = CatalogTextSanitizer::cleanName((string) $attribute->name);
            $value = CatalogTextSanitizer::clean((string) $attribute->value);

            if ($name === '' || $value === null) {
                continue;
            }

            if ($this->isDocument($value)) {
                if (MediaUrl::isOwn($value)) {
                    $documents[] = ['label' => $name, 'url' => $value];
                }

                continue;
            }

            if (in_array(Str::ascii(mb_strtolower($name)), $reserved, true)) {
                continue;
            }

            $attributeRows[] = ['name' => $name, 'value' => $value];
        }

        return [
            'specifications' => array_merge($this->structuredSpecifications($product), $attributeRows),
            'documents' => $documents,
        ];
    }

    /**
     * @return list<array{name: string, value: string}>
     */
    private function structuredSpecifications(Product $product): array
    {
        $specifications = [];

        if ($product->brand) {
            $brandName = CatalogTextSanitizer::cleanName($product->brand->name);
            if ($brandName !== '') {
                $specifications[] = ['name' => 'Marca', 'value' => $brandName];
            }
        }

        if ($product->mpn) {
            $specifications[] = ['name' => 'Código fabricante', 'value' => $product->mpn];
        }

        $sku = $product->obrava_sku ?: $product->sku;

        if ($sku) {
            $specifications[] = ['name' => 'SKU OBRAVA', 'value' => $sku];
        }

        $pack = max(1, (int) $product->pack_factor);

        $specifications[] = ['name' => 'Unidad de venta', 'value' => $product->unit];
        $specifications[] = [
            'name' => 'Contenido por empaque',
            'value' => $pack.' '.($pack === 1 ? 'unidad' : 'unidades'),
        ];

        if ($product->norm_standard) {
            $specifications[] = ['name' => 'Norma / certificación', 'value' => $product->norm_standard];
        }

        if ($product->category) {
            $categoryName = CatalogTextSanitizer::cleanName($product->category->name);
            if ($categoryName !== '') {
                $specifications[] = ['name' => 'Categoría', 'value' => $categoryName];
            }
        }

        $availability = $product->availability ?? ProductAvailability::OnRequest;
        $specifications[] = ['name' => 'Disponibilidad', 'value' => $availability->label()];

        if ($product->lead_time_days) {
            $specifications[] = ['name' => 'Plazo estimado', 'value' => $product->lead_time_days.' días hábiles'];
        }

        return $specifications;
    }

    private function isDocument(string $value): bool
    {
        return MediaUrl::isHttp($value);
    }
}

<?php

namespace App\Services\PublicQuote;

use App\Models\Product;
use App\Support\SearchTerms;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Resuelve texto libre contra el catálogo público.
 *
 * Solo considera productos activos. El agente público puede mostrar el precio
 * neto de referencia; los descuentos y condiciones especiales requieren una
 * empresa registrada y verificada.
 */
final class PublicCatalogResolver
{
    private const STOPWORDS = [
        'de', 'la', 'el', 'los', 'las', 'un', 'una', 'unos', 'unas', 'para', 'por',
        'con', 'sin', 'y', 'o', 'en', 'del', 'al', 'que', 'necesito', 'quiero',
        'buscar', 'busco', 'cotizar', 'cotizacion', 'precio', 'precios', 'cuanto',
        'cuesta', 'me', 'mi', 'empresa', 'favor', 'tiene', 'hay', 'como', 'cual',
        'donde', 'hola', 'gracias', 'unidades', 'unidad', 'pares', 'par', 'cajas',
        'caja', 'packs', 'pack', 'mil', 'porfa', 'favor',
    ];

    /**
     * @return Collection<int, Product>
     */
    public function search(string $text, int $limit = 5): Collection
    {
        $keywords = $this->keywords($text);

        if ($keywords === []) {
            return collect();
        }

        return $this->query($keywords)->limit($limit)->get();
    }

    public function match(string $description, ?string $sku = null): ?Product
    {
        $sku = trim((string) $sku);

        if ($sku !== '') {
            $product = Product::query()
                ->where('is_active', true)
                ->where(function (Builder $query) use ($sku): void {
                    $like = '%'.$sku.'%';

                    $query->where('obrava_sku', 'like', $like)
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('mpn', 'like', $like);
                })
                ->first();

            if ($product) {
                return $product;
            }
        }

        $keywords = $this->keywords($description, 4);

        if ($keywords === []) {
            return null;
        }

        return $this->query($keywords, includeDescription: false)->limit(1)->first();
    }

    public function hasStock(Product $product): bool
    {
        return (int) ($product->stock ?? 0) > 0;
    }

    /**
     * @return list<string>
     */
    public function keywords(string $text, int $limit = 5): array
    {
        $words = preg_split('/[^\pL\pN]+/u', mb_strtolower($text)) ?: [];
        $keywords = [];

        foreach ($words as $word) {
            $word = trim($word);

            if (mb_strlen($word) < 4 || in_array($word, self::STOPWORDS, true)) {
                continue;
            }

            if (! in_array($word, $keywords, true)) {
                $keywords[] = $word;
            }

            if (count($keywords) >= $limit) {
                break;
            }
        }

        // Los SKU suelen combinar letras y números y quedan fuera del filtro de
        // longitud: se agregan como candidatos explícitos para el LIKE.
        foreach ($this->skuCandidates($text) as $candidate) {
            if (! in_array($candidate, $keywords, true)) {
                $keywords[] = $candidate;
            }
        }

        return $keywords;
    }

    /**
     * @return list<string>
     */
    private function skuCandidates(string $text): array
    {
        preg_match_all('/\b[A-Za-z]{2,6}[-_]?\d{2,8}\b/u', $text, $matches);

        return array_map(
            fn (string $value): string => mb_strtolower(trim($value)),
            $matches[0] ?? [],
        );
    }

    /**
     * @param  list<string>  $keywords
     * @return Builder<Product>
     */
    private function query(array $keywords, bool $includeDescription = true): Builder
    {
        return Product::query()
            ->where('is_active', true)
            ->with([
                'brand',
                'images',
                'offers' => fn ($query) => $query
                    ->where('is_active', true)
                    ->where('net_cost', '>', 0)
                    ->orderBy('moq')
                    ->orderBy('net_cost'),
            ])
            ->where(function (Builder $query) use ($keywords, $includeDescription): void {
                foreach ($keywords as $keyword) {
                    foreach (SearchTerms::variants($keyword) as $variant) {
                        $like = '%'.$variant.'%';

                        $query->orWhere('name', 'like', $like)
                            ->orWhere('obrava_sku', 'like', $like)
                            ->orWhere('sku', 'like', $like)
                            ->orWhere('mpn', 'like', $like);

                        if ($includeDescription) {
                            $query->orWhere('short_description', 'like', $like)
                                ->orWhere('description', 'like', $like);
                        }
                    }
                }
            })
            ->orderByDesc('is_featured')
            ->orderBy('name');
    }
}

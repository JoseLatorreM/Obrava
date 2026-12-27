<?php

namespace App\Services\PublicQuote;

use App\Models\Product;
use App\Services\Catalog\CatalogSearchService;
use App\Services\Catalog\Data\SearchOptions;
use App\Support\ProductRequestText;
use App\Support\SearchText;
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
    private const MAX_MATCH_CANDIDATES = 500;

    private const MATCH_STOPWORDS = [
        'de', 'del', 'la', 'el', 'los', 'las', 'un', 'una', 'unos', 'unas',
        'para', 'por', 'con', 'sin', 'y', 'o', 'e', 'a', 'en', 'al', 'su',
        'sus', 'se', 'que', 'como', 'mas', 'más', 'hasta', 'desde', 'entre',
        'sobre', 'tipo', 'ancho', 'largo', 'capacidad', 'carga', 'medida',
        'medidas', 'color', 'material', 'uso', 'especificacion',
        'especificaciones', 'informado', 'informada', 'informados',
        'informadas', 'industrial', 'industriales',
    ];

    public function __construct(
        private readonly CatalogSearchService $catalogSearch,
    ) {}

    /**
     * @return Collection<int, Product>
     */
    public function search(string $text, int $limit = 5, int $minScore = 20): Collection
    {
        return $this->catalogSearch->search($text, new SearchOptions(
            limit: $limit,
            minScore: $minScore,
        ));
    }

    public function match(string $description, ?string $sku = null): ?Product
    {
        $sku = trim((string) $sku);

        if ($sku !== '') {
            $product = Product::query()
                ->where('is_active', true)
                ->where(function (Builder $query) use ($sku): void {
                    $query->where('obrava_sku', $sku)
                        ->orWhere('sku', $sku)
                        ->orWhere('mpn', $sku);
                })
                ->first();

            if ($product) {
                return $product;
            }

            // Un SKU explícito que no existe no se completa con un parecido:
            // en una cotización eso termina mostrando otro producto.
            return null;
        }

        return $this->matchByHeadToken($description);
    }

    /**
     * Opciones del catálogo para pedir aclaración cuando una línea es ambigua.
     *
     * @return Collection<int, Product>
     */
    public function options(string $description, int $limit = 5): Collection
    {
        $selected = collect();
        $seenNames = [];

        foreach ($this->rankedCandidates($description) as $row) {
            $product = $row['product'];
            $key = SearchText::normalize((string) $product->name);

            if ($key === '' || isset($seenNames[$key])) {
                continue;
            }

            $seenNames[$key] = true;
            $selected->push($product);

            if ($selected->count() >= max(1, $limit)) {
                break;
            }
        }

        return $selected;
    }

    private function matchByHeadToken(string $description): ?Product
    {
        $scored = $this->rankedCandidates($description);

        if ($scored === []) {
            return null;
        }

        if (isset($scored[1]) && $scored[1]['score'] === $scored[0]['score']) {
            return null;
        }

        $product = $scored[0]['product'];

        if (! $this->hasEnoughEvidence($product, $description)) {
            return null;
        }

        return $product;
    }

    private function hasEnoughEvidence(Product $product, string $description): bool
    {
        $queryTokens = array_values(array_unique(array_filter(
            explode(' ', $this->normalizeMatchText($description)),
            static fn (string $token): bool => $token !== '' && ! in_array($token, self::MATCH_STOPWORDS, true),
        )));

        if ($queryTokens === []) {
            return false;
        }

        $nameVariants = $this->variantsFromText($this->normalizeMatchText((string) $product->name));
        $secondaryVariants = $this->secondaryVariants($product);
        $matched = 0;

        foreach ($queryTokens as $token) {
            if ($this->tokenInVariants($token, $nameVariants) || $this->tokenInVariants($token, $secondaryVariants)) {
                $matched++;
            }
        }

        if ($matched < 2) {
            return false;
        }

        return ($matched / count($queryTokens)) >= 0.5;
    }

    /**
     * @return list<array{product: Product, score: int}>
     */
    private function rankedCandidates(string $description): array
    {
        $heads = ProductRequestText::meaningfulTokens($description, 4);

        if ($heads === []) {
            return [];
        }

        foreach (array_slice($heads, 0, 3) as $head) {
            $headVariants = array_values(array_unique(array_filter(
                array_merge([$head], SearchText::variants($head)),
                static fn (string $variant): bool => $variant !== '',
            )));

            $candidates = Product::query()
                ->where('is_active', true)
                ->where(function (Builder $query) use ($headVariants): void {
                    foreach ($headVariants as $variant) {
                        $query->orWhere('name', 'like', '%'.$variant.'%');
                    }
                })
                ->orderBy('id')
                ->limit(self::MAX_MATCH_CANDIDATES)
                ->get();

            $scored = [];

            foreach ($candidates as $product) {
                $score = $this->scoreCandidate($product, $description, $head);

                if ($score > 0) {
                    $scored[] = ['product' => $product, 'score' => $score];
                }
            }

            if ($scored === []) {
                continue;
            }

            usort($scored, static fn (array $left, array $right): int => $right['score'] <=> $left['score']);

            return $scored;
        }

        return [];
    }

    private function scoreCandidate(Product $product, string $query, string $head): int
    {
        $nameText = $this->normalizeMatchText((string) $product->name);

        if ($nameText === '') {
            return 0;
        }

        $nameVariants = $this->variantsFromText($nameText);

        if (! $this->tokenInVariants($head, $nameVariants)) {
            return 0;
        }

        $queryTokens = array_values(array_unique(array_filter(
            explode(' ', $this->normalizeMatchText($query)),
            static fn (string $token): bool => $token !== '' && ! in_array($token, self::MATCH_STOPWORDS, true),
        )));

        $nameTokens = array_values(array_unique(array_filter(explode(' ', $nameText))));
        $matchedNameTokens = [];
        $score = 10;
        $secondaryVariants = $this->secondaryVariants($product);

        foreach ($queryTokens as $token) {
            if ($this->tokenInVariants($token, $nameVariants)) {
                $score += preg_match('/\d/', $token) === 1 ? 3 : 2;

                foreach ($nameTokens as $nameToken) {
                    if ($this->tokensEquivalent($token, $nameToken)) {
                        $matchedNameTokens[$nameToken] = true;
                    }
                }
            } elseif ($this->tokenInVariants($token, $secondaryVariants)) {
                $score += 1;
            }
        }

        $extraNameTokens = 0;

        foreach ($nameTokens as $nameToken) {
            if (! isset($matchedNameTokens[$nameToken]) && ! in_array($nameToken, self::MATCH_STOPWORDS, true)) {
                $extraNameTokens++;
            }
        }

        return $score - min(12, $extraNameTokens);
    }

    /**
     * @return array<string, true>
     */
    private function variantsFromText(string $text): array
    {
        $variants = [];

        foreach (array_filter(explode(' ', $text)) as $token) {
            foreach (SearchText::variants($token) as $variant) {
                if ($variant !== '') {
                    $variants[$variant] = true;
                }
            }
        }

        return $variants;
    }

    /**
     * @return array<string, true>
     */
    private function secondaryVariants(Product $product): array
    {
        $text = $this->normalizeMatchText(implode(' ', array_filter([
            $product->mpn,
            $product->sku,
            $product->obrava_sku,
        ])));

        return $this->variantsFromText($text);
    }

    private function tokensEquivalent(string $left, string $right): bool
    {
        $leftVariants = array_merge([$left], SearchText::variants($left));
        $rightVariants = array_merge([$right], SearchText::variants($right));

        return array_intersect($leftVariants, $rightVariants) !== [];
    }

    /**
     * @param  array<string, true>  $variants
     */
    private function tokenInVariants(string $token, array $variants): bool
    {
        foreach (array_merge([$token], SearchText::variants($token)) as $variant) {
            if ($variant !== '' && isset($variants[$variant])) {
                return true;
            }
        }

        return false;
    }

    private function normalizeMatchText(string $text): string
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/(\d+(?:[.,]\d+)?)\s*(?:mts?|mt|m)\b/u', '$1 metros', $text);
        $text = (string) preg_replace('/(\d+(?:[.,]\d+)?)\s*(?:tons?|tn)\b/u', '$1 toneladas', $text);
        $text = (string) preg_replace('/(\d+)\s*(mm|cm|kg|v|a)\b/u', '$1 $2', $text);

        return SearchText::normalize($text);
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
        return array_map(
            static fn (array $group): string => $group['token'],
            SearchText::tokenGroups($text, $limit),
        );
    }
}

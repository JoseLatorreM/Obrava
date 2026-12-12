<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\Product;
use App\Support\SearchText;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Busca imágenes de producto en la web y las puntúa contra la marca, el MPN y
 * el nombre. No decide por sí sola: la confianza la evalúa el comando que la
 * usa, y solo se asignan candidatos sobre el umbral.
 */
final class ProductImageSearch
{
    /** @var list<string>|null */
    private static ?array $knownBrands = null;

    /**
     * @return array{blocked: bool, message?: string, items: list<array{image: string, page: string, title: string, score: int, coverage: int, brand_match: bool, core_match: bool, mpn_match: bool, brand_domain: bool}>}
     */
    public function candidates(Product $product, int $limit = 8): array
    {
        $key = trim((string) config('services.serpapi.key'));

        if ($key === '') {
            return [
                'blocked' => true,
                'message' => 'Falta SERPAPI_API_KEY en el archivo .env.',
                'items' => [],
            ];
        }

        $query = $this->query($product);
        $response = null;
        $lastError = null;

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $response = Http::timeout(30)->get('https://serpapi.com/search.json', [
                    'engine' => 'google_images',
                    'q' => $query,
                    'api_key' => $key,
                    'google_domain' => 'google.cl',
                    'hl' => 'es',
                    'gl' => 'cl',
                    'num' => 20,
                ]);

                if ($response->successful() || in_array($response->status(), [400, 401, 403, 404], true)) {
                    break;
                }
            } catch (Throwable $exception) {
                $lastError = $exception;
            }

            if ($attempt < 3) {
                sleep(3);
            }
        }

        if ($response === null) {
            report($lastError);

            return [
                'blocked' => true,
                'message' => 'No se pudo conectar con SerpAPI después de 3 intentos.',
                'items' => [],
            ];
        }

        if (! $response->successful()) {
            return [
                'blocked' => true,
                'message' => 'SerpAPI respondió HTTP '.$response->status().'.',
                'items' => [],
            ];
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return ['blocked' => false, 'items' => []];
        }

        if (isset($payload['error'])) {
            return [
                'blocked' => true,
                'message' => (string) $payload['error'],
                'items' => [],
            ];
        }

        $scored = [];

        foreach ((array) ($payload['images_results'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $candidate = [
                'image' => trim((string) ($item['original'] ?? '')),
                'page' => trim((string) ($item['link'] ?? '')),
                'title' => trim((string) ($item['title'] ?? '')),
            ];

            if ($candidate['image'] === '' || ! preg_match('#^https?://#i', $candidate['image'])) {
                continue;
            }

            if ($this->isNoise($candidate)) {
                continue;
            }

            $result = $this->score($product, $candidate);
            $candidate['score'] = $result['score'];
            $candidate['coverage'] = $result['coverage'];
            $candidate['brand_match'] = $result['brand_match'];
            $candidate['core_match'] = $result['core_match'];
            $candidate['mpn_match'] = $result['mpn_match'];
            $candidate['brand_domain'] = $result['brand_domain'];
            $scored[] = $candidate;
        }

        usort($scored, static fn (array $left, array $right): int => $right['score'] <=> $left['score']);

        return [
            'blocked' => false,
            'items' => array_slice($scored, 0, max(1, $limit)),
        ];
    }

    private function query(Product $product): string
    {
        $parts = array_filter([
            $this->brandHint($product),
            $product->mpn,
            $product->name,
        ], static fn (mixed $value): bool => is_string($value) && trim($value) !== '');

        return implode(' ', array_unique(array_map('trim', $parts)));
    }

    /**
     * @param  array{image: string, page: string, title: string}  $candidate
     * @return array{score: int, coverage: int, brand_match: bool, core_match: bool, mpn_match: bool, brand_domain: bool}
     */
    private function score(Product $product, array $candidate): array
    {
        $haystack = $this->normalize($candidate['title'].' '.$candidate['page'].' '.$candidate['image']);
        $brand = $this->normalize($this->brandHint($product));
        $mpn = $this->normalize((string) ($product->mpn ?? ''));
        $name = $this->normalize((string) $product->name);
        $coreName = $this->coreName((string) $product->name);

        // Si el producto declara una medida (70 cm, 1 kg, 10 ml), el candidato
        // debe traerla: evita asignar la foto de otra variante de la familia.
        $productUnits = $this->unitPairs((string) $product->name);
        $candidateUnits = $this->unitPairs($candidate['title'].' '.$candidate['page'].' '.$candidate['image']);
        $imageUnits = $this->unitPairs($candidate['image']);

        // La imagen no puede declarar una medida distinta a la del producto,
        // aunque la página haya acertado el título (típico en fotos genéricas).
        $imageConflict = $imageUnits !== [] && array_diff($imageUnits, $productUnits) !== [];

        if ($imageConflict || array_diff($productUnits, $candidateUnits) !== []) {
            return [
                'score' => 0,
                'coverage' => 0,
                'brand_match' => false,
                'core_match' => false,
                'mpn_match' => false,
                'brand_domain' => false,
            ];
        }

        $score = 0;
        $coverage = 0;
        $brandMatch = $brand !== '' && str_contains($haystack, $brand);
        $coreMatch = $coreName !== '' && str_contains($haystack, $coreName);
        $mpnMatch = $mpn !== '' && str_contains($haystack, $mpn);

        if ($mpnMatch) {
            $score += 50;
        }

        if ($brandMatch) {
            $score += 20;
        }

        $tokens = $this->nameTokens($name);

        if ($tokens !== []) {
            $hits = 0;

            foreach ($tokens as $token) {
                if (str_contains($haystack, $token)) {
                    $hits++;
                }
            }

            $coverage = (int) round(100 * $hits / count($tokens));
            $score += (int) round(25 * $hits / count($tokens));
        }

        if ($name !== '' && str_contains($haystack, $name)) {
            $score += 10;
        }

        // El título de la ficha suele omitir la talla o el sufijo entre
        // guiones; comparar el nombre base evita perder coincidencias buenas.
        if ($coreMatch) {
            $score += 15;
        }

        if ($this->looksLikeListingPage($candidate)) {
            $score -= 15;
        }

        $host = $this->normalize((string) parse_url($candidate['page'], PHP_URL_HOST));
        $brandDomain = $brand !== '' && $host !== '' && str_contains($host, $brand);

        if ($brandDomain) {
            $score += 10;
        }

        return [
            'score' => min(100, $score),
            'coverage' => $coverage,
            'brand_match' => $brandMatch,
            'core_match' => $coreMatch,
            'mpn_match' => $mpnMatch,
            'brand_domain' => $brandDomain,
        ];
    }

    private function brandHint(Product $product): string
    {
        $brand = trim((string) ($product->brand?->name ?? ''));

        if ($brand !== '') {
            return $brand;
        }

        $name = $this->normalize((string) $product->name);
        self::$knownBrands ??= Brand::query()->pluck('name')->all();

        foreach (self::$knownBrands as $known) {
            $needle = $this->normalize((string) $known);

            if (mb_strlen($needle) >= 3 && str_contains($name, $needle)) {
                return (string) $known;
            }
        }

        return trim((string) ($product->offers->first()?->supplier?->name ?? ''));
    }

    private function coreName(string $name): string
    {
        $name = (string) preg_replace('/\(.*$/u', ' ', $name);
        $parts = preg_split('/\s+[–-]\s+/u', $name) ?: [$name];

        return $this->normalize((string) ($parts[0] ?? ''));
    }

    /**
     * @return list<string>
     */
    private function unitPairs(string $value): array
    {
        $pairs = [];

        // Las fracciones de pulgada (3/4", 1/2") se convierten a decimal para
        // no confundirlas con el denominador como si fuera una pulgada entera.
        preg_match_all('/(\d+)\s*\/\s*(\d+)\s*(?:"|”|pulgadas?|in\b)/iu', $value, $fractions, PREG_SET_ORDER);

        foreach ($fractions as $match) {
            $denominator = (float) $match[2];

            if ($denominator > 0) {
                $decimal = rtrim(rtrim(number_format((float) $match[1] / $denominator, 4, '.', ''), '0'), '.');
                $pairs[] = $decimal.' in';
            }
        }

        $value = (string) preg_replace('/(\d+)\s*\/\s*(\d+)\s*(?:"|”|pulgadas?|in\b)/iu', ' ', $value);

        // Las pulgadas se detectan antes de normalizar porque la normalización
        // elimina las comillas; luego se comparan como "in".
        preg_match_all('/(\d+(?:[.,]\d+)?)\s*(?:"|”|pulgadas?|in\b)/iu', $value, $inchMatches, PREG_SET_ORDER);

        foreach ($inchMatches as $match) {
            $pairs[] = str_replace(',', '.', $match[1]).' in';
        }

        $value = $this->normalize($value);

        preg_match_all(
            '/(\d+(?:[.,]\d+)?)\s*(mm|cm|cms|mts|mt|m|pulgadas|pulg|kg|kgs|toneladas|ton|kw|w|ml|lt|l|psi|bar|v)\b/u',
            $value,
            $matches,
            PREG_SET_ORDER,
        );

        foreach ($matches as $match) {
            $unit = match ($match[2]) {
                'cms' => 'cm',
                'mts', 'mt' => 'm',
                'pulgadas', 'pulg' => 'in',
                'kgs' => 'kg',
                'toneladas' => 'ton',
                'lt' => 'l',
                default => $match[2],
            };

            $pairs[] = str_replace(',', '.', $match[1]).' '.$unit;
        }

        return array_values(array_unique($pairs));
    }

    /**
     * @param  array{image: string, page: string, title: string}  $candidate
     */
    private function looksLikeListingPage(array $candidate): bool
    {
        $page = mb_strtolower($candidate['page']);
        $title = mb_strtolower($candidate['title']);

        return str_contains($page, '/categoria')
            || str_contains($page, '/category')
            || str_contains($page, '/coleccion')
            || str_contains($title, 'categoría')
            || str_contains($title, 'category');
    }

    /**
     * @return list<string>
     */
    private function nameTokens(string $normalizedName): array
    {
        $tokens = [];

        foreach (SearchText::tokenGroups($normalizedName, 8) as $group) {
            $token = $group['token'] ?? '';

            if (is_string($token) && mb_strlen($token) >= 3) {
                $tokens[] = $token;
            }
        }

        return array_values(array_unique($tokens));
    }

    /**
     * @param  array{image: string, page: string, title: string}  $candidate
     */
    private function isNoise(array $candidate): bool
    {
        return preg_match(
            '/(logo|icon|sprite|favicon|avatar|placeholder|default[_-]?image|sin[_-]?imagen|banner|slider|hero|portada|cabecera|screenshot|captura[_-]?de[_-]?pantalla|canva|gemini|ai[_-]?generated|generated[_-]?image)/i',
            $candidate['image'].' '.$candidate['title'].' '.$candidate['page'],
        ) === 1;
    }

    private function normalize(string $value): string
    {
        return SearchText::normalize($value);
    }
}

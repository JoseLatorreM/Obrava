<?php

namespace App\Services\Taxonomy;

use App\Support\SearchText;
use App\Support\TaxonomyV43;
use App\Support\TaxonomyV43OfferMap;
use App\Support\TaxonomyV43RecoveryRules;

/**
 * Genera los candidatos V4.3 que se le entregan a la IA.
 * Primero usa las señales determinísticas y luego completa con coincidencias
 * de palabras entre el producto y los nombres de subcategorías/familias.
 */
final class TaxonomyCandidateFinder
{
    private const MIN_SCORE = 6;

    /**
     * Palabras que aparecen en muchas familias y no discriminan.
     *
     * @var list<string>
     */
    private const GENERIC_WORDS = [
        'accesorio', 'accesorios', 'herramienta', 'herramientas', 'equipo', 'equipos',
        'repuesto', 'repuestos', 'kit', 'juego', 'set', 'universal', 'industrial',
        'electrico', 'electrica', 'electricos', 'electricas', 'manual', 'manuales',
        'varios', 'otras', 'otros', 'general', 'generales', 'producto', 'productos',
    ];

    /** @var array<string, array{words: list<string>, level: int, path: string}>|null */
    private ?array $nodes = null;

    public function __construct(
        private readonly TaxonomyV43Matcher $matcher,
    ) {}

    /**
     * @param  list<string>  $offerCategories
     * @return list<array{code: string, path: string, score: int}>
     */
    public function find(string $productName, ?string $brand, array $offerCategories, int $limit = 10): array
    {
        $limit = max(1, $limit);
        $productText = trim($productName.' '.($brand ?? ''));
        $text = trim($productText.' '.implode(' ', $offerCategories));
        $scores = [];

        $match = $this->matcher->match($text);

        if ($match !== null && TaxonomyV43::byCode($match['code']) !== null) {
            $scores[$match['code']] = 100;
        }

        $rule = TaxonomyV43RecoveryRules::resolve($productName, $offerCategories);

        if ($rule !== null && TaxonomyV43::byCode($rule) !== null) {
            $scores[$rule] = max($scores[$rule] ?? 0, 95);
        }

        foreach ($offerCategories as $category) {
            $code = TaxonomyV43OfferMap::resolve($category);

            if ($code !== null && TaxonomyV43::byCode($code) !== null) {
                $scores[$code] = max($scores[$code] ?? 0, 90);
            }
        }

        $words = $this->words($productText);

        foreach ($this->nodes() as $code => $node) {
            $score = 0;

            foreach ($node['words'] as $word) {
                if (in_array($word, $words, true)) {
                    $score += mb_strlen($word);
                }
            }

            if ($node['level'] === 3) {
                $score += 3;
            }

            if ($score < self::MIN_SCORE) {
                continue;
            }

            $scores[$code] = max($scores[$code] ?? 0, $score);
        }

        arsort($scores);
        $result = [];

        foreach (array_slice($scores, 0, $limit, true) as $code => $score) {
            if (! isset($this->nodes()[$code])) {
                continue;
            }

            $result[] = [
                'code' => (string) $code,
                'path' => $this->nodes()[$code]['path'],
                'score' => (int) $score,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, array{words: list<string>, level: int, path: string}>
     */
    private function nodes(): array
    {
        if ($this->nodes !== null) {
            return $this->nodes;
        }

        $nodes = [];

        foreach (TaxonomyV43::nodes() as $node) {
            if ((int) ($node['level'] ?? 0) < 2) {
                continue;
            }

            $nodes[(string) $node['code']] = [
                'words' => $this->words((string) $node['name']),
                'level' => (int) $node['level'],
                'path' => (string) $node['path'],
            ];
        }

        return $this->nodes = $nodes;
    }

    /**
     * @return list<string>
     */
    private function words(string $text): array
    {
        $words = [];

        foreach (SearchText::tokenGroups($text, 10) as $group) {
            foreach ($group['variants'] as $variant) {
                $variant = trim((string) $variant);

                if (mb_strlen($variant) >= 4 && ! in_array($variant, self::GENERIC_WORDS, true)) {
                    $words[$variant] = true;
                }
            }
        }

        return array_keys($words);
    }
}

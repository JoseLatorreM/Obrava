<?php

namespace App\Services\Taxonomy;

use App\Support\SearchText;
use App\Support\TaxonomyV43;

/**
 * Clasifica un texto de producto en una familia V4.3 usando la "Guía IA"
 * del maestro oficial. Devuelve null si no hay coincidencia suficiente.
 */
final class TaxonomyV43Matcher
{
    /** @var array<string, array{parent: string, keywords: list<string>, exclusions: list<string>}>|null */
    private ?array $families = null;

    /**
     * @return array{code: string, score: int}|null
     */
    public function match(string $text, ?string $restrictToSubcategory = null): ?array
    {
        $text = ' '.SearchText::normalize($text).' ';
        $best = null;
        $bestScore = 0;

        foreach ($this->families() as $code => $family) {
            if ($restrictToSubcategory !== null && $family['parent'] !== $restrictToSubcategory) {
                continue;
            }

            if ($this->hitsAny($text, $family['exclusions'])) {
                continue;
            }

            $score = 0;

            foreach ($family['keywords'] as $keyword) {
                if (mb_strlen($keyword) < 4) {
                    continue;
                }

                if (str_contains($text, ' '.$keyword.' ') || str_contains($text, $keyword)) {
                    $score += mb_strlen($keyword);
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = ['code' => $code, 'score' => $score];
            }
        }

        return $bestScore >= 8 ? $best : null;
    }

    /**
     * @return array<string, array{parent: string, keywords: list<string>, exclusions: list<string>}>
     */
    private function families(): array
    {
        if ($this->families !== null) {
            return $this->families;
        }

        $families = [];

        foreach ((array) (TaxonomyV43::data()['guide'] ?? []) as $row) {
            $code = (string) ($row['family'] ?? '');

            if ($code === '') {
                continue;
            }

            $keywords = array_filter(array_map(
                static fn (string $item): string => trim(SearchText::normalize($item)),
                explode(';', (string) ($row['keywords'] ?? '')),
            ));

            $exclusions = array_filter(array_map(
                static fn (string $item): string => trim(SearchText::normalize($item)),
                explode(';', (string) ($row['exclusions'] ?? '')),
            ));

            $families[$code] = [
                'parent' => str_contains($code, '-F') ? strstr($code, '-F', true) : $code,
                'keywords' => array_values($keywords),
                'exclusions' => array_values($exclusions),
            ];
        }

        return $this->families = $families;
    }

    /**
     * @param  list<string>  $phrases
     */
    private function hitsAny(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if ($phrase !== '' && mb_strlen($phrase) >= 4 && str_contains($text, $phrase)) {
                return true;
            }
        }

        return false;
    }
}

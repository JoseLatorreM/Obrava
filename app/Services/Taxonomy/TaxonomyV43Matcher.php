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

    /** @var list<array{description: string, code: string}>|null */
    private ?array $cases = null;

    /**
     * @return array{code: string, score: int}|null
     */
    public function match(string $text, ?string $preferredParent = null): ?array
    {
        $text = ' '.SearchText::normalize($text).' ';

        $caseCode = $this->matchCase($text);

        if ($caseCode !== null) {
            return ['code' => $caseCode, 'score' => 100];
        }

        $best = null;
        $bestScore = 0;

        foreach ($this->families() as $code => $family) {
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

            if ($preferredParent !== null && $family['parent'] === $preferredParent) {
                $score += 5;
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

    private function matchCase(string $text): ?string
    {
        if ($this->cases === null) {
            $cases = [];

            foreach ((array) (TaxonomyV43::data()['cases'] ?? []) as $row) {
                $description = trim(SearchText::normalize((string) ($row['description'] ?? '')));
                $code = trim((string) ($row['target_code'] ?? ''));

                if ($description !== '' && mb_strlen($description) >= 8 && $code !== '') {
                    $cases[] = ['description' => $description, 'code' => $code];
                }
            }

            usort($cases, static fn (array $left, array $right): int => mb_strlen($right['description']) <=> mb_strlen($left['description']));

            $this->cases = $cases;
        }

        foreach ($this->cases as $case) {
            if (str_contains($text, $case['description'])) {
                return $case['code'];
            }
        }

        return null;
    }
}

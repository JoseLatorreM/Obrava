<?php

namespace App\Support;

/**
 * Taxonomía oficial V4.3 (15 áreas, 56 subcategorías, 414 familias).
 * El árbol y la guía de clasificación viven en `resources/data/taxonomy/v4.3.json`.
 */
final class TaxonomyV43
{
    /** @var array<string, mixed>|null */
    private static ?array $data = null;

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        if (self::$data === null) {
            $path = resource_path('data/taxonomy/v4.3.json');
            $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
            self::$data = is_array($data) ? $data : [];
        }

        return self::$data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function nodes(): array
    {
        return array_values((array) (self::data()['nodes'] ?? []));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function roots(): array
    {
        return array_values(array_filter(self::nodes(), static fn (array $node): bool => (int) $node['level'] === 1));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function subcategories(): array
    {
        return array_values(array_filter(self::nodes(), static fn (array $node): bool => (int) $node['level'] === 2));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function families(): array
    {
        return array_values(array_filter(self::nodes(), static fn (array $node): bool => (int) $node['level'] === 3));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function byCode(string $code): ?array
    {
        foreach (self::nodes() as $node) {
            if ($node['code'] === $code) {
                return $node;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function bySlug(string $slug): ?array
    {
        foreach (self::nodes() as $node) {
            if ($node['slug'] === $slug) {
                return $node;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function rootSlugs(): array
    {
        return array_values(array_map(static fn (array $node): string => $node['slug'], self::roots()));
    }

    /**
     * @return list<string>
     */
    public static function targetSlugs(): array
    {
        return array_values(array_map(static fn (array $node): string => $node['slug'], self::nodes()));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function guide(string $code): ?array
    {
        foreach ((array) (self::data()['guide'] ?? []) as $row) {
            if (($row['family'] ?? '') === $code) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Palabras clave normalizadas por familia.
     *
     * @return array<string, list<string>>
     */
    public static function familyKeywords(): array
    {
        $keywords = [];

        foreach ((array) (self::data()['guide'] ?? []) as $row) {
            $code = (string) ($row['family'] ?? '');
            $raw = (string) ($row['keywords'] ?? '');

            if ($code === '' || $raw === '') {
                continue;
            }

            $items = array_filter(array_map(
                static fn (string $item): string => trim(SearchText::normalize($item)),
                explode(';', $raw),
            ));

            if ($items !== []) {
                $keywords[$code] = array_values(array_unique($items));
            }
        }

        return $keywords;
    }
}

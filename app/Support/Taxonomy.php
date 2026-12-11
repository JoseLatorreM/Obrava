<?php

namespace App\Support;

/**
 * Lee la taxonomía pública definida en `config/taxonomy.php`.
 */
final class Taxonomy
{
    /**
     * @return list<array{slug: string, name: string, default_leaf: string, children: list<array{slug: string, name: string}>}>
     */
    public static function roots(): array
    {
        return array_values((array) config('taxonomy.roots', []));
    }

    /**
     * @return array<string, array{name: string, parent: string}>
     */
    public static function leaves(): array
    {
        $leaves = [];

        foreach (self::roots() as $root) {
            foreach ($root['children'] as $child) {
                $leaves[$child['slug']] = [
                    'name' => $child['name'],
                    'parent' => $root['slug'],
                ];
            }
        }

        return $leaves;
    }

    /**
     * @return list<string>
     */
    public static function rootSlugs(): array
    {
        return array_column(self::roots(), 'slug');
    }

    /**
     * @return list<string>
     */
    public static function targetSlugs(): array
    {
        return array_merge(self::rootSlugs(), array_keys(self::leaves()));
    }

    public static function fallbackLeaf(): string
    {
        return (string) config('taxonomy.fallback_leaf');
    }

    public static function minProductsPerLeaf(): int
    {
        return (int) config('taxonomy.min_products_per_leaf', 15);
    }

    public static function isBlacklisted(string $slug): bool
    {
        return in_array($slug, (array) config('taxonomy.blacklist', []), true);
    }

    public static function isBrandCategory(string $slug): bool
    {
        return in_array($slug, (array) config('taxonomy.brands_as_categories', []), true);
    }
}

<?php

namespace App\Support;

/**
 * Segunda pasada de recuperación V4.3 para los productos que quedan en
 * cuarentena. Aplica reglas curadas por tipo de producto y, si ninguna calza,
 * la categoría de oferta.
 *
 * Las reglas viven en `resources/data/taxonomy/v43-recovery-rules.php` porque
 * el orden importa: lo específico debe evaluarse antes que lo genérico.
 */
final class TaxonomyV43RecoveryRules
{
    /** @var array{rules: list<array{pattern: string, code: string}>, offers: array<string, string>}|null */
    private static ?array $data = null;

    /**
     * @param  list<string>  $offerCategories
     */
    public static function resolve(string $productName, array $offerCategories): ?string
    {
        $text = SearchText::normalize($productName);

        foreach (self::data()['rules'] ?? [] as $rule) {
            $pattern = (string) ($rule['pattern'] ?? '');
            $code = (string) ($rule['code'] ?? '');

            if ($pattern === '' || $code === '') {
                continue;
            }

            if (preg_match('~'.$pattern.'~', $text) === 1) {
                return $code;
            }
        }

        foreach ($offerCategories as $category) {
            $code = self::data()['offers'][SearchText::normalize($category)] ?? null;

            if (is_string($code) && $code !== '') {
                return $code;
            }
        }

        return null;
    }

    /**
     * @return array{rules: list<array{pattern: string, code: string}>, offers: array<string, string>}
     */
    private static function data(): array
    {
        if (self::$data === null) {
            $path = resource_path('data/taxonomy/v43-recovery-rules.php');
            $data = is_file($path) ? require $path : [];
            self::$data = is_array($data) ? $data : [];
        }

        return self::$data;
    }
}

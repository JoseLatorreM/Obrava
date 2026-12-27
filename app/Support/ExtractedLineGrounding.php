<?php

namespace App\Support;

/**
 * Verifica que una línea extraída por IA esté respaldada por el texto fuente:
 * descripción, cantidad y SKU deben existir en lo que escribió la persona.
 */
final class ExtractedLineGrounding
{
    /**
     * @param  array<string, mixed>  $line
     * @return array{valid: bool, reason: ?string}
     */
    public static function validate(array $line, string $source): array
    {
        $description = trim((string) ($line['description'] ?? ''));

        if ($description === '' || ! self::descriptionGrounded($description, $source)) {
            return ['valid' => false, 'reason' => 'description'];
        }

        $rawQuantity = $line['quantity'] ?? null;
        $quantity = is_numeric($rawQuantity) ? (int) $rawQuantity : null;

        if (! self::quantityGrounded($quantity, $source)) {
            return ['valid' => false, 'reason' => 'quantity'];
        }

        $rawSku = $line['sku'] ?? null;
        $sku = is_string($rawSku) && trim($rawSku) !== '' ? trim($rawSku) : null;

        if (! self::skuGrounded($sku, $source)) {
            return ['valid' => false, 'reason' => 'sku'];
        }

        return ['valid' => true, 'reason' => null];
    }

    public static function descriptionGrounded(string $description, string $source): bool
    {
        $descriptionTokens = ProductRequestText::meaningfulTokens($description);

        if ($descriptionTokens === []) {
            return false;
        }

        $sourceVariants = self::variants($source);

        foreach ($descriptionTokens as $token) {
            foreach (array_merge([$token], SearchText::variants($token)) as $variant) {
                if (isset($sourceVariants[$variant])) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function quantityGrounded(?int $quantity, string $source): bool
    {
        if ($quantity === null) {
            return true;
        }

        if (self::looksLikeMeasure($quantity, $source)) {
            return false;
        }

        preg_match_all('/\d+(?:[.,]\d{1,3})*/', $source, $matches);

        foreach ($matches[0] ?? [] as $raw) {
            $digits = str_replace(['.', ','], '', (string) $raw);

            if ((int) $digits === $quantity) {
                return true;
            }
        }

        return false;
    }

    public static function skuGrounded(?string $sku, string $source): bool
    {
        if ($sku === null || trim($sku) === '') {
            return true;
        }

        return mb_stripos($source, trim($sku)) !== false;
    }

    /**
     * @return array<string, true>
     */
    private static function variants(string $source): array
    {
        $variants = [];

        foreach (SearchText::tokenGroups($source, 16) as $group) {
            $variants[(string) $group['token']] = true;

            foreach ((array) ($group['variants'] ?? []) as $variant) {
                $variants[(string) $variant] = true;
            }
        }

        return $variants;
    }

    private static function looksLikeMeasure(int $quantity, string $source): bool
    {
        $number = preg_quote((string) $quantity, '/');
        preg_match_all('/(?<![\d.,])'.$number.'\s*([a-záéíóúüñ]+)?/iu', $source, $matches, PREG_SET_ORDER);

        if ($matches === []) {
            return false;
        }

        $units = ['tonelada', 'toneladas', 'kg', 'kilo', 'kilos', 'gramo', 'gramos', 'litro', 'litros', 'metro', 'metros', 'mt', 'mts', 'mm', 'cm', 'pulgada', 'pulgadas'];

        foreach ($matches as $match) {
            $next = mb_strtolower((string) ($match[1] ?? ''));

            if ($next === '' || ! in_array($next, $units, true)) {
                return false;
            }
        }

        return true;
    }
}

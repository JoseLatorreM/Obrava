<?php

namespace App\Services\Commercial\Data;

use Illuminate\Support\Arr;
use InvalidArgumentException;

/**
 * Conjunto de parámetros comerciales publicados (TEC02), validado e inmutable.
 * Es la representación tipada del JSON; no contiene lógica de negocio.
 */
final readonly class CommercialPolicy
{
    public const STATUS_DRAFT = 'borrador';

    public const STATUS_PUBLISHED = 'publicado';

    public const STATUS_ARCHIVED = 'archivado';

    private const VALID_STATUSES = [self::STATUS_DRAFT, self::STATUS_PUBLISHED, self::STATUS_ARCHIVED];

    private const VALID_BASES = ['net', 'gross'];

    private const VALID_SHIPPING_COMPARISONS = ['>', '>='];

    /**
     * @param  list<float>  $discountLevelsPercent
     * @param  array<string, array{label: string, threshold_net: ?int}>  $shippingZones
     */
    public function __construct(
        public string $document,
        public string $version,
        public int $policyVersion,
        public string $status,
        public string $publishedAt,
        public string $source,
        public float $targetMarginPercent,
        public float $monthlyAverageMarginPercent,
        public int $minContributionAmount,
        public float $minContributionPercent,
        public float $strategicReferenceMarginPercent,
        public bool $blockByPercentage,
        public bool $blockBelowContribution,
        public int $minOrderAmount,
        public string $minOrderBase,
        public array $discountLevelsPercent,
        public bool $discountsRequireApprovedLevel,
        public bool $discountsAutomaticAccumulation,
        public float $partnerStandardPercent,
        public float $partnerMinPercent,
        public float $partnerMaxPercent,
        public string $partnerBase,
        public string $shippingRevision,
        public bool $shippingChargedByDefault,
        public bool $shippingAutomaticFreeShipping,
        public string $shippingThresholdComparison,
        public array $shippingZones,
        public bool $creditEnabledByDefault,
        public bool $creditRequiresCashApproval,
        public bool $creditRequiresTaxFileReview,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $status = self::text($data, 'status');

        if (! in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Estado de política inválido: {$status}.");
        }

        $minOrderBase = self::text($data, 'orders.threshold_base');

        if (! in_array($minOrderBase, self::VALID_BASES, true)) {
            throw new InvalidArgumentException("Base de umbral inválida: {$minOrderBase}.");
        }

        $comparison = self::text($data, 'shipping.threshold_comparison');

        if (! in_array($comparison, self::VALID_SHIPPING_COMPARISONS, true)) {
            throw new InvalidArgumentException("Comparador de despacho inválido: {$comparison}.");
        }

        [$partnerMin, $partnerStandard, $partnerMax] = self::partnerRange($data);

        return new self(
            document: self::text($data, 'document'),
            version: self::text($data, 'version'),
            policyVersion: self::integer($data, 'policy_version', 1),
            status: $status,
            publishedAt: self::text($data, 'published_at'),
            source: self::text($data, 'source'),
            targetMarginPercent: self::decimal($data, 'profitability.target_margin_percent', 0, 95),
            monthlyAverageMarginPercent: self::decimal($data, 'profitability.monthly_average_margin_percent', 0, 95),
            minContributionAmount: self::integer($data, 'profitability.min_contribution_amount'),
            minContributionPercent: self::decimal($data, 'profitability.min_contribution_percent', 0, 100),
            strategicReferenceMarginPercent: self::decimal($data, 'profitability.strategic_reference_margin_percent', 0, 95),
            blockByPercentage: self::boolean($data, 'profitability.block_by_percentage'),
            blockBelowContribution: self::boolean($data, 'profitability.block_below_contribution'),
            minOrderAmount: self::integer($data, 'orders.min_order_amount'),
            minOrderBase: $minOrderBase,
            discountLevelsPercent: self::percentList($data, 'discounts.levels_percent'),
            discountsRequireApprovedLevel: self::boolean($data, 'discounts.requires_approved_level'),
            discountsAutomaticAccumulation: self::boolean($data, 'discounts.automatic_accumulation'),
            partnerStandardPercent: $partnerStandard,
            partnerMinPercent: $partnerMin,
            partnerMaxPercent: $partnerMax,
            partnerBase: self::text($data, 'partners.base'),
            shippingRevision: self::text($data, 'shipping.revision'),
            shippingChargedByDefault: self::boolean($data, 'shipping.charged_by_default'),
            shippingAutomaticFreeShipping: self::boolean($data, 'shipping.automatic_free_shipping'),
            shippingThresholdComparison: $comparison,
            shippingZones: self::zones($data),
            creditEnabledByDefault: self::boolean($data, 'credit.enabled_by_default'),
            creditRequiresCashApproval: self::boolean($data, 'credit.requires_cash_approval'),
            creditRequiresTaxFileReview: self::boolean($data, 'credit.requires_tax_file_review'),
        );
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: float, 1: float, 2: float}
     */
    private static function partnerRange(array $data): array
    {
        $min = self::decimal($data, 'partners.min_percent', 0, 100);
        $standard = self::decimal($data, 'partners.standard_percent', 0, 100);
        $max = self::decimal($data, 'partners.max_percent', 0, 100);

        if ($min > $standard || $standard > $max) {
            throw new InvalidArgumentException('Rango de partners inválido: debe cumplirse mínimo ≤ estándar ≤ máximo.');
        }

        return [$min, $standard, $max];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array{label: string, threshold_net: ?int}>
     */
    private static function zones(array $data): array
    {
        $zones = Arr::get($data, 'shipping.zones');

        if (! is_array($zones) || $zones === []) {
            throw new InvalidArgumentException('Faltan las zonas de despacho publicadas.');
        }

        $result = [];

        foreach ($zones as $code => $zone) {
            if (! is_string($code) || ! is_array($zone) || ! isset($zone['label']) || ! is_string($zone['label'])) {
                throw new InvalidArgumentException('Cada zona de despacho necesita código y etiqueta.');
            }

            $threshold = $zone['threshold_net'] ?? null;

            if ($threshold !== null && ! is_int($threshold)) {
                throw new InvalidArgumentException("El umbral de la zona {$code} debe ser entero o nulo.");
            }

            $result[$code] = [
                'label' => $zone['label'],
                'threshold_net' => $threshold,
            ];
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<float>
     */
    private static function percentList(array $data, string $path): array
    {
        $values = Arr::get($data, $path);

        if (! is_array($values) || $values === []) {
            throw new InvalidArgumentException("Falta la lista {$path}.");
        }

        return array_map(static function (mixed $value): float {
            if (! is_int($value) && ! is_float($value)) {
                throw new InvalidArgumentException('Los niveles de descuento deben ser numéricos.');
            }

            return (float) $value;
        }, array_values($values));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function text(array $data, string $path): string
    {
        $value = Arr::get($data, $path);

        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("Falta el parámetro de texto {$path}.");
        }

        return trim($value);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function integer(array $data, string $path, int $min = 0, ?int $max = null): int
    {
        $value = Arr::get($data, $path);

        if (! is_int($value) || $value < $min || ($max !== null && $value > $max)) {
            throw new InvalidArgumentException("El parámetro {$path} debe ser un entero válido.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function decimal(array $data, string $path, float $min = 0, ?float $max = null): float
    {
        $value = Arr::get($data, $path);

        if ((! is_int($value) && ! is_float($value)) || $value < $min || ($max !== null && $value > $max)) {
            throw new InvalidArgumentException("El parámetro {$path} debe ser un decimal válido.");
        }

        return (float) $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function boolean(array $data, string $path): bool
    {
        $value = Arr::get($data, $path);

        if (! is_bool($value)) {
            throw new InvalidArgumentException("El parámetro {$path} debe ser booleano.");
        }

        return $value;
    }
}

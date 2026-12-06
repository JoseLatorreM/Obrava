<?php

namespace App\Models;

use App\Enums\OfferStockStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierOffer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'supplier_id',
        'product_id',
        'external_sku',
        'location',
        'external_name',
        'brand_name',
        'category_name',
        'mpn',
        'gtin',
        'unit',
        'pack_factor',
        'norm_standard',
        'short_description',
        'net_cost',
        'list_cost',
        'discount_percent',
        'discount_condition',
        'cost_source',
        'cost_valid_from',
        'cost_valid_until',
        'cost_notes',
        'currency',
        'stock_qty',
        'stock_status',
        'moq',
        'lead_time_days',
        'pickup_cost_net',
        'weight_kg',
        'length_cm',
        'width_cm',
        'height_cm',
        'volumetric_weight_kg',
        'is_fragile',
        'is_hazardous',
        'is_stackable',
        'requires_pallet_or_crane',
        'origin_region',
        'origin_commune',
        'origin_address',
        'fetched_at',
        'expires_at',
        'import_hash',
        'is_active',
        'needs_review',
        'review_reason',
    ];

    /**
     * Restricted internal cost fields — never exposed via array/JSON serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'net_cost',
        'pickup_cost_net',
        'origin_address',
        'import_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pack_factor' => 'integer',
            'net_cost' => 'integer',
            'list_cost' => 'integer',
            'discount_percent' => 'decimal:2',
            'cost_valid_from' => 'date',
            'cost_valid_until' => 'date',
            'stock_qty' => 'integer',
            'stock_status' => OfferStockStatus::class,
            'moq' => 'integer',
            'lead_time_days' => 'integer',
            'pickup_cost_net' => 'integer',
            'weight_kg' => 'float',
            'length_cm' => 'float',
            'width_cm' => 'float',
            'height_cm' => 'float',
            'volumetric_weight_kg' => 'float',
            'is_fragile' => 'boolean',
            'is_hazardous' => 'boolean',
            'is_stackable' => 'boolean',
            'requires_pallet_or_crane' => 'boolean',
            'fetched_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'needs_review' => 'boolean',
        ];
    }

    public static function calculateVolumetricWeightKg(?float $lengthCm, ?float $widthCm, ?float $heightCm): ?float
    {
        if (! $lengthCm || ! $widthCm || ! $heightCm || $lengthCm <= 0 || $widthCm <= 0 || $heightCm <= 0) {
            return null;
        }

        return round(($lengthCm * $widthCm * $heightCm) / 4000, 3);
    }

    public function billableWeightKg(): ?float
    {
        if ($this->weight_kg === null && $this->volumetric_weight_kg === null) {
            return null;
        }

        return round(max((float) ($this->weight_kg ?? 0), (float) ($this->volumetric_weight_kg ?? 0)), 3);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function effectiveStock(): ?int
    {
        if ($this->stock_qty === null) {
            return null;
        }

        $buffer = $this->supplier?->stock_buffer ?? 0;

        return max(0, $this->stock_qty - $buffer);
    }

    public function isEligibleForAutoQuote(int $requestedQty = 1): bool
    {
        if (! $this->is_active || $this->needs_review || $this->isExpired()) {
            return false;
        }

        if (! $this->stock_status->isEligibleForAutoQuote()) {
            return false;
        }

        if ($requestedQty < $this->moq) {
            return false;
        }

        $effective = $this->effectiveStock();

        return $effective !== null && $effective >= $requestedQty;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ShippingZone extends Model
{
    public const CODE_RM_STANDARD = 'rm_standard';

    public const CODE_RM_EXTENDED = 'rm_extended';

    public const CODE_REST = 'rest';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'region',
        'communes',
        'threshold_net',
        'tariff_net',
        'cost_net',
        'requires_quote',
        'is_covered',
        'is_active',
        'notes',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'communes' => 'array',
            'threshold_net' => 'integer',
            'tariff_net' => 'integer',
            'cost_net' => 'integer',
            'requires_quote' => 'boolean',
            'is_covered' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<ShippingZone>  $query
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function matchesRegion(string $region): bool
    {
        if ($this->region === null || trim($this->region) === '') {
            return true;
        }

        return $this->normalize($this->region) === $this->normalize($region);
    }

    public function matchesCommune(?string $commune): bool
    {
        if ($commune === null || trim($commune) === '') {
            return false;
        }

        $target = $this->normalize($commune);

        foreach ((array) ($this->communes ?? []) as $value) {
            if ($this->normalize((string) $value) === $target) {
                return true;
            }
        }

        return false;
    }

    public function hasTariff(): bool
    {
        return (int) ($this->tariff_net ?? 0) > 0;
    }

    public function hasCarrierCost(): bool
    {
        return (int) ($this->cost_net ?? 0) > 0;
    }

    private function normalize(string $value): string
    {
        $normalized = Str::upper(Str::ascii(trim($value)));

        return match ($normalized) {
            'RM', 'REGION METROPOLITANA', 'METROPOLITANA', 'REGION METROPOLITANA DE SANTIAGO' => 'RM',
            default => $normalized,
        };
    }
}

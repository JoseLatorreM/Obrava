<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceRule extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'version',
        'name',
        'scope_type',
        'company_id',
        'product_id',
        'category_id',
        'supplier_id',
        'priority',
        'target_margin_percent',
        'discount_percent',
        'min_qty',
        'min_contribution_amount',
        'min_contribution_percent',
        'valid_from',
        'valid_until',
        'is_active',
        'approved_by',
        'change_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'priority' => 'integer',
            'target_margin_percent' => 'float',
            'discount_percent' => 'float',
            'min_qty' => 'integer',
            'min_contribution_amount' => 'integer',
            'min_contribution_percent' => 'float',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function isCurrentlyValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->valid_from && $this->valid_from->isFuture()) {
            return false;
        }

        if ($this->valid_until && $this->valid_until->isPast()) {
            return false;
        }

        return true;
    }

    public function scopeRank(): int
    {
        return match ($this->scope_type) {
            'company_product' => 10,
            'product' => 20,
            'category_supplier' => 30,
            'category' => 40,
            'supplier' => 50,
            default => 100,
        };
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}

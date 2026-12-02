<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductEquivalence extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'equivalent_product_id',
        'justification',
        'evidence',
        'requires_client_approval',
        'approved_by',
        'approved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_client_approval' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function equivalentProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'equivalent_product_id');
    }
}

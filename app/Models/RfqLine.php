<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RfqLine extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'rfq_id',
        'source_row',
        'original_text',
        'quantity',
        'unit',
        'requested_brand',
        'requested_model',
        'technical_specs',
        'matched_product_id',
        'selected_offer_id',
        'match_status',
        'confidence',
        'missing_fields',
        'validation_errors',
        'unit_net_price_preview',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source_row' => 'integer',
            'quantity' => 'integer',
            'confidence' => 'float',
            'missing_fields' => 'array',
            'validation_errors' => 'array',
            'unit_net_price_preview' => 'integer',
        ];
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function matchedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'matched_product_id');
    }

    public function selectedOffer(): BelongsTo
    {
        return $this->belongsTo(SupplierOffer::class, 'selected_offer_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'quote_id',
        'rfq_line_id',
        'product_id',
        'supplier_offer_id',
        'sku',
        'name',
        'brand_name',
        'unit',
        'unit_net_price',
        'discount_percent',
        'unit_price',
        'quantity',
        'line_net_total',
        'line_total',
        'lead_time_days',
        'internal_unit_cost',
        'internal_margin_percent',
        'price_rule_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'supplier_offer_id',
        'internal_unit_cost',
        'internal_margin_percent',
        'price_rule_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_net_price' => 'integer',
            'discount_percent' => 'float',
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'line_net_total' => 'integer',
            'line_total' => 'integer',
            'lead_time_days' => 'integer',
            'internal_unit_cost' => 'integer',
            'internal_margin_percent' => 'float',
        ];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Código interno visible en documentos; el SKU de proveedor queda oculto.
     */
    public function displaySku(): string
    {
        $product = $this->product;

        return $product !== null ? $product->displaySku() : (string) $this->sku;
    }

    public function supplierOffer(): BelongsTo
    {
        return $this->belongsTo(SupplierOffer::class);
    }
}

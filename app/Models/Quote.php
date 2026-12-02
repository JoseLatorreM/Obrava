<?php

namespace App\Models;

use App\Enums\CustomerType;
use App\Enums\DeliveryMethod;
use App\Enums\QuoteStatus;
use App\Enums\ShippingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'rfq_id',
        'number',
        'folio',
        'version',
        'user_id',
        'order_id',
        'status',
        'customer_type',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_rut',
        'business_name',
        'business_activity',
        'delivery_method',
        'delivery_region',
        'delivery_commune',
        'shipping_address',
        'notes',
        'admin_notes',
        'subtotal',
        'discounts_net',
        'tax',
        'shipping_cost',
        'shipping_zone_id',
        'shipping_zone_name',
        'shipping_status',
        'shipping_tariff_net',
        'shipping_benefit_net',
        'shipping_cost_net',
        'shipping_approved_by',
        'shipping_approved_at',
        'shipping_approval_notes',
        'shipping_snapshot',
        'free_shipping_applied',
        'total',
        'valid_until',
        'payment_terms',
        'sent_at',
        'internal_cost_net',
        'internal_variable_costs',
        'internal_contribution_net',
        'internal_contribution_percent',
        'price_rule_snapshot',
        'issued_at',
        'issued_by',
        'accepted_at',
        'accepted_by',
        'override_by',
        'override_reason',
    ];

    /**
     * Restricted internal profitability fields — never exposed via array/JSON serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'admin_notes',
        'internal_cost_net',
        'internal_variable_costs',
        'internal_contribution_net',
        'internal_contribution_percent',
        'price_rule_snapshot',
        'shipping_cost_net',
        'shipping_snapshot',
        'shipping_approval_notes',
        'shipping_approved_by',
        'override_by',
        'override_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => QuoteStatus::class,
            'customer_type' => CustomerType::class,
            'delivery_method' => DeliveryMethod::class,
            'shipping_address' => 'array',
            'subtotal' => 'integer',
            'discounts_net' => 'integer',
            'tax' => 'integer',
            'shipping_cost' => 'integer',
            'shipping_status' => ShippingStatus::class,
            'shipping_tariff_net' => 'integer',
            'shipping_benefit_net' => 'integer',
            'shipping_cost_net' => 'integer',
            'shipping_approved_at' => 'datetime',
            'shipping_snapshot' => 'array',
            'free_shipping_applied' => 'boolean',
            'total' => 'integer',
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'internal_cost_net' => 'integer',
            'internal_variable_costs' => 'integer',
            'internal_contribution_net' => 'integer',
            'internal_contribution_percent' => 'float',
            'price_rule_snapshot' => 'array',
            'issued_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Quote $quote): void {
            $folio = $quote->folio ?: sprintf('COT-%06d', $quote->id);
            $version = max(1, (int) $quote->version);
            $number = $quote->number ?: ($version > 1 ? "{$folio}-V{$version}" : $folio);

            $quote->forceFill([
                'folio' => $folio,
                'version' => $version,
                'number' => $number,
            ])->saveQuietly();
        });
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->endOfDay()->isPast();
    }

    public function isAcceptable(): bool
    {
        return in_array($this->status, [QuoteStatus::Emitida, QuoteStatus::Enviada, QuoteStatus::Nueva], true)
            && ! $this->isExpired()
            && $this->order_id === null
            && ! ($this->shipping_status?->blocksConfirmation() ?? false);
    }

    public function isLegacyShipping(): bool
    {
        return (bool) (($this->shipping_snapshot ?? [])['legacy'] ?? false);
    }

    /**
     * Commercial follow-up traffic light (§5.6): green 0-2d, amber 3d, red 4+d.
     */
    public function commercialSemaphore(): string
    {
        $reference = $this->issued_at ?? $this->created_at;
        $days = $reference ? (int) $reference->diffInDays(now()) : 0;

        if ($days <= 2) {
            return 'verde';
        }

        return $days === 3 ? 'amarillo' : 'rojo';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(QuoteApproval::class);
    }

    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function shippingApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipping_approved_by');
    }

    public function recalculateTotals(int $taxRate = 19): void
    {
        $netProducts = (int) $this->items()->sum('line_net_total');
        if ($netProducts > 0) {
            $subtotalNet = max(0, $netProducts - (int) $this->discounts_net) + (int) $this->shipping_cost;
            $tax = (int) round($subtotalNet * ($taxRate / 100));
            $total = $subtotalNet + $tax;

            $this->update([
                'subtotal' => $subtotalNet,
                'tax' => $tax,
                'total' => $total,
            ]);

            return;
        }

        $total = (int) $this->items()->sum('line_total') + (int) $this->shipping_cost;
        $subtotal = (int) round($total / (1 + ($taxRate / 100)));
        $tax = $total - $subtotal;

        $this->update([
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $total,
        ]);
    }
}

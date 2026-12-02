<?php

namespace App\Models;

use App\Enums\CustomerType;
use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\ShippingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'number',
        'user_id',
        'department_id',
        'quote_id',
        'client_po_number',
        'status',
        'payment_status',
        'invoice_status',
        'sii_transport',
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
        'total',
        'paid_at',
        'internal_cost_net',
        'internal_contribution_net',
        'coordinator_id',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'admin_notes',
        'internal_cost_net',
        'internal_contribution_net',
        'shipping_cost_net',
        'shipping_snapshot',
        'shipping_approval_notes',
        'shipping_approved_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'customer_type' => CustomerType::class,
            'delivery_method' => DeliveryMethod::class,
            'shipping_status' => ShippingStatus::class,
            'shipping_address' => 'array',
            'sii_transport' => 'array',
            'subtotal' => 'integer',
            'tax' => 'integer',
            'shipping_cost' => 'integer',
            'shipping_tariff_net' => 'integer',
            'shipping_benefit_net' => 'integer',
            'shipping_cost_net' => 'integer',
            'shipping_approved_at' => 'datetime',
            'shipping_snapshot' => 'array',
            'total' => 'integer',
            'paid_at' => 'datetime',
            'internal_cost_net' => 'integer',
            'internal_contribution_net' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            if (! $order->number) {
                $order->forceFill([
                    'number' => sprintf('OBR-%06d', $order->id),
                ])->saveQuietly();
            }
        });
    }

    /**
     * Los pedidos nacidos de una cotización guardan precios netos
     * (`unit_net_price`); los del carrito público guardan precios brutos.
     */
    public function pricesIncludeTax(): bool
    {
        return $this->quote_id === null;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function invoiceRefs(): HasMany
    {
        return $this->hasMany(InvoiceRef::class);
    }

    public function shippingApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipping_approved_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'code',
        'name',
        'rut_norm',
        'commercial_status',
        'technical_status',
        'connector_driver',
        'base_url',
        'auth_type',
        'credentials',
        'settings',
        'ttl_minutes',
        'stock_buffer',
        'pickup_cost_net',
        'is_authorized_for_publication',
        'is_active',
        'last_sync_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'credentials',
        'pickup_cost_net',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'settings' => 'array',
            'ttl_minutes' => 'integer',
            'stock_buffer' => 'integer',
            'pickup_cost_net' => 'integer',
            'is_authorized_for_publication' => 'boolean',
            'is_active' => 'boolean',
            'last_sync_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(SupplierOffer::class);
    }
}

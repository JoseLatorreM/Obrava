<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiSource extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'driver',
        'base_url',
        'auth_type',
        'credentials',
        'settings',
        'is_active',
        'last_catalog_sync_at',
        'last_stock_sync_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'settings' => 'array',
            'is_active' => 'boolean',
            'last_catalog_sync_at' => 'datetime',
            'last_stock_sync_at' => 'datetime',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }
}

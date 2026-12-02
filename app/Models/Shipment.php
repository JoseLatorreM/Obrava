<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'company_id',
        'code',
        'status',
        'carrier',
        'tracking_code',
        'eta_confirmed_date',
        'pod_private_path',
        'notes',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'pod_private_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'eta_confirmed_date' => 'date',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}

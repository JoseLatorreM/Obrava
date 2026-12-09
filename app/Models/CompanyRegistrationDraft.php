<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CompanyRegistrationDraft extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_READY = 'ready';

    public const STATUS_CONSUMED = 'consumed';

    public const STATUS_EXPIRED = 'expired';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'token',
        'phone',
        'chat_id',
        'status',
        'rut_norm',
        'rut_display',
        'business_name',
        'business_activity',
        'contact_name',
        'contact_position',
        'contact_email',
        'contact_phone',
        'region',
        'commune',
        'billing_address',
        'dispatch_address',
        'expires_at',
        'consumed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_READY]);
    }

    public function isUsable(): bool
    {
        return $this->status !== self::STATUS_CONSUMED
            && $this->status !== self::STATUS_EXPIRED
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isComplete(): bool
    {
        foreach (['rut_norm', 'business_name', 'business_activity', 'contact_name', 'contact_position', 'contact_email', 'region', 'commune', 'billing_address'] as $field) {
            if (trim((string) $this->{$field}) === '') {
                return false;
            }
        }

        return true;
    }
}

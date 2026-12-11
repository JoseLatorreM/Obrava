<?php

namespace App\Models;

use App\Enums\RfqStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rfq extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'folio',
        'company_id',
        'user_id',
        'department_id',
        'contact_name',
        'contact_email',
        'contact_phone',
        'contact_rut',
        'title',
        'raw_text',
        'source_channel',
        'delivery_region',
        'delivery_commune',
        'delivery_address',
        'required_date',
        'status',
        'exception_reason',
        'assigned_to',
        'idempotency_key',
        'metadata',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RfqStatus::class,
            'required_date' => 'date',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Rfq $rfq): void {
            if (! $rfq->folio) {
                $rfq->forceFill([
                    'folio' => sprintf('RFQ-%06d', $rfq->id),
                ])->saveQuietly();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(RfqLine::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RfqAttachment::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->orderByDesc('version');
    }

    public function suggestions(): HasMany
    {
        return $this->hasMany(RfqSuggestion::class);
    }

    public function latestSuggestion(): HasOne
    {
        return $this->hasOne(RfqSuggestion::class)->latestOfMany();
    }
}

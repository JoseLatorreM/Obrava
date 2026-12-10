<?php

namespace App\Models;

use App\Enums\ContactStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailContact extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'email_list_id',
        'email',
        'name',
        'company_name',
        'status',
        'consent_source',
        'consent_at',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContactStatus::class,
            'consent_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function emailList(): BelongsTo
    {
        return $this->belongsTo(EmailList::class);
    }

    public function sends(): HasMany
    {
        return $this->hasMany(EmailSend::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeSubscribed(Builder $query): void
    {
        $query->where('status', ContactStatus::Suscrito);
    }
}

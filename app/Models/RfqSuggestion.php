<?php

namespace App\Models;

use App\Enums\RfqSuggestionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RfqSuggestion extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'rfq_id',
        'company_id',
        'status',
        'summary',
        'clarifying_questions',
        'line_suggestions',
        'draft_response',
        'provider',
        'model',
        'metadata',
        'reviewed_by',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RfqSuggestionStatus::class,
            'clarifying_questions' => 'array',
            'line_suggestions' => 'array',
            'metadata' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function rfq(): BelongsTo
    {
        return $this->belongsTo(Rfq::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<RfqSuggestion>  $query
     * @return Builder<RfqSuggestion>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', RfqSuggestionStatus::Pendiente->value);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteApproval extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'quote_id',
        'company_id',
        'user_id',
        'membership_id',
        'action',
        'client_po_number',
        'reason',
        'revalidation_passed',
        'revalidation_details',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revalidation_passed' => 'boolean',
            'revalidation_details' => 'array',
        ];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogImport extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'supplier_id',
        'user_id',
        'filename',
        'status',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'published_count',
        'updated_count',
        'review_count',
        'preview_rows',
        'summary',
        'imported_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'invalid_rows' => 'integer',
            'published_count' => 'integer',
            'updated_count' => 'integer',
            'review_count' => 'integer',
            'preview_rows' => 'array',
            'summary' => 'array',
            'imported_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

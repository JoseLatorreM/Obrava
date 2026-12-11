<?php

namespace App\Models;

use App\Observers\SupplierImportBatchObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([SupplierImportBatchObserver::class])]
class SupplierImportBatch extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'supplier_id',
        'user_id',
        'filename',
        'status',
        'total_rows',
        'valid_rows',
        'rejected_rows',
        'imported_products',
        'imported_offers',
        'media_count',
        'stats',
        'errors',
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
            'rejected_rows' => 'integer',
            'imported_products' => 'integer',
            'imported_offers' => 'integer',
            'media_count' => 'integer',
            'stats' => 'array',
            'errors' => 'array',
            'imported_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function taxonomyProposals(): HasMany
    {
        return $this->hasMany(TaxonomyProposal::class);
    }
}

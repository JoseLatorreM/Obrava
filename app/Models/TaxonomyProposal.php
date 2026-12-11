<?php

namespace App\Models;

use App\Enums\TaxonomyProposalStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxonomyProposal extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'supplier_import_batch_id',
        'proposed_code',
        'proposed_path',
        'method',
        'confidence',
        'reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'applied_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'confidence' => 'integer',
            'status' => TaxonomyProposalStatus::class,
            'reviewed_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(SupplierImportBatch::class, 'supplier_import_batch_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<TaxonomyProposal>  $query
     * @return Builder<TaxonomyProposal>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', TaxonomyProposalStatus::Pendiente->value);
    }

    /**
     * @param  Builder<TaxonomyProposal>  $query
     * @return Builder<TaxonomyProposal>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', TaxonomyProposalStatus::Aprobada->value);
    }

    public function methodLabel(): string
    {
        return match ($this->method) {
            'matcher' => 'Guía IA',
            'rule' => 'Regla curada',
            'offer' => 'Categoría de oferta',
            'ai' => 'IA (revisión)',
            'manual' => 'Corrección manual',
            default => 'Revisar',
        };
    }

    public function confidenceColor(): string
    {
        return match (true) {
            $this->confidence >= 85 => 'success',
            $this->confidence >= 60 => 'warning',
            default => 'danger',
        };
    }
}

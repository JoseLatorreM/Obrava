<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RfqAttachment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'rfq_id',
        'company_id',
        'original_name',
        'mime_type',
        'size_bytes',
        'sha256_hash',
        'private_path',
        'scan_status',
        'extracted_rows_count',
        'extraction_notes',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'private_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'extracted_rows_count' => 'integer',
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
}

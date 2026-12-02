<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'label',
        'recipient',
        'phone',
        'region',
        'commune',
        'street',
        'number',
        'apartment',
        'notes',
        'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formatted(): string
    {
        $line = trim("{$this->street} {$this->number}");
        if ($this->apartment) {
            $line .= ", {$this->apartment}";
        }

        return "{$line}, {$this->commune}, {$this->region}";
    }
}

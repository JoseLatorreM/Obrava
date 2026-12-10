<?php

namespace App\Models;

use App\Enums\SuppressionReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EmailSuppression extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'reason',
        'source',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => SuppressionReason::class,
        ];
    }

    /**
     * Agrega un correo a la lista de supresión sin duplicar.
     */
    public static function add(string $email, SuppressionReason $reason, ?string $source = null): self
    {
        return self::firstOrCreate(
            ['email' => mb_strtolower(trim($email))],
            ['reason' => $reason, 'source' => $source],
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeForEmail(Builder $query, string $email): void
    {
        $query->where('email', mb_strtolower(trim($email)));
    }
}

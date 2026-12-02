<?php

namespace App\Models;

use App\Enums\CompanyMemberRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'user_id',
        'department_id',
        'invited_email',
        'role',
        'can_view_prices',
        'can_view_invoices',
        'approval_limit',
        'status',
        'invitation_token',
        'invitation_expires_at',
        'accepted_at',
        'revoked_at',
        'invited_by',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'invitation_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => CompanyMemberRole::class,
            'can_view_prices' => 'boolean',
            'can_view_invoices' => 'boolean',
            'approval_limit' => 'integer',
            'invitation_expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'activa' && $this->revoked_at === null;
    }

    public function isInvitationValid(): bool
    {
        return $this->status === 'pendiente'
            && $this->revoked_at === null
            && ($this->invitation_expires_at === null || $this->invitation_expires_at->isFuture());
    }

    public function canApproveAmount(int $amount): bool
    {
        if (! $this->isActive() || ! $this->role->canApproveQuotes()) {
            return false;
        }

        if ($this->approval_limit === null) {
            return true;
        }

        return $amount <= $this->approval_limit;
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
}

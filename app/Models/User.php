<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Notifications\ObravaResetPasswordNotification;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'customer_type',
        'rut',
        'business_name',
        'business_activity',
        'phone',
        'active_company_id',
        'position',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'customer_type' => CustomerType::class,
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff();
    }

    public function isStaff(): bool
    {
        return $this->role instanceof UserRole && $this->role->isStaff();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function activeCompanyRelation(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'active_company_id');
    }

    /**
     * Resolves the server-validated active membership for this user.
     * Never trusts an unverified company_id.
     */
    public function activeMembership(): ?Membership
    {
        $activeMemberships = $this->memberships()
            ->where('status', 'activa')
            ->whereNull('revoked_at')
            ->with(['company', 'department'])
            ->get();

        if ($activeMemberships->isEmpty()) {
            return null;
        }

        if ($this->active_company_id) {
            $match = $activeMemberships->firstWhere('company_id', $this->active_company_id);
            if ($match) {
                return $match;
            }
        }

        $first = $activeMemberships->first();
        $this->forceFill(['active_company_id' => $first->company_id])->saveQuietly();

        return $first;
    }

    public function activeCompany(): ?Company
    {
        return $this->activeMembership()?->company;
    }

    public function canViewPrivatePrices(): bool
    {
        if ($this->isStaff()) {
            return true;
        }

        $membership = $this->activeMembership();

        return $membership !== null
            && $membership->can_view_prices
            && $membership->company !== null
            && $membership->company->isVerifiedActive();
    }

    public function canViewInvoices(): bool
    {
        if ($this->isStaff()) {
            return true;
        }

        $membership = $this->activeMembership();
        $company = $membership?->company;

        return $membership !== null
            && $membership->can_view_invoices
            && $company !== null
            && ! in_array($company->status, [CompanyStatus::Suspendida, CompanyStatus::Rechazada], true);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ObravaResetPasswordNotification((string) $token));
    }
}

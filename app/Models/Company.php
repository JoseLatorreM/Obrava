<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'rut_norm',
        'rut_display',
        'business_name',
        'business_activity',
        'status',
        'contact_name',
        'contact_email',
        'contact_phone',
        'contact_position',
        'billing_address',
        'dispatch_address',
        'region',
        'commune',
        'payment_condition',
        'credit_enabled',
        'credit_cash_approved',
        'credit_tax_file_reviewed',
        'credit_limit',
        'credit_days',
        'assigned_executive_id',
        'terms_accepted_at',
        'verified_at',
        'verified_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CompanyStatus::class,
            'credit_enabled' => 'boolean',
            'credit_cash_approved' => 'boolean',
            'credit_tax_file_reviewed' => 'boolean',
            'credit_limit' => 'integer',
            'credit_days' => 'integer',
            'terms_accepted_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function isVerifiedActive(): bool
    {
        return $this->status === CompanyStatus::Activa;
    }

    public function hasApprovedCredit(int $amount = 0): bool
    {
        if (! $this->isVerifiedActive()) {
            return false;
        }

        if (! $this->credit_enabled || ! $this->credit_cash_approved || ! $this->credit_tax_file_reviewed) {
            return false;
        }

        if ($this->credit_limit <= 0) {
            return false;
        }

        return $amount <= $this->credit_limit;
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function rfqs(): HasMany
    {
        return $this->hasMany(Rfq::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function invoiceRefs(): HasMany
    {
        return $this->hasMany(InvoiceRef::class);
    }

    public function assignedExecutive(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_executive_id');
    }

    public function supplier(): HasOne
    {
        return $this->hasOne(Supplier::class);
    }

    public function catalogImports(): HasMany
    {
        return $this->hasMany(CatalogImport::class);
    }

    /**
     * Ensures every registered Company has a linked Supplier profile so it can both buy and sell.
     * Verified active companies are authorized for automatic publication on valid rows.
     */
    public function ensureSupplierProfile(): Supplier
    {
        $isActive = $this->isVerifiedActive();

        $supplier = Supplier::updateOrCreate(
            ['company_id' => $this->id],
            [
                'code' => sprintf('EMP-%06d', $this->id),
                'name' => $this->business_name,
                'rut_norm' => $this->rut_norm,
                'commercial_status' => $isActive ? 'autorizado' : 'en_evaluacion',
                'technical_status' => 'portal_empresa',
                'connector_driver' => 'company_upload',
                'ttl_minutes' => 43200,
                'is_authorized_for_publication' => $isActive,
                'is_active' => $this->status !== CompanyStatus::Suspendida && $this->status !== CompanyStatus::Rechazada,
            ]
        );

        return $supplier;
    }
}

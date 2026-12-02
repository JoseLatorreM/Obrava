<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const GATEWAY_WEBPAY = 'webpay_plus';

    public const GATEWAY_BANK_TRANSFER = 'bank_transfer';

    public const STATUS_INITIATED = 'initiated';

    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_ABORTED = 'aborted';

    public const STATUS_TIMEOUT = 'timeout';

    public const STATUS_REFUNDED = 'refunded';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'gateway',
        'status',
        'amount',
        'token',
        'buy_order',
        'authorization_code',
        'payer_name',
        'payer_rut',
        'transfer_date',
        'transfer_reference',
        'receipt_path',
        'receipt_original_name',
        'receipt_mime',
        'receipt_size_bytes',
        'receipt_sha256',
        'verified_at',
        'verified_by',
        'rejection_reason',
        'response',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'receipt_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'receipt_size_bytes' => 'integer',
            'transfer_date' => 'date',
            'verified_at' => 'datetime',
            'response' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isPendingVerification(): bool
    {
        return $this->status === self::STATUS_PENDING_VERIFICATION;
    }
}

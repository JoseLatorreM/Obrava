<?php

namespace App\Models;

use App\Enums\BravoQuoteChannel;
use App\Enums\BravoQuoteStatus;
use App\Services\PublicQuote\Data\PublicQuoteDraft;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BravoQuote extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'token',
        'folio',
        'contact_name',
        'contact_email',
        'contact_phone',
        'company',
        'channel',
        'status',
        'payload',
        'net_subtotal',
        'tax',
        'total',
        'consent_at',
        'sent_at',
        'viewed_at',
        'responded_at',
        'follow_up_count',
        'next_follow_up_at',
        'follow_up_opt_out_at',
        'closed_at',
        'expires_at',
        'last_error',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => BravoQuoteChannel::class,
            'status' => BravoQuoteStatus::class,
            'payload' => 'array',
            'consent_at' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
            'viewed_at' => 'immutable_datetime',
            'responded_at' => 'immutable_datetime',
            'next_follow_up_at' => 'immutable_datetime',
            'follow_up_opt_out_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BravoQuote $quote): void {
            if (! $quote->folio && $quote->token) {
                $quote->folio = 'PRE-'.mb_strtoupper(mb_substr($quote->token, 0, 6));
            }
        });
    }

    public function draft(): PublicQuoteDraft
    {
        return PublicQuoteDraft::fromArray((array) $this->payload);
    }

    /**
     * @return array{name: string, email: ?string, phone: ?string, company: ?string}
     */
    public function contactArray(): array
    {
        return [
            'name' => (string) $this->contact_name,
            'email' => $this->contact_email,
            'phone' => $this->contact_phone,
            'company' => $this->company,
        ];
    }

    public function quoteUrl(): string
    {
        return route('cotizacion.publica.show', $this->token);
    }

    public function pdfUrl(): string
    {
        return route('cotizacion.publica.pdf', $this->token);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [BravoQuoteStatus::Enviada, BravoQuoteStatus::Pendiente], true);
    }

    /**
     * Una cotización fallida se puede reintentar sin volver a crearla.
     */
    public function isResendable(): bool
    {
        return $this->isOpen() || $this->status === BravoQuoteStatus::Fallida;
    }

    public function markResponded(): void
    {
        if (! $this->isOpen()) {
            return;
        }

        $this->update([
            'status' => BravoQuoteStatus::Respondida,
            'responded_at' => now(),
            'next_follow_up_at' => null,
        ]);
    }

    public function scopeDueForFollowUp(Builder $query): Builder
    {
        return $query
            ->where('status', BravoQuoteStatus::Enviada->value)
            ->whereNull('responded_at')
            ->whereNull('follow_up_opt_out_at')
            ->whereNotNull('sent_at')
            ->whereNotNull('next_follow_up_at')
            ->where('next_follow_up_at', '<=', now());
    }
}

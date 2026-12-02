<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiiCaf extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'environment',
        'dte_type',
        'rut_emisor',
        'folio_desde',
        'folio_hasta',
        'next_folio',
        'authorized_date',
        'expires_date',
        'xml_encrypted',
        'is_active',
        'uploaded_by',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'xml_encrypted',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dte_type' => 'integer',
            'folio_desde' => 'integer',
            'folio_hasta' => 'integer',
            'next_folio' => 'integer',
            'authorized_date' => 'date',
            'expires_date' => 'date',
            'xml_encrypted' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function remainingFolios(): int
    {
        if (! $this->is_active || $this->next_folio > $this->folio_hasta) {
            return 0;
        }

        return ($this->folio_hasta - $this->next_folio) + 1;
    }

    public function isUsable(): bool
    {
        if (! $this->is_active || $this->remainingFolios() <= 0) {
            return false;
        }

        if ($this->expires_date !== null && $this->expires_date->endOfDay()->isPast()) {
            return false;
        }

        return true;
    }

    public function dteTypeLabel(): string
    {
        return match ($this->dte_type) {
            33 => '33 · Factura Electrónica',
            34 => '34 · Factura No Afecta o Exenta',
            39 => '39 · Boleta Electrónica',
            41 => '41 · Boleta Exenta Electrónica',
            52 => '52 · Guía de Despacho Electrónica',
            56 => '56 · Nota de Débito Electrónica',
            61 => '61 · Nota de Crédito Electrónica',
            default => "DTE {$this->dte_type}",
        };
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

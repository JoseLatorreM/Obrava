<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceRef extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'company_id',
        'environment',
        'caf_id',
        'dte_type',
        'folio',
        'rut_emisor',
        'rut_receptor',
        'razon_social_receptor',
        'giro_receptor',
        'direccion_receptor',
        'comuna_receptor',
        'net_amount',
        'exempt_amount',
        'tax_amount',
        'total_amount',
        'status',
        'sii_track_id',
        'sii_status',
        'sii_glosa',
        'issued_date',
        'sent_to_sii_at',
        'sii_checked_at',
        'issued_by',
        'private_pdf_path',
        'private_cedible_pdf_path',
        'private_xml_path',
        'private_envelope_xml_path',
        'ted_xml',
        'referenced_invoice_id',
        'reference_code',
        'reference_reason',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'private_pdf_path',
        'private_cedible_pdf_path',
        'private_xml_path',
        'private_envelope_xml_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dte_type' => 'integer',
            'net_amount' => 'integer',
            'exempt_amount' => 'integer',
            'tax_amount' => 'integer',
            'total_amount' => 'integer',
            'reference_code' => 'integer',
            'issued_date' => 'date',
            'sent_to_sii_at' => 'datetime',
            'sii_checked_at' => 'datetime',
        ];
    }

    public function dteTypeName(): string
    {
        return match ((int) $this->dte_type) {
            33 => 'Factura Electrónica',
            34 => 'Factura Exenta Electrónica',
            39 => 'Boleta Electrónica',
            41 => 'Boleta Exenta Electrónica',
            52 => 'Guía de Despacho Electrónica',
            56 => 'Nota de Débito Electrónica',
            61 => 'Nota de Crédito Electrónica',
            default => "DTE {$this->dte_type}",
        };
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function caf(): BelongsTo
    {
        return $this->belongsTo(SiiCaf::class, 'caf_id');
    }

    public function referencedInvoice(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referenced_invoice_id');
    }
}

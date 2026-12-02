<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiiEmitter extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'environment',
        'rut_emisor',
        'razon_social',
        'giro',
        'acteco',
        'direccion_origen',
        'comuna_origen',
        'ciudad_origen',
        'resolucion_fecha',
        'resolucion_numero',
        'cert_private_path',
        'cert_password_encrypted',
        'cert_rut_titular',
        'cert_subject_name',
        'cert_expires_at',
        'auto_issue_on_payment',
        'auto_send_to_sii',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'cert_private_path',
        'cert_password_encrypted',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'acteco' => 'integer',
            'resolucion_fecha' => 'date',
            'resolucion_numero' => 'integer',
            'cert_password_encrypted' => 'encrypted',
            'cert_expires_at' => 'date',
            'auto_issue_on_payment' => 'boolean',
            'auto_send_to_sii' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function hasValidCertificate(): bool
    {
        if (! $this->cert_private_path || ! $this->cert_password_encrypted) {
            return false;
        }

        return $this->cert_expires_at === null || ! $this->cert_expires_at->endOfDay()->isPast();
    }
}

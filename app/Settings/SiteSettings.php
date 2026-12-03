<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class SiteSettings extends Settings
{
    public string $company_name;

    public string $contact_email;

    public string $sales_email;

    public string $contact_phone;

    public string $whatsapp_number;

    public string $address;

    public string $business_hours;

    public int $tax_rate;

    public string $delivery_notice;

    // Políticas comerciales configurables P0 (§13.3 — nunca fijas en código)
    public bool $public_prices_enabled;

    public bool $direct_checkout_enabled;

    public int $min_order_amount;

    public string $threshold_calculation_base;

    public bool $thresholds_base_approved;

    /**
     * @deprecated Rev. 1.1: no existe umbral global de despacho gratuito.
     * La condición se resuelve por zona en shipping_zones y TEC02.
     */
    public int $free_shipping_threshold;

    /** @deprecated Rev. 1.1: usar ShippingPolicyService. */
    public string $free_shipping_operator;

    public string $launch_region;

    public string $credit_default;

    public bool $credit_requires_cash_approval;

    public bool $credit_requires_tax_file_review;

    public float $default_target_margin_percent;

    public int $min_contribution_amount;

    public float $min_contribution_percent;

    public bool $ai_assistant_enabled;

    // Datos de cobro por transferencia bancaria (configurables, nunca fijos en código)
    public bool $bank_transfer_enabled;

    public string $bank_name;

    public string $bank_account_type;

    public string $bank_account_number;

    public string $bank_account_holder;

    public string $bank_account_rut;

    public string $bank_transfer_email;

    public string $bank_transfer_instructions;

    public string $shipping_policy_revision;

    public int $policy_version;

    public static function group(): string
    {
        return 'site';
    }
}

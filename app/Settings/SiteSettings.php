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

    public int $free_shipping_threshold;

    public string $free_shipping_operator;

    public string $launch_region;

    public string $credit_default;

    public bool $credit_requires_cash_approval;

    public bool $credit_requires_tax_file_review;

    public float $default_target_margin_percent;

    public int $min_contribution_amount;

    public float $min_contribution_percent;

    public bool $ai_assistant_enabled;

    public int $policy_version;

    public static function group(): string
    {
        return 'site';
    }
}

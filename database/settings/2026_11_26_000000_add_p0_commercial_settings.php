<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.public_prices_enabled', false);
        $this->migrator->add('site.direct_checkout_enabled', false);
        $this->migrator->add('site.min_order_amount', 50000);
        $this->migrator->add('site.threshold_calculation_base', 'net');
        $this->migrator->add('site.thresholds_base_approved', false);
        $this->migrator->add('site.free_shipping_threshold', 99999);
        $this->migrator->add('site.free_shipping_operator', '>');
        $this->migrator->add('site.launch_region', 'RM');
        $this->migrator->add('site.credit_default', 'disabled');
        $this->migrator->add('site.credit_requires_cash_approval', true);
        $this->migrator->add('site.credit_requires_tax_file_review', true);
        $this->migrator->add('site.default_target_margin_percent', 20.0);
        $this->migrator->add('site.min_contribution_amount', 5000);
        $this->migrator->add('site.min_contribution_percent', 8.0);
        $this->migrator->add('site.ai_assistant_enabled', false);
        $this->migrator->add('site.policy_version', 1);
    }
};

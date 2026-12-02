<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.shipping_policy_revision', '1.2');
        $this->migrator->update('site.min_contribution_amount', fn ($current): int => 10000);
    }
};

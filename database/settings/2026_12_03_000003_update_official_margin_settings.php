<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Respaldo determinista alineado con TEC02 Rev. 1.2.
        $this->migrator->update('site.default_target_margin_percent', fn (): float => 30.0);
        $this->migrator->update('site.min_contribution_percent', fn (): float => 8.0);
        $this->migrator->update('site.policy_version', fn (): int => 3);
    }
};

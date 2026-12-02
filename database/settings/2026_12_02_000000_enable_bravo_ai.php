<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('site.ai_assistant_enabled')) {
            $this->migrator->add('site.ai_assistant_enabled', true);

            return;
        }

        $this->migrator->update('site.ai_assistant_enabled', fn (mixed $current): bool => true);
    }

    public function down(): void
    {
        if (! $this->migrator->exists('site.ai_assistant_enabled')) {
            return;
        }

        $this->migrator->update('site.ai_assistant_enabled', fn (mixed $current): bool => false);
    }
};

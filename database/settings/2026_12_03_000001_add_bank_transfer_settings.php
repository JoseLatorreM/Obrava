<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.bank_transfer_enabled', true);
        $this->migrator->add('site.bank_name', '');
        $this->migrator->add('site.bank_account_type', 'Cuenta corriente');
        $this->migrator->add('site.bank_account_number', '');
        $this->migrator->add('site.bank_account_holder', '');
        $this->migrator->add('site.bank_account_rut', '');
        $this->migrator->add('site.bank_transfer_email', '');
        $this->migrator->add(
            'site.bank_transfer_instructions',
            'Transfiere el monto exacto indicando el número de orden en el asunto. Luego adjunta el comprobante en el portal.'
        );
    }
};

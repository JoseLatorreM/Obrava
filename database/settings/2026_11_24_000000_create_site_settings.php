<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.company_name', 'OBRAVA.CL');
        $this->migrator->add('site.contact_email', 'contacto@obrava.cl');
        $this->migrator->add('site.sales_email', 'ventas@obrava.cl');
        $this->migrator->add('site.contact_phone', '+56 2 2000 0000');
        $this->migrator->add('site.whatsapp_number', '+56 9 0000 0000');
        $this->migrator->add('site.address', 'Santiago, Chile');
        $this->migrator->add('site.business_hours', 'Lunes a viernes, 08:30 a 18:00 hrs');
        $this->migrator->add('site.tax_rate', 19);
        $this->migrator->add('site.delivery_notice', 'Disponibilidad, plazos de despacho y condiciones sujetos a confirmación comercial.');
    }
};

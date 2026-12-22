<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->updateSetting('contact_email', 'ventas@obrava.cl');
        $this->updateSetting('contact_phone', '+56 9 7401 6757');
        $this->updateSetting('whatsapp_number', '+56 9 7401 6757');

        $page = DB::table('pages')->where('slug', 'conocenos')->first();

        if (! $page) {
            return;
        }

        DB::table('pages')->where('id', $page->id)->update([
            'title' => 'Conócenos — OBRAVA.CL',
            'meta_description' => 'OBRAVA.CL es abastecimiento industrial B2B para empresas. Tu operación no se detiene. Nosotros tampoco.',
            'content' => str_replace(
                'Tu aliado de abastecimiento.',
                'Tu operación no se detiene. Nosotros tampoco.',
                (string) $page->content,
            ),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Migración de unificación de marca y contacto: no reversible.
    }

    private function updateSetting(string $name, string $value): void
    {
        DB::table('settings')
            ->where('group', 'site')
            ->where('name', $name)
            ->update([
                'payload' => json_encode($value, JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
    }
};

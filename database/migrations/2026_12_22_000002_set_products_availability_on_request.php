<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Sin stock en vivo, la vitrina pública no promete disponibilidad.
        DB::table('products')
            ->where('availability', '!=', 'on_request')
            ->update(['availability' => 'on_request']);
    }

    public function down(): void
    {
        // Migración de política comercial: no reversible.
    }
};

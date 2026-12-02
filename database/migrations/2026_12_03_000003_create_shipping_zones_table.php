<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->index();
            $table->string('name', 120);
            $table->string('region', 60)->nullable();
            $table->json('communes')->nullable();
            $table->unsignedInteger('threshold_net')->nullable();
            $table->unsignedInteger('tariff_net')->nullable();
            $table->unsignedInteger('cost_net')->nullable();
            $table->boolean('requires_quote')->default(false);
            $table->boolean('is_covered')->default(true);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('shipping_zones')->insert([
            [
                'code' => 'rm_standard',
                'name' => 'RM estándar',
                'region' => 'RM',
                'communes' => json_encode([]),
                'threshold_net' => 99990,
                'tariff_net' => null,
                'cost_net' => null,
                'requires_quote' => false,
                'is_covered' => true,
                'is_active' => true,
                'notes' => 'Comunas de RM que no estén listadas en una zona extendida. Tarifa y costo deben configurarse antes de cotizar.',
                'sort_order' => 10,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'rm_extended',
                'name' => 'RM extendida',
                'region' => 'RM',
                'communes' => json_encode([]),
                'threshold_net' => 149990,
                'tariff_net' => null,
                'cost_net' => null,
                'requires_quote' => false,
                'is_covered' => true,
                'is_active' => true,
                'notes' => 'Agregar comunas como Tiltil. Tiltil es referencia de zona extendida, no confirmación de servicio.',
                'sort_order' => 20,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'rest',
                'name' => 'Resto / servicio especial',
                'region' => null,
                'communes' => json_encode([]),
                'threshold_net' => null,
                'tariff_net' => null,
                'cost_net' => null,
                'requires_quote' => true,
                'is_covered' => true,
                'is_active' => true,
                'notes' => 'Fuera de RM y servicios especiales: cotización manual y tarifa según evaluación logística.',
                'sort_order' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_zones');
    }
};

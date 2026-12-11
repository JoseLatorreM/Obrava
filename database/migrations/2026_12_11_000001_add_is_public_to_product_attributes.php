<?php

use App\Support\ProductAttributeVisibility;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Separa las especificaciones públicas de los datos internos de
     * abastecimiento que hoy comparten la tabla `product_attributes`.
     */
    public function up(): void
    {
        Schema::table('product_attributes', function (Blueprint $table): void {
            $table->boolean('is_public')->default(true)->after('value')->index();
        });

        DB::table('product_attributes')
            ->select(['id', 'name', 'value'])
            ->orderBy('id')
            ->chunkById(500, function ($attributes): void {
                $hiddenIds = [];

                foreach ($attributes as $attribute) {
                    if (! ProductAttributeVisibility::isPublic((string) $attribute->name, (string) $attribute->value)) {
                        $hiddenIds[] = $attribute->id;
                    }
                }

                if ($hiddenIds !== []) {
                    DB::table('product_attributes')
                        ->whereIn('id', $hiddenIds)
                        ->update(['is_public' => false]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('product_attributes', function (Blueprint $table): void {
            $table->dropIndex(['is_public']);
            $table->dropColumn('is_public');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $exists = DB::select("SHOW INDEX FROM products WHERE Key_name = 'products_catalog_listing_idx'");

            if ($exists !== []) {
                return;
            }

            // MySQL 8 permite índices descendentes; así el listado por
            // is_featured DESC, name ASC evita el filesort.
            DB::statement('CREATE INDEX products_catalog_listing_idx ON products (is_active, is_featured DESC, name)');

            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['is_active', 'is_featured', 'name'], 'products_catalog_listing_idx');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_catalog_listing_idx');
        });
    }
};

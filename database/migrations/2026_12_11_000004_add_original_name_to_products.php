<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Guarda el título original para poder auditar o revertir la normalización.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('original_name')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('original_name');
        });
    }
};

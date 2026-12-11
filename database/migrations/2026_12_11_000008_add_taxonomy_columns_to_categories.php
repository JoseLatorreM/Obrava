<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->string('taxonomy_code', 20)->nullable()->unique()->after('id');
            $table->unsignedTinyInteger('taxonomy_level')->nullable()->after('parent_id');
            $table->string('taxonomy_type', 20)->nullable()->after('taxonomy_level');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropUnique(['taxonomy_code']);
            $table->dropColumn(['taxonomy_code', 'taxonomy_level', 'taxonomy_type']);
        });
    }
};

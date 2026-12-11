<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('availability', 20)->default('on_request')->after('stock')->index();
            $table->unsignedSmallInteger('lead_time_days')->nullable()->after('availability');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['availability']);
            $table->dropColumn(['availability', 'lead_time_days']);
        });
    }
};

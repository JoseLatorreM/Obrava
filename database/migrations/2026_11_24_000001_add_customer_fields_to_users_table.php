<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('cliente')->after('password')->index();
            $table->string('customer_type', 20)->default('persona')->after('role');
            $table->string('rut', 12)->nullable()->after('customer_type');
            $table->string('business_name')->nullable()->after('rut');
            $table->string('business_activity')->nullable()->after('business_name');
            $table->string('phone', 30)->nullable()->after('business_activity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'customer_type', 'rut', 'business_name', 'business_activity', 'phone']);
        });
    }
};

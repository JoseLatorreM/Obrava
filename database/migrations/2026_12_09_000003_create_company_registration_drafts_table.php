<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_registration_drafts', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('phone', 20)->index();
            $table->string('chat_id', 80);
            $table->string('status', 20)->default('pending')->index();
            $table->string('rut_norm', 20)->nullable()->index();
            $table->string('rut_display', 20)->nullable();
            $table->string('business_name', 255)->nullable();
            $table->string('business_activity', 255)->nullable();
            $table->string('contact_name', 255)->nullable();
            $table->string('contact_position', 120)->nullable();
            $table->string('contact_email', 255)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('region', 60)->nullable();
            $table->string('commune', 120)->nullable();
            $table->string('billing_address', 500)->nullable();
            $table->string('dispatch_address', 500)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_registration_drafts');
    }
};

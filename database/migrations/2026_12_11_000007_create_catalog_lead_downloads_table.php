<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_lead_downloads', function (Blueprint $table): void {
            $table->id();
            $table->string('catalog_key', 60);
            $table->string('name', 160);
            $table->string('email', 254);
            $table->string('company', 160)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('source', 80)->default('catalogos');
            $table->timestamps();

            $table->index('catalog_key');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_lead_downloads');
    }
};

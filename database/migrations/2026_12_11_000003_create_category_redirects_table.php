<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Redirecciones 301 de categorías antiguas hacia la taxonomía nueva.
     */
    public function up(): void
    {
        Schema::create('category_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('from_slug')->unique();
            $table->string('to_slug');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_redirects');
    }
};

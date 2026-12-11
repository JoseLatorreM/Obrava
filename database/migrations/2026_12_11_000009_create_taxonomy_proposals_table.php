<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxonomy_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_import_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('proposed_code', 20)->nullable()->index();
            $table->string('proposed_path')->nullable();
            $table->string('method', 20)->default('review');
            $table->unsignedTinyInteger('confidence')->default(0);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->unique('product_id');
            $table->index(['status', 'confidence']);
            $table->index('method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taxonomy_proposals');
    }
};

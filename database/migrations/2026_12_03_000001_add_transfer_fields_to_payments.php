<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('payer_name', 150)->nullable()->after('authorization_code');
            $table->string('payer_rut', 12)->nullable()->after('payer_name');
            $table->date('transfer_date')->nullable()->after('payer_rut');
            $table->string('transfer_reference', 100)->nullable()->after('transfer_date');
            $table->string('receipt_path')->nullable()->after('transfer_reference');
            $table->string('receipt_original_name')->nullable()->after('receipt_path');
            $table->string('receipt_mime', 100)->nullable()->after('receipt_original_name');
            $table->unsignedInteger('receipt_size_bytes')->nullable()->after('receipt_mime');
            $table->string('receipt_sha256', 64)->nullable()->after('receipt_size_bytes');
            $table->timestamp('verified_at')->nullable()->after('receipt_sha256');
            $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable()->after('verified_by');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'payer_name',
                'payer_rut',
                'transfer_date',
                'transfer_reference',
                'receipt_path',
                'receipt_original_name',
                'receipt_mime',
                'receipt_size_bytes',
                'receipt_sha256',
                'verified_at',
                'rejection_reason',
            ]);
        });
    }
};

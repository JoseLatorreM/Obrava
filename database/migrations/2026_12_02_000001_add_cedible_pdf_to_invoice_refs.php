<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_refs', function (Blueprint $table): void {
            $table->string('private_cedible_pdf_path')->nullable()->after('private_pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_refs', function (Blueprint $table): void {
            $table->dropColumn('private_cedible_pdf_path');
        });
    }
};

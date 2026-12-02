<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table): void {
            $table->boolean('can_view_invoices')->default(false)->after('can_view_prices');
        });

        DB::table('memberships')
            ->whereIn('role', ['administrador_empresa', 'finanzas'])
            ->update(['can_view_invoices' => true]);
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table): void {
            $table->dropColumn('can_view_invoices');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_offers', function (Blueprint $table): void {
            $table->unsignedInteger('list_cost')->nullable()->after('net_cost');
            $table->decimal('discount_percent', 5, 2)->default(0)->after('list_cost');
            $table->string('discount_condition', 30)->nullable()->after('discount_percent');
            $table->string('cost_source', 50)->nullable()->after('discount_condition');
            $table->date('cost_valid_from')->nullable()->after('cost_source');
            $table->date('cost_valid_until')->nullable()->after('cost_valid_from');
            $table->string('cost_notes', 255)->nullable()->after('cost_valid_until');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_offers', function (Blueprint $table): void {
            $table->dropColumn([
                'list_cost',
                'discount_percent',
                'discount_condition',
                'cost_source',
                'cost_valid_from',
                'cost_valid_until',
                'cost_notes',
            ]);
        });
    }
};

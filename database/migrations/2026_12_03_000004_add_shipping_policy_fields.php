<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->string('delivery_commune', 120)->nullable()->after('delivery_region');
            $table->foreignId('shipping_zone_id')->nullable()->after('shipping_cost')->constrained('shipping_zones')->nullOnDelete();
            $table->string('shipping_zone_name', 120)->nullable()->after('shipping_zone_id');
            $table->string('shipping_status', 30)->default('pendiente_despacho')->after('shipping_zone_name');
            $table->unsignedInteger('shipping_tariff_net')->default(0)->after('shipping_status');
            $table->unsignedInteger('shipping_benefit_net')->default(0)->after('shipping_tariff_net');
            $table->unsignedInteger('shipping_cost_net')->default(0)->after('shipping_benefit_net');
            $table->foreignId('shipping_approved_by')->nullable()->after('shipping_cost_net')->constrained('users')->nullOnDelete();
            $table->timestamp('shipping_approved_at')->nullable()->after('shipping_approved_by');
            $table->text('shipping_approval_notes')->nullable()->after('shipping_approved_at');
            $table->json('shipping_snapshot')->nullable()->after('shipping_approval_notes');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_region', 40)->nullable()->after('delivery_method');
            $table->string('delivery_commune', 120)->nullable()->after('delivery_region');
            $table->foreignId('shipping_zone_id')->nullable()->after('shipping_cost')->constrained('shipping_zones')->nullOnDelete();
            $table->string('shipping_zone_name', 120)->nullable()->after('shipping_zone_id');
            $table->string('shipping_status', 30)->default('pendiente_despacho')->after('shipping_zone_name');
            $table->unsignedInteger('shipping_tariff_net')->default(0)->after('shipping_status');
            $table->unsignedInteger('shipping_benefit_net')->default(0)->after('shipping_tariff_net');
            $table->unsignedInteger('shipping_cost_net')->default(0)->after('shipping_benefit_net');
            $table->foreignId('shipping_approved_by')->nullable()->after('shipping_cost_net')->constrained('users')->nullOnDelete();
            $table->timestamp('shipping_approved_at')->nullable()->after('shipping_approved_by');
            $table->text('shipping_approval_notes')->nullable()->after('shipping_approved_at');
            $table->json('shipping_snapshot')->nullable()->after('shipping_approval_notes');
        });

        $this->backfillLegacyDocuments();
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipping_zone_id');
            $table->dropConstrainedForeignId('shipping_approved_by');
            $table->dropColumn([
                'delivery_commune',
                'shipping_zone_name',
                'shipping_status',
                'shipping_tariff_net',
                'shipping_benefit_net',
                'shipping_cost_net',
                'shipping_approved_at',
                'shipping_approval_notes',
                'shipping_snapshot',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shipping_zone_id');
            $table->dropConstrainedForeignId('shipping_approved_by');
            $table->dropColumn([
                'delivery_region',
                'delivery_commune',
                'shipping_zone_name',
                'shipping_status',
                'shipping_tariff_net',
                'shipping_benefit_net',
                'shipping_cost_net',
                'shipping_approved_at',
                'shipping_approval_notes',
                'shipping_snapshot',
            ]);
        });
    }

    /**
     * Las cotizaciones y órdenes anteriores mantienen sus condiciones (Rev 1.1):
     * se marcan como cotizadas y no se les aplica el nuevo bloqueo de $10.000.
     */
    private function backfillLegacyDocuments(): void
    {
        DB::table('quotes')->orderBy('id')->chunkById(200, function ($quotes): void {
            foreach ($quotes as $quote) {
                DB::table('quotes')->where('id', $quote->id)->update([
                    'delivery_commune' => null,
                    'shipping_zone_name' => 'Legacy Rev 1.1',
                    'shipping_status' => $quote->delivery_method === 'retiro' ? 'no_aplica' : 'cotizado',
                    'shipping_tariff_net' => (int) ($quote->shipping_cost ?? 0),
                    'shipping_benefit_net' => 0,
                    'shipping_cost_net' => 0,
                    'shipping_snapshot' => json_encode([
                        'legacy' => true,
                        'policy_revision' => '1.1',
                        'free_shipping_applied' => (bool) ($quote->free_shipping_applied ?? false),
                        'migrated_at' => now()->toIso8601String(),
                    ]),
                ]);
            }
        });

        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders): void {
            foreach ($orders as $order) {
                DB::table('orders')->where('id', $order->id)->update([
                    'shipping_zone_name' => 'Legacy Rev 1.1',
                    'shipping_status' => $order->delivery_method === 'retiro' ? 'no_aplica' : 'cotizado',
                    'shipping_tariff_net' => (int) ($order->shipping_cost ?? 0),
                    'shipping_benefit_net' => 0,
                    'shipping_cost_net' => 0,
                    'shipping_snapshot' => json_encode([
                        'legacy' => true,
                        'policy_revision' => '1.1',
                        'migrated_at' => now()->toIso8601String(),
                    ]),
                ]);
            }
        });
    }
};

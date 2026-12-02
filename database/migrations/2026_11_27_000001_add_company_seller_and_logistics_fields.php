<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table): void {
            $table->foreignId('company_id')
                ->nullable()
                ->after('id')
                ->unique()
                ->constrained('companies')
                ->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('weight_kg', 10, 3)->nullable()->after('norm_standard');
            $table->decimal('length_cm', 10, 2)->nullable()->after('weight_kg');
            $table->decimal('width_cm', 10, 2)->nullable()->after('length_cm');
            $table->decimal('height_cm', 10, 2)->nullable()->after('width_cm');
            $table->decimal('volumetric_weight_kg', 10, 3)->nullable()->after('height_cm');
            $table->boolean('is_fragile')->default(false)->after('volumetric_weight_kg');
            $table->boolean('is_hazardous')->default(false)->after('is_fragile');
            $table->boolean('is_stackable')->default(true)->after('is_hazardous');
            $table->boolean('requires_pallet_or_crane')->default(false)->after('is_stackable');
            $table->string('origin_region', 60)->nullable()->after('requires_pallet_or_crane');
            $table->string('origin_commune', 120)->nullable()->after('origin_region');
        });

        Schema::table('supplier_offers', function (Blueprint $table): void {
            $table->string('category_name', 120)->nullable()->after('brand_name');
            $table->unsignedInteger('pack_factor')->default(1)->after('unit');
            $table->string('norm_standard', 120)->nullable()->after('pack_factor');
            $table->string('short_description', 500)->nullable()->after('norm_standard');
            $table->decimal('weight_kg', 10, 3)->nullable()->after('pickup_cost_net');
            $table->decimal('length_cm', 10, 2)->nullable()->after('weight_kg');
            $table->decimal('width_cm', 10, 2)->nullable()->after('length_cm');
            $table->decimal('height_cm', 10, 2)->nullable()->after('width_cm');
            $table->decimal('volumetric_weight_kg', 10, 3)->nullable()->after('height_cm');
            $table->boolean('is_fragile')->default(false)->after('volumetric_weight_kg');
            $table->boolean('is_hazardous')->default(false)->after('is_fragile');
            $table->boolean('is_stackable')->default(true)->after('is_hazardous');
            $table->boolean('requires_pallet_or_crane')->default(false)->after('is_stackable');
            $table->string('origin_region', 60)->nullable()->after('requires_pallet_or_crane');
            $table->string('origin_commune', 120)->nullable()->after('origin_region');
            $table->string('origin_address', 500)->nullable()->after('origin_commune');
        });

        Schema::create('catalog_imports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('filename');
            $table->string('status', 30)->default('preview')->index();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('invalid_rows')->default(0);
            $table->unsignedInteger('published_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->json('preview_rows')->nullable();
            $table->json('summary')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_imports');

        Schema::table('supplier_offers', function (Blueprint $table): void {
            $table->dropColumn([
                'category_name',
                'pack_factor',
                'norm_standard',
                'short_description',
                'weight_kg',
                'length_cm',
                'width_cm',
                'height_cm',
                'volumetric_weight_kg',
                'is_fragile',
                'is_hazardous',
                'is_stackable',
                'requires_pallet_or_crane',
                'origin_region',
                'origin_commune',
                'origin_address',
            ]);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn([
                'weight_kg',
                'length_cm',
                'width_cm',
                'height_cm',
                'volumetric_weight_kg',
                'is_fragile',
                'is_hazardous',
                'is_stackable',
                'requires_pallet_or_crane',
                'origin_region',
                'origin_commune',
            ]);
        });

        Schema::table('suppliers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('company_id');
        });
    }
};

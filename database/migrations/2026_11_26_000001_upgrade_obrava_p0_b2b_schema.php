<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('rut_norm', 12)->unique();
            $table->string('rut_display', 15);
            $table->string('business_name');
            $table->string('business_activity')->nullable();
            $table->string('status', 30)->default('pendiente_verificacion')->index();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('contact_position', 120)->nullable();
            $table->string('billing_address', 500)->nullable();
            $table->string('dispatch_address', 500)->nullable();
            $table->string('region', 60)->default('RM');
            $table->string('commune', 120)->nullable();
            $table->string('payment_condition', 60)->default('contado');
            $table->boolean('credit_enabled')->default(false);
            $table->boolean('credit_cash_approved')->default(false);
            $table->boolean('credit_tax_file_reviewed')->default(false);
            $table->unsignedBigInteger('credit_limit')->default(0);
            $table->unsignedInteger('credit_days')->default(0);
            $table->foreignId('assigned_executive_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('code', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'name']);
        });

        Schema::create('memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invited_email')->index();
            $table->string('role', 30)->default('solicitante');
            $table->boolean('can_view_prices')->default(true);
            $table->unsignedBigInteger('approval_limit')->nullable();
            $table->string('status', 20)->default('pendiente')->index();
            $table->string('invitation_token', 64)->nullable()->unique();
            $table->timestamp('invitation_expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'user_id', 'status']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('active_company_id')->nullable()->after('phone')->constrained('companies')->nullOnDelete();
            $table->string('position', 120)->nullable()->after('active_company_id');
        });

        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('rut_norm', 12)->nullable();
            $table->string('commercial_status', 30)->default('prospecto')->index();
            $table->string('technical_status', 30)->default('sin_conexion')->index();
            $table->string('connector_driver', 30)->default('mock');
            $table->string('base_url')->nullable();
            $table->string('auth_type', 20)->default('none');
            $table->text('credentials')->nullable();
            $table->json('settings')->nullable();
            $table->unsignedInteger('ttl_minutes')->default(1440);
            $table->unsignedInteger('stock_buffer')->default(0);
            $table->unsignedInteger('pickup_cost_net')->default(0);
            $table->boolean('is_authorized_for_publication')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->string('obrava_sku', 40)->nullable()->unique()->after('id');
            $table->string('mpn', 100)->nullable()->index()->after('sku');
            $table->string('gtin', 50)->nullable()->index()->after('mpn');
            $table->unsignedInteger('pack_factor')->default(1)->after('unit');
            $table->string('norm_standard', 120)->nullable()->after('pack_factor');
            $table->boolean('has_authorized_image')->default(false)->after('is_featured');
        });

        Schema::create('supplier_offers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_sku', 120);
            $table->string('location', 80)->default('general');
            $table->string('external_name');
            $table->string('brand_name', 120)->nullable();
            $table->string('mpn', 100)->nullable();
            $table->string('gtin', 50)->nullable();
            $table->string('unit', 30)->default('unidad');
            $table->unsignedInteger('net_cost');
            $table->string('currency', 10)->default('CLP');
            $table->integer('stock_qty')->nullable();
            $table->string('stock_status', 30)->default('informado')->index();
            $table->unsignedInteger('moq')->default(1);
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->unsignedInteger('pickup_cost_net')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->string('import_hash', 64)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('needs_review')->default(false);
            $table->string('review_reason')->nullable();
            $table->timestamps();

            $table->unique(['supplier_id', 'external_sku', 'location']);
        });

        Schema::create('product_equivalences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equivalent_product_id')->constrained('products')->cascadeOnDelete();
            $table->string('justification', 500);
            $table->string('evidence', 500)->nullable();
            $table->boolean('requires_client_approval')->default(true);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'equivalent_product_id']);
        });

        Schema::create('price_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('version')->default(1);
            $table->string('name');
            $table->string('scope_type', 30)->index();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('priority')->default(100);
            $table->decimal('target_margin_percent', 6, 2);
            $table->decimal('discount_percent', 6, 2)->default(0);
            $table->unsignedInteger('min_qty')->default(1);
            $table->unsignedInteger('min_contribution_amount')->default(0);
            $table->decimal('min_contribution_percent', 6, 2)->default(0);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('rfqs', function (Blueprint $table): void {
            $table->id();
            $table->string('folio', 25)->nullable()->unique();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('contact_rut', 15)->nullable();
            $table->string('title');
            $table->longText('raw_text')->nullable();
            $table->string('source_channel', 30)->default('portal');
            $table->string('delivery_region', 40)->default('RM');
            $table->string('delivery_commune', 120)->nullable();
            $table->string('delivery_address', 500)->nullable();
            $table->date('required_date')->nullable();
            $table->string('status', 30)->default('recibida')->index();
            $table->text('exception_reason')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('rfq_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('source_row')->nullable();
            $table->string('original_text', 1000);
            $table->integer('quantity')->default(1);
            $table->string('unit', 30)->default('unidad');
            $table->string('requested_brand', 120)->nullable();
            $table->string('requested_model', 120)->nullable();
            $table->text('technical_specs')->nullable();
            $table->foreignId('matched_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('selected_offer_id')->nullable()->constrained('supplier_offers')->nullOnDelete();
            $table->string('match_status', 40)->default('en_revision')->index();
            $table->decimal('confidence', 5, 2)->default(0);
            $table->json('missing_fields')->nullable();
            $table->json('validation_errors')->nullable();
            $table->unsignedInteger('unit_net_price_preview')->nullable();
            $table->timestamps();
        });

        Schema::create('rfq_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rfq_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256_hash', 64);
            $table->string('private_path');
            $table->string('scan_status', 30)->default('validado');
            $table->unsignedInteger('extracted_rows_count')->default(0);
            $table->text('extraction_notes')->nullable();
            $table->timestamps();
        });

        Schema::table('quotes', function (Blueprint $table): void {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->foreignId('rfq_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            $table->string('folio', 25)->nullable()->index()->after('number');
            $table->unsignedInteger('version')->default(1)->after('folio');
            $table->unsignedInteger('discounts_net')->default(0)->after('subtotal');
            $table->boolean('free_shipping_applied')->default(false)->after('shipping_cost');
            $table->string('delivery_region', 40)->default('RM')->after('delivery_method');
            $table->string('payment_terms', 120)->default('Contado')->after('valid_until');
            $table->unsignedInteger('internal_cost_net')->default(0);
            $table->unsignedInteger('internal_variable_costs')->default(0);
            $table->integer('internal_contribution_net')->default(0);
            $table->decimal('internal_contribution_percent', 6, 2)->default(0);
            $table->json('price_rule_snapshot')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('override_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('override_reason')->nullable();

            $table->unique(['folio', 'version']);
        });

        Schema::table('quote_items', function (Blueprint $table): void {
            $table->foreignId('rfq_line_id')->nullable()->after('quote_id')->constrained()->nullOnDelete();
            $table->foreignId('supplier_offer_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->string('brand_name', 120)->nullable()->after('name');
            $table->string('unit', 30)->default('unidad')->after('brand_name');
            $table->unsignedInteger('unit_net_price')->default(0)->after('unit');
            $table->decimal('discount_percent', 5, 2)->default(0)->after('unit_net_price');
            $table->unsignedInteger('line_net_total')->default(0)->after('quantity');
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->unsignedInteger('internal_unit_cost')->default(0);
            $table->decimal('internal_margin_percent', 6, 2)->default(0);
            $table->foreignId('price_rule_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('quote_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('membership_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 30);
            $table->string('client_po_number', 80)->nullable();
            $table->text('reason')->nullable();
            $table->boolean('revalidation_passed')->default(true);
            $table->json('revalidation_details')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->string('client_po_number', 80)->nullable()->after('quote_id');
            $table->string('payment_status', 30)->default('pendiente')->after('status');
            $table->string('invoice_status', 30)->default('pendiente_emision')->after('payment_status');
            $table->unsignedInteger('internal_cost_net')->default(0);
            $table->integer('internal_contribution_net')->default(0);
            $table->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();

            $table->unique('quote_id');
            $table->unique(['company_id', 'client_po_number']);
        });

        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code', 25)->unique();
            $table->string('status', 30)->default('pendiente')->index();
            $table->string('carrier', 120)->nullable();
            $table->string('tracking_code', 120)->nullable();
            $table->date('eta_confirmed_date')->nullable();
            $table->string('pod_private_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_refs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('dte_type', 30)->default('factura_afecta');
            $table->string('folio', 40);
            $table->unsignedInteger('net_amount');
            $table->unsignedInteger('tax_amount');
            $table->unsignedInteger('total_amount');
            $table->string('status', 30)->default('emitida');
            $table->date('issued_date')->nullable();
            $table->string('private_pdf_path')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('event_type', 80)->index();
            $table->string('auditable_type', 120)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->text('reason')->nullable();
            $table->string('correlation_id', 64)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
        });

        Schema::create('webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 50);
            $table->string('event_id', 120);
            $table->boolean('signature_valid')->default(false);
            $table->string('payload_hash', 64);
            $table->string('status', 30)->default('received');
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('invoice_refs');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('quote_approvals');
        Schema::dropIfExists('rfq_attachments');
        Schema::dropIfExists('rfq_lines');
        Schema::dropIfExists('rfqs');
        Schema::dropIfExists('price_rules');
        Schema::dropIfExists('product_equivalences');
        Schema::dropIfExists('supplier_offers');
        Schema::dropIfExists('suppliers');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('active_company_id');
            $table->dropColumn('position');
        });
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('companies');
    }
};

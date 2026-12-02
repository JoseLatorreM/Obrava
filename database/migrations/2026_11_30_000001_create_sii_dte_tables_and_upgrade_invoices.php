<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sii_emitters', function (Blueprint $table): void {
            $table->id();
            $table->string('environment', 20)->default('certificacion')->index();
            $table->string('rut_emisor', 15);
            $table->string('razon_social', 120);
            $table->string('giro', 80);
            $table->unsignedInteger('acteco')->default(466302);
            $table->string('direccion_origen', 70);
            $table->string('comuna_origen', 40);
            $table->string('ciudad_origen', 40)->nullable();
            $table->date('resolucion_fecha')->default('2026-01-01');
            $table->unsignedInteger('resolucion_numero')->default(0);
            $table->string('cert_private_path')->nullable();
            $table->text('cert_password_encrypted')->nullable();
            $table->string('cert_rut_titular', 15)->nullable();
            $table->string('cert_subject_name', 160)->nullable();
            $table->date('cert_expires_at')->nullable();
            $table->boolean('auto_issue_on_payment')->default(false);
            $table->boolean('auto_send_to_sii')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sii_cafs', function (Blueprint $table): void {
            $table->id();
            $table->string('environment', 20)->default('certificacion')->index();
            $table->unsignedSmallInteger('dte_type')->index();
            $table->string('rut_emisor', 15);
            $table->unsignedInteger('folio_desde');
            $table->unsignedInteger('folio_hasta');
            $table->unsignedInteger('next_folio');
            $table->date('authorized_date')->nullable();
            $table->date('expires_date')->nullable();
            $table->longText('xml_encrypted');
            $table->boolean('is_active')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['environment', 'dte_type', 'rut_emisor', 'folio_desde']);
        });

        Schema::table('invoice_refs', function (Blueprint $table): void {
            $table->string('environment', 20)->default('certificacion')->after('company_id');
            $table->foreignId('caf_id')->nullable()->after('environment')->constrained('sii_cafs')->nullOnDelete();
            $table->string('rut_emisor', 15)->nullable()->after('folio');
            $table->string('rut_receptor', 15)->nullable()->after('rut_emisor');
            $table->string('razon_social_receptor', 120)->nullable()->after('rut_receptor');
            $table->string('giro_receptor', 80)->nullable()->after('razon_social_receptor');
            $table->string('direccion_receptor', 70)->nullable()->after('giro_receptor');
            $table->string('comuna_receptor', 40)->nullable()->after('direccion_receptor');
            $table->unsignedBigInteger('exempt_amount')->default(0)->after('net_amount');
            $table->string('sii_track_id', 40)->nullable()->index()->after('status');
            $table->string('sii_status', 40)->default('firmado_local')->after('sii_track_id');
            $table->string('sii_glosa', 500)->nullable()->after('sii_status');
            $table->string('private_xml_path')->nullable()->after('private_pdf_path');
            $table->string('private_envelope_xml_path')->nullable()->after('private_xml_path');
            $table->text('ted_xml')->nullable()->after('private_envelope_xml_path');
            $table->foreignId('referenced_invoice_id')->nullable()->after('ted_xml')->constrained('invoice_refs')->nullOnDelete();
            $table->unsignedTinyInteger('reference_code')->nullable()->after('referenced_invoice_id');
            $table->string('reference_reason', 180)->nullable()->after('reference_code');
            $table->timestamp('sent_to_sii_at')->nullable()->after('issued_date');
            $table->timestamp('sii_checked_at')->nullable()->after('sent_to_sii_at');
            $table->foreignId('issued_by')->nullable()->after('sii_checked_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_refs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('caf_id');
            $table->dropConstrainedForeignId('referenced_invoice_id');
            $table->dropConstrainedForeignId('issued_by');
            $table->dropColumn([
                'environment',
                'rut_emisor',
                'rut_receptor',
                'razon_social_receptor',
                'giro_receptor',
                'direccion_receptor',
                'comuna_receptor',
                'exempt_amount',
                'sii_track_id',
                'sii_status',
                'sii_glosa',
                'private_xml_path',
                'private_envelope_xml_path',
                'ted_xml',
                'reference_code',
                'reference_reason',
                'sent_to_sii_at',
                'sii_checked_at',
            ]);
        });

        Schema::dropIfExists('sii_cafs');
        Schema::dropIfExists('sii_emitters');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_lists', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('description', 500)->nullable();
            $table->string('source', 160)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('email_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_list_id')->constrained('email_lists')->cascadeOnDelete();
            $table->string('email', 254);
            $table->string('name', 160)->nullable();
            $table->string('company_name', 160)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('consent_source', 160)->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['email_list_id', 'email']);
            $table->index('email');
            $table->index(['email_list_id', 'status']);
        });

        Schema::create('email_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_list_id')->nullable()->constrained('email_lists')->nullOnDelete();
            $table->string('name', 160);
            $table->string('subject', 200);
            $table->string('preheader', 200)->nullable();
            $table->longText('body_html');
            $table->longText('body_text')->nullable();
            $table->string('from_name', 120)->default('OBRAVA');
            $table->string('from_email', 254)->default('ventas@obrava.cl');
            $table->string('reply_to', 254)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('scheduled_at')->nullable();
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('email_sends', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_campaign_id')->constrained('email_campaigns')->cascadeOnDelete();
            $table->foreignId('email_contact_id')->nullable()->constrained('email_contacts')->nullOnDelete();
            $table->string('provider_id', 120)->nullable();
            $table->string('status', 20)->default('queued');
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['email_campaign_id', 'email_contact_id']);
            $table->index(['email_campaign_id', 'status']);
            $table->index('sent_at');
        });

        Schema::create('email_suppressions', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 254)->unique();
            $table->string('reason', 20);
            $table->string('source', 160)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_suppressions');
        Schema::dropIfExists('email_sends');
        Schema::dropIfExists('email_campaigns');
        Schema::dropIfExists('email_contacts');
        Schema::dropIfExists('email_lists');
    }
};

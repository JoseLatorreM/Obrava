<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_contact_id')->nullable()->constrained('email_contacts')->nullOnDelete();
            $table->foreignId('email_campaign_id')->nullable()->constrained('email_campaigns')->nullOnDelete();
            $table->string('subject', 255);
            $table->timestamp('last_message_at')->nullable();
            $table->unsignedInteger('unread_count')->default(0);
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index(['status', 'last_message_at']);
            $table->index('email_contact_id');
        });

        Schema::create('email_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_thread_id')->constrained('email_threads')->cascadeOnDelete();
            $table->string('direction', 10);
            $table->string('from_email', 254);
            $table->string('from_name', 160)->nullable();
            $table->string('to_email', 254)->nullable();
            $table->string('subject', 255)->nullable();
            $table->longText('body_text')->nullable();
            $table->longText('body_html')->nullable();
            $table->string('message_id', 255)->nullable()->unique();
            $table->string('in_reply_to', 255)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['email_thread_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_messages');
        Schema::dropIfExists('email_threads');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bravo_quotes', function (Blueprint $table): void {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('folio', 20)->unique();
            $table->string('contact_name');
            $table->string('contact_email')->nullable()->index();
            $table->string('contact_phone', 30)->nullable();
            $table->string('company')->nullable();
            $table->string('channel', 20)->default('email');
            $table->string('status', 20)->default('pendiente')->index();
            $table->json('payload');
            $table->unsignedInteger('net_subtotal')->default(0);
            $table->unsignedInteger('tax')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->timestamp('consent_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->unsignedTinyInteger('follow_up_count')->default(0);
            $table->timestamp('next_follow_up_at')->nullable()->index();
            $table->timestamp('follow_up_opt_out_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['contact_email', 'sent_at']);
            $table->index(['status', 'next_follow_up_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bravo_quotes');
    }
};

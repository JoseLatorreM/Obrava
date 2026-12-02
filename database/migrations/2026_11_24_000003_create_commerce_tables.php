<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60)->nullable();
            $table->string('recipient');
            $table->string('phone', 30)->nullable();
            $table->string('region');
            $table->string('commune');
            $table->string('street');
            $table->string('number', 20);
            $table->string('apartment', 60)->nullable();
            $table->string('notes', 500)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['cart_id', 'product_id']);
        });

        foreach (['quotes', 'orders'] as $documentTable) {
            Schema::create($documentTable, function (Blueprint $table) use ($documentTable) {
                $table->id();
                $table->string('number', 20)->nullable()->unique();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('status', 30)->index();
                $table->string('customer_type', 20)->default('persona');
                $table->string('customer_name');
                $table->string('customer_email');
                $table->string('customer_phone', 30)->nullable();
                $table->string('customer_rut', 12)->nullable();
                $table->string('business_name')->nullable();
                $table->string('business_activity')->nullable();
                $table->string('delivery_method', 20)->default('retiro');
                $table->json('shipping_address')->nullable();
                $table->text('notes')->nullable();
                $table->text('admin_notes')->nullable();
                $table->unsignedInteger('subtotal')->default(0);
                $table->unsignedInteger('tax')->default(0);
                $table->unsignedInteger('shipping_cost')->default(0);
                $table->unsignedInteger('total')->default(0);

                if ($documentTable === 'quotes') {
                    $table->date('valid_until')->nullable();
                    $table->timestamp('sent_at')->nullable();
                } else {
                    $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
                    $table->timestamp('paid_at')->nullable();
                }

                $table->timestamps();
            });

            $itemsTable = $documentTable === 'quotes' ? 'quote_items' : 'order_items';
            $parentKey = $documentTable === 'quotes' ? 'quote_id' : 'order_id';

            Schema::create($itemsTable, function (Blueprint $table) use ($documentTable, $parentKey) {
                $table->id();
                $table->foreignId($parentKey)->constrained($documentTable)->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
                $table->string('sku')->nullable();
                $table->string('name');
                $table->unsignedInteger('unit_price');
                $table->unsignedInteger('quantity');
                $table->unsignedInteger('line_total');
                $table->timestamps();
            });
        }

        Schema::table('quotes', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 30);
            $table->string('status', 20)->index();
            $table->unsignedInteger('amount');
            $table->string('token')->nullable()->index();
            $table->string('buy_order', 26)->nullable();
            $table->string('authorization_code', 20)->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('content')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('company')->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('payments');
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_id');
        });
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('addresses');
    }
};

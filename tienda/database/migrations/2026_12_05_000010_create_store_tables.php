<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('catalogs', function (Blueprint $t) {
            $t->id(); $t->string('name', 120); $t->string('slug', 160)->unique();
            $t->text('description')->nullable(); $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0); $t->timestamps();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id(); $t->foreignId('catalog_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120); $t->string('slug', 160)->unique();
            $t->text('description')->nullable(); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id(); $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name', 160); $t->string('slug', 180)->unique(); $t->string('sku', 60)->unique();
            $t->text('description')->nullable(); $t->unsignedBigInteger('price_cents');
            $t->unsignedInteger('stock')->default(0); $t->unsignedInteger('low_stock_threshold')->default(5);
            $t->boolean('is_active')->default(true); $t->string('image_path')->nullable();
            $t->timestamps(); $t->softDeletes(); $t->index(['category_id', 'is_active']);
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('number', 40)->unique(); $t->string('checkout_key', 64)->unique();
            $t->string('customer_name', 160); $t->string('customer_email', 254); $t->string('customer_phone', 30);
            $t->text('shipping_address')->nullable(); $t->unsignedBigInteger('subtotal_cents');
            $t->unsignedBigInteger('shipping_cents')->default(0); $t->unsignedBigInteger('total_cents');
            $t->string('status', 30)->default('confirmed'); $t->string('payment_status', 30)->default('approved');
            $t->string('payment_last_four', 4)->nullable(); $t->text('notes')->nullable();
            $t->timestamp('confirmed_at')->nullable(); $t->timestamp('cancelled_at')->nullable();
            $t->timestamps(); $t->index(['user_id', 'created_at']); $t->index(['status', 'created_at']);
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id(); $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name', 160); $t->string('sku', 60)->nullable();
            $t->unsignedBigInteger('unit_price_cents'); $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('line_total_cents'); $t->timestamps();
        });
        Schema::create('payment_attempts', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('checkout_key', 64)->index(); $t->string('card_last_four', 4)->nullable();
            $t->string('status', 30); $t->string('reason', 200)->nullable();
            $t->unsignedBigInteger('amount_cents'); $t->timestamps();
        });
        Schema::create('inventory_movements', function (Blueprint $t) {
            $t->id(); $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 30); $t->unsignedInteger('before_stock'); $t->integer('quantity');
            $t->unsignedInteger('after_stock'); $t->string('reason', 250); $t->timestamps();
        });
        Schema::create('audit_events', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event', 80); $t->string('subject_type', 100); $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('description', 250); $t->json('metadata')->nullable(); $t->timestamps();
        });
        Schema::create('email_deliveries', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 40); $t->string('recipient', 254); $t->string('subject', 200);
            $t->string('status', 30)->default('pending'); $t->unsignedInteger('attempts')->default(0);
            $t->text('error')->nullable(); $t->timestamp('sent_at')->nullable();
            $t->text('payload')->nullable(); $t->string('idempotency_key', 120)->unique(); $t->timestamps();
        });
        Schema::create('store_settings', function (Blueprint $t) {
            $t->id(); $t->string('name', 120); $t->string('tagline', 180)->nullable();
            $t->string('contact_email', 254)->nullable(); $t->string('phone', 30)->nullable();
            $t->text('address')->nullable(); $t->text('about')->nullable();
            $t->text('mission')->nullable(); $t->text('vision')->nullable();
            $t->string('logo_path')->nullable(); $t->string('currency', 3)->default('USD'); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['store_settings','email_deliveries','audit_events','inventory_movements','payment_attempts','order_items','orders','products','categories','catalogs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

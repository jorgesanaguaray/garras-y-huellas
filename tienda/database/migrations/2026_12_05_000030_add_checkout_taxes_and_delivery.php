<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('tax_rate_bps')->default(1500);
            $table->boolean('pickup_enabled')->default(true);
            $table->boolean('local_delivery_enabled')->default(true);
            $table->boolean('national_delivery_enabled')->default(true);
            $table->unsignedBigInteger('local_shipping_cents')->default(300);
            $table->unsignedBigInteger('national_shipping_cents')->default(500);
            $table->unsignedBigInteger('free_shipping_from_cents')->nullable();
            $table->string('local_delivery_estimate', 180)->nullable()->default('1 a 2 días laborables');
            $table->string('national_delivery_estimate', 180)->nullable()->default('3 a 5 días laborables');
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedSmallInteger('tax_rate_bps')->nullable();
        });
        DB::table('products')->whereIn('sku', ['ALI-PERRO-ADULTO', 'ALI-GATO-ADULTO', 'ALI-CACHORRO'])
            ->whereNull('tax_rate_bps')->update(['tax_rate_bps' => 0]);
        Schema::table('orders', function (Blueprint $table): void {
            // Existing receipts keep their original totals and explicitly remain version 1.
            $table->unsignedTinyInteger('pricing_version')->default(1);
            $table->unsignedBigInteger('tax_cents')->default(0);
            $table->json('tax_breakdown')->nullable();
            $table->string('shipping_method', 30)->nullable();
            $table->string('shipping_label', 120)->nullable();
            $table->string('shipping_city', 120)->nullable();
            $table->string('shipping_province', 120)->nullable();
            $table->text('delivery_notes')->nullable();
            $table->string('delivery_estimate', 180)->nullable();
        });
        Schema::table('order_items', function (Blueprint $table): void {
            $table->unsignedSmallInteger('tax_rate_bps')->nullable();
            $table->unsignedBigInteger('tax_cents')->nullable();
            $table->unsignedBigInteger('line_total_with_tax_cents')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['tax_rate_bps', 'tax_cents', 'line_total_with_tax_cents']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['pricing_version', 'tax_cents', 'tax_breakdown', 'shipping_method', 'shipping_label', 'shipping_city', 'shipping_province', 'delivery_notes', 'delivery_estimate']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('tax_rate_bps'));
        Schema::table('store_settings', fn (Blueprint $table) => $table->dropColumn(['tax_rate_bps', 'pickup_enabled', 'local_delivery_enabled', 'national_delivery_enabled', 'local_shipping_cents', 'national_shipping_cents', 'free_shipping_from_cents', 'local_delivery_estimate', 'national_delivery_estimate']));
    }
};

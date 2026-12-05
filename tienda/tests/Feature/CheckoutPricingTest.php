<?php

namespace Tests\Feature;

use App\Models\{Category, Order, PaymentAttempt, Product, StoreSetting, User};
use App\Services\{CheckoutService, PricingService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CheckoutPricingTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $price = 1000, ?int $rate = null, ?string $sku = null): Product
    {
        $category = Category::firstOrCreate(['slug' => 'pruebas'], ['name' => 'Pruebas', 'is_active' => true]);
        $code = $sku ?? 'SKU-'.bin2hex(random_bytes(4));
        return Product::create(['category_id' => $category->id, 'name' => 'Producto '.$code, 'slug' => strtolower($code),
            'sku' => $code, 'price_cents' => $price, 'tax_rate_bps' => $rate, 'stock' => 10, 'is_active' => true]);
    }

    private function card(bool $approved = true): array
    {
        return ['number' => $approved ? '4242424242424242' : '4000000000000002', 'expiry' => '12/'.(now()->year + 1), 'cvv' => '123'];
    }

    private function contact(User $user): array
    {
        return ['name' => $user->name, 'email' => $user->email, 'phone' => '0990000000', 'address' => 'Calle de prueba 123'];
    }

    private function delivery(string $method = 'local', ?string $fingerprint = null): array
    {
        return ['shipping_method' => $method, 'shipping_city' => 'Guayaquil', 'shipping_province' => 'Guayas',
            'delivery_notes' => 'Referencia ficticia de entrega.', 'quote_fingerprint' => $fingerprint];
    }

    public function test_mixed_tax_quote_preserves_zero_and_taxable_bases_and_rounds_each_line(): void
    {
        $food = $this->product(1000, 0);
        $accessory = $this->product(1999);
        $lines = [['product' => $food, 'quantity' => 2], ['product' => $accessory, 'quantity' => 3]];
        $service = app(PricingService::class);
        $quote = $service->quote($lines, 'local');
        $this->assertSame(7997, $quote['subtotal_cents']);
        $this->assertSame(2000, $quote['base_zero_cents']);
        $this->assertSame(5997, $quote['base_taxable_cents']);
        $this->assertSame(900, $quote['tax_cents']);
        $this->assertSame(300, $quote['shipping_cents']);
        $this->assertSame(9197, $quote['total_cents']);
        $this->assertSame([
            ['rate_bps' => 0, 'base_cents' => 2000, 'tax_cents' => 0],
            ['rate_bps' => 1500, 'base_cents' => 5997, 'tax_cents' => 900],
        ], $quote['tax_breakdown']);
        $this->assertSame(['tax_rate_bps' => 1500, 'tax_cents' => 900, 'line_total_with_tax_cents' => 6897], $quote['lines'][$accessory->id]);
        $this->assertSame($quote['fingerprint'], $service->quote(array_reverse($lines), 'local')['fingerprint']);
        $this->assertSame('IVA 0%', $food->taxLabel());
        $this->assertSame('+ IVA 15%', $accessory->taxLabel());
    }

    public function test_tax_uses_integer_half_up_rounding_on_the_complete_line(): void
    {
        $product = $this->product(1, 1500);
        $service = app(PricingService::class);
        $this->assertSame(0, $service->quote([['product' => $product, 'quantity' => 3]])['tax_cents']);
        $this->assertSame(1, $service->quote([['product' => $product, 'quantity' => 4]])['tax_cents']);
        $product->update(['price_cents' => 10, 'tax_rate_bps' => 500]);
        $this->assertSame(1, $service->quote([['product' => $product, 'quantity' => 1]])['tax_cents']);
    }

    public function test_pickup_local_national_and_optional_free_shipping_have_exact_totals(): void
    {
        $product = $this->product();
        $service = app(PricingService::class);
        $settings = StoreSetting::current();
        $lines = [['product' => $product, 'quantity' => 1]];
        $this->assertSame(['pickup', 'local', 'national'], array_keys($service->shippingOptions($settings)));
        $this->assertSame(1150, $service->quote($lines, 'pickup', $settings)['total_cents']);
        $this->assertSame(1450, $service->quote($lines, 'local', $settings)['total_cents']);
        $this->assertSame(1650, $service->quote($lines, 'national', $settings)['total_cents']);
        $this->assertNull($service->quote($lines, 'local', $settings)['free_shipping_remaining_cents']);
        $settings->update(['free_shipping_from_cents' => 2000]);
        $this->assertSame(1000, $service->quote($lines, 'local', $settings)['free_shipping_remaining_cents']);
        $free = $service->quote([['product' => $product, 'quantity' => 2]], 'national', $settings);
        $this->assertSame(2300, $free['total_cents']);
        $this->assertSame(0, $free['shipping_cents']);
        $this->assertTrue($free['free_shipping_applied']);
        $this->assertFalse($service->quote($lines, 'pickup', $settings)['free_shipping_applied']);
    }

    public function test_purchase_ignores_browser_amounts_and_keeps_tax_delivery_and_payment_snapshots(): void
    {
        $user = User::factory()->create();
        $food = $this->product(1000, 0);
        $accessory = $this->product(999);
        $quote = app(PricingService::class)->quote([['product' => $food, 'quantity' => 2], ['product' => $accessory, 'quantity' => 1]], 'national');
        $delivery = $this->delivery('national', $quote['fingerprint']) + ['subtotal_cents' => 1, 'tax_cents' => 0, 'shipping_cents' => 0, 'total_cents' => 1];
        $key = str_repeat('c', 64);
        $order = app(CheckoutService::class)->checkout($user, [$food->id => 2, $accessory->id => 1], $this->contact($user), $this->card(), $key, $delivery);
        $this->assertSame(2999, $order->subtotal_cents);
        $this->assertSame(150, $order->tax_cents);
        $this->assertSame(500, $order->shipping_cents);
        $this->assertSame(3649, $order->total_cents);
        $this->assertSame(2, $order->pricing_version);
        $this->assertSame('Envío nacional', $order->shipping_label);
        $this->assertSame('Guayaquil', $order->shipping_city);
        $this->assertSame('Guayas', $order->shipping_province);
        $this->assertSame('Referencia ficticia de entrega.', $order->delivery_notes);
        $this->assertSame('3 a 5 días laborables', $order->delivery_estimate);
        $this->assertSame(3649, PaymentAttempt::sole()->amount_cents);
        $line = $order->items->firstWhere('product_id', $accessory->id);
        $this->assertSame(999, $line->line_total_cents);
        $this->assertSame(150, $line->tax_cents);
        $this->assertSame(1149, $line->line_total_with_tax_cents);

        $before = $order->fresh('items')->toArray();
        StoreSetting::current()->update(['tax_rate_bps' => 0, 'national_shipping_cents' => 999, 'national_delivery_enabled' => false]);
        $accessory->update(['name' => 'Nombre nuevo', 'price_cents' => 4000, 'tax_rate_bps' => 500]);
        $again = app(CheckoutService::class)->checkout($user, [$food->id => 2, $accessory->id => 1], [], [], $key, $delivery);
        $this->assertSame($before, $again->toArray());
        $this->assertSame(1, PaymentAttempt::count());
        $this->assertSame(8, $food->fresh()->stock);
        $this->assertSame(9, $accessory->fresh()->stock);
    }

    public function test_changed_price_tax_shipping_or_method_requires_a_new_review_before_purchase(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $settings = StoreSetting::current();
        $fingerprint = app(PricingService::class)->quote([['product' => $product, 'quantity' => 1]], 'local')['fingerprint'];
        $variants = [
            ['price' => 1100, 'tax' => null, 'fee' => 300, 'method' => 'local'],
            ['price' => 1000, 'tax' => 0, 'fee' => 300, 'method' => 'local'],
            ['price' => 1000, 'tax' => null, 'fee' => 350, 'method' => 'local'],
            ['price' => 1000, 'tax' => null, 'fee' => 300, 'method' => 'national'],
        ];
        foreach ($variants as $variant) {
            $product->update(['price_cents' => $variant['price'], 'tax_rate_bps' => $variant['tax']]);
            $settings->update(['local_shipping_cents' => $variant['fee']]);
            try {
                app(CheckoutService::class)->checkout($user, [$product->id => 1], $this->contact($user), $this->card(), str_repeat('s', 64), $this->delivery($variant['method'], $fingerprint));
                $this->fail('Debe exigir revisar la nueva cotización.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('quote_fingerprint', $e->errors());
            }
        }
        $this->assertSame(0, Order::count());
        $this->assertSame(0, PaymentAttempt::count());
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_declined_payment_records_the_final_amount_without_an_order_or_stock_change(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        try {
            app(CheckoutService::class)->checkout($user, [$product->id => 1], $this->contact($user), $this->card(false), str_repeat('d', 64), $this->delivery());
            $this->fail('Debe rechazar la tarjeta de prueba.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('card.number', $e->errors());
        }
        $this->assertSame('declined', PaymentAttempt::sole()->status);
        $this->assertSame(1450, PaymentAttempt::sole()->amount_cents);
        $this->assertSame(0, Order::count());
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_disabled_delivery_and_whitespace_destination_cannot_create_a_purchase(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        StoreSetting::current()->update(['local_delivery_enabled' => false]);
        try {
            app(CheckoutService::class)->checkout($user, [$product->id => 1], $this->contact($user), $this->card(), str_repeat('x', 64), $this->delivery());
            $this->fail('Debe rechazar la entrega desactivada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('shipping_method', $e->errors());
        }
        $delivery = $this->delivery('national');
        $delivery['shipping_province'] = '   ';
        try {
            app(CheckoutService::class)->checkout($user, [$product->id => 1], $this->contact($user), $this->card(), str_repeat('x', 64), $delivery);
            $this->fail('Debe exigir provincia.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('shipping_province', $e->errors());
        }
        $this->assertSame(0, Order::count());
        $this->assertSame(0, PaymentAttempt::count());
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_pickup_does_not_require_a_delivery_address_or_destination(): void
    {
        $user = User::factory()->create();
        $product = $this->product(1000, 0);
        $contact = $this->contact($user);
        unset($contact['address']);
        $order = app(CheckoutService::class)->checkout($user, [$product->id => 1], $contact, $this->card(), str_repeat('p', 64));
        $this->assertSame('pickup', $order->shipping_method);
        $this->assertSame('Retiro en tienda', $order->shipping_address);
        $this->assertNull($order->shipping_city);
        $this->assertNull($order->shipping_province);
        $this->assertSame(0, $order->shipping_cents);
        $this->assertSame(1000, $order->total_cents);
    }

    public function test_migration_preserves_old_receipts_and_classifies_only_identified_nutrition_products(): void
    {
        $migration = require database_path('migrations/2026_12_05_000030_add_checkout_taxes_and_delivery.php');
        $migration->down();
        $categoryId = DB::table('categories')->insertGetId(['name' => 'Anterior', 'slug' => 'anterior', 'is_active' => true]);
        $productIds = [];
        foreach (['ALI-PERRO-ADULTO', 'ALI-GATO-ADULTO', 'ALI-CACHORRO', 'ALI-PREMIOS', 'ACC-COLLAR'] as $sku) {
            $productIds[$sku] = DB::table('products')->insertGetId(['category_id' => $categoryId, 'name' => $sku, 'slug' => strtolower($sku),
                'sku' => $sku, 'price_cents' => 1000, 'stock' => 9, 'is_active' => true]);
        }
        $orderId = DB::table('orders')->insertGetId(['number' => 'ANTERIOR-001', 'checkout_key' => str_repeat('o', 64),
            'customer_name' => 'Cliente anterior', 'customer_email' => 'anterior@example.invalid', 'customer_phone' => '0990000000',
            'subtotal_cents' => 1000, 'shipping_cents' => 200, 'total_cents' => 1200]);
        DB::table('order_items')->insert(['order_id' => $orderId, 'product_id' => $productIds['ALI-PERRO-ADULTO'],
            'product_name' => 'Nombre histórico', 'unit_price_cents' => 1000, 'quantity' => 1, 'line_total_cents' => 1000]);
        $migration->up();

        $order = Order::with('items')->findOrFail($orderId);
        $this->assertSame(1000, $order->subtotal_cents);
        $this->assertSame(200, $order->shipping_cents);
        $this->assertSame(1200, $order->total_cents);
        $this->assertSame(1, $order->pricing_version);
        $this->assertNull($order->tax_breakdown);
        $this->assertSame('No registrado', $order->tax_recorded_label);
        $this->assertNull($order->items->first()->tax_rate_bps);
        $this->assertNull($order->items->first()->tax_cents);
        $this->assertSame('Nombre histórico', $order->items->first()->product_name);
        foreach (['ALI-PERRO-ADULTO', 'ALI-GATO-ADULTO', 'ALI-CACHORRO'] as $sku) {
            $this->assertSame(0, Product::findOrFail($productIds[$sku])->tax_rate_bps);
        }
        $this->assertNull(Product::findOrFail($productIds['ALI-PREMIOS'])->tax_rate_bps);
        $this->assertNull(Product::findOrFail($productIds['ACC-COLLAR'])->tax_rate_bps);
        $this->assertSame(5, Product::where('price_cents', 1000)->where('stock', 9)->count());
    }
}

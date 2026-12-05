<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
    }

    public function test_customer_downloads_a_real_private_pdf_of_their_order_without_changing_commercial_data(): void
    {
        $owner = User::factory()->create();
        $order = $this->order($owner);
        $beforeOrder = $order->fresh()->getAttributes();
        $beforeItems = $order->items()->orderBy('id')->get()->map->getAttributes()->all();

        $response = $this->actingAs($owner)->get(route('orders.invoice', $order))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Pragma', 'no-cache');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('%%EOF', substr($response->getContent(), -30));
        $this->assertGreaterThan(1000, strlen($response->getContent()));
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Factura-'.$order->number.'.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertSame($beforeOrder, $order->fresh()->getAttributes());
        $this->assertSame($beforeItems, $order->items()->orderBy('id')->get()->map->getAttributes()->all());
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseCount('payment_attempts', 0);
    }

    public function test_guest_and_other_customers_cannot_download_another_customers_invoice(): void
    {
        $owner = User::factory()->create();
        $order = $this->order($owner);
        $this->get(route('orders.invoice', $order))->assertRedirect(route('login'));
        $this->getJson(route('orders.invoice', $order))->assertUnauthorized();

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get(route('orders.invoice', $order))->assertNotFound();
        $this->getJson(route('orders.invoice', $order))->assertNotFound();
        $this->get(route('orders.invoice', $order->id + 999))->assertNotFound();
    }

    public function test_administrator_can_download_a_customers_invoice_and_a_historical_order_without_an_owner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->order(User::factory()->create());
        $legacy = $this->order(null, ['pricing_version' => 1, 'tax_cents' => 0, 'tax_breakdown' => null, 'total_cents' => 2925]);

        foreach ([$order, $legacy] as $invoice) {
            $response = $this->actingAs($admin)->get(route('orders.invoice', $invoice))->assertOk();
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }

        $this->actingAs(User::factory()->create())->get(route('orders.invoice', $legacy))->assertNotFound();
    }

    public function test_disabled_owner_or_administrator_cannot_download_invoices(): void
    {
        $owner = User::factory()->create(['is_active' => false]);
        $order = $this->order($owner);
        $this->actingAs($owner)->getJson(route('orders.invoice', $order))->assertForbidden();
        $this->assertGuest();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $this->actingAs($admin)->get(route('orders.invoice', $order))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_invoice_uses_saved_prices_taxes_and_customer_details_after_products_and_account_change(): void
    {
        $owner = User::factory()->create();
        $order = $this->order($owner);
        $category = Category::create(['name' => 'Accesorios', 'slug' => 'invoice-accessories', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id, 'name' => 'Producto actual diferente', 'slug' => 'invoice-current-product',
            'sku' => 'ACTUAL-PDF', 'price_cents' => 999999, 'stock' => 17, 'is_active' => false,
            'tax_rate_bps' => 0, 'low_stock_threshold' => 2,
        ]);
        $order->items()->where('sku', 'ACC-PELOTA')->update(['product_id' => $product->id]);
        $owner->update(['name' => 'Nombre actual diferente', 'email' => 'actual@example.invalid']);
        StoreSetting::current()->update(['tax_rate_bps' => 0, 'national_shipping_cents' => 9999]);

        $html = view('pdf.invoice', ['order' => $order->fresh()->load('items'), 'storeSettings' => StoreSetting::current()])->render();
        $this->assertStringContainsString('Elena Pérez', $html);
        $this->assertStringContainsString('elena.compra@example.invalid', $html);
        $this->assertStringContainsString('Alimento registrado', $html);
        $this->assertStringContainsString('Pelota registrada', $html);
        foreach (['$24.25', '$0.86', '$5.00', '$30.11'] as $amount) {
            $this->assertStringContainsString($amount, $html);
        }
        $this->assertStringNotContainsString('Producto actual diferente', $html);
        $this->assertStringNotContainsString('Nombre actual diferente', $html);
        $this->assertStringNotContainsString('actual@example.invalid', $html);
        $this->assertSame(17, $product->fresh()->stock);
    }

    public function test_cancelled_and_historical_invoices_keep_their_status_and_original_totals(): void
    {
        $owner = User::factory()->create();
        $cancelled = $this->order($owner, ['status' => 'cancelled', 'cancelled_at' => now()]);
        $cancelledHtml = view('pdf.invoice', ['order' => $cancelled->load('items'), 'storeSettings' => StoreSetting::current()])->render();
        $this->assertStringContainsString('Cancelado', $cancelledHtml);
        $this->assertStringContainsString('$30.11', $cancelledHtml);
        $response = $this->actingAs($owner)->get(route('orders.invoice', $cancelled))->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $legacy = $this->order($owner, ['pricing_version' => 1, 'tax_cents' => 0, 'tax_breakdown' => null, 'total_cents' => 2925]);
        $html = view('pdf.invoice', ['order' => $legacy->load('items'), 'storeSettings' => StoreSetting::current()])->render();
        $this->assertStringContainsString('$29.25', $html);
        $this->assertStringNotContainsString('$30.11', $html);
        $this->assertSame(2925, $legacy->fresh()->total_cents);
    }

    public function test_invoice_filename_is_safe_and_customer_text_is_escaped_in_the_pdf_template(): void
    {
        $owner = User::factory()->create();
        $order = $this->order($owner, ['number' => "GH-../NÚMERO", 'customer_name' => '<script>NO EJECUTAR</script>']);
        $html = view('pdf.invoice', ['order' => $order->load('items'), 'storeSettings' => StoreSetting::current()])->render();
        $this->assertStringContainsString('&lt;script&gt;NO EJECUTAR&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>NO EJECUTAR</script>', $html);

        $response = $this->actingAs($owner)->get(route('orders.invoice', $order))->assertOk();
        $this->assertStringContainsString('Factura-GH-NUMERO.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('../', $response->headers->get('Content-Disposition'));
    }

    private function order(?User $user, array $overrides = []): Order
    {
        $unique = strtoupper(bin2hex(random_bytes(5)));
        $order = Order::create(array_replace([
            'user_id' => $user?->id, 'number' => 'GH-PDF-'.$unique, 'checkout_key' => hash('sha256', $unique),
            'customer_name' => 'Elena Pérez', 'customer_email' => 'elena.compra@example.invalid', 'customer_phone' => '0990000000',
            'shipping_address' => 'Calle de prueba 123', 'shipping_city' => 'Quito', 'shipping_province' => 'Pichincha',
            'shipping_method' => 'national', 'shipping_label' => 'Envío nacional', 'delivery_estimate' => '3 a 5 días laborables',
            'delivery_notes' => 'Llamar antes de entregar.', 'subtotal_cents' => 2425, 'tax_cents' => 86,
            'tax_breakdown' => [['rate_bps' => 0, 'base_cents' => 1850, 'tax_cents' => 0], ['rate_bps' => 1500, 'base_cents' => 575, 'tax_cents' => 86]],
            'shipping_cents' => 500, 'total_cents' => 3011, 'pricing_version' => 2,
            'status' => 'confirmed', 'payment_status' => 'approved', 'payment_last_four' => '4242', 'confirmed_at' => now(),
        ], $overrides));
        $order->items()->createMany([
            ['product_name' => 'Alimento registrado', 'sku' => 'ALI-PDF', 'quantity' => 1, 'unit_price_cents' => 1850,
                'line_total_cents' => 1850, 'tax_rate_bps' => 0, 'tax_cents' => 0, 'line_total_with_tax_cents' => 1850],
            ['product_name' => 'Pelota registrada', 'sku' => 'ACC-PELOTA', 'quantity' => 1, 'unit_price_cents' => 575,
                'line_total_cents' => 575, 'tax_rate_bps' => 1500, 'tax_cents' => 86, 'line_total_with_tax_cents' => 661],
        ]);

        return $order;
    }
}

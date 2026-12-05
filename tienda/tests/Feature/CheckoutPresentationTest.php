<?php

namespace Tests\Feature;

use App\Models\{Category, Order, Product, StoreSetting, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutPresentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
    }

    private function product(string $sku, int $taxRate = 1500): Product
    {
        $category = Category::firstOrCreate(['slug' => 'productos'], ['name' => 'Productos', 'is_active' => true]);
        return Product::create(['category_id' => $category->id, 'name' => 'Producto '.$sku, 'slug' => strtolower($sku),
            'sku' => $sku, 'price_cents' => 1000, 'stock' => 5, 'is_active' => true, 'tax_rate_bps' => $taxRate]);
    }

    private function prepareCheckout(Product ...$products)
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach ($products as $product) $this->post(route('cart.add', $product), ['quantity' => 1]);
        return $this->get(route('checkout'))->assertOk();
    }

    private function payload($checkout, string $method = 'pickup'): array
    {
        return ['checkout_key' => $checkout->viewData('checkoutKey'), 'quote_fingerprint' => $checkout->viewData('quotes')[$method]['fingerprint'],
            'shipping_method' => $method, 'customer_name' => 'Cliente de prueba', 'customer_phone' => '0990000000',
            'card_number' => '4242424242424242', 'card_expiry_month' => 12, 'card_expiry_year' => now()->year + 1,
            'card_cvv' => '123', 'accept_simulation' => 1];
    }

    public function test_checkout_shows_tax_breakdown_and_all_enabled_delivery_totals(): void
    {
        $food = $this->product('FOOD', 0);
        $accessory = $this->product('TOY');
        $checkout = $this->prepareCheckout($food, $accessory);
        $checkout->assertSee('Subtotal sin IVA')->assertSee('IVA 0%')->assertSee('IVA 15%')
            ->assertSee('Método de entrega')->assertSee('quote_fingerprint')->assertSee('js/checkout.js');
        $quotes = $checkout->viewData('quotes');
        $this->assertSame(2000, $quotes['pickup']['subtotal_cents']);
        $this->assertSame(150, $quotes['pickup']['tax_cents']);
        $this->assertSame(2150, $quotes['pickup']['total_cents']);
        $this->assertSame(2450, $quotes['local']['total_cents']);
        $this->assertSame(2650, $quotes['national']['total_cents']);
        $this->assertNotSame($quotes['pickup']['fingerprint'], $quotes['national']['fingerprint']);
        $this->get(route('product.show', $food->slug))->assertOk()->assertSee('IVA 0%');
        $this->get(route('product.show', $accessory->slug))->assertOk()->assertSee('+ IVA 15%');
    }

    public function test_malformed_delivery_fields_return_validation_errors_without_breaking_checkout(): void
    {
        $product = $this->product('INVALID-DELIVERY');
        $checkout = $this->prepareCheckout($product);
        $payload = array_replace($this->payload($checkout), [
            'shipping_method' => ['national'], 'shipping_city' => ['ciudad'], 'customer_name' => ['nombre'],
        ]);
        $this->from(route('checkout'))->post(route('checkout.store'), $payload)->assertRedirect(route('checkout'))
            ->assertSessionHasErrors(['shipping_method', 'shipping_city', 'customer_name'])
            ->assertSessionMissing('_old_input.shipping_method')->assertSessionMissing('_old_input.card_number');
        $this->get(route('checkout'))->assertOk()->assertSee('Método de entrega');
        $this->assertSame(0, Order::count());
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_pickup_succeeds_without_address_and_persists_the_confirmed_total(): void
    {
        $product = $this->product('PICKUP');
        $checkout = $this->prepareCheckout($product);
        $this->post(route('checkout.store'), $this->payload($checkout))->assertSessionHasNoErrors();
        $order = Order::sole();
        $this->assertSame('pickup', $order->shipping_method);
        $this->assertSame('Retiro en tienda', $order->shipping_address);
        $this->assertSame(1150, $order->total_cents);
        $this->assertSame(4, $product->fresh()->stock);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Imprimir constancia')->assertSee('$11.50')->assertSee('IVA 15%');
    }

    public function test_delivery_requires_city_province_and_address_without_flashing_card_data(): void
    {
        $checkout = $this->prepareCheckout($this->product('DELIVERY'));
        $this->from(route('checkout'))->post(route('checkout.store'), $this->payload($checkout, 'national'))
            ->assertRedirect(route('checkout'))->assertSessionHasErrors(['shipping_city', 'shipping_province', 'shipping_address'])
            ->assertSessionMissing('_old_input.card_number')->assertSessionMissing('_old_input.card_cvv');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_price_change_requires_review_before_a_new_confirmation(): void
    {
        $product = $this->product('CHANGED');
        $checkout = $this->prepareCheckout($product);
        $payload = $this->payload($checkout);
        $product->update(['price_cents' => 2000]);
        $this->from(route('checkout'))->post(route('checkout.store'), $payload)
            ->assertRedirect(route('checkout'))->assertSessionHasErrors('quote_fingerprint');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $product->fresh()->stock);
        $updated = $this->get(route('checkout'))->assertOk();
        $this->assertSame(2300, $updated->viewData('quote')['total_cents']);
        $this->assertNotSame($payload['quote_fingerprint'], $updated->viewData('quote')['fingerprint']);
    }

    public function test_previous_order_is_displayed_without_recalculating_its_historical_amount(): void
    {
        $user = User::factory()->create();
        $order = Order::create(['user_id' => $user->id, 'number' => 'GH-ANTERIOR', 'checkout_key' => str_repeat('a', 64),
            'customer_name' => $user->name, 'customer_email' => $user->email, 'customer_phone' => '0990000000',
            'shipping_address' => 'Dirección antigua', 'subtotal_cents' => 1000, 'shipping_cents' => 0, 'total_cents' => 1000,
            'status' => 'confirmed', 'payment_status' => 'approved', 'pricing_version' => 1]);
        StoreSetting::current()->update(['tax_rate_bps' => 1500, 'national_shipping_cents' => 999]);
        $this->actingAs($user)->get(route('orders.show', $order))->assertOk()->assertSee('$10.00')
            ->assertSee('el IVA no se desglosó al registrarlo')->assertDontSee('IVA 15%');
        $this->assertSame(1000, $order->fresh()->total_cents);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
    }

    public function test_store_and_orders_require_a_customer_session(): void
    {
        foreach (['catalog', 'about', 'cart', 'checkout', 'orders', 'profile'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_customer_only_sees_active_categories_and_products(): void
    {
        $user = User::factory()->create();
        $visible = $this->product('Visible alimento', 5);
        $hidden = $this->product('Oculto accesorio', 6);
        $hidden->category->update(['is_active' => false]);
        $inactive = $this->product('Producto desactivado', 4);
        $inactive->update(['is_active' => false]);
        $this->actingAs($user)->get(route('catalog'))->assertOk()->assertSee($visible->name)->assertDontSee($hidden->name)->assertDontSee($inactive->name);
        $this->get(route('product.show', $hidden->slug))->assertNotFound();
        $this->post(route('cart.add', $hidden), ['quantity' => 1])->assertNotFound();
        $this->get(route('product.show', $inactive->slug))->assertNotFound();
        $this->post(route('cart.add', $inactive), ['quantity' => 1])->assertNotFound();
    }

    public function test_category_search_and_price_order_work_while_old_catalog_filter_is_ignored(): void
    {
        $user = User::factory()->create();
        $cheap = $this->product('Collar económico', 5);
        $premium = $this->product('Collar premium', 5);
        $premium->update(['category_id' => $cheap->category_id, 'price_cents' => 2900]);
        $otherCategory = $this->product('Collar en otra categoría', 5);
        $otherName = $this->product('Comedero inoxidable', 5);
        $otherName->update(['category_id' => $cheap->category_id]);

        $this->actingAs($user)->get(route('catalog', [
            'categoria' => $cheap->category_id, 'q' => 'Collar', 'orden' => 'precio_desc', 'catalogo' => 'retirado',
        ]))->assertOk()->assertSeeInOrder([$premium->name, $cheap->name])
            ->assertDontSee($otherCategory->name)->assertDontSee($otherName->name)
            ->assertDontSee('<h3>Catálogos</h3>', false)->assertDontSee('name="catalogo"', false)
            ->assertViewHas('filters', fn (array $filters) => ! array_key_exists('catalogo', $filters));
    }

    public function test_cart_is_separate_for_each_account_in_the_same_browser_session(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $product = $this->product('Artículo exclusivo de Alicia', 8);
        $this->actingAs($alice)->post(route('cart.add', $product), ['quantity' => 2])->assertRedirect(route('catalog'));
        $this->assertSame(2, session('shop.cart.'.$alice->id)[$product->id]);
        $this->actingAs($bob)->get(route('cart'))->assertOk()->assertDontSee($product->name)->assertSee('Tu carrito está esperando');
        $this->actingAs($alice)->get(route('cart'))->assertOk()->assertSee($product->name);
        $this->assertSame(8, $product->fresh()->stock);
    }

    public function test_invalid_quantities_cannot_change_the_cart_or_stock(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Alimento limitado', 3);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);
        foreach ([0, -1, '1.5', 4] as $quantity) {
            $this->from(route('cart'))->patch(route('cart.update', $product), ['quantity' => $quantity])->assertSessionHasErrors('quantity');
            $this->assertSame(1, session('shop.cart.'.$user->id)[$product->id]);
            $this->assertSame(3, $product->fresh()->stock);
        }
    }

    public function test_checkout_keeps_declined_cards_out_of_session_and_order_storage(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Producto para rechazo', 4);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 1]);
        $checkout = $this->get(route('checkout'))->assertOk();
        $payload = $this->checkoutPayload(session('shop.checkout.'.$user->id), $checkout->viewData('quote')['fingerprint'], '4000000000000002');
        $this->from(route('checkout'))->post(route('checkout.store'), $payload)
            ->assertRedirect(route('checkout'))->assertSessionHasErrors()
            ->assertSessionMissing('_old_input.card_number')->assertSessionMissing('_old_input.card_cvv');
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, session('shop.cart.'.$user->id)[$product->id]);
    }

    public function test_category_without_catalog_supports_purchase_and_repeated_confirmation_without_another_stock_deduction(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Producto de compra única', 6);
        $this->assertNull($product->category->catalog_id);
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2]);
        $checkout = $this->get(route('checkout'))->assertOk();
        $payload = $this->checkoutPayload(session('shop.checkout.'.$user->id), $checkout->viewData('quote')['fingerprint']);
        $first = $this->post(route('checkout.store'), $payload);
        $order = Order::query()->sole();
        $first->assertRedirect(route('orders.show', $order));
        $this->post(route('checkout.store'), $payload)->assertRedirect(route('orders.show', $order));
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(3700, $order->subtotal_cents);
        $this->assertSame(555, $order->tax_cents);
        $this->assertSame(4255, $order->total_cents);
        $this->assertNull(session('shop.cart.'.$user->id));
        $this->get(route('orders.show', $order))->assertOk()->assertSee($order->number)->assertSee('$42.55');
    }

    public function test_customer_cannot_read_or_cancel_another_accounts_order(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $product = $this->product('Compra privada', 5);
        $order = app(CheckoutService::class)->checkout($owner, [$product->id => 1], [
            'name' => $owner->name, 'email' => $owner->email, 'phone' => '0990000000', 'address' => 'Dirección de prueba 123',
        ], ['number' => '4242424242424242', 'expiry_month' => 12, 'expiry_year' => now()->year + 1, 'cvv' => '123'], str_repeat('a', 64));
        $this->actingAs($stranger)->get(route('orders.show', $order))->assertNotFound();
        $this->post(route('orders.cancel', $order), ['confirm_cancel' => 1])->assertNotFound();
        $this->get(route('orders'))->assertOk()->assertDontSee($order->number);
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_profile_does_not_accept_a_role_or_another_email_from_the_browser(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Cliente actualizado', 'phone' => '0990000000', 'address' => 'Dirección de prueba 123',
            'role' => 'admin', 'email' => 'otro@example.invalid', 'is_active' => false,
        ])->assertRedirect(route('profile'));
        $this->assertSame('customer', $user->fresh()->role);
        $this->assertNotSame('otro@example.invalid', $user->fresh()->email);
        $this->assertTrue($user->fresh()->is_active);
        $this->assertSame('Cliente actualizado', $user->fresh()->name);
    }

    private function product(string $name, int $stock): Product
    {
        $slug = 'producto-'.bin2hex(random_bytes(5));
        $category = Category::create(['name' => 'Categoría '.$slug, 'slug' => 'categoria-'.$slug, 'is_active' => true]);
        return Product::create(['category_id' => $category->id, 'name' => $name, 'slug' => $slug, 'sku' => strtoupper($slug), 'description' => 'Descripción del producto de prueba.', 'price_cents' => 1850, 'stock' => $stock, 'is_active' => true, 'low_stock_threshold' => 2, 'image_path' => 'assets/productos/perro-adulto-2kg.jpg']);
    }

    private function checkoutPayload(string $key, string $fingerprint, string $number = '4242424242424242'): array
    {
        return ['checkout_key' => $key, 'quote_fingerprint' => $fingerprint, 'shipping_method' => 'pickup', 'customer_name' => 'Cliente de prueba', 'customer_phone' => '0990000000', 'card_number' => $number, 'card_expiry_month' => 12, 'card_expiry_year' => now()->year + 1, 'card_cvv' => '123', 'accept_simulation' => 1];
    }
}

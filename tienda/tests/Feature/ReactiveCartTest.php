<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ReactiveCartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
    }

    public function test_browser_form_quantity_strings_remain_in_the_cart_after_an_update(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Correa que permanece en el carrito');
        $other = $this->product('Comedero que también permanece');
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => '1']);
        $this->post(route('cart.add', $other), ['quantity' => '3']);

        $this->patch(route('cart.update', $product), ['quantity' => '2'])->assertRedirect(route('cart'));

        $this->assertSame([$product->id => 2, $other->id => 3], session('shop.cart.'.$user->id));
        $this->get(route('cart'))->assertOk()->assertSee($product->name)->assertSee($other->name)
            ->assertViewHas('unitCount', 5)->assertViewHas('subtotalCents', 9250);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_json_cart_mutations_return_authoritative_lines_and_tax_totals_without_redirecting(): void
    {
        $user = User::factory()->create();
        StoreSetting::current()->update(['tax_rate_bps' => 1500]);
        $taxed = $this->product('Correa con IVA');
        $zeroRated = $this->product('Alimento sin IVA', ['price_cents' => 800, 'tax_rate_bps' => 0]);

        $this->actingAs($user)->postJson(route('cart.add', $taxed), ['quantity' => '2'])
            ->assertOk()->assertJsonPath('count', 2)->assertJsonPath('unitCount', 2)
            ->assertJsonPath('lines.0.quantity', 2)->assertJsonPath('lines.0.line_cents', 3700)
            ->assertJsonPath('lines.0.tax_rate_bps', 1500)->assertJsonPath('lines.0.max_quantity', 10)
            ->assertJsonPath('tax_cents', 555)->assertJsonPath('total_cents', 4255)
            ->assertJsonPath('cart_url', route('cart'))->assertHeader('Cache-Control', 'no-store, private');

        $this->postJson(route('cart.add', $zeroRated), ['quantity' => 3])->assertOk()
            ->assertJsonPath('count', 5)->assertJsonCount(2, 'lines')
            ->assertJsonPath('subtotal_cents', 6100)->assertJsonPath('tax_cents', 555)
            ->assertJsonPath('shipping_cents', 0)->assertJsonPath('total_cents', 6655);

        $this->withSession(['shop.checkout.'.$user->id => str_repeat('a', 64)])
            ->patchJson(route('cart.update', $taxed), ['quantity' => '3'])->assertOk()
            ->assertJsonPath('count', 6)->assertJsonPath('subtotal_cents', 7950)
            ->assertJsonPath('tax_cents', 833)->assertJsonPath('total_cents', 8783)
            ->assertJsonPath('lines.1.id', $zeroRated->id)->assertJsonPath('lines.1.quantity', 3)
            ->assertJsonPath('can_checkout', true)->assertSessionMissing('shop.checkout.'.$user->id);

        $state = $this->getJson(route('cart.state'))->assertOk()->assertJsonPath('count', 6)
            ->assertJsonPath('is_empty', false);
        $this->assertStringContainsString('$87.83', $state->json('summary_html'));
        $this->assertStringContainsString($taxed->name, $state->json('cart_html'));
        $this->assertStringContainsString($zeroRated->name, $state->json('cart_html'));

        $this->deleteJson(route('cart.remove', $taxed))->assertOk()->assertJsonPath('count', 3)
            ->assertJsonCount(1, 'lines')->assertJsonPath('lines.0.id', $zeroRated->id)
            ->assertJsonPath('total_cents', 2400);
        $empty = $this->deleteJson(route('cart.remove', $zeroRated))->assertOk()
            ->assertJsonPath('count', 0)->assertJsonCount(0, 'lines')->assertJsonPath('is_empty', true)
            ->assertJsonPath('can_checkout', false);
        $this->assertStringContainsString('Tu carrito está esperando', $empty->json('cart_html'));
        $this->assertSame(10, $taxed->fresh()->stock);
        $this->assertSame(10, $zeroRated->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_invalid_json_quantities_leave_all_cart_lines_unchanged(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Producto de existencias limitadas', ['stock' => 3]);
        $other = $this->product('Otra línea intacta');
        $this->actingAs($user)->postJson(route('cart.add', $product), ['quantity' => '1'])->assertOk();
        $this->postJson(route('cart.add', $other), ['quantity' => '2'])->assertOk();

        foreach ([0, -1, '1.5', '2e0', '+2', true, [], '999999999999999999999', 4] as $quantity) {
            $this->patchJson(route('cart.update', $product), ['quantity' => $quantity])
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
            $this->assertSame([$product->id => 1, $other->id => 2], session('shop.cart.'.$user->id));
        }
        $this->postJson(route('cart.add', $product), ['quantity' => '3'])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->getJson(route('cart.state'))->assertOk()->assertJsonPath('count', 3)
            ->assertJsonPath('lines.0.quantity', 1)->assertJsonPath('lines.1.quantity', 2);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_state_recovers_valid_legacy_strings_and_drops_malformed_entries(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Artículo de un carrito anterior');
        $other = $this->product('Cantidad no válida');
        $this->actingAs($user)->withSession(['shop.cart.'.$user->id => [
            '000'.$product->id => '002', $other->id => true, '0' => 1, '-3' => 1,
            '1.5' => 1, '2e3' => 1, '999999999999999999999999' => 1,
        ]])->getJson(route('cart.state'))->assertOk()->assertJsonCount(1, 'lines')
            ->assertJsonPath('count', 2)->assertJsonPath('lines.0.id', $product->id)
            ->assertJsonPath('lines.0.quantity', 2);
        $this->assertSame([$product->id => 2], session('shop.cart.'.$user->id));
        $this->get(route('checkout'))->assertOk()->assertViewHas('unitCount', 2);
    }

    public function test_json_cart_state_requires_login_and_is_private_to_the_current_account(): void
    {
        $this->getJson(route('cart.state'))->assertUnauthorized();
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $product = $this->product('Artículo privado de Alicia');
        $this->actingAs($alice)->postJson(route('cart.add', $product), ['quantity' => 2])->assertOk();
        $state = $this->actingAs($bob)->getJson(route('cart.state'))->assertOk()
            ->assertJsonPath('count', 0)->assertJsonCount(0, 'lines');
        $this->assertStringNotContainsString($product->name, $state->json('cart_html'));
        $this->deleteJson(route('cart.remove', $product))->assertOk()->assertJsonPath('count', 0);
        $this->actingAs($alice)->getJson(route('cart.state'))->assertOk()->assertJsonPath('count', 2)
            ->assertJsonPath('lines.0.id', $product->id);
    }

    public function test_no_javascript_add_returns_to_the_catalog_or_product_and_rejects_external_redirects(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Producto para seguir comprando');
        $catalogUrl = route('catalog', ['q' => 'collar', 'orden' => 'precio_asc']);
        $productUrl = route('product.show', $product->slug);
        $this->actingAs($user)->from($catalogUrl)->post(route('cart.add', $product), ['quantity' => '1'])
            ->assertRedirect($catalogUrl);
        $this->from($productUrl)->post(route('cart.add', $product), ['quantity' => '1'])
            ->assertRedirect($productUrl);
        foreach (['https://example.invalid/catalogo', 'https://localhost.evil.invalid/catalogo', route('cart')] as $previous) {
            $this->from($previous)->post(route('cart.add', $product), ['quantity' => '1'])->assertRedirect(route('catalog'));
        }
    }

    public function test_deactivated_accounts_receive_a_json_error_and_their_session_is_invalidated(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $product = $this->product('Producto que no puede añadir una cuenta desactivada');
        $this->actingAs($user)->withSession(['shop.cart.'.$user->id => [$product->id => 1]])
            ->postJson(route('cart.add', $product), ['quantity' => 1])->assertForbidden()
            ->assertJsonPath('message', 'Tu cuenta está desactivada. Comunícate con la tienda.')
            ->assertJsonPath('login_url', route('login'))->assertSessionMissing('shop.cart.'.$user->id);
        $this->assertGuest();
        $this->assertSame(10, $product->fresh()->stock);
        $this->getJson(route('cart.state'))->assertUnauthorized();
    }

    public function test_unverified_accounts_receive_a_json_error_without_changing_their_cart(): void
    {
        config(['shop.require_email_verification' => true]);
        $user = User::factory()->unverified()->create();
        $product = $this->product('Producto que espera la verificación');
        $this->actingAs($user)->withSession(['shop.cart.'.$user->id => [$product->id => 1]])
            ->patchJson(route('cart.update', $product), ['quantity' => '2'])->assertForbidden()
            ->assertJsonPath('message', 'Verifica tu correo electrónico antes de continuar comprando.')
            ->assertJsonPath('redirect_url', route('verification.notice'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame([$product->id => 1], session('shop.cart.'.$user->id));
        $this->getJson(route('cart.state'))->assertForbidden()->assertJsonPath('redirect_url', route('verification.notice'));
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_cart_and_checkout_session_operations_share_a_session_lock(): void
    {
        $this->assertTrue(config('session.block'), 'Toda petición web debe compartir el bloqueo para no sobrescribir el carrito.');
        foreach (['cart', 'cart.state', 'cart.add', 'cart.update', 'cart.remove', 'checkout', 'checkout.store'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertSame(60, $route->locksFor(), $name.' debe bloquear la sesión.');
            $this->assertSame(10, $route->waitsFor(), $name.' debe esperar el bloqueo de otra operación.');
        }
    }

    private function product(string $name, array $overrides = []): Product
    {
        $slug = 'reactivo-'.bin2hex(random_bytes(5));
        $category = Category::create(['name' => 'Categoría '.$slug, 'slug' => 'categoria-'.$slug, 'is_active' => true]);
        return Product::create(array_replace([
            'category_id' => $category->id, 'name' => $name, 'slug' => $slug, 'sku' => strtoupper($slug),
            'description' => 'Producto de prueba del carrito.', 'price_cents' => 1850, 'stock' => 10,
            'is_active' => true, 'low_stock_threshold' => 2, 'image_path' => 'assets/productos/perro-adulto-2kg.jpg',
        ], $overrides));
    }
}

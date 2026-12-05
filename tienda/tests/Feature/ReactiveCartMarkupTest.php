<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactiveCartMarkupTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_and_product_detail_offer_visible_quantity_controls_and_async_add_forms(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $this->actingAs($user);

        $this->get(route('catalog'))->assertOk()
            ->assertSee('data-cart-add', false)
            ->assertSee('id="card-quantity-'.$product->id.'"', false)
            ->assertSee('data-quantity-step="-1"', false)
            ->assertSee('data-quantity-step="1"', false)
            ->assertSee('data-cart-count', false)
            ->assertSee('data-cart-notice', false)
            ->assertSee('data-cart-retry', false)
            ->assertSee('js/cart.js?v=', false);

        $this->get(route('product.show', $product->slug))->assertOk()
            ->assertSee('data-cart-add', false)
            ->assertSee('id="product-quantity"', false)
            ->assertSee('max="8"', false);
    }

    public function test_cart_has_stable_live_update_targets_and_update_button_only_as_noscript_fallback(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $this->actingAs($user)->postJson(route('cart.add', $product), ['quantity' => 2])->assertOk();

        $response = $this->get(route('cart'))->assertOk()
            ->assertSee('data-cart-content', false)
            ->assertSee('data-cart-row="'.$product->id.'"', false)
            ->assertSee('data-cart-update', false)
            ->assertSee('data-cart-quantity', false)
            ->assertSee('data-cart-line-price', false)
            ->assertSee('data-cart-summary', false)
            ->assertSee('data-cart-checkout', false)
            ->assertSee('data-cart-field-error', false);

        $htmlWithJavaScript = preg_replace('/<noscript>.*?<\/noscript>/s', '', $response->getContent());
        $this->assertStringNotContainsString('Actualizar cantidad', $htmlWithJavaScript);
        $this->assertMatchesRegularExpression('/<noscript>.*?Actualizar cantidad.*?<\/noscript>/s', $response->getContent());
    }

    public function test_the_store_has_one_floating_cart_with_the_current_unit_count(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $this->actingAs($user)->postJson(route('cart.add', $product), ['quantity' => 3])->assertOk();

        foreach ([route('catalog'), route('product.show', $product->slug), route('cart'), route('about')] as $url) {
            $response = $this->get($url)->assertOk()
                ->assertSee('class="cart-link floating-cart"', false)
                ->assertSee('aria-label="Carrito, 3 unidades"', false)
                ->assertSee('data-cart-floating-status', false)
                ->assertSee('data-cart-count aria-hidden="true">3</span>', false);
            $this->assertSame(1, substr_count($response->getContent(), 'data-cart-link'));
            $this->assertSame(1, substr_count($response->getContent(), 'data-cart-count'));
        }
    }

    public function test_the_empty_cart_remains_accessible_and_guests_do_not_see_the_floating_cart(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertDontSee('floating-cart', false)
            ->assertDontSee('data-cart-link', false);

        $this->actingAs(User::factory()->create())->get(route('catalog'))->assertOk()
            ->assertSee('class="cart-link floating-cart"', false)
            ->assertSee('aria-label="Carrito, 0 unidades"', false)
            ->assertSee('data-cart-count aria-hidden="true">0</span>', false);
    }

    private function product(): Product
    {
        $category = Category::create(['name' => 'Accesorios', 'slug' => 'accesorios-reactivos', 'is_active' => true]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Pelota de prueba',
            'slug' => 'pelota-reactiva',
            'sku' => 'REACTIVE-01',
            'description' => 'Una pelota para probar las cantidades del carrito.',
            'price_cents' => 1200,
            'stock' => 8,
            'is_active' => true,
            'low_stock_threshold' => 2,
            'image_path' => 'assets/productos/pelota.jpg',
        ]);
    }
}

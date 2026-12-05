<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CatalogQuantityTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_outside_the_cart_start_at_zero_with_automatic_quantity_controls(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $this->actingAs($user);

        $catalog = $this->get(route('catalog'))->assertOk()->assertViewHas('cartQuantities', []);
        $this->assertSelectorQuantity($catalog, 'card-quantity-'.$product->id, 0);
        $this->assertAutomaticSelection($catalog, $product);

        $detail = $this->get(route('product.show', $product->slug))->assertOk()->assertViewHas('cartQuantities', []);
        $this->assertSelectorQuantity($detail, 'product-quantity', 0);
        $this->assertAutomaticSelection($detail, $product);
    }

    public function test_total_selections_are_idempotent_and_catalog_reflects_cart_updates_and_removals(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $other = $this->product('Otro artículo');
        $this->actingAs($user);

        foreach ([3, 3, 5] as $quantity) {
            $this->postJson(route('cart.add', $product), ['quantity' => (string) $quantity, 'quantity_mode' => 'total'])
                ->assertOk()->assertJsonPath('count', $quantity)->assertJsonPath('lines.0.quantity', $quantity);
            $catalog = $this->get(route('catalog'))->assertOk()
                ->assertViewHas('cartQuantities', [$product->id => $quantity]);
            $this->assertSelectorQuantity($catalog, 'card-quantity-'.$product->id, $quantity);
            $this->assertSelectorQuantity($catalog, 'card-quantity-'.$other->id, 0);
            $detail = $this->get(route('product.show', $product->slug))->assertOk();
            $this->assertSelectorQuantity($detail, 'product-quantity', $quantity);
        }

        $this->patchJson(route('cart.update', $product), ['quantity' => '2'])->assertOk()->assertJsonPath('count', 2);
        $catalog = $this->get(route('catalog'))->assertOk()->assertViewHas('cartQuantities', [$product->id => 2]);
        $this->assertSelectorQuantity($catalog, 'card-quantity-'.$product->id, 2);

        $this->deleteJson(route('cart.remove', $product))->assertOk()->assertJsonPath('count', 0);
        $catalog = $this->get(route('catalog'))->assertOk()->assertViewHas('cartQuantities', []);
        $this->assertSelectorQuantity($catalog, 'card-quantity-'.$product->id, 0);
        $this->assertAutomaticSelection($catalog, $product);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_invalid_modes_and_unavailable_totals_preserve_the_previous_cart(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $this->actingAs($user)->postJson(route('cart.add', $product), ['quantity' => '2', 'quantity_mode' => 'total'])
            ->assertOk();

        foreach ([-1, 11, 1000, '1.5', [], true] as $quantity) {
            $this->postJson(route('cart.add', $product), ['quantity' => $quantity, 'quantity_mode' => 'total'])
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
            $this->assertSame([$product->id => 2], session('shop.cart.'.$user->id));
        }
        foreach (['increment', '', null, []] as $mode) {
            $this->postJson(route('cart.add', $product), ['quantity' => 3, 'quantity_mode' => $mode])
                ->assertUnprocessable()->assertJsonValidationErrors('quantity_mode');
            $this->assertSame([$product->id => 2], session('shop.cart.'.$user->id));
        }
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_catalog_quantities_are_private_and_legacy_digit_strings_are_read_without_mutation(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $product = $this->product();
        $legacy = ['000'.$product->id => '002'];
        $this->actingAs($alice)->withSession(['shop.cart.'.$alice->id => $legacy]);

        $catalog = $this->get(route('catalog'))->assertOk()->assertViewHas('cartQuantities', [$product->id => 2]);
        $this->assertSelectorQuantity($catalog, 'card-quantity-'.$product->id, 2);
        $detail = $this->get(route('product.show', $product->slug))->assertOk();
        $this->assertSelectorQuantity($detail, 'product-quantity', 2);
        $this->assertSame($legacy, session('shop.cart.'.$alice->id));

        $catalog = $this->actingAs($bob)->get(route('catalog'))->assertOk()->assertViewHas('cartQuantities', []);
        $this->assertSelectorQuantity($catalog, 'card-quantity-'.$product->id, 0);
        $this->assertSame($legacy, session('shop.cart.'.$alice->id));
    }

    public function test_total_selection_works_without_javascript_and_the_existing_increment_contract_is_preserved(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $this->actingAs($user);
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->from(route('catalog'))->post(route('cart.add', $product), ['quantity' => '3', 'quantity_mode' => 'total'])
                ->assertRedirect(route('catalog'));
            $this->assertSame([$product->id => 3], session('shop.cart.'.$user->id));
        }
        $this->postJson(route('cart.add', $product), ['quantity' => '2'])->assertOk()
            ->assertJsonPath('count', 5)->assertJsonPath('lines.0.quantity', 5);
    }

    private function assertSelectorQuantity(TestResponse $response, string $id, int $quantity): void
    {
        $this->assertSame(1, preg_match('/<input\b[^>]*\bid="'.preg_quote($id, '/').'"[^>]*>/s', $response->getContent(), $matches));
        $this->assertStringContainsString('min="0"', $matches[0]);
        $this->assertStringContainsString('value="'.$quantity.'"', $matches[0]);
    }

    private function assertAutomaticSelection(TestResponse $response, Product $product): void
    {
        $this->assertSame(1, preg_match('/<form\b[^>]*data-cart-add\b[^>]*data-product-id="'.$product->id.'"[^>]*>(.*?)<\/form>/s', $response->getContent(), $matches));
        $htmlWithJavaScript = preg_replace('/<noscript>.*?<\/noscript>/s', '', $matches[1]);
        $this->assertDoesNotMatchRegularExpression('/<button\b[^>]*type="submit"/', $htmlWithJavaScript);
        $this->assertStringContainsString('Cambia la cantidad; se guarda automáticamente.', $htmlWithJavaScript);
        $this->assertMatchesRegularExpression('/<noscript>.*?Guardar cantidad en carrito.*?<\/noscript>/s', $matches[1]);
    }

    private function product(string $name = 'Pelota con cantidad recordada'): Product
    {
        $slug = 'cantidad-'.bin2hex(random_bytes(5));
        $category = Category::create(['name' => 'Categoría '.$slug, 'slug' => $slug, 'is_active' => true]);
        return Product::create([
            'category_id' => $category->id, 'name' => $name, 'slug' => $slug, 'sku' => strtoupper($slug),
            'description' => 'Artículo para comprobar la selección del catálogo.', 'price_cents' => 1200,
            'stock' => 10, 'is_active' => true, 'low_stock_threshold' => 2,
            'image_path' => 'assets/productos/pelota.jpg',
        ]);
    }
}

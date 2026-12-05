<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ZeroQuantityCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_zero_from_the_catalog_removes_only_that_line_and_recalculates_the_quote(): void
    {
        $user = User::factory()->create();
        StoreSetting::current()->update(['tax_rate_bps' => 1500]);
        $taxed = $this->product('Pelota con IVA');
        $food = $this->product('Alimento sin IVA', ['price_cents' => 800, 'tax_rate_bps' => 0]);
        $this->actingAs($user)->postJson(route('cart.add', $taxed), ['quantity' => 2, 'quantity_mode' => 'total'])->assertOk();
        $this->postJson(route('cart.add', $food), ['quantity' => 3, 'quantity_mode' => 'total'])->assertOk();

        $this->withSession(['shop.checkout.'.$user->id => str_repeat('a', 64)])
            ->postJson(route('cart.add', $taxed), ['quantity' => '0', 'quantity_mode' => 'total'])
            ->assertOk()->assertJsonPath('count', 3)->assertJsonCount(1, 'lines')
            ->assertJsonPath('lines.0.id', $food->id)->assertJsonPath('lines.0.quantity', 3)
            ->assertJsonPath('subtotal_cents', 2400)->assertJsonPath('tax_cents', 0)
            ->assertJsonPath('total_cents', 2400)->assertSessionMissing('shop.checkout.'.$user->id);
        $this->assertSame([$food->id => 3], session('shop.cart.'.$user->id));
        $this->postJson(route('cart.add', $taxed), ['quantity' => 0, 'quantity_mode' => 'total'])
            ->assertOk()->assertJsonPath('count', 3)->assertJsonCount(1, 'lines');
        $this->assertSame(10, $taxed->fresh()->stock);
        $this->assertSame(10, $food->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_zero_in_the_cart_removes_the_last_line_and_is_safe_to_repeat(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Último producto');
        $this->actingAs($user)->postJson(route('cart.add', $product), ['quantity' => 2])->assertOk();

        foreach (['0', 0, '000'] as $zero) {
            $empty = $this->withSession(['shop.checkout.'.$user->id => str_repeat('b', 64)])
                ->patchJson(route('cart.update', $product), ['quantity' => $zero])->assertOk()
                ->assertJsonPath('count', 0)->assertJsonCount(0, 'lines')->assertJsonPath('is_empty', true)
                ->assertJsonPath('can_checkout', false)->assertSessionMissing('shop.checkout.'.$user->id);
            $this->assertStringContainsString('Tu carrito está esperando', $empty->json('cart_html'));
            $this->assertSame([], session('shop.cart.'.$user->id));
        }
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_zero_can_remove_unavailable_products_without_requiring_stock_or_an_active_category(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Producto sin disponibilidad', ['stock' => 0, 'is_active' => false]);
        $product->category->update(['is_active' => false]);
        $other = $this->product('Producto que permanece');
        $this->actingAs($user);

        foreach (['catalog', 'cart'] as $source) {
            $this->withSession(['shop.cart.'.$user->id => [$product->id => 4, $other->id => 2]]);
            $response = $source === 'catalog'
                ? $this->postJson(route('cart.add', $product), ['quantity' => '0', 'quantity_mode' => 'total'])
                : $this->patchJson(route('cart.update', $product), ['quantity' => '0']);
            $response->assertOk()->assertJsonPath('count', 2)->assertJsonCount(1, 'lines')
                ->assertJsonPath('lines.0.id', $other->id)->assertJsonPath('lines.0.quantity', 2);
            $this->assertSame([$other->id => 2], session('shop.cart.'.$user->id));
        }
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(10, $other->fresh()->stock);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_malformed_zero_values_and_zero_increment_requests_cannot_change_the_cart(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Cantidad segura');
        $this->actingAs($user)->postJson(route('cart.add', $product), ['quantity' => 2])->assertOk();
        foreach ([-1, '-0', '+0', '0.0', '0e0', true, false, [], null, ''] as $quantity) {
            $this->postJson(route('cart.add', $product), ['quantity' => $quantity, 'quantity_mode' => 'total'])
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
            $this->patchJson(route('cart.update', $product), ['quantity' => $quantity])
                ->assertUnprocessable()->assertJsonValidationErrors('quantity');
            $this->assertSame([$product->id => 2], session('shop.cart.'.$user->id));
        }
        $this->postJson(route('cart.add', $product), ['quantity' => 0])->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
        $this->assertSame([$product->id => 2], session('shop.cart.'.$user->id));
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_zero_removals_without_javascript_keep_the_expected_return_page(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Producto para formularios');
        $this->actingAs($user)->post(route('cart.add', $product), ['quantity' => 2]);
        $catalog = route('catalog', ['categoria' => $product->category_id]);
        $this->from($catalog)->post(route('cart.add', $product), ['quantity' => '0', 'quantity_mode' => 'total'])
            ->assertRedirect($catalog)->assertSessionHas('status', 'Retiramos el artículo de tu carrito.');
        $this->assertSame([], session('shop.cart.'.$user->id));
        $this->post(route('cart.add', $product), ['quantity' => 1]);
        $this->patch(route('cart.update', $product), ['quantity' => '0'])
            ->assertRedirect(route('cart'))->assertSessionHas('status', 'Retiramos el artículo de tu carrito.');
        $this->assertSame([], session('shop.cart.'.$user->id));
    }

    public function test_removing_an_absent_product_with_zero_never_changes_another_accounts_cart(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $product = $this->product('Artículo de Alicia');
        $other = $this->product('Artículo de Bob');
        $this->actingAs($alice)->postJson(route('cart.add', $product), ['quantity' => 3])->assertOk();
        $this->actingAs($bob)->postJson(route('cart.add', $other), ['quantity' => 2])->assertOk();
        $this->postJson(route('cart.add', $product), ['quantity' => 0, 'quantity_mode' => 'total'])
            ->assertOk()->assertJsonPath('count', 2)->assertJsonPath('lines.0.id', $other->id);
        $this->patchJson(route('cart.update', $product), ['quantity' => 0])
            ->assertOk()->assertJsonPath('count', 2)->assertJsonPath('lines.0.id', $other->id);
        $this->assertSame([$product->id => 3], session('shop.cart.'.$alice->id));
        $this->assertSame([$other->id => 2], session('shop.cart.'.$bob->id));
    }

    private function product(string $name, array $overrides = []): Product
    {
        $slug = 'cero-'.bin2hex(random_bytes(5));
        $category = Category::create(['name' => 'Categoría '.$slug, 'slug' => $slug, 'is_active' => true]);
        return Product::create(array_replace([
            'category_id' => $category->id, 'name' => $name, 'slug' => $slug, 'sku' => strtoupper($slug),
            'price_cents' => 1200, 'stock' => 10, 'is_active' => true, 'tax_rate_bps' => null,
            'low_stock_threshold' => 2, 'image_path' => 'assets/productos/pelota.jpg',
        ], $overrides));
    }
}

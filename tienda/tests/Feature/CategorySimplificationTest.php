<?php

namespace Tests\Feature;

use App\Models\{Category, InventoryMovement, Order, Product, User};
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategorySimplificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_flattening_preserves_hidden_categories_products_inventory_and_orders(): void
    {
        $activeCatalog = DB::table('catalogs')->insertGetId(['name' => 'Anterior visible', 'slug' => 'anterior-visible', 'is_active' => true]);
        $inactiveCatalog = DB::table('catalogs')->insertGetId(['name' => 'Anterior oculto', 'slug' => 'anterior-oculto', 'is_active' => false]);
        $visible = Category::create(['catalog_id' => $activeCatalog, 'name' => 'Alimentos', 'slug' => 'alimentos', 'is_active' => true]);
        $hidden = Category::create(['catalog_id' => $inactiveCatalog, 'name' => 'Accesorios', 'slug' => 'accesorios', 'is_active' => true]);
        $alreadyHidden = Category::create(['catalog_id' => $activeCatalog, 'name' => 'Paseos', 'slug' => 'paseos', 'is_active' => false]);
        $standalone = Category::create(['name' => 'Juguetes', 'slug' => 'juguetes', 'is_active' => true]);
        foreach ([$visible, $hidden, $alreadyHidden, $standalone] as $category) {
            Product::create(['category_id' => $category->id, 'name' => 'Producto '.$category->name, 'sku' => $category->slug,
                'slug' => $category->slug, 'price_cents' => 450, 'stock' => 8, 'is_active' => true]);
        }
        $user = User::factory()->create();
        app(CheckoutService::class)->checkout($user, [Product::where('category_id', $visible->id)->value('id') => 1],
            ['name' => $user->name, 'email' => $user->email, 'phone' => '0990000000', 'address' => 'Dirección de prueba 123'],
            ['number' => '4242424242424242', 'expiry' => '12/'.(now()->year + 1), 'cvv' => '123'], str_repeat('f', 64));
        $productsBefore = Product::orderBy('id')->get()->toArray();
        $ordersBefore = Order::with('items')->get()->toArray();
        $movementsBefore = InventoryMovement::all()->toArray();

        $migration = require database_path('migrations/2026_12_05_000020_flatten_product_categories.php');
        $migration->up();

        $this->assertTrue($visible->fresh()->is_active);
        $this->assertFalse($hidden->fresh()->is_active);
        $this->assertFalse($alreadyHidden->fresh()->is_active);
        $this->assertTrue($standalone->fresh()->is_active);
        $this->assertSame([$visible->id, $standalone->id], Product::available()->orderBy('category_id')->pluck('category_id')->all());
        $this->assertSame($productsBefore, Product::orderBy('id')->get()->toArray());
        $this->assertSame($ordersBefore, Order::with('items')->get()->toArray());
        $this->assertSame($movementsBefore, InventoryMovement::all()->toArray());
        $this->assertSame(2, DB::table('catalogs')->count());

        // Once migrated, the owner controls visibility directly from the category.
        $hidden->refresh()->update(['is_active' => true]);
        $this->assertTrue(Product::available()->where('category_id', $hidden->id)->exists());
    }
}

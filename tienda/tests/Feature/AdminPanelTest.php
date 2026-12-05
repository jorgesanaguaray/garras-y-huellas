<?php

namespace Tests\Feature;

use App\Filament\Resources\AdministratorResource;
use App\Filament\Resources\CustomerResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\CatalogResource\Pages\ManageCatalogs;
use App\Filament\Resources\CategoryResource\Pages\ManageCategories;
use App\Filament\Resources\ProductResource\Pages\ManageProducts;
use App\Filament\Resources\OrderResource\Pages\ManageOrders;
use App\Filament\Resources\EmailDeliveryResource\Pages\ManageEmailDeliveries;
use App\Filament\Resources\AdministratorResource\Pages\ManageAdministrators;
use App\Models\{AuditEvent, Catalog, Category, EmailDelivery, InventoryMovement, Product, StoreSetting, User};
use App\Services\CheckoutService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        StoreSetting::current();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);
        return $admin;
    }

    private function category(): Category
    {
        $catalog = Catalog::create(['name' => 'Mascotas', 'slug' => 'mascotas', 'is_active' => true]);
        return Category::create(['catalog_id' => $catalog->id, 'name' => 'Accesorios', 'slug' => 'accesorios', 'is_active' => true]);
    }

    private function product(int $stock = 8): Product
    {
        return Product::create(['category_id' => $this->category()->id, 'name' => 'Pelota', 'slug' => 'pelota',
            'sku' => 'PEL-001', 'description' => 'Pelota para perros', 'price_cents' => 575, 'stock' => $stock,
            'low_stock_threshold' => 5, 'is_active' => true, 'image_path' => 'assets/productos/pelota-juego.jpg']);
    }

    public function test_customer_and_inactive_admin_cannot_open_commercial_panel(): void
    {
        foreach ([['role' => 'customer', 'is_active' => true], ['role' => 'admin', 'is_active' => false]] as $attributes) {
            $this->actingAs(User::factory()->create($attributes));
            foreach (['', '/productos', '/pedidos', '/clientes', '/administradores', '/correos', '/actividad'] as $path) {
                $this->get('/admin' . $path)->assertForbidden();
            }
            $this->assertFalse(ProductResource::canViewAny());
            $this->assertFalse(AdministratorResource::canCreate());
        }
    }

    public function test_active_admin_can_open_every_panel_section(): void
    {
        $this->admin();
        $this->product();
        foreach (['', '/catalogos', '/categorias', '/productos', '/pedidos', '/clientes', '/administradores',
                  '/movimientos-inventario', '/pagos-de-prueba', '/correos', '/actividad', '/mi-tienda'] as $path) {
            $this->get('/admin' . $path)->assertOk();
        }
    }

    public function test_catalog_and_category_are_created_through_panel_forms(): void
    {
        $this->admin();
        Livewire::test(ManageCatalogs::class)->callAction(TestAction::make('create'), data: [
            'name' => 'Paseos', 'description' => 'Productos para salir', 'sort_order' => 2, 'is_active' => true,
        ])->assertHasNoActionErrors();
        $catalog = Catalog::where('name', 'Paseos')->firstOrFail();
        Livewire::test(ManageCategories::class)->callAction(TestAction::make('create'), data: [
            'name' => 'Correas', 'catalog_id' => $catalog->id, 'description' => 'Correas de paseo', 'is_active' => true,
        ])->assertHasNoActionErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Correas', 'catalog_id' => $catalog->id]);
        $this->assertDatabaseHas('audit_events', ['event' => 'admin.created']);
    }

    public function test_product_panel_creates_price_and_stock_history_without_accepting_direct_stock_edits(): void
    {
        $admin = $this->admin();
        $category = $this->category();
        $data = ['name' => 'Comedero', 'category_id' => $category->id, 'sku' => 'COM-001',
            'price' => '12,34', 'description' => 'Comedero para mascotas', 'initial_stock' => 7,
            'low_stock_threshold' => 2, 'is_active' => true];
        Livewire::test(ManageProducts::class)->callAction(TestAction::make('create'), data: $data)->assertHasNoActionErrors();
        $product = Product::where('sku', 'COM-001')->firstOrFail();
        $this->assertSame(1234, $product->price_cents);
        $this->assertSame(7, $product->stock);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'quantity' => 7, 'user_id' => $admin->id]);
        Livewire::test(ManageProducts::class)->callAction(TestAction::make('edit')->table($product), data: [
            ...$data, 'price' => '13.25', 'stock' => 999, 'initial_stock' => 999,
        ])->assertHasNoActionErrors();
        $this->assertSame(7, $product->refresh()->stock);
        $this->assertSame(1325, $product->price_cents);
        $this->assertSame(1, InventoryMovement::where('product_id', $product->id)->count());
    }

    public function test_stock_adjustment_requires_reason_and_is_audited(): void
    {
        $this->admin();
        $product = $this->product();
        Livewire::test(ManageProducts::class)->callAction(TestAction::make('adjust_stock')->table($product), data: [
            'new_stock' => 15, 'reason' => '',
        ])->assertHasActionErrors(['reason' => 'required']);
        $this->assertSame(8, $product->refresh()->stock);
        Livewire::test(ManageProducts::class)->callAction(TestAction::make('adjust_stock')->table($product), data: [
            'new_stock' => 15, 'reason' => 'Recepción de mercadería',
        ])->assertHasNoActionErrors();
        $this->assertSame(15, $product->refresh()->stock);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'before_stock' => 8, 'after_stock' => 15, 'reason' => 'Recepción de mercadería']);
        $this->assertDatabaseHas('audit_events', ['event' => 'inventory.adjusted']);
    }

    public function test_panel_order_transition_uses_service_and_returns_stock_on_cancel(): void
    {
        $product = $this->product(8);
        $customer = User::factory()->create();
        $order = app(CheckoutService::class)->checkout($customer, [$product->id => 2], [
            'name' => 'Cliente de prueba', 'email' => $customer->email, 'phone' => '0990000000', 'address' => 'Dirección ficticia de prueba',
        ], ['number' => '4242424242424242', 'expiry' => '12/' . (now()->year + 1), 'cvv' => '123'], Str::random(40));
        $this->admin();
        Livewire::test(ManageOrders::class)->callAction(TestAction::make('change_status')->table($order), data: ['status' => 'cancelled'])->assertHasNoActionErrors();
        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame(8, $product->refresh()->stock);
        $this->assertDatabaseHas('inventory_movements', ['order_id' => $order->id, 'type' => 'return', 'quantity' => 2]);
    }

    public function test_customer_edit_cannot_promote_role_or_mark_email_as_verified(): void
    {
        $this->admin();
        $customer = User::factory()->unverified()->create();
        CustomerResource::saveRecord($customer, ['name' => 'Nombre actualizado', 'email' => $customer->email,
            'phone' => '0990000000', 'address' => 'Dirección ficticia', 'is_active' => true,
            'role' => 'admin', 'email_verified_at' => now()]);
        $this->assertSame('customer', $customer->refresh()->role);
        $this->assertNull($customer->email_verified_at);
        $this->assertFalse(CustomerResource::canDelete($customer));
    }

    public function test_admin_creation_is_authorized_and_self_deactivation_is_rejected(): void
    {
        $admin = $this->admin();
        Livewire::test(ManageAdministrators::class)->callAction(TestAction::make('create'), data: [
            'name' => 'Administrador de prueba', 'email' => 'admin-panel@example.invalid', 'phone' => '0990000000',
            'password' => 'ClavePrivada123', 'password_confirmation' => 'ClavePrivada123', 'is_active' => true,
        ])->assertHasNoActionErrors();
        $this->assertDatabaseHas('users', ['email' => 'admin-panel@example.invalid', 'role' => 'admin']);
        $this->assertDatabaseHas('audit_events', ['event' => 'admin.invited']);
        $this->expectException(ValidationException::class);
        AdministratorResource::saveRecord($admin, ['name' => $admin->name, 'email' => $admin->email, 'is_active' => false]);
    }

    public function test_mail_panel_does_not_render_secret_payload_or_enable_send_when_disabled(): void
    {
        $this->admin();
        $email = EmailDelivery::create(['kind' => 'verification', 'recipient' => 'cliente@example.invalid', 'subject' => 'Confirma tu cuenta',
            'status' => 'disabled', 'attempts' => 0, 'idempotency_key' => Str::random(40), 'payload' => ['url' => 'https://example.invalid/token-secreto-no-visible']]);
        Livewire::test(ManageEmailDeliveries::class)->callAction(TestAction::make('view')->table($email))
            ->assertSee('Confirma tu cuenta')->assertDontSee('token-secreto-no-visible');
        $this->get('/admin/correos')->assertSee('El envío de correos está desactivado')->assertDontSee('Reintentar envío');
    }
}

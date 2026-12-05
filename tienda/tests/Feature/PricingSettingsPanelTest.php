<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource\Pages\ManageOrders;
use App\Filament\Resources\ProductResource\Pages\ManageProducts;
use App\Filament\Resources\StoreSettingResource\Pages\ManageStoreSettings;
use App\Models\{Category, Order, Product, StoreSetting, User};
use App\Services\CheckoutService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PricingSettingsPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));
        StoreSetting::current();
    }

    private function settingsData(array $extra = []): array
    {
        return array_merge([
            'name' => 'Tienda de prueba', 'tax_rate' => '15.00', 'pickup_enabled' => true,
            'local_delivery_enabled' => true, 'national_delivery_enabled' => true,
            'local_shipping_price' => '3.00', 'national_shipping_price' => '5.00',
            'free_shipping_from' => null, 'local_delivery_estimate' => '1 a 2 días laborables',
            'national_delivery_estimate' => '3 a 5 días laborables',
        ], $extra);
    }

    private function product(array $extra = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'accesorios-panel'], ['name' => 'Accesorios', 'is_active' => true]);
        return Product::create(array_merge(['category_id' => $category->id, 'name' => 'Pelota de prueba',
            'slug' => Str::random(12), 'sku' => Str::random(12), 'price_cents' => 575, 'stock' => 10,
            'description' => 'Pelota para validar precios e IVA.', 'is_active' => true], $extra));
    }

    public function test_owner_can_set_exact_tax_and_delivery_amounts_from_the_panel(): void
    {
        $settings = StoreSetting::current();
        Livewire::test(ManageStoreSettings::class)->callAction(TestAction::make('edit')->table($settings), data: $this->settingsData([
            'tax_rate' => '12,35', 'local_shipping_price' => '3,45', 'national_shipping_price' => '5.67',
            'free_shipping_from' => '50,01', 'national_delivery_enabled' => false,
        ]))->assertHasNoActionErrors();
        $settings->refresh();
        $this->assertSame(1235, $settings->tax_rate_bps);
        $this->assertSame(345, $settings->local_shipping_cents);
        $this->assertSame(567, $settings->national_shipping_cents);
        $this->assertSame(5001, $settings->free_shipping_from_cents);
        $this->assertTrue($settings->pickup_enabled);
        $this->assertFalse($settings->national_delivery_enabled);
        $this->assertDatabaseHas('audit_events', ['event' => 'admin.updated', 'subject_id' => $settings->id]);

        Livewire::test(ManageStoreSettings::class)->callAction(TestAction::make('edit')->table($settings), data: $this->settingsData([
            'tax_rate' => '0', 'local_shipping_price' => '0', 'free_shipping_from' => '',
        ]))->assertHasNoActionErrors();
        $this->assertSame(0, $settings->refresh()->tax_rate_bps);
        $this->assertSame(0, $settings->local_shipping_cents);
        $this->assertNull($settings->free_shipping_from_cents);
    }

    public function test_owner_cannot_disable_every_delivery_option_or_store_invalid_prices(): void
    {
        $settings = StoreSetting::current();
        Livewire::test(ManageStoreSettings::class)->callAction(TestAction::make('edit')->table($settings), data: $this->settingsData([
            'pickup_enabled' => false, 'local_delivery_enabled' => false, 'national_delivery_enabled' => false,
        ]))->assertHasActionErrors(['pickup_enabled']);
        $this->assertTrue($settings->refresh()->pickup_enabled);
        $this->assertTrue($settings->local_delivery_enabled);
        $this->assertTrue($settings->national_delivery_enabled);

        Livewire::test(ManageStoreSettings::class)->callAction(TestAction::make('edit')->table($settings), data: $this->settingsData([
            'tax_rate' => '100.01',
        ]))->assertHasActionErrors(['tax_rate']);
        Livewire::test(ManageStoreSettings::class)->callAction(TestAction::make('edit')->table($settings), data: $this->settingsData([
            'local_shipping_price' => '3.001',
        ]))->assertHasActionErrors(['local_shipping_price']);
        $this->assertSame(1500, $settings->refresh()->tax_rate_bps);
        $this->assertSame(300, $settings->local_shipping_cents);
    }

    public function test_owner_can_set_zero_tax_or_use_the_store_rate_without_changing_stock(): void
    {
        $product = $this->product();
        $data = ['name' => $product->name, 'category_id' => $product->category_id, 'sku' => $product->sku,
            'description' => $product->description, 'price' => '5.75', 'low_stock_threshold' => 5,
            'is_active' => true, 'tax_rate_bps' => 0];
        Livewire::test(ManageProducts::class)->callAction(TestAction::make('edit')->table($product), data: $data)->assertHasNoActionErrors();
        $this->assertSame(0, $product->refresh()->tax_rate_bps);
        $this->assertSame(575, $product->price_cents);
        $this->assertSame(10, $product->stock);
        $this->assertSame('IVA 0%', $product->tax_rate_label);

        Livewire::test(ManageProducts::class)->callAction(TestAction::make('edit')->table($product), data: [...$data, 'tax_rate_bps' => null])->assertHasNoActionErrors();
        $this->assertNull($product->refresh()->tax_rate_bps);
        $this->assertSame('IVA 15% · general', $product->tax_rate_label);
    }

    public function test_order_panel_keeps_saved_tax_delivery_and_historical_receipts(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        $order = app(CheckoutService::class)->checkout($customer, [$product->id => 1], [
            'name' => 'Cliente de prueba', 'email' => $customer->email, 'phone' => '0990000000', 'address' => 'Dirección ficticia de prueba',
        ], ['number' => '4242424242424242', 'expiry' => '12/'.(now()->year + 1), 'cvv' => '123'], Str::random(40), [
            'shipping_method' => 'national', 'shipping_city' => 'Ciudad de prueba', 'shipping_province' => 'Provincia de prueba', 'delivery_notes' => 'Referencia de prueba',
        ]);
        StoreSetting::current()->update(['tax_rate_bps' => 0, 'national_shipping_cents' => 9900]);
        $currentView = Livewire::test(ManageOrders::class)->mountAction(TestAction::make('view')->table($order))
            ->assertActionMounted(TestAction::make('view')->table($order));
        // Filament 5 sends action modals as partials rather than in the page HTML.
        // Render the mounted schema, which is the content used by the actual modal.
        $schemaName = $currentView->instance()->getMountedActionSchemaName();
        $modalHtml = $currentView->instance()->{$schemaName}->toHtml();
        foreach (['Envío nacional', 'Ciudad de prueba', 'Provincia de prueba', 'Referencia de prueba', '$0.86', '$5.00', '$11.61'] as $expected) {
            $this->assertStringContainsString($expected, $modalHtml);
        }
        $this->assertSame(86, $order->refresh()->tax_cents);
        $this->assertSame(500, $order->shipping_cents);
        $this->assertSame(1161, $order->total_cents);

        $old = Order::create(['user_id' => $customer->id, 'number' => 'ANTERIOR-001', 'checkout_key' => Str::random(40),
            'customer_name' => 'Cliente anterior', 'customer_email' => $customer->email, 'customer_phone' => '0990000000',
            'shipping_address' => 'Dirección anterior', 'subtotal_cents' => 1000, 'shipping_cents' => 0, 'total_cents' => 1000, 'pricing_version' => 1]);
        $historicalView = Livewire::test(ManageOrders::class)->mountAction(TestAction::make('view')->table($old))
            ->assertActionMounted(TestAction::make('view')->table($old));
        $schemaName = $historicalView->instance()->getMountedActionSchemaName();
        $modalHtml = $historicalView->instance()->{$schemaName}->toHtml();
        foreach (['No registrado', 'El IVA no estaba desglosado', '$10.00'] as $expected) {
            $this->assertStringContainsString($expected, $modalHtml);
        }
        $this->assertSame(1000, $old->refresh()->total_cents);
    }

    public function test_product_export_contains_human_tax_labels_and_base_price(): void
    {
        $this->product(['tax_rate_bps' => 0]);
        $component = Livewire::test(ManageProducts::class)->callAction(TestAction::make('export_csv'))
            ->assertHasNoActionErrors()->assertFileDownloaded('productos-'.now()->format('Ymd').'.csv');
        $csv = base64_decode($component->effects['download']['content']);
        $this->assertStringContainsString('Precio base sin IVA USD', $csv);
        $this->assertStringContainsString('IVA 0%', $csv);
        $this->assertStringContainsString('$5.75', $csv);
    }
}

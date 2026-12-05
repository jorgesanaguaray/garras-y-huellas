<?php

namespace Tests\Feature;

use App\Mail\StoreMessage;
use App\Models\{Category, EmailDelivery, Order, Product, StoreSetting, User};
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Mail, Queue};
use Tests\TestCase;

class PurchaseReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_prepared_receipt_uses_saved_tax_and_shipping_without_sending_real_mail(): void
    {
        Queue::fake();
        Mail::fake();
        config(['shop.mail_enabled' => true]);
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Juguetes', 'slug' => 'juguetes', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Pelota de prueba', 'slug' => 'pelota', 'sku' => 'RECIBO-1', 'price_cents' => 575, 'stock' => 3, 'is_active' => true]);
        $order = app(CheckoutService::class)->checkout($user, [$product->id => 1],
            ['name' => $user->name, 'email' => $user->email, 'phone' => '0990000000', 'address' => 'Dirección ficticia 123'],
            ['number' => '4242424242424242', 'expiry' => '12/'.(now()->year + 1), 'cvv' => '123'], str_repeat('e', 64),
            ['shipping_method' => 'local', 'shipping_city' => 'Ciudad de prueba', 'shipping_province' => 'Provincia de prueba']);
        $delivery = EmailDelivery::where('order_id', $order->id)->sole();
        StoreSetting::current()->update(['tax_rate_bps' => 1300, 'local_shipping_cents' => 999]);
        $product->update(['price_cents' => 9999]);
        $html = (new StoreMessage($delivery->subject, $delivery->payload))->render();
        foreach ([$order->number, 'Pelota de prueba', '$5.75', '$0.86', '$3.00', '$9.61', 'Envío local'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('4242424242424242', $html);
        Mail::assertNothingSent();
    }

    public function test_legacy_order_receipt_does_not_invent_a_tax_breakdown(): void
    {
        Queue::fake();
        Mail::fake();
        config(['shop.mail_enabled' => true]);
        $user = User::factory()->create();
        $order = Order::create(['user_id' => $user->id, 'number' => 'HISTORICO-1', 'checkout_key' => str_repeat('h', 64),
            'customer_name' => $user->name, 'customer_email' => $user->email, 'customer_phone' => '0990000000',
            'subtotal_cents' => 500, 'shipping_cents' => 0, 'total_cents' => 500, 'status' => 'confirmed', 'pricing_version' => 1]);
        app(\App\Services\TransactionalMailService::class)->orderConfirmation($order);
        $delivery = EmailDelivery::where('order_id', $order->id)->sole();
        $html = (new StoreMessage($delivery->subject, $delivery->payload))->render();
        $this->assertStringContainsString('No desglosado en este pedido anterior', $html);
        $this->assertStringContainsString('$5.00', $html);
        Mail::assertNothingSent();
    }
}

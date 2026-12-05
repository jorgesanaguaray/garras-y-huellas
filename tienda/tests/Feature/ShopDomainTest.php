<?php
namespace Tests\Feature;

use App\Models\{AuditEvent, Category, EmailDelivery, InventoryMovement, Order, PaymentAttempt, Product, User};
use App\Services\{CheckoutService, InventoryService, LegacyImportService, OrderService, TransactionalMailService};
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShopDomainTest extends TestCase
{
    use RefreshDatabase;

    private function customer(array $extra=[]): User
    {
        return User::factory()->create(array_merge(['role'=>'customer','is_active'=>true],$extra));
    }
    private function product(int $stock=10,int $price=1850): Product
    {
        $category=Category::firstOrCreate(['slug'=>'alimentos'],['name'=>'Alimentos','is_active'=>true]);
        return Product::create(['category_id'=>$category->id,'name'=>'Alimento','sku'=>'SKU-'.bin2hex(random_bytes(3)),'slug'=>'alimento-'.bin2hex(random_bytes(3)),'price_cents'=>$price,'stock'=>$stock,'is_active'=>true]);
    }
    private function contact(User $user): array { return ['name'=>$user->name,'email'=>$user->email,'phone'=>'0990000000','address'=>'Dirección de prueba número 1']; }
    private function card(bool $approved=true): array { return ['number'=>$approved?'4242424242424242':'4000000000000002','expiry_month'=>'12','expiry_year'=>(string)(now()->year+1),'cvv'=>'123']; }
    private function place(User $user,Product $product,int $quantity=3,?string $key=null): Order
    {
        return app(CheckoutService::class)->checkout($user,[$product->id=>$quantity],$this->contact($user),$this->card(),$key??str_repeat('a',64));
    }

    public function test_approved_purchase_uses_database_prices_and_preserves_historical_items(): void
    {
        config(['shop.mail_enabled'=>false]);
        $u=$this->customer(); $p=$this->product();
        $order=$this->place($u,$p);
        $this->assertSame(5550,$order->subtotal_cents);
        $this->assertSame(833,$order->tax_cents);
        $this->assertSame(6383,$order->total_cents);
        $this->assertSame(7,$p->fresh()->stock);
        $this->assertSame(1,InventoryMovement::where('type','sale')->count());
        $this->assertSame('4242',$order->payment_last_four);
        $this->assertSame(3,$order->items->first()->quantity);
        $p->update(['price_cents'=>9999,'name'=>'Otro nombre']);
        $this->assertSame(1850,$order->items()->first()->unit_price_cents);
        $this->assertSame('Alimento',$order->items()->first()->product_name);
        $this->assertFalse(Schema::hasColumn('orders','card_number'));
        $this->assertFalse(Schema::hasColumn('payment_attempts','cvv'));
        $this->assertStringNotContainsString('4242424242424242',$order->toJson());
    }

    public function test_duplicate_confirmation_returns_same_order_without_reducing_stock_twice(): void
    {
        $u=$this->customer(); $p=$this->product();
        $first=$this->place($u,$p); $second=$this->place($u,$p);
        $this->assertSame($first->id,$second->id);
        $this->assertSame(1,Order::count()); $this->assertSame(1,PaymentAttempt::count());
        $this->assertSame(7,$p->fresh()->stock);
    }

    public function test_declined_card_is_recorded_without_a_purchase_or_stock_change(): void
    {
        $u=$this->customer(); $p=$this->product();
        try { app(CheckoutService::class)->checkout($u,[$p->id=>3],$this->contact($u),$this->card(false),str_repeat('d',64)); $this->fail('Debe rechazar la tarjeta.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('card.number',$e->errors()); }
        $this->assertSame(0,Order::count()); $this->assertSame(10,$p->fresh()->stock);
        $this->assertSame('declined',PaymentAttempt::sole()->status);
        $this->assertSame('0002',PaymentAttempt::sole()->card_last_four);
        $this->assertSame(0,InventoryMovement::count());
    }

    public function test_insufficient_stock_rolls_back_every_purchase_change(): void
    {
        $u=$this->customer(); $p=$this->product(2);
        try { $this->place($u,$p,3); $this->fail('Debe rechazar el stock insuficiente.'); }
        catch (ValidationException $e) { $this->assertArrayHasKey('cart',$e->errors()); }
        $this->assertSame(2,$p->fresh()->stock); $this->assertSame(0,Order::count());
        $this->assertSame(0,PaymentAttempt::count()); $this->assertSame(0,InventoryMovement::count());
    }

    public function test_inactive_category_blocks_even_an_active_product(): void
    {
        $u=$this->customer(); $p=$this->product();
        $p->category->update(['is_active'=>false]);
        $this->expectException(ValidationException::class);
        $this->place($u,$p);
    }

    public function test_cancelling_twice_returns_stock_only_once(): void
    {
        $u=$this->customer(); $p=$this->product(); $order=$this->place($u,$p);
        $service=app(OrderService::class);
        $first=$service->transition($order,'cancelled',$u);
        $second=$service->transition($first,'cancelled',$u);
        $this->assertSame('cancelled',$second->status); $this->assertSame(10,$p->fresh()->stock);
        $this->assertSame(1,InventoryMovement::where('type','return')->count());
    }

    public function test_order_statuses_follow_the_fulfillment_sequence(): void
    {
        $u=$this->customer(); $admin=$this->customer(['role'=>'admin']); $p=$this->product(); $o=$this->place($u,$p);
        $s=app(OrderService::class); $o=$s->transition($o,'preparing',$admin); $o=$s->transition($o,'shipped',$admin); $o=$s->transition($o,'delivered',$admin);
        $this->assertSame('delivered',$o->status); $this->assertSame(7,$p->fresh()->stock);
        $this->expectException(ValidationException::class); $s->transition($o,'cancelled',$admin);
    }

    public function test_customer_cannot_cancel_a_stale_order_after_admin_started_preparing(): void
    {
        $customer=$this->customer(); $admin=$this->customer(['role'=>'admin']); $product=$this->product();
        $stale=$this->place($customer,$product);
        app(OrderService::class)->transition($stale,'preparing',$admin);
        try {
            app(OrderService::class)->transition($stale,'cancelled',$customer);
            $this->fail('Debe respetar el estado actual dentro del bloqueo.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status',$e->errors());
        }
        $this->assertSame('preparing',$stale->fresh()->status);
        $this->assertSame(7,$product->fresh()->stock);
        $this->assertSame(0,InventoryMovement::where('type','return')->count());
    }

    public function test_adjustment_requires_reason_and_records_before_and_after(): void
    {
        $admin=$this->customer(['role'=>'admin']); $p=$this->product();
        app(InventoryService::class)->adjust($p,18,'Recepción de mercadería',$admin);
        $m=InventoryMovement::sole();
        $this->assertSame(10,$m->before_stock); $this->assertSame(8,$m->quantity); $this->assertSame(18,$m->after_stock);
        $this->assertSame($admin->id,$m->user_id);
        $this->assertSame(1,AuditEvent::where('event','inventory.adjusted')->count());
    }

    public function test_maximum_length_inventory_reason_preserves_full_movement_and_fits_audit_column(): void
    {
        $admin=$this->customer(['role'=>'admin']); $p=$this->product();
        $reason=str_repeat('á',250);
        app(InventoryService::class)->adjust($p,20,$reason,$admin);
        $this->assertSame($reason,InventoryMovement::sole()->reason);
        $this->assertLessThanOrEqual(250,mb_strlen(AuditEvent::sole()->description));
        $this->assertSame(20,$p->fresh()->stock);
    }

    public function test_customer_cannot_adjust_stock_or_progress_an_order(): void
    {
        $u=$this->customer(); $p=$this->product();
        try { app(InventoryService::class)->adjust($p,30,'Cambio indebido',$u); $this->fail('Debe rechazar al cliente.'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(403,$e->getStatusCode()); }
        $this->assertSame(10,$p->fresh()->stock);
    }

    public function test_repeated_initialization_preserves_new_store_changes(): void
    {
        config(['database.connections.legacy'=>null,'shop.owner_email'=>'','shop.owner_password'=>'']);
        $s=app(LegacyImportService::class); $s->run();
        $this->assertSame(8,Product::count());
        $this->assertFalse(Category::whereNotNull('catalog_id')->exists());
        $p=Product::first(); $p->update(['price_cents'=>2345,'stock'=>17,'description'=>'Descripción personalizada']);
        $s->run();
        $this->assertSame(8,Product::count()); $this->assertSame(8,InventoryMovement::count());
        $this->assertSame(2345,$p->fresh()->price_cents); $this->assertSame(17,$p->fresh()->stock);
        $this->assertSame('Descripción personalizada',$p->fresh()->description);
        $this->assertSame('$18.50',Money::format(1850)); $this->assertSame(1850,Money::cents('18.50'));
    }
}

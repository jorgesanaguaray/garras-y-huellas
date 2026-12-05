<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource\Pages\ManageOrders;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
    }

    public function test_customer_can_download_from_confirmed_and_cancelled_order_details(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer);

        foreach (['confirmed', 'cancelled'] as $status) {
            $order = $this->order($customer, 'GH-UI-'.$status, $status);
            $this->get(route('orders.show', $order))->assertOk()
                ->assertSee('Descargar factura PDF')
                ->assertSee('href="'.route('orders.invoice', $order).'"', false)
                ->assertSee('Imprimir constancia')
                ->assertSee('factura de demostración');
        }
    }

    public function test_administrative_invoice_action_links_to_the_historical_order_download(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]));
        $historical = $this->order(null, 'GH-UI-HISTORICO');

        Livewire::test(ManageOrders::class)
            ->assertActionExists(TestAction::make('download_invoice')->table($historical),
                fn (Action $action): bool => $action->getUrl() === route('orders.invoice', $historical)
                    && $action->getLabel() === 'Descargar factura PDF');
    }

    private function order(?User $customer, string $number, string $status = 'confirmed'): Order
    {
        return Order::create([
            'user_id' => $customer?->id,
            'number' => $number,
            'checkout_key' => hash('sha256', $number),
            'customer_name' => $customer?->name ?? 'Cliente histórico',
            'customer_email' => $customer?->email ?? 'historico@example.invalid',
            'customer_phone' => '0990000000',
            'shipping_address' => 'Dirección de demostración',
            'subtotal_cents' => 500,
            'shipping_cents' => 0,
            'total_cents' => 500,
            'status' => $status,
            'payment_status' => 'approved',
            'pricing_version' => 1,
        ]);
    }
}

<?php
namespace App\Services;

use App\Models\{AuditEvent, InventoryMovement, Order, PaymentAttempt, Product, StoreSetting, User};
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /** All totals are read from locked database products, never from client prices. */
    public function checkout(User $user, array $quantities, array $contact, array $card, string $key, array $delivery = []): Order
    {
        if (!$user->is_active) { abort(403); }
        if (config('shop.require_email_verification', false) && !$user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['email'=>'Verifica tu correo antes de comprar.']);
        }
        if (strlen($key) < 16 || strlen($key) > 64) {
            throw ValidationException::withMessages(['cart'=>'La confirmación expiró. Recarga el carrito e inténtalo otra vez.']);
        }
        $previous = Order::where('checkout_key', $key)->first();
        if ($previous) { return $this->ownedPrevious($previous, $user); }
        if (!$quantities || count($quantities) > 100) {
            throw ValidationException::withMessages(['cart'=>'Agrega al menos un producto al carrito.']);
        }
        $normalized = [];
        foreach ($quantities as $id=>$quantity) {
            if (!ctype_digit((string) $id) || (int) $id < 1 || !is_int($quantity) && !ctype_digit((string) $quantity) || (int) $quantity < 1 || (int) $quantity > 999) {
                throw ValidationException::withMessages(['cart'=>'Las cantidades deben ser enteros entre 1 y 999.']);
            }
            $normalized[(int) $id] = (int) $quantity;
        }
        ksort($normalized, SORT_NUMERIC);
        $delivery = array_map(fn ($value) => is_string($value) ? trim($value) : $value, [
            'shipping_method' => $delivery['shipping_method'] ?? 'pickup',
            'shipping_city' => $delivery['shipping_city'] ?? null,
            'shipping_province' => $delivery['shipping_province'] ?? null,
            'delivery_notes' => $delivery['delivery_notes'] ?? null,
            'quote_fingerprint' => $delivery['quote_fingerprint'] ?? null,
        ]);
        $delivery = Validator::make($delivery, [
            'shipping_method' => ['required', 'string', 'in:pickup,local,national'],
            'shipping_city' => ['nullable', 'required_unless:shipping_method,pickup', 'string', 'min:2', 'max:120'],
            'shipping_province' => ['nullable', 'required_unless:shipping_method,pickup', 'string', 'min:2', 'max:120'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
            'quote_fingerprint' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D'],
        ], [
            'shipping_city.required_unless' => 'Escribe la ciudad de entrega.',
            'shipping_province.required_unless' => 'Escribe la provincia de entrega.',
        ])->validate();
        if ($delivery['shipping_method'] === 'pickup') {
            $delivery['shipping_city'] = $delivery['shipping_province'] = null;
            $contact['address'] = 'Retiro en tienda';
        } else {
            $delivery['shipping_city'] = trim($delivery['shipping_city']);
            $delivery['shipping_province'] = trim($delivery['shipping_province']);
        }
        $delivery['delivery_notes'] = isset($delivery['delivery_notes']) ? trim($delivery['delivery_notes']) : null;
        $contact = [
            'name'=>trim($contact['name'] ?? $contact['customer_name'] ?? ''),
            'email'=>mb_strtolower(trim($contact['email'] ?? $contact['customer_email'] ?? $user->email)),
            'phone'=>trim($contact['phone'] ?? $contact['customer_phone'] ?? ''),
            'address'=>trim($contact['address'] ?? $contact['shipping_address'] ?? ''),
        ];
        Validator::make($contact, [
            'name'=>'required|string|min:2|max:160', 'email'=>'required|email:rfc|max:254',
            'phone'=>['required','string','min:6','max:30','regex:/^[+0-9 ()-]+$/'],
            'address'=>'required|string|min:8|max:1000',
        ], ['name.required'=>'Escribe tu nombre.', 'phone.required'=>'Escribe tu teléfono.', 'address.required'=>'Escribe la dirección de entrega.'])->validate();
        // The account owns the order and receives its notification; an edited email cannot transfer ownership.
        if (mb_strtolower($user->email) !== $contact['email']) {
            throw ValidationException::withMessages(['email'=>'El correo del pedido debe coincidir con el de tu cuenta.']);
        }
        $cardNumber = preg_replace('/[ -]/', '', (string) ($card['number'] ?? ''));
        if (!in_array($cardNumber, ['4242424242424242','4000000000000002'], true)) {
            throw ValidationException::withMessages(['card.number'=>'Utiliza únicamente una de las tarjetas de prueba indicadas.']);
        }
        if (!preg_match('/^\d{3}$/D', (string) ($card['cvv'] ?? ''))) {
            throw ValidationException::withMessages(['card.cvv'=>'El código de prueba debe tener tres dígitos.']);
        }
        [$month,$year] = $this->expiry($card);
        if ($month < 1 || $month > 12 || $year < (int) now()->format('Y') || $year > (int) now()->format('Y')+20 || ($year === (int) now()->format('Y') && $month < (int) now()->format('n'))) {
            throw ValidationException::withMessages(['card.expiry'=>'La fecha de vencimiento debe ser actual o futura.']);
        }
        try {
            $result = DB::transaction(function () use ($user,$normalized,$contact,$cardNumber,$key,$delivery) {
                // Serializes simultaneous checkouts for the same customer, including duplicate requests.
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                if (!$lockedUser->is_active) { abort(403); }
                $previous = Order::where('checkout_key',$key)->first();
                if ($previous) { return $this->ownedPrevious($previous,$user); }
                $products = Product::whereIn('id',array_keys($normalized))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                if ($products->count() !== count($normalized)) {
                    throw ValidationException::withMessages(['cart'=>'Un producto ya no está disponible. Revisa el carrito.']);
                }
                $pricingItems = [];
                foreach ($normalized as $id=>$quantity) {
                    $product=$products[$id];
                    $category=$product->category;
                    if (!$product->is_active || !$category?->is_active) {
                        throw ValidationException::withMessages(['cart'=>'El producto «'.$product->name.'» ya no está disponible.']);
                    }
                    if ($quantity > $product->stock) {
                        throw ValidationException::withMessages(['cart'=>'Solo quedan '.$product->stock.' unidades de «'.$product->name.'».']);
                    }
                    $pricingItems[] = ['product' => $product, 'quantity' => $quantity];
                }
                // A shared settings lock allows parallel purchases while preventing mid-quote tariff edits.
                $settings = StoreSetting::query()->whereKey(1)->sharedLock()->first() ?? StoreSetting::current();
                $quote = app(PricingService::class)->quote($pricingItems, $delivery['shipping_method'], $settings);
                if ($delivery['quote_fingerprint'] && ! hash_equals($quote['fingerprint'], $delivery['quote_fingerprint'])) {
                    throw ValidationException::withMessages(['quote_fingerprint' => 'Los precios, el IVA o la entrega cambiaron. Revisa el total actualizado antes de volver a confirmar.']);
                }
                $total = $quote['total_cents'];
                if ($cardNumber === '4000000000000002') {
                    PaymentAttempt::create(['user_id'=>$user->id,'checkout_key'=>$key,'card_last_four'=>'0002','status'=>'declined','reason'=>'Rechazo simulado de la tarjeta de prueba.','amount_cents'=>$total]);
                    return null;
                }
                $order=Order::create([
                    'user_id'=>$user->id,'number'=>'GH-'.now()->format('ymd').'-'.strtoupper(bin2hex(random_bytes(5))),
                    'checkout_key'=>$key,'customer_name'=>$contact['name'],'customer_email'=>$user->email,
                    'customer_phone'=>$contact['phone'],'shipping_address'=>$contact['address'],
                    'subtotal_cents'=>$quote['subtotal_cents'],'tax_cents'=>$quote['tax_cents'],
                    'tax_breakdown'=>$quote['tax_breakdown'],'shipping_cents'=>$quote['shipping_cents'],
                    'total_cents'=>$total,'pricing_version'=>2,'status'=>'confirmed',
                    'shipping_method'=>$quote['shipping_method'],'shipping_label'=>$quote['shipping_label'],
                    'shipping_city'=>$delivery['shipping_city'],'shipping_province'=>$delivery['shipping_province'],
                    'delivery_notes'=>$delivery['delivery_notes'],'delivery_estimate'=>$quote['delivery_estimate'],
                    'payment_status'=>'approved','payment_last_four'=>'4242','confirmed_at'=>now(),
                ]);
                foreach ($normalized as $id=>$quantity) {
                    $product=$products[$id]; $before=$product->stock;
                    $order->items()->create(['product_id'=>$id,'product_name'=>$product->name,'sku'=>$product->sku,'unit_price_cents'=>$product->price_cents,'quantity'=>$quantity,'line_total_cents'=>$product->price_cents*$quantity] + $quote['lines'][$id]);
                    $product->stock=$before-$quantity; $product->save();
                    InventoryMovement::create(['product_id'=>$id,'user_id'=>$user->id,'order_id'=>$order->id,'type'=>'sale','before_stock'=>$before,'quantity'=>-$quantity,'after_stock'=>$product->stock,'reason'=>'Compra '.$order->number.' con pago simulado.']);
                }
                PaymentAttempt::create(['user_id'=>$user->id,'order_id'=>$order->id,'checkout_key'=>$key,'card_last_four'=>'4242','status'=>'approved','reason'=>'Pago simulado aprobado.','amount_cents'=>$total]);
                AuditEvent::record('order.created',$order,'Pedido confirmado con pago simulado.',$user,['total_cents'=>$total]);
                return $order->load('items');
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $previous=Order::where('checkout_key',$key)->first();
            if (!$previous) { throw $e; }
            return $this->ownedPrevious($previous,$user);
        }
        if (!$result) {
            throw ValidationException::withMessages(['card.number'=>'La tarjeta de prueba fue rechazada. No se creó un pedido ni se descontaron existencias.']);
        }
        // Confirmation failure must never roll back a persisted purchase or cause a duplicate purchase.
        app(TransactionalMailService::class)->orderConfirmation($result);
        return $result;
    }

    private function ownedPrevious(Order $order, User $user): Order
    {
        if ((int) $order->user_id !== (int) $user->id) { abort(403); }
        return $order->loadMissing('items');
    }

    private function expiry(array $card): array
    {
        if (isset($card['expiry_month'],$card['expiry_year'])) {
            $month=(string)$card['expiry_month']; $year=(string)$card['expiry_year'];
        } elseif (preg_match('/^(\d{1,2})\s*\/\s*(\d{2}|\d{4})$/D',trim((string)($card['expiry']??'')),$parts)) {
            [, $month,$year]=$parts;
        } else { return [0,0]; }
        if (!ctype_digit($month) || !ctype_digit($year)) { return [0,0]; }
        return [(int)$month,strlen($year)===2 ? 2000+(int)$year:(int)$year];
    }
}

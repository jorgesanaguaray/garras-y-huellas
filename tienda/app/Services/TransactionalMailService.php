<?php

namespace App\Services;

use App\Jobs\SendTransactionalEmail;
use App\Models\{EmailDelivery, Order, User};
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class TransactionalMailService
{
    public function orderConfirmation(Order $order): void
    {
        $this->record('order_confirmation', $order->customer_email, 'Confirmación del pedido '.$order->number,
            $this->orderPayload($order),
            $order->user_id, $order->id, 'order:'.$order->id);
    }

    public function sendVerification(User $user): void
    {
        $url = config('shop.mail_enabled') ? URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]) : null;
        $this->record('verification', $user->email, 'Verifica tu cuenta de Garras y Huellas',
            ['greeting' => $user->name, 'text' => 'Confirma que esta dirección de correo te pertenece. El enlace caduca en 60 minutos.', 'url' => $url, 'button' => 'Verificar mi correo'], $user->id);
    }

    public function passwordReset(User $user, string $token): void
    {
        $this->record('password_reset', $user->email, 'Restablece tu contraseña',
            ['greeting' => $user->name, 'text' => 'Recibimos una solicitud para restablecer tu contraseña. Si no la solicitaste, puedes ignorar este mensaje.',
                'url' => route('password.reset', ['token' => $token, 'email' => $user->email]), 'button' => 'Elegir nueva contraseña'], $user->id);
    }

    public function retry(EmailDelivery $delivery): void
    {
        if (! config('shop.mail_enabled') || $delivery->status === 'sent') return;
        if (! $delivery->payload) {
            if ($delivery->kind === 'verification' && $delivery->user) {
                $this->sendVerification($delivery->user);
                return;
            }
            elseif ($delivery->kind === 'order_confirmation' && $delivery->order) {
                $order = $delivery->order;
                $delivery->payload = $this->orderPayload($order);
            } else return;
        }
        $delivery->status = 'pending';
        $delivery->error = null;
        $delivery->save();
        SendTransactionalEmail::dispatch($delivery->id)->afterCommit();
    }

    private function orderPayload(Order $order): array
    {
        $order->loadMissing('items');
        return [
            'greeting' => $order->customer_name, 'text' => 'Tu pedido se registró correctamente. El pago fue simulado.',
            'url' => route('orders.show', $order), 'button' => 'Consultar mi pedido', 'order_id' => $order->id,
            'receipt' => [
                'number' => $order->number,
                'items' => $order->items->map(fn ($item) => ['name' => $item->product_name, 'quantity' => $item->quantity, 'line_cents' => $item->line_total_cents])->all(),
                'subtotal_cents' => $order->subtotal_cents,
                'tax_cents' => (int) $order->pricing_version >= 2 ? (int) $order->tax_cents : null,
                'shipping_cents' => $order->shipping_cents, 'total_cents' => $order->total_cents,
                'shipping_label' => $order->shipping_label,
                'delivery_estimate' => $order->delivery_estimate,
            ],
        ];
    }

    private function record(string $kind, string $recipient, string $subject, array $payload, ?int $userId = null, ?int $orderId = null, ?string $key = null): void
    {
        try {
            $enabled = (bool) config('shop.mail_enabled');
            $delivery = EmailDelivery::firstOrCreate(['idempotency_key' => $key ?? (string) Str::uuid()], [
                'user_id' => $userId, 'order_id' => $orderId, 'kind' => $kind, 'recipient' => $recipient,
                'subject' => $subject, 'status' => $enabled ? 'pending' : 'disabled', 'attempts' => 0,
                'payload' => $enabled ? $payload : null,
            ]);
            if ($enabled && $delivery->wasRecentlyCreated) SendTransactionalEmail::dispatch($delivery->id)->afterCommit();
        } catch (\Throwable $e) {
            // El pedido ya está confirmado; un fallo del correo nunca debe duplicarlo o perderlo.
            Log::warning('No se pudo preparar una notificación.', ['kind' => $kind, 'order_id' => $orderId, 'exception_class' => $e::class]);
        }
    }
}

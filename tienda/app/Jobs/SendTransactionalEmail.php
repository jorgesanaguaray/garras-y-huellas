<?php

namespace App\Jobs;

use App\Mail\StoreMessage;
use App\Models\EmailDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendTransactionalEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 60;
    public function __construct(public int $deliveryId) {}
    public function backoff(): array { return [30, 120, 300]; }

    public function handle(): void
    {
        if (! config('shop.mail_enabled')) {
            EmailDelivery::whereKey($this->deliveryId)->where('status', '!=', 'sent')->update(['status' => 'disabled']);
            return;
        }
        try {
            DB::transaction(function (): void {
                $delivery = EmailDelivery::whereKey($this->deliveryId)->lockForUpdate()->firstOrFail();
                if ($delivery->status === 'sent' || ! $delivery->payload) return;
                $delivery->increment('attempts');
                Mail::to($delivery->recipient)->send(new StoreMessage($delivery->subject, $delivery->payload));
                $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
            });
        } catch (\Throwable $e) {
            EmailDelivery::whereKey($this->deliveryId)->increment('attempts');
            EmailDelivery::whereKey($this->deliveryId)->update(['status' => 'failed', 'error' => 'El proveedor no pudo completar el envío. Puedes reintentarlo desde el panel.']);
            Log::warning('Fallo de envío de correo.', ['delivery_id' => $this->deliveryId, 'exception_class' => $e::class]);
            throw $e;
        }
    }
}

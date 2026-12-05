<?php

namespace Tests\Feature;

use App\Jobs\SendTransactionalEmail;
use App\Mail\StoreMessage;
use App\Models\{EmailDelivery, User};
use App\Services\TransactionalMailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Mail, Queue, Storage, URL};
use Tests\TestCase;

class MailAndMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_mail_never_queues_or_sends_and_records_an_honest_status(): void
    {
        Mail::fake();
        Queue::fake();
        $user = User::factory()->unverified()->create();
        app(TransactionalMailService::class)->sendVerification($user);
        $delivery = EmailDelivery::firstOrFail();
        $this->assertSame('disabled', $delivery->status);
        $this->assertNull($delivery->payload);
        (new SendTransactionalEmail($delivery->id))->handle();
        app(TransactionalMailService::class)->retry($delivery);
        Queue::assertNothingPushed();
        Mail::assertNothingSent();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_future_mail_integration_encrypts_payload_and_sends_only_once(): void
    {
        config(['shop.mail_enabled' => true]);
        Queue::fake();
        Mail::fake();
        $user = User::factory()->unverified()->create();
        app(TransactionalMailService::class)->sendVerification($user);
        $delivery = EmailDelivery::firstOrFail();
        $this->assertTrue(URL::hasValidSignature(\Illuminate\Http\Request::create($delivery->payload['url'])));
        $this->assertStringNotContainsString('signature', $delivery->getRawOriginal('payload'));
        $job = new SendTransactionalEmail($delivery->id);
        $job->handle();
        $job->handle();
        Mail::assertSent(StoreMessage::class, 1);
        $this->assertSame('sent', $delivery->fresh()->status);
        $this->assertSame(1, $delivery->fresh()->attempts);
    }

    public function test_private_bucket_photos_use_signed_application_urls(): void
    {
        config(['filesystems.disks.public.driver' => 's3']);
        foreach ([new \App\Models\Product(['image_path' => 'products/photo.webp']), new \App\Models\StoreSetting(['logo_path' => 'store/logo.png'])] as $model) {
            $url = $model instanceof \App\Models\Product ? $model->imageUrl() : $model->logoUrl();
            $this->assertStringContainsString('/archivos/', $url);
            $this->assertTrue(URL::hasValidSignature(\Illuminate\Http\Request::create($url)));
        }
    }

    public function test_media_requires_valid_signature_and_refuses_non_images(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('productos/pixel.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a9S8AAAAASUVORK5CYII='));
        Storage::disk('public')->put('productos/privado.txt', 'contenido privado');
        $this->get('/archivos/productos/pixel.png')->assertForbidden();
        $url = URL::temporarySignedRoute('media.show', now()->addMinutes(5), ['path' => 'productos/pixel.png']);
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $url = URL::temporarySignedRoute('media.show', now()->addMinutes(5), ['path' => 'productos/privado.txt']);
        $this->get($url)->assertNotFound();
        $url = URL::temporarySignedRoute('media.show', now()->subMinute(), ['path' => 'productos/pixel.png']);
        $this->get($url)->assertForbidden();
    }
}

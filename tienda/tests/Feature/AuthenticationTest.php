<?php

namespace Tests\Feature;

use App\Models\{EmailDelivery, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_ignores_supplied_admin_role_and_does_not_falsely_verify_email(): void
    {
        Mail::fake();
        $this->post(route('register.store'), ['name'=>'Cliente de prueba','email'=>'cliente@example.test','password'=>'PruebaSegura2026!','password_confirmation'=>'PruebaSegura2026!','accept_terms'=>'1','role'=>'admin','email_verified_at'=>now()->toISOString()])->assertRedirect(route('catalog'));
        $user = User::where('email', 'cliente@example.test')->firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('email_deliveries', ['user_id'=>$user->id,'kind'=>'verification','status'=>'disabled']);
        Mail::assertNothingSent();
    }

    public function test_catalog_requires_login(): void
    {
        $this->get(route('catalog'))->assertRedirect(route('login'));
    }

    public function test_disabled_account_cannot_log_in_and_active_account_can(): void
    {
        $user = User::factory()->create(['password'=>'PruebaSegura2026!', 'is_active'=>false]);
        $this->post(route('login.store'), ['email'=>$user->email,'password'=>'PruebaSegura2026!'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $user->update(['is_active'=>true]);
        $this->post(route('login.store'), ['email'=>$user->email,'password'=>'PruebaSegura2026!'])->assertRedirect(route('catalog'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_verification_can_be_required_when_it_is_enabled(): void
    {
        config(['shop.require_email_verification'=>true]);
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get(route('catalog'))->assertRedirect(route('verification.notice'));
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), ['id'=>$user->id,'hash'=>sha1($user->email)]);
        $this->get($url)->assertRedirect(route('catalog'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_customer_cannot_verify_someone_elses_email(): void
    {
        $first = User::factory()->unverified()->create();
        $second = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), ['id'=>$second->id,'hash'=>sha1($second->email)]);
        $this->actingAs($first)->get($url)->assertForbidden();
        $this->assertNull($second->fresh()->email_verified_at);
    }

    public function test_password_recovery_does_not_claim_an_email_was_sent_when_disabled(): void
    {
        Mail::fake();
        $this->post(route('password.email'), ['email'=>'cliente@example.test'])->assertSessionHas('status', fn ($value)=>str_contains($value, 'desactivado'));
        Mail::assertNothingSent();
    }
}

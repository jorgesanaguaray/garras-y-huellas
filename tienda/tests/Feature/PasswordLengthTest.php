<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordLengthTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_rejects_a_73_character_password_and_keeps_the_existing_password(): void
    {
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
        $user = User::factory()->create(['password' => 'ActualSegura123']);
        $originalHash = $user->password;
        $newPassword = str_repeat('a', 65).'Abc12345';
        $this->assertSame(73, strlen($newPassword));

        $this->actingAs($user)->from(route('profile'))->patch(route('profile.update'), [
            'name' => $user->name,
            'current_password' => 'ActualSegura123',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('profile'))->assertSessionHasErrors('password');

        $this->assertSame($originalHash, $user->fresh()->password);
    }

    public function test_registration_rejects_a_shorter_multibyte_password_over_72_bytes(): void
    {
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
        $password = str_repeat('á', 35).'Abc12345';
        $this->assertLessThan(72, mb_strlen($password));
        $this->assertGreaterThan(72, strlen($password));

        $this->postJson(route('register.store'), [
            'name' => 'Cliente de prueba',
            'email' => 'limite@example.invalid',
            'password' => $password,
            'password_confirmation' => $password,
            'accept_terms' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'limite@example.invalid']);
    }

    public function test_valid_profile_password_change_revokes_only_other_sessions_of_that_customer(): void
    {
        config(['shop.mail_enabled' => false, 'shop.require_email_verification' => false]);
        $user = User::factory()->create(['password' => 'ActualSegura123', 'remember_token' => 'recordatorio-anterior']);
        $otherCustomer = User::factory()->create();
        $this->actingAs($user)->withSession(['password_change_test' => true]);
        $currentSessionId = $this->app['session']->driver()->getId();
        $remoteSessionId = str_repeat('r', 40);
        $otherCustomerSessionId = str_repeat('o', 40);
        foreach ([
            [$currentSessionId, $user->id],
            [$remoteSessionId, $user->id],
            [$otherCustomerSessionId, $otherCustomer->id],
        ] as [$id, $userId]) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $userId,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Prueba de sesiones',
                'payload' => base64_encode(serialize([])),
                'last_activity' => time(),
            ]);
        }

        $this->withCookie(config('session.cookie'), $currentSessionId)->patch(route('profile.update'), [
            'name' => $user->name,
            'current_password' => 'ActualSegura123',
            'password' => 'NuevaSegura456',
            'password_confirmation' => 'NuevaSegura456',
        ])->assertRedirect(route('profile'))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => $remoteSessionId]);
        $this->assertDatabaseHas('sessions', ['id' => $currentSessionId, 'user_id' => $user->id]);
        $this->assertDatabaseHas('sessions', ['id' => $otherCustomerSessionId, 'user_id' => $otherCustomer->id]);
        $this->assertTrue(Hash::check('NuevaSegura456', $user->fresh()->password));
        $this->assertFalse(Hash::check('ActualSegura123', $user->fresh()->password));
        $this->assertNotSame('recordatorio-anterior', $user->fresh()->remember_token);
    }
}

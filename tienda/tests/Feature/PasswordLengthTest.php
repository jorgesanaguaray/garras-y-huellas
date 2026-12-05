<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}

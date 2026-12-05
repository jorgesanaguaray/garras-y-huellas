<?php

namespace Tests\Feature;

use App\Models\{StoreSetting, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_open_all_information_sections_without_existing_store_settings(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('about'));
        $response->assertOk()->assertSee('Quiénes somos')->assertSee('Nuestra misión')->assertSee('Nuestra visión')
            ->assertSee('id="mision"', false)->assertSee('id="equipo"', false)->assertSee('id="preguntas"', false)
            ->assertSee('Preguntas frecuentes')->assertSee('Romina Luna Peñafiel')->assertSee('Evelyn Pérez Abad')
            ->assertSee('Solange Saa Chichande')->assertSee('Jorge Sanaguaray Gusqui')->assertSee('Dayanna Solís Calderón');
        foreach (['romina', 'evelyn', 'solange', 'jorge', 'dayanna'] as $photo) {
            $response->assertSee(asset('assets/equipo/'.$photo.'.jpg'), false);
            $this->assertFileExists(public_path('assets/equipo/'.$photo.'.jpg'));
        }
        foreach (['', '#mision', '#equipo', '#preguntas'] as $anchor) {
            $response->assertSee('href="'.route('about').$anchor.'"', false);
        }
    }

    public function test_admin_configured_information_is_shown_and_escaped_with_honest_mail_status(): void
    {
        StoreSetting::create(['id' => 1, 'name' => 'Tienda de prueba', 'currency' => 'USD',
            'about' => 'Presentación propia <script>alert(1)</script>',
            'mission' => 'Misión configurada desde el panel.', 'vision' => 'Visión configurada desde el panel.']);
        config(['shop.mail_enabled' => false]);
        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('about'));
        $response->assertOk()->assertSee('Presentación propia &lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Misión configurada desde el panel.')->assertSee('Visión configurada desde el panel.')
            ->assertSee('El envío de correos está desactivado temporalmente.');
    }
}

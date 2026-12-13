<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeguridadWebTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        \Illuminate\Http\Request::setTrustedHosts([]);

        parent::tearDown();
    }

    public function test_login_is_limited_per_connection_across_usernames(): void
    {
        foreach (range(1, 30) as $i) {
            $this->from('/login')->post('/login', ['username' => 'nadie' . $i, 'password' => 'mala']);
        }

        // Aunque la clave sea correcta: el límite corta antes de revisarla
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['username' => $user->username, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => 'Demasiados intentos desde esta conexión. Espera un minuto.']);
        $this->assertGuest();
    }

    public function test_password_recovery_is_limited_per_connection(): void
    {
        foreach (range(1, 6) as $i) {
            $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nadie' . $i . '@cine.test']);
        }

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'otro@cine.test'])
            ->assertSessionHasErrors(['email' => 'Demasiados intentos desde esta conexión. Espera un minuto.']);
        $this->from('/forgot-password')->post('/reset-password', ['token' => 'x', 'email' => 'otro@cine.test', 'password' => 'x', 'password_confirmation' => 'x'])
            ->assertSessionHasErrors(['email' => 'Demasiados intentos desde esta conexión. Espera un minuto.']);
    }

    public function test_login_limit_is_not_used_up_by_other_screens(): void
    {
        foreach (range(1, 15) as $i) {
            $this->getJson('/api/productos-api');
        }

        $user = User::factory()->create();

        $this->post('/login', ['username' => $user->username, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_public_api_caps_page_size(): void
    {
        $this->getJson('/api/productos-api?per_page=100000')->assertOk()->assertJsonPath('data.per_page', 100);
        $this->getJson('/api/productos-api?per_page=0')->assertOk()->assertJsonPath('data.per_page', 1);
        $this->getJson('/api/productos-api')->assertOk()->assertJsonPath('data.per_page', 20);
    }

    public function test_pages_send_a_content_security_policy(): void
    {
        $politica = $this->get('/login')->assertOk()->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("object-src 'none'", $politica);
        $this->assertStringContainsString("base-uri 'self'", $politica);
        $this->assertStringContainsString("form-action 'self'", $politica);
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $politica);
    }

    public function test_hsts_is_sent_only_on_https_in_production(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeaderMissing('Strict-Transport-Security');

        config(['app.url' => 'http://localhost']);
        $this->app['env'] = 'production';

        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_broken_sell_route_is_gone(): void
    {
        $producto = Producto::query()->forceCreate(['nombre' => 'Canchita', 'precio' => 5, 'stock' => 3]);

        $this->actingAs(User::factory()->create())
            ->post('/productos/' . $producto->id . '/vender')
            ->assertNotFound();
    }

    public function test_media_serves_images_only(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('peliculas/poster.jpg', 'imagen');
        Storage::disk('public')->put('reservas/comprobante.pdf', 'documento');
        Storage::disk('public')->put('notas.PHP', 'codigo');

        $this->get('/media/peliculas/poster.jpg')->assertOk();
        $this->get('/media/reservas/comprobante.pdf')->assertNotFound();
        $this->get('/media/notas.PHP')->assertNotFound();
    }
}

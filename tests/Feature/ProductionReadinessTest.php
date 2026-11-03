<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_route_points_to_an_existing_action(): void
    {
        $rotas = [];

        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();

            if (! str_contains($action, '@') || str_starts_with($action, 'Closure')) {
                continue;
            }

            [$class, $method] = explode('@', $action);

            if (! class_exists($class) || ! method_exists($class, $method)) {
                $rotas[] = $route->uri() . ' -> ' . $action;
            }
        }

        $this->assertSame([], $rotas);
    }

    public function test_sales_data_is_not_public_by_default(): void
    {
        foreach (['/api/alquileresapi', '/api/ventas-api', '/api/ingresos-diarios-peliculas', '/api/ingresos-diarios-productos'] as $uri) {
            $this->getJson($uri)->assertUnauthorized();
        }
    }

    public function test_sales_api_can_be_enabled_on_purpose(): void
    {
        config(['cinema.public_sales_api' => true]);

        $this->getJson('/api/ingresos-diarios-productos')->assertOk();
    }

    public function test_public_catalog_stays_available(): void
    {
        $this->getJson('/api/salas-api')->assertOk();
    }

    public function test_api_not_found_answers_json(): void
    {
        $this->getJson('/api/no-existe')->assertNotFound()->assertJsonPath('success', false);
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_error_pages_render_without_the_panel(): void
    {
        foreach ([403, 419, 429, 500, 503] as $codigo) {
            $html = view('errors.' . $codigo)->render();

            $this->assertStringContainsString('<!DOCTYPE html>', $html);
            $this->assertStringContainsString((string) $codigo, $html);
        }
    }

    public function test_panel_requires_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_without_permission_cannot_open_registration(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/register')
            ->assertSee('permiso', false);
    }

    public function test_every_validation_rule_is_translated(): void
    {
        $base = dirname((new \ReflectionClass(\Illuminate\Translation\Translator::class))->getFileName()) . '/lang/en/';

        foreach (['validation', 'auth', 'passwords', 'pagination'] as $archivo) {
            $en = require $base . $archivo . '.php';
            unset($en['custom'], $en['attributes']);
            $es = require lang_path('es/' . $archivo . '.php');

            $faltan = array_keys(array_diff_key(\Illuminate\Support\Arr::dot($en), \Illuminate\Support\Arr::dot($es)));

            $this->assertSame([], $faltan, "Faltan traducciones en lang/es/$archivo.php");
        }
    }

    public function test_validation_messages_are_never_raw_keys(): void
    {
        $this->from('/forgot-password')->post('/forgot-password', []);

        $errores = session('errors')->all();

        $this->assertNotEmpty($errores);
        $this->assertStringNotContainsString('validation.', implode(' ', $errores));
    }

    public function test_public_password_page_is_in_spanish_and_branded(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Olvidaste tu clave', false)
            ->assertSee('CineEstación', false)
            ->assertDontSee('Laravel', false);
    }
}

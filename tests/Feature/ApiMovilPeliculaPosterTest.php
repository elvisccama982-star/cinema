<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Pelicula;
use App\Models\User;
use App\Support\MobileTokenManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Póster, sinopsis y duración desde TMDb en la app, igual que en la web. */
class ApiMovilPeliculaPosterTest extends TestCase
{
    use RefreshDatabase;

    private Categoria $categoria;

    private function cabecera(array $permisos = ['movies.create', 'movies.edit', 'movies.view']): array
    {
        $user = User::factory()->create();
        foreach ($permisos as $permiso) {
            $user->givePermissionTo(Permission::findOrCreate($permiso, 'web'));
        }
        [$token] = MobileTokenManager::issue($user, ['device_name' => 'cel', 'platform' => 'android', 'actor' => $user]);
        $this->categoria = Categoria::create(['nombre' => 'ANIMACION']);

        return ['Authorization' => 'Bearer ' . $token];
    }

    public function test_searches_posters_and_runtime_in_tmdb(): void
    {
        config(['services.tmdb.api_key' => 'clave-de-prueba', 'services.tmdb.read_access_token' => null]);
        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['results' => [
                ['id' => 862, 'title' => 'Toy Story', 'original_title' => 'Toy Story', 'release_date' => '1995-11-22', 'overview' => 'Juguetes que cobran vida.', 'poster_path' => '/toy.jpg'],
                ['id' => 1, 'title' => 'Sin póster', 'poster_path' => null],
            ]]),
            'api.themoviedb.org/3/movie/862*' => Http::response(['id' => 862, 'title' => 'Toy Story', 'runtime' => 81]),
        ]);
        $h = $this->cabecera();

        $this->getJson('/api/mobile/peliculas/tmdb/buscar?q=toy%20story', $h)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tmdb_id', 862)
            ->assertJsonPath('data.0.overview', 'Juguetes que cobran vida.');

        $this->getJson('/api/mobile/peliculas/tmdb/detalle?tmdb_id=862', $h)
            ->assertOk()
            ->assertJsonPath('data.runtime', 81);
    }

    public function test_search_needs_permission_to_create_or_edit(): void
    {
        $h = $this->cabecera(['movies.view']);

        $this->getJson('/api/mobile/peliculas/tmdb/buscar?q=toy', $h)->assertForbidden();
    }

    public function test_creates_movie_downloading_the_chosen_poster(): void
    {
        Storage::fake('public');
        Http::fake(['8.8.8.8/*' => Http::response('imagen', 200, ['Content-Type' => 'image/jpeg'])]);
        $h = $this->cabecera();

        $respuesta = $this->postJson('/api/mobile/peliculas', [
            'titulo' => 'A-145-TOY STORY', 'duracion' => 81, 'formato' => 'hd', 'categoria_id' => $this->categoria->id,
            'sinopsis' => 'Juguetes que cobran vida.', 'imagen_estreno_url' => 'https://8.8.8.8/toy.jpg',
            'mostrar_en_estrenos' => true, 'orden_estreno' => 2,
        ], $h)->assertCreated()
            ->assertJsonPath('data.mostrar_en_estrenos', true)
            ->assertJsonPath('data.orden_estreno', 2);

        $pelicula = Pelicula::findOrFail($respuesta->json('data.id'));
        $this->assertNotNull($pelicula->imagen_estreno);
        Storage::disk('public')->assertExists($pelicula->imagen_estreno);
        $this->assertNotNull($respuesta->json('data.imagen'));
    }

    public function test_showcase_without_poster_is_rejected(): void
    {
        $h = $this->cabecera();

        $this->postJson('/api/mobile/peliculas', [
            'titulo' => 'SIN POSTER', 'duracion' => 90, 'formato' => 'HD', 'categoria_id' => $this->categoria->id,
            'mostrar_en_estrenos' => true,
        ], $h)->assertStatus(422)->assertJsonPath('success', false);

        $this->assertSame(0, Pelicula::count());
    }

    public function test_editing_from_the_app_keeps_the_showcase(): void
    {
        $h = $this->cabecera();
        $pelicula = Pelicula::query()->forceCreate([
            'titulo' => 'COCO', 'duracion' => 100, 'formato' => 'HD', 'categoria_id' => $this->categoria->id,
            'estado' => 'disponible', 'mostrar_en_estrenos' => true, 'imagen_estreno' => 'peliculas/estrenos/coco.jpg', 'orden_estreno' => 3,
        ]);

        $this->putJson('/api/mobile/peliculas/' . $pelicula->id, [
            'titulo' => 'COCO', 'duracion' => 105, 'formato' => 'HD', 'categoria_id' => $this->categoria->id,
        ], $h)->assertOk()->assertJsonPath('data.duracion', 105);

        $pelicula->refresh();
        $this->assertTrue((bool) $pelicula->mostrar_en_estrenos);
        $this->assertSame(3, (int) $pelicula->orden_estreno);
    }
}

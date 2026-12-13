<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Categoria;
use App\Models\Pelicula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PeliculaEdicionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Pelicula $pelicula;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
        $categoria = Categoria::create(['nombre' => 'ACCION']);
        $this->pelicula = Pelicula::create(['titulo' => 'Zambezia', 'duracion' => 86, 'formato' => '4K UHD', 'categoria_id' => $categoria->id, 'estado' => 'disponible']);
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + ['titulo' => 'Zambezia', 'duracion' => 86, 'formato' => '4K UHD', 'categoria_id' => $this->pelicula->categoria_id];
    }

    private function guardar(array $cambios = [])
    {
        return $this->actingAs($this->admin)
            ->from('/peliculas/' . $this->pelicula->id . '/edit')
            ->put('/peliculas/' . $this->pelicula->id, $this->datos($cambios));
    }

    public function test_form_shows_current_values_and_a_format_list(): void
    {
        $this->actingAs($this->admin)
            ->get('/peliculas/' . $this->pelicula->id . '/edit')
            ->assertOk()
            ->assertSee('value="Zambezia"', false)
            ->assertSee('<option value="4K UHD" selected>4K UHD</option>', false)
            ->assertSee('<option value="BLU-RAY" >BLU-RAY</option>', false)
            ->assertDontSee('2D Dob')
            ->assertDontSee('¿Guardar cambios?');
    }

    public function test_unusual_format_is_kept_as_an_option(): void
    {
        $this->pelicula->update(['formato' => 'VHS']);

        $this->actingAs($this->admin)
            ->get('/peliculas/' . $this->pelicula->id . '/edit')
            ->assertSee('<option value="VHS" selected>VHS</option>', false);
    }

    public function test_saves_changes_and_records_them(): void
    {
        $this->guardar(['titulo' => 'Zambezia 2', 'duracion' => 90])
            ->assertRedirect(route('peliculas.index'))
            ->assertSessionHas('success');

        $this->assertSame('Zambezia 2', $this->pelicula->fresh()->titulo);

        $log = AuditLog::where('action', 'movies.updated')->where('subject_id', $this->pelicula->id)->first();
        $this->assertSame('Zambezia', $log->metadata['antes']['titulo']);
        $this->assertSame('Zambezia 2', $log->metadata['despues']['titulo']);
    }

    public function test_duration_must_be_positive(): void
    {
        foreach ([0, -5] as $duracion) {
            $this->guardar(['duracion' => $duracion])->assertSessionHasErrors('duracion');
        }

        $this->assertSame(86, (int) $this->pelicula->fresh()->duracion);
    }

    public function test_errors_are_shown_and_what_was_written_stays(): void
    {
        $this->actingAs($this->admin)
            ->from('/peliculas/' . $this->pelicula->id . '/edit')
            ->followingRedirects()
            ->put('/peliculas/' . $this->pelicula->id, $this->datos(['titulo' => 'Nuevo nombre', 'duracion' => 0]))
            ->assertSee('No se guardó. Revisa esto:')
            ->assertSee('La duración debe ser de al menos 1 minuto.')
            ->assertSee('value="Nuevo nombre"', false);
    }

    public function test_turning_off_premieres_stays_off_after_an_error(): void
    {
        $this->pelicula->update(['mostrar_en_estrenos' => true, 'imagen_estreno' => 'peliculas/estrenos/x.jpg']);

        $this->actingAs($this->admin)
            ->from('/peliculas/' . $this->pelicula->id . '/edit')
            ->followingRedirects()
            ->put('/peliculas/' . $this->pelicula->id, $this->datos(['duracion' => 0]))
            ->assertDontSee('value="1" checked', false)
            ->assertSee('id="estrenosFields" class="ue-estrenos"  hidden', false);
    }

    public function test_premiere_needs_a_poster(): void
    {
        $this->guardar(['mostrar_en_estrenos' => 1])->assertSessionHasErrors('imagen_estreno');

        $this->assertFalse((bool) $this->pelicula->fresh()->mostrar_en_estrenos);
    }

    public function test_poster_can_be_uploaded_and_removed(): void
    {
        Storage::fake('public');

        $this->guardar(['mostrar_en_estrenos' => 1, 'imagen_estreno' => UploadedFile::fake()->image('poster.jpg', 200, 300)])->assertSessionHas('success');
        $ruta = $this->pelicula->fresh()->imagen_estreno;
        Storage::disk('public')->assertExists($ruta);

        $this->actingAs($this->admin)
            ->get('/peliculas/' . $this->pelicula->id . '/edit')
            ->assertSee('Quitar el póster actual');

        $this->guardar(['eliminar_imagen_estreno' => 1])->assertSessionHas('success');
        Storage::disk('public')->assertMissing($ruta);
        $this->assertNull($this->pelicula->fresh()->imagen_estreno);
    }

    public function test_requires_edit_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/peliculas/' . $this->pelicula->id . '/edit')->assertForbidden();
    }
}

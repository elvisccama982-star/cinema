<?php

namespace Tests\Feature;

use App\Models\Alquiler;
use App\Models\AuditLog;
use App\Models\Categoria;
use App\Models\Pelicula;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PeliculasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Categoria $accion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('super-admin', 'web'));
        $this->accion = Categoria::create(['nombre' => 'ACCION']);
    }

    private function pelicula(string $titulo, array $datos = []): Pelicula
    {
        return Pelicula::create($datos + ['titulo' => $titulo, 'duracion' => 100, 'formato' => 'BLU-RAY', 'categoria_id' => $this->accion->id, 'estado' => 'disponible']);
    }

    private function alquilar(Pelicula $pelicula, int $veces = 1): void
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');
        foreach (range(1, $veces) as $vez) {
            Alquiler::create(['cliente' => 'Ana', 'pelicula_id' => $pelicula->id, 'sala_id' => 1, 'hora_entrada' => '10:00:00', 'hora_salida' => '12:00:00', 'precio' => 20, 'estado' => 'pagado']);
        }
    }

    private function csv(string $contenido): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'prueba') . '.csv';
        file_put_contents($ruta, $contenido);

        return new UploadedFile($ruta, 'peliculas.csv', 'text/csv', null, true);
    }

    private function exportarFilas(string $consulta = ''): array
    {
        ob_start();
        $respuesta = $this->actingAs($this->admin)->get('/peliculas/export-excel' . $consulta);
        $respuesta->assertOk();
        $base = $respuesta->baseResponse;
        $base instanceof \Symfony\Component\HttpFoundation\StreamedResponse ? $base->sendContent() : null;
        $contenido = ob_get_clean();
        $ruta = tempnam(sys_get_temp_dir(), 'export') . '.xlsx';
        file_put_contents($ruta, $contenido);

        return (new FastExcel())->import($ruta)->all();
    }

    public function test_sort_by_title_and_by_most_rented(): void
    {
        $this->pelicula('Zorro');
        $popular = $this->pelicula('Mundo');
        $this->pelicula('Abeja');
        $this->alquilar($popular, 3);

        $this->actingAs($this->admin)
            ->get('/peliculas?orden=titulo')
            ->assertSeeInOrder(['Abeja', 'Mundo', 'Zorro']);

        $this->actingAs($this->admin)
            ->get('/peliculas?orden=populares')
            ->assertSeeInOrder(['Mundo', 'Abeja', 'Zorro'])
            ->assertSee('3 veces');
    }

    public function test_export_links_keep_the_filters(): void
    {
        $this->actingAs($this->admin)
            ->get('/peliculas?search=abc&orden=titulo')
            ->assertSee(e(route('peliculas.export-excel', ['search' => 'abc', 'orden' => 'titulo'])), false)
            ->assertSee(e(route('peliculas.export-pdf', ['search' => 'abc', 'orden' => 'titulo'])), false);
    }

    public function test_excel_exports_what_is_filtered_with_readable_columns(): void
    {
        $this->pelicula('Abeja');
        $this->pelicula('Zorro');

        $filas = $this->exportarFilas('?search=Abe');

        $this->assertCount(1, $filas);
        $this->assertSame('Abeja', $filas[0]['Título']);
        $this->assertSame('ACCION', $filas[0]['Categoría']);
        $this->assertSame('Disponible', $filas[0]['Estado']);
    }

    public function test_pdf_exports_what_is_filtered(): void
    {
        $this->pelicula('Abeja');

        $this->actingAs($this->admin)->get('/peliculas/exportar-pdf?search=Abe')->assertOk();
    }

    public function test_import_reads_csv_with_the_headers_of_the_template(): void
    {
        $archivo = $this->csv("Título,Duración (minutos),Formato,Categoría\nEJEMPLO - borra esta fila,120,BLU-RAY,ACCION\nMatrix,136,blua-ray,accion\n");

        $this->actingAs($this->admin)
            ->post('/peliculas/import', ['file' => $archivo])
            ->assertSessionHas('success', '1 película importada.')
            ->assertSessionMissing('error');

        $this->assertDatabaseHas('peliculas', ['titulo' => 'Matrix', 'duracion' => 136, 'formato' => 'BLU-RAY', 'categoria_id' => $this->accion->id, 'estado' => 'disponible']);
        $this->assertDatabaseMissing('peliculas', ['titulo' => 'EJEMPLO - borra esta fila']);
        $this->assertSame(1, AuditLog::where('action', 'movies.imported')->count());
    }

    public function test_import_reads_excel_and_the_template_is_valid(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xls') . '.xlsx';
        copy(public_path('plantillas/plantilla_peliculas.xlsx'), $ruta);
        $archivo = new UploadedFile($ruta, 'plantilla.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        // La fila de ejemplo de la plantilla se ignora
        $this->actingAs($this->admin)
            ->post('/peliculas/import', ['file' => $archivo])
            ->assertSessionHas('success', '0 películas importadas.');

        $this->assertSame(0, Pelicula::count());
    }

    public function test_import_skips_bad_rows_and_explains_why(): void
    {
        $this->pelicula('Ya Existe');
        $archivo = $this->csv("Título,Duración (minutos),Formato,Categoría\nya existe,100,DVD,ACCION\nSin Duracion,,DVD,ACCION\nSin Formato,100,,ACCION\nMala Categoria,100,DVD,NOEXISTE\nBuena,90,DVD,ACCION\nBuena,90,DVD,ACCION\n");

        $respuesta = $this->actingAs($this->admin)->post('/peliculas/import', ['file' => $archivo]);

        $respuesta->assertSessionHas('success', '1 película importada.');
        $aviso = session('error');
        $this->assertStringContainsString('Fila 2 (ya existe): ya existe', $aviso);
        $this->assertStringContainsString('Fila 3 (Sin Duracion): falta la duración', $aviso);
        $this->assertStringContainsString('Fila 5 (Mala Categoria): la categoría no existe', $aviso);
        $this->assertSame(1, Pelicula::where('titulo', 'Buena')->count());
    }

    public function test_import_rejects_other_files(): void
    {
        $this->actingAs($this->admin)
            ->post('/peliculas/import', ['file' => UploadedFile::fake()->create('foto.png', 10, 'image/png')])
            ->assertSessionHasErrors('file');
        $this->actingAs($this->admin)->post('/peliculas/import', [])->assertSessionHasErrors('file');
    }

    public function test_new_movie_needs_a_duration_and_keeps_what_was_written(): void
    {
        $this->actingAs($this->admin)
            ->from('/peliculas')
            ->post('/peliculas', ['titulo' => 'Sin tiempo', 'horas' => 0, 'minutos' => 0, 'formato' => 'DVD', 'categoria_id' => $this->accion->id])
            ->assertSessionHasErrors('horas')
            ->assertSessionHasInput('titulo', 'Sin tiempo');

        $this->assertSame(0, Pelicula::count());

        $this->actingAs($this->admin)
            ->get('/peliculas')
            ->assertSee('value="Sin tiempo"', false);
    }

    public function test_format_is_saved_with_one_spelling(): void
    {
        $this->actingAs($this->admin)
            ->post('/peliculas', ['titulo' => 'Uno', 'horas' => 1, 'minutos' => 30, 'formato' => 'Blu-ray', 'categoria_id' => $this->accion->id]);
        $this->assertDatabaseHas('peliculas', ['titulo' => 'Uno', 'formato' => 'BLU-RAY']);

        $pelicula = Pelicula::first();
        $this->actingAs($this->admin)
            ->put('/peliculas/' . $pelicula->id, ['titulo' => 'Uno', 'duracion' => 90, 'formato' => '4k uhd', 'categoria_id' => $this->accion->id]);
        $this->assertSame('4K UHD', $pelicula->fresh()->formato);
    }

    public function test_page_title_is_consistent(): void
    {
        $this->actingAs($this->admin)
            ->get('/peliculas')
            ->assertSee('<div class="hp-topbar__titulo">Películas</div>', false);
    }
}

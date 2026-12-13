<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Pelicula;
use App\Support\EnlaceExterno;
use App\Support\EstadoRecursos;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\PdfBranding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;

class PeliculaController extends Controller
{
    public function index(Request $request)
    {
        $this->requireAnyPermission(['movies.view']);

        $estadoFiltro = $request->string('estado_filtro')->toString();
        $duracionFiltro = $request->string('duracion_filtro')->toString();
        $orden = $request->string('orden')->toString();
        $enFuncion = fn ($rentalsQuery) => $rentalsQuery->where('estado', 'pendiente');

        $porPagina = min(max($request->integer('entries', 10), 5), 100);

        $peliculas = $this->filtrar($request)
            ->with(['categoria', 'alquilerActivo.sala', 'alquilerActivo.clienteRegistro'])
            ->withCount('alquileres')
            ->paginate($porPagina)
            ->withQueryString(); // conservar filtros y búsqueda al cambiar de página

        $resumen = [
            'total' => Pelicula::count(),
            'alquilada' => Pelicula::whereHas('alquileres', $enFuncion)->count(),
            'proxima_a_estrenar' => Pelicula::where('mostrar_en_estrenos', true)->whereDoesntHave('alquileres', $enFuncion)->count(),
        ];
        $resumen['disponible'] = $resumen['total'] - $resumen['alquilada'] - $resumen['proxima_a_estrenar'];

        $categorias = Categoria::orderBy('nombre')->get();
        $formatos = Pelicula::query()
            ->select('formato')
            ->whereNotNull('formato')
            ->distinct()
            ->orderBy('formato')
            ->pluck('formato');

        return view('peliculas.index', compact('peliculas', 'categorias', 'formatos', 'estadoFiltro', 'duracionFiltro', 'resumen', 'porPagina', 'orden'));
    }

    /** Lista y exportaciones usan los mismos filtros: se exporta lo que se está viendo. */
    private function filtrar(Request $request)
    {
        $query = Pelicula::query();
        $enFuncion = fn ($rentalsQuery) => $rentalsQuery->where('estado', 'pendiente');
        $estado = $request->string('estado_filtro')->toString();
        $duracion = $request->string('duracion_filtro')->toString();

        $query->when($request->filled('categoria_id'), fn ($q) => $q->where('categoria_id', $request->input('categoria_id')));
        $query->when($request->filled('formato'), fn ($q) => $q->where('formato', $request->string('formato')->toString()));
        $query->when($request->filled('search'), fn ($q) => $q->where('titulo', 'like', '%' . $request->input('search') . '%'));

        // "En función" = tiene un servicio en curso (los cancelados y pagados ya no cuentan)
        if ($estado === 'alquilada') {
            $query->whereHas('alquileres', $enFuncion);
        } elseif ($estado === 'proxima_a_estrenar') {
            $query->where('mostrar_en_estrenos', true)->whereDoesntHave('alquileres', $enFuncion);
        } elseif ($estado === 'disponible') {
            $query->where('mostrar_en_estrenos', false)->whereDoesntHave('alquileres', $enFuncion);
        }

        if ($duracion === 'corta') {
            $query->where('duracion', '<', 90);
        } elseif ($duracion === 'media') {
            $query->whereBetween('duracion', [90, 120]);
        } elseif ($duracion === 'larga') {
            $query->where('duracion', '>', 120);
        }

        match ($request->string('orden')->toString()) {
            'titulo' => $query->orderBy('titulo'),
            'populares' => $query->withCount('alquileres')->orderByDesc('alquileres_count')->orderBy('titulo'),
            default => $query->orderByDesc('id'),
        };

        return $query;
    }

    /** Un solo nombre por formato: evita "BLUA-RAY" o "bluu" al crear, editar o importar. */
    private function normalizarFormato(string $formato): string
    {
        $limpio = mb_strtoupper(trim($formato));

        return match (true) {
            str_starts_with($limpio, 'BLU') => 'BLU-RAY',
            str_starts_with($limpio, '4K') => '4K UHD',
            default => $limpio,
        };
    }

    public function estrenos()
    {
        $peliculas = $this->estrenosQuery()->get();

        return view('peliculas.estrenos', compact('peliculas'));
    }

    public function estrenosTv()
    {
        // withExists: saber qué película se está proyectando ahora mismo
        $peliculas = $this->estrenosQuery()
            ->withExists(['alquileres as en_funcion' => fn ($q) => $q->where('estado', 'pendiente')])
            ->limit(12)
            ->get();
        $destacada = $peliculas->first();
        $secundarias = $peliculas->skip(1)->values();

        return view('peliculas.estrenos-tv', compact('peliculas', 'destacada', 'secundarias'));
    }

    public function create()
    {
        $this->requireAnyPermission(['movies.create']);

        $categorias = Categoria::all();

        return view('peliculas.create', compact('categorias'));
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['movies.create']);

        $isApi = $this->isApiRequest($request);

        $validated = $request->validate($isApi ? [
            'titulo' => 'required|string|max:255',
            'duracion' => 'required|integer|min:1',
            'formato' => 'required|string|max:50',
            'categoria_id' => 'required|exists:categorias,id',
            'estado' => 'sometimes|in:disponible,alquilada',
            'sinopsis' => 'nullable|string|max:5000',
            'mostrar_en_estrenos' => 'sometimes|boolean',
            'imagen_estreno' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'imagen_estreno_url' => 'nullable|url|max:2048',
            'orden_estreno' => 'nullable|integer|min:1|max:999',
        ] : [
            'titulo' => 'required|string|max:255',
            'horas' => 'nullable|integer|min:0',
            'minutos' => 'nullable|integer|min:0|max:59',
            'formato' => 'required|string|max:50',
            'categoria_id' => 'required|exists:categorias,id',
            'estado' => 'sometimes|in:disponible,alquilada',
            'sinopsis' => 'nullable|string|max:5000',
            'mostrar_en_estrenos' => 'sometimes|boolean',
            'imagen_estreno' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'imagen_estreno_url' => 'nullable|url|max:2048',
            'orden_estreno' => 'nullable|integer|min:1|max:999',
        ]);

        $imagenEstrenoPath = null;

        if ($request->hasFile('imagen_estreno')) {
            $imagenEstrenoPath = $request->file('imagen_estreno')->store('peliculas/estrenos', 'public');
        } elseif (filled($request->input('imagen_estreno_url'))) {
            $imagenEstrenoPath = $this->downloadEstrenoImageFromUrl($request->input('imagen_estreno_url'));

            if (! $imagenEstrenoPath) {
                return back()
                    ->withErrors(['imagen_estreno_url' => 'No se pudo obtener una imagen valida desde ese enlace.'])
                    ->withInput();
            }
        }

        if ($request->boolean('mostrar_en_estrenos') && ! $imagenEstrenoPath) {
            return back()
                ->withErrors(['imagen_estreno' => 'Sube una imagen o pega un enlace para mostrar la pelicula en estrenos.'])
                ->withInput();
        }

        $duracion = $isApi
            ? (int) $validated['duracion']
            : (((int) $request->horas * 60) + (int) $request->minutos);

        if ($duracion < 1) {
            return back()->withInput()->withErrors(['horas' => 'Indica la duración de la película.']);
        }

        $pelicula = Pelicula::create([
            'titulo' => $validated['titulo'],
            'duracion' => $duracion,
            'formato' => $this->normalizarFormato($validated['formato']),
            'categoria_id' => $validated['categoria_id'],
            'estado' => 'disponible',
            'sinopsis' => $validated['sinopsis'] ?? null,
            'mostrar_en_estrenos' => $request->boolean('mostrar_en_estrenos'),
            'imagen_estreno' => $imagenEstrenoPath,
            'orden_estreno' => $request->boolean('mostrar_en_estrenos') ? $request->input('orden_estreno') : null,
        ]);

        if ($isApi) {
            return response()->json([
                'success' => true,
                'message' => 'Pelicula creada correctamente.',
                'data' => $this->mapMovieForApi($pelicula->fresh('categoria')),
            ], 201);
        }

        return redirect()
            ->route('peliculas.index')
            ->with('success', 'Película guardada correctamente.');
    }

    public function show(Pelicula $pelicula)
    {
        $this->requireAnyPermission(['movies.view']);

        $pelicula->load([
            'categoria',
            'alquilerActivo.sala',
            'alquilerActivo.clienteRegistro',
            'alquilerActivo.productos',
            'alquilerActivo.ventas.detalles.producto',
            'alquilerActivo.registradoPor',
        ]);

        return view('peliculas.show', compact('pelicula'));
    }

    public function edit(Pelicula $pelicula)
    {
        $this->requireAnyPermission(['movies.edit']);

        $categorias = Categoria::all();

        return view('peliculas.edit', compact('pelicula', 'categorias'));
    }

    public function update(Request $request, $id)
    {
        $this->requireAnyPermission(['movies.edit']);

        $pelicula = Pelicula::findOrFail($id);
        $isApi = $this->isApiRequest($request);

        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'duracion' => 'required|integer|min:1|max:1000',
            'formato' => 'required|string|max:255',
            'categoria_id' => 'required|exists:categorias,id',
            'estado' => 'sometimes|in:disponible,alquilada',
            'sinopsis' => 'nullable|string|max:5000',
            'mostrar_en_estrenos' => 'sometimes|boolean',
            'imagen_estreno' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'imagen_estreno_url' => 'nullable|url|max:2048',
            'orden_estreno' => 'nullable|integer|min:1|max:999',
            'eliminar_imagen_estreno' => 'nullable|boolean',
        ], [
            'duracion.min' => 'La duración debe ser de al menos 1 minuto.',
            'duracion.max' => 'La duración no puede pasar de 1000 minutos.',
            'imagen_estreno.max' => 'La imagen no puede pesar más de 3 MB.',
            'imagen_estreno.mimes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'imagen_estreno.image' => 'El archivo debe ser una imagen.',
            'imagen_estreno_url.url' => 'El enlace del póster no es válido.',
            'orden_estreno.min' => 'El orden debe ser 1 o mayor.',
        ], [
            'titulo' => 'título',
            'duracion' => 'duración',
            'categoria_id' => 'categoría',
        ]);

        $datosAnteriores = $pelicula->only(['titulo', 'duracion', 'formato', 'categoria_id', 'mostrar_en_estrenos']);

        if ($request->boolean('eliminar_imagen_estreno') && $pelicula->imagen_estreno) {
            Storage::disk('public')->delete($pelicula->imagen_estreno);
            $pelicula->imagen_estreno = null;
        }

        if (filled($request->input('imagen_estreno_url'))) {
            $remoteImagePath = $this->downloadEstrenoImageFromUrl($request->input('imagen_estreno_url'));

            if (! $remoteImagePath) {
                return back()
                    ->withErrors(['imagen_estreno_url' => 'No se pudo obtener una imagen valida desde ese enlace.'])
                    ->withInput();
            }

            if ($pelicula->imagen_estreno) {
                Storage::disk('public')->delete($pelicula->imagen_estreno);
            }

            $pelicula->imagen_estreno = $remoteImagePath;
        }

        if ($request->hasFile('imagen_estreno')) {
            if ($pelicula->imagen_estreno) {
                Storage::disk('public')->delete($pelicula->imagen_estreno);
            }

            $pelicula->imagen_estreno = $request->file('imagen_estreno')->store('peliculas/estrenos', 'public');
        }

        if (
            $request->boolean('mostrar_en_estrenos')
            && ! $pelicula->imagen_estreno
        ) {
            return back()
                ->withErrors(['imagen_estreno' => 'Sube una imagen o pega un enlace para activar esta pelicula en estrenos.'])
                ->withInput();
        }

        $validated['mostrar_en_estrenos'] = $request->boolean('mostrar_en_estrenos');
        $validated['orden_estreno'] = $request->boolean('mostrar_en_estrenos')
            ? $request->input('orden_estreno')
            : null;

        // El estado no se elige a mano: "Alquilada" sin servicio ocultaba la película al crear servicios
        unset($validated['estado'], $validated['imagen_estreno'], $validated['imagen_estreno_url'], $validated['eliminar_imagen_estreno']);

        $validated['formato'] = $this->normalizarFormato($validated['formato']);

        $pelicula->update($validated);
        $pelicula->save();
        EstadoRecursos::pelicula($pelicula->id);

        AuditLogger::log('movies.updated', $pelicula, [
            'antes' => $datosAnteriores,
            'despues' => $pelicula->only(array_keys($datosAnteriores)),
        ], 'Editó una película.');

        if ($isApi) {
            return response()->json([
                'success' => true,
                'message' => 'Pelicula actualizada correctamente.',
                'data' => $this->mapMovieForApi($pelicula->fresh('categoria')),
            ]);
        }

        return redirect()
            ->route('peliculas.index')
            ->with('success', 'Película actualizada correctamente.');
    }

    public function destroy(Pelicula $pelicula)
    {
        $request = request();
        $user = $request->user();

        if (! $user || ! $user->can('movies.delete')) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'No tienes permiso para eliminar.'], 403);
            }

            return redirect()
                ->route('peliculas.index')
                ->withErrors(['error' => 'No tienes permiso para eliminar.']);
        }

        if (! AdminCodeGuard::validate($request->input('codigo_admin'))) {
            if ($request->expectsJson()) {
                return response()->json(['error' => AdminCodeGuard::errorMessage()], 401);
            }

            return redirect()
                ->route('peliculas.index')
                ->withErrors(['error' => AdminCodeGuard::errorMessage()]);
        }

        if ($motivo = $this->motivoNoEliminable($pelicula)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $motivo], 422);
            }

            return redirect()->route('peliculas.index')->withErrors(['error' => $motivo]);
        }

        AuditLogger::log(
            'movies.deleted',
            $pelicula,
            [
                'pelicula_id' => $pelicula->id,
                'titulo' => $pelicula->titulo,
            ],
            'Elimino una pelicula.'
        );

        $imagen = $pelicula->imagen_estreno;
        $pelicula->delete();

        // Borrar la imagen solo después de eliminar el registro con éxito
        if ($imagen) {
            Storage::disk('public')->delete($imagen);
        }

        return redirect()
            ->route('peliculas.index')
            ->with('success', 'Pelicula eliminada correctamente.');
    }

    public function eliminarConCodigo(Request $request, $id)
    {
        if (! $this->userCan('movies.delete')) {
            return response()->json(['error' => 'No tienes permiso para eliminar.'], 403);
        }

        $request->validate([
            'codigo_admin' => 'required|string',
        ]);

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return response()->json(['error' => AdminCodeGuard::errorMessage()], 401);
        }

        $pelicula = Pelicula::find($id);
        if (! $pelicula) {
            return response()->json(['error' => 'Pelicula no encontrada.'], 404);
        }

        if ($motivo = $this->motivoNoEliminable($pelicula)) {
            return response()->json(['error' => $motivo], 422);
        }

        AuditLogger::log(
            'movies.deleted',
            $pelicula,
            [
                'pelicula_id' => $pelicula->id,
                'titulo' => $pelicula->titulo,
            ],
            'Elimino una pelicula.'
        );

        $imagen = $pelicula->imagen_estreno;
        $pelicula->delete();

        // Borrar la imagen solo después de eliminar el registro con éxito
        if ($imagen) {
            Storage::disk('public')->delete($imagen);
        }
        Log::info("Pelicula {$id} eliminada por user_id=" . $request->user()->id);

        return response()->json(['success' => 'Pelicula eliminada correctamente.']);
    }

    /**
     * Una película con servicios registrados no se elimina: se perdería ese historial.
     */
    public function motivoNoEliminable(Pelicula $pelicula): ?string
    {
        $servicios = $pelicula->alquileres()->count();

        if ($servicios === 0) {
            return null;
        }

        return "No se puede eliminar: la película tiene {$servicios} servicio(s) registrados y se perdería ese historial.";
    }

    public function apiPeliculas(Request $request)
    {
        $this->requireAnyPermission(['movies.view']);

        $perPage = $this->porPagina($request, 5);
        $page = $request->get('page', 1);
        $search = $request->get('search');
        $estado = $request->get('estado');
        $categoriaId = $request->get('categoria_id');

        $query = Pelicula::with('categoria')->orderByDesc('id');

        if ($search) {
            $query->where('titulo', 'like', '%' . $search . '%');
        }

        if ($estado) {
            $query->where('estado', $estado);
        }

        if ($categoriaId) {
            $query->where('categoria_id', $categoriaId);
        }

        $peliculas = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $peliculas->getCollection()->map(fn (Pelicula $pelicula) => $this->mapMovieForApi($pelicula))->values(),
            'meta' => [
                'current_page' => $peliculas->currentPage(),
                'last_page' => $peliculas->lastPage(),
                'per_page' => $peliculas->perPage(),
                'total' => $peliculas->total(),
            ],
        ]);
    }

    public function apiShow(Pelicula $pelicula)
    {
        $this->requireAnyPermission(['movies.view']);

        return response()->json([
            'success' => true,
            'data' => $this->mapMovieForApi($pelicula->load('categoria')),
        ]);
    }

    public function totalPeliculas()
    {
        return response()->json([
            'totalPeliculas' => Pelicula::count(),
        ]);
    }

    public function search(Request $request)
    {
        if (! $this->userCan('movies.view')) {
            return response()->json(['peliculas' => []], 403);
        }

        $term = $request->get('term');
        $categoriaId = $request->get('categoria_id');

        $query = Pelicula::query();

        if ($term) {
            $query->where('titulo', 'like', "%{$term}%");
        }

        if ($categoriaId) {
            $query->where('categoria_id', $categoriaId);
        }

        $peliculas = $query->limit(10)->get(['id', 'titulo', 'duracion']);

        return response()->json([
            'peliculas' => $peliculas,
        ]);
    }

    public function posterSuggestions(Request $request)
    {
        $this->requireAnyPermission(['movies.create', 'movies.edit']);

        $validated = $request->validate([
            'q' => 'required|string|max:255',
        ]);

        if (! $this->tmdbIsConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Configura TMDB_API_KEY o TMDB_READ_ACCESS_TOKEN en el archivo .env para buscar posters.',
            ], 503);
        }

        return response()->json([
            'success' => true,
            'data' => $this->searchPosterCandidates($validated['q']),
        ]);
    }

    public function posterDetails(Request $request)
    {
        $this->requireAnyPermission(['movies.create', 'movies.edit']);

        $validated = $request->validate([
            'tmdb_id' => 'required|integer|min:1',
        ]);

        if (! $this->tmdbIsConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'Configura TMDB_API_KEY o TMDB_READ_ACCESS_TOKEN en el archivo .env para consultar la duración.',
            ], 503);
        }

        $payload = $this->tmdbGet('movie/' . (int) $validated['tmdb_id'], [
            'language' => (string) config('services.tmdb.language', 'es-PE'),
        ]);

        if (! $payload) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo consultar el detalle de la película en TMDb.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'runtime' => isset($payload['runtime']) ? (int) $payload['runtime'] : null,
                'title' => $payload['title'] ?? $payload['original_title'] ?? null,
            ],
        ]);
    }

    public function exportToPDF(Request $request)
    {
        $this->requireAnyPermission(['movies.view']);

        $peliculas = $this->filtrar($request)->with('categoria')->get();
        $branding = PdfBranding::report('Reporte de peliculas', 'Catalogo general de peliculas registradas en el sistema.', [
            ['label' => 'Fecha de emision', 'value' => now('America/Lima')->format('d/m/Y H:i')],
            ['label' => 'Total registradas', 'value' => $peliculas->count() . ' peliculas'],
            ['label' => 'Generado por', 'value' => auth()->user()->name ?? 'Sistema'],
        ]);

        $pdf = Pdf::loadView('peliculas.pdf', compact('peliculas', 'branding'));

        return $pdf->stream('peliculas.pdf');
    }

    public function import(Request $request)
    {
        $this->requireAnyPermission(['movies.create']);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,csv,txt|max:5120',
        ], [
            'file.required' => 'Selecciona un archivo para importar.',
            'file.mimes' => 'El archivo debe ser Excel (.xlsx) o CSV.',
            'file.max' => 'El archivo no puede pesar más de 5 MB.',
        ]);

        // El lector decide el tipo por la extensión, y el archivo subido no la conserva
        $extension = strtolower($request->file('file')->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv';
        $temporal = tempnam(sys_get_temp_dir(), 'peliculas') . '.' . $extension;
        copy($request->file('file')->getRealPath(), $temporal);

        try {
            $filas = (new FastExcel())->import($temporal);
            $filaEncabezado = 1;

            // El Excel exportado con diseño trae logo y título arriba: se busca la fila con "Título"
            $tieneTitulo = fn ($fila) => collect(array_keys((array) $fila))->contains(fn ($c) => Str::slug((string) $c, '_') === 'titulo');
            if ($extension === 'xlsx' && $filas->isNotEmpty() && ! $tieneTitulo($filas->first())) {
                $tabla = \PhpOffice\PhpSpreadsheet\IOFactory::load($temporal)->getActiveSheet()->toArray(null, true, false, false);
                foreach (array_slice($tabla, 0, 20, true) as $i => $celdas) {
                    if (collect($celdas)->contains(fn ($c) => Str::slug((string) $c, '_') === 'titulo')) {
                        $encabezados = array_map(fn ($c) => (string) $c, $celdas);
                        $filas = collect(array_slice($tabla, $i + 1))
                            ->map(fn ($celdas) => array_combine($encabezados, array_pad(array_slice($celdas, 0, count($encabezados)), count($encabezados), null)));
                        $filaEncabezado = $i + 1;
                        break;
                    }
                }
            }
        } catch (\Throwable $exception) {
            return back()->with('error', 'No se pudo leer el archivo. Revisa que sea la plantilla en Excel o CSV.');
        } finally {
            @unlink($temporal);
        }

        $categorias = Categoria::all();
        $existentes = Pelicula::pluck('titulo')->mapWithKeys(fn ($titulo) => [mb_strtoupper(trim($titulo)) => true])->all();
        $nuevas = [];
        $omitidas = [];

        foreach ($filas as $indice => $fila) {
            $datos = collect($fila)->mapWithKeys(fn ($valor, $columna) => [Str::slug((string) $columna, '_') => is_scalar($valor) ? trim((string) $valor) : '']);
            $titulo = (string) ($datos['titulo'] ?? '');
            $numero = $indice + $filaEncabezado + 1; // fila real en Excel, debajo del encabezado

            if ($titulo === '' || str_starts_with(mb_strtoupper($titulo), 'EJEMPLO')) {
                continue;
            }

            $duracion = (int) ($datos['duracion_minutos'] ?? $datos['duracion'] ?? 0);
            $formato = (string) ($datos['formato'] ?? '');
            $nombreCategoria = mb_strtoupper((string) ($datos['categoria'] ?? ''));
            $categoria = $categorias->first(fn (Categoria $c) => mb_strtoupper($c->nombre) === $nombreCategoria)
                ?? $categorias->firstWhere('id', (int) ($datos['categoria_id'] ?? 0));
            $clave = mb_strtoupper($titulo);

            $motivo = match (true) {
                isset($existentes[$clave]) => 'ya existe',
                $duracion < 1 => 'falta la duración',
                $formato === '' => 'falta el formato',
                ! $categoria => 'la categoría no existe',
                default => null,
            };

            if ($motivo) {
                $omitidas[] = "Fila $numero ($titulo): $motivo";

                continue;
            }

            $existentes[$clave] = true;
            $nuevas[] = [
                'titulo' => $titulo,
                'duracion' => $duracion,
                'formato' => $this->normalizarFormato($formato),
                'categoria_id' => $categoria->id,
                'estado' => 'disponible',
                'mostrar_en_estrenos' => false,
            ];
        }

        DB::transaction(function () use ($nuevas) {
            foreach ($nuevas as $datos) {
                Pelicula::create($datos);
            }
        });

        AuditLogger::log('movies.imported', null, ['importadas' => count($nuevas), 'omitidas' => count($omitidas)], 'Importó películas desde un archivo.');

        $resultado = back()->with('success', count($nuevas) === 1 ? '1 película importada.' : count($nuevas) . ' películas importadas.');

        return $omitidas === []
            ? $resultado
            : $resultado->with('error', count($omitidas) . ' filas no se importaron. ' . implode(' · ', array_slice($omitidas, 0, 5)) . (count($omitidas) > 5 ? ' · y más.' : ''));
    }

    public function exportExcel(Request $request)
    {
        $this->requireAnyPermission(['movies.view']);

        $filas = $this->filtrar($request)
            ->with(['categoria', 'alquilerActivo'])
            ->withCount('alquileres')
            ->get()
            ->map(fn (Pelicula $pelicula) => [
                'ID' => $pelicula->id,
                'Título' => $pelicula->titulo,
                'Duración (minutos)' => (int) $pelicula->duracion,
                'Formato' => $pelicula->formato,
                'Categoría' => $pelicula->categoria?->nombre ?? '',
                'Estado' => $pelicula->estado_operativo_label,
                'Veces alquilada' => (int) $pelicula->alquileres_count,
            ]);

        return \App\Support\ExcelConDiseno::desdeFilas('Catálogo de películas', null, $filas, [
            'ID' => 'entero',
            'Duración (minutos)' => 'entero',
            'Veces alquilada' => ['tipo' => 'entero', 'total' => true],
        ])->descargar('peliculas_' . now('America/Lima')->format('Ymd_His') . '.xlsx');
    }

    private function mapMovieForApi(Pelicula $pelicula): array
    {
        return [
            'id' => $pelicula->id,
            'titulo' => $pelicula->titulo,
            'duracion' => (int) $pelicula->duracion,
            'duracion_formato' => $pelicula->duracion_formato,
            'formato' => $pelicula->formato,
            'categoria_id' => $pelicula->categoria_id,
            'categoria' => $pelicula->categoria?->nombre,
            'estado' => $pelicula->estado,
            'sinopsis' => $pelicula->sinopsis,
            'mostrar_en_estrenos' => (bool) $pelicula->mostrar_en_estrenos,
            'orden_estreno' => $pelicula->orden_estreno,
            'imagen_estreno' => $pelicula->imagen_estreno_url,
            'created_at' => optional($pelicula->created_at)->toISOString(),
            'updated_at' => optional($pelicula->updated_at)->toISOString(),
        ];
    }

    private function estrenosQuery()
    {
        return Pelicula::with('categoria')
            ->where('mostrar_en_estrenos', true)
            ->whereNotNull('imagen_estreno')
            ->orderByRaw('CASE WHEN orden_estreno IS NULL THEN 1 ELSE 0 END')
            ->orderBy('orden_estreno')
            ->orderByDesc('id');
    }

    private function searchPosterCandidates(string $query): array
    {
        return collect($this->searchTmdbPosterCandidates($query))
            ->filter(fn (array $candidate) => filled($candidate['image'] ?? null))
            ->unique(fn (array $candidate) => strtolower(trim(($candidate['title'] ?? '') . '|' . ($candidate['image'] ?? ''))))
            ->values()
            ->take(12)
            ->all();
    }

    private function searchTmdbPosterCandidates(string $query): array
    {
        $payload = $this->tmdbGet('search/movie', [
            'query' => $query,
            'include_adult' => 'false',
            'language' => (string) config('services.tmdb.language', 'es-PE'),
            'region' => (string) config('services.tmdb.region', 'PE'),
            'page' => 1,
        ]);

        if (! $payload) {
            return [];
        }

        return collect($payload['results'] ?? [])
            ->map(function (array $item) {
                $posterPath = $item['poster_path'] ?? null;

                if (! $posterPath) {
                    return null;
                }

                $title = trim((string) ($item['title'] ?? $item['original_title'] ?? 'Pelicula'));
                $originalTitle = trim((string) ($item['original_title'] ?? ''));
                $releaseYear = null;

                if (! empty($item['release_date'])) {
                    $timestamp = strtotime((string) $item['release_date']);
                    $releaseYear = $timestamp ? date('Y', $timestamp) : null;
                }

                $subtitleParts = array_values(array_filter([
                    $releaseYear,
                    $originalTitle !== '' && strcasecmp($originalTitle, $title) !== 0 ? 'Original: ' . $originalTitle : null,
                ]));
                $overview = trim((string) ($item['overview'] ?? ''));

                return [
                    'tmdb_id' => (int) ($item['id'] ?? 0),
                    'title' => $title !== '' ? $title : 'Pelicula',
                    'subtitle' => implode(' - ', $subtitleParts),
                    'overview' => $overview !== '' ? $overview : null,
                    'image' => $this->tmdbImageUrl($posterPath, 'original'),
                    'thumbnail' => $this->tmdbImageUrl($posterPath, 'w342'),
                    'source' => 'TMDb',
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function tmdbGet(string $path, array $query = []): ?array
    {
        $baseUrl = rtrim((string) config('services.tmdb.base_url', 'https://api.themoviedb.org/3'), '/');
        $token = trim((string) config('services.tmdb.read_access_token'));
        $apiKey = trim((string) config('services.tmdb.api_key'));

        $request = Http::timeout((int) config('services.tmdb.timeout', 15))
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 CineStation TMDb Bot']);

        if ($token !== '') {
            $request = $request->withToken($token);
        } elseif ($apiKey !== '') {
            $query['api_key'] = $apiKey;
        } else {
            return null;
        }

        $response = $request->get($baseUrl . '/' . ltrim($path, '/'), $query);

        if (! $response->successful()) {
            Log::warning('TMDb poster search failed.', [
                'path' => $path,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return [];
        }

        return $response->json();
    }

    private function tmdbImageUrl(string $posterPath, string $size = 'w500'): string
    {
        $base = rtrim((string) config('services.tmdb.image_base_url', 'https://image.tmdb.org/t/p'), '/');

        return $base . '/' . trim($size, '/') . '/' . ltrim($posterPath, '/');
    }

    private function tmdbIsConfigured(): bool
    {
        return filled(config('services.tmdb.read_access_token'))
            || filled(config('services.tmdb.api_key'));
    }

    private function downloadEstrenoImageFromUrl(string $sourceUrl): ?string
    {
        try {
            $payload = $this->resolveEstrenoImagePayload($sourceUrl);
        } catch (\Throwable) {
            return null;
        }

        if (! $payload) {
            return null;
        }

        $path = 'peliculas/estrenos/' . Str::uuid() . '.' . $payload['extension'];
        Storage::disk('public')->put($path, $payload['contents']);

        return $path;
    }

    private function resolveEstrenoImagePayload(string $sourceUrl): ?array
    {
        if (! EnlaceExterno::permitido($sourceUrl)) {
            return null;
        }

        $response = Http::timeout(15)
            ->withOptions(EnlaceExterno::opciones())
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 CineStation Estrenos Bot'])
            ->get($sourceUrl);

        if (! $response->successful()) {
            return null;
        }

        $contentType = strtolower((string) $response->header('Content-Type'));

        if (str_starts_with($contentType, 'image/')) {
            return [
                'contents' => $response->body(),
                'extension' => $this->guessImageExtension($contentType, $sourceUrl),
            ];
        }

        if (! str_contains($contentType, 'text/html')) {
            return null;
        }

        $imageUrl = $this->extractImageUrlFromHtml($response->body(), $sourceUrl);

        if (! $imageUrl || ! EnlaceExterno::permitido($imageUrl)) {
            return null;
        }

        $imageResponse = Http::timeout(15)
            ->withOptions(EnlaceExterno::opciones())
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 CineStation Estrenos Bot'])
            ->get($imageUrl);

        if (! $imageResponse->successful()) {
            return null;
        }

        $imageContentType = strtolower((string) $imageResponse->header('Content-Type'));

        if (! str_starts_with($imageContentType, 'image/')) {
            return null;
        }

        return [
            'contents' => $imageResponse->body(),
            'extension' => $this->guessImageExtension($imageContentType, $imageUrl),
        ];
    }

    private function extractImageUrlFromHtml(string $html, string $baseUrl): ?string
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        @$dom->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($dom);

        foreach ([
            "//meta[@property='og:image']/@content",
            "//meta[@name='og:image']/@content",
            "//meta[@name='twitter:image']/@content",
            "//meta[@property='twitter:image']/@content",
        ] as $query) {
            $node = $xpath->query($query)?->item(0);

            if ($node && filled($node->nodeValue)) {
                return $this->absolutizeUrl($node->nodeValue, $baseUrl);
            }
        }

        foreach ($xpath->query('//img[@src]') ?? [] as $imageNode) {
            $candidate = trim((string) $imageNode->getAttribute('src'));

            if ($candidate === '' || str_starts_with($candidate, 'data:')) {
                continue;
            }

            return $this->absolutizeUrl($candidate, $baseUrl);
        }

        return null;
    }

    private function absolutizeUrl(string $url, string $baseUrl): ?string
    {
        $url = trim($url);

        if ($url === '') {
            return null;
        }

        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        $base = parse_url($baseUrl);

        if (! $base || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }

        $scheme = $base['scheme'];
        $host = $base['host'];
        $port = isset($base['port']) ? ':' . $base['port'] : '';

        if (str_starts_with($url, '//')) {
            return $scheme . ':' . $url;
        }

        if (str_starts_with($url, '/')) {
            return $scheme . '://' . $host . $port . $url;
        }

        $basePath = isset($base['path']) ? rtrim(str_replace('\\', '/', dirname($base['path'])), '/') : '';
        $prefix = $basePath && $basePath !== '.' ? $basePath . '/' : '/';

        return $scheme . '://' . $host . $port . $prefix . ltrim($url, '/');
    }

    private function guessImageExtension(string $contentType, string $fallbackUrl): string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];

        if (isset($map[$contentType])) {
            return $map[$contentType];
        }

        $path = parse_url($fallbackUrl, PHP_URL_PATH);
        $extension = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
            ? ($extension === 'jpeg' ? 'jpg' : $extension)
            : 'jpg';
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Pelicula;
use App\Support\EstadoRecursos;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\PdfBranding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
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
        $formatoFiltro = $request->string('formato')->toString();
        $duracionFiltro = $request->string('duracion_filtro')->toString();

        $query = Pelicula::with([
            'categoria',
            'alquilerActivo.sala',
            'alquilerActivo.clienteRegistro',
            'alquilerActivo.productos',
            'alquilerActivo.ventas.detalles.producto',
            'alquilerActivo.registradoPor',
        ])->withCount('alquileres');

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }

        if ($formatoFiltro !== '') {
            $query->where('formato', $formatoFiltro);
        }

        if ($request->filled('search')) {
            $query->where('titulo', 'like', '%' . $request->input('search') . '%');
        }

        // "En función" = tiene un servicio en curso (los cancelados y pagados ya no cuentan)
        $enFuncion = fn ($rentalsQuery) => $rentalsQuery->where('estado', 'pendiente');

        if ($estadoFiltro === 'alquilada') {
            $query->whereHas('alquileres', $enFuncion);
        } elseif ($estadoFiltro === 'proxima_a_estrenar') {
            $query->where('mostrar_en_estrenos', true)->whereDoesntHave('alquileres', $enFuncion);
        } elseif ($estadoFiltro === 'disponible') {
            $query->where('mostrar_en_estrenos', false)->whereDoesntHave('alquileres', $enFuncion);
        }

        if ($duracionFiltro === 'corta') {
            $query->where('duracion', '<', 90);
        } elseif ($duracionFiltro === 'media') {
            $query->whereBetween('duracion', [90, 120]);
        } elseif ($duracionFiltro === 'larga') {
            $query->where('duracion', '>', 120);
        }

        $porPagina = min(max($request->integer('entries', 10), 5), 100);

        $peliculas = $query
            ->orderByDesc('id')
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

        return view('peliculas.index', compact('peliculas', 'categorias', 'formatos', 'estadoFiltro', 'duracionFiltro', 'resumen', 'porPagina'));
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

        $pelicula = Pelicula::create([
            'titulo' => $validated['titulo'],
            'duracion' => $duracion,
            'formato' => $validated['formato'],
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
            ->with('success', 'Pelicula guardada correctamente.');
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
            'duracion' => 'required|integer',
            'formato' => 'required|string|max:255',
            'categoria_id' => 'required|exists:categorias,id',
            'estado' => 'sometimes|in:disponible,alquilada',
            'sinopsis' => 'nullable|string|max:5000',
            'mostrar_en_estrenos' => 'sometimes|boolean',
            'imagen_estreno' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'imagen_estreno_url' => 'nullable|url|max:2048',
            'orden_estreno' => 'nullable|integer|min:1|max:999',
            'eliminar_imagen_estreno' => 'nullable|boolean',
        ]);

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

        $pelicula->update($validated);
        $pelicula->save();
        EstadoRecursos::pelicula($pelicula->id);

        if ($isApi) {
            return response()->json([
                'success' => true,
                'message' => 'Pelicula actualizada correctamente.',
                'data' => $this->mapMovieForApi($pelicula->fresh('categoria')),
            ]);
        }

        return redirect()
            ->route('peliculas.index')
            ->with('success', 'Pelicula actualizada correctamente.');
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
    private function motivoNoEliminable(Pelicula $pelicula): ?string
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

        $perPage = $request->get('per_page', 5);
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

    public function exportToPDF()
    {
        $this->requireAnyPermission(['movies.view']);

        $peliculas = Pelicula::with('categoria')->get();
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

        $file = $request->file('file');

        (new FastExcel())->import($file, function ($row) {
            return Pelicula::create([
                'titulo' => $row['titulo'],
                'duracion' => $row['duracion'],
                'formato' => $row['formato'],
                'categoria_id' => $row['categoria_id'] ?? null,
                'estado' => $row['estado'],
                'mostrar_en_estrenos' => false,
            ]);
        });

        return back()->with('success', 'Peliculas importadas correctamente.');
    }

    public function exportExcel()
    {
        $this->requireAnyPermission(['movies.view']);

        $peliculas = Pelicula::all(['id', 'titulo', 'duracion', 'formato', 'categoria_id', 'estado']);

        return (new FastExcel($peliculas))->download('peliculas.xlsx');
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
        $payload = $this->resolveEstrenoImagePayload($sourceUrl);

        if (! $payload) {
            return null;
        }

        $path = 'peliculas/estrenos/' . Str::uuid() . '.' . $payload['extension'];
        Storage::disk('public')->put($path, $payload['contents']);

        return $path;
    }

    private function resolveEstrenoImagePayload(string $sourceUrl): ?array
    {
        $response = Http::timeout(15)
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

        if (! $imageUrl) {
            return null;
        }

        $imageResponse = Http::timeout(15)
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

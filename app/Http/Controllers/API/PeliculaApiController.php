<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\API\Concerns\RespuestaWeb;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PeliculaController as WebPeliculaController;
use App\Models\Pelicula;
use Illuminate\Http\Request;

class PeliculaApiController extends Controller
{
    use RespuestaWeb;

    public function index(Request $request)
    {
        $query = Pelicula::with('categoria:id,nombre')->orderByDesc('id');

        if ($request->filled('search')) {
            $query->where('titulo', 'like', '%' . $request->input('search') . '%');
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->integer('categoria_id'));
        }

        $peliculas = $query->paginate($this->porPagina($request));
        $peliculas->getCollection()->transform(fn (Pelicula $pelicula) => $this->mapMovie($pelicula));

        return response()->json([
            'success' => true,
            'data' => $peliculas,
        ]);
    }

    /** Detalle como la vista "show" de la web: servicio en curso, consumo e historial. */
    public function show(Pelicula $pelicula)
    {
        $pelicula->load([
            'categoria:id,nombre',
            'alquilerActivo.sala:id,nombre,tipo',
            'alquilerActivo.clienteRegistro',
            'alquilerActivo.registradoPor:id,name',
            'alquilerActivo.ventas' => fn ($v) => $v->where('estado', 'pendiente')->with('detalles.producto:id,nombre'),
        ]);

        $activo = $pelicula->alquilerActivo;
        $consumo = $activo
            ? $activo->ventas->flatMap->detalles->map(fn ($d) => [
                'nombre' => $d->producto?->nombre ?? 'Producto',
                'cantidad' => (int) $d->cantidad,
                'subtotal' => round((float) $d->subtotal, 2),
            ])->values()
            : collect();
        $historial = $pelicula->alquileres();

        return response()->json([
            'success' => true,
            'data' => $this->mapMovie($pelicula) + [
                'imagen_grande' => \App\Support\ImagenMovil::url($pelicula->imagen_estreno, 600) ?? $pelicula->imagen_estreno_url,
                'servicio_activo' => $activo ? [
                    'id' => $activo->id,
                    'sala' => $activo->sala?->nombre,
                    'sala_tipo' => $activo->sala?->tipo,
                    'cliente' => $activo->clienteRegistro?->nombre_completo ?: $activo->cliente,
                    'hora_entrada' => $activo->hora_entrada,
                    'hora_salida' => $activo->hora_salida,
                    'registrado_por' => $activo->registradoPor?->name ?? 'Sistema',
                    'consumo' => $consumo,
                    'consumo_total' => round((float) $consumo->sum('subtotal'), 2),
                ] : null,
                'veces_alquilada' => (clone $historial)->count(),
                'ultimo_servicio' => ($ultimo = (clone $historial)->latest('created_at')->value('created_at'))
                    ? \Illuminate\Support\Carbon::parse($ultimo)->toISOString()
                    : null,
            ],
        ]);
    }

    /**
     * Igual que la web: descarga el póster elegido (imagen_estreno_url), lo deja guardado
     * en el servidor y permite mostrar la película en estrenos.
     */
    public function store(Request $request)
    {
        $request->headers->set('Accept', 'application/json');
        $respuesta = $this->aJson(app(WebPeliculaController::class)->store($request), 'Pelicula creada correctamente.');

        if ($respuesta->getStatusCode() !== 201) {
            return $respuesta;
        }

        $pelicula = Pelicula::with('categoria:id,nombre')->findOrFail($respuesta->getData(true)['data']['id']);

        return response()->json([
            'success' => true,
            'message' => 'Pelicula creada correctamente.',
            'data' => $this->mapMovie($pelicula),
        ], 201);
    }

    public function update(Request $request, Pelicula $pelicula)
    {
        $request->headers->set('Accept', 'application/json');

        // Si la app no manda la vitrina, se conserva como estaba (no se apaga sin querer)
        if (! $request->has('mostrar_en_estrenos')) {
            $request->merge([
                'mostrar_en_estrenos' => (bool) $pelicula->mostrar_en_estrenos,
                'orden_estreno' => $pelicula->orden_estreno,
            ]);
        }

        $respuesta = $this->aJson(app(WebPeliculaController::class)->update($request, $pelicula->id), 'Pelicula actualizada correctamente.');

        if ($respuesta->getStatusCode() !== 200 || $respuesta->getData(true)['success'] !== true) {
            return $respuesta->getStatusCode() === 200 ? $respuesta->setStatusCode(422) : $respuesta;
        }

        return response()->json([
            'success' => true,
            'message' => 'Pelicula actualizada correctamente.',
            'data' => $this->mapMovie($pelicula->fresh('categoria:id,nombre')),
        ]);
    }

    /** Busca pósters en TMDb (lo mismo que el botón "Buscar poster en TMDb" de la web). */
    public function tmdbBuscar(Request $request)
    {
        $request->headers->set('Accept', 'application/json');

        return app(WebPeliculaController::class)->posterSuggestions($request);
    }

    /** Duración y título de una película de TMDb. */
    public function tmdbDetalle(Request $request)
    {
        $request->headers->set('Accept', 'application/json');

        return app(WebPeliculaController::class)->posterDetails($request);
    }

    public function destroy(Request $request, Pelicula $pelicula)
    {
        // Igual que en la web: código admin y sin borrar lo que tiene historial
        $request->validate(['codigo_admin' => 'required|string'], ['codigo_admin.required' => 'Ingresa el código admin.']);
        if (! \App\Support\AdminCodeGuard::validate($request->input('codigo_admin'))) {
            return response()->json(['success' => false, 'message' => \App\Support\AdminCodeGuard::errorMessage()], 422);
        }
        if ($motivo = app(\App\Http\Controllers\PeliculaController::class)->motivoNoEliminable($pelicula)) {
            return response()->json(['success' => false, 'message' => $motivo], 422);
        }

        \App\Support\AuditLogger::log('movies.deleted', $pelicula, ['id' => $pelicula->id, 'titulo' => $pelicula->titulo], 'Eliminó una película desde la app.');
        $pelicula->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pelicula eliminada correctamente.',
        ]);
    }

    private function mapMovie(Pelicula $pelicula): array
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
            // Póster de estreno, si la película tiene uno
            'imagen' => \App\Support\ImagenMovil::url($pelicula->imagen_estreno) ?? $pelicula->imagen_estreno_url,
            'mostrar_en_estrenos' => (bool) $pelicula->mostrar_en_estrenos,
            'orden_estreno' => $pelicula->orden_estreno,
            'created_at' => optional($pelicula->created_at)->toISOString(),
            'updated_at' => optional($pelicula->updated_at)->toISOString(),
        ];
    }
}

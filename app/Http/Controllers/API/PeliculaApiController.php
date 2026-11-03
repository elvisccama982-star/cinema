<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Pelicula;
use Illuminate\Http\Request;

class PeliculaApiController extends Controller
{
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

        $peliculas = $query->paginate($request->integer('per_page', 20));
        $peliculas->getCollection()->transform(fn (Pelicula $pelicula) => $this->mapMovie($pelicula));

        return response()->json([
            'success' => true,
            'data' => $peliculas,
        ]);
    }

    public function show(Pelicula $pelicula)
    {
        return response()->json([
            'success' => true,
            'data' => $this->mapMovie($pelicula->load('categoria:id,nombre')),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'duracion' => 'required|integer|min:1',
            'formato' => 'required|string|max:50',
            'categoria_id' => 'required|exists:categorias,id',
            'estado' => 'required|in:disponible,alquilada,mantenimiento',
            'sinopsis' => 'nullable|string|max:5000',
        ]);

        $pelicula = Pelicula::create([
            'titulo' => $validated['titulo'],
            'duracion' => (int) $validated['duracion'],
            'formato' => $validated['formato'],
            'categoria_id' => $validated['categoria_id'],
            'estado' => $validated['estado'],
            'sinopsis' => $validated['sinopsis'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pelicula creada correctamente.',
            'data' => $this->mapMovie($pelicula->fresh('categoria:id,nombre')),
        ], 201);
    }

    public function update(Request $request, Pelicula $pelicula)
    {
        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'duracion' => 'required|integer|min:1',
            'formato' => 'required|string|max:50',
            'categoria_id' => 'required|exists:categorias,id',
            'estado' => 'required|in:disponible,alquilada,mantenimiento',
            'sinopsis' => 'nullable|string|max:5000',
        ]);

        $pelicula->fill([
            'titulo' => $validated['titulo'],
            'duracion' => (int) $validated['duracion'],
            'formato' => $validated['formato'],
            'categoria_id' => $validated['categoria_id'],
            'estado' => $validated['estado'],
            'sinopsis' => $validated['sinopsis'] ?? null,
        ]);
        $pelicula->save();

        return response()->json([
            'success' => true,
            'message' => 'Pelicula actualizada correctamente.',
            'data' => $this->mapMovie($pelicula->fresh('categoria:id,nombre')),
        ]);
    }

    public function destroy(Pelicula $pelicula)
    {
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
            'created_at' => optional($pelicula->created_at)->toISOString(),
            'updated_at' => optional($pelicula->updated_at)->toISOString(),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    public function index()
    {
        $this->requireAnyPermission(['categories.view']);

        $categorias = Categoria::query()
            ->withCount('peliculas')
            ->orderBy('nombre')
            ->get();

        return view('categorias.index', compact('categorias'));
    }

    public function obtenerCategorias()
    {
        if (! $this->userCan('categories.view')) {
            return response()->json([], 403);
        }

        return response()->json(Categoria::all());
    }

    public function create()
    {
        $this->requireAnyPermission(['categories.create']);

        // El alta se hace en el modal del listado.
        return redirect()->route('categorias.index', ['nueva' => 1]);
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['categories.create']);

        $this->normalizarNombre($request);
        $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:categorias,nombre'],
        ], $this->mensajes());

        $categoria = Categoria::create($request->only('nombre'));

        return redirect()
            ->route('categorias.index')
            ->with('success', "Categoría {$categoria->nombre} creada.");
    }

    public function show(Categoria $categoria)
    {
        $this->requireAnyPermission(['categories.view']);

        // No hay ficha propia: se muestran sus películas.
        return redirect()->route('peliculas.index', ['categoria_id' => $categoria->id]);
    }

    public function edit(Categoria $categoria)
    {
        $this->requireAnyPermission(['categories.edit']);

        return redirect()->route('categorias.index', ['editar' => $categoria->id]);
    }

    public function update(Request $request, Categoria $categoria)
    {
        $this->requireAnyPermission(['categories.edit']);

        $this->normalizarNombre($request);
        $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categorias', 'nombre')->ignore($categoria->id),
            ],
        ], $this->mensajes());

        $categoria->update($request->only('nombre'));

        return redirect()
            ->route('categorias.index')
            ->with('success', "Categoría {$categoria->nombre} actualizada.");
    }

    public function destroy(Categoria $categoria)
    {
        $this->requireAnyPermission(['categories.delete']);

        if ($categoria->peliculas()->exists()) {
            return redirect()
                ->route('categorias.index')
                ->withErrors([
                    'categoria' => 'No puedes eliminar una categoría que tiene películas asociadas. Reasigna esas películas primero.',
                ]);
        }

        $categoria->delete();

        return redirect()
            ->route('categorias.index')
            ->with('success', 'Categoría eliminada.');
    }

    /**
     * Las categorías se guardan en mayúsculas y sin espacios repetidos,
     * así "acción " y "ACCIÓN" no terminan como dos categorías distintas.
     */
    private function normalizarNombre(Request $request): void
    {
        $nombre = preg_replace('/\s+/u', ' ', trim((string) $request->input('nombre')));
        $request->merge(['nombre' => mb_strtoupper($nombre, 'UTF-8')]);
    }

    private function mensajes(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre de la categoría.',
            'nombre.max' => 'El nombre no puede pasar de 100 caracteres.',
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
        ];
    }
}

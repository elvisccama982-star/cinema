<?php

namespace App\Http\Controllers;

use App\Models\CategoriaProducto;
use App\Models\Producto;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaProductoController extends Controller
{
    public function index()
    {
        $this->requireAnyPermission(['products.view']);

        $categorias = CategoriaProducto::query()
            ->withCount('productos')
            ->orderBy('nombre')
            ->get();

        return view('categoria_productos.index', [
            'categorias' => $categorias,
            'sinCategoria' => Producto::whereNull('categoria_id')->count(),
        ]);
    }

    public function create()
    {
        $this->requireAnyPermission(['products.create']);

        // El alta se hace en el modal del listado.
        return redirect()->route('categoria_productos.index', ['nueva' => 1]);
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['products.create']);

        $this->normalizarNombre($request);
        $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:categoria_productos,nombre'],
        ], $this->mensajes());

        $categoria = CategoriaProducto::create($request->only('nombre'));

        AuditLogger::log('products.category.created', $categoria, ['nombre' => $categoria->nombre], 'Creó una categoría de productos.');

        return redirect()
            ->route('categoria_productos.index')
            ->with('success', "Categoría {$categoria->nombre} creada.");
    }

    public function edit($id)
    {
        $this->requireAnyPermission(['products.edit']);

        $categoria = CategoriaProducto::findOrFail($id);

        return redirect()->route('categoria_productos.index', ['editar' => $categoria->id]);
    }

    public function update(Request $request, $id)
    {
        $this->requireAnyPermission(['products.edit']);

        $categoria = CategoriaProducto::findOrFail($id);

        $this->normalizarNombre($request);
        $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categoria_productos', 'nombre')->ignore($categoria->id),
            ],
        ], $this->mensajes());

        $anterior = $categoria->nombre;
        $categoria->update($request->only('nombre'));

        AuditLogger::log('products.category.updated', $categoria, ['antes' => $anterior, 'despues' => $categoria->nombre], 'Editó una categoría de productos.');

        return redirect()
            ->route('categoria_productos.index')
            ->with('success', "Categoría {$categoria->nombre} actualizada.");
    }

    public function destroy($id)
    {
        $this->requireAnyPermission(['products.delete']);

        $categoria = CategoriaProducto::findOrFail($id);

        // La base de datos dejaría sus productos sin categoría, sin ningún aviso
        if ($categoria->productos()->exists()) {
            return redirect()
                ->route('categoria_productos.index')
                ->withErrors([
                    'categoria' => 'No puedes eliminar una categoría que tiene productos. Cámbialos de categoría primero.',
                ]);
        }

        AuditLogger::log('products.category.deleted', $categoria, ['nombre' => $categoria->nombre], 'Eliminó una categoría de productos.');

        $categoria->delete();

        return redirect()
            ->route('categoria_productos.index')
            ->with('success', 'Categoría eliminada.');
    }

    /**
     * Mayúsculas y sin espacios repetidos: "dulces " y "DULCES" no deben ser dos categorías.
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

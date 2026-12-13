<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\CategoriaProducto;
use App\Models\Producto;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Categorías de películas ({tipo} = peliculas) y de productos ({tipo} = productos),
 * con las mismas reglas que la web: nombre en mayúsculas, sin repetidos y sin borrar las que están en uso.
 */
class CategoriaApiController extends Controller
{
    public function lista(string $tipo): JsonResponse
    {
        $this->exigir($tipo, 'view');

        $categorias = $this->modelo($tipo)::query()
            ->withCount($tipo === 'peliculas' ? 'peliculas as usos' : 'productos as usos')
            ->orderBy('nombre')
            ->get()
            ->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->nombre, 'usos' => (int) $c->usos]);

        return response()->json([
            'success' => true,
            'data' => $categorias,
            'sin_categoria' => $tipo === 'productos' ? Producto::whereNull('categoria_id')->count() : 0,
        ]);
    }

    public function guardar(Request $request, string $tipo): JsonResponse
    {
        $this->exigir($tipo, 'create');
        $tabla = $tipo === 'peliculas' ? 'categorias' : 'categoria_productos';
        $this->normalizar($request);
        $request->validate(['nombre' => ['required', 'string', 'max:100', Rule::unique($tabla, 'nombre')]], $this->mensajes());

        $categoria = $this->modelo($tipo)::create($request->only('nombre'));
        if ($tipo === 'productos') {
            AuditLogger::log('products.category.created', $categoria, ['nombre' => $categoria->nombre], 'Creó una categoría de productos.');
        }

        return response()->json(['success' => true, 'message' => "Categoría {$categoria->nombre} creada.", 'data' => ['id' => $categoria->id, 'nombre' => $categoria->nombre, 'usos' => 0]], 201);
    }

    public function actualizar(Request $request, string $tipo, int $id): JsonResponse
    {
        $this->exigir($tipo, 'edit');
        $categoria = $this->modelo($tipo)::findOrFail($id);
        $tabla = $tipo === 'peliculas' ? 'categorias' : 'categoria_productos';
        $this->normalizar($request);
        $request->validate(['nombre' => ['required', 'string', 'max:100', Rule::unique($tabla, 'nombre')->ignore($categoria->id)]], $this->mensajes());

        $anterior = $categoria->nombre;
        $categoria->update($request->only('nombre'));
        if ($tipo === 'productos') {
            AuditLogger::log('products.category.updated', $categoria, ['antes' => $anterior, 'despues' => $categoria->nombre], 'Editó una categoría de productos.');
        }

        return response()->json(['success' => true, 'message' => "Categoría {$categoria->nombre} actualizada.", 'data' => ['id' => $categoria->id, 'nombre' => $categoria->nombre]]);
    }

    public function eliminar(string $tipo, int $id): JsonResponse
    {
        $this->exigir($tipo, 'delete');
        $categoria = $this->modelo($tipo)::findOrFail($id);
        $enUso = $tipo === 'peliculas' ? $categoria->peliculas()->exists() : $categoria->productos()->exists();

        if ($enUso) {
            return response()->json([
                'success' => false,
                'message' => $tipo === 'peliculas'
                    ? 'No puedes eliminar una categoría que tiene películas asociadas. Reasigna esas películas primero.'
                    : 'No puedes eliminar una categoría que tiene productos. Cámbialos de categoría primero.',
            ], 422);
        }

        if ($tipo === 'productos') {
            AuditLogger::log('products.category.deleted', $categoria, ['nombre' => $categoria->nombre], 'Eliminó una categoría de productos.');
        }
        $categoria->delete();

        return response()->json(['success' => true, 'message' => 'Categoría eliminada.']);
    }

    /** Mismos permisos que la web: categorías de películas usan categories.*, las de productos products.* */
    private function exigir(string $tipo, string $accion): void
    {
        abort_unless(in_array($tipo, ['peliculas', 'productos'], true), 404);
        $this->requireAnyPermission([($tipo === 'peliculas' ? 'categories.' : 'products.') . $accion]);
    }

    private function modelo(string $tipo): string
    {
        return $tipo === 'peliculas' ? Categoria::class : CategoriaProducto::class;
    }

    private function normalizar(Request $request): void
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

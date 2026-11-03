<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Support\MovimientoStockLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductoApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Producto::with('categoria:id,nombre')->orderByDesc('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($builder) use ($search) {
                $builder->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('codigo_barras', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->integer('categoria_id'));
        }

        $productos = $query->paginate($request->integer('per_page', 20));
        $productos->getCollection()->transform(fn (Producto $producto) => $this->mapProduct($producto));

        return response()->json([
            'success' => true,
            'data' => $productos,
        ]);
    }

    public function show(Producto $producto)
    {
        return response()->json([
            'success' => true,
            'data' => $this->mapProduct($producto->load('categoria:id,nombre')),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'codigo_barras' => 'nullable|string|max:64|unique:productos,codigo_barras',
            'precio' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'categoria_id' => 'nullable|exists:categoria_productos,id',
            'fecha_vencimiento' => 'nullable|date',
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'estado' => 'nullable|string|max:50',
        ]);

        if (filled($validated['codigo_barras'] ?? null)) {
            $validated['codigo_barras'] = preg_replace('/\D+/', '', (string) $validated['codigo_barras']) ?? '';
            $validated['codigo_barras'] = $validated['codigo_barras'] !== '' ? $validated['codigo_barras'] : null;
        }

        $producto = new Producto(collect($validated)->except('imagen')->all());

        if ($request->hasFile('imagen')) {
            $producto->imagen = $request->file('imagen')->store('productos', 'public');
        }

        $producto->save();

        MovimientoStockLogger::registrar($producto, [
            'tipo' => 'entrada_inicial',
            'origen' => 'api_publica',
            'cantidad' => (int) $producto->stock,
            'stock_anterior' => 0,
            'stock_nuevo' => (int) $producto->stock,
            'motivo' => 'Stock inicial desde API publica.',
            'detalle' => 'Creacion del producto desde la app movil.',
            'user_id' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Producto creado correctamente.',
            'data' => $this->mapProduct($producto->fresh('categoria:id,nombre')),
        ], 201);
    }

    public function update(Request $request, Producto $producto)
    {
        $stockAnterior = (int) $producto->stock;

        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'codigo_barras' => 'nullable|string|max:64|unique:productos,codigo_barras,' . $producto->id,
            'precio' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'categoria_id' => 'nullable|exists:categoria_productos,id',
            'fecha_vencimiento' => 'nullable|date',
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'estado' => 'nullable|string|max:50',
            'eliminar_imagen' => 'nullable|boolean',
        ]);

        if (filled($validated['codigo_barras'] ?? null)) {
            $validated['codigo_barras'] = preg_replace('/\D+/', '', (string) $validated['codigo_barras']) ?? '';
            $validated['codigo_barras'] = $validated['codigo_barras'] !== '' ? $validated['codigo_barras'] : null;
        }

        if ($request->boolean('eliminar_imagen') && $producto->imagen) {
            Storage::disk('public')->delete($producto->imagen);
            $producto->imagen = null;
        }

        if ($request->hasFile('imagen')) {
            if ($producto->imagen) {
                Storage::disk('public')->delete($producto->imagen);
            }

            $producto->imagen = $request->file('imagen')->store('productos', 'public');
        }

        $producto->fill(collect($validated)->except(['imagen', 'eliminar_imagen'])->all());
        $producto->save();

        $stockNuevo = (int) $producto->stock;

        if ($stockAnterior !== $stockNuevo) {
            MovimientoStockLogger::registrar($producto, [
                'tipo' => 'ajuste_edicion',
                'origen' => 'api_publica',
                'cantidad' => $stockNuevo - $stockAnterior,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'motivo' => 'Cambio de stock desde API publica.',
                'detalle' => 'Actualizacion del producto desde la app movil.',
                'user_id' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Producto actualizado correctamente.',
            'data' => $this->mapProduct($producto->fresh('categoria:id,nombre')),
        ]);
    }

    public function destroy(Producto $producto)
    {
        if ($producto->imagen) {
            Storage::disk('public')->delete($producto->imagen);
        }

        $producto->delete();

        return response()->json([
            'success' => true,
            'message' => 'Producto eliminado correctamente.',
        ]);
    }

    private function mapProduct(Producto $producto): array
    {
        return [
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'codigo_barras' => $producto->codigo_barras,
            'precio' => (float) $producto->precio,
            'stock' => (int) $producto->stock,
            'estado' => $producto->estado,
            'categoria_id' => $producto->categoria_id,
            'categoria' => $producto->categoria?->nombre,
            'fecha_vencimiento' => $producto->fecha_vencimiento,
            'imagen' => $producto->imagen ? url('storage/' . $producto->imagen) : null,
            'created_at' => optional($producto->created_at)->toISOString(),
            'updated_at' => optional($producto->updated_at)->toISOString(),
        ];
    }
}

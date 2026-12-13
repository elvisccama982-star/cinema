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

        $productos = $query->paginate($this->porPagina($request));
        $productos->getCollection()->transform(fn (Producto $producto) => $this->mapProduct($producto));

        return response()->json([
            'success' => true,
            'data' => $productos,
        ]);
    }

    /** Detalle como la vista "show" de la web: últimos movimientos del kardex. */
    public function show(Producto $producto)
    {
        $movimientos = $producto->movimientosStock()->with('responsable:id,name')->latest()->take(8)->get();
        $ultimaVenta = $producto->movimientosStock()->where('tipo', 'salida_venta')->latest()->value('created_at');

        return response()->json([
            'success' => true,
            'data' => $this->mapProduct($producto->load('categoria:id,nombre')) + [
                'imagen_grande' => $producto->imagen ? (\App\Support\ImagenMovil::url($producto->imagen, 600) ?? url('storage/' . $producto->imagen)) : null,
                'ultima_venta' => $ultimaVenta ? \Illuminate\Support\Carbon::parse($ultimaVenta)->toISOString() : null,
                'vendidas_30_dias' => (int) abs($producto->movimientosStock()->where('tipo', 'salida_venta')->where('created_at', '>=', now()->subDays(30))->sum('cantidad')),
                'movimientos' => $movimientos->map(fn ($m) => [
                    'fecha' => optional($m->created_at)->toISOString(),
                    'tipo' => $m->tipo_legible,
                    'cantidad' => (int) $m->cantidad,
                    'stock_nuevo' => (int) $m->stock_nuevo,
                    'responsable' => $m->responsable?->name ?? 'Sistema',
                ])->values(),
            ],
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
            'origen' => 'app_movil',
            'cantidad' => (int) $producto->stock,
            'stock_anterior' => 0,
            'stock_nuevo' => (int) $producto->stock,
            'motivo' => 'Stock inicial desde la app.',
            'detalle' => 'Creacion del producto desde la app movil.',
            'user_id' => auth()->id(),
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
                'origen' => 'app_movil',
                'cantidad' => $stockNuevo - $stockAnterior,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'motivo' => 'Cambio de stock desde la app.',
                'detalle' => 'Actualizacion del producto desde la app movil.',
                'user_id' => auth()->id(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Producto actualizado correctamente.',
            'data' => $this->mapProduct($producto->fresh('categoria:id,nombre')),
        ]);
    }

    public function destroy(Request $request, Producto $producto)
    {
        // Igual que en la web: código admin y sin borrar productos con ventas
        $request->validate(['codigo_admin' => 'required|string'], ['codigo_admin.required' => 'Ingresa el código admin.']);
        if (! \App\Support\AdminCodeGuard::validate($request->input('codigo_admin'))) {
            return response()->json(['success' => false, 'message' => \App\Support\AdminCodeGuard::errorMessage()], 422);
        }
        if (($ventas = $producto->detallesVenta()->count()) > 0) {
            return response()->json(['success' => false, 'message' => "No se puede eliminar \"{$producto->nombre}\": aparece en {$ventas} venta(s). Deja su stock en 0 si ya no se vende."], 422);
        }

        \App\Support\AuditLogger::log('products.deleted', $producto, ['producto_id' => $producto->id, 'nombre' => $producto->nombre], 'Eliminó un producto desde la app.');
        $imagen = $producto->imagen;
        $producto->delete();
        if ($imagen) {
            Storage::disk('public')->delete($imagen);
        }

        return response()->json([
            'success' => true,
            'message' => 'Producto eliminado correctamente.',
        ]);
    }

    /** Foto del producto desde el celular (galería o cámara). Reemplaza la anterior. */
    public function subirImagen(Request $request, Producto $producto)
    {
        $request->validate(
            ['imagen' => 'required|image|mimes:jpeg,png,jpg,webp|max:4096'],
            ['imagen.required' => 'Elige una imagen.', 'imagen.image' => 'El archivo debe ser una imagen.', 'imagen.max' => 'La imagen no puede pesar más de 4 MB.'],
        );

        $anterior = $producto->imagen;
        $producto->imagen = $request->file('imagen')->store('productos', 'public');
        $producto->save();
        if ($anterior) {
            Storage::disk('public')->delete($anterior);
        }
        \App\Support\AuditLogger::log('products.image_updated', $producto, ['id' => $producto->id], 'Cambió la foto de un producto desde la app.');

        return response()->json([
            'success' => true,
            'message' => 'Foto guardada.',
            'data' => $this->mapProduct($producto->fresh('categoria:id,nombre')),
        ]);
    }

    public function quitarImagen(Producto $producto)
    {
        if ($producto->imagen) {
            Storage::disk('public')->delete($producto->imagen);
            $producto->imagen = null;
            $producto->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Foto quitada.',
            'data' => $this->mapProduct($producto->fresh('categoria:id,nombre')),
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
            'imagen' => $producto->imagen ? (\App\Support\ImagenMovil::url($producto->imagen) ?? url('storage/' . $producto->imagen)) : null,
            'created_at' => optional($producto->created_at)->toISOString(),
            'updated_at' => optional($producto->updated_at)->toISOString(),
        ];
    }
}

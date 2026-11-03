<?php

namespace App\Http\Controllers;

use App\Models\Alquiler;
use App\Models\CategoriaProducto;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Support\AdminCodeGuard;
use App\Support\AuditLogger;
use App\Support\MovimientoStockLogger;
use App\Support\PdfBranding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;

class ProductoController extends Controller
{
    private const LARGE_STOCK_ADJUSTMENT_THRESHOLD = 15;

    public function index(Request $request)
    {
        $this->requireAnyPermission(['products.view']);

        $umbral = 5;
        $diasAviso = 30;
        $query = Producto::with('categoria')->withCount('detallesVenta');

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->integer('categoria_id'));
        }

        if ($request->vencimiento === 'vencidos') {
            $query->whereDate('fecha_vencimiento', '<', today());
        } elseif ($request->vencimiento === 'por_vencer') {
            $query->whereBetween('fecha_vencimiento', [today(), today()->addDays($diasAviso)]);
        }

        if ($request->filled('stock')) {
            if ($request->stock === 'bajo') {
                $query->where('stock', '<', $umbral)->where('stock', '>', 0);
            } elseif ($request->stock === 'agotado') {
                $query->where('stock', 0);
            } elseif ($request->stock === 'normal') {
                $query->where('stock', '>=', $umbral);
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($builder) use ($search) {
                $builder->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('codigo_barras', 'like', '%' . $search . '%');
            });
        }

        $porPagina = in_array($request->integer('per_page'), [10, 25, 50, 100], true) ? $request->integer('per_page') : 10;

        $productos = $query
            ->orderByDesc('id')
            ->paginate($porPagina)
            ->withQueryString();

        // Totales de TODO el inventario (antes se calculaban solo con la página visible)
        $resumen = [
            'total' => Producto::count(),
            'bajo' => Producto::where('stock', '<', $umbral)->where('stock', '>', 0)->count(),
            'agotado' => Producto::where('stock', '<=', 0)->count(),
            'vencidos' => Producto::whereDate('fecha_vencimiento', '<', today())->count(),
            'por_vencer' => Producto::whereBetween('fecha_vencimiento', [today(), today()->addDays($diasAviso)])->count(),
            'valor' => (float) Producto::where('stock', '>', 0)->selectRaw('SUM(stock * precio) as v')->value('v'),
        ];
        $lowStockCount = $resumen['bajo'] + $resumen['agotado'];
        $categorias = CategoriaProducto::orderBy('nombre')->get(['id', 'nombre']);
        $largeAdjustmentThreshold = self::LARGE_STOCK_ADJUSTMENT_THRESHOLD;

        return view('productos.index', compact('productos', 'lowStockCount', 'largeAdjustmentThreshold', 'resumen', 'categorias', 'porPagina', 'umbral', 'diasAviso'));
    }

    public function create()
    {
        $this->requireAnyPermission(['products.create']);

        $categorias = CategoriaProducto::all();

        return view('productos.create', compact('categorias'));
    }

    public function store(Request $request)
    {
        $this->requireAnyPermission(['products.create']);

        $isApi = $this->isApiRequest($request);

        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'codigo_barras' => 'nullable|string|max:64|unique:productos,codigo_barras',
            'precio' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'categoria_id' => 'nullable|exists:categoria_productos,id',
            'fecha_vencimiento' => 'nullable|date',
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'imagen_open_food_facts_url' => 'nullable|url|max:2048',
        ]);

        if (filled($validated['codigo_barras'] ?? null)) {
            $validated['codigo_barras'] = $this->normalizeBarcode($validated['codigo_barras']);
            $validated['codigo_barras'] = $validated['codigo_barras'] !== '' ? $validated['codigo_barras'] : null;
        }

        $producto = new Producto(collect($validated)->except(['imagen', 'imagen_open_food_facts_url'])->all());

        if ($request->hasFile('imagen')) {
            $producto->imagen = $request->file('imagen')->store('productos', 'public');
        } elseif (filled($request->input('imagen_open_food_facts_url'))) {
            $producto->imagen = $this->downloadProductImageFromUrl($request->input('imagen_open_food_facts_url'));

            if (! $producto->imagen) {
                return back()
                    ->withErrors(['imagen_open_food_facts_url' => 'No se pudo descargar la imagen desde Open Food Facts.'])
                    ->withInput();
            }
        }

        $producto->save();

        MovimientoStockLogger::registrar($producto, [
            'tipo' => 'entrada_inicial',
            'origen' => 'registro_producto',
            'cantidad' => (int) $producto->stock,
            'stock_anterior' => 0,
            'stock_nuevo' => (int) $producto->stock,
            'motivo' => 'Stock inicial del producto.',
            'detalle' => 'Registro inicial del producto en inventario.',
        ]);

        AuditLogger::log(
            'products.created',
            $producto,
            [
                'producto_id' => $producto->id,
                'stock_inicial' => (int) $producto->stock,
                'precio' => (float) $producto->precio,
            ],
            'Registro un producto nuevo en inventario.'
        );

        if ($isApi) {
            return response()->json([
                'success' => true,
                'message' => 'Producto registrado correctamente.',
                'data' => $this->mapProductForApi($producto->fresh('categoria')),
            ], 201);
        }

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto registrado correctamente.');
    }

    public function show($id)
    {
        $this->requireAnyPermission(['products.view']);

        $producto = Producto::with('categoria')->findOrFail($id);
        $movimientosRecientes = $producto->movimientosStock()
            ->with('responsable')
            ->latest()
            ->take(8)
            ->get();

        return view('productos.show', compact('producto', 'movimientosRecientes'));
    }

    public function edit($id)
    {
        $this->requireAnyPermission(['products.edit']);

        $producto = Producto::findOrFail($id);
        $categorias = CategoriaProducto::all();

        return view('productos.edit', compact('producto', 'categorias'));
    }

    public function update(Request $request, $id)
    {
        $this->requireAnyPermission(['products.edit']);

        $producto = Producto::findOrFail($id);
        $stockAnterior = (int) $producto->stock;
        $isApi = $this->isApiRequest($request);

        $validatedData = $request->validate([
            'nombre' => 'required|string|max:255',
            'codigo_barras' => 'nullable|string|max:64|unique:productos,codigo_barras,' . $producto->id,
            'precio' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'categoria_id' => 'nullable|exists:categoria_productos,id',
            'fecha_vencimiento' => 'nullable|date',
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'eliminar_imagen' => 'nullable|boolean',
            'imagen_open_food_facts_url' => 'nullable|url|max:2048',
        ]);

        if (filled($validatedData['codigo_barras'] ?? null)) {
            $validatedData['codigo_barras'] = $this->normalizeBarcode($validatedData['codigo_barras']);
            $validatedData['codigo_barras'] = $validatedData['codigo_barras'] !== '' ? $validatedData['codigo_barras'] : null;
        }

        if ($request->boolean('eliminar_imagen')) {
            if ($producto->imagen) {
                Storage::delete('public/' . $producto->imagen);
                $producto->imagen = null;
            }
        }

        if ($request->hasFile('imagen')) {
            if ($producto->imagen) {
                Storage::delete('public/' . $producto->imagen);
            }

            $validatedData['imagen'] = $request->file('imagen')->store('productos', 'public');
        } elseif (filled($request->input('imagen_open_food_facts_url'))) {
            $remoteImagePath = $this->downloadProductImageFromUrl($request->input('imagen_open_food_facts_url'));

            if (! $remoteImagePath) {
                return back()
                    ->withErrors(['imagen_open_food_facts_url' => 'No se pudo descargar la imagen desde Open Food Facts.'])
                    ->withInput();
            }

            if ($producto->imagen) {
                Storage::delete('public/' . $producto->imagen);
            }

            $validatedData['imagen'] = $remoteImagePath;
        } else {
            $validatedData['imagen'] = $producto->imagen;
        }

        unset($validatedData['imagen_open_food_facts_url']);
        $producto->update($validatedData);

        $stockNuevo = (int) $producto->fresh()->stock;

        if ($stockAnterior !== $stockNuevo) {
            MovimientoStockLogger::registrar($producto, [
                'tipo' => 'ajuste_edicion',
                'origen' => 'edicion_producto',
                'cantidad' => $stockNuevo - $stockAnterior,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'motivo' => 'Cambio de stock desde la edicion del producto.',
                'detalle' => 'El stock fue actualizado desde la ficha de edicion.',
            ]);

            AuditLogger::log(
                'products.stock_edited',
                $producto,
                [
                    'producto_id' => $producto->id,
                    'stock_anterior' => $stockAnterior,
                    'stock_nuevo' => $stockNuevo,
                ],
                'Actualizo el stock del producto desde la edicion.'
            );
        }

        if ($isApi) {
            return response()->json([
                'success' => true,
                'message' => 'Producto actualizado correctamente.',
                'data' => $this->mapProductForApi($producto->fresh('categoria')),
            ]);
        }

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function kardex(Request $request)
    {
        $this->requireAnyPermission(['products.view']);

        $filters = $this->resolveKardexFilters($request);
        $query = $this->buildKardexQuery($filters);

        // Resumen calculado en la BD (antes se cargaban todos los movimientos en memoria)
        $agregados = (clone $query)->setEagerLoads([])->toBase()->selectRaw('
            COUNT(*) as movimientos,
            COALESCE(SUM(CASE WHEN cantidad > 0 THEN cantidad ELSE 0 END), 0) as entradas,
            COALESCE(SUM(CASE WHEN cantidad < 0 THEN -cantidad ELSE 0 END), 0) as salidas,
            COALESCE(SUM(CASE WHEN tipo IN (\'ajuste_manual\', \'ajuste_edicion\') THEN 1 ELSE 0 END), 0) as ajustes,
            COUNT(DISTINCT producto_id) as productos
        ')->first();

        $resumen = [
            'movimientos' => (int) $agregados->movimientos,
            'entradas' => (int) $agregados->entradas,
            'salidas' => (int) $agregados->salidas,
            'ajustes' => (int) $agregados->ajustes,
            'productos' => (int) $agregados->productos,
        ];

        $movimientos = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id') // desempate estable para movimientos del mismo segundo
            ->paginate($filters['perPage'])
            ->withQueryString();

        $productos = Producto::orderBy('nombre')->get(['id', 'nombre', 'stock']);
        $responsables = User::orderBy('name')->get(['id', 'name']);
        $productoSeleccionado = $filters['productoId'] ? Producto::with('categoria')->find($filters['productoId']) : null;

        // Ficha del producto: si el kardex cuadra con el stock real y cómo evolucionó
        $fichaProducto = null;
        if ($productoSeleccionado) {
            $historial = MovimientoStock::where('producto_id', $productoSeleccionado->id)
                ->orderBy('created_at')->orderBy('id')
                ->get(['id', 'created_at', 'cantidad', 'stock_nuevo', 'tipo']);
            $ultimo = $historial->last();
            $stockKardex = $ultimo ? (int) $ultimo->stock_nuevo : null;

            $fichaProducto = [
                'stock_kardex' => $stockKardex,
                'cuadra' => $stockKardex === null || $stockKardex === (int) $productoSeleccionado->stock,
                'diferencia' => $stockKardex === null ? 0 : (int) $productoSeleccionado->stock - $stockKardex,
                'ultimo' => $ultimo?->created_at,
                'entradas' => (int) $historial->where('cantidad', '>', 0)->sum('cantidad'),
                'salidas' => abs((int) $historial->where('cantidad', '<', 0)->sum('cantidad')),
                'serie' => $historial->map(fn ($m) => ['fecha' => $m->created_at->format('d/m/Y'), 'stock' => (int) $m->stock_nuevo])->values(),
                'valor' => max((int) $productoSeleccionado->stock, 0) * (float) $productoSeleccionado->precio,
            ];
        }

        // Productos cuyo último movimiento no deja el stock que tienen hoy (cambios sin registrar).
        $descuadrados = $productoSeleccionado ? collect() : Producto::query()
            ->addSelect(['productos.id', 'productos.nombre', 'productos.stock'])
            ->addSelect(['stock_kardex' => MovimientoStock::select('stock_nuevo')
                ->whereColumn('producto_id', 'productos.id')
                ->orderByDesc('created_at')->orderByDesc('id')->limit(1)])
            ->get()
            ->filter(fn ($p) => $p->stock_kardex !== null && (int) $p->stock_kardex !== (int) $p->stock)
            ->sortByDesc(fn ($p) => abs((int) $p->stock - (int) $p->stock_kardex))
            ->values();

        return view('productos.kardex', compact(
            'descuadrados',
            'movimientos',
            'productos',
            'responsables',
            'productoSeleccionado',
            'fichaProducto',
            'resumen',
            'filters'
        ));
    }

    public function exportarKardexExcel(Request $request)
    {
        $this->requireAnyPermission(['products.view']);

        $filters = $this->resolveKardexFilters($request);
        $movimientos = $this->buildKardexQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (MovimientoStock $movimiento) {
                return [
                    'Fecha' => $movimiento->created_at->format('d/m/Y h:i A'),
                    'Producto' => $movimiento->producto_nombre,
                    'Movimiento' => $movimiento->tipo_legible,
                    'Cantidad' => $movimiento->cantidad,
                    'Stock anterior' => $movimiento->stock_anterior,
                    'Stock nuevo' => $movimiento->stock_nuevo,
                    'Motivo' => $movimiento->motivo,
                    'Detalle' => $movimiento->detalle,
                    'Responsable' => $movimiento->responsable->name ?? 'Sistema',
                    'Origen' => ucfirst(str_replace('_', ' ', $movimiento->origen)),
                ];
            });

        return (new FastExcel($movimientos))->download('kardex_inventario_' . now()->format('Ymd_His') . '.xlsx');
    }

    public function exportarKardexPdf(Request $request)
    {
        $this->requireAnyPermission(['products.view']);

        $filters = $this->resolveKardexFilters($request);
        $movimientos = $this->buildKardexQuery($filters)->orderByDesc('created_at')->orderByDesc('id')->get();
        $productos = Producto::orderBy('nombre')->get(['id', 'nombre', 'stock']);
        $responsables = User::orderBy('name')->get(['id', 'name']);
        $productoSeleccionado = $filters['productoId'] ? $productos->firstWhere('id', $filters['productoId']) : null;
        $responsableSeleccionado = $filters['responsableId'] ? $responsables->firstWhere('id', $filters['responsableId']) : null;

        $pdf = Pdf::loadView('productos.kardex-pdf', [
            'movimientos' => $movimientos,
            'filters' => $filters,
            'productoSeleccionado' => $productoSeleccionado,
            'responsableSeleccionado' => $responsableSeleccionado,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('kardex_inventario.pdf');
    }

    public function ajustarStock(Request $request, Producto $producto)
    {
        $this->requireAnyPermission(['products.edit']);

        $request->validate([
            'tipo_ajuste' => 'required|string|in:entrada,salida,reconteo',
            'cantidad' => 'nullable|integer|min:1|required_if:tipo_ajuste,entrada,salida',
            'stock_final' => 'nullable|integer|min:0|required_if:tipo_ajuste,reconteo',
            'motivo' => 'required|string|max:120',
            'detalle' => 'nullable|string|max:500',
            'codigo_admin' => 'nullable|string',
        ]);

        $stockAnterior = (int) $producto->stock;
        $tipoMovimiento = 'ajuste_manual';
        $detalleBase = 'Ajuste manual de stock.';
        $cantidadMovimiento = 0;
        $stockNuevo = $stockAnterior;

        if ($request->tipo_ajuste === 'entrada') {
            $cantidadMovimiento = (int) $request->cantidad;
            $stockNuevo = $stockAnterior + $cantidadMovimiento;
            $tipoMovimiento = 'entrada_manual';
            $detalleBase = 'Entrada manual de stock.';
        } elseif ($request->tipo_ajuste === 'salida') {
            $cantidadMovimiento = (int) $request->cantidad * -1;
            $stockNuevo = $stockAnterior + $cantidadMovimiento;
            $tipoMovimiento = 'salida_manual';
            $detalleBase = 'Salida manual de stock.';

            if ($stockNuevo < 0) {
                return back()->with('error', 'La salida supera el stock disponible del producto.');
            }
        } else {
            $stockNuevo = (int) $request->stock_final;
            $cantidadMovimiento = $stockNuevo - $stockAnterior;
            $tipoMovimiento = 'ajuste_manual';
            $detalleBase = 'Reconteo y regularizacion de stock.';
        }

        if ($stockNuevo === $stockAnterior) {
            // El stock del sistema ya es correcto, pero el kardex puede haber quedado desfasado
            // (cambios de stock sin movimiento). En ese caso se registra la regularización
            // para que el historial cuadre, sin modificar el stock del producto.
            $stockKardex = MovimientoStock::where('producto_id', $producto->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('stock_nuevo');

            if ($request->tipo_ajuste !== 'reconteo' || $stockKardex === null || (int) $stockKardex === $stockAnterior) {
                return back()->with('success', 'El stock ya coincide con el valor indicado.');
            }

            $stockKardex = (int) $stockKardex;
            $diferencia = $stockAnterior - $stockKardex;

            if (abs($diferencia) >= self::LARGE_STOCK_ADJUSTMENT_THRESHOLD && ! AdminCodeGuard::validate($request->input('codigo_admin'))) {
                return back()->with('error', 'Esta regularización supera el limite permitido sin autorizacion. ' . AdminCodeGuard::errorMessage());
            }

            DB::transaction(function () use ($producto, $request, $stockKardex, $stockAnterior, $diferencia) {
                MovimientoStockLogger::registrar($producto->fresh(), [
                    'tipo' => 'ajuste_manual',
                    'origen' => 'ajuste_manual',
                    'cantidad' => $diferencia,
                    'stock_anterior' => $stockKardex,
                    'stock_nuevo' => $stockAnterior,
                    'motivo' => $request->motivo,
                    'detalle' => trim("Regularizacion de kardex: el conteo confirma {$stockAnterior} unidades, pero el kardex registraba {$stockKardex}. El stock del producto no cambia. " . $request->input('detalle', '')),
                ]);

                AuditLogger::log(
                    'products.kardex_regularized',
                    $producto,
                    [
                        'producto_id' => $producto->id,
                        'stock_kardex' => $stockKardex,
                        'stock_actual' => $stockAnterior,
                        'diferencia' => $diferencia,
                    ],
                    'Regularizo el kardex con un reconteo.'
                );
            });

            return back()->with('success', "Kardex regularizado: se registró la diferencia de {$diferencia} unidades. El stock sigue en {$stockAnterior}.");
        }

        if (abs($cantidadMovimiento) >= self::LARGE_STOCK_ADJUSTMENT_THRESHOLD && ! AdminCodeGuard::validate($request->input('codigo_admin'))) {
            return back()->with('error', 'Este ajuste supera el limite permitido sin autorizacion. ' . AdminCodeGuard::errorMessage());
        }

        DB::transaction(function () use ($producto, $request, $stockAnterior, $stockNuevo, $cantidadMovimiento, $tipoMovimiento, $detalleBase) {
            $producto->update([
                'stock' => $stockNuevo,
            ]);

            MovimientoStockLogger::registrar($producto->fresh(), [
                'tipo' => $tipoMovimiento,
                'origen' => 'ajuste_manual',
                'cantidad' => $cantidadMovimiento,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'motivo' => $request->motivo,
                'detalle' => trim($detalleBase . ' ' . $request->input('detalle', '')),
            ]);

            AuditLogger::log(
                'products.stock_adjusted',
                $producto,
                [
                    'producto_id' => $producto->id,
                    'tipo' => $tipoMovimiento,
                    'stock_anterior' => $stockAnterior,
                    'stock_nuevo' => $stockNuevo,
                    'cantidad' => $cantidadMovimiento,
                ],
                'Realizo un ajuste manual de stock.'
            );
        });

        return back()->with('success', 'Stock actualizado correctamente.');
    }

    public function destroy(Request $request, $id)
    {
        $this->requireAnyPermission(['products.delete']);

        $request->validate([
            'codigo_admin' => 'required|string',
        ]);

        if (! AdminCodeGuard::validate($request->codigo_admin)) {
            return redirect()
                ->route('productos.index')
                ->with('error', AdminCodeGuard::errorMessage());
        }

        try {
            $producto = Producto::findOrFail($id);

            // Con ventas registradas no se elimina: la BD borraría en cascada esas líneas de venta
            $ventas = $producto->detallesVenta()->count();
            if ($ventas > 0) {
                return redirect()
                    ->route('productos.index')
                    ->with('error', "No se puede eliminar \"{$producto->nombre}\": aparece en {$ventas} venta(s) y se perdería ese historial. Deja su stock en 0 si ya no se vende.");
            }

            AuditLogger::log(
                'products.deleted',
                $producto,
                [
                    'producto_id' => $producto->id,
                    'nombre' => $producto->nombre,
                ],
                'Elimino un producto del inventario.'
            );
            $producto->delete();

            return redirect()
                ->route('productos.index')
                ->with('success', 'Producto eliminado correctamente.');
        } catch (ModelNotFoundException $e) {
            return redirect()
                ->route('productos.index')
                ->with('error', 'Producto no encontrado.');
        }
    }

    public function exportExcel()
    {
        $this->requireAnyPermission(['products.view']);

        $productos = Producto::all()->map(function ($producto) {
            return [
                'ID' => $producto->id,
                'Nombre' => $producto->nombre,
                'Descripcion' => $producto->descripcion,
                'Precio' => $producto->precio,
                'Stock' => $producto->stock,
                'Categoria' => optional($producto->categoria)->nombre,
            ];
        });

        return (new FastExcel($productos))->download('productos.xlsx');
    }

    public function verPDF()
    {
        $this->requireAnyPermission(['products.view']);

        $productos = Producto::all();
        $branding = PdfBranding::report('Reporte de productos', 'Inventario comercial con precios, stock y descripcion.', [
            ['label' => 'Fecha de emision', 'value' => now('America/Lima')->format('d/m/Y H:i')],
            ['label' => 'Items listados', 'value' => $productos->count() . ' productos'],
            ['label' => 'Generado por', 'value' => auth()->user()->name ?? 'Sistema'],
        ]);

        $pdf = Pdf::loadView('productos.pdf', compact('productos', 'branding'));

        return $pdf->stream('productos.pdf');
    }

    public function vender($productoId, $alquilerId)
    {
        try {
            $producto = Producto::findOrFail($productoId);
            $alquiler = Alquiler::findOrFail($alquilerId);

            if ($producto->stock <= 0) {
                return redirect()
                    ->route('productos.index')
                    ->with('error', 'No hay stock disponible para vender.');
            }

            Venta::create([
                'producto_id' => $producto->id,
                'alquiler_id' => $alquiler->id,
                'precio_total' => $alquiler->precio,
            ]);

            $stockAnterior = (int) $producto->stock;
            $producto->decrement('stock', 1);
            $producto->refresh();

            MovimientoStockLogger::registrar($producto, [
                'tipo' => 'salida_venta',
                'origen' => 'venta',
                'cantidad' => -1,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => (int) $producto->stock,
                'motivo' => 'Salida por venta rapida del producto.',
                'detalle' => 'Movimiento generado desde el flujo rapido de venta.',
            ]);

            return redirect()
                ->route('productos.index')
                ->with('success', 'Venta realizada con exito.');
        } catch (ModelNotFoundException $e) {
            return redirect()
                ->route('productos.index')
                ->with('error', 'Producto o alquiler no encontrado.');
        } catch (\Exception $e) {
            return redirect()
                ->route('productos.index')
                ->with('error', 'Error al realizar la venta.');
        }
    }

    public function listarProductos()
    {
        try {
            $productos = Producto::select('id', 'nombre', 'precio')->get();

            if ($productos->isEmpty()) {
                return response()->json(['mensaje' => 'No hay productos disponibles'], 404);
            }

            return response()->json($productos);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener productos',
                'detalle' => $e->getMessage(),
            ], 500);
        }
    }

    public function obtenerProductosStockBajo()
    {
        $productosStockBajo = Producto::where('stock', '<', 5)->get();

        return response()->json($productosStockBajo);
    }

    public function apiProductos(Request $request)
    {
        $this->requireAnyPermission(['products.view']);

        $perPage = $request->get('per_page', 4);
        $page = $request->get('page', 1);
        $search = $request->get('search');
        $estado = $request->get('estado');
        $categoriaId = $request->get('categoria_id');

        $query = Producto::with('categoria')->orderByDesc('id');

        if ($search) {
            $query->where(function ($builder) use ($search) {
                $builder->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('codigo_barras', 'like', '%' . $search . '%');
            });
        }

        if ($estado !== null && $estado !== '') {
            $query->where('estado', $estado);
        }

        if ($categoriaId) {
            $query->where('categoria_id', $categoriaId);
        }

        $productos = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $productos->getCollection()->map(fn (Producto $producto) => $this->mapProductForApi($producto))->values(),
            'meta' => [
                'current_page' => $productos->currentPage(),
                'last_page' => $productos->lastPage(),
                'per_page' => $productos->perPage(),
                'next_page_url' => $productos->nextPageUrl(),
                'total' => $productos->total(),
            ],
        ]);
    }

    public function apiShow(Producto $producto)
    {
        $this->requireAnyPermission(['products.view']);

        return response()->json([
            'success' => true,
            'data' => $this->mapProductForApi($producto->load('categoria')),
        ]);
    }

    public function totalProductos()
    {
        return response()->json([
            'success' => true,
            'total' => Producto::count(),
        ]);
    }

    public function lookupOpenFoodFacts(Request $request)
    {
        $this->requireAnyPermission(['products.create', 'products.edit']);

        $validated = $request->validate([
            'barcode' => 'required|string|max:64',
        ]);

        $barcode = $this->normalizeBarcode($validated['barcode']);

        if ($barcode === '') {
            return response()->json([
                'success' => false,
                'message' => 'Ingresa un codigo de barras valido.',
            ], 422);
        }

        $payload = $this->openFoodFactsGetProduct($barcode);

        if ($payload === null) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo consultar Open Food Facts en este momento.',
            ], 503);
        }

        if ((int) ($payload['status'] ?? 0) !== 1 || empty($payload['product'])) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontro un producto para ese codigo de barras.',
            ], 404);
        }

        $product = $payload['product'];
        $nombre = trim((string) ($product['product_name'] ?? $product['generic_name'] ?? ''));
        $marca = trim((string) ($product['brands'] ?? ''));
        $imagenUrl = trim((string) ($product['image_front_url'] ?? $product['image_url'] ?? ''));

        return response()->json([
            'success' => true,
            'data' => [
                'codigo_barras' => $barcode,
                'nombre' => $nombre !== '' ? $nombre : null,
                'marca' => $marca !== '' ? $marca : null,
                'imagen_url' => $imagenUrl !== '' ? $imagenUrl : null,
            ],
        ]);
    }

    public function searchOpenFoodFactsByName(Request $request)
    {
        $this->requireAnyPermission(['products.create', 'products.edit']);

        $validated = $request->validate([
            'q' => 'required|string|max:120',
        ]);

        $query = trim((string) $validated['q']);

        if ($query === '') {
            return response()->json([
                'success' => false,
                'message' => 'Escribe un nombre de producto para buscar imágenes.',
            ], 422);
        }

        $payload = $this->openFoodFactsSearchByName($query);

        if ($payload === null) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo consultar Open Food Facts en este momento.',
            ], 503);
        }

        $items = collect($payload['hits'] ?? [])
            ->map(function (array $item) {
                $nombre = trim((string) ($item['product_name'] ?? ''));
                $imagenUrl = trim((string) ($item['image_front_url'] ?? ''));
                $barcode = $this->normalizeBarcode((string) ($item['code'] ?? ''));
                $brands = $item['brands'] ?? [];

                if (! is_array($brands)) {
                    $brands = filled($brands) ? [(string) $brands] : [];
                }

                $marca = collect($brands)
                    ->map(fn ($brand) => trim((string) $brand))
                    ->filter()
                    ->implode(', ');

                if ($nombre === '' || $imagenUrl === '') {
                    return null;
                }

                return [
                    'codigo_barras' => $barcode !== '' ? $barcode : null,
                    'nombre' => $nombre,
                    'marca' => $marca !== '' ? $marca : null,
                    'imagen_url' => $imagenUrl,
                ];
            })
            ->filter()
            ->unique(fn (array $item) => strtolower($item['nombre'] . '|' . ($item['codigo_barras'] ?? '') . '|' . $item['imagen_url']))
            ->values()
            ->take(8)
            ->all();

        if ($items === []) {
            return response()->json([
                'success' => false,
                'message' => 'No encontré imágenes para ese nombre en Open Food Facts.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    private function mapProductForApi(Producto $producto): array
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

    private function resolveKardexFilters(Request $request): array
    {
        $request->validate([
            'fecha_desde' => 'nullable|date',
            'fecha_hasta' => 'nullable|date',
        ]);

        $fechaDesde = $request->input('fecha_desde');
        $fechaHasta = $request->input('fecha_hasta');

        // Si el rango viene invertido se intercambia en lugar de perder una de las fechas.
        if ($fechaDesde && $fechaHasta && $fechaHasta < $fechaDesde) {
            [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
        }

        return [
            'productoId' => $request->integer('producto_id'),
            'responsableId' => $request->integer('responsable_id'),
            'tipo' => (string) $request->input('tipo', ''),
            'perPage' => in_array($request->integer('per_page'), [10, 15, 25, 50, 100], true) ? $request->integer('per_page') : 15,
            'fechaDesde' => $fechaDesde,
            'fechaHasta' => $fechaHasta,
        ];
    }

    private function buildKardexQuery(array $filters)
    {
        $query = MovimientoStock::with(['responsable', 'producto']);

        if ($filters['productoId']) {
            $query->where('producto_id', $filters['productoId']);
        }

        if ($filters['responsableId']) {
            $query->where('user_id', $filters['responsableId']);
        }

        if ($filters['tipo'] === 'entrada') {
            $query->whereIn('tipo', ['saldo_inicial', 'entrada_inicial', 'entrada_manual']);
        } elseif ($filters['tipo'] === 'salida') {
            $query->whereIn('tipo', ['salida_manual', 'salida_venta']);
        } elseif ($filters['tipo'] === 'ajuste') {
            $query->whereIn('tipo', ['ajuste_manual', 'ajuste_edicion']);
        }

        if ($filters['fechaDesde']) {
            $query->whereDate('created_at', '>=', $filters['fechaDesde']);
        }

        if ($filters['fechaHasta']) {
            $query->whereDate('created_at', '<=', $filters['fechaHasta']);
        }

        return $query;
    }

    private function normalizeBarcode(?string $barcode): string
    {
        return preg_replace('/\D+/', '', (string) $barcode) ?? '';
    }

    private function openFoodFactsGetProduct(string $barcode): ?array
    {
        $baseUrl = rtrim((string) config('services.open_food_facts.base_url', 'https://world.openfoodfacts.org'), '/');
        $url = $baseUrl . '/api/v2/product/' . rawurlencode($barcode) . '.json';

        $response = Http::timeout((int) config('services.open_food_facts.timeout', 12))
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => $this->openFoodFactsUserAgent(),
            ])
            ->get($url, [
                'fields' => 'code,product_name,generic_name,brands,image_front_url,image_url',
                'lc' => (string) config('services.open_food_facts.locale', 'es'),
                'cc' => (string) config('services.open_food_facts.country', 'pe'),
            ]);

        if (! $response->successful()) {
            Log::warning('Open Food Facts lookup failed.', [
                'barcode' => $barcode,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return null;
        }

        return $response->json();
    }

    private function openFoodFactsSearchByName(string $query): ?array
    {
        $baseUrl = rtrim((string) config('services.open_food_facts.search_base_url', 'https://search.openfoodfacts.org'), '/');
        $url = $baseUrl . '/search';

        $response = Http::timeout((int) config('services.open_food_facts.timeout', 12))
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => $this->openFoodFactsUserAgent(),
            ])
            ->get($url, [
                'q' => $query,
                'page_size' => 8,
                'fields' => 'product_name,brands,code,image_front_url',
                'langs' => implode(',', array_values(array_unique(array_filter([
                    Str::before((string) config('services.open_food_facts.locale', 'es'), '-'),
                    'en',
                ])))),
            ]);

        if (! $response->successful()) {
            Log::warning('Open Food Facts name search failed.', [
                'query' => $query,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return null;
        }

        return $response->json();
    }

    private function openFoodFactsUserAgent(): string
    {
        $customUserAgent = trim((string) config('services.open_food_facts.user_agent'));

        if ($customUserAgent !== '') {
            return $customUserAgent;
        }

        return trim((string) config('app.name', 'CineStation')) . '/1.0 (' . trim((string) config('app.url', 'http://localhost')) . ')';
    }

    private function downloadProductImageFromUrl(string $sourceUrl): ?string
    {
        $response = Http::timeout((int) config('services.open_food_facts.timeout', 12))
            ->withHeaders([
                'User-Agent' => $this->openFoodFactsUserAgent(),
            ])
            ->get($sourceUrl);

        if (! $response->successful()) {
            return null;
        }

        $contentType = strtolower((string) $response->header('Content-Type'));

        if (! str_starts_with($contentType, 'image/')) {
            return null;
        }

        $path = 'productos/' . Str::uuid() . '.' . $this->guessProductImageExtension($contentType, $sourceUrl);
        Storage::disk('public')->put($path, $response->body());

        return $path;
    }

    private function guessProductImageExtension(string $contentType, string $url): string
    {
        return match (true) {
            str_contains($contentType, 'png') => 'png',
            str_contains($contentType, 'webp') => 'webp',
            str_contains($contentType, 'gif') => 'gif',
            str_contains($contentType, 'jpeg'),
            str_contains($contentType, 'jpg') => 'jpg',
            default => strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'jpg'),
        };
    }
}

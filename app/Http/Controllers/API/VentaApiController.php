<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\VentaController as WebVentaController;
use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaDetalle;
use App\Support\MovimientoStockLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VentaApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Venta::with(['alquiler:id,cliente', 'detalles.producto:id,nombre'])
            ->orderByDesc('id');

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('alquiler_id')) {
            $query->where('alquiler_id', $request->integer('alquiler_id'));
        }

        $ventas = $query->paginate($request->integer('per_page', 20));
        $ventas->getCollection()->transform(fn (Venta $venta) => $this->mapSale($venta));

        return response()->json([
            'success' => true,
            'data' => $ventas,
        ]);
    }

    public function show(Venta $venta)
    {
        return response()->json([
            'success' => true,
            'data' => $this->mapSale($venta->load(['alquiler:id,cliente', 'detalles.producto:id,nombre'])),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'alquiler_id' => 'required|exists:alquileres,id',
            'productos' => 'required|array|min:1',
            'productos.*.id' => 'required|integer|exists:productos,id',
            'productos.*.cantidad' => 'required|integer|min:1',
            'monto_pagado' => 'nullable|numeric|min:0',
            'metodo_pago' => 'nullable|string|in:efectivo,yape,plin',
        ]);

        $venta = DB::transaction(function () use ($validated) {
            $totalVenta = $this->calculateSaleTotal($validated['productos']);
            $montoPagado = (float) ($validated['monto_pagado'] ?? 0);

            $venta = Venta::create([
                'alquiler_id' => $validated['alquiler_id'],
                'monto_pagado' => $montoPagado,
                'vuelto' => $montoPagado >= $totalVenta ? $montoPagado - $totalVenta : 0,
                'total' => $totalVenta,
                'metodo_pago' => $montoPagado > 0 ? ($validated['metodo_pago'] ?? 'efectivo') : null,
                'user_id' => auth()->id(),
                'charged_by' => $montoPagado >= $totalVenta ? auth()->id() : null,
                'estado' => $montoPagado >= $totalVenta ? 'pagado' : 'pendiente',
            ]);

            $this->replaceSaleDetails($venta, $validated['productos'], 'creacion_venta_api');

            return $venta;
        });

        return response()->json([
            'success' => true,
            'message' => 'Venta creada correctamente.',
            'data' => $this->mapSale($venta->fresh(['alquiler:id,cliente', 'detalles.producto:id,nombre'])),
        ], 201);
    }

    public function update(Request $request, Venta $venta)
    {
        $validated = $request->validate([
            'alquiler_id' => 'required|exists:alquileres,id',
            'productos' => 'required|array|min:1',
            'productos.*.id' => 'required|integer|exists:productos,id',
            'productos.*.cantidad' => 'required|integer|min:1',
            'monto_pagado' => 'nullable|numeric|min:0',
            'metodo_pago' => 'nullable|string|in:efectivo,yape,plin',
        ]);

        DB::transaction(function () use ($venta, $validated) {
            $this->restoreSaleStock($venta, 'reversion_edicion_venta_api');

            $totalVenta = $this->calculateSaleTotal($validated['productos']);
            $montoPagado = (float) ($validated['monto_pagado'] ?? 0);

            $venta->update([
                'alquiler_id' => $validated['alquiler_id'],
                'monto_pagado' => $montoPagado,
                'vuelto' => $montoPagado >= $totalVenta ? $montoPagado - $totalVenta : 0,
                'total' => $totalVenta,
                'metodo_pago' => $montoPagado > 0 ? ($validated['metodo_pago'] ?? 'efectivo') : null,
                'estado' => $montoPagado >= $totalVenta ? 'pagado' : 'pendiente',
            ]);

            $this->replaceSaleDetails($venta, $validated['productos'], 'edicion_venta_api');
        });

        return response()->json([
            'success' => true,
            'message' => 'Venta actualizada correctamente.',
            'data' => $this->mapSale($venta->fresh(['alquiler:id,cliente', 'detalles.producto:id,nombre'])),
        ]);
    }

    public function destroy(Venta $venta)
    {
        DB::transaction(function () use ($venta) {
            $this->restoreSaleStock($venta, 'reversion_eliminacion_venta_api');
            $venta->detalles()->delete();
            $venta->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Venta eliminada correctamente.',
        ]);
    }

    public function charge(Request $request, Venta $venta)
    {
        $request->headers->set('Accept', 'application/json');

        return app(WebVentaController::class)->cobrar($request, $venta->id);
    }

    private function mapSale(Venta $venta): array
    {
        return [
            'id' => $venta->id,
            'alquiler_id' => $venta->alquiler_id,
            'cliente' => $venta->alquiler?->cliente,
            'total' => (float) $venta->total,
            'monto_pagado' => (float) ($venta->monto_pagado ?? 0),
            'vuelto' => (float) ($venta->vuelto ?? 0),
            'metodo_pago' => $venta->metodo_pago,
            'estado' => $venta->estado,
            'detalles' => $venta->detalles->map(function (VentaDetalle $detalle) {
                return [
                    'producto_id' => $detalle->producto_id,
                    'producto' => $detalle->producto?->nombre ?? $detalle->nombre_producto,
                    'cantidad' => (int) $detalle->cantidad,
                    'precio_unitario' => (float) $detalle->precio_unitario,
                    'subtotal' => (float) $detalle->subtotal,
                ];
            })->values(),
            'created_at' => optional($venta->created_at)->toISOString(),
            'updated_at' => optional($venta->updated_at)->toISOString(),
        ];
    }

    private function calculateSaleTotal(array $items): float
    {
        $total = 0;

        foreach ($items as $item) {
            $producto = Producto::findOrFail($item['id']);

            if ($producto->stock < (int) $item['cantidad']) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Stock insuficiente para el producto: ' . $producto->nombre,
                ], 422));
            }

            $total += ((int) $item['cantidad']) * (float) $producto->precio;
        }

        return round($total, 2);
    }

    private function replaceSaleDetails(Venta $venta, array $items, string $origin): void
    {
        $venta->detalles()->delete();

        foreach ($items as $item) {
            $producto = Producto::findOrFail($item['id']);
            $cantidad = (int) $item['cantidad'];
            $stockAnterior = (int) $producto->stock;
            $stockNuevo = $stockAnterior - $cantidad;

            if ($stockNuevo < 0) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Stock insuficiente para el producto: ' . $producto->nombre,
                ], 422));
            }

            $precioUnitario = (float) $producto->precio;
            $subtotal = $cantidad * $precioUnitario;

            VentaDetalle::create([
                'venta_id' => $venta->id,
                'producto_id' => $producto->id,
                'cantidad' => $cantidad,
                'precio_unitario' => $precioUnitario,
                'subtotal' => $subtotal,
            ]);

            $producto->update([
                'stock' => $stockNuevo,
            ]);

            MovimientoStockLogger::registrar($producto->fresh(), [
                'tipo' => 'salida_venta',
                'origen' => $origin,
                'cantidad' => $cantidad * -1,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'motivo' => 'Salida por venta desde API publica.',
                'detalle' => 'Venta #' . $venta->id . ' actualizada desde app movil.',
                'referencia_tipo' => Venta::class,
                'referencia_id' => $venta->id,
                'user_id' => auth()->id(),
            ]);
        }
    }

    private function restoreSaleStock(Venta $venta, string $origin): void
    {
        $venta->loadMissing('detalles.producto');

        foreach ($venta->detalles as $detalle) {
            $producto = $detalle->producto;

            if (! $producto) {
                continue;
            }

            $stockAnterior = (int) $producto->stock;
            $stockNuevo = $stockAnterior + (int) $detalle->cantidad;

            $producto->update([
                'stock' => $stockNuevo,
            ]);

            MovimientoStockLogger::registrar($producto->fresh(), [
                'tipo' => 'entrada_manual',
                'origen' => $origin,
                'cantidad' => (int) $detalle->cantidad,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'motivo' => 'Reposicion por edicion o eliminacion de venta.',
                'detalle' => 'Movimiento automatico de reversa para la venta #' . $venta->id . '.',
                'referencia_tipo' => Venta::class,
                'referencia_id' => $venta->id,
                'user_id' => auth()->id(),
            ]);
        }
    }
}

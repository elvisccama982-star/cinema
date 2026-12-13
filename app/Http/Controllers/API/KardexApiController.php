<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\ProductoController;
use App\Models\MovimientoStock;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Kardex y ajustes de stock para la app, con los mismos cálculos y límites que la web. */
class KardexApiController extends ProductoController
{
    public function movimientos(Request $request): JsonResponse
    {
        $filtros = $this->resolveKardexFilters($request);
        $consulta = $this->buildKardexQuery($filtros);
        $resumen = $this->resumenKardex($consulta);

        $pagina = $consulta->orderByDesc('created_at')->orderByDesc('id')->paginate(min(50, max(5, $request->integer('por_pagina', 20))));
        $pagina->getCollection()->transform(fn (MovimientoStock $m) => [
            'id' => $m->id,
            'producto_id' => $m->producto_id,
            'producto' => $m->producto_nombre ?? $m->producto?->nombre,
            'tipo' => $m->tipo,
            'tipo_legible' => $m->tipo_legible,
            'cantidad' => (int) $m->cantidad,
            'stock_anterior' => (int) $m->stock_anterior,
            'stock_nuevo' => (int) $m->stock_nuevo,
            'motivo' => $m->motivo,
            'detalle' => $m->detalle,
            'responsable' => $m->responsable?->name ?? 'Sistema',
            'fecha' => $m->created_at?->timezone('America/Lima')->toIso8601String(),
        ]);

        $producto = $filtros['productoId'] ? Producto::find($filtros['productoId']) : null;
        $ficha = $producto ? $this->fichaKardex($producto) : null;

        return response()->json([
            'success' => true,
            'resumen' => $resumen,
            'producto' => $producto ? [
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'stock' => (int) $producto->stock,
                'stock_kardex' => $ficha['stock_kardex'],
                'cuadra' => $ficha['cuadra'],
                'diferencia' => $ficha['diferencia'],
                'entradas' => $ficha['entradas'],
                'salidas' => $ficha['salidas'],
                'valor' => (float) $ficha['valor'],
            ] : null,
            'descuadrados' => $producto ? [] : $this->productosDescuadrados()->map(fn ($p) => [
                'id' => $p->id, 'nombre' => $p->nombre, 'stock' => (int) $p->stock, 'stock_kardex' => (int) $p->stock_kardex,
            ])->values(),
            'limite_sin_codigo' => self::LARGE_STOCK_ADJUSTMENT_THRESHOLD,
            'data' => $pagina,
        ]);
    }

    public function ajustar(Request $request, Producto $producto): JsonResponse
    {
        [$ok, $mensaje] = $this->aplicarAjusteStock($request, $producto);

        return response()->json([
            'success' => $ok,
            'message' => $mensaje,
            'stock' => (int) $producto->fresh()->stock,
        ], $ok ? 200 : 422);
    }
}

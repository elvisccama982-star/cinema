<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\ReporteController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Reporte de ingresos para la app, con los mismos cálculos que la web. */
class ReporteApiController extends ReporteController
{
    public function ingresos(Request $request): JsonResponse
    {
        $d = $this->datosIngresos($this->filtros($request));

        return response()->json([
            'success' => true,
            'data' => [
                'desde' => $d['filtros']['desde']->toDateString(),
                'hasta' => $d['filtros']['hasta']->toDateString(),
                'metodo' => $d['filtros']['metodo'],
                'resumen' => $d['resumen'],
                'por_metodo' => collect($d['porMetodo'])->map(fn ($monto, $clave) => [
                    'clave' => $clave,
                    'nombre' => self::METODOS[$clave] ?? 'Sin registrar',
                    'total' => round((float) $monto, 2),
                ])->values(),
                'grafico' => $d['grafico'] + ['por_hora' => $d['porHora']],
                'top_productos' => collect($d['topProductos'])->map(fn ($p) => [
                    'nombre' => $p->nombre ?? 'Producto',
                    'unidades' => (int) $p->unidades,
                    'importe' => (float) $p->importe,
                ])->values(),
                'movimientos' => collect($d['movimientos'])->take(60)->map(fn ($m) => [
                    'tipo' => $m['tipo'],
                    'fecha' => $m['fecha']?->timezone('America/Lima')->toIso8601String(),
                    'titulo' => $m['titulo'],
                    'detalle' => $m['detalle'],
                    'metodo' => self::METODOS[$m['metodo']] ?? 'Sin registrar',
                    'monto' => $m['monto'],
                    'descuento' => $m['descuento'],
                ])->values(),
                'metodos' => collect(self::METODOS)->map(fn ($nombre, $clave) => ['clave' => $clave, 'nombre' => $nombre])->values(),
            ],
        ]);
    }
}

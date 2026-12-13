<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\CobroController;
use App\Models\Cobro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cobros para la app móvil, con los mismos filtros y totales que la web. */
class CobroApiController extends CobroController
{
    public function lista(Request $request): JsonResponse
    {
        $filtros = $this->filtros($request);
        $base = $this->consulta($filtros);

        $resumen = (clone $base)
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(' . self::NETO . '), 0) as total, COALESCE(SUM(cobros.vuelto), 0) as vuelto')
            ->toBase()
            ->first();

        $porMetodo = (clone $base)
            ->selectRaw('alquileres.metodo_pago as metodo, COUNT(*) as cantidad, COALESCE(SUM(' . self::NETO . '), 0) as total')
            ->groupBy('alquileres.metodo_pago')
            ->toBase()
            ->get()
            ->groupBy(fn ($fila) => $this->claveMetodo($fila->metodo))
            ->map(fn ($filas, $clave) => [
                'clave' => $clave,
                'nombre' => $this->nombreMetodo($clave),
                'cantidad' => (int) $filas->sum('cantidad'),
                'total' => (float) $filas->sum('total'),
            ])
            ->sortByDesc('total')
            ->values();

        $pagina = (clone $base)
            ->select('cobros.*')
            ->with(['alquiler.pelicula', 'alquiler.sala', 'registradoPor'])
            ->orderByDesc('cobros.fecha_cobro')
            ->orderByDesc('cobros.id')
            ->paginate(min(50, max(5, $request->integer('por_pagina', 20))));

        $pagina->getCollection()->transform(fn (Cobro $cobro) => [
            'id' => $cobro->id,
            'alquiler_id' => $cobro->alquiler_id,
            'cliente' => $cobro->alquiler->cliente ?? null,
            'pelicula' => $cobro->alquiler->pelicula->titulo ?? null,
            'sala' => $cobro->alquiler->sala->nombre ?? null,
            'metodo' => $this->nombreMetodo($this->claveMetodo($cobro->alquiler->metodo_pago ?? null)),
            'monto' => (float) $cobro->monto,
            'vuelto' => (float) $cobro->vuelto,
            'neto' => max(0, (float) $cobro->monto - (float) $cobro->vuelto),
            'responsable' => $cobro->registradoPor->name ?? null,
            'fecha' => $cobro->fecha_cobro?->timezone('America/Lima')->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'resumen' => [
                'cantidad' => (int) ($resumen->cantidad ?? 0),
                'total' => (float) ($resumen->total ?? 0),
                'vuelto' => (float) ($resumen->vuelto ?? 0),
                'por_metodo' => $porMetodo,
            ],
            'data' => $pagina,
        ]);
    }
}

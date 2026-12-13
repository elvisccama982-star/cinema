<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\AccessLogController;
use App\Models\AccessLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Historial de accesos para la app: mismos filtros y textos que la web. */
class AccesosApiController extends AccessLogController
{
    public function lista(Request $request): JsonResponse
    {
        $f = $this->filtros($request);
        $pagina = $this->consulta($f)->with(['user', 'actor'])->orderByDesc('happened_at')->orderByDesc('id')
            ->paginate(min(50, max(5, $request->integer('por_pagina', 25))));
        $pagina->getCollection()->transform(function (AccessLog $log) {
            $this->presentar($log);

            return [
                'id' => $log->id,
                'evento' => $log->evento_texto,
                'estado' => $log->status,
                'usuario' => $log->user->name ?? ($log->email ?: 'Sin usuario'),
                'actor' => $log->actor_texto,
                'ip' => $log->ip_address,
                'dispositivo' => $log->dispositivo,
                'detalle' => $log->detalle,
                'fecha' => $log->fecha_lima?->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'resumen' => $this->resumen($f),
            'grupos' => array_keys(self::GRUPOS),
            'data' => $pagina,
        ]);
    }
}

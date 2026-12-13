<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\AuditLogController;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Auditoría para la app: mismos filtros y textos que la web. */
class AuditoriaApiController extends AuditLogController
{
    public function lista(Request $request): JsonResponse
    {
        $f = $this->filtros($request);
        $base = $this->query($f);
        $pagina = (clone $base)->with('actor:id,name')->latest()->latest('id')->paginate(min(50, max(5, $request->integer('por_pagina', 25))));
        $pagina->getCollection()->transform(function (AuditLog $log) {
            $this->presentar($log);

            return [
                'id' => $log->id,
                'accion' => $log->accion_texto,
                'modulo' => $log->modulo_nombre,
                'color' => $log->color,
                'sensible' => (bool) $log->es_sensible,
                'objeto' => $log->subject_label,
                'descripcion' => $log->description,
                'actor' => $log->actor?->name ?? 'Sistema',
                'ip' => $log->ip,
                'fecha' => $log->created_at?->timezone('America/Lima')->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'resumen' => [
                'total' => (clone $base)->count(),
                'hoy' => (clone $base)->whereDate('created_at', now('America/Lima')->toDateString())->count(),
                'sensibles' => (clone $base)->whereRaw($this->sqlSensible() . ' = 1')->count(),
            ],
            'data' => $pagina,
        ]);
    }
}

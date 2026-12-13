<?php

namespace App\Http\Controllers\API\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\ViewErrorBag;

/**
 * Las acciones de administración de la app usan las mismas funciones que la web
 * (mismos permisos, código admin, protecciones y auditoría). Esto convierte su
 * respuesta (redirección con mensaje) en JSON para el celular.
 */
trait RespuestaWeb
{
    protected function aJson($respuesta, string $porDefecto = 'Listo.'): JsonResponse
    {
        if ($respuesta instanceof JsonResponse) {
            return $respuesta;
        }

        if ($respuesta instanceof RedirectResponse) {
            $sesion = $respuesta->getSession();
            $error = $sesion?->get('error');
            $errores = $sesion?->get('errors');
            if (! $error && $errores instanceof ViewErrorBag && $errores->any()) {
                $error = $errores->first();
            }
            $exito = $sesion?->get('success') ?? $sesion?->get('status');
            // El mensaje ya viaja en el JSON: que no quede para la próxima petición
            $sesion?->forget(['error', 'errors', 'success', 'status', '_old_input']);
            $sesion?->forget('_flash');

            return response()->json(['success' => ! $error, 'message' => $error ?: ($exito ?: $porDefecto)], $error ? 422 : 200);
        }

        // Las pantallas web devuelven una vista de "acceso denegado" cuando no hay permiso
        return response()->json(['success' => false, 'message' => 'No tienes permiso para esta acción.'], 403);
    }
}

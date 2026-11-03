<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Periodo de los listados: desde/hasta del formulario, o los últimos 30 días si no se indica nada.
 * Con ?rango=todo no se limita por fechas.
 */
class RangoFechas
{
    public static function desdeRequest(Request $request): array
    {
        $hoy = now('America/Lima');
        $todo = $request->input('rango') === 'todo';

        $desde = self::leer($request->input('desde'));
        $hasta = self::leer($request->input('hasta'));

        if (! $todo && ! $desde && ! $hasta) {
            $desde = $hoy->copy()->subDays(29)->startOfDay();
            $hasta = $hoy->copy()->startOfDay();
        }

        if ($desde && $hasta && $hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return ['desde' => $desde, 'hasta' => $hasta, 'todo' => $todo];
    }

    private static function leer(mixed $valor): ?Carbon
    {
        if (! is_string($valor) || $valor === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $valor, 'America/Lima');
        } catch (\Throwable) {
            return null;
        }
    }
}

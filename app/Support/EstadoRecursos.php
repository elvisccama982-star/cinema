<?php

namespace App\Support;

use App\Models\Alquiler;
use App\Models\Pelicula;
use App\Models\Sala;
use Illuminate\Database\Eloquent\Model;

/**
 * Mantiene el estado de salas y películas según sus servicios en curso.
 * Una sala o película en mantenimiento se queda así hasta que alguien lo cambie a mano.
 */
class EstadoRecursos
{
    public static function sala(?int $id): void
    {
        self::aplicar(
            $id ? Sala::find($id) : null,
            'ocupado',
            fn () => Alquiler::where('sala_id', $id)->enCurso()->exists()
        );
    }

    public static function pelicula(?int $id): void
    {
        self::aplicar(
            $id ? Pelicula::find($id) : null,
            'alquilada',
            fn () => Alquiler::where('pelicula_id', $id)->enCurso()->exists()
        );
    }

    private static function aplicar(?Model $recurso, string $enUso, callable $tieneServicio): void
    {
        if (! $recurso || strtolower((string) $recurso->estado) === 'mantenimiento') {
            return;
        }

        $recurso->estado = $tieneServicio() ? $enUso : 'disponible';
        $recurso->save();
    }
}

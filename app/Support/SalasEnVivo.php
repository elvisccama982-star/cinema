<?php

namespace App\Support;

use App\Models\Alquiler;
use App\Models\Sala;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Situación actual de cada sala, calculada desde sus servicios.
 */
class SalasEnVivo
{
    /** Desde cuántos segundos antes del final se avisa que la sala está por terminar. */
    public const AVISO_SEGUNDOS = 600;

    public const FASES = [
        'libre' => ['texto' => 'Libre', 'icono' => 'fa-check'],
        'programada' => ['texto' => 'Reservada', 'icono' => 'fa-calendar-check'],
        'en_sala' => ['texto' => 'En sala', 'icono' => 'fa-play'],
        'por_terminar' => ['texto' => 'Por terminar', 'icono' => 'fa-hourglass-half'],
        'excedida' => ['texto' => 'Tiempo cumplido', 'icono' => 'fa-exclamation-triangle'],
        'cumple' => ['texto' => 'Cumpleaños', 'icono' => 'fa-birthday-cake'],
        'mantenimiento' => ['texto' => 'Mantenimiento', 'icono' => 'fa-wrench'],
        'revisar' => ['texto' => 'Ocupada sin servicio', 'icono' => 'fa-question'],
    ];

    public static function tablero(?Carbon $ahora = null): array
    {
        $ahora = ($ahora ?? now())->copy()->timezone('America/Lima');

        $enCurso = Alquiler::enCurso()
            ->with('pelicula:id,titulo')
            ->withSum(['ventas as consumo_pendiente' => fn ($q) => $q->where('estado', 'pendiente')], 'total')
            ->get()
            ->groupBy('sala_id');

        // Los cumpleaños quedan como pagados pero siguen en la sala hasta que se finalizan
        $cumples = Alquiler::where('is_cumple', true)
            ->where('estado', 'pagado')
            ->where('created_at', '>=', $ahora->copy()->subDay())
            ->with('pelicula:id,titulo')
            ->withSum(['ventas as consumo_pendiente' => fn ($q) => $q->where('estado', 'pendiente')], 'total')
            ->orderByDesc('id')
            ->get()
            ->unique('sala_id')
            ->keyBy('sala_id');

        $salas = Sala::query()
            ->get()
            ->sort(fn (Sala $a, Sala $b) => strnatcasecmp((string) $a->nombre, (string) $b->nombre))
            ->values()
            ->map(fn (Sala $sala) => self::tarjeta($sala, $enCurso->get($sala->id, collect()), $cumples->get($sala->id), $ahora));

        return [
            'salas' => $salas->all(),
            'resumen' => $salas->countBy('fase')->all(),
            'ahora' => $ahora->getTimestamp(),
        ];
    }

    private static function tarjeta(Sala $sala, Collection $servicios, ?Alquiler $cumple, Carbon $ahora): array
    {
        $estado = strtolower((string) $sala->estado);
        $ordenados = $servicios->sortBy(fn (Alquiler $s) => $s->horario()[0]->getTimestamp())->values();

        // Primero el que ya empezó; si ninguno, el siguiente en empezar
        $actual = $ordenados->first(fn (Alquiler $s) => $s->horario()[0]->lte($ahora)) ?? $ordenados->first();
        $esCumple = false;

        if (! $actual && $cumple && $estado === 'ocupado') {
            $actual = $cumple;
            $esCumple = true;
        }

        $fase = match (true) {
            $esCumple => 'cumple',
            (bool) $actual => self::fase($actual, $ahora),
            $estado === 'mantenimiento' => 'mantenimiento',
            $estado === 'ocupado' => 'revisar',
            default => 'libre',
        };

        return [
            'id' => $sala->id,
            'nombre' => $sala->nombre,
            'tipo' => $sala->tipo,
            'capacidad' => $sala->capacidad,
            'fase' => $fase,
            'disponible' => $estado === 'disponible',
            'servicio' => $actual ? self::datosServicio($actual) : null,
            'mas' => max(0, $ordenados->count() - 1),
        ];
    }

    public static function fase(Alquiler $servicio, Carbon $ahora): string
    {
        [$entrada, $salida] = $servicio->horario();

        return match (true) {
            $ahora->lt($entrada) => 'programada',
            $ahora->gte($salida) => 'excedida',
            $salida->getTimestamp() - $ahora->getTimestamp() <= self::AVISO_SEGUNDOS => 'por_terminar',
            default => 'en_sala',
        };
    }

    private static function datosServicio(Alquiler $servicio): array
    {
        [$entrada, $salida] = $servicio->horario();
        $precio = (float) $servicio->precio;
        $consumo = (float) $servicio->consumo_pendiente;

        return [
            'id' => $servicio->id,
            'cliente' => $servicio->cliente,
            'pelicula' => $servicio->pelicula?->titulo,
            'entrada' => $entrada->getTimestamp(),
            'salida' => $salida->getTimestamp(),
            'entrada_texto' => $entrada->format('h:i A'),
            'salida_texto' => $salida->format('h:i A'),
            'precio' => $precio,
            'consumo' => $consumo,
            'total' => $precio + $consumo,
            'user_id' => (int) $servicio->user_id,
            'es_cumple' => (bool) $servicio->is_cumple,
            'pendiente' => $servicio->estado === 'pendiente',
        ];
    }
}

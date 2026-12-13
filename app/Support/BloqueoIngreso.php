<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Frena a quien prueba claves sin dejar que un extraño bloquee a la persona real:
 * primero se corta solo la conexión que falla; la cuenta se bloquea, por un tiempo,
 * únicamente si llegan muchos fallos seguidos, por ejemplo desde varias conexiones.
 */
class BloqueoIngreso
{
    public const INTENTOS_POR_CONEXION = 5;

    public const MINUTOS_CONEXION = 10;

    public const FALLOS_PARA_BLOQUEAR_CUENTA = 20;

    public const MINUTOS_CUENTA = 15;

    public static function conexionBloqueada(User $user): bool
    {
        return RateLimiter::tooManyAttempts(self::clave($user), self::INTENTOS_POR_CONEXION);
    }

    public static function mensajeConexion(User $user): string
    {
        $minutos = max(1, (int) ceil(RateLimiter::availableIn(self::clave($user)) / 60));

        return 'Demasiados intentos con esta cuenta desde esta conexión. Espera ' . $minutos . ($minutos === 1 ? ' minuto.' : ' minutos.');
    }

    /** Devuelve true si este fallo acaba de bloquear la cuenta. */
    public static function registrarFallo(User $user): bool
    {
        RateLimiter::hit(self::clave($user), self::MINUTOS_CONEXION * 60);

        // Un bloqueo ya vencido no cuenta: los fallos empiezan de nuevo
        $fallos = $user->locked_at ? 1 : (int) $user->failed_login_attempts + 1;
        $bloquear = $fallos >= self::FALLOS_PARA_BLOQUEAR_CUENTA;

        $user->forceFill([
            'failed_login_attempts' => $fallos,
            'locked_at' => $bloquear ? now() : null,
        ])->save();

        return $bloquear;
    }

    public static function limpiarConexion(User $user): void
    {
        RateLimiter::clear(self::clave($user));
    }

    private static function clave(User $user): string
    {
        return 'ingreso-conexion:' . $user->id . '|' . request()->ip();
    }
}

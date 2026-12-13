<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Segundo paso del ingreso: lo usan la web y la app móvil, con el mismo límite de intentos.
 */
class VerificacionDosPasos
{
    private const INTENTOS = 5;

    private const BLOQUEO_SEGUNDOS = 300;

    private const CODIGOS_RECUPERACION = 8;

    public static function bloqueado(User $user): bool
    {
        return RateLimiter::tooManyAttempts(self::clave($user), self::INTENTOS);
    }

    public static function minutosDeEspera(User $user): int
    {
        return (int) ceil(RateLimiter::availableIn(self::clave($user)) / 60);
    }

    /** @return string|null 'app' o 'recuperacion' según lo que se usó; null si no es válido. */
    public static function comprobar(User $user, string $codigo): ?string
    {
        if (self::bloqueado($user)) {
            return null;
        }

        $limpio = strtoupper(preg_replace('/[\s-]+/', '', $codigo));
        $metodo = match (true) {
            preg_match('/^\d{6}$/', $limpio) === 1 && self::usarCodigoApp($user, $limpio) => 'app',
            $limpio !== '' && self::usarCodigoRecuperacion($user, $limpio) => 'recuperacion',
            default => null,
        };

        if ($metodo) {
            RateLimiter::clear(self::clave($user));
        } else {
            RateLimiter::hit(self::clave($user), self::BLOQUEO_SEGUNDOS);
        }

        return $metodo;
    }

    /** Cada código sirve una sola vez: quien lo vea por encima del hombro ya no puede reutilizarlo. */
    private static function usarCodigoApp(User $user, string $codigo): bool
    {
        $paso = Totp::pasoDe((string) $user->two_factor_secret, $codigo);

        if ($paso === null) {
            return false;
        }

        $usado = User::whereKey($user->id)
            ->where(fn ($q) => $q->whereNull('two_factor_last_step')->orWhere('two_factor_last_step', '<', $paso))
            ->update(['two_factor_last_step' => $paso]) === 1;

        if ($usado) {
            $user->two_factor_last_step = $paso;
            $user->syncOriginalAttribute('two_factor_last_step');
        }

        return $usado;
    }

    private static function usarCodigoRecuperacion(User $user, string $codigo): bool
    {
        return DB::transaction(function () use ($user, $codigo) {
            $fresco = User::whereKey($user->id)->lockForUpdate()->first();
            $guardados = collect($fresco?->two_factor_recovery_codes ?? []);
            $huella = self::huella($codigo);
            $encontrado = $guardados->first(fn ($guardado) => hash_equals((string) $guardado, $huella));

            if (! $encontrado) {
                return false;
            }

            $restantes = $guardados->reject(fn ($guardado) => $guardado === $encontrado)->values()->all();
            $fresco->forceFill(['two_factor_recovery_codes' => $restantes])->save();
            $user->two_factor_recovery_codes = $restantes;
            $user->syncOriginalAttribute('two_factor_recovery_codes');

            return true;
        });
    }

    /** @return array{0: array<string>, 1: array<string>} Los códigos para mostrar una vez y sus huellas para guardar. */
    public static function nuevosCodigosRecuperacion(): array
    {
        $codigos = collect(range(1, self::CODIGOS_RECUPERACION))
            ->map(fn () => Str::upper(bin2hex(random_bytes(3)) . '-' . bin2hex(random_bytes(3))));

        return [$codigos->all(), $codigos->map(fn ($codigo) => self::huella(str_replace('-', '', $codigo)))->all()];
    }

    private static function huella(string $codigo): string
    {
        return hash_hmac('sha256', $codigo, (string) config('app.key'));
    }

    private static function clave(User $user): string
    {
        return 'dos-pasos:' . $user->id;
    }
}

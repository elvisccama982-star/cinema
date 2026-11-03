<?php

namespace App\Support;

use App\Models\AdminCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AdminCodeGuard
{
    private const INTENTOS = 5;

    private const BLOQUEO_SEGUNDOS = 300;

    public static function validate(?string $code): bool
    {
        $adminCode = AdminCode::query()->first();

        if (! $adminCode || blank($code) || self::bloqueado()) {
            return false;
        }

        if (self::coincide($adminCode, (string) $code)) {
            RateLimiter::clear(self::clave());

            return true;
        }

        // Sin este límite un código corto se adivina probando en pocos minutos
        RateLimiter::hit(self::clave(), self::BLOQUEO_SEGUNDOS);

        if (self::bloqueado()) {
            AuditLogger::log('security.admin_code.locked', null, ['ip' => request()->ip()], 'Se bloqueó el código admin por intentos fallidos.');
        }

        return false;
    }

    public static function errorMessage(): string
    {
        if (self::bloqueado()) {
            $minutos = (int) ceil(RateLimiter::availableIn(self::clave()) / 60);

            return 'Demasiados intentos con el código de administrador. Espera ' . $minutos . ($minutos === 1 ? ' minuto.' : ' minutos.');
        }

        return AdminCode::query()->exists()
            ? 'Código de administrador incorrecto.'
            : 'Primero debes configurar un código de administrador.';
    }

    private static function coincide(AdminCode $adminCode, string $code): bool
    {
        $guardado = (string) $adminCode->getRawOriginal('code');

        if (Hash::isHashed($guardado)) {
            return Hash::check($code, $guardado);
        }

        // Un código aún sin cifrar se cifra en cuanto se usa bien
        if (! hash_equals($guardado, $code)) {
            return false;
        }

        $adminCode->forceFill(['code' => $code])->save();

        return true;
    }

    private static function bloqueado(): bool
    {
        return RateLimiter::tooManyAttempts(self::clave(), self::INTENTOS);
    }

    private static function clave(): string
    {
        return 'codigo-admin:' . (auth()->id() ?: request()->ip());
    }
}

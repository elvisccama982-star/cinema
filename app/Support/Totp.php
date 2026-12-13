<?php

namespace App\Support;

/**
 * Códigos de un solo uso compatibles con Google Authenticator (RFC 6238).
 */
class Totp
{
    private const PERIODO = 30;

    private const DIGITOS = 6;

    /** Pasos aceptados antes y después del actual, por si el reloj del celular no coincide. */
    private const MARGEN = 1;

    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function nuevoSecreto(int $bytes = 20): string
    {
        return self::base32(random_bytes($bytes));
    }

    public static function codigo(string $secreto, int $paso): string
    {
        $hash = hash_hmac('sha1', pack('J', $paso), self::binario($secreto), true);
        $inicio = ord($hash[19]) & 0x0F;
        $numero = unpack('N', substr($hash, $inicio, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($numero % (10 ** self::DIGITOS)), self::DIGITOS, '0', STR_PAD_LEFT);
    }

    public static function pasoActual(?int $momento = null): int
    {
        return (int) floor(($momento ?? now()->getTimestamp()) / self::PERIODO);
    }

    /** @return int|null El paso al que corresponde el código, o null si no es válido. */
    public static function pasoDe(string $secreto, string $codigo, ?int $momento = null): ?int
    {
        $actual = self::pasoActual($momento);

        foreach (range(-self::MARGEN, self::MARGEN) as $desfase) {
            if (hash_equals(self::codigo($secreto, $actual + $desfase), $codigo)) {
                return $actual + $desfase;
            }
        }

        return null;
    }

    /** Dirección que entiende la app al escanear el QR. */
    public static function uri(string $secreto, string $cuenta, string $emisor): string
    {
        return 'otpauth://totp/' . rawurlencode($emisor . ':' . $cuenta)
            . '?secret=' . $secreto
            . '&issuer=' . rawurlencode($emisor)
            . '&algorithm=SHA1&digits=' . self::DIGITOS . '&period=' . self::PERIODO;
    }

    public static function base32(string $datos): string
    {
        $bits = '';
        foreach (str_split($datos) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $texto = '';
        foreach (str_split($bits, 5) as $grupo) {
            $texto .= self::ALFABETO[bindec(str_pad($grupo, 5, '0'))];
        }

        return $texto;
    }

    private static function binario(string $secreto): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secreto)) as $letra) {
            $bits .= str_pad(decbin((int) strpos(self::ALFABETO, $letra)), 5, '0', STR_PAD_LEFT);
        }

        $datos = '';
        foreach (str_split($bits, 8) as $grupo) {
            if (strlen($grupo) === 8) {
                $datos .= chr(bindec($grupo));
            }
        }

        return $datos;
    }
}

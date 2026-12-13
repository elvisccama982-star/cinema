<?php

namespace App\Support;

use RuntimeException;

/**
 * Enlaces que el servidor descarga porque alguien los escribió, como un póster.
 * Sin este filtro podrían apuntar a la red interna o a esta misma máquina.
 */
class EnlaceExterno
{
    public static function permitido(string $url): bool
    {
        $partes = parse_url($url);

        if (! is_array($partes) || ! in_array(strtolower((string) ($partes['scheme'] ?? '')), ['http', 'https'], true)) {
            return false;
        }

        $host = trim((string) ($partes['host'] ?? ''), '[]');

        if ($host === '' || isset($partes['user'])) {
            return false;
        }

        $direcciones = self::direccionesDe($host);

        if ($direcciones === []) {
            return false;
        }

        foreach ($direcciones as $direccion) {
            if (! filter_var($direccion, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    /** Opciones para el cliente HTTP: una redirección tampoco puede llevar a la red interna. */
    public static function opciones(): array
    {
        return ['allow_redirects' => [
            'max' => 3,
            'protocols' => ['http', 'https'],
            'on_redirect' => function ($request, $response, $destino): void {
                if (! self::permitido((string) $destino)) {
                    throw new RuntimeException('Redirección a una dirección no permitida.');
                }
            },
        ]];
    }

    private static function direccionesDe(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $direcciones = gethostbynamel($host) ?: [];

        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $registro) {
            if (! empty($registro['ipv6'])) {
                $direcciones[] = $registro['ipv6'];
            }
        }

        return $direcciones;
    }
}

<?php

namespace App\Support;

use App\Models\Cliente;
use Carbon\Carbon;

class ClienteLookupCache
{
    public static function findByDni(string $dni): ?Cliente
    {
        return Cliente::query()
            ->where('dni', trim($dni))
            ->first();
    }

    public static function storeFromLookup(string $dni, string $nombreCompleto, ?string $fechaNacimiento = null, string $source = 'api'): Cliente
    {
        $dni = trim($dni);
        $nombreCompleto = trim($nombreCompleto);

        $cliente = Cliente::query()->firstOrNew([
            'dni' => $dni,
        ]);

        $cliente->nombre_completo = $nombreCompleto;
        $cliente->nombre = $nombreCompleto;
        $cliente->fuente_dni = $source;
        $cliente->email = $cliente->email ?: static::placeholderEmailFor($dni);

        $normalizedBirthDate = static::normalizeBirthDate($fechaNacimiento);

        if ($normalizedBirthDate) {
            $cliente->fecha_nacimiento = $normalizedBirthDate;
        }

        $cliente->save();

        return $cliente->fresh();
    }

    public static function normalizeBirthDate(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $candidate = trim((string) $value);

        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, $candidate)->format('Y-m-d');
            } catch (\Throwable $exception) {
                // Continuar con el siguiente formato.
            }
        }

        try {
            return Carbon::parse($candidate)->format('Y-m-d');
        } catch (\Throwable $exception) {
            return null;
        }
    }

    public static function formatBirthDate(?string $value): ?string
    {
        $normalized = static::normalizeBirthDate($value);

        if (! $normalized) {
            return null;
        }

        return Carbon::parse($normalized)->format('d/m/Y');
    }

    private static function placeholderEmailFor(string $dni): string
    {
        return 'dni-' . trim($dni) . '@cliente.local';
    }
}

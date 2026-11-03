<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PeruDevsDniService
{
    public function lookup(string $dni): array
    {
        $token = trim((string) config('services.perudevs.token'));

        if ($token === '') {
            return $this->failure(
                'Configura PERUDEVS_TOKEN en el archivo .env para habilitar la consulta externa.',
                'provider_error'
            );
        }

        $baseUrl = rtrim((string) config('services.perudevs.base_url', 'https://api.perudevs.com/api/v1'), '/');
        $timeout = (int) config('services.perudevs.timeout', 10);

        try {
            $response = Http::acceptJson()
                ->timeout($timeout > 0 ? $timeout : 10)
                ->get($baseUrl . '/dni/complete', [
                    'document' => $dni,
                    'key' => $token,
                ]);
        } catch (\Throwable $exception) {
            Log::warning('No se pudo conectar con PeruDevs para consultar DNI.', [
                'dni' => $dni,
                'message' => $exception->getMessage(),
            ]);

            return $this->failure(
                'No se pudo conectar con la API de DNI en este momento. Intenta nuevamente en unos minutos.',
                'provider_error'
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            Log::warning('PeruDevs devolvio una respuesta no valida.', [
                'dni' => $dni,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return $this->failure(
                'La API de DNI devolvio una respuesta invalida.',
                'provider_error'
            );
        }

        $message = $this->extractMessage($payload);

        if ($response->failed()) {
            Log::warning('PeruDevs respondio con error HTTP.', [
                'dni' => $dni,
                'status' => $response->status(),
                'payload' => $payload,
            ]);

            return $this->failure(
                $message ?: 'La API de DNI no pudo procesar la consulta.',
                'provider_error',
                $payload
            );
        }

        if (($payload['estado'] ?? null) === false) {
            return $this->failure(
                $message ?: 'No se encontraron resultados para el DNI ingresado.',
                $this->guessReason($message),
                $payload
            );
        }

        $result = Arr::get($payload, 'resultado');
        $result = is_array($result) ? $result : $payload;

        $nombres = trim((string) ($result['nombres'] ?? ''));
        $apellidoPaterno = trim((string) ($result['apellido_paterno'] ?? ''));
        $apellidoMaterno = trim((string) ($result['apellido_materno'] ?? ''));

        $nombreCompleto = trim((string) ($result['nombre_completo'] ?? trim($nombres . ' ' . $apellidoPaterno . ' ' . $apellidoMaterno)));
        $fechaNacimiento = $result['fecha_nacimiento'] ?? $result['fecha'] ?? $result['nacimiento'] ?? null;

        if ($nombreCompleto === '') {
            return $this->failure(
                $message ?: 'No se encontraron resultados para el DNI ingresado.',
                $this->guessReason($message),
                $payload
            );
        }

        return [
            'success' => true,
            'dni' => $dni,
            'nombre_completo' => $nombreCompleto,
            'fecha_nacimiento' => $fechaNacimiento,
            'mensaje' => $message,
            'motivo' => null,
            'raw' => $payload,
        ];
    }

    private function extractMessage(array $payload): ?string
    {
        foreach (['mensaje', 'message', 'detail'] as $key) {
            $value = $payload[$key] ?? null;

            if (filled($value)) {
                return trim((string) $value);
            }
        }

        return null;
    }

    private function guessReason(?string $message): string
    {
        if (! filled($message)) {
            return 'not_found';
        }

        $normalized = Str::lower((string) $message);

        if (Str::contains($normalized, [
            'no encontrado',
            'no se encontraron',
            'no existe',
            'sin resultados',
            'no hay resultados',
        ])) {
            return 'not_found';
        }

        return 'provider_error';
    }

    private function failure(string $message, string $reason, array $raw = []): array
    {
        return [
            'success' => false,
            'mensaje' => $message,
            'motivo' => $reason,
            'raw' => $raw,
        ];
    }
}

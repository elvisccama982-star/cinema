<?php

namespace App\Http\Controllers;

use App\Services\PeruDevsDniService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Throwable;

class ReniecSettingsController extends Controller
{
    public function edit()
    {
        $this->requireAnyPermission(['users.edit']);

        return view('reniec-settings.edit', [
            'baseUrl' => (string) config('services.perudevs.base_url', 'https://api.perudevs.com/api/v1'),
            'timeout' => (int) config('services.perudevs.timeout', 10),
            'tokenConfigured' => filled(config('services.perudevs.token')),
        ]);
    }

    public function update(Request $request)
    {
        $this->requireAnyPermission(['users.edit']);

        $validated = $request->validate([
            'base_url' => ['required', 'url', 'max:255', 'regex:/^https?:\/\/[A-Za-z0-9._~:\/?&=%+-]+\z/'],
            'token' => ['nullable', 'string', 'max:1000', 'regex:/^[A-Za-z0-9._~+\/=:-]+\z/'],
            'timeout' => ['required', 'integer', 'min:3', 'max:60'],
        ], [
            'base_url.regex' => 'La dirección tiene caracteres no permitidos.',
            'token.regex' => 'El token tiene caracteres no permitidos.',
        ]);

        $values = [
            'PERUDEVS_BASE_URL' => rtrim((string) $validated['base_url'], '/'),
            'PERUDEVS_TIMEOUT' => (string) $validated['timeout'],
        ];

        // A blank token keeps the existing secret instead of erasing it by accident.
        if (filled($validated['token'] ?? null)) {
            $values['PERUDEVS_TOKEN'] = trim((string) $validated['token']);
        }

        try {
            $this->writeEnvironmentValues($values);

            Artisan::call('config:clear');
            config([
                'services.perudevs.base_url' => $values['PERUDEVS_BASE_URL'],
                'services.perudevs.timeout' => (int) $values['PERUDEVS_TIMEOUT'],
            ]);

            if (array_key_exists('PERUDEVS_TOKEN', $values)) {
                config(['services.perudevs.token' => $values['PERUDEVS_TOKEN']]);
            }
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput($request->except('token'))->withErrors([
                'base_url' => 'No se pudo guardar la configuración en el archivo .env.',
            ]);
        }

        return back()->with('success', 'La configuración de la API de DNI se actualizó correctamente.');
    }

    public function test(Request $request, PeruDevsDniService $dniService)
    {
        $this->requireAnyPermission(['users.edit']);

        $validated = $request->validate([
            'test_dni' => ['required', 'digits:8'],
        ], [
            'test_dni.required' => 'Ingresa un DNI de 8 dígitos para probar la conexión.',
            'test_dni.digits' => 'El DNI debe tener exactamente 8 dígitos.',
        ]);

        $lookup = $dniService->lookup($validated['test_dni']);

        return back()->with('reniec_test', [
            'success' => (bool) ($lookup['success'] ?? false),
            'message' => $lookup['success'] ?? false
                ? 'Conexión correcta. Resultado: ' . ($lookup['nombre_completo'] ?? 'DNI encontrado.')
                : ($lookup['mensaje'] ?? 'La API no respondió correctamente.'),
        ]);
    }

    private function writeEnvironmentValues(array $values): void
    {
        $envPath = base_path('.env');

        if (! is_file($envPath)) {
            throw new \RuntimeException('El archivo .env no está disponible.');
        }

        $contents = file_get_contents($envPath);

        if ($contents === false) {
            throw new \RuntimeException('No se pudo leer el archivo .env.');
        }

        foreach ($values as $key => $value) {
            $line = $key . '=' . $this->environmentValue((string) $value);
            $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

            if (preg_match($pattern, $contents)) {
                $contents = (string) preg_replace_callback(
                    $pattern,
                    static fn () => $line,
                    $contents
                );
            } else {
                $contents = rtrim($contents) . PHP_EOL . $line . PHP_EOL;
            }
        }

        if (file_put_contents($envPath, $contents, LOCK_EX) === false) {
            throw new \RuntimeException('No se pudo actualizar el archivo .env.');
        }
    }

    private function environmentValue(string $value): string
    {
        // Un salto de línea añadiría otros ajustes al .env
        if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new \InvalidArgumentException('Valor no permitido para el archivo .env.');
        }

        if ($value === '' || preg_match('/[\s#"]/', $value) || str_contains($value, '\\')) {
            return '"' . Str::replace('"', '\\"', $value) . '"';
        }

        return $value;
    }
}

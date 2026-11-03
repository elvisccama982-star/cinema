<?php

namespace Tests\Unit;

use App\Services\PeruDevsDniService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PeruDevsDniServiceTest extends TestCase
{
    public function test_it_parses_a_successful_dni_lookup(): void
    {
        config([
            'services.perudevs.base_url' => 'https://api.perudevs.com/api/v1',
            'services.perudevs.token' => 'token-demo',
            'services.perudevs.timeout' => 10,
        ]);

        Http::fake([
            'https://api.perudevs.com/api/v1/dni/complete*' => Http::response([
                'estado' => true,
                'resultado' => [
                    'nombres' => 'JUAN',
                    'apellido_paterno' => 'PEREZ',
                    'apellido_materno' => 'QUISPE',
                    'fecha_nacimiento' => '1990-10-25',
                ],
            ], 200),
        ]);

        $result = app(PeruDevsDniService::class)->lookup('12345678');

        $this->assertTrue($result['success']);
        $this->assertSame('JUAN PEREZ QUISPE', $result['nombre_completo']);
        $this->assertSame('1990-10-25', $result['fecha_nacimiento']);
        $this->assertSame('12345678', $result['dni']);
    }

    public function test_it_reports_provider_errors_from_the_api(): void
    {
        config([
            'services.perudevs.base_url' => 'https://api.perudevs.com/api/v1',
            'services.perudevs.token' => 'token-demo',
            'services.perudevs.timeout' => 10,
        ]);

        Http::fake([
            'https://api.perudevs.com/api/v1/dni/complete*' => Http::response([
                'estado' => false,
                'mensaje' => 'No tiene suficientes fondos, ingrese a https://perudevs.com para obtener fondos',
            ], 200),
        ]);

        $result = app(PeruDevsDniService::class)->lookup('12345678');

        $this->assertFalse($result['success']);
        $this->assertSame('provider_error', $result['motivo']);
        $this->assertStringContainsString('fondos', $result['mensaje']);
    }
}

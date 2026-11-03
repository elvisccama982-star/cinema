<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class DisableCsrfForApi extends Middleware
{
    /**
     * Las rutas que quieres excluir de la protección CSRF
     *
     * @var array<int, string>
     */
    protected $except = [
        'peliculas-api',
        'peliculas-api/*',
        'productos-api',
        'productos-api/*',
        'salas-api',
        'salas-api/*',
        'alquileresapi',
        'alquileresapi/*',
        'ventas-api',
        'ventas-api/*',
        'ingresos-diarios-peliculas',
        'ingresos-diarios-productos',
    ];
}

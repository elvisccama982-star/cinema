<?php

use App\Http\Controllers\API\AlquilerApiController;
use App\Http\Controllers\API\IngresoApiController;
use App\Http\Controllers\API\MobileAuthController;
use App\Http\Controllers\API\PeliculaApiController;
use App\Http\Controllers\API\ProductoApiController;
use App\Http\Controllers\API\SalaApiController;
use App\Http\Controllers\API\VentaApiController;
use App\Http\Controllers\AlquilerController;
use App\Http\Controllers\PeliculaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API publica para app movil
|--------------------------------------------------------------------------
|
| El catalogo (peliculas, productos, salas) es de solo lectura y publico.
| Servicios, ventas e ingresos solo responden aqui si PUBLIC_SALES_API=true;
| lo normal es usar /api/mobile/*, que exige token y permisos.
|
*/

Route::middleware('throttle:120,1')->group(function () {
    Route::get('/peliculas-api', [PeliculaApiController::class, 'index']);
    Route::get('/peliculas-api/{pelicula}', [PeliculaApiController::class, 'show']);

    Route::get('/productos-api', [ProductoApiController::class, 'index']);
    Route::get('/productos-api/{producto}', [ProductoApiController::class, 'show']);

    Route::get('/salas-api', [SalaApiController::class, 'index']);
    Route::get('/salas-api/{sala}', [SalaApiController::class, 'show']);

    Route::middleware('public.sales.api')->group(function () {
        Route::get('/alquileresapi', [AlquilerApiController::class, 'index']);
        Route::get('/alquileresapi/{alquiler}', [AlquilerApiController::class, 'show']);

        Route::get('/ventas-api', [VentaApiController::class, 'index']);
        Route::get('/ventas-api/{venta}', [VentaApiController::class, 'show']);

        Route::get('/ingresos-diarios-peliculas', [IngresoApiController::class, 'peliculas']);
        Route::get('/ingresos-diarios-productos', [IngresoApiController::class, 'productos']);
    });
});

Route::prefix('mobile/auth')->middleware('throttle:10,1')->group(function () {
    Route::post('login', [MobileAuthController::class, 'login']);
});

Route::middleware('mobile.auth')->prefix('mobile')->name('api.mobile.')->group(function () {
    Route::get('me', [MobileAuthController::class, 'me'])->name('me');
    Route::get('tokens', [MobileAuthController::class, 'tokens'])->name('tokens.index');
    Route::post('logout', [MobileAuthController::class, 'logout'])->name('logout');
    Route::post('logout-all', [MobileAuthController::class, 'logoutAll'])->name('logout-all');
    Route::delete('tokens/{token}', [MobileAuthController::class, 'revokeToken'])->name('tokens.destroy');
    Route::put('password', [MobileAuthController::class, 'changePassword'])->name('password.update');

    Route::middleware('mobile.permission:movies.view')->group(function () {
        Route::get('peliculas', [PeliculaApiController::class, 'index'])->name('peliculas.index');
        Route::get('peliculas/{pelicula}', [PeliculaApiController::class, 'show'])->name('peliculas.show');
    });
    Route::post('peliculas', [PeliculaApiController::class, 'store'])->middleware('mobile.permission:movies.create')->name('peliculas.store');
    Route::match(['put', 'patch'], 'peliculas/{pelicula}', [PeliculaApiController::class, 'update'])->middleware('mobile.permission:movies.edit')->name('peliculas.update');
    Route::delete('peliculas/{pelicula}', [PeliculaApiController::class, 'destroy'])->middleware('mobile.permission:movies.delete')->name('peliculas.destroy');

    Route::middleware('mobile.permission:products.view')->group(function () {
        Route::get('productos', [ProductoApiController::class, 'index'])->name('productos.index');
        Route::get('productos/{producto}', [ProductoApiController::class, 'show'])->name('productos.show');
    });
    Route::post('productos', [ProductoApiController::class, 'store'])->middleware('mobile.permission:products.create')->name('productos.store');
    Route::match(['put', 'patch'], 'productos/{producto}', [ProductoApiController::class, 'update'])->middleware('mobile.permission:products.edit')->name('productos.update');
    Route::delete('productos/{producto}', [ProductoApiController::class, 'destroy'])->middleware('mobile.permission:products.delete')->name('productos.destroy');

    Route::middleware('mobile.permission:rooms.view')->group(function () {
        Route::get('salas', [SalaApiController::class, 'index'])->name('salas.index');
        Route::get('salas/{sala}', [SalaApiController::class, 'show'])->name('salas.show');
    });
    Route::post('salas', [SalaApiController::class, 'store'])->middleware('mobile.permission:rooms.create')->name('salas.store');
    Route::match(['put', 'patch'], 'salas/{sala}', [SalaApiController::class, 'update'])->middleware('mobile.permission:rooms.edit')->name('salas.update');
    Route::delete('salas/{sala}', [SalaApiController::class, 'destroy'])->middleware('mobile.permission:rooms.delete')->name('salas.destroy');

    Route::middleware('mobile.permission:services.view')->group(function () {
        Route::get('alquileres', [AlquilerApiController::class, 'index'])->name('alquileres.index');
        Route::get('alquileres/{alquiler}', [AlquilerApiController::class, 'show'])->name('alquileres.show');
    });
    Route::post('alquileres', [AlquilerApiController::class, 'store'])->middleware('mobile.permission:services.create')->name('alquileres.store');
    Route::match(['put', 'patch'], 'alquileres/{alquiler}', [AlquilerApiController::class, 'update'])->middleware('mobile.permission:services.edit')->name('alquileres.update');
    Route::delete('alquileres/{alquiler}', [AlquilerApiController::class, 'destroy'])->middleware('mobile.permission:services.delete')->name('alquileres.destroy');
    Route::post('alquileres/{alquiler}/cobrar', [AlquilerApiController::class, 'charge'])->middleware('mobile.permission:services.charge')->name('alquileres.charge');

    Route::middleware('mobile.permission:sales.view')->group(function () {
        Route::get('ventas', [VentaApiController::class, 'index'])->name('ventas.index');
        Route::get('ventas/{venta}', [VentaApiController::class, 'show'])->name('ventas.show');
    });
    Route::post('ventas', [VentaApiController::class, 'store'])->middleware('mobile.permission:sales.create')->name('ventas.store');
    Route::match(['put', 'patch'], 'ventas/{venta}', [VentaApiController::class, 'update'])->middleware('mobile.permission:sales.edit')->name('ventas.update');
    Route::delete('ventas/{venta}', [VentaApiController::class, 'destroy'])->middleware('mobile.permission:sales.delete')->name('ventas.destroy');
    Route::post('ventas/{venta}/cobrar', [VentaApiController::class, 'charge'])->middleware('mobile.permission:sales.charge')->name('ventas.charge');

    Route::get('ingresos-diarios-peliculas', [IngresoApiController::class, 'peliculas'])
        ->middleware('mobile.permission:reports.view,supervision.view')
        ->name('ingresos.peliculas');
    Route::get('ingresos-diarios-productos', [IngresoApiController::class, 'productos'])
        ->middleware('mobile.permission:reports.view,supervision.view')
        ->name('ingresos.productos');
});

/*
|--------------------------------------------------------------------------
| API estructurada / interna
|--------------------------------------------------------------------------
|
| Esta capa queda disponible para evolucion futura. Mantiene los endpoints
| versionados que ya venias ordenando para integraciones mas controladas.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('peliculas', [PeliculaController::class, 'apiPeliculas'])->name('peliculas.index');
    Route::get('peliculas/{pelicula}', [PeliculaController::class, 'apiShow'])->name('peliculas.show');

    Route::get('productos', [ProductoController::class, 'apiProductos'])->name('productos.index');
    Route::get('productos/{producto}', [ProductoController::class, 'apiShow'])->name('productos.show');

    Route::get('alquileres', [AlquilerController::class, 'apiIndex'])->name('alquileres.index');
    Route::get('alquileres/{alquiler}', [AlquilerController::class, 'apiShow'])->name('alquileres.show');

    Route::get('ventas', [VentaController::class, 'apiIndex'])->name('ventas.index');
    Route::get('ventas/{venta}', [VentaController::class, 'apiShow'])->name('ventas.show');
});

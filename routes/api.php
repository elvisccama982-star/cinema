<?php

use App\Http\Controllers\API\AlquilerApiController;
use App\Http\Controllers\API\CajaApiController;
use App\Http\Controllers\API\AccesosApiController;
use App\Http\Controllers\API\AdminSistemaApiController;
use App\Http\Controllers\API\AuditoriaApiController;
use App\Http\Controllers\API\UsuarioApiController;
use App\Http\Controllers\API\ReporteApiController;
use App\Http\Controllers\API\SupervisionApiController;
use App\Http\Controllers\API\CategoriaApiController;
use App\Http\Controllers\API\KardexApiController;
use App\Http\Controllers\API\ClienteApiController;
use App\Http\Controllers\API\PromocionApiController;
use App\Http\Controllers\DniController;
use App\Http\Controllers\PromotionCodeController;
use App\Http\Controllers\API\CobroApiController;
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

Route::middleware('throttle:120,1,api-publica')->group(function () {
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

Route::prefix('mobile/auth')->middleware('throttle:10,1,movil-login')->group(function () {
    Route::post('login', [MobileAuthController::class, 'login']);
});

Route::middleware('mobile.auth')->prefix('mobile')->name('api.mobile.')->group(function () {
    Route::get('me', [MobileAuthController::class, 'me'])->name('me');
    Route::get('tokens', [MobileAuthController::class, 'tokens'])->name('tokens.index');
    Route::post('logout', [MobileAuthController::class, 'logout'])->name('logout');
    Route::post('logout-all', [MobileAuthController::class, 'logoutAll'])->name('logout-all');
    Route::delete('tokens/{token}', [MobileAuthController::class, 'revokeToken'])->name('tokens.destroy');
    Route::put('password', [MobileAuthController::class, 'changePassword'])->name('password.update');

    // Póster, sinopsis y duración desde TMDb, igual que en la web
    Route::get('peliculas/tmdb/buscar', [PeliculaApiController::class, 'tmdbBuscar'])->middleware('mobile.permission:movies.create,movies.edit')->name('peliculas.tmdb.buscar');
    Route::get('peliculas/tmdb/detalle', [PeliculaApiController::class, 'tmdbDetalle'])->middleware('mobile.permission:movies.create,movies.edit')->name('peliculas.tmdb.detalle');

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
    Route::post('productos/{producto}/imagen', [ProductoApiController::class, 'subirImagen'])->middleware('mobile.permission:products.create,products.edit')->name('productos.imagen');
    Route::delete('productos/{producto}/imagen', [ProductoApiController::class, 'quitarImagen'])->middleware('mobile.permission:products.edit')->name('productos.imagen.quitar');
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
        Route::get('alquileres/{alquiler}', [AlquilerApiController::class, 'show'])->whereNumber('alquiler')->name('alquileres.show');
    });
    Route::post('alquileres', [AlquilerApiController::class, 'store'])->middleware('mobile.permission:services.create')->name('alquileres.store');
    Route::get('alquileres/preparar', [AlquilerApiController::class, 'preparar'])->middleware('mobile.permission:services.create')->name('alquileres.preparar');
    Route::post('alquileres/cliente', [AlquilerApiController::class, 'cliente'])->middleware('mobile.permission:services.create')->name('alquileres.cliente');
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

    // Caja: mismas reglas que la web (apertura con código admin para super-admin, cierre solo si cuadra)
    Route::middleware('mobile.permission:cash.view,cash.open,cash.close')->group(function () {
        Route::get('caja', [CajaApiController::class, 'estado'])->name('caja.estado');
        Route::get('caja/{caja}', [CajaApiController::class, 'mostrar'])->whereNumber('caja')->name('caja.show');
    });
    Route::post('caja/abrir', [CajaApiController::class, 'abrir'])->middleware('mobile.permission:cash.open')->name('caja.abrir');
    Route::post('caja/cerrar', [CajaApiController::class, 'cerrar'])->middleware('mobile.permission:cash.close')->name('caja.cerrar');
    Route::get('caja/reporte-diario', [CajaApiController::class, 'reporte'])->middleware('mobile.permission:cash.view,reports.view')->name('caja.reporte');
    Route::get('cobros', [CobroApiController::class, 'lista'])->middleware('mobile.permission:cash.view,reports.view')->name('cobros.index');

    // Yapes que la app lee de las notificaciones del celular de caja
    Route::post('yapes', [\App\Http\Controllers\API\YapeApiController::class, 'registrar'])->middleware(['mobile.permission:cash.view,services.charge,sales.charge', 'throttle:60,1'])->name('yapes.store');
    Route::get('yapes/esperar', [\App\Http\Controllers\API\YapeApiController::class, 'esperar'])->middleware('mobile.permission:services.charge,sales.charge')->name('yapes.esperar');
    Route::get('yapes', [\App\Http\Controllers\API\YapeApiController::class, 'lista'])->middleware('mobile.permission:cash.view')->name('yapes.index');

    // Categorías de películas y de productos (los permisos se revisan dentro según el tipo)
    Route::get('categorias/{tipo}', [CategoriaApiController::class, 'lista'])->whereIn('tipo', ['peliculas', 'productos'])->name('categorias.index');
    Route::post('categorias/{tipo}', [CategoriaApiController::class, 'guardar'])->whereIn('tipo', ['peliculas', 'productos'])->name('categorias.store');
    Route::match(['put', 'patch'], 'categorias/{tipo}/{id}', [CategoriaApiController::class, 'actualizar'])->whereIn('tipo', ['peliculas', 'productos'])->whereNumber('id')->name('categorias.update');
    Route::delete('categorias/{tipo}/{id}', [CategoriaApiController::class, 'eliminar'])->whereIn('tipo', ['peliculas', 'productos'])->whereNumber('id')->name('categorias.destroy');

    // Kardex e inventario
    Route::get('kardex', [KardexApiController::class, 'movimientos'])->middleware('mobile.permission:products.view')->name('kardex.index');
    Route::post('productos/{producto}/ajustar-stock', [KardexApiController::class, 'ajustar'])->whereNumber('producto')->middleware('mobile.permission:products.edit')->name('productos.ajustar');

    // Ingresos y supervisión
    Route::get('reportes/ingresos', [ReporteApiController::class, 'ingresos'])->middleware('mobile.permission:reports.view')->name('reportes.ingresos');
    Route::get('supervision/panel', [SupervisionApiController::class, 'panelMovil'])->middleware('mobile.permission:supervision.view')->name('supervision.panel');
    Route::get('supervision/alertas', [SupervisionApiController::class, 'alertasMovil'])->middleware('mobile.permission:supervision.view')->name('supervision.alertas');
    Route::get('supervision/responsables', [SupervisionApiController::class, 'responsablesMovil'])->middleware('mobile.permission:reports.view,supervision.view')->name('supervision.responsables');

    // Usuarios (cada acción repite además las comprobaciones de la web: código admin, protección de super-admin…)
    Route::get('usuarios', [UsuarioApiController::class, 'lista'])->middleware('mobile.permission:users.view')->name('usuarios.index');
    Route::get('usuarios/formulario', [UsuarioApiController::class, 'formulario'])->middleware('mobile.permission:users.create,users.edit')->name('usuarios.formulario');
    Route::get('usuarios/{user}', [UsuarioApiController::class, 'ficha'])->whereNumber('user')->middleware('mobile.permission:users.view')->name('usuarios.show');
    Route::post('usuarios', [UsuarioApiController::class, 'guardar'])->middleware('mobile.permission:users.create')->name('usuarios.store');
    Route::middleware('mobile.permission:users.edit')->group(function () {
        Route::put('usuarios/{id}', [UsuarioApiController::class, 'actualizar'])->whereNumber('id')->name('usuarios.update');
        Route::post('usuarios/{id}/estado', [UsuarioApiController::class, 'estado'])->whereNumber('id')->name('usuarios.estado');
        Route::post('usuarios/{user}/desbloquear', [UsuarioApiController::class, 'desbloquearCuenta'])->whereNumber('user')->name('usuarios.desbloquear');
        Route::post('usuarios/{user}/quitar-dos-pasos', [UsuarioApiController::class, 'quitarVerificacion'])->whereNumber('user')->name('usuarios.dos-pasos');
        Route::post('usuarios/{user}/clave-temporal', [UsuarioApiController::class, 'claveTemporal'])->whereNumber('user')->name('usuarios.clave');
        Route::post('usuarios/{user}/cerrar-sesiones', [UsuarioApiController::class, 'cerrarSesionesMoviles'])->whereNumber('user')->name('usuarios.sesiones');
    });
    Route::delete('usuarios/{user}', [UsuarioApiController::class, 'eliminar'])->whereNumber('user')->middleware('mobile.permission:users.delete')->name('usuarios.destroy');

    // Roles, sucursales, código admin, empresa y notificaciones
    Route::get('roles', [AdminSistemaApiController::class, 'roles'])->middleware('mobile.permission:roles.view')->name('roles.index');
    Route::post('roles', [AdminSistemaApiController::class, 'guardarRol'])->middleware('mobile.permission:roles.create')->name('roles.store');
    Route::put('roles/{role}', [AdminSistemaApiController::class, 'actualizarRol'])->whereNumber('role')->middleware('mobile.permission:roles.edit')->name('roles.update');
    Route::delete('roles/{role}', [AdminSistemaApiController::class, 'eliminarRol'])->whereNumber('role')->middleware('mobile.permission:roles.delete')->name('roles.destroy');
    Route::get('sucursales', [AdminSistemaApiController::class, 'sucursales'])->middleware('mobile.permission:users.view,users.edit')->name('sucursales.index');
    Route::middleware('mobile.permission:users.edit')->group(function () {
        Route::post('sucursales', [AdminSistemaApiController::class, 'guardarSucursal'])->name('sucursales.store');
        Route::put('sucursales/{sucursal}', [AdminSistemaApiController::class, 'actualizarSucursal'])->whereNumber('sucursal')->name('sucursales.update');
        Route::delete('sucursales/{sucursal}', [AdminSistemaApiController::class, 'eliminarSucursal'])->whereNumber('sucursal')->name('sucursales.destroy');
        Route::get('empresa', [AdminSistemaApiController::class, 'empresa'])->name('empresa.show');
        Route::put('empresa', [AdminSistemaApiController::class, 'actualizarEmpresa'])->name('empresa.update');
    });
    Route::get('codigo-admin', [AdminSistemaApiController::class, 'codigoAdmin'])->name('codigo-admin.show');
    Route::post('codigo-admin', [AdminSistemaApiController::class, 'cambiarCodigoAdmin'])->name('codigo-admin.update');
    Route::get('notificaciones', [AdminSistemaApiController::class, 'notificaciones'])->name('notificaciones.index');

    // Auditoría e historial de accesos
    Route::get('auditoria', [AuditoriaApiController::class, 'lista'])->middleware('mobile.permission:audit.view')->name('auditoria.index');
    Route::get('accesos', [AccesosApiController::class, 'lista'])->middleware('mobile.permission:users.view,audit.view')->name('accesos.index');

    // Clientes: mismos permisos que la web
    Route::middleware('mobile.permission:clients.view,services.view,sales.view,reports.view,supervision.view')->group(function () {
        Route::get('clientes', [ClienteApiController::class, 'lista'])->name('clientes.index');
        Route::get('clientes/{cliente}', [ClienteApiController::class, 'ficha'])->whereNumber('cliente')->name('clientes.show');
    });
    Route::get('clientes/reporte', [ClienteApiController::class, 'reporte'])->middleware('mobile.permission:clients.report,reports.view,supervision.view')->name('clientes.reporte');
    Route::middleware('mobile.permission:clients.create,clients.edit,services.create,sales.create')->group(function () {
        Route::post('clientes', [ClienteApiController::class, 'guardar'])->name('clientes.store');
        Route::match(['put', 'patch'], 'clientes/{cliente}', [ClienteApiController::class, 'actualizar'])->whereNumber('cliente')->name('clientes.update');
    });
    Route::middleware('mobile.permission:clients.delete,users.edit')->group(function () {
        Route::delete('clientes/{cliente}', [ClienteApiController::class, 'eliminar'])->whereNumber('cliente')->name('clientes.destroy');
        Route::post('clientes/{cliente}/fusionar', [ClienteApiController::class, 'fusionar'])->whereNumber('cliente')->name('clientes.merge');
    });
    // Consulta de DNI (base local y luego RENIEC), la misma del registro de servicios
    Route::post('dni', [DniController::class, 'search'])->middleware('mobile.permission:services.create')->name('dni.search');

    // Promociones y cupones
    Route::middleware('mobile.permission:promotions.view,promotions.apply')->group(function () {
        Route::get('promociones', [PromocionApiController::class, 'lista'])->name('promociones.index');
        Route::get('promociones/{promotion}', [PromocionApiController::class, 'mostrar'])->whereNumber('promotion')->name('promociones.show');
    });
    Route::post('promociones', [PromocionApiController::class, 'guardar'])->middleware('mobile.permission:promotions.create')->name('promociones.store');
    Route::match(['put', 'patch'], 'promociones/{promotion}', [PromocionApiController::class, 'actualizar'])->whereNumber('promotion')->middleware('mobile.permission:promotions.edit')->name('promociones.update');
    Route::delete('promociones/{promotion}', [PromocionApiController::class, 'eliminar'])->whereNumber('promotion')->middleware('mobile.permission:promotions.delete')->name('promociones.destroy');
    Route::get('promociones/validar', [PromotionCodeController::class, 'validateCode'])->middleware('mobile.permission:promotions.apply,promotions.view,services.create,sales.create')->name('promociones.validar');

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

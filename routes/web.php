<?php

use App\Http\Controllers\AccessLogController;
use App\Http\Controllers\AdminCodeController;
use App\Http\Controllers\AlquilerController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CategoriaProductoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ClientePortalController;
use App\Http\Controllers\DosPasosController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardPersonalController;
use App\Http\Controllers\DniController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\PeliculaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionCodeController;
use App\Http\Controllers\ReniecSettingsController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalaController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\SupervisionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\VentaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Rutas públicas
|--------------------------------------------------------------------------
|
| Solo lo que debe verse sin iniciar sesión: archivos públicos, portal del
| cliente y pantallas de estrenos. La API para la app móvil vive en api.php.
|
*/

Route::get('/media/{path}', function (string $path) {
    $path = ltrim(str_replace('\\', '/', $path), '/');

    // Solo imágenes: un documento guardado aquí por error no debe quedar a la vista
    abort_if($path === '' || str_contains($path, '..') || ! preg_match('/\.(jpe?g|png|gif|webp)$/i', $path) || ! Storage::disk('public')->exists($path), 404);

    // Como archivo (y no en partes): permite retomar una descarga cortada pidiendo solo lo que falta (Range)
    return response()->file(Storage::disk('public')->path($path), [
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*')->name('media.file');

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/portal-cliente', [ClientePortalController::class, 'index'])
    ->middleware('throttle:20,1,portal-ver')
    ->name('portal.cliente');
Route::post('/portal-cliente', [ClientePortalController::class, 'consultar'])
    ->middleware('throttle:10,1,portal-consultar')
    ->name('portal.cliente.consultar');

Route::get('/estrenos', [PeliculaController::class, 'estrenos'])->name('peliculas.estrenos');
Route::get('/estrenos-tv', [PeliculaController::class, 'estrenosTv'])->name('peliculas.estrenos-tv');

/*
|--------------------------------------------------------------------------
| Panel administrativo (requiere sesión)
|--------------------------------------------------------------------------
|
| Los permisos finos se validan dentro de cada controlador.
| Las rutas específicas van antes de los resource para que no las capture
| el parámetro comodín (por ejemplo productos/{producto}).
|
*/

Route::middleware('auth')->group(function () {
    // Inicio y paneles
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/cobros', [DashboardController::class, 'getCobros']);
    Route::get('/dashboard/ingresos-diarios', [DashboardController::class, 'ingresosDiarios'])->name('dashboard.ingresos-diarios');
    Route::get('/dashboard-personal', [DashboardPersonalController::class, 'index'])->name('dashboard.personal');
    Route::get('/busqueda-global', [GlobalSearchController::class, 'index'])->name('global-search.index');
    Route::get('/notificaciones', fn () => view('layouts.partials.hp-notificaciones'))->name('notificaciones.panel');
    Route::get('/session/status', function (Request $request) {
        return response()->json([
            'success' => true,
            'active' => (bool) $request->user()?->activo,
            'user_id' => $request->user()?->id,
        ]);
    })->name('session.status');

    // Perfil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/dos-pasos', [DosPasosController::class, 'iniciar'])->name('dos-pasos.iniciar');
    Route::post('/profile/dos-pasos/confirmar', [DosPasosController::class, 'confirmar'])->middleware('throttle:10,1,activar-dos-pasos')->name('dos-pasos.confirmar');
    Route::post('/profile/dos-pasos/cancelar', [DosPasosController::class, 'cancelar'])->name('dos-pasos.cancelar');
    Route::post('/profile/dos-pasos/codigos', [DosPasosController::class, 'nuevosCodigos'])->name('dos-pasos.codigos');
    Route::delete('/profile/dos-pasos', [DosPasosController::class, 'desactivar'])->name('dos-pasos.desactivar');

    // Películas, categorías y salas
    Route::get('/peliculas/search', [PeliculaController::class, 'search'])->name('peliculas.search');
    Route::get('/peliculas/poster-suggestions', [PeliculaController::class, 'posterSuggestions'])->name('peliculas.poster-suggestions');
    Route::get('/peliculas/poster-details', [PeliculaController::class, 'posterDetails'])->name('peliculas.poster-details');
    Route::get('/peliculas/exportar-pdf', [PeliculaController::class, 'exportToPDF'])->name('peliculas.export-pdf');
    Route::get('/peliculas/export-excel', [PeliculaController::class, 'exportExcel'])->name('peliculas.export-excel');
    Route::get('/peliculas/total', [PeliculaController::class, 'totalPeliculas']);
    Route::post('/peliculas/import', [PeliculaController::class, 'import'])->name('peliculas.import');
    Route::post('/peliculas/{id}/eliminar', [PeliculaController::class, 'eliminarConCodigo'])->name('peliculas.eliminar');
    Route::resource('peliculas', PeliculaController::class);

    Route::get('/categorias/json', [CategoriaController::class, 'obtenerCategorias'])->name('categorias.json');
    Route::resource('categorias', CategoriaController::class);

    Route::get('/salas/exportar-pdf', [SalaController::class, 'exportToPDF'])->name('salas.export-pdf');
    Route::post('/salas/{id}/eliminar', [SalaController::class, 'eliminarConCodigo'])->name('salas.eliminar');
    Route::resource('salas', SalaController::class);

    // Productos e inventario
    Route::resource('categoria_productos', CategoriaProductoController::class)->except('show');

    Route::get('/productos/export-excel', [ProductoController::class, 'exportExcel'])->name('productos.export-excel');
    Route::get('/productos/visualizar-pdf', [ProductoController::class, 'verPDF'])->name('productos.ver-pdf');
    Route::get('/productos/lista', [ProductoController::class, 'listarProductos'])->name('productos.lista');
    Route::get('/productos/open-food-facts/lookup', [ProductoController::class, 'lookupOpenFoodFacts'])->name('productos.open-food-facts.lookup');
    Route::get('/productos/open-food-facts/search', [ProductoController::class, 'searchOpenFoodFactsByName'])->name('productos.open-food-facts.search');
    Route::post('/productos/{producto}/ajustar-stock', [ProductoController::class, 'ajustarStock'])->name('productos.stock.adjust');
    Route::resource('productos', ProductoController::class);
    Route::get('/productos-listado', [ProductoController::class, 'listarProductos'])->name('productos.listar');
    Route::get('/total-productos', [ProductoController::class, 'totalProductos']);
    Route::get('/api/productos/stock-bajo', [ProductoController::class, 'obtenerProductosStockBajo']);

    Route::get('/inventario/kardex', [ProductoController::class, 'kardex'])->name('inventario.kardex');
    Route::get('/inventario/kardex/excel', [ProductoController::class, 'exportarKardexExcel'])->name('inventario.kardex.excel');
    Route::get('/inventario/kardex/pdf', [ProductoController::class, 'exportarKardexPdf'])->name('inventario.kardex.pdf');

    // Servicios (alquileres) y cobros
    Route::get('/alquileres/ticket/{id}', [AlquilerController::class, 'generarPDF'])->name('ticket.pdf');
    Route::get('/alquileres/{id}/productos-subtotal', [AlquilerController::class, 'productosSubtotal'])->name('alquileres.productos-subtotal');
    Route::post('/alquileres/cobrar/{id}', [AlquilerController::class, 'cobrar'])->name('alquileres.cobrar');
    Route::post('/alquileres/{id}/eliminar', [AlquilerController::class, 'eliminarConCodigo'])->name('alquileres.eliminar');
    Route::post('/alquileres/{id}/finalizar-cumple', [AlquilerController::class, 'finalizarCumple'])->name('alquileres.finalizar-cumple');
    Route::post('/alquileres/{id}/liberar', [AlquilerController::class, 'liberar'])->name('alquileres.liberar');
    Route::resource('alquileres', AlquilerController::class);
    Route::get('/alquiler/export-excel', [AlquilerController::class, 'exportExcel'])->name('alquiler.export-excel');
    Route::post('/cobrar/{id}', [AlquilerController::class, 'cobrar']);

    Route::get('/cobros', [CobroController::class, 'index'])->name('cobros.index');
    Route::post('/cobros', [CobroController::class, 'store'])->name('cobros.store');
    Route::get('/cobros/exportar-pdf', [CobroController::class, 'exportToPDF'])->name('cobros.export-pdf');
    Route::get('/cobros/excel', [CobroController::class, 'exportExcel'])->name('cobros.excel');

    // Ventas
    Route::get('/ventas', [VentaController::class, 'indexDetalle'])->name('ventas.index');
    Route::post('/ventas', [VentaController::class, 'store'])->name('ventas.store');
    Route::post('/ventas/store', [VentaController::class, 'store']);
    Route::get('/ventas/crear', [VentaController::class, 'crear'])->name('ventas.crear');
    Route::get('/ventas/detalles', [VentaController::class, 'indexDetalle'])->name('ventas.detalles');
    Route::get('/ventas/excel', [VentaController::class, 'exportExcel'])->name('ventas.excel');
    Route::post('/ventas/export-excel', [ReporteController::class, 'exportVentasExcel'])->name('ventas.export-excel');
    Route::get('/ventas/{venta}', [VentaController::class, 'show'])->name('ventas.show');
    Route::get('/ventas/{id}/ticket-pdf', [VentaController::class, 'ticketPdf'])->name('ventas.ticket-pdf');
    Route::post('/ventas/{venta}/cobrar', [VentaController::class, 'cobrar'])->name('ventas.cobrar');
    Route::post('/ventas/{id}/eliminar', [VentaController::class, 'eliminarConCodigo'])->name('ventas.eliminar');
    Route::delete('/ventas/{id}', [VentaController::class, 'destroy'])->name('ventas.destroy');

    // Clientes y DNI
    Route::get('/clientes/buscar', [ClienteController::class, 'search'])->name('clientes.search');
    Route::get('/clientes/reportes', [ClienteController::class, 'report'])->name('clientes.report');
    Route::post('/clientes/{cliente}/fusionar', [ClienteController::class, 'merge'])->name('clientes.merge');
    Route::resource('clientes', ClienteController::class);

    Route::get('/dni', [DniController::class, 'index']);
    Route::post('/dni/search', [DniController::class, 'search'])->name('dni.search');

    // Caja
    Route::get('/caja/apertura', [CajaController::class, 'apertura'])->name('caja.apertura');
    Route::post('/caja/apertura', [CajaController::class, 'guardarApertura'])->name('caja.apertura.store');
    Route::get('/caja/cierre', [CajaController::class, 'cierre'])->name('caja.cierre');
    Route::post('/caja/cierre', [CajaController::class, 'guardarCierre'])->name('caja.cierre.store');
    Route::get('/caja/ticket/{caja}', [CajaController::class, 'ticket'])->name('caja.ticket');
    Route::get('/caja/ticket/{caja}/pdf', [CajaController::class, 'ticketPdf'])->name('caja.ticket.pdf');
    Route::get('/caja/reporte-diario', [CajaController::class, 'reporteDiario'])->name('caja.reporte-diario');
    Route::get('/yapes', [\App\Http\Controllers\YapeController::class, 'index'])->name('yapes.index');
    Route::get('/yapes/exportar', [\App\Http\Controllers\YapeController::class, 'exportar'])->name('yapes.exportar');
    Route::get('/yapes/esperar', [\App\Http\Controllers\YapeController::class, 'esperar'])->name('yapes.esperar');
    Route::get('/yapes/nuevos', [\App\Http\Controllers\YapeController::class, 'nuevos'])->name('yapes.nuevos');
    Route::post('/yapes/revisar', [\App\Http\Controllers\YapeController::class, 'revisar'])->name('yapes.revisar');
    Route::get('/caja/reporte-diario/excel', [CajaController::class, 'exportarReporteDiarioExcel'])->name('caja.reporte-diario.excel');
    Route::get('/caja/reporte-diario/pdf', [CajaController::class, 'exportarReporteDiarioPdf'])->name('caja.reporte-diario.pdf');
    Route::get('/caja/reporte-diario/vista-correo', [CajaController::class, 'vistaCorreoReporteDiario'])->name('caja.reporte-diario.vista-correo');
    Route::post('/caja/reporte-diario/enviar', [CajaController::class, 'enviarReporteDiario'])->name('caja.reporte-diario.email');

    // Usuarios, roles y permisos
    Route::get('/usuarios', [UserController::class, 'index'])->name('usuarios.index');
    Route::post('/usuarios', [UserController::class, 'store'])->name('usuarios.store');
    Route::get('/usuarios/create', [UserController::class, 'create']);
    Route::get('/usuarios/crear', [UserController::class, 'create'])->name('usuarios.create');
    Route::get('/usuarios/lookup-dni', [UserController::class, 'lookupDni'])->name('usuarios.dni.lookup');
    Route::get('/usuarios/permisos', [UserPermissionController::class, 'index'])->name('usuarios.permissions.index');
    Route::get('/usuarios/{id}/edit', [UserController::class, 'edit'])->name('usuarios.edit');
    Route::get('/usuarios/{id}/es-super-admin', [UserController::class, 'esSuperAdmin']);
    Route::put('/usuarios/{id}', [UserController::class, 'update'])->name('usuarios.update');
    Route::post('/usuarios/{id}/estado', [UserController::class, 'cambiarEstado']);
    Route::put('/usuarios/{user}/permisos', [UserPermissionController::class, 'update'])->name('usuarios.permissions.update');
    Route::post('/usuarios/{user}/desbloquear', [UserController::class, 'desbloquear'])->name('usuarios.unlock');
    Route::post('/usuarios/{user}/quitar-dos-pasos', [UserController::class, 'quitarDosPasos'])->name('usuarios.quitar-dos-pasos');
    Route::post('/usuarios/{user}/resetear-clave', [UserController::class, 'resetPassword'])->name('usuarios.reset-password');
    Route::post('/usuarios/{user}/enviar-credencial', [UserController::class, 'sendCredentialsEmail'])->name('usuarios.send-credentials');
    Route::post('/usuarios/{user}/enviar-credencial-whatsapp', [UserController::class, 'sendCredentialsWhatsApp'])->name('usuarios.send-credentials-whatsapp');
    Route::post('/usuarios/{user}/revocar-acceso-movil', [UserController::class, 'revokeMobileTokens'])->name('usuarios.mobile-tokens.revoke');
    // El parámetro DEBE llamarse {user} porque el controlador recibe (User $user)
    Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])->name('usuarios.destroy');

    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::put('/roles/{role}/personal-users', [RoleController::class, 'updatePersonalUserRoles'])->name('roles.personal-users.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::get('/admin-codes', [AdminCodeController::class, 'index'])->name('admin-codes.index');
    Route::post('/admin-codes', [AdminCodeController::class, 'store'])->name('admin-codes.store');

    // Configuración
    Route::get('/configuracion/empresa', [CompanySettingController::class, 'edit'])->name('company-settings.edit');
    Route::put('/configuracion/empresa', [CompanySettingController::class, 'update'])->name('company-settings.update');
    Route::get('/configuracion/reniec', [ReniecSettingsController::class, 'edit'])->name('reniec-settings.edit');
    Route::put('/configuracion/reniec', [ReniecSettingsController::class, 'update'])->name('reniec-settings.update');
    Route::post('/configuracion/reniec/probar', [ReniecSettingsController::class, 'test'])->name('reniec-settings.test');
    Route::resource('sucursales', SucursalController::class)->except('show');

    // Seguridad y respaldos
    Route::get('/auditoria', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/auditoria/excel', [AuditLogController::class, 'exportExcel'])->name('audit-logs.excel');
    Route::get('/seguridad/accesos', [AccessLogController::class, 'index'])->name('access-logs.index');
    Route::get('/seguridad/accesos/excel', [AccessLogController::class, 'exportExcel'])->name('access-logs.excel');
    Route::get('/seguridad/accesos/pdf', [AccessLogController::class, 'exportPdf'])->name('access-logs.pdf');
    Route::post('/seguridad/accesos/enviar', [AccessLogController::class, 'sendEmail'])->name('access-logs.email');
    Route::get('/respaldos', [BackupController::class, 'index'])->name('backups.index');
    Route::post('/respaldos', [BackupController::class, 'store'])->name('backups.store');
    Route::get('/respaldos/{file}', [BackupController::class, 'download'])->name('backups.download');

    // Promociones
    Route::get('/promociones/validar', [PromotionCodeController::class, 'validateCode'])->name('promotions.validate');
    Route::resource('promociones', PromotionCodeController::class)
        ->parameters(['promociones' => 'promotion'])
        ->names('promotions')
        ->except('show');

    // Reportes y supervisión
    Route::get('/reporte', [ReporteController::class, 'index'])->name('reporte.index');
    Route::get('/reporte/excel', [ReporteController::class, 'exportExcel'])->name('reporte.excel');
    Route::post('/exportar-alquileres-excel', [ReporteController::class, 'exportAlquileresExcel'])->name('exportar-alquileres-excel');
    Route::get('/reportes/pagos', [ReporteController::class, 'pagosPorMetodo'])->name('reportes.pagos');
    Route::get('/reportes/responsables', [SupervisionController::class, 'responsables'])->name('reportes.responsables');
    Route::get('/reportes/responsables/excel', [SupervisionController::class, 'exportResponsablesExcel'])->name('reportes.responsables.excel');
    Route::get('/reportes/responsables/pdf', [SupervisionController::class, 'exportResponsablesPdf'])->name('reportes.responsables.pdf');
    Route::get('/supervision/panel', [SupervisionController::class, 'panel'])->name('supervision.panel');
    Route::get('/supervision/alertas', [SupervisionController::class, 'alertas'])->name('supervision.alertas');
    Route::post('/supervision/alertas/enviar', [SupervisionController::class, 'enviarResumenAlertas'])->name('supervision.alertas.email');
});

// Login, registro y recuperación de contraseña
require __DIR__.'/auth.php';

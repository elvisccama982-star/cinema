# Salida a producción

## Antes de subir

- [ ] Hacer un respaldo de la base de datos.
- [ ] Cambiar el **código admin**: estuvo visible en la auditoría.
- [ ] Decidir el modo de la app móvil. `/api/alquileresapi`, `/api/ventas-api` y `/api/ingresos-*` ahora responden 401 sin token. Las apps deben usar `/api/mobile/*`. Solo si hace falta temporalmente: `PUBLIC_SALES_API=true`.
- [ ] Si se suben los archivos a mano, no incluir `.env`, `public/hot`, `node_modules` ni `storage/logs/*`.

## En el servidor

Requisitos: Laravel 12, PHP 8.2 o superior, MySQL y HTTPS activo.

1. Copiar `.env.production.example` como `.env` y completarlo. El `APP_KEY` debe ser el **mismo** de la instalación actual si se conservan los datos.
2. Instalar y preparar:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

3. Dar permisos de escritura al servidor web sobre `storage/` y `bootstrap/cache/`.
4. Apuntar el dominio a la carpeta `public/`, nunca a la raíz del proyecto.
5. Si hay Cloudflare o un balanceador delante, configurar los proxies de confianza en `bootstrap/app.php` para que HTTPS y las IP de auditoría sean correctas.

## Después de subir

- [ ] Comprobar que `https://tu-dominio.com/.env` **no** se puede descargar.
- [ ] Iniciar sesión con cada rol y abrir Dashboard, Servicios, Ventas, Caja y Auditoría.
- [ ] Hacer un cobro de prueba de punta a punta y su eliminación con el código admin.
- [ ] Enviar un correo de prueba (reporte diario de caja).
- [ ] Forzar un error y confirmar que se ve la página "Algo salió mal", sin detalles técnicos.
- [ ] Programar respaldos automáticos de la base de datos y de `storage/app/public`.

## Cada actualización

```bash
php artisan down
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

Las pruebas se ejecutan con `php artisan test`; usan una base SQLite en memoria y no tocan los datos reales.

## Pendientes conocidos

- **Laravel 12** recibe parches de seguridad hasta aproximadamente febrero de 2027 (revisar la política oficial). Planificar el paso a Laravel 13, que exige PHP 8.3 o superior. Hoy `composer audit` no reporta vulnerabilidades.
- **Composer en el equipo de desarrollo** tiene TLS desactivado (`disable-tls` y Packagist por HTTP en la configuración global). Conviene quitarlo para no descargar paquetes sin cifrar. En el servidor, usar la configuración por defecto.
- **Recuperar clave** (`/forgot-password`): la página funciona, pero el login no tiene un enlace hacia ella. Requiere el correo SMTP configurado.
- **Portal de cliente** (`/portal-cliente`): sin login, un DNI válido muestra el nombre y las promociones de esa persona. Tiene un límite de 20 consultas por minuto; evaluar pedir un segundo dato.
- **Vistas antiguas sin uso** (`*-old.blade.php`, `resources/views/reservas-clientes`): se pueden borrar cuando el proyecto esté bajo control de versiones.

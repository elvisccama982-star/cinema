<div align="center">

<img src="public/imagenes/icon.png" width="96" alt="Logo de CineEstación">

# CineEstación

**Sistema de gestión para cines privados: salas, servicios, punto de venta, caja y pagos con Yape en un solo lugar.**

![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white)
![API](https://img.shields.io/badge/API-REST-138CA5)

[Funciones](#funciones) · [Capturas](#capturas) · [Instalación](#instalación) · [Configuración](#configuración) · [API móvil](#api-móvil) · [Producción](#producción)

</div>

![Panel principal](docs/capturas/panel.png)

## Descripción

CineEstación cubre la operación diaria de un cine de salas privadas: registrar el servicio de cada cliente, vender productos, cobrar, cuadrar la caja y revisar los resultados. Funciona en el navegador, en computadora o celular, y ofrece una API para su aplicación Android.

## Funciones

| Módulo | Qué permite |
| --- | --- |
| **Servicios** | Asignar sala, película y horario; agregar productos; cobrar y emitir tickets |
| **Punto de venta** | Venta directa o cargada a un servicio, con código de barras y cupones |
| **Caja** | Apertura, cierre con arqueo, cobros y reporte diario |
| **Yape** | Recibir los pagos del celular de caja y enlazarlos con su cobro |
| **Catálogo e inventario** | Películas, salas y productos, con stock, vencimientos y kardex |
| **Clientes y promociones** | Registro por DNI, cumpleaños, códigos de descuento y portal del cliente |
| **Reportes** | Ingresos por periodo, método de pago y responsable; exportación a Excel |
| **Supervisión** | Panel de control y alertas operativas |
| **Administración** | Usuarios, roles, sucursales, datos de la empresa y respaldos |

### Cobro automático con Yape

1. El cajero elige Yape y la pantalla queda esperando el pago.
2. La aplicación Android lee la notificación de Yape en el celular de caja y la envía al sistema.
3. Si el monto coincide, el cobro se registra solo y queda enlazado a ese pago.

Cada Yape se usa una sola vez. Si el aviso no llega, el cajero puede cobrar sin validar y revisar el pago después.

> Esta función lee las notificaciones del celular. No es una integración oficial de Yape ni del BCP.

### Seguridad

- Permisos por rol y por usuario en cada módulo.
- Verificación en dos pasos con Google Authenticator.
- Bloqueo tras intentos de ingreso fallidos e historial de accesos.
- Auditoría de las operaciones importantes.
- Claves iniciales aleatorias, con cambio obligatorio en el primer ingreso.

## Capturas

Los datos que aparecen son ficticios.

| Servicios | Punto de venta |
| --- | --- |
| ![Servicios](docs/capturas/servicios.png) | ![Punto de venta](docs/capturas/punto-de-venta.png) |
| **Yapes recibidos** | **Reporte de ingresos** |
| ![Yapes recibidos](docs/capturas/yapes.png) | ![Reporte de ingresos](docs/capturas/reportes.png) |

## Tecnologías

- **Servidor:** PHP 8.2+, Laravel 12 y MySQL o MariaDB
- **Interfaz:** Blade, Bootstrap, jQuery, Tailwind CSS y Vite
- **Permisos:** Spatie Laravel Permission
- **Documentos:** DomPDF para PDF y PhpSpreadsheet para Excel

## Instalación

### Requisitos

- PHP 8.2 o superior con las extensiones `pdo_mysql`, `mbstring`, `gd`, `zip` y `fileinfo`
- Composer 2
- MySQL o MariaDB
- Node.js 20 o superior

### Pasos

**1. Descarga el proyecto e instala las dependencias**

```bash
git clone https://github.com/elvisccama982-star/cinema.git
cd cinema
composer install
npm install
```

**2. Crea el archivo de configuración**

```bash
cp .env.example .env
php artisan key:generate
```

**3. Crea una base de datos vacía y completa estos valores en `.env`**

```dotenv
APP_NAME="CineEstación"
APP_TIMEZONE=America/Lima
APP_LOCALE=es
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cineestacion
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_clave
```

**4. Prepara la base de datos y los archivos**

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
```

> [!IMPORTANT]
> Este paso crea los usuarios `admin` y `personal`, y muestra en la consola la clave temporal de cada uno **una sola vez**. Anótalas: el sistema pedirá cambiarlas en el primer ingreso.

**5. Inicia el sistema**

```bash
php artisan serve
```

Abre <http://localhost:8000> e ingresa con el usuario `admin`.

## Configuración

Las integraciones son opcionales y se activan en `.env`:

| Servicio | Variables | Uso |
| --- | --- | --- |
| Correo SMTP | `MAIL_*` | Reportes, credenciales y recuperación de clave |
| TMDB | `TMDB_API_KEY` o `TMDB_READ_ACCESS_TOKEN` | Datos e imágenes de películas |
| PeruDevs | `PERUDEVS_TOKEN` | Consulta de DNI |
| WhatsApp Cloud API | `WHATSAPP_*` | Envío de mensajes |
| Open Food Facts | `OPEN_FOOD_FACTS_*` | Datos de productos por código de barras |

> [!WARNING]
> El archivo `.env` contiene claves privadas. No lo subas al repositorio.

## API móvil

La aplicación Android usa los endpoints de `/api/mobile`, protegidos con token y con los mismos permisos que la web.

- [API para móvil](docs/api-publica-movil.md)
- [API v1](docs/api-v1.md)

## Comandos útiles

| Comando | Descripción |
| --- | --- |
| `php artisan test` | Ejecuta las pruebas en una base temporal, sin tocar tus datos |
| `php artisan respaldo:crear` | Crea un respaldo de la base de datos (requiere `mysqldump`) |
| `php artisan usuario:quitar-dos-pasos {usuario}` | Quita la verificación en dos pasos de una cuenta |

El respaldo también está programado todos los días a las 23:30. Para que funcione, el servidor debe ejecutar `php artisan schedule:run` cada minuto.

## Producción

Usa `.env.production.example` como base y apunta el dominio a la carpeta `public/`, nunca a la raíz del proyecto. La lista completa de pasos está en la [guía de salida a producción](docs/produccion.md).

## Estructura

```text
app/Http/Controllers      Controladores de la web
app/Http/Controllers/API  Controladores de la API
app/Models                Modelos de datos
app/Support               Lógica compartida: caja, Yape, Excel, permisos
database/migrations       Estructura de la base de datos
docs                      Documentación técnica
resources/views           Pantallas
routes                    Rutas de la web y de la API
tests                     Pruebas automatizadas
```

## Licencia

Este repositorio no incluye una licencia de uso abierto. Para usar, copiar o distribuir el código, solicita autorización al titular del proyecto.

Yape, WhatsApp, TMDB y las demás marcas mencionadas pertenecen a sus respectivos dueños.

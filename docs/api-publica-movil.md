# API para movil

Base URL local:

`http://127.0.0.1:8000/api`

> **Producción:** los endpoints de servicios (`/alquileresapi`), ventas (`/ventas-api`) e ingresos solo responden sin token si `PUBLIC_SALES_API=true`. Por defecto devuelven 401: usa `/api/mobile/*` con token. Todos los endpoints públicos son de solo lectura (GET).

## Endpoints libres

### Peliculas

- `GET /peliculas-api`
- `GET /peliculas-api/{id}`
- `POST /peliculas-api`
- `PUT /peliculas-api/{id}`
- `PATCH /peliculas-api/{id}`
- `DELETE /peliculas-api/{id}`

### Productos

- `GET /productos-api`
- `GET /productos-api/{id}`
- `POST /productos-api`
- `PUT /productos-api/{id}`
- `PATCH /productos-api/{id}`
- `DELETE /productos-api/{id}`

### Salas

- `GET /salas-api`
- `GET /salas-api/{id}`
- `POST /salas-api`
- `PUT /salas-api/{id}`
- `PATCH /salas-api/{id}`
- `DELETE /salas-api/{id}`

### Alquileres

- `GET /alquileresapi`
- `GET /alquileresapi/{id}`
- `POST /alquileresapi`
- `PUT /alquileresapi/{id}`
- `PATCH /alquileresapi/{id}`
- `DELETE /alquileresapi/{id}`

### Ventas

- `GET /ventas-api`
- `GET /ventas-api/{id}`
- `POST /ventas-api`
- `PUT /ventas-api/{id}`
- `PATCH /ventas-api/{id}`
- `DELETE /ventas-api/{id}`

### Ingresos

- `GET /ingresos-diarios-peliculas`
- `GET /ingresos-diarios-productos`

## Filtros utiles

### Peliculas

- `search`
- `estado`
- `categoria_id`
- `per_page`

### Productos

- `search`
- `estado`
- `categoria_id`
- `per_page`

### Salas

- `search`
- `estado`
- `tipo`
- `per_page`

### Alquileres

- `cliente`
- `estado`
- `pelicula_id`
- `sala_id`
- `per_page`

### Ventas

- `estado`
- `alquiler_id`
- `per_page`

### Ingresos

Por fecha puntual:

- `fecha=2026-04-26`

Por rango:

- `desde=2026-04-01`
- `hasta=2026-04-26`

## Importante

- Estas rutas quedaron publicas por ahora.
- No usan autenticacion ni permisos del panel administrativo.
- Son recomendables para lectura en la app movil mientras definimos login por token.

## Autenticacion movil recomendada

Para la app Android ya existe una capa segura por token. Esta es la recomendada para login real y para consumo protegido.

### Login

- `POST /mobile/auth/login`

Body JSON:

```json
{
  "email": "usuario@correo.com",
  "password": "TuClave123",
  "device_name": "Samsung A15",
  "device_id": "android-unique-id",
  "platform": "android"
}
```

Respuesta:

- `token`
- `token_type`
- `expires_at`
- `user`
  - `primary_role`
  - `roles`
  - `permissions`
  - `modules`
  - `force_password_change`

### Sesion actual

- `GET /mobile/me`

Header:

`Authorization: Bearer TU_TOKEN`

### Cerrar sesion

- `POST /mobile/logout`

### Cerrar todas las sesiones del usuario

- `POST /mobile/logout-all`

### Ver sesiones moviles activas

- `GET /mobile/tokens`

### Revocar una sesion especifica

- `DELETE /mobile/tokens/{id}`

### Cambiar clave desde la app

- `PUT /mobile/password`

Body JSON:

```json
{
  "current_password": "ClaveActual123",
  "password": "NuevaClave123",
  "password_confirmation": "NuevaClave123"
}
```

## Endpoints protegidos para la app

Con el mismo token Bearer ya puedes usar estas rutas seguras:

- `GET/POST/PUT/PATCH/DELETE /mobile/peliculas`
- `GET/POST/PUT/PATCH/DELETE /mobile/productos`
- `GET/POST/PUT/PATCH/DELETE /mobile/salas`
- `GET/POST/PUT/PATCH/DELETE /mobile/alquileres`
- `GET/POST/PUT/PATCH/DELETE /mobile/ventas`
- `GET /mobile/ingresos-diarios-peliculas`
- `GET /mobile/ingresos-diarios-productos`

Estas rutas ya respetan los permisos del usuario autenticado. Por ejemplo:

- `admin` o `super-admin`: gestion amplia
- `supervisor`: lectura de supervision y reportes
- `personal`: solo los modulos que realmente tenga habilitados

## Nota operativa

- Desde Gestion de usuarios el admin puede revocar sesiones moviles si un telefono se pierde o el token fue robado.
- Si una cuenta queda bloqueada o inactiva, el token movil deja de servir.
- Si el usuario cambia su clave desde la app, se cierran las otras sesiones moviles activas.

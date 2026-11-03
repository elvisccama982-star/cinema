# API Movil v1

Base URL local:

`http://127.0.0.1:8000/api/v1`

## Endpoints principales

### Peliculas

- `GET /peliculas`
- `GET /peliculas/{id}`
- `POST /peliculas`
- `PUT /peliculas/{id}`

Filtros disponibles en listado:

- `search`
- `estado`
- `categoria_id`
- `per_page`

### Productos

- `GET /productos`
- `GET /productos/{id}`
- `POST /productos`
- `PUT /productos/{id}`

Filtros disponibles en listado:

- `search`
- `estado`
- `categoria_id`
- `per_page`

### Alquileres

- `GET /alquileres`
- `GET /alquileres/{id}`
- `POST /alquileres`

Filtros disponibles en listado:

- `cliente`
- `estado`
- `pelicula_id`
- `per_page`

### Ventas

- `GET /ventas`
- `GET /ventas/{id}`
- `POST /ventas`
- `POST /ventas/{id}/cobrar`

Filtros disponibles en listado:

- `estado`
- `alquiler_id`
- `per_page`

## Formato base de respuesta

```json
{
  "success": true,
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 10,
    "total": 0
  }
}
```

## Notas

- Los endpoints de escritura respetan las reglas actuales del sistema.
- Si no hay sesion o permisos, la API responde `403`.
- Si no hay caja abierta para ventas, cobros o servicios, la API responde `423`.

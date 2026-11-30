## API REST (v1)

API REST del sistema de gestión hotelera, pensada para ser consumida por una aplicación móvil. Está construida con **Laravel**, autenticada con **Laravel Sanctum** (tokens Bearer) y documentada con **Scramble**. Convive con el sitio web en el mismo repositorio: el sitio responde con vistas y la API siempre responde en **JSON**.

| | URL |
|---|---|
| **URL base (producción)** | `https://miproyecto.website/api/v1` |
| **Documentación (Scramble)** | `https://miproyecto.website/docs/api` |
| **URL base (local)** | `http://127.0.0.1:8000/api/v1` |

> Las credenciales de los usuarios de prueba (una por cada rol) se entregan en el formulario de entrega y no se publican en el repositorio.

### Tecnologías y servicios

| Pieza | Uso |
|---|---|
| Laravel Sanctum | Autenticación por token Bearer con expiración |
| Scramble | Documentación OpenAPI generada desde el código |
| Bruno | Colección de peticiones en la carpeta `bruno/` |
| Sentry | Seguimiento de excepciones |
| Better Stack | Registro centralizado de logs |
| API Colombia y Open-Meteo | APIs públicas integradas (ver más abajo) |

---

### Autenticación

La API usa tokens Bearer. El flujo es: iniciar sesión, usar el token en cada petición y cerrar sesión.

**1. Obtener el token**

```http
POST /api/v1/login
Accept: application/json
Content-Type: application/json

{
  "email": "usuario@correo.com",
  "password": "su-contraseña",
  "device_name": "bruno"
}
```

`device_name` es opcional y sirve para identificar desde qué dispositivo se creó el token. Respuesta exitosa (`200`):

```json
{
  "token": "1|abc123...",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "Nombre",
    "email": "usuario@correo.com",
    "is_admin": false,
    "role": "cliente"
  }
}
```

Con credenciales incorrectas responde `422`.

**2. Usar el token**

Enviarlo en el encabezado `Authorization` de todas las peticiones protegidas:

```http
GET /api/v1/me
Accept: application/json
Authorization: Bearer 1|abc123...
```

**3. Cerrar sesión**

```http
POST /api/v1/logout
Authorization: Bearer 1|abc123...
```

Revoca el token actual: a partir de ese momento cualquier petición con él responde `401`.

**Expiración:** los tokens vencen a las 24 horas (variable `SANCTUM_EXPIRATION`, en minutos). Los tokens vencidos se eliminan cada día con el comando programado `sanctum:prune-expired`.

---

### Roles y permisos

El rol se define con la columna `is_admin` de la tabla `users` y se aplica con **Policies** y un middleware que responde en JSON.

| Acción | Administrador | Cliente |
|---|---|---|
| Ver y listar reservas | Todas | Solo las suyas |
| Crear reservas | Sí | Sí |
| Editar o eliminar una reserva | Cualquiera | Solo las suyas |
| Cambiar el estado de una reserva | Cualquier estado | Solo cancelar (`cancelled`) |
| Ver categorías y habitaciones | Sí | Sí |
| Crear, editar o eliminar categorías y habitaciones | Sí | No (`403`) |
| Resumen para el dashboard | Sí | No (`403`) |

---

### Endpoints

Las rutas son relativas a la URL base (`/api/v1`). Todas, salvo el login, requieren token.

**Autenticación**

| Método | Ruta | Descripción | Acceso |
|---|---|---|---|
| POST | `/login` | Inicia sesión y devuelve el token | Público |
| POST | `/logout` | Revoca el token actual | Autenticado |
| GET | `/me` | Datos y rol del usuario autenticado | Autenticado |

**Reservas**

| Método | Ruta | Descripción | Acceso |
|---|---|---|---|
| GET | `/reservations` | Lista paginada con filtros | Cliente (las suyas) / Admin (todas) |
| POST | `/reservations` | Crea una reserva y calcula el total | Autenticado |
| GET | `/reservations/{id}` | Detalle de una reserva | Dueño o Admin |
| PUT/PATCH | `/reservations/{id}` | Actualiza una reserva | Dueño o Admin |
| DELETE | `/reservations/{id}` | Elimina una reserva | Dueño o Admin |

**Categorías**

| Método | Ruta | Descripción | Acceso |
|---|---|---|---|
| GET | `/categories` | Lista paginada | Autenticado |
| GET | `/categories/{id}` | Detalle | Autenticado |
| POST | `/categories` | Crea una categoría | Admin |
| PUT/PATCH | `/categories/{id}` | Actualiza una categoría | Admin |
| DELETE | `/categories/{id}` | Elimina (`409` si tiene habitaciones) | Admin |

**Habitaciones**

| Método | Ruta | Descripción | Acceso |
|---|---|---|---|
| GET | `/rooms` | Lista paginada con filtros | Autenticado |
| GET | `/rooms/{id}` | Detalle con su categoría | Autenticado |
| POST | `/rooms` | Crea una habitación | Admin |
| PUT/PATCH | `/rooms/{id}` | Actualiza una habitación | Admin |
| DELETE | `/rooms/{id}` | Elimina (`409` si tiene reservas) | Admin |

**Resumen y APIs públicas**

| Método | Ruta | Descripción | Acceso |
|---|---|---|---|
| GET | `/resumen` | Indicadores del dashboard: reservas por estado, ingresos, habitaciones y ciudades de origen más frecuentes | Admin |
| GET | `/departamentos` | Departamentos de Colombia (API Colombia) | Autenticado |
| GET | `/departamentos/{id}/ciudades` | Ciudades de un departamento (API Colombia) | Autenticado |
| GET | `/clima` | Clima actual en la ubicación del hotel (Open-Meteo) | Autenticado |

### Paginación y filtros

Los listados devuelven `data`, `links` y `meta`. El tamaño de página se controla con `per_page` (por defecto 15, máximo 50) y la página con `page`.

| Endpoint | Parámetros opcionales |
|---|---|
| `GET /reservations` | `status` (`pending`, `confirmed`, `cancelled`), `room_id`, `desde`, `hasta` (sobre la fecha de entrada), `buscar` (nombre o correo del cliente), `per_page` |
| `GET /rooms` | `category_id`, `buscar`, `precio_min`, `precio_max`, `capacidad`, `activa` (`true`/`false`), `per_page` |

Ejemplo: `GET /api/v1/reservations?status=confirmed&buscar=ana&per_page=10`

### Códigos de respuesta

| Código | Significado |
|---|---|
| `200` / `201` / `204` | Éxito, recurso creado, eliminado sin contenido |
| `401` | Sin token o token inválido o vencido |
| `403` | El rol no tiene permiso para la acción |
| `404` | Recurso o ruta inexistente |
| `405` | Método HTTP no permitido |
| `409` | Conflicto (por ejemplo, eliminar una categoría con habitaciones) |
| `422` | Error de validación, con el detalle por campo |
| `429` | Demasiadas peticiones |
| `503` | Servicio externo no disponible (API Colombia u Open-Meteo) |

**Límite de peticiones:** 60 por minuto por usuario (o por IP si no hay sesión) y 5 por minuto para el login.

---

### APIs públicas integradas

Se consumen desde el servidor con el cliente HTTP de Laravel. La aplicación móvil nunca llama directamente a los servicios externos: siempre pasa por esta API.

| | API Colombia | Open-Meteo |
|---|---|---|
| **URL base** | `https://api-colombia.com/api/v1` | `https://api.open-meteo.com/v1` |
| **Autenticación** | No requiere | No requiere (uso no comercial) |
| **Endpoints usados** | `/Department`, `/Department/{id}/cities` | `/forecast` |
| **Uso en el proyecto** | Selección de departamento y ciudad de origen del huésped, guardados en cada reserva y usados en el resumen | Clima actual en la ubicación del hotel (coordenadas en `config/hotel.php`) |
| **Clase que la consume** | `app/Services/ColombiaApiService.php` | `app/Services/ClimaService.php` |
| **Caché** | 24 horas | 30 minutos |

**Comportamiento ante fallos:** cada llamada tiene un `timeout` de 5 segundos y hasta 3 reintentos (solo ante errores de conexión o de servidor). Si el servicio externo sigue sin responder, la API no se rompe: responde `503` con un mensaje controlado, registra el error en el log y lo envía a Sentry.

---

### Seguridad

- Autorización por **Policies** y middleware que responde `403` en JSON.
- **Rate limiting** general y estricto en el login.
- Tokens con expiración y limpieza programada.
- Errores siempre en JSON y sin detalles técnicos (`APP_DEBUG=false` en producción).
- Producción servida por **HTTPS**.
- Los API Resources controlan qué campos se exponen; nunca se devuelven contraseñas ni tokens de sesión.

### Monitoreo

- **Sentry:** captura las excepciones de la API, incluidos los fallos de los servicios externos.
- **Better Stack:** recibe los logs de la aplicación mediante un canal de logging dedicado (`logtail`, configurado en `config/logging.php`).

---

### Colección de peticiones (Bruno)

La carpeta `bruno/` contiene la colección con todas las peticiones de la API y la carpeta `apis-publicas` con las de API Colombia y Open-Meteo.

1. Abrir Bruno y elegir **Open Collection** sobre la carpeta `bruno/`.
2. Elegir el entorno `Local` o `Produccion` (ambos definen `baseUrl` y `token`).
3. Ejecutar `Iniciar sesión`: un script guarda el token en la variable `token`, y el resto de peticiones lo usan automáticamente.

El valor de `token` está marcado como secreto y no se guarda en el repositorio.

### Ejecución en local

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Variables de entorno relacionadas con la API (los valores no se incluyen en el repositorio):

| Variable | Uso |
|---|---|
| `SANCTUM_EXPIRATION` | Duración de los tokens, en minutos |
| `HOTEL_LATITUD`, `HOTEL_LONGITUD` | Ubicación del hotel para el clima |
| `SENTRY_LARAVEL_DSN` | Conexión con Sentry |
| `BETTER_STACK_SOURCE_TOKEN`, `BETTER_STACK_SOURCE_ENDPOINT` | Conexión con Better Stack |
| `LOG_STACK` | Canales de log activos (por ejemplo `single,betterstack`) |
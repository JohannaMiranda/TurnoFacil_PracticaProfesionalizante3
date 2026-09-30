# Sprint 3 — Migraciones

Documentación técnica de las migraciones de Laravel que implementan el modelo de
datos diseñado en el Sprint 2 ([`03_modelo_de_datos.md`](./03_modelo_de_datos.md)).
Este archivo describe la implementación real (columnas, tipos, claves foráneas e
índices tal como quedaron en el código); el diccionario de datos y las decisiones
de diseño (normalización, reglas de negocio no expresables como restricción de
columna) siguen documentados en `03_modelo_de_datos.md`, que es la fuente de
referencia conceptual.

## Listado de migraciones del Sprint 3

| Archivo | Tabla | Issue / PR |
|---|---|---|
| `0001_01_01_000000_create_usuarios_table.php` | `usuarios` (+ `password_reset_tokens`, `sessions`) | #61 (PR #66) |
| `2026_09_23_000001_create_servicios_table.php` | `servicios` | #61 (PR #66) |
| `2026_09_23_000002_create_disponibilidades_table.php` | `disponibilidades` | #61 (PR #66) |
| `2026_09_23_000003_create_turnos_table.php` | `turnos` | #61 (PR #66) |
| `2026_09_24_123840_add_index_nombre_activo_to_servicios_table.php` | `servicios` (índice) | US-05 (PR #74) |

## 1. `usuarios`

Reemplaza la tabla `users` que trae Laravel por defecto (renombrada al español,
issue #61). Une en una sola tabla a clientas y administradoras, diferenciadas por
la columna `rol`.

| Columna | Tipo | Nulo | Detalle |
|---|---|---|---|
| `id` | bigint autoincremental | No | Clave primaria. |
| `nombre` | string | No | |
| `apellido` | string | No | |
| `email` | string | No | `unique`. |
| `telefono` | string | Sí | |
| `password` | string | No | Se hashea vía el cast `hashed` del modelo, no en la migración. |
| `rol` | enum (`administradora`, `clienta`) | No | Valores tomados de `App\Enums\Rol` con `array_column(Rol::cases(), 'value')`. |
| `created_at`, `updated_at` | timestamp | — | |

La misma migración crea también `password_reset_tokens` (recuperación de
contraseña, RF-18) y `sessions` (driver de sesión en base de datos), ambas parte
del scaffolding estándar de autenticación de Laravel.

## 2. `servicios`

| Columna | Tipo | Nulo | Detalle |
|---|---|---|---|
| `id` | bigint autoincremental | No | Clave primaria. |
| `nombre` | string | No | **Sin `unique` a nivel de columna.** La regla real de RF-04 es "único entre servicios activos" (para poder reutilizar el nombre de un servicio dado de baja), que no es expresable como restricción de columna; se valida en `ServicioController` (ver `sprint3_controladores.md`). |
| `duracion_minutos` | unsignedInteger | No | |
| `precio` | decimal(10,2) | No | |
| `activo` | boolean | No | Por defecto `true`. Soporta la baja lógica (RF-06). |
| `created_at`, `updated_at` | timestamp | — | |

**Migración adicional** (`2026_09_24_123840_add_index_nombre_activo_to_servicios_table.php`,
sumada durante el desarrollo de US-05): agrega el índice compuesto
`(nombre, activo)`. No impone una restricción de unicidad — sigue sin haberla a
nivel de base de datos — sino que acota el alcance del `lockForUpdate()` que usa
`ServicioController` al validar el nombre único entre activos, para que el
bloqueo alcance solo las filas relevantes en vez de la tabla completa.

## 3. `disponibilidades`

| Columna | Tipo | Nulo | Detalle |
|---|---|---|---|
| `id` | bigint autoincremental | No | Clave primaria. |
| `administradora_id` | bigint (FK → `usuarios.id`) | No | `restrictOnDelete()`: no se puede borrar una administradora con franjas cargadas. |
| `dia_semana` | enum (`lunes`…`domingo`) | No | Valores de `App\Enums\DiaSemana`. |
| `hora_inicio` | time | No | |
| `hora_fin` | time | No | Debe ser mayor a `hora_inicio`; se valida en la capa de aplicación, no en la migración. |
| `created_at`, `updated_at` | timestamp | — | |

La no superposición de franjas para la misma administradora y el mismo
`dia_semana` (RF-08) tampoco es expresable como restricción de columna: se valida
en `DisponibilidadController::store()` dentro de una transacción con
`lockForUpdate()` sobre la fila de la administradora (ver `sprint3_controladores.md`).

## 4. `turnos`

| Columna | Tipo | Nulo | Detalle |
|---|---|---|---|
| `id` | bigint autoincremental | No | Clave primaria. |
| `clienta_id` | bigint (FK → `usuarios.id`) | No | `restrictOnDelete()`. |
| `servicio_id` | bigint (FK → `servicios.id`) | No | `restrictOnDelete()` — por esto la baja de un servicio (RF-06) es lógica y nunca física. |
| `fecha` | date | No | |
| `hora_inicio` | time | No | |
| `hora_fin` | time | No | |
| `precio_servicio` | decimal(10,2) | No | Copia (snapshot) del precio del servicio al momento de la reserva; no se recalcula si el servicio cambia después. |
| `estado` | enum (`pendiente`, `confirmado`, `cancelado`, `atendido`) | No | Valores de `App\Enums\EstadoTurno`; por defecto `pendiente`. |
| `motivo_cancelacion` | string | Sí | |
| `created_at`, `updated_at` | timestamp | — | |

Incluye el índice `(fecha, hora_inicio)`, pensado como soporte de consulta para
el control de superposición de reservas (RF-09/RF-10, a implementar en el
Sprint 4); la exclusividad real de horario se valida en una transacción en la
capa de servicios, no mediante una restricción de esta tabla.

**Estado de implementación**: esta tabla y su modelo (`App\Models\Turno`) están
creados, pero **todavía no tienen controller ni rutas** — la gestión de turnos
(alta, reprogramación, cancelación) es RF-09 a RF-16, planificados para los
Sprints 4 y 5 según `docs/backlog-y-planificacion.md`.

## Seeders asociados

`database/seeders/`: `AdministradoraSeeder` (usuaria con rol `administradora`,
requiere `ADMIN_EMAIL`/`ADMIN_PASSWORD` por variable de entorno),
`ServicioSeeder` y `DisponibilidadSeeder` (datos de ejemplo de catálogo y
disponibilidad), orquestados desde `DatabaseSeeder`.

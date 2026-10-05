# Sprint 3 — Controladores

Documentación técnica de los controllers implementados en el Sprint 3: qué hace
cada método, qué valida y qué regla de negocio aplica. El detalle de rutas y
middleware de cada acción está en [`sprint3_rutas.md`](./sprint3_rutas.md).

## `App\Http\Controllers\Auth\RegisteredUserController` (US-01, RF-01)

| Método | Qué hace |
|---|---|
| `create()` | Renderiza `Auth/Registro` (Inertia). |
| `store(Request)` | Valida `nombre`, `apellido` (requeridos), `email` (requerido, formato válido, único en `usuarios`), `telefono` (opcional), `password` (mínimo 8 caracteres). Crea la `Usuario` con `rol = Rol::Clienta`, dispara el evento `Registered`, inicia sesión automáticamente (`Auth::login`) y redirige a `/`. |

**Robustez ante concurrencia**: si dos registros con el mismo email llegan casi
simultáneamente, la validación (`SELECT`) de ambos puede pasar antes de que el
primero confirme el `INSERT`. `store()` envuelve la creación en un
`try/catch (UniqueConstraintViolationException)` y, si la base de datos rechaza
el segundo insert por la restricción `unique` de `usuarios.email`, lo convierte
en un `ValidationException` legible en vez de dejar pasar un error 500 crudo
(RNF-10).

## `App\Http\Controllers\Auth\AuthenticatedSessionController` (US-02/US-03, RF-02/RF-03)

| Método | Qué hace |
|---|---|
| `create()` | Renderiza `Auth/Login`. |
| `store(Request)` | Valida `email`/`password` (requeridos). Intenta autenticar con `Auth::attempt()`; si falla, lanza un `ValidationException` con un mensaje genérico (`auth.failed`) que **no revela** si el error fue el email o la contraseña (RF-02). Si tiene éxito, regenera la sesión y redirige a la ruta originalmente solicitada (`redirect()->intended('/')`). |
| `destroy(Request)` | Cierra la sesión (`Auth::logout()`), invalida la sesión HTTP y regenera el token CSRF, y redirige a `login` (RF-03). |

## `App\Http\Controllers\ServicioController` (US-04 a US-07, RF-04 a RF-07)

| Método | Ruta | Qué hace |
|---|---|---|
| `index()` | `GET /servicios` | Catálogo público (para cualquier usuaria autenticada): lista servicios con `activo = true`, ordenados por `nombre` (RF-07). |
| `create()` | `GET /servicios/nuevo` | Formulario de alta (solo administradora). |
| `store(Request)` | `POST /servicios` | Valida y crea un servicio nuevo (RF-04). |
| `edit(Servicio)` | `GET /servicios/{servicio}/editar` | Formulario de edición; responde 404 si el servicio ya está dado de baja (`abort_unless($servicio->activo, 404)`), para que no se pueda editar algo que ya no existe para las clientas. |
| `update(Request, Servicio)` | `PUT /servicios/{servicio}` | Valida y actualiza nombre/duración/precio (RF-05). Los turnos ya reservados conservan su propio `precio_servicio`/`hora_fin` (snapshot tomado al momento de la reserva), así que no se ven afectados por el cambio. |
| `destroy(Servicio)` | `DELETE /servicios/{servicio}` | Baja lógica: `activo = false` (RF-06). Nunca hay baja física — la clave foránea `turnos.servicio_id` con `restrictOnDelete()` ya lo impediría a nivel de base de datos. |

**Validación compartida** (`reglasValidacion()`, método privado): `nombre`
(requerido, string, máx. 255, único **entre servicios activos**, ignorando el
propio registro en `update`), `duracion_minutos` (requerido, entero ≥ 1),
`precio` (requerido, numérico ≥ 0). La reutilizan `store()` y `update()` para no
duplicar las reglas entre alta y edición.

**Condición de carrera en la unicidad de nombre**: la regla `unique` de arriba
corre en la validación de la request, *antes* de la transacción de escritura —
dos requests concurrentes con el mismo nombre podrían pasarla ambas. Por eso
`store()` y `update()` envuelven la creación/actualización en un
`DB::transaction()` que repite la comprobación con `asegurarNombreUnicoEntreActivos()`
(otro método privado), usando `lockForUpdate()` sobre las filas de servicios
activos con ese nombre, apoyado en el índice `(nombre, activo)` agregado en
`2026_09_24_123840_add_index_nombre_activo_to_servicios_table.php`. Si encuentra
un conflicto ya bloqueado, lanza el mismo tipo de error de validación que la
regla `unique` original, para que el mensaje sea consistente.

## `App\Http\Controllers\DisponibilidadController` (US-08, RF-08)

| Método | Ruta | Qué hace |
|---|---|---|
| `index(Request)` | `GET /disponibilidad` | Lista las franjas de la administradora autenticada (`$request->user()->disponibilidades()`), ordenadas por día de semana (con un `orderByRaw` que mapea lunes→1 … domingo→7) y luego por `hora_inicio`. |
| `store(Request)` | `POST /disponibilidad` | Valida `dia_semana` (requerido, uno de los valores de `DiaSemana`), `hora_inicio`/`hora_fin` (formato `H:i`, `hora_fin` posterior a `hora_inicio` vía la regla `after:`). Crea la franja si no se superpone con otra existente del mismo día (RF-08). |
| `destroy(Request, Disponibilidad)` | `DELETE /disponibilidad/{disponibilidad}` | Responde 403 si la franja no pertenece a la administradora autenticada (`abort_unless($disponibilidad->administradora_id === $request->user()->id, 403)`); si es propia, la elimina. |

**Condición de carrera (TOCTOU) en la superposición de franjas**: al igual que en
`ServicioController`, la comprobación de superposición y el alta se ejecutan
dentro de un `DB::transaction()`. Acá el bloqueo no es sobre las franjas en sí
(podría no haber ninguna fila que bloquear si la administradora no tiene franjas
superpuestas aún) sino sobre la propia fila de la administradora
(`$request->user()->newQuery()->lockForUpdate()->findOrFail(...)`), lo que
serializa altas concurrentes de la misma cuenta y evita que dos requests
paralelos generen franjas superpuestas.

## Autorización por rol

Las rutas de gestión (alta/edición/baja de servicios, toda la disponibilidad)
están agrupadas bajo el middleware `administradora`
(`App\Http\Middleware\EnsureUserIsAdministradora`), que responde 403 si
`$request->user()->rol !== Rol::Administradora`. El catálogo (`GET /servicios`)
solo requiere estar autenticada (`auth`), sin restricción de rol — lo consultan
tanto clientas como administradoras.

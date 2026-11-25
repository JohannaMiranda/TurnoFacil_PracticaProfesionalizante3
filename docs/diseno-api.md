# Diseño preliminar de la API

Diseño de la capa de rutas y autenticación exigido para el Sprint 2 (Acta Acuerdo,
punto 1.7; Dispositivo, Sección 11), a partir del estilo arquitectónico decidido en
[`04_arquitectura.md`](./04_arquitectura.md) y de las entidades definidas en
[`03_modelo_de_datos.md`](./03_modelo_de_datos.md). Cubre la totalidad de los
requerimientos funcionales de [`requerimientos.md`](./requerimientos.md) y respeta
los permisos por rol de [`roles-y-permisos.md`](./roles-y-permisos.md).

> **Nota (Sprint 5):** las secciones 1 a 6 son el diseño preliminar tal como se
> planificó en el Sprint 2, **antes** de implementar ningún controlador. La
> implementación real (Auth, Servicios, Disponibilidad desde el Sprint 3; Horarios
> disponibles y Turnos desde el Sprint 4 — RF-09 a RF-12 y RF-16; panel completo de
> la administradora desde el Sprint 5 — RF-13 a RF-15 y RF-17) se apartó de este
> plan en varios puntos — no hay prefijo `/admin` para las rutas de la clienta (sí
> lo hay para las de la administradora, sección 7.5), no se usan Form Requests ni
> Policies, el middleware de rol se llama `administradora` en vez de
> `role:administradora`. La sección 7, al final de este documento, documenta los
> endpoints **tal como quedaron implementados**; ante cualquier diferencia con
> las secciones 1-6, la sección 7 es la que vale hasta que este documento se
> actualice de nuevo.

## 1. Nota sobre el enfoque: rutas Inertia, no API REST/JSON separada

TurnoFácil **no** expone una API REST/JSON documentada para ser consumida por un
frontend independiente (ver la justificación completa en
[`04_arquitectura.md`](./04_arquitectura.md), secciones 1 y 7): el frontend Vue vive
en el mismo proyecto Laravel y recibe sus datos como *props* tipadas de cada
controlador a través de Inertia.js, no mediante `fetch`/`axios` a endpoints JSON
versionados.

Por eso, este documento adapta el pedido de "diseño de la API" (Dispositivo, Sección
12) a lo que realmente expone el backend: una **tabla de rutas** (`routes/web.php`)
donde cada fila equivale a lo que en una API REST sería un endpoint —mismo método
HTTP, misma ruta, misma autenticación y autorización por rol, mismas validaciones de
entrada— con la diferencia de que la respuesta no es JSON de propósito general sino
`Inertia::render($componente, $props)` (navegación normal) o una respuesta JSON
equivalente automática cuando la petición es una navegación XHR de Inertia (ver
`04_arquitectura.md`, sección 3). El contrato de datos (qué `props` recibe cada
componente) se corresponde 1 a 1 con los campos documentados en el diccionario de
datos de cada entidad.

## 2. Esquema de autenticación y autorización

- **Mecanismo**: autenticación basada en **sesión de servidor** (guard `web` de
  Laravel, cookie de sesión firmada), no en tokens (JWT/Sanctum API tokens). Es
  coherente con no tener un frontend separado: no hay un segundo origen que necesite
  autenticarse por token contra el backend.
- **Registro e inicio de sesión** (RF-01, RF-02): `App\Models\User` implementa el
  contrato de autenticación de Laravel; las contraseñas se hashean con bcrypt
  (RNF-01). El middleware `web` (con `HandleInertiaRequests`) se aplica a todas las
  rutas de la aplicación.
- **Cierre de sesión** (RF-03): invalida la sesión del servidor y regenera el token
  CSRF; cualquier petición posterior con la cookie anterior es rechazada.
- **Autorización por rol**: un middleware propio `role:administradora` (o
  equivalente, sobre el campo `rol` de `usuarios`) protege las rutas exclusivas de la
  Administradora. Un middleware `auth` protege todas las rutas que requieren sesión
  iniciada, sin importar el rol.
- **Autorización por titularidad del recurso** (RF-11, RF-12, RF-16): además del rol,
  las acciones sobre un turno propio (reprogramar, cancelar, ver historial) usan una
  **Policy** de Laravel (`TurnoPolicy`) que compara `turnos.clienta_id` con el
  usuario autenticado. Una clienta que intenta operar sobre un turno ajeno recibe
  `403 Forbidden`, tanto si lo intenta desde la interfaz como si manipula la URL/ID
  directamente (RNF-02).
- **Validación de entrada** (RNF-03): cada ruta que recibe datos usa una
  `FormRequest` de Laravel propia, con las reglas descriptas en la columna
  "Validación" de las tablas de la sección 4; los errores de validación (422)
  vuelven a la página de origen con los mensajes por campo, siguiendo el manejo
  estándar de errores de Inertia (RNF-10).
- **Errores de autorización y de servidor**: las respuestas `403` y `5xx` se
  traducen a una página de error de Inertia con mensaje comprensible (RNF-10), nunca
  a una traza cruda de Laravel.

## 3. Convención de rutas

| Prefijo | Middleware | Uso |
|---|---|---|
| *(sin prefijo, público)* | `guest` | Registro e inicio de sesión. |
| `/` (autenticado, cualquier rol) | `auth` | Catálogo de servicios, reserva, historial propio, cierre de sesión. |
| `/admin/*` | `auth`, `role:administradora` | Gestión de servicios, disponibilidad, agenda, clientas, resumen de actividad. |

Cada ruta se nombra (`Route::name(...)`) para poder generarla desde los componentes
Vue con el helper de Ziggy/Inertia sin hardcodear URLs, y cada una resuelve un
componente de `resources/js/Pages/` (ver `04_arquitectura.md`, sección 4).

## 4. Tabla de rutas por módulo

### 4.1. Cuentas y autenticación

| Método | Ruta | Middleware | Controller@método | Componente Inertia / respuesta | Validación | RF |
|---|---|---|---|---|---|---|
| GET | `/registro` | `guest` | `RegisteredUserController@create` | `Auth/Registro` | — | RF-01 |
| POST | `/registro` | `guest` | `RegisteredUserController@store` | Redirect → `/` (sesión iniciada) | `nombre`, `apellido` requeridos; `email` requerido, formato válido, único en `usuarios`; `telefono` opcional; `password` requerido, mínimo 8 caracteres | RF-01 |
| GET | `/login` | `guest` | `AuthenticatedSessionController@create` | `Auth/Login` | — | RF-02 |
| POST | `/login` | `guest` | `AuthenticatedSessionController@store` | Redirect → `/` (clienta) o `/admin/agenda` (administradora) según `rol` | `email`, `password` requeridos; credenciales inválidas → error genérico, sin revelar cuál campo falló | RF-02 |
| POST | `/logout` | `auth` | `AuthenticatedSessionController@destroy` | Redirect → `/login` | — | RF-03 |

### 4.2. Servicios (Administradora)

| Método | Ruta | Middleware | Controller@método | Componente Inertia / respuesta | Validación | RF |
|---|---|---|---|---|---|---|
| GET | `/admin/servicios` | `auth`, `role:administradora` | `ServicioController@index` | `Admin/Servicios/Index` (props: listado completo, activos e inactivos) | — | RF-04–RF-06 |
| POST | `/admin/servicios` | `auth`, `role:administradora` | `ServicioController@store` | Redirect → `/admin/servicios` | `nombre` requerido, único entre servicios con `activo = true`; `duracion_minutos` entero > 0; `precio` numérico ≥ 0 | RF-04 |
| PUT | `/admin/servicios/{servicio}` | `auth`, `role:administradora` | `ServicioController@update` | Redirect → `/admin/servicios` | Mismas reglas que el alta | RF-05 |
| DELETE | `/admin/servicios/{servicio}` | `auth`, `role:administradora` | `ServicioController@destroy` | Redirect → `/admin/servicios` (baja lógica: `activo = false`) | Rechaza baja física si tiene turnos asociados (se resuelve siempre como baja lógica) | RF-06 |

### 4.3. Catálogo y disponibilidad (Clienta)

| Método | Ruta | Middleware | Controller@método | Componente Inertia / respuesta | Validación | RF |
|---|---|---|---|---|---|---|
| GET | `/` | `auth` | `CatalogoController@index` | `Catalogo/Index` (props: servicios con `activo = true`) | — | RF-07 |
| GET | `/reservar/{servicio}/horarios` | `auth` | `HorarioDisponibleController@index` | `Reserva/Horarios` (props: horarios libres por fecha, calculados según disponibilidad menos turnos vigentes) | `fecha` (query) requerida, no anterior a hoy | RF-09 |

### 4.4. Disponibilidad horaria (Administradora)

| Método | Ruta | Middleware | Controller@método | Componente Inertia / respuesta | Validación | RF |
|---|---|---|---|---|---|---|
| GET | `/admin/disponibilidad` | `auth`, `role:administradora` | `DisponibilidadController@index` | `Admin/Disponibilidad/Index` (props: franjas por día) | — | RF-08 |
| POST | `/admin/disponibilidad` | `auth`, `role:administradora` | `DisponibilidadController@store` | Redirect → `/admin/disponibilidad` | `dia_semana` requerido (enum); `hora_inicio` < `hora_fin`; sin superposición con otra franja del mismo día | RF-08 |
| DELETE | `/admin/disponibilidad/{disponibilidad}` | `auth`, `role:administradora` | `DisponibilidadController@destroy` | Redirect → `/admin/disponibilidad` | — | RF-08 |

### 4.5. Turnos (Clienta)

| Método | Ruta | Middleware | Controller@método | Componente Inertia / respuesta | Validación | RF |
|---|---|---|---|---|---|---|
| POST | `/turnos` | `auth` | `TurnoController@store` | Redirect → `/mis-turnos` | `servicio_id` debe existir y estar activo; `fecha`/`hora_inicio` deben caer en una franja disponible y no solaparse con otro turno vigente (transacción con bloqueo); no se permite fecha/hora pasada | RF-10 |
| GET | `/mis-turnos` | `auth` | `TurnoController@misTurnos` | `Turnos/Historial` (props: turnos propios, de más reciente a más antiguo) | — | RF-16 |
| PUT | `/turnos/{turno}/reprogramar` | `auth`, `TurnoPolicy::update` | `TurnoController@reprogramar` | Redirect → `/mis-turnos` | Turno debe pertenecer al usuario autenticado (403 si no); anticipación mínima de 2 h respecto del horario original; nuevo horario validado como en RF-09/RF-10 | RF-11 |
| PUT | `/turnos/{turno}/cancelar` | `auth`, `TurnoPolicy::update` | `TurnoController@cancelar` | Redirect → `/mis-turnos` | Turno debe pertenecer al usuario autenticado (403 si no); misma anticipación mínima de 2 h | RF-12 |

### 4.6. Agenda y turnos (Administradora)

| Método | Ruta | Middleware | Controller@método | Componente Inertia / respuesta | Validación | RF |
|---|---|---|---|---|---|---|
| GET | `/admin/agenda` | `auth`, `role:administradora` | `AgendaController@index` | `Admin/Agenda/Index` (props: turnos agrupados por fecha, incluidos los cancelados, diferenciados visualmente) | `desde`/`hasta` (query) opcionales, por defecto semana actual | RF-14 |
| PUT | `/admin/turnos/{turno}/confirmar` | `auth`, `role:administradora` | `AdminTurnoController@confirmar` | Redirect → `/admin/agenda` | Transición válida solo desde `pendiente` | RF-13 |
| PUT | `/admin/turnos/{turno}/atender` | `auth`, `role:administradora` | `AdminTurnoController@atender` | Redirect → `/admin/agenda` | Transición válida solo desde `confirmado` | RF-13 |
| PUT | `/admin/turnos/{turno}/cancelar` | `auth`, `role:administradora` | `AdminTurnoController@cancelar` | Redirect → `/admin/agenda` | Transición válida desde `pendiente` o `confirmado`; `motivo_cancelacion` opcional | RF-13 |

### 4.7. Clientas y reportes (Administradora)

| Método | Ruta | Middleware | Controller@método | Componente Inertia / respuesta | Validación | RF |
|---|---|---|---|---|---|---|
| GET | `/admin/clientas` | `auth`, `role:administradora` | `ClientaController@index` | `Admin/Clientas/Index` (props: listado de usuarios con `rol = clienta`) | — | RF-15 |
| GET | `/admin/clientas/{clienta}` | `auth`, `role:administradora` | `ClientaController@show` | `Admin/Clientas/Historial` (props: historial completo de turnos de la clienta) | — | RF-15 |
| GET | `/admin/resumen` | `auth`, `role:administradora` | `ResumenController@index` | `Admin/Resumen/Index` (props: turnos por estado, servicios más solicitados, ingreso estimado del rango) | `desde`/`hasta` (query) requeridas; ingreso estimado solo suma turnos en estado `atendido` | RF-17 |

## 5. Formato de las respuestas

- **Navegación de navegador (primera carga o F5)**: HTML completo con el `data-page`
  serializado, como se describe en `04_arquitectura.md`, sección 3, paso 3.
- **Navegación interna (`<Link>` de Inertia)**: JSON `{ component, props, url,
  version }`, generado automáticamente por el paquete de servidor de Inertia a
  partir del mismo `Inertia::render(...)`; ningún controlador arma esa respuesta a
  mano.
- **Errores de validación (422)**: Inertia intercepta la respuesta y expone los
  errores por campo en la página de origen (`$page.props.errors` / `usePage()`),
  sin necesidad de un formato de error propio.
- **Alta de recursos**: por convención de Inertia, las mutaciones (POST/PUT/DELETE)
  responden con un *redirect* a una ruta GET (patrón *redirect-after-post*), no con
  el recurso creado en el cuerpo de la respuesta; la pantalla destino vuelve a pedir
  sus props actualizadas al backend.

## 6. Próximos pasos

Este diseño de rutas es la base de las vistas y del mapa de navegación por rol que
se documentan en `docs/diseno-interfaz.md` (pendiente) y de los controladores,
Form Requests y Policies que se implementarán a partir del Sprint 3. Cualquier
cambio de alcance que agregue o modifique una ruta se reflejará también en
`requerimientos.md` y en el product backlog, según corresponda.

## 7. Estado real de implementación (Sprints 3–5)

Todas las rutas de esta sección están en `backend/routes/web.php` (no existe
`routes/api.php`). La autenticación es por sesión de servidor (guard `web`); la
autorización por rol se verifica con el middleware `administradora`
(`App\Http\Middleware\EnsureUserIsAdministradora`, alias registrado en
`bootstrap/app.php`), no con `role:administradora` como preveía la sección 3. Toda la validación se hace con Form Requests (`app/Http/Requests/`), sin validación inline en los controladores. La autorización a nivel de instancia usa Policies (`TurnoPolicy` para los recursos de Turnos de la sección 7.4, y `ServicioPolicy`, `ComboPolicy` y `ProfesionalPolicy` para la gestión) con `Gate::authorize`; en las acciones propias de la profesional sobre sus turnos se verifica con `abort_unless($turno->perteneceA(...), 403)`.

### 7.1. Cuentas y autenticación

| Método | Ruta | Auth | Rol | Controller@método |
|---|---|---|---|---|
| GET | `/registro` | `guest` | — | `Auth\RegisteredUserController@create` |
| POST | `/registro` | `guest` | — | `Auth\RegisteredUserController@store` |
| GET | `/login` | `guest` | — | `Auth\AuthenticatedSessionController@create` |
| POST | `/login` | `guest` | — | `Auth\AuthenticatedSessionController@store` |
| POST | `/logout` | `auth` | cualquiera | `Auth\AuthenticatedSessionController@destroy` |

**POST /registro** — ejemplo de request:
```json
{
  "nombre": "Ana",
  "apellido": "Gómez",
  "email": "ana@example.com",
  "telefono": null,
  "password": "contrasena123"
}
```
Ejemplo de response: `302 Found` → `Location: /`, sesión iniciada (`auth.user`
disponible como prop compartida de Inertia). Si `email` ya existe o `password` tiene
menos de 8 caracteres: `422 Unprocessable Content`, con los errores por campo en
`$page.props.errors` (no un body JSON de error genérico).

**POST /login** — ejemplo de request:
```json
{ "email": "ana@example.com", "password": "contrasena123" }
```
Ejemplo de response: `302 Found` → `Location: /`. Si las credenciales no coinciden:
`422`, mismo mensaje genérico sin indicar si falló el email o la contraseña.

**POST /logout** — sin body. Response: `302 Found` → `Location: /login`, sesión
invalidada y token CSRF regenerado.

### 7.2. Servicios

| Método | Ruta | Auth | Rol | Controller@método |
|---|---|---|---|---|
| GET | `/servicios` | `auth` | cualquiera | `ServicioController@index` |
| GET | `/servicios/nuevo` | `auth` | `administradora` | `ServicioController@create` |
| POST | `/servicios` | `auth` | `administradora` | `ServicioController@store` |
| GET | `/servicios/{servicio}/editar` | `auth` | `administradora` | `ServicioController@edit` |
| PUT | `/servicios/{servicio}` | `auth` | `administradora` | `ServicioController@update` |
| DELETE | `/servicios/{servicio}` | `auth` | `administradora` | `ServicioController@destroy` |

**GET /servicios** — sin body. Response: `Inertia::render('Servicios/Catalogo', {
servicios: [...] })`, con los servicios `activo = true` ordenados por nombre
(`id`, `nombre`, `categoria`, `duracion_min`, `duracion_max`, `es_adicional`,
`precio`). Una clienta ve el catálogo; una administradora que entra a esta ruta
también (no está restringida a un rol).

**POST /servicios** — ejemplo de request (ampliación multi-profesional, Sprint
6: `duracion_minutos` pasó a ser un rango, y se agregaron `categoria` y
`es_adicional`):
```json
{
  "nombre": "Esmaltado tradicional",
  "categoria": "unas",
  "duracion_min": 45,
  "duracion_max": 60,
  "es_adicional": false,
  "precio": 3500
}
```
Response: `302 Found` → `Location: /servicios/nuevo`. Si `nombre` ya existe entre
servicios activos, `categoria` no es `unas`/`pestanas_cejas`, `duracion_max` es
menor a `duracion_min`, o `precio` no cumple el mínimo: `422`. Si quien pide la
ruta no es administradora: `403 Forbidden`. Sin sesión: redirect a `/login`.

**PUT /servicios/{servicio}** — mismo body y mismas validaciones que el alta.
Response: `302 Found` → `Location: /servicios`. Un servicio dado de baja (`activo =
false`) responde `404` a esta ruta y a `GET /servicios/{servicio}/editar`.

**DELETE /servicios/{servicio}** — sin body. Es una baja lógica (`activo = false`,
nunca se borra la fila): Response `302 Found` → `Location: /servicios`.

### 7.3. Disponibilidad horaria

| Método | Ruta | Auth | Rol | Controller@método |
|---|---|---|---|---|
| GET | `/disponibilidad` | `auth` | `administradora` | `DisponibilidadController@index` |
| POST | `/disponibilidad` | `auth` | `administradora` | `DisponibilidadController@store` |
| DELETE | `/disponibilidad/{disponibilidad}` | `auth` | `administradora` | `DisponibilidadController@destroy` |

**GET /disponibilidad** — sin body. Response: `Inertia::render('Disponibilidad/Index',
{ disponibilidades: [...] })`, solo con las franjas de la administradora
autenticada (aislamiento entre administradoras, aunque el proyecto siembra una
única cuenta).

**POST /disponibilidad** — ejemplo de request:
```json
{ "dia_semana": "lunes", "hora_inicio": "09:00", "hora_fin": "18:00" }
```
Response: `302 Found` → `Location: /disponibilidad`. Rechaza (`422`) si
`hora_inicio >= hora_fin` o si la franja se superpone con otra del mismo día para
la misma administradora.

**DELETE /disponibilidad/{disponibilidad}** — sin body. Response: `302 Found` →
`Location: /disponibilidad`. Si la franja pertenece a otra administradora: `403`
(aunque hoy solo existe una cuenta administradora sembrada).

### 7.4. Horarios disponibles y turnos (Sprint 4)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| GET | `/reservar/{servicio}/horarios` | `auth` | `HorarioDisponibleController@index` | RF-09 |
| POST | `/turnos` | `auth` | `TurnoController@store` | RF-10 |
| GET | `/turnos/{turno}/reprogramar` | `auth` | `TurnoController@formularioReprogramar` | RF-11 |
| PUT | `/turnos/{turno}/reprogramar` | `auth` | `TurnoController@reprogramar` | RF-11 |
| PUT | `/turnos/{turno}/cancelar` | `auth` | `TurnoController@cancelar` | RF-12 |
| GET | `/mis-turnos` | `auth` | `TurnoController@misTurnos` | RF-16 |

No hay un prefijo `/admin` ni un `role:administradora` separado para este grupo
(a diferencia de lo previsto en la sección 4): las seis rutas están bajo el mismo
grupo `auth` del archivo de rutas, porque las seis operan siempre sobre el propio
turno o la propia reserva de la clienta autenticada.

**GET /reservar/{servicio}/horarios** — query `fecha` (`Y-m-d`, requerida, no
anterior a hoy) y `profesional_id` (opcional — sin elegir ninguna, es
"cualquiera disponible", RF-R02, ampliación multi-profesional del Sprint 6). Si
el servicio no existe o está dado de baja (`activo = false`): `404`. Response:
`Inertia::render('Reserva/Horarios', { servicio, fecha, profesionales,
profesionalId, adicionalesDisponibles, horarios })`: `profesionales` son las que
ofrecen este servicio (`profesional_servicio`); `adicionalesDisponibles` son los
servicios `es_adicional = true` de la misma categoría; `horarios` es un arreglo
de strings `H:i` calculado por `Turno::horariosLibres()` — de la profesional
elegida, o la unión de las libres de todas las elegibles si es "cualquiera
disponible" (franjas de disponibilidad menos los turnos vigentes en esa fecha).

**POST /turnos** — ejemplo de request (ampliación multi-profesional, Sprint 6):
```json
{
  "servicio_id": 3,
  "profesional_id": 7,
  "fecha": "2026-10-20",
  "hora_inicio": "10:00",
  "adicionales": [8, 9],
  "a_domicilio": true,
  "direccion": "Calle Falsa 123",
  "servicio_ajeno": false
}
```
`profesional_id` es opcional ("cualquiera disponible": el servidor prueba, en
orden, cada profesional que ofrece el servicio, y asigna la primera libre en
ese horario). Response: `302 Found` → `Location:
/reservar/{servicio}/horarios?fecha=...`, con `turno` creado en estado
`pendiente`, `precio_total`/`duracion_total` calculados (principal + adicionales
+ recargo de servicio ajeno) y una fila en `turno_servicio` por cada adicional.
Validación: `servicio_id` debe existir, estar activo y no ser un adicional;
`adicionales.*` deben existir, estar activos y ser adicionales; `fecha` no
anterior a hoy; `hora_inicio` debe seguir estando en `Turno::horariosLibres()`
(con la duración total, no solo la del servicio principal) para alguna
profesional candidata al momento de confirmar la transacción (se vuelve a
chequear con un `lockForUpdate()` por cada candidata, para serializar reservas
concurrentes del mismo horario — RF-10, RF-T01 a RF-T03). Si ninguna profesional
candidata tiene el horario libre: `422`, con el error en `hora_inicio`. Si la
profesional elegida no ofrece el servicio: `422` en `profesional_id`.

**GET /turnos/{turno}/reprogramar** — query `fecha` opcional (por defecto, la
fecha actual del turno). Si el turno no pertenece a la clienta autenticada: `403`.
Response: `Inertia::render('Turnos/Reprogramar', { turno, servicio, fecha,
horarios })`, con `horarios` calculado igual que en RF-09 pero excluyendo el
propio turno (para que su horario original siga ofreciéndose como opción).

**PUT /turnos/{turno}/reprogramar** — mismo body que `POST /turnos` (sin
`servicio_id`, que no cambia). Response: `302 Found` →
`Location: /reservar/{servicio}/horarios?fecha=...`. Si el turno no pertenece a
la clienta: `403`. Rechaza (`422`) si el turno no está `pendiente` o
`confirmado`, si faltan menos de 2 horas para su horario **original**, o si el
nuevo horario ya no está libre — mismas verificaciones de concurrencia que RF-10.

**PUT /turnos/{turno}/cancelar** — sin body. Response: `302 Found` →
`Location: /mis-turnos`, con el turno en estado `cancelado` (el horario vuelve a
quedar libre). Si el turno no pertenece a la clienta: `403`. Rechaza (`422`) si el
turno no está `pendiente`/`confirmado` o si faltan menos de 2 horas para su
horario original.

**GET /mis-turnos** — sin body. Response: `Inertia::render('Turnos/Historial', {
turnos })`, con el historial completo (pasado y futuro) de la clienta autenticada,
del más reciente al más antiguo; cada turno incluye `puedeCancelar` (según la
misma regla de anticipación de 2 horas) para habilitar las acciones en la vista.

### 7.5. Gestión de turnos por la administradora (Sprint 5)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| PUT | `/admin/turnos/{turno}/confirmar` | `auth`, `administradora` | `AdminTurnoController@confirmar` | RF-13 |
| PUT | `/admin/turnos/{turno}/atender` | `auth`, `administradora` | `AdminTurnoController@atender` | RF-13 |
| PUT | `/admin/turnos/{turno}/cancelar` | `auth`, `administradora` | `AdminTurnoController@cancelar` | RF-13 |
| GET | `/admin/turnos/{turno}/reprogramar` | `auth`, `administradora` | `AdminTurnoController@formularioReprogramar` | RF-13 |
| PUT | `/admin/turnos/{turno}/reprogramar` | `auth`, `administradora` | `AdminTurnoController@reprogramar` | RF-13 |

A diferencia de RF-11/RF-12 (que exigen 2 horas de anticipación porque las
ejecuta la propia clienta sobre su propio turno), estas cinco rutas operan
sobre **cualquier** turno del sistema y no exigen anticipación alguna: la
única restricción es que el turno esté en un estado desde el que la acción
tiene sentido (`Turno::estaActivo()`, ver `04_arquitectura.md`/modelo).

**PUT /admin/turnos/{turno}/confirmar** — sin body. Response: `302 Found` →
redirect a la página de origen (`back()`), con el turno en estado `confirmado`.
Rechaza (`422`, error en `estado`) si el turno no está `pendiente`.

**PUT /admin/turnos/{turno}/atender** — sin body. Igual patrón de respuesta.
Rechaza (`422`) si el turno no está `confirmado` (no se puede saltear la
confirmación).

**PUT /admin/turnos/{turno}/cancelar** — ejemplo de request (`motivo_cancelacion`
opcional):
```json
{ "motivo_cancelacion": "La clienta avisó por WhatsApp" }
```
Rechaza (`422`) si el turno no está `pendiente` ni `confirmado`. A diferencia de
`PUT /turnos/{turno}/cancelar` (RF-12), se acepta aunque falten menos de 2 horas
para el horario del turno.

**GET /admin/turnos/{turno}/reprogramar** — misma query `fecha` opcional que su
equivalente de clienta (RF-11). Response:
`Inertia::render('Admin/Turnos/Reprogramar', { turno, servicio, fecha, horarios
})`, con `turno.clienta` (`nombre`, `apellido`) para identificar de quién es el
turno.

**PUT /admin/turnos/{turno}/reprogramar** — mismo body que RF-11 (`fecha`,
`hora_inicio`). Rechaza (`422`) si el turno no está activo o si el nuevo
horario ya no está libre (mismas reglas de concurrencia que RF-10/RF-11,
`Turno::bloquearAgenda()`); a diferencia de RF-11, se acepta sin importar la
anticipación respecto del horario original.

### 7.6. Agenda agrupada por fecha (Sprint 5)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| GET | `/admin/agenda` | `auth`, `administradora` | `AgendaController@index` | RF-14 |

**GET /admin/agenda** — query `desde`/`hasta` (`Y-m-d`) y `profesional_id`
opcionales; por defecto usa la semana actual (lunes a domingo) y todas las
profesionales. Response: `Inertia::render('Admin/Agenda/Index', { desde,
hasta, profesionalId, profesionales, turnosPorFecha })`, con los turnos
agrupados por fecha y ordenados por hora de inicio dentro de cada día. Los
turnos cancelados **se incluyen**, sin ocultarlos (a diferencia del catálogo
de servicios dados de baja). Cada turno expone, además del nombre de la
profesional que lo atiende, los flags
`puedeConfirmar`/`puedeAtender`/`puedeCancelar`/`puedeReprogramar`
(`Turno::estaActivo()`), que la vista reutiliza para las acciones de RF-13 sin
duplicar la regla de negocio.

Con `profesional_id` (RF-A01, RF-A03), filtra a `Turno::deProfesional()`: los
turnos con ese `profesional_id`, o los de un combo mixto donde esa profesional
atiende la otra categoría (`turno_servicio.profesional_id`, RF-C06) — sin
esto, filtrar por una de las dos profesionales de un combo mixto podría no
mostrarle ese turno.

### 7.7. Listado de clientas e historial (Sprint 5)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| GET | `/admin/clientas` | `auth`, `administradora` | `ClientaController@index` | RF-15 |
| GET | `/admin/clientas/{clienta}` | `auth`, `administradora` | `ClientaController@show` | RF-15 |

**GET /admin/clientas** — sin parámetros. Response:
`Inertia::render('Admin/Clientas/Index', { clientas })`, con los usuarios de
rol `clienta` (`id`, `nombre`, `apellido`, `email`), ordenados por nombre y
apellido.

**GET /admin/clientas/{clienta}** — `{clienta}` es el `id` de un `Usuario`.
Rechaza (`404`) si el usuario no tiene rol `clienta` (por ejemplo, si es otra
administradora). Response:
`Inertia::render('Admin/Clientas/Historial', { clienta, turnos })`, con el
historial completo de turnos de la clienta (cualquier estado, incluidos los
cancelados) del más reciente al más antiguo.

### 7.8. Resumen de actividad del negocio (Sprint 5)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| GET | `/admin/resumen` | `auth`, `administradora` | `ResumenController@index` | RF-17 |

**GET /admin/resumen** — query `desde`/`hasta` (`Y-m-d`) opcionales; por
defecto usa del primer día del mes actual a hoy. Response:
`Inertia::render('Admin/Resumen/Index', { desde, hasta, turnosPorEstado,
serviciosMasSolicitados, ingresoEstimado, resumenPorProfesional })`: cantidad
de turnos por cada estado del enum `EstadoTurno` dentro del rango, servicios
ordenados por cantidad de turnos de forma descendente, e ingreso estimado
(`sum` de `precio_total`, formateado a dos decimales) que **solo** suma los
turnos en estado `atendido`.

**Bug corregido (ampliación multi-profesional)**: `ingresoEstimado` sumaba
`precio_servicio`, que desde la ampliación ya no refleja el precio real de un
turno con adicionales, a domicilio o de un combo — esos montos viven en
`precio_total`. Se corrigió para sumar `precio_total` (ver
`docs/decisiones.md`).

`resumenPorProfesional` (RF-A02) es un array, una entrada por profesional
activa (`profesional_id`, `profesional` con nombre y apellido, `cantidad`,
`ingresoEstimado`), con el mismo criterio de `Turno::deProfesional()` que la
Agenda (sección 7.6): un combo mixto cuenta para las dos profesionales del
par, no solo para la que quedó como `turnos.profesional_id`.

### 7.9. Profesionales (ampliación multi-profesional, Sprint 6)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| GET | `/admin/profesionales` | `auth`, `administradora` | `ProfesionalController@index` | RF-M01 |
| GET | `/admin/profesionales/nuevo` | `auth`, `administradora` | `ProfesionalController@create` | RF-M01 |
| POST | `/admin/profesionales` | `auth`, `administradora` | `ProfesionalController@store` | RF-M01, RF-M02, RF-M05 |
| GET | `/admin/profesionales/{profesional}/editar` | `auth`, `administradora` | `ProfesionalController@edit` | RF-M01 |
| PUT | `/admin/profesionales/{profesional}` | `auth`, `administradora` | `ProfesionalController@update` | RF-M01, RF-M05 |
| DELETE | `/admin/profesionales/{profesional}` | `auth`, `administradora` | `ProfesionalController@destroy` | RF-M04 |

`{profesional}` es el `id` de un `Usuario`; cualquier método que lo recibe
rechaza (`404`) si ese usuario no tiene rol `profesional`, mismo patrón que
`admin.clientas.show`.

**GET /admin/profesionales** — sin query. Response:
`Inertia::render('Admin/Profesionales/Index', { profesionales })`, con **todas**
las profesionales (activas e inactivas) y sus especialidades, ordenadas por
nombre.

**POST /admin/profesionales** — ejemplo de request:
```json
{
  "nombre": "Cynthia",
  "apellido": "Miranda",
  "email": "cynthia@turnofacil.test",
  "password": "contrasena123",
  "especialidades": ["unas"],
  "servicios": [1, 2, 3]
}
```
Crea el usuario con rol `profesional` (no existe alta sin usuario, es la misma
fila), sus especialidades (`profesional_especialidad`) y los servicios que
ofrece (`profesional_servicio`, `servicios` es opcional). Response: `302
Found` → `Location: /admin/profesionales`. Si `email` ya existe, o
`especialidades` viene vacío: `422`.

**PUT /admin/profesionales/{profesional}** — mismo body que el alta, sin
`password` (no se cambia desde este formulario; para eso está RF-18).
Reemplaza por completo las especialidades y los servicios ofrecidos por los
enviados (no es un merge incremental). Response: `302 Found` → `Location:
/admin/profesionales/{profesional}/editar`.

**DELETE /admin/profesionales/{profesional}** — sin body. Baja lógica
(`activo = false`, nunca se borra la fila ni sus especialidades/servicios):
Response `302 Found` → `Location: /admin/profesionales`.

### 7.10. Combos (ampliación multi-profesional, Sprint 6)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| GET | `/combos` | `auth`, `gestiona_combos` | `ComboController@index` | RF-C01 |
| GET | `/combos/nuevo` | `auth`, `gestiona_combos` | `ComboController@create` | RF-C01 |
| POST | `/combos` | `auth`, `gestiona_combos` | `ComboController@store` | RF-C01, RF-C02 |
| GET | `/combos/{combo}/editar` | `auth`, `gestiona_combos` | `ComboController@edit` | RF-C01 |
| PUT | `/combos/{combo}` | `auth`, `gestiona_combos` | `ComboController@update` | RF-C01 |
| DELETE | `/combos/{combo}` | `auth`, `gestiona_combos` | `ComboController@destroy` | RF-C05 |
| GET | `/reservar/combo/{combo}/horarios` | `auth` | `HorarioDisponibleController@combo` | RF-C04 |

`gestiona_combos` (`App\Http\Middleware\EnsureUserManagesCombos`) acepta tanto
`administradora` como `profesional` — a diferencia del resto del panel de
gestión, RF-C01 dice explícitamente que ambos roles pueden crear/editar/dar
de baja combos.

**POST /combos** — ejemplo de request:
```json
{ "nombre": "Combo uñas + pestañas", "servicios": [3, 7] }
```
El precio se calcula en el servidor (suma de los `servicios` menos 20 %,
redondeado a 2 decimales) y la duración queda fija en 120 minutos; ninguno
de los dos se recibe del cliente. Requiere al menos 2 servicios activos.
Response: `302 Found` → `Location: /combos/nuevo`.

**PUT /combos/{combo}** — mismo body; reemplaza por completo los servicios
del combo (no es un merge) y recalcula el precio. Los turnos ya reservados
con este combo conservan su propio `precio_total`/`duracion_total` (RF-C05).

**DELETE /combos/{combo}** — baja lógica (`activo = false`); deja de
ofrecerse en `GET /reservar/combo/{combo}/editar` y en el catálogo de la
clienta, pero los turnos ya reservados con él no se tocan.

**GET /reservar/combo/{combo}/horarios** — si el combo es de una sola
categoría, mismo contrato que `GET /reservar/{servicio}/horarios` (sección
7.4): las `profesionales` elegibles son las que ofrecen **todos** los
servicios del combo (no alcanza con ofrecer alguno), y la franja de ese día
no debe admitir combo mixto (`permite_combo_mixto = false`) — un día "solo
combo mixto" (p. ej. el lunes de Cynthia/Lelia) no ofrece un combo de una
sola categoría.

Si el combo **mezcla categorías** (uñas + pestañas y cejas, RF-C06), la
respuesta cambia: `profesionales` viene vacío y `mixto` en `true` — no hay
selector, lo atienden **dos profesionales a la vez**, una por categoría, y el
sistema asigna la pareja al reservar. `horarios` es la unión, sobre todos los
pares posibles (una profesional de cada categoría que ofrezca todos los
servicios de la suya), de los horarios en que ambas de ese par están libres
a la vez en una franja `permite_combo_mixto = true` del día.

```json
{ "combo": { "id": 4, "nombre": "...", "precio": 44800, "duracion_minutos": 120 }, "fecha": "2026-10-12", "profesionales": [], "profesionalId": null, "mixto": true, "horarios": ["08:00", "08:30", ...] }
```

**POST /turnos con `combo_id`** — ejemplo de request:
```json
{ "combo_id": 4, "profesional_id": 7, "fecha": "2026-10-20", "hora_inicio": "10:00" }
```
Alternativa a `servicio_id` en el mismo endpoint (uno de los dos es
obligatorio, no ambos). No acepta `adicionales`, `a_domicilio` ni
`servicio_ajeno` — no están previstos para combos. `profesional_id` se
ignora si el combo es mixto (la clienta no elige, el sistema busca el primer
par de profesionales — una por categoría — libre en el horario pedido,
bloqueando ambas agendas en el mismo orden por `id` dentro de la misma
transacción para no generar un deadlock cruzado con otra reserva
concurrente). El turno creado guarda `combo_id`, `precio_total`/
`duracion_total` iguales a los del combo, `servicio_id` apunta al primer
servicio del combo como referencia histórica, y `profesional_id` a la
profesional de menor `id` del par — la otra profesional del combo mixto
queda registrada en `turno_servicio.profesional_id` de cada servicio que
atiende (ver `docs/decisiones.md`).

### 7.11. Chat interno (ampliación multi-profesional, Sprint 6)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| GET | `/chat` | `auth`, `personal` | `MensajeController@index` | RF-CH01 |
| POST | `/chat` | `auth`, `personal` | `MensajeController@store` | RF-CH01 |

`personal` (`App\Http\Middleware\EnsureUserEsPersonal`) acepta
`administradora` o `profesional`; una clienta recibe `403`.

**GET /chat** — historial completo, del más antiguo al más reciente, con
autor (nombre, apellido, rol), texto y fecha/hora de cada mensaje. Marca
`usuarios.chat_visto_en = now()` para la usuaria autenticada, lo que
reinicia su indicador de no leídos (RF-CH02).

```json
{ "mensajes": [{ "id": 1, "autor": { "nombre": "Johanna", "apellido": "Miranda", "rol": "administradora" }, "texto": "...", "fecha": "2026-10-20", "hora": "09:15" }] }
```

**POST /chat** — ejemplo de request:
```json
{ "texto": "¿Cargamos el combo de lifting + laminado?" }
```
Crea un mensaje con `usuario_id` de quien lo envía y también marca
`chat_visto_en` para ella. No valida ni modifica combos o precios — son
datos de referencia que la administradora carga a mano por los endpoints de
combos/servicios después de acordarlos por este chat. Response: `302 Found`
→ `Location: /chat`. Si `texto` viene vacío: `422`.

**Indicador de no leídos** — se expone como prop compartida de Inertia en
**todas** las páginas (no solo `/chat`), vía `HandleInertiaRequests`:
`chat.noLeidos` (entero), la cantidad de mensajes de **otras** personas
posteriores a `chat_visto_en` (o todos, si nunca visitó el chat). Siempre
`0` para una clienta. Se interpreta como un badge en la navegación, no como
una notificación por email/SMS/WhatsApp (el proyecto las excluye salvo la
excepción puntual de RF-18 — ver `docs/fundamentacion.md`).

### 7.12. Panel propio de la profesional (ampliación multi-profesional, Sprint 6)

| Método | Ruta | Auth | Controller@método | RF |
|---|---|---|---|---|
| GET | `/mi-agenda` | `auth`, `profesional` | `ProfesionalAgendaController@index` | RF-P01 |
| PUT | `/profesional/turnos/{turno}/confirmar` | `auth`, `profesional` | `ProfesionalTurnoController@confirmar` | RF-P02 |
| PUT | `/profesional/turnos/{turno}/atender` | `auth`, `profesional` | `ProfesionalTurnoController@atender` | RF-P02 |
| PUT | `/profesional/turnos/{turno}/cancelar` | `auth`, `profesional` | `ProfesionalTurnoController@cancelar` | RF-P02 |
| GET | `/profesional/turnos/{turno}/reprogramar` | `auth`, `profesional` | `ProfesionalTurnoController@formularioReprogramar` | RF-P02 |
| PUT | `/profesional/turnos/{turno}/reprogramar` | `auth`, `profesional` | `ProfesionalTurnoController@reprogramar` | RF-P02 |

`profesional` (`App\Http\Middleware\EnsureUserIsProfesional`) solo deja
pasar al rol `profesional` — a diferencia del resto del panel de gestión,
ni siquiera la administradora entra aquí (no atiende turnos ella misma).
Cada acción además comprueba `$turno->perteneceA($request->user())`: una
profesional solo gestiona sus propios turnos (o los de un combo mixto donde
atiende la otra categoría, RF-C06); si no, `403`.

**GET /mi-agenda** — mismo contrato que `GET /admin/agenda` (sección 7.6),
acotado a los turnos propios (`Turno::deProfesional()`), con el detalle que
pide RF-P01/RF-P03: `servicio` (nombre del combo si corresponde, `esCombo`
lo indica), `adicionales` (lista de nombres; vacío en un turno de combo —
ahí esas filas son la asignación de profesional por servicio, no
adicionales reales), `a_domicilio`/`direccion` y `precio_total`.

**PUT /profesional/turnos/{turno}/reprogramar**, **.../cancelar**,
**.../confirmar**, **.../atender** — mismo contrato que sus equivalentes de
`/admin/turnos/*` (sección 7.5); no exigen la anticipación mínima de 2
horas que sí aplica a la clienta (RF-11/RF-12).

# Diseño preliminar de la API

Diseño de la capa de rutas y autenticación exigido para el Sprint 2 (Acta Acuerdo,
punto 1.7; Dispositivo, Sección 11), a partir del estilo arquitectónico decidido en
[`04_arquitectura.md`](./04_arquitectura.md) y de las entidades definidas en
[`03_modelo_de_datos.md`](./03_modelo_de_datos.md). Cubre la totalidad de los
requerimientos funcionales de [`requerimientos.md`](./requerimientos.md) y respeta
los permisos por rol de [`roles-y-permisos.md`](./roles-y-permisos.md).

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

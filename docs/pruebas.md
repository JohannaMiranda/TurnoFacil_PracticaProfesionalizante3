# Plan y registro de pruebas

Este documento reúne el plan de pruebas, los casos diseñados, la cobertura de la suite
automatizada, su ejecución (local y en CI) y el registro de defectos, conforme a lo exigido
por el Dispositivo de la Parte B (obligatorio desde que existen tests automatizados en el
proyecto).

## 1. Estrategia de pruebas

- **Tipo**: pruebas de feature (HTTP) automatizadas con PHPUnit sobre el framework de testing
  de Laravel, que ejercitan la aplicación de punta a punta (ruta → middleware → controlador →
  validación → base de datos), sin mockear la capa de persistencia.
- **Entorno de ejecución**: SQLite en memoria (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`,
  configurado en `backend/phpunit.xml`), independiente de la base de datos de desarrollo
  (MySQL). Cada test usa el trait `RefreshDatabase` de Laravel, que migra un esquema limpio
  antes de cada test.
- **Datos de prueba**: se generan con las factories de cada modelo (`UsuarioFactory`,
  `ServicioFactory`, `DisponibilidadFactory`, `TurnoFactory`), con estados nombrados donde
  corresponde (`administradora()`, `inactivo()`).
- **Técnica de diseño de casos**: caja negra, combinando **clases de equivalencia** (ej.
  usuaria autenticada como administradora / como clienta / no autenticada) y **valores
  límite** (ej. `duracion_minutos = 0` como límite inválido, `precio = -1` como límite
  inválido, `hora_inicio = hora_fin` como límite inválido de una franja horaria).
- **Alcance actual**: los módulos implementados a la fecha (Sprints 3 a 5): autenticación
  (RF-01 a RF-03), gestión de servicios (RF-04 a RF-07), disponibilidad horaria (RF-08), el
  flujo de reserva de la clienta — consulta de horarios, reserva, reprogramación, cancelación e
  historial propio (RF-09 a RF-12, RF-16) — y el panel de administración completo: gestión de
  turnos (RF-13: confirmar, marcar como atendido, cancelar y reprogramar cualquier turno),
  agenda agrupada por fecha (RF-14), listado de clientas e historial (RF-15) y resumen de
  actividad del negocio (RF-17).

## 2. Casos de prueba por módulo

### 2.1. Autenticación y cuentas (RF-01, RF-02, RF-03)

**`tests/Feature/Auth/RegistroTest.php`** (RF-01) — 3 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Datos válidos | Clase de equivalencia válida | Crea la cuenta, autentica y redirige |
| Email ya existente | Clase de equivalencia inválida | Error de validación, no crea la cuenta |
| Contraseña de 7 caracteres | Valor límite inválido (mínimo 8) | Error de validación, no crea la cuenta |

**`tests/Feature/Auth/LoginTest.php`** (RF-02) — 3 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Credenciales válidas | Clase de equivalencia válida | Autentica y redirige a `/` |
| Email inexistente | Clase de equivalencia inválida | Error genérico, sin autenticar |
| Contraseña incorrecta | Clase de equivalencia inválida | Mismo error genérico, sin autenticar |

**`tests/Feature/Auth/LogoutTest.php`** (RF-03) — 2 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Cierre de sesión | Camino feliz | Invalida la sesión y redirige al login |
| Solicitud posterior al cierre | Postcondición | Redirige al login en vez de procesarse |

### 2.2. Servicios (RF-04, RF-05, RF-06, RF-07)

**`tests/Feature/Servicios/AltaServicioTest.php`** (RF-04) — 8 casos: alta válida por la
administradora; clienta sin permiso (403); usuaria no autenticada (redirect a login); nombre
vacío; `duracion_minutos = 0` (valor límite); `precio = -1` (valor límite); nombre duplicado
entre servicios activos; reutilización del nombre de un servicio inactivo (permitido).

**`tests/Feature/Servicios/EditarServicioTest.php`** (RF-05) — 13 casos: edición válida;
un turno ya reservado conserva precio/duración originales tras editar el servicio; clienta sin
permiso; no autenticada; mismas validaciones de campo que el alta (nombre, duración, precio);
nombre duplicado con otro servicio activo; edición conservando el propio nombre; nombre de un
servicio inactivo sí reutilizable al editar; el campo `activo` no es editable por este flujo; un
servicio dado de baja no puede editarse (404) ni mostrar su formulario de edición (404).

**`tests/Feature/Servicios/BajaServicioTest.php`** (RF-06) — 6 casos: baja lógica por la
administradora; el servicio dado de baja no aparece entre los activos; sigue visible en el
historial de turnos que lo usaron; la baja física con turnos asociados falla a nivel de base de
datos (`QueryException`, por la FK `restrictOnDelete`); clienta sin permiso; no autenticada.

**`tests/Feature/Servicios/CatalogoServiciosTest.php`** (RF-07) — 5 casos: la clienta ve el
catálogo de servicios activos con duración y precio; los inactivos no aparecen; catálogo vacío
sin servicios activos; el listado está ordenado por nombre; usuaria no autenticada.

**`tests/Feature/Servicios/CatalogoServicioIntegracionTest.php`** (RF-04 + RF-05 + RF-07) — 2
casos de integración cruzada, agregados para cerrar el gap detectado en el issue #62: un
servicio recién dado de alta aparece en el catálogo con los valores con los que se creó; el
catálogo muestra los valores actualizados de un servicio tras editarlo. A diferencia de los
tests anteriores (que prueban cada módulo por separado), estos recorren el flujo completo
alta/edición → catálogo en la misma base de datos.

### 2.3. Disponibilidad horaria (RF-08)

**`tests/Feature/Disponibilidad/ConfigurarDisponibilidadTest.php`** — 11 casos: alta de una
franja válida; `hora_inicio >= hora_fin` rechazado (valor límite, dos variantes: mayor e
igual); franja superpuesta con otra del mismo día rechazada; franja no superpuesta permitida;
mismo horario permitido en un día distinto; clienta sin permiso para configurar ni para listar;
usuaria no autenticada; el listado solo muestra las franjas de la administradora autenticada
(aislamiento entre administradoras); eliminación de una franja propia; una administradora no
puede eliminar la franja de otra (403).

### 2.4. Reserva, reprogramación, cancelación e historial de turnos (RF-09, RF-10, RF-11, RF-12, RF-16)

**`tests/Feature/Reserva/HorariosDisponiblesTest.php`** (RF-09) — 6 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Inicios cuyo bloque completo cabe en la franja | Camino feliz | Devuelve esos horarios |
| Horario superpuesto con un turno vigente | Clase de equivalencia inválida | Se excluye de la lista |
| Turno cancelado en ese horario | Postcondición (RF-12) | El horario vuelve a ofrecerse |
| Día sin franja de atención configurada | Valor límite | Lista vacía |
| Fecha pasada | Valor límite inválido | Error de validación |
| Servicio dado de baja | Clase de equivalencia inválida (RF-07) | 404 |

**`tests/Feature/Turnos/ReservarTurnoTest.php`** (RF-10) — 6 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Horario libre | Camino feliz | Crea el turno como pendiente, con clienta/servicio/precio/horario correctos |
| Dos clientas piden el mismo horario a la vez | Condición de carrera | Solo la primera solicitud se concreta, la segunda recibe error de validación |
| Horario superpuesto parcialmente con un turno vigente | Clase de equivalencia inválida | Error de validación, no crea el turno |
| Horario de un turno cancelado | Postcondición (RF-12) | Se permite reservarlo de nuevo |
| Horario ya pasado | Valor límite inválido | Error de validación |
| Servicio dado de baja | Clase de equivalencia inválida (RF-07) | Error de validación |

**`tests/Feature/Turnos/FormularioReprogramarTurnoTest.php`** (RF-11) — 6 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Fecha actual del turno (sin query string) | Camino feliz | Ofrece los horarios libres de esa fecha, incluido el propio horario original (no se autobloquea) |
| Otra fecha por query string | Clase de equivalencia válida | Ofrece los horarios libres de la fecha consultada |
| Fecha del turno ya pasada (sin query string) | Caso borde | Ofrece la fecha de hoy en vez de la fecha vencida |
| Fecha pasada por query string | Valor límite inválido | Error de validación |
| Turno de otra clienta | Autorización | 403, no muestra el formulario |
| Usuario no autenticado | Clase de equivalencia inválida | Redirige a login |

**`tests/Feature/Turnos/ReprogramarTurnoTest.php`** (RF-11) — 7 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Horario libre, con anticipación suficiente | Camino feliz | Mueve el turno, conserva su estado |
| Nuevo horario solapado con el horario original del propio turno | Caso borde | No se autobloquea, se reprograma |
| Menos de 2 horas de anticipación respecto del horario original | Valor límite inválido | Rechazado, el turno no cambia |
| Exactamente 2 horas de anticipación | Valor límite válido | Aceptado |
| Horario ocupado por otra clienta | Clase de equivalencia inválida | Rechazado |
| Turno ya cancelado | Clase de equivalencia inválida | Rechazado |
| Turno de otra clienta | Autorización | 403, el turno no cambia |

**`tests/Feature/Turnos/CancelarTurnoTest.php`** (RF-12) — 5 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Turno pendiente, con anticipación suficiente | Camino feliz | Pasa a cancelado y el horario vuelve a estar libre |
| Turno confirmado | Clase de equivalencia válida | También se cancela |
| Menos de 2 horas de anticipación | Valor límite inválido | Rechazado, el turno sigue pendiente |
| Turno ya atendido | Clase de equivalencia inválida | Rechazado |
| Turno de otra clienta | Autorización | 403, el turno no cambia |

**`tests/Feature/Turnos/HistorialTurnosTest.php`** (RF-16) — 3 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Turnos propios, mezclados con los de otra clienta | Clase de equivalencia / aislamiento | Solo se listan los propios, del más reciente al más antiguo |
| Marca `puedeCancelar` según estado y anticipación | Regla derivada (RF-11/RF-12) | Coincide con la misma regla de 2 horas y de estado usada al cancelar |
| Usuario no autenticado | Clase de equivalencia inválida | Redirige a login |

### 2.5. Gestión de turnos por la administradora (RF-13)

**`tests/Feature/Admin/GestionTurnosTest.php`** — 17 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Confirmar un turno pendiente | Camino feliz | Pasa a confirmado |
| Confirmar un turno ya confirmado | Valor límite inválido (transición) | Rechazado, el turno no cambia |
| Confirmar — clienta sin permiso | Autorización | 403 |
| Confirmar — invitado | Autorización | Redirige a login |
| Marcar como atendido un turno confirmado | Camino feliz | Pasa a atendido |
| Marcar como atendido un turno todavía pendiente | Valor límite inválido (transición) | Rechazado, no se salta la confirmación |
| Cancelar un turno pendiente, con motivo | Camino feliz | Pasa a cancelado, guarda el motivo |
| Cancelar un turno confirmado, sin motivo | Clase de equivalencia válida (motivo opcional) | Pasa a cancelado |
| Cancelar un turno ya atendido | Clase de equivalencia inválida | Rechazado |
| Cancelar con menos de 2 horas de anticipación | Caso borde (a diferencia de RF-12) | Aceptado — la administradora no tiene esa restricción |
| Formulario de reprogramación: horarios libres | Camino feliz | Ofrece los horarios libres de la fecha, excluyendo el propio turno |
| Reprogramar a un horario libre | Camino feliz | Mueve el turno, conserva su estado |
| Reprogramar con menos de 2 horas de anticipación | Caso borde (a diferencia de RF-11) | Aceptado — la administradora no tiene esa restricción |
| Reprogramar a un horario ocupado por otra clienta | Clase de equivalencia inválida | Rechazado |
| Reprogramar un turno cancelado | Clase de equivalencia inválida | Rechazado |
| Reprogramar — clienta sin permiso | Autorización | 403 |

### 2.6. Agenda de la administradora agrupada por fecha (RF-14)

**`tests/Feature/Admin/AgendaTest.php`** — 6 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Semana actual, sin filtro | Camino feliz | Agrupa los turnos de lunes a domingo por fecha; excluye los de otra semana |
| Turno cancelado | Postcondición (RF-12/RF-13) | Se incluye en la agenda, sin ocultarlo, marcado como no accionable |
| Acciones según estado del turno | Regla derivada (RF-13) | Los flags `puedeConfirmar`/`puedeAtender`/`puedeCancelar`/`puedeReprogramar` coinciden con las transiciones válidas de `Turno::estaActivo()` |
| Rango `desde`/`hasta` explícito por query string | Clase de equivalencia válida | Agrupa solo los turnos de ese rango |
| Clienta sin permiso | Autorización | 403 |
| Usuario no autenticado | Clase de equivalencia inválida | Redirige a login |

### 2.7. Listado de clientas e historial (RF-15)

**`tests/Feature/Admin/ClientasTest.php`** — 8 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Listado de clientas registradas | Camino feliz | Devuelve id, nombre y apellido de cada clienta |
| Administradoras en la base de usuarios | Clase de equivalencia inválida (aislamiento por rol) | No aparecen en el listado de clientas |
| Historial de una clienta | Camino feliz | Lista sus turnos del más reciente al más antiguo |
| Turno cancelado en el historial | Postcondición (RF-12) | Se incluye, no se oculta |
| Historial de un usuario que no es clienta | Valor límite (id de administradora) | 404 |
| Clienta sin permiso — listado | Autorización | 403 |
| Clienta sin permiso — historial de otra clienta | Autorización | 403 |
| Usuario no autenticado | Clase de equivalencia inválida | Redirige a login |

### 2.8. Resumen de actividad del negocio (RF-17)

**`tests/Feature/Admin/ResumenTest.php`** — 7 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Sin rango explícito | Valor por defecto | Usa el mes actual (`desde` = primer día del mes, `hasta` = hoy) |
| Conteo de turnos por estado en el rango | Camino feliz | Cuenta pendientes/confirmados/atendidos/cancelados dentro del rango; excluye los de fuera |
| Servicios más solicitados | Camino feliz | Ordena por cantidad de turnos de forma descendente |
| Dos servicios distintos comparten nombre | Clase de equivalencia inválida (RF-04 permite reutilizar nombre de servicio desactivado) | Cada entrada trae su propio `servicio_id` y no mezcla sus conteos ni su cantidad |
| Ingreso estimado | Regla de negocio | Solo suma el precio de los turnos en estado atendido, excluye confirmados/cancelados |
| Clienta sin permiso | Autorización | 403 |
| Usuario no autenticado | Clase de equivalencia inválida | Redirige a login |

## 3. Cobertura de la suite

| Módulo | Archivo | Casos |
|---|---|---|
| Registro (RF-01) | `Auth/RegistroTest.php` | 3 |
| Login (RF-02) | `Auth/LoginTest.php` | 3 |
| Logout (RF-03) | `Auth/LogoutTest.php` | 2 |
| Alta de servicio (RF-04) | `Servicios/AltaServicioTest.php` | 8 |
| Edición de servicio (RF-05) | `Servicios/EditarServicioTest.php` | 13 |
| Baja de servicio (RF-06) | `Servicios/BajaServicioTest.php` | 6 |
| Catálogo de servicios (RF-07) | `Servicios/CatalogoServiciosTest.php` | 5 |
| Integración alta/edición → catálogo (RF-04/05/07) | `Servicios/CatalogoServicioIntegracionTest.php` | 2 |
| Disponibilidad horaria (RF-08) | `Disponibilidad/ConfigurarDisponibilidadTest.php` | 11 |
| Horarios disponibles para reservar (RF-09) | `Reserva/HorariosDisponiblesTest.php` | 6 |
| Reserva de turno (RF-10) | `Turnos/ReservarTurnoTest.php` | 6 |
| Formulario de reprogramación de turno (RF-11) | `Turnos/FormularioReprogramarTurnoTest.php` | 6 |
| Reprogramación de turno (RF-11) | `Turnos/ReprogramarTurnoTest.php` | 7 |
| Cancelación de turno (RF-12) | `Turnos/CancelarTurnoTest.php` | 5 |
| Historial propio de turnos (RF-16) | `Turnos/HistorialTurnosTest.php` | 3 |
| Gestión de turnos por la administradora (RF-13) | `Admin/GestionTurnosTest.php` | 17 |
| Agenda agrupada por fecha (RF-14) | `Admin/AgendaTest.php` | 6 |
| Listado de clientas e historial (RF-15) | `Admin/ClientasTest.php` | 8 |
| Resumen de actividad del negocio (RF-17) | `Admin/ResumenTest.php` | 7 |
| **Total** | 19 archivos | **124 casos** |

Además se mantienen, sin modificar, los `ExampleTest` por defecto de Laravel en
`tests/Feature/` y `tests/Unit/` (smoke tests de arranque de la aplicación), lo que da
**126 tests** en total.

Cada caso cubre, como mínimo, el camino feliz, un rechazo por rol incorrecto y un rechazo por
falta de autenticación — de forma que la autorización por rol (punto central del diseño,
ver [`roles-y-permisos.md`](./roles-y-permisos.md)) queda verificada en cada endpoint mutante.

## 4. Ejecución

### 4.1. Local

```bash
cd backend
php artisan test
```

### 4.2. Resultado de la última ejecución

Corrida del 26/10/2026, en local, con `php artisan test`, sobre `sprint5` ya actualizada con
las correcciones post-revisión (lock de fila entre clienta y administradora, agrupación de
"servicios más solicitados" por `servicio_id`, cálculo de "hoy" con componentes locales en
los 5 lugares donde se usaba, clave `:key` duplicada en el `v-for` del resumen):

```
Tests:      126 passed (612 assertions)
Duration:   217.97s
```

Los 126 tests incluyen los 124 casos de negocio descriptos en la sección 2 más los 2
`ExampleTest` por defecto de Laravel (smoke tests de arranque). Suite en verde, sin fallos ni
regresiones respecto de la corrida anterior (20/10/2026, 125 passed).

El único caso nuevo desde la corrida anterior es
`test_no_mezcla_servicios_distintos_que_comparten_nombre` (RF-17, sección 2.8), agregado como
regresión del fix de agrupación por `servicio_id`.

**Cambios sin cobertura automatizada:** el proyecto no tiene suite de tests de frontend (solo
PHPUnit sobre el backend). Los fixes de cálculo de "hoy" en `Admin/Turnos/Reprogramar.vue`,
`Turnos/Reprogramar.vue`, `Reserva/Horarios.vue` y `Servicios/Catalogo.vue` (commit `0f5a760`)
se verificaron con `npm run build` (compila sin errores) pero no tienen un test que ejercite el
valor de `:min` del selector de fecha ni el link de horarios en el navegador; queda como
pendiente de cobertura si se incorpora una suite de frontend (Vitest/Playwright) en un sprint
futuro.

### 4.3. Integración continua

Configurado en el Sprint 6 mediante GitHub Actions
(`.github/workflows/tests.yml`): en cada `push` y `pull_request` a cualquier rama, un job sobre
`ubuntu-latest` instala PHP 8.4 y las dependencias de Composer, genera el `APP_KEY`, instala las
dependencias de npm, compila los assets del frontend (`npm run build`) y corre
`php artisan test` (SQLite en memoria, igual que en local). El PR queda bloqueado para mergear
si la suite falla.

## 5. Registro de defectos

| # | Descripción | Detectado en | Estado |
|---|---|---|---|
| — | Sin defectos registrados hasta el momento. | — | — |

Los defectos que se detecten a partir de ahora se registran acá y, si ameritan seguimiento
propio, también como issue de GitHub con su ciclo de vida.

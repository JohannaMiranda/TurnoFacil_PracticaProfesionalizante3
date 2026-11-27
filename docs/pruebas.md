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
- **Alcance actual**: los módulos implementados a la fecha (Sprints 3 a 6): autenticación
  (RF-01 a RF-03), gestión de servicios (RF-04 a RF-07), disponibilidad horaria (RF-08), el
  flujo de reserva de la clienta — consulta de horarios, reserva, reprogramación, cancelación e
  historial propio (RF-09 a RF-12, RF-16) — y el panel de administración completo: gestión de
  turnos (RF-13: confirmar, marcar como atendido, cancelar y reprogramar cualquier turno),
  agenda agrupada por fecha (RF-14), listado de clientas e historial (RF-15) y resumen de
  actividad del negocio (RF-17). Se agrega, dentro del Sprint 6, la ampliación
  multi-profesional (sección 2.9): varias profesionales, catálogo con categorías y
  adicionales, combos (incluidos los mixtos atendidos por dos profesionales a la vez), chat
  interno y paneles propios por rol — ver el módulo nuevo en
  [`requerimientos.md`](./requerimientos.md).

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

### 2.9. Ampliación multi-profesional (Sprint 6)

**`tests/Feature/Admin/ProfesionalesTest.php`** (RF-M01, RF-M02, RF-M04, RF-M05) — 9 casos:
alta con especialidades y servicios; alta sin especialidades rechazada (valor límite); email
duplicado rechazado; edición reemplaza por completo especialidades/servicios; baja lógica; una
profesional dada de baja no aparece como elegible al reservar; listado completo (activas e
inactivas); clienta sin permiso; usuario no autenticado.

**`tests/Feature/Reserva/HorariosDisponiblesTest.php`** (RF-09, RF-D04) — 7 casos (+1 sobre la
base de Sprint 4): se agrega el rechazo de horarios en un día marcado `solo_combos`.

**`tests/Feature/Turnos/ReservarTurnoTest.php`** (RF-10, RF-R01 a RF-R05, RF-S03, RF-T01) — 10
casos (+4): elegir profesional explícita; "cualquiera disponible" asigna la primera libre;
rechazo si la profesional elegida no ofrece el servicio; precio/duración suman adicionales y
recargo de servicio ajeno; dos profesionales distintas pueden compartir el mismo horario
(RF-T01); a domicilio sin dirección rechazado.

**`tests/Feature/Combos/GestionCombosTest.php`** (RF-C01, RF-C02, RF-C05) — 7 casos: alta por
administradora y por profesional; mínimo 2 servicios; clienta sin permiso; edición recalcula
precio; baja lógica no afecta turnos ya reservados.

**`tests/Feature/Combos/ReservarComboTest.php`** (RF-C04) — 3 casos: solo se ofrecen horarios
de profesionales que ofrecen todos los servicios del combo; precio y duración fija (120 min);
combo dado de baja no admite reservas.

**`tests/Feature/Combos/ReservarComboMixtoTest.php`** (RF-C06, RF-D02, RF-D04) — 6 casos:
reserva con el par de profesionales libre (incluida la fila de `turno_servicio` por
profesional); segundo combo mixto superpuesto rechazado sin par libre; combo mixto en paralelo
con otra pareja distinta aceptado; día sin franja `permite_combo_mixto` rechazado; tres combos
de una sola categoría simultáneos con profesionales distintas; dos combos superpuestos con la
misma profesional rechazados.

**`tests/Feature/Chat/ChatTest.php`** (RF-CH01, RF-CH02) — 10 casos: historial visible para
administradora y profesional; envío de mensaje por cada rol; mensaje vacío rechazado; `403` a
una clienta (ver y escribir); invitado redirigido al login; indicador de no leídos cuenta los
mensajes de otras personas y se reinicia al visitar el chat; mensaje propio nunca cuenta como
no leído; el indicador es siempre 0 para una clienta.

**`tests/Feature/Profesional/AgendaTest.php`** (RF-P01, RF-P03, RF-P04) — 7 casos: agenda
semanal propia; no incluye turnos de otra profesional; incluye un turno de combo mixto donde
atiende la otra categoría; detalle con adicionales/a domicilio/precio; `403` a clienta y a
administradora; invitado redirigido al login.

**`tests/Feature/Profesional/GestionTurnosTest.php`** (RF-P02, RF-P04) — 16 casos: confirmar,
atender, cancelar y reprogramar turnos propios; `403` sobre cada acción cuando el turno es de
otra profesional; `403` a clienta y a administradora; sin anticipación mínima (a diferencia de
la clienta); la otra profesional de un combo mixto también puede gestionarlo.

**`tests/Feature/Admin/AgendaTest.php`** (RF-14, RF-A01, RF-A03) — 8 casos (+2): filtro por
profesional; filtro por la otra profesional de un combo mixto (visible aunque
`turnos.profesional_id` sea la compañera del par).

**`tests/Feature/Admin/ResumenTest.php`** (RF-17, RF-A02) — 9 casos (+2): desglose de cantidad
e ingreso estimado por profesional; un combo mixto se cuenta para las dos profesionales del
par.

## 3. Cobertura de la suite

> Esta sección cuenta los **tests por módulo**. El porcentaje de **líneas cubiertas** del
> backend (92,3 %) y del frontend (100 %) está en las secciones 4.5 y 4.4.

| Módulo | Archivo | Casos |
|---|---|---|
| Registro (RF-01) | `Auth/RegistroTest.php` | 3 |
| Login (RF-02) y límite de intentos | `Auth/LoginTest.php` | 5 |
| Logout (RF-03) | `Auth/LogoutTest.php` | 2 |
| Alta de servicio (RF-04, RF-S01, RF-S02, RF-S05) | `Servicios/AltaServicioTest.php` | 9 |
| Edición de servicio (RF-05) | `Servicios/EditarServicioTest.php` | 13 |
| Baja de servicio (RF-06) | `Servicios/BajaServicioTest.php` | 6 |
| Catálogo de servicios (RF-07) | `Servicios/CatalogoServiciosTest.php` | 5 |
| Integración alta/edición → catálogo (RF-04/05/07) | `Servicios/CatalogoServicioIntegracionTest.php` | 2 |
| Disponibilidad horaria (RF-08) | `Disponibilidad/ConfigurarDisponibilidadTest.php` | 11 |
| Horarios disponibles para reservar (RF-09, RF-D04) | `Reserva/HorariosDisponiblesTest.php` | 7 |
| Reserva de turno (RF-10, RF-R01 a RF-R05, RF-S03, RF-T01) | `Turnos/ReservarTurnoTest.php` | 10 |
| Formulario de reprogramación de turno (RF-11) | `Turnos/FormularioReprogramarTurnoTest.php` | 6 |
| Reprogramación de turno (RF-11, RF-C03) | `Turnos/ReprogramarTurnoTest.php` | 8 |
| Cancelación de turno (RF-12) | `Turnos/CancelarTurnoTest.php` | 5 |
| Historial propio de turnos (RF-16) | `Turnos/HistorialTurnosTest.php` | 3 |
| Gestión de turnos por la administradora (RF-13) | `Admin/GestionTurnosTest.php` | 17 |
| Agenda agrupada por fecha (RF-14, RF-A01, RF-A03) | `Admin/AgendaTest.php` | 8 |
| Listado de clientas e historial (RF-15) | `Admin/ClientasTest.php` | 8 |
| Resumen de actividad del negocio (RF-17, RF-A02) | `Admin/ResumenTest.php` | 9 |
| Profesionales — ABM (RF-M01, RF-M02, RF-M04, RF-M05) | `Admin/ProfesionalesTest.php` | 9 |
| Combos — ABM (RF-C01, RF-C02, RF-C05) | `Combos/GestionCombosTest.php` | 7 |
| Combos — reserva de una sola categoría (RF-C04) | `Combos/ReservarComboTest.php` | 3 |
| Combos — reserva de un combo mixto (RF-C06, RF-D02, RF-D04) | `Combos/ReservarComboMixtoTest.php` | 6 |
| Chat interno (RF-CH01, RF-CH02) | `Chat/ChatTest.php` | 10 |
| Agenda propia de la profesional (RF-P01, RF-P03, RF-P04) | `Profesional/AgendaTest.php` | 7 |
| Gestión de turnos propios por la profesional (RF-P02, RF-P04) | `Profesional/GestionTurnosTest.php` | 16 |
| **Total** | 27 archivos | **194 casos** |

Además se mantiene, sin modificar, el `ExampleTest` por defecto de Laravel en
`tests/Feature/` (smoke test de arranque de la aplicación), lo que daba **195 tests** al 07/11/2026. Los archivos agregados después, durante la estabilización del Sprint 6, se listan en la sección 3.1; la suite completa sumaba **316 tests** al 14/11/2026 (sección 4.2); al 25/11/2026 son **383**.

Cada caso cubre, como mínimo, el camino feliz, un rechazo por rol incorrecto y un rechazo por
falta de autenticación — de forma que la autorización por rol (punto central del diseño,
ver [`roles-y-permisos.md`](./roles-y-permisos.md)) queda verificada en cada endpoint mutante.

### 3.1. Archivos agregados durante la estabilización del Sprint 6 (08/11 al 12/11)

| Tema | Archivo | Qué verifica |
|---|---|---|
| Servicio ajeno (RF-R05) | `Turnos/ServicioAjenoTest.php` | Recargo fijo por servicio ajeno, retiro de otro salón y monto configurado. |
| Listado de gestión de servicios | `Servicios/GestionServiciosTest.php` | Acceso solo de la administradora; las bajas no aparecen. |
| Redirección de la bienvenida | `InicioTest.php` | Cada rol cae en su pantalla de inicio. |
| Temas por estación | `TemaEstacionTest.php`, `Unit/ContrasteTemasTest.php`, `Unit/SinColoresFijosTest.php`, `Unit/AnimacionesLivianasTest.php` | Detección de la estación, contraste WCAG AA de las 4 paletas, ausencia de colores fijos y animaciones livianas. |
| Fecha y hora simuladas | `FechaSimuladaTest.php`, `FechaSimuladaEscenariosTest.php`, `Unit/SinFechaDelDispositivoTest.php` | Modo `SIMULAR_FECHA`: apagado por defecto, rutas 404 con el modo apagado y escenarios con el horario real de los seeders. |
| Zona horaria | `ZonaHorariaTest.php` | La aplicación usa la hora argentina; 3 de sus 4 tests fallaban con UTC. |
| Reserva como servicio, Form Request y Policy | `Turnos/ReservaTurnoServiceTest.php`, `Unit/TurnoPolicyTest.php` | El controlador delega en `ReservaTurnoService` por inyección de dependencias; la validación corta antes de llamar al servicio; `TurnoPolicy` permite gestionar solo los turnos propios. |
| Observer de turnos | `Turnos/TurnoObserverTest.php` | Cada cambio de estado de un turno (confirmar, atender, cancelar) queda en el log con estado anterior, nuevo y usuaria; los cambios que no son de estado no se registran. |

Además se ampliaron `Servicios/CatalogoServiciosTest.php` (catálogo por categoría), `Admin/ResumenTest.php` (combos contados como combos), `Admin/GestionTurnosTest.php`, `Profesional/GestionTurnosTest.php` y `Disponibilidad/ConfigurarDisponibilidadTest.php`. Las cantidades por archivo de la tabla anterior corresponden al 07/11/2026; el total vigente es el de la sección 4.2.

## 4. Ejecución

### 4.1. Local

```bash
cd backend
php artisan test
```

### 4.2. Resultado de la última ejecución

Corrida del 07/11/2026, en local, con `php artisan test`, sobre `sprint-ampliacion` con las
ocho tareas de la ampliación multi-profesional ya mergeadas (modelo de datos, seeders, ABM de
profesionales y servicios, reserva con profesional/adicionales/domicilio/servicio ajeno,
combos, horario real con días "solo combos", combos mixtos, chat interno, panel propio de la
profesional, agenda/resumen filtrados por profesional):

```
Tests:      195 passed (1008 assertions)
Duration:   115.79s
```

Los 195 tests incluyen los 194 casos de negocio descriptos en la sección 2 (124 de los
Sprints 3 a 5, más 70 nuevos de la ampliación — sección 2.9, y algunos ajustes a casos ya
existentes como RF-09/RF-10/RF-11 para contemplar varias profesionales) más el `ExampleTest`
por defecto de Laravel. Suite en verde, sin fallos ni regresiones respecto de la corrida
previa a esta ampliación (126 passed, 612 assertions).

El caso más antiguo sin cambios desde la corrida del 26/10/2026 es
`test_no_mezcla_servicios_distintos_que_comparten_nombre` (RF-17, sección 2.8), agregado como
regresión del fix de agrupación por `servicio_id`.

**Cambios sin cobertura automatizada (al 14/11):** hasta ese momento el proyecto no tenía suite
de tests de frontend. Los fixes de cálculo de "hoy" en `Admin/Turnos/Reprogramar.vue`,
`Turnos/Reprogramar.vue`, `Reserva/Horarios.vue` y `Servicios/Catalogo.vue` (commit `0f5a760`)
se verificaron con `npm run build` (compila sin errores) pero no tienen un test que ejercite el
valor de `:min` del selector de fecha ni el link de horarios en el navegador. Esa suite se
incorporó después con Vitest (sección 4.4) y desde el 26/11/2026 cubre todas las páginas, incluidas
esas cuatro, por lo que este pendiente quedó cerrado.

Corrida del 14/11/2026, en local, con `php artisan test`, sobre `master` con el Sprint 6 completo
(ampliación multi-profesional, temas por estación, fecha simulada, zona horaria y estilos v2):

```
Tests:      316 passed (1640 assertions)
Duration:   31.22s
```

Suite en verde, sin fallos. La misma suite corre en CI: el último run sobre `master`
(12/11/2026, commit del PR #245) terminó en `success`, igual que el de la integración del
Sprint 6 (PR #194).

**Actualización del 19/11/2026:** tras la devolución de la demo (PR #261 a #281) la suite local pasa a **363 tests de PHP y 72 de Vitest**, todos en verde; se agregaron 19 tests del chat individual clienta–profesional.

**Actualización del 25/11/2026:** tras los cambios de arquitectura (Form Requests, Repository de turnos, servicios, Policies, composables y store de avisos) la suite pasa a **383 tests de PHP (1996 assertions) y 115 de Vitest**, todos en verde, también en la CI.

**Actualización del 26/11/2026:** con los PR #319 y #320 se agregaron pruebas para todas las páginas, el layout y `app.js`. La suite de Vitest pasa a **261 tests en 53 archivos**, todos en verde, con **100 % de cobertura** del frontend (sección 4.4).

### 4.3. Integración continua

Configurado en el Sprint 6 mediante GitHub Actions
(`.github/workflows/tests.yml`): en cada `push` y `pull_request` a cualquier rama, un job sobre
`ubuntu-latest` instala PHP 8.4 y las dependencias de Composer, genera el `APP_KEY`, instala las
dependencias de npm, compila los assets del frontend (`npm run build`), corre las pruebas del
frontend con cobertura (`npm run test:coverage`, Vitest) y corre `php artisan test --coverage` con PCOV (SQLite en
memoria, igual que en local). El PR queda bloqueado para mergear si alguna de las suites falla.

### 4.4. Pruebas del frontend (Vitest)

Suite de **261 tests** en 53 archivos de `backend/tests/js/`, con Vitest, `@vue/test-utils` y jsdom. Se
ejecuta con `npm test` (o `npm run test:coverage` para medir la cobertura con V8).

| Archivo | Qué verifica |
|---|---|
| `Stores/fechaEfectiva.test.js` | El store de Pinia de la fecha: arranque sin datos, sincronización con el servidor, reloj que avanza, simulación activa y reinicio al resincronizar. |
| `Stores/avisos.test.js` | El store de avisos: toma el flash del servidor, cada sincronización reemplaza la anterior y descartar oculta solo el aviso indicado. |
| `Composables/partesDeFecha.test.js` | Conversión a la zona horaria argentina, incluidos los límites del día (01:30 UTC es el día anterior en Argentina) y la medianoche. Cubre la clase de defecto de zona horaria hallada en el Sprint 6. |
| `Composables/useFechaEfectiva.test.js` | El composable expone el estado del store, se actualiza con las props de la página, y el reloj avanza cada segundo y se detiene al desmontar. |
| `Composables/formatoFechas.test.js`, `useFormulario.test.js` | Etiqueta de fecha, conversión a `aaaa-mm-dd` sin desfase de zona horaria y suma de días; envío del formulario con reinicio de campos al éxito o al terminar. |
| `Components/Boton.test.js`, `Input.test.js`, `Tarjeta.test.js` | Componentes base: props, variantes, eventos (`update:modelValue`, número vs. texto), accesibilidad (`aria-invalid`, `aria-describedby`) y reparto de atributos. |
| `Components/AvisosFlash.test.js` y los demás de `Components/` | Aviso de éxito y de error (con `role` y cierre), modal de confirmación, aviso sin turnos, ubicación, dirección a domicilio y botón de WhatsApp. |
| `Pages/Turnos/Historial.test.js` | Mis turnos: lista vacía, formato del precio, pagar, reprogramar y cancelar con confirmación previa. |
| `Pages/Combos/Index.test.js` | Combos: separación en activos y bajas, baja con confirmación, habilitar y el motivo cuando no se puede habilitar. |
| `Pages/Admin/Servicios/Index.test.js` | Servicios: agrupación por categoría, marca de adicional, estados vacíos y baja con confirmación. |
| `Pages/Profesional/Perfil.test.js` | Perfil de la profesional: datos de contacto, rubros, servicios y celular sin cargar. |
| `Pages/Reserva/Horarios.test.js` | Reserva de un servicio: horarios, elección y envío, precio y duración con adicionales y recargo, domicilio, aviso sin turnos y cambio de profesional. |
| Los demás de `Pages/` | Las 29 páginas: las de la administradora (profesionales, servicios, combos, agenda, disponibilidad, clientas, resumen, reprogramación), las de la profesional (agenda, perfil, reprogramación), las de la clienta (catálogo, reserva de servicios y combos, historial, reprogramación), acceso y registro, mensajes, chat interno y bienvenida. |
| `Layouts/AuthenticatedLayout.test.js`, `app.test.js` | Menú por rol (incluido el móvil), sección actual, contadores de no leídos, cierre de sesión y arranque de la aplicación. |
| `Components/CasosLimite.test.js`, `Pages/CasosLimite.test.js` | Casos límite: datos del negocio sin configurar, estados y días desconocidos, errores poco comunes del servidor, reservas sin profesional elegida y limpieza al desmontar. |

Las pruebas de páginas reemplazan `@inertiajs/vue3` y el layout por dobles
(`tests/js/ayudas/inertiaFalso.js`); no hay servidor ni navegador.

**Cobertura medida del frontend** (corrida local del 26/11/2026 sobre `master`, `npx vitest run --coverage`):

| Métrica | Cobertura |
|---|---|
| Sentencias | **100 %** (1011 de 1011) |
| Ramas | **100 %** (681 de 681) |
| Funciones | **100 %** (470 de 470) |
| Líneas | **100 %** (924 de 924) |

La cobertura abarca todo `resources/js`: stores, composables, componentes, layout, `app.js` y las 29 páginas.
Evolución del total de líneas: **6,8 %** el 18/11/2026, **13,9 %** y **33,4 %** el 25/11/2026 (antes y después de
las primeras pruebas de páginas) y **100 %** el 26/11/2026. En una PC con poca memoria conviene correr la suite
con `--maxWorkers=2`.

### 4.5. Cobertura de código del backend (PHP)

Desde el 18/11/2026 la CI ejecuta `php artisan test --coverage` con el driver **PCOV**, que mide
las **líneas ejecutadas** (no solo la cantidad de tests por módulo, como la sección 3). La medición
corresponde al código de `app/` (configurado en `phpunit.xml`) con la suite completa de **383
tests y 1996 assertions** (corrida de la CI del 25/11/2026).

**Cobertura total del backend: 92,3 %.**

| Parte | Cobertura |
|---|---|
| Enums, Policies (las cuatro), Observer, Form Requests (los 18), Repository de turnos, middlewares, `FechaSimulada` | 100 % |
| `ServicioService` | 100 % |
| `ReservaTurnoService` | 92,6 % |
| `MercadoPagoService`, `ProfesionalService`, `ComboService` | 88,2 %, 80,4 % y 74,5 % |
| `TurnoController`, `AdminTurnoController`, `AgendaController`, `ResumenController` y otros 9 controladores | 100 % |
| Modelos (`Turno` 95,7 %, `Usuario` 92,3 %, `Combo` 89,5 %, `Servicio` 81,8 %, `MensajeDirecto` 50,0 %) | entre 50 % y 100 % |
| `ServicioController`, `RegisteredUserController`, `ProfesionalController` | 82,1 %, 70,6 % y 65,0 % |
| **`ComboController`** | **41,3 %** (el punto más débil: faltan los caminos de listado, alta, edición y habilitar combos) |

**Dónde leerla:** en GitHub, pestaña *Actions* → el run de *Tests* del commit → job *Suite de PHPUnit* →
paso *Ejecutar la suite de tests (con cobertura de código)*; la línea final dice `Total: 92.3 %` y cada
clase muestra su porcentaje. Para volver a medirla en local: `php artisan test --coverage` en un entorno con
PCOV o Xdebug. La medición local no está disponible en la máquina de desarrollo (sin driver), por eso la
cifra proviene de la ejecución de la CI. La CI **no impone un porcentaje mínimo**: informa el valor en cada
corrida.

## 5. Registro de defectos

| # | Descripción | Detectado en | Estado |
|---|---|---|---|
| 1 | `Rule::exists()->where('columna', false)` no filtraba nada: Laravel serializa la regla como string y `(string) false` es `""`, no `"0"` — la comparación generada nunca matchea una columna boolean. | Rama `feature/profesionales-reserva`, al validar `servicio_id`/`adicionales` contra `es_adicional`. | Corregido (se pasa `0`/`1` en vez de `false`/`true`). |
| 2 | El modelo `TurnoServicio` no declaraba `$table`; Eloquent asumía `turno_servicios` (plural automático) pero la migración creó `turno_servicio` (singular). Cualquier reserva con adicionales fallaba silenciosamente, revirtiendo toda la transacción. | Rama `feature/profesionales-reserva`. | Corregido (`protected $table = 'turno_servicio';`). |
| 3 | Las pantallas de "elegir nuevo horario al reprogramar" (clienta y administradora) calculaban los horarios con la lógica de servicio suelto para cualquier turno, incluido uno de combo — nunca usaban la duración fija del combo ni respetaban un combo mixto. | Rama `feature/profesionales-combos` (rework de combos mixtos). | Corregido (`Turno::horariosLibresParaReprogramar()`, compartido por ambos controladores). |
| 4 | El ingreso estimado del Resumen de actividad sumaba `precio_servicio`, que desde la ampliación ya no es el precio real de un turno con adicionales, a domicilio o un combo (ese monto vive en `precio_total`). | Rama `feature/profesionales-agenda-resumen-admin`. | Corregido (suma `precio_total`). |

Los cuatro se detectaron durante el desarrollo de la ampliación multi-profesional (Sprint 6,
noviembre 2026), antes de llegar a producción — ver el detalle de cada uno en
[`decisiones.md`](./decisiones.md).

Los defectos que se detecten a partir de ahora se registran acá y, si ameritan seguimiento
propio, también como issue de GitHub con su ciclo de vida.

# Requerimientos del sistema

Este documento se actualiza cada vez que el docente, en su rol de cliente y Product
Owner, solicita agregar, eliminar o modificar un requerimiento (punto 1.11 del Acta
Acuerdo). Los roles mencionados se definen en detalle en
[`roles-y-permisos.md`](./roles-y-permisos.md).

## 1. Requerimientos funcionales (RF)

Cada RF incluye actor, disparador/precondición, resultado esperado, reglas de negocio
y validaciones, criterio de aceptación, prioridad (Alta / Media / Baja) y trazabilidad
al objetivo del proyecto (ver [`fundamentacion.md`](./fundamentacion.md)).

### Módulo: Cuentas y autenticación

#### RF-01 — Registro de clienta
- **Actor**: Clienta (no autenticada).
- **Disparador / precondición**: La persona accede al formulario de registro.
- **Resultado esperado**: Se crea una cuenta con rol Clienta a partir de nombre,
  apellido, email, teléfono y contraseña.
- **Reglas de negocio y validaciones**: el email debe ser único en el sistema; la
  contraseña debe tener un mínimo de 8 caracteres; todos los campos son obligatorios
  excepto el teléfono.
- **Criterio de aceptación**: al enviar el formulario con datos válidos, la cuenta
  queda creada, la clienta inicia sesión automáticamente y es redirigida a la pantalla
  de reserva de turnos. Si el email ya existe, se muestra un error sin crear la cuenta.
- **Prioridad**: Alta.
- **Trazabilidad**: habilita el flujo de reserva de turnos sin intervención manual de
  la profesional.

#### RF-02 — Inicio de sesión
- **Actor**: Clienta o Administradora.
- **Disparador / precondición**: El usuario ya tiene una cuenta creada.
- **Resultado esperado**: El sistema autentica al usuario y lo redirige a la vista
  correspondiente a su rol.
- **Reglas de negocio y validaciones**: máximo de intentos no limitado en esta
  versión; credenciales inválidas no revelan si el error es el email o la contraseña.
- **Criterio de aceptación**: con credenciales válidas se obtiene una sesión activa;
  con credenciales inválidas se muestra un mensaje de error genérico y no se otorga
  acceso.
- **Prioridad**: Alta.
- **Trazabilidad**: requisito base para la autorización por rol (RNF de seguridad).

#### RF-03 — Cierre de sesión
- **Actor**: Clienta o Administradora autenticada.
- **Disparador / precondición**: El usuario tiene una sesión activa.
- **Resultado esperado**: Se invalida la sesión/token y el usuario vuelve a la
  pantalla de inicio de sesión.
- **Reglas de negocio y validaciones**: tras el cierre de sesión, cualquier
  solicitud posterior con el token anterior es rechazada.
- **Criterio de aceptación**: luego de cerrar sesión, un intento de acceder a una
  vista protegida redirige al login.
- **Prioridad**: Media.
- **Trazabilidad**: resguardo de la información de clientas y del negocio.

#### RF-18 — Recuperación de contraseña
- **Actor**: Clienta o Administradora (usuario no autenticado que olvidó su
  contraseña).
- **Disparador / precondición**: El usuario solicita restablecer su contraseña
  desde la pantalla de inicio de sesión, ingresando su email.
- **Resultado esperado**: Si el email corresponde a una cuenta existente, se
  envía un correo con un enlace de restablecimiento de un solo uso; al
  utilizarlo, el usuario define una nueva contraseña y puede iniciar sesión
  con ella.
- **Reglas de negocio y validaciones**: el enlace expira a los 60 minutos de
  generado y es de un solo uso; la respuesta a la solicitud es la misma
  exista o no una cuenta con ese email, para no revelar si está registrado; la
  nueva contraseña debe cumplir el mismo mínimo de 8 caracteres que RF-01. Este
  envío de correo es una excepción puntual a la exclusión de notificaciones
  por email/SMS/WhatsApp del punto 4.2 de la fundamentación: es un correo
  transaccional de seguridad de la cuenta, no una notificación del estado de
  turnos del negocio. Para que la cuenta de la administradora (creada por
  seeder, ver `roles-y-permisos.md`) pueda recuperar su contraseña, su email
  debe sembrarse desde una variable de entorno real (`ADMIN_EMAIL` en
  `backend/.env`), no desde un valor de ejemplo fijo en el código.
- **Criterio de aceptación**: al usar un enlace válido y vigente, la
  contraseña queda actualizada y el usuario inicia sesión con ella; un enlace
  expirado o ya utilizado es rechazado con un mensaje claro, sin actualizar la
  contraseña.
- **Prioridad**: Media.
- **Trazabilidad**: evita que un olvido de contraseña deje sin acceso al
  sistema tanto a la clienta como a la administradora.

### Módulo: Servicios

#### RF-04 — Alta de servicio
- **Actor**: Administradora.
- **Disparador / precondición**: La administradora quiere sumar un servicio al
  catálogo (p. ej. "Esmaltado semipermanente").
- **Resultado esperado**: El servicio queda disponible para que las clientas lo
  seleccionen al reservar un turno.
- **Reglas de negocio y validaciones**: nombre obligatorio y único entre los
  servicios activos; duración estimada en minutos, entera y mayor a 0; precio
  numérico mayor o igual a 0.
- **Criterio de aceptación**: al guardar con datos válidos, el servicio aparece en
  el catálogo visible para las clientas; con datos inválidos se muestra el error
  correspondiente y no se crea el registro.
- **Prioridad**: Alta.
- **Trazabilidad**: sostiene la gestión del catálogo de servicios del emprendimiento.

#### RF-05 — Edición de servicio
- **Actor**: Administradora.
- **Disparador / precondición**: Existe al menos un servicio cargado.
- **Resultado esperado**: Se actualizan nombre, duración y/o precio del servicio.
- **Reglas de negocio y validaciones**: mismas validaciones que el alta (RF-04); un
  cambio de duración o precio no afecta a los turnos ya reservados con los valores
  anteriores.
- **Criterio de aceptación**: los turnos futuros ya reservados conservan el precio y
  la duración vigentes al momento de la reserva; el catálogo muestra los valores
  actualizados para nuevas reservas.
- **Prioridad**: Media.
- **Trazabilidad**: mantenimiento del catálogo ante cambios de precios o duración.

#### RF-06 — Baja lógica de servicio
- **Actor**: Administradora.
- **Disparador / precondición**: Un servicio deja de ofrecerse.
- **Resultado esperado**: El servicio deja de estar disponible para nuevas reservas,
  sin eliminar el historial de turnos que lo referencian.
- **Reglas de negocio y validaciones**: no se permite baja física (DELETE) de un
  servicio con turnos asociados; la baja es lógica (campo `activo`).
- **Criterio de aceptación**: un servicio dado de baja no aparece en el catálogo de
  reserva, pero sigue visible en el historial de turnos que ya lo usaron.
- **Prioridad**: Media.
- **Trazabilidad**: integridad del historial de turnos y clientas.

#### RF-07 — Consulta del catálogo de servicios
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta quiere reservar un turno.
- **Resultado esperado**: Se muestra el listado de servicios activos, con nombre,
  duración y precio.
- **Reglas de negocio y validaciones**: solo se listan servicios con `activo = true`.
- **Criterio de aceptación**: el listado mostrado a la clienta coincide con los
  servicios activos configurados por la administradora.
- **Prioridad**: Alta.
- **Trazabilidad**: paso previo obligatorio para la reserva de turnos (RF-10).

### Módulo: Disponibilidad y turnos

#### RF-08 — Configuración de disponibilidad horaria
- **Actor**: Administradora.
- **Disparador / precondición**: La profesional define o modifica los días y
  franjas horarias en que atiende.
- **Resultado esperado**: El sistema restringe la reserva de turnos a esos días y
  franjas.
- **Reglas de negocio y validaciones**: una franja debe tener hora de inicio menor
  a hora de fin; no pueden cargarse franjas superpuestas para el mismo día.
- **Criterio de aceptación**: al intentar reservar un turno fuera de la
  disponibilidad configurada, el sistema lo rechaza.
- **Prioridad**: Alta.
- **Trazabilidad**: base para evitar superposición de turnos (problema central del
  proyecto, ver fundamentación).

#### RF-09 — Consulta de horarios disponibles
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta seleccionó un servicio y quiere ver
  cuándo puede reservarlo.
- **Resultado esperado**: Se muestran los horarios libres, calculados a partir de
  la disponibilidad configurada (RF-08) menos los turnos ya ocupados y la duración
  del servicio elegido.
- **Reglas de negocio y validaciones**: un horario solo se ofrece si el bloque
  completo (inicio + duración del servicio) cabe dentro de una franja disponible sin
  solaparse con otro turno vigente.
- **Criterio de aceptación**: ningún horario ofrecido genera una superposición si la
  clienta lo reserva.
- **Prioridad**: Alta.
- **Trazabilidad**: núcleo del valor esperado para la clienta (fundamentación, punto 3).

#### RF-10 — Reserva de turno
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta eligió servicio, fecha y horario
  disponible.
- **Resultado esperado**: Se crea un turno en estado "pendiente", asociado a la
  clienta, al servicio y al horario elegido.
- **Reglas de negocio y validaciones**: el horario debe seguir disponible en el
  momento de confirmar (control de concurrencia: dos clientas no pueden reservar el
  mismo horario); no se permite reservar en el pasado.
- **Criterio de aceptación**: tras la reserva, el horario deja de ofrecerse a otras
  clientas; si dos solicitudes llegan simultáneamente para el mismo horario, solo una
  se concreta y la otra recibe un error de horario no disponible.
- **Prioridad**: Alta.
- **Trazabilidad**: funcionalidad principal del sistema.

#### RF-11 — Reprogramación de turno propio
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta tiene un turno propio en estado
  "pendiente" o "confirmado".
- **Resultado esperado**: El turno cambia a un nuevo horario disponible, sin perder
  el resto de sus datos.
- **Reglas de negocio y validaciones**: la reprogramación requiere una anticipación
  mínima de 2 horas respecto del horario original; el nuevo horario se valida con las
  mismas reglas que RF-09/RF-10.
- **Criterio de aceptación**: un intento de reprogramar con menos de 2 horas de
  anticipación es rechazado con un mensaje explicativo.
- **Prioridad**: Media.
- **Trazabilidad**: reduce el ausentismo y mejora la experiencia de la clienta.

#### RF-12 — Cancelación de turno propio
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta tiene un turno propio vigente.
- **Resultado esperado**: El turno pasa a estado "cancelado" y el horario vuelve a
  quedar disponible.
- **Reglas de negocio y validaciones**: misma anticipación mínima que RF-11 (2
  horas).
- **Criterio de aceptación**: al cancelar, el horario liberado aparece nuevamente
  como disponible para otras clientas.
- **Prioridad**: Media.
- **Trazabilidad**: mitiga el problema de ausentismo sin aviso (fundamentación,
  punto 1).

#### RF-13 — Gestión de turnos por la administradora
- **Actor**: Administradora.
- **Disparador / precondición**: Existen turnos pendientes o confirmados.
- **Resultado esperado**: La administradora puede confirmar un turno pendiente,
  reprogramarlo a un nuevo horario disponible, marcarlo como atendido una vez
  realizado, o cancelarlo (con motivo opcional), sobre cualquier turno del
  sistema.
- **Reglas de negocio y validaciones**: las transiciones de estado válidas son
  pendiente → confirmado → atendido, y pendiente/confirmado → cancelado; no se
  permite marcar como atendido un turno que no fue confirmado. A diferencia de
  RF-11, la reprogramación realizada por la administradora **no** está sujeta a
  la anticipación mínima de 2 horas (esa restricción aplica solo cuando
  reprograma la propia clienta); el nuevo horario sí se valida con las mismas
  reglas de disponibilidad que RF-09/RF-10.
- **Criterio de aceptación**: un intento de transición inválida (p. ej. de
  "cancelado" a "atendido") es rechazado por el sistema; una reprogramación
  hecha por la administradora se acepta sin importar la cercanía al horario
  original, siempre que el nuevo horario esté disponible.
- **Prioridad**: Alta.
- **Trazabilidad**: control operativo de la agenda por parte de la profesional.

#### RF-14 — Visualización de la agenda
- **Actor**: Administradora.
- **Disparador / precondición**: La administradora quiere ver su trabajo del
  día o de la semana.
- **Resultado esperado**: Vista de agenda con los turnos agrupados por fecha,
  mostrando clienta, servicio, horario y estado.
- **Reglas de negocio y validaciones**: los turnos cancelados se muestran
  diferenciados visualmente (no ocultos), para mantener trazabilidad.
- **Criterio de aceptación**: la agenda mostrada coincide en todo momento con el
  estado real de los turnos en la base de datos.
- **Prioridad**: Alta.
- **Trazabilidad**: da visibilidad operativa a la profesional (fundamentación,
  punto 3).

### Módulo: Clientas y reportes

#### RF-15 — Listado de clientas e historial
- **Actor**: Administradora.
- **Disparador / precondición**: La administradora quiere consultar el historial de
  una clienta.
- **Resultado esperado**: Listado de clientas registradas, con acceso al historial
  completo de turnos de cada una (fecha, servicio, estado).
- **Reglas de negocio y validaciones**: el historial incluye turnos en cualquier
  estado, ordenados de más reciente a más antiguo.
- **Criterio de aceptación**: el historial mostrado para una clienta coincide con
  la totalidad de sus turnos registrados en el sistema.
- **Prioridad**: Media.
- **Trazabilidad**: resuelve la pérdida de historial descripta en el problema
  (fundamentación, punto 1).

#### RF-16 — Historial propio de turnos
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta quiere ver sus turnos pasados y
  futuros.
- **Resultado esperado**: Listado de los turnos propios, con fecha, servicio y
  estado.
- **Reglas de negocio y validaciones**: una clienta solo puede ver sus propios
  turnos (autorización verificada en el servidor).
- **Criterio de aceptación**: un intento de acceder al historial de otra clienta
  mediante manipulación de la URL/ID devuelve `403 Forbidden`.
- **Prioridad**: Media.
- **Trazabilidad**: transparencia para la clienta sobre su propia actividad.

#### RF-17 — Resumen de actividad del negocio
- **Actor**: Administradora.
- **Disparador / precondición**: La administradora quiere conocer el desempeño de
  un período.
- **Resultado esperado**: Panel con cantidad de turnos por estado, servicios más
  solicitados e ingreso estimado (suma de precios de turnos atendidos) en un rango de
  fechas.
- **Reglas de negocio y validaciones**: el ingreso estimado solo considera turnos
  en estado "atendido".
- **Criterio de aceptación**: el total mostrado coincide con la suma de precios de
  los servicios de los turnos atendidos en el rango consultado.
- **Prioridad**: Baja.
- **Trazabilidad**: resuelve la falta de información del negocio (fundamentación,
  punto 1).

### Módulo: Ampliación multi-profesional (Sprint 6)

La usuaria, en su rol de dueña del negocio (no el docente como Product Owner),
pidió ampliar el sistema de una única profesional (la propia administradora)
a varias profesionales independientes, con categorías de servicio, catálogo
real, combos, un panel propio por profesional y un chat interno. Se
implementó dentro del Sprint 6, en una rama de integración propia
(`sprint-ampliacion`), asumiendo el riesgo de tiempo frente al alcance
oficial del sprint (CI/despliegue). El detalle de las decisiones de diseño y
los desvíos respecto del documento original de la usuaria está en
[`decisiones.md`](./decisiones.md).

**Nota sobre la numeración**: estos requerimientos usan un prefijo de letra
por sub-módulo (`RF-M` profesionales, `RF-S` catálogo, `RF-R` reserva,
`RF-T` turnos, `RF-D` disponibilidad, `RF-C` combos, `RF-CH` chat, `RF-P`
panel propio, `RF-A` agenda y resumen) en vez de continuar la numeración
plana RF-19 en adelante. Es la misma numeración que ya se usó, desde el
primer día de esta ampliación, en el código (comentarios de controladores y
modelos) y en el resto de la documentación técnica (`03_modelo_de_datos.md`,
`diseno-api.md`, `diseno-interfaz.md`, `roles-y-permisos.md`): renumerarla
ahora de forma plana habría significado tocar esas referencias en más de 20
archivos sin ningún beneficio real. La numeración interna de cada
sub-módulo no es necesariamente consecutiva: algunos números (RF-M03,
RF-S04, RF-R06, RF-R07, RF-T04, RF-T05) quedaron reservados en el documento
original de la usuaria para variantes que esta primera versión no llegó a
implementar.

#### RF-M01 — Alta de profesional
- **Actor**: Administradora.
- **Disparador / precondición**: La administradora suma una nueva
  profesional (manicurista y/o lashista) al negocio.
- **Resultado esperado**: Se crea, en una sola operación, un usuario con rol
  Profesional, sus especialidades (categorías que atiende) y los servicios
  del catálogo que ofrece.
- **Reglas de negocio y validaciones**: no existe una profesional sin
  usuario de acceso propio (es la misma fila de `usuarios`, con rol
  `profesional`); el email debe ser único en el sistema, igual que para
  RF-01.
- **Criterio de aceptación**: al guardar con datos válidos, la profesional
  aparece en el listado y puede iniciar sesión con las credenciales
  cargadas; con un email ya existente se rechaza sin crear el registro.
- **Prioridad**: Alta.
- **Trazabilidad**: habilita que el negocio opere con más de una
  profesional, el objetivo central de esta ampliación.

#### RF-M02 — Especialidades obligatorias al alta
- **Actor**: Administradora.
- **Disparador / precondición**: Se está dando de alta una profesional (RF-M01).
- **Resultado esperado**: La profesional queda asociada a al menos una
  categoría de servicio (uñas, pestañas y cejas, o ambas).
- **Reglas de negocio y validaciones**: el alta se rechaza si no se marca
  ninguna especialidad.
- **Criterio de aceptación**: un intento de alta sin especialidades
  devuelve un error de validación y no crea el registro.
- **Prioridad**: Alta.
- **Trazabilidad**: la categoría de la profesional es la base para filtrar
  qué servicios puede ofrecer y qué franjas de disponibilidad le
  corresponden (RF-D01).

#### RF-M04 — Baja lógica de profesional
- **Actor**: Administradora.
- **Disparador / precondición**: Una profesional deja de trabajar en el negocio.
- **Resultado esperado**: La profesional deja de estar disponible para
  nuevas reservas, sin perder su historial de turnos.
- **Reglas de negocio y validaciones**: la baja es lógica (`activo =
  false`), mismo criterio que RF-06 para servicios; nunca se borra la fila
  ni sus especialidades o servicios ofrecidos.
- **Criterio de aceptación**: una profesional dada de baja no aparece como
  opción al elegir profesional en la reserva, pero sus turnos pasados
  siguen visibles en la agenda y en el historial de la clienta.
- **Prioridad**: Media.
- **Trazabilidad**: integridad del historial ante la salida de una
  profesional del negocio (mismo principio que RF-06).

#### RF-M05 — Servicios que ofrece cada profesional
- **Actor**: Administradora.
- **Disparador / precondición**: Alta o edición de una profesional.
- **Resultado esperado**: Se define qué servicios del catálogo ofrece esa
  profesional en particular (no todas ofrecen lo mismo).
- **Reglas de negocio y validaciones**: la edición reemplaza por completo
  los servicios ofrecidos por los enviados (no es un agregado incremental).
- **Criterio de aceptación**: al reservar, solo se ofrecen como elegibles
  las profesionales que tienen ese servicio marcado.
- **Prioridad**: Alta.
- **Trazabilidad**: permite que cada profesional tenga su propio catálogo
  dentro del catálogo general del negocio.

#### RF-S01 — Categoría del servicio
- **Actor**: Administradora.
- **Disparador / precondición**: Alta o edición de un servicio (RF-04/RF-05).
- **Resultado esperado**: Cada servicio queda clasificado en una categoría
  (uñas, o pestañas y cejas).
- **Reglas de negocio y validaciones**: la categoría es obligatoria y
  determina qué profesionales pueden ofrecerlo (según sus especialidades,
  RF-M02) y en qué franja de disponibilidad entra (RF-D01).
- **Criterio de aceptación**: un servicio de una categoría no aparece como
  elegible para una profesional que no atiende esa categoría.
- **Prioridad**: Alta.
- **Trazabilidad**: base para separar el catálogo entre manicuristas y
  lashistas cuando una profesional no hace ambas cosas.

#### RF-S02 — Servicio adicional
- **Actor**: Administradora.
- **Disparador / precondición**: Alta o edición de un servicio.
- **Resultado esperado**: Un servicio puede marcarse como "adicional" (nail
  art, piedrería, retirado, a domicilio, etc.), para sumarse a un servicio
  principal en vez de reservarse solo.
- **Reglas de negocio y validaciones**: un servicio marcado como adicional
  no se ofrece como servicio principal al reservar (RF-10).
- **Criterio de aceptación**: el catálogo de servicios principales no
  incluye los marcados como adicionales.
- **Prioridad**: Media.
- **Trazabilidad**: refleja el catálogo real del negocio, donde varios
  servicios solo tienen sentido sumados a otro.

#### RF-S03 — Adicionales suman precio y duración
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta elige uno o más adicionales al
  reservar un servicio principal.
- **Resultado esperado**: El precio y la duración total del turno suman los
  del servicio principal más los de cada adicional elegido.
- **Reglas de negocio y validaciones**: la duración total (no solo la del
  servicio principal) es la que se valida contra la disponibilidad al
  confirmar la reserva.
- **Criterio de aceptación**: un turno con adicionales nunca se superpone
  con otro, aunque el bloque de tiempo real supere la duración del servicio
  principal solo.
- **Prioridad**: Alta.
- **Trazabilidad**: evita que un adicional "invisible" para el cálculo de
  horarios genere una superposición real.

#### RF-S05 — Duración como rango
- **Actor**: Administradora.
- **Disparador / precondición**: Alta o edición de un servicio.
- **Resultado esperado**: La duración del servicio se expresa como un rango
  (p. ej. "45 a 60 minutos"), no un único valor.
- **Reglas de negocio y validaciones**: la duración máxima no puede ser
  menor a la mínima; la agenda siempre bloquea el máximo del rango, para no
  arriesgar una superposición.
- **Criterio de aceptación**: un intento de guardar un servicio con
  duración máxima menor a la mínima se rechaza.
- **Prioridad**: Media.
- **Trazabilidad**: refleja que un mismo servicio no siempre tarda lo mismo
  (p. ej. según el largo de uña), sin arriesgar la precisión de la agenda.

#### RF-S06 — Registro de los adicionales de un turno
- **Actor**: Sistema.
- **Disparador / precondición**: Se reserva un turno con uno o más adicionales.
- **Resultado esperado**: Cada adicional queda registrado como una fila
  propia del turno, con el precio vigente al momento de la reserva.
- **Reglas de negocio y validaciones**: un cambio posterior en el precio
  del adicional no afecta turnos ya reservados (mismo principio que RF-05
  para el servicio principal).
- **Criterio de aceptación**: el precio de un adicional en un turno ya
  reservado no cambia aunque se edite su precio en el catálogo.
- **Prioridad**: Media.
- **Trazabilidad**: consistencia histórica de precios, igual que para el
  servicio principal.

#### RF-R01 — Elegir profesional al reservar
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta eligió un servicio y quiere
  reservarlo con una profesional en particular.
- **Resultado esperado**: Se muestran, como opciones, solo las
  profesionales activas que ofrecen ese servicio (RF-M05).
- **Reglas de negocio y validaciones**: una profesional dada de baja (RF-M04)
  nunca aparece como opción.
- **Criterio de aceptación**: el listado de profesionales elegibles
  coincide siempre con las que tienen ese servicio marcado y están activas.
- **Prioridad**: Alta.
- **Trazabilidad**: necesario desde que el negocio tiene más de una
  profesional (objetivo central de esta ampliación).

#### RF-R02 — "Cualquiera disponible"
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta no quiere elegir una
  profesional en particular.
- **Resultado esperado**: Se muestra la unión de los horarios libres de
  todas las profesionales elegibles; al confirmar, el sistema asigna la
  primera que esté libre en el horario exacto elegido.
- **Reglas de negocio y validaciones**: la asignación se prueba, en orden,
  dentro de la misma transacción con bloqueo (`lockForUpdate`), para que dos
  reservas concurrentes del mismo horario no asignen a la misma profesional
  dos veces.
- **Criterio de aceptación**: si una profesional deja de estar libre entre
  que se muestra el horario y se confirma la reserva, el sistema prueba con
  la siguiente candidata antes de rechazar el horario.
- **Prioridad**: Alta.
- **Trazabilidad**: evita que la clienta tenga que conocer de antemano la
  disponibilidad de cada profesional para poder reservar.

#### RF-R03 — La profesional elegida debe ofrecer el servicio
- **Actor**: Sistema.
- **Disparador / precondición**: La clienta elige una profesional
  específica al reservar.
- **Resultado esperado**: La reserva solo se concreta si esa profesional
  ofrece el servicio elegido.
- **Reglas de negocio y validaciones**: se valida en el servidor, no solo
  en la interfaz.
- **Criterio de aceptación**: un intento de reservar con una profesional
  que no ofrece el servicio (manipulando la solicitud) se rechaza.
- **Prioridad**: Alta.
- **Trazabilidad**: integridad de la asignación profesional-servicio
  definida en RF-M05.

#### RF-R04 — Reserva a domicilio
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta quiere que el servicio se
  realice en su domicilio en vez del local.
- **Resultado esperado**: El turno queda marcado como "a domicilio", con la
  dirección indicada.
- **Reglas de negocio y validaciones**: la dirección es obligatoria si se
  marca a domicilio.
- **Criterio de aceptación**: un turno a domicilio sin dirección se
  rechaza.
- **Prioridad**: Media.
- **Trazabilidad**: refleja una modalidad real del negocio, no contemplada
  en la primera versión del sistema.

#### RF-R05 — Servicio ajeno (recargo)
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta pide un servicio sobre un
  trabajo hecho previamente por otro salón ("servicio ajeno").
- **Resultado esperado**: Se suma un recargo fijo de $4.000 al precio del
  turno (mismo monto en ambas categorías del catálogo).
- **Reglas de negocio y validaciones**: la clienta solo indica si el turno
  es sobre un trabajo hecho en otro salón; no elige ni ajusta el monto. El
  recargo es un valor fijo que define el negocio (configurable con
  `RECARGO_SERVICIO_AJENO`, $4.000 por defecto) y lo aplica el servidor.
  Un retiro ("Retirado de semipermanente / kapping gel / soft gel") de un
  trabajo hecho por otra profesional u otro salón suma los dos precios: el
  del servicio de retiro más el recargo. Si el trabajo es del propio salón,
  solo se cobra el servicio de retiro.
- **Criterio de aceptación**: el precio total de un turno marcado como
  servicio ajeno incluye el recargo configurado, también cuando el servicio
  reservado es un retiro.
- **Prioridad**: Baja.
- **Trazabilidad**: refleja el mayor trabajo que implica corregir o
  retirar un servicio hecho en otro lugar.

#### RF-D01 — Disponibilidad por profesional y categoría
- **Actor**: Administradora.
- **Disparador / precondición**: Se configura el horario de atención de una
  profesional.
- **Resultado esperado**: Cada franja de disponibilidad pertenece a una
  única profesional y a una única categoría de servicio.
- **Reglas de negocio y validaciones**: mismas reglas de superposición que
  RF-08, ahora evaluadas por profesional (dos profesionales distintas sí
  pueden tener franjas superpuestas entre sí, RF-T01). La categoría de la
  franja tiene que ser una especialidad de la profesional. Solo la
  administradora carga las franjas: la profesional no configura sus propios
  horarios, se los informa a la administradora por el chat interno.
- **Criterio de aceptación**: la reserva de un servicio de una categoría
  solo ofrece horarios dentro de las franjas de esa categoría para esa
  profesional.
- **Prioridad**: Alta.
- **Trazabilidad**: base para que cada profesional tenga su propio horario
  real, distinto del de las demás.

#### RF-D02 — Franja que admite combo mixto
- **Actor**: Administradora.
- **Disparador / precondición**: Se configura el horario real de las
  profesionales.
- **Resultado esperado**: Una franja puede marcarse como habilitada para un
  combo mixto (uñas + pestañas y cejas a la vez, RF-C06).
- **Reglas de negocio y validaciones**: solo se ofrece un combo mixto en un
  horario donde las dos profesionales del par tengan, cada una, una franja
  marcada así.
- **Criterio de aceptación**: un combo mixto no se ofrece en un horario
  donde alguna de las dos profesionales no tenga esa franja habilitada.
- **Prioridad**: Media.
- **Trazabilidad**: necesario para que un combo mixto solo se ofrezca
  cuando de verdad hay dos profesionales disponibles a la vez.

#### RF-D03 — Horario real configurado por profesional
- **Actor**: Administradora (vía seeder, al desplegar el sistema por primera vez).
- **Disparador / precondición**: Se carga el horario real del negocio:
  lunes a sábado, dos turnos por día (8 a 12 y 14 a 20), con excepciones
  puntuales por profesional (p. ej. una profesional que no trabaja cierta
  mañana).
- **Resultado esperado**: El horario cargado coincide con el que realmente
  cumple cada profesional.
- **Reglas de negocio y validaciones**: ninguna franja cargada se superpone
  con otra de la misma profesional el mismo día.
- **Criterio de aceptación**: la disponibilidad ofrecida a las clientas
  coincide con el horario real informado por la usuaria.
- **Prioridad**: Alta.
- **Trazabilidad**: sin esto, el sistema ofrecería horarios que ninguna
  profesional cumple en la realidad.

#### RF-D04 — Días exclusivos para combos
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta quiere reservar en un día
  marcado como "solo combos" (lunes y miércoles, en el horario real).
- **Resultado esperado**: Ese día, solo se pueden reservar combos, nunca un
  servicio suelto.
- **Reglas de negocio y validaciones**: el lunes, exclusivamente combos
  mixtos (RF-C06, RF-D02); el miércoles, combos de una sola categoría.
- **Criterio de aceptación**: un intento de reservar un servicio suelto en
  un día "solo combos" se rechaza (no se ofrece ningún horario).
- **Prioridad**: Media.
- **Trazabilidad**: refleja un día de trabajo real donde el negocio
  prioriza los combos sobre los servicios sueltos.

#### RF-C01 — Gestión de combos
- **Actor**: Administradora o Profesional.
- **Disparador / precondición**: Se acuerda un combo nuevo (p. ej. por el
  chat interno, RF-CH01) y se carga al sistema.
- **Resultado esperado**: Se da de alta, edita o da de baja un combo
  (nombre y servicios que incluye).
- **Reglas de negocio y validaciones**: un combo requiere al menos 2
  servicios; a diferencia del resto del panel de gestión, tanto la
  administradora como cualquier profesional pueden gestionarlo.
- **Criterio de aceptación**: una clienta no puede crear, editar ni dar de
  baja un combo (`403`).
- **Prioridad**: Media.
- **Trazabilidad**: los combos los definen las profesionales en la
  práctica; la carga en el sistema no debe depender exclusivamente de la
  administradora.

#### RF-C02 — Precio y duración del combo
- **Actor**: Sistema.
- **Disparador / precondición**: Se da de alta o edita un combo.
- **Resultado esperado**: El precio se calcula automáticamente como la
  suma de sus servicios menos 20 %; la duración queda fija en 120 minutos.
- **Reglas de negocio y validaciones**: ni el precio ni la duración se
  reciben del cliente, se calculan en el servidor.
- **Criterio de aceptación**: el precio mostrado al confirmar un combo
  coincide siempre con el 80 % de la suma de sus servicios.
- **Prioridad**: Alta.
- **Trazabilidad**: evita inconsistencias entre lo que carga la
  administradora y el precio real cobrado.

#### RF-C03 — Duración fija del combo en la agenda
- **Actor**: Sistema.
- **Disparador / precondición**: Se reserva un combo.
- **Resultado esperado**: El turno bloquea 120 minutos de agenda, sin
  importar si la suma de las duraciones de sus servicios es menor.
- **Reglas de negocio y validaciones**: la duración fija se usa tanto para
  ofrecer horarios como para bloquear la agenda al confirmar.
- **Criterio de aceptación**: ningún turno de combo se superpone con otro,
  aunque sus servicios por separado duraran menos de 120 minutos.
- **Prioridad**: Alta.
- **Trazabilidad**: refleja que un combo real ocupa más tiempo de taller
  del que suman sus servicios por separado.

#### RF-C04 — Reserva de un combo
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta elige un combo en vez de un
  servicio suelto.
- **Resultado esperado**: Se ofrecen como elegibles solo las profesionales
  que ofrecen **todos** los servicios del combo (para uno de una sola
  categoría).
- **Reglas de negocio y validaciones**: no alcanza con que la profesional
  ofrezca alguno de los servicios; tiene que ofrecerlos todos.
- **Criterio de aceptación**: una profesional que ofrece solo uno de los
  servicios del combo no aparece como opción para reservarlo.
- **Prioridad**: Alta.
- **Trazabilidad**: un combo es una unidad propia, no una suma de
  reservas independientes.

#### RF-C05 — Baja lógica de un combo
- **Actor**: Administradora o Profesional.
- **Disparador / precondición**: Un combo deja de ofrecerse.
- **Resultado esperado**: El combo deja de estar disponible para nuevas
  reservas, sin afectar los turnos ya reservados con él.
- **Reglas de negocio y validaciones**: la baja es lógica; un turno ya
  reservado conserva su propio precio y duración, calculados al momento de
  la reserva.
- **Criterio de aceptación**: un combo dado de baja no aparece en el
  catálogo, pero los turnos que ya lo tenían reservado siguen visibles con
  sus datos originales.
- **Prioridad**: Media.
- **Trazabilidad**: mismo principio de integridad histórica que RF-05/RF-06.

#### RF-C06 — Combo mixto con dos profesionales a la vez
- **Actor**: Clienta.
- **Disparador / precondición**: La clienta reserva un combo que mezcla
  categorías (uñas + pestañas y cejas).
- **Resultado esperado**: El sistema asigna, sin que la clienta elija, un
  par de profesionales libres a la vez en ese horario — una por categoría —
  y bloquea la agenda de las dos.
- **Reglas de negocio y validaciones**: solo se ofrece en un horario donde
  las dos profesionales del par tengan una franja que admita combo mixto
  (RF-D02); las dos agendas se bloquean en el mismo orden dentro de la
  transacción, para no generar un conflicto cruzado con otra reserva
  concurrente.
- **Criterio de aceptación**: un segundo combo mixto que se superponga con
  uno ya reservado se rechaza si no queda ningún par de profesionales libre
  a la vez; cada profesional del par ve el turno en su propia agenda
  (RF-P01).
- **Prioridad**: Media.
- **Trazabilidad**: refleja cómo trabajan de verdad las profesionales un
  combo mixto, atendido por dos personas a la vez.

#### RF-CH01 — Chat interno
- **Actor**: Administradora o Profesional.
- **Disparador / precondición**: Se necesita acordar un combo o un precio
  antes de cargarlo al sistema.
- **Resultado esperado**: Un único grupo de chat, visible para la
  administradora y todas las profesionales, con el historial completo.
- **Reglas de negocio y validaciones**: una clienta nunca tiene acceso
  (`403`); el chat no modifica combos ni precios por sí mismo, son datos de
  referencia que se cargan a mano después de acordarlos ahí.
- **Criterio de aceptación**: un mensaje enviado por cualquiera de las
  participantes es visible para todas las demás, con autor y fecha/hora.
- **Prioridad**: Baja.
- **Trazabilidad**: reemplaza una coordinación informal (fuera del sistema)
  por un canal con historial, sin usar email/SMS/WhatsApp (ver
  `fundamentacion.md`, punto 4.2).

#### RF-CH02 — Indicador de mensajes no leídos
- **Actor**: Administradora o Profesional.
- **Disparador / precondición**: Alguien más escribió en el chat desde la
  última vez que esta usuaria lo visitó.
- **Resultado esperado**: Un indicador junto al link del chat, en cualquier
  pantalla, muestra la cantidad de mensajes nuevos de otras personas.
- **Reglas de negocio y validaciones**: los mensajes propios nunca cuentan
  como no leídos; el indicador se reinicia al visitar el chat.
- **Criterio de aceptación**: después de visitar el chat, el indicador
  vuelve a 0 hasta que llegue un mensaje nuevo de otra persona.
- **Prioridad**: Baja.
- **Trazabilidad**: es un indicador visual dentro del sistema, no una
  notificación por un canal externo (misma exclusión que el punto 4.2 de
  `fundamentacion.md`).

#### RF-CH03 — Chat individual entre clienta y profesional
- **Actor**: Clienta y Profesional.
- **Disparador / precondición**: la clienta quiere consultar algo a la profesional que elija; la profesional solo responde a clientas que ya le escribieron.
- **Resultado esperado**: una conversación por par clienta–profesional, con mensajes leídos ("Visto") y un contador de no leídos en el menú. La administradora no participa de este chat.
- **Reglas de negocio y validaciones**: la clienta solo escribe a profesionales activas; un par inválido responde 404; máximo 2000 caracteres.
- **Prioridad**: Media.
- **Trazabilidad**: devolución de la demo («agregar chats a clientes»); PR #275.

#### RF-W01 — Contacto y ubicación del local
- **Actor**: Clienta.
- **Resultado esperado**: botón de WhatsApp (número configurable con `NEGOCIO_WHATSAPP`), sección «Dónde estamos» con el mapa del local y, en la reserva a domicilio, vista previa de la dirección en el mapa.
- **Prioridad**: Media.
- **Trazabilidad**: devolución de la demo; PR #268 a #270.

#### RF-P01 — Agenda propia de la profesional
- **Actor**: Profesional.
- **Disparador / precondición**: La profesional quiere ver su trabajo del
  día o de la semana.
- **Resultado esperado**: Vista de agenda igual que RF-14, pero acotada a
  los turnos propios — incluidos los de un combo mixto (RF-C06) donde
  atiende la otra categoría, aunque el turno haya quedado técnicamente
  asociado a la otra profesional del par.
- **Reglas de negocio y validaciones**: nunca incluye turnos de otra
  profesional que no sea parte de un combo mixto compartido.
- **Criterio de aceptación**: la agenda de una profesional nunca muestra un
  turno que no le corresponde, y siempre muestra los de un combo mixto
  donde participa.
- **Prioridad**: Alta.
- **Trazabilidad**: da a cada profesional la misma visibilidad operativa
  que RF-14 le da a la administradora, sin exponerle el trabajo de las
  demás.

#### RF-P02 — Gestión de los turnos propios
- **Actor**: Profesional.
- **Disparador / precondición**: Existe un turno propio pendiente o
  confirmado.
- **Resultado esperado**: La profesional puede confirmar, reprogramar,
  marcar como atendido o cancelar un turno propio, con las mismas
  transiciones de estado que RF-13.
- **Reglas de negocio y validaciones**: igual que la administradora, no
  está sujeta a la anticipación mínima de 2 horas que sí aplica a la
  clienta (RF-11/RF-12).
- **Criterio de aceptación**: las mismas transiciones inválidas que
  rechaza RF-13 también se rechazan aquí.
- **Prioridad**: Alta.
- **Trazabilidad**: autonomía operativa de cada profesional sobre su
  propia agenda, sin depender de la administradora para cada gestión.

#### RF-P03 — Detalle del turno propio
- **Actor**: Profesional.
- **Disparador / precondición**: La profesional ve su agenda.
- **Resultado esperado**: Cada turno muestra la clienta, el servicio o
  combo, los adicionales, si es a domicilio (con la dirección) y el precio
  total.
- **Reglas de negocio y validaciones**: ninguna.
- **Criterio de aceptación**: el detalle mostrado coincide con los datos
  reales con los que se reservó el turno.
- **Prioridad**: Media.
- **Trazabilidad**: la profesional necesita ese detalle para presentarse a
  atender el turno sin tener que consultarlo con la administradora.

#### RF-P04 — Una profesional no accede a turnos ajenos
- **Actor**: Sistema.
- **Disparador / precondición**: Una profesional intenta confirmar,
  reprogramar, cancelar o atender un turno.
- **Resultado esperado**: La acción solo se permite si el turno le
  pertenece (como `profesional_id`, o como la otra categoría de un combo
  mixto, RF-C06).
- **Reglas de negocio y validaciones**: se valida en el servidor, no solo
  en la interfaz; ni siquiera la administradora puede usar estas rutas (no
  atiende turnos ella misma).
- **Criterio de aceptación**: un intento de gestionar el turno de otra
  profesional, manipulando la solicitud, devuelve `403`.
- **Prioridad**: Alta.
- **Trazabilidad**: mismo principio de autorización por titularidad que
  RF-16 aplica para la clienta.

#### RF-A01 — Ver la agenda de todas las profesionales
- **Actor**: Administradora.
- **Disparador / precondición**: La administradora abre la Agenda (RF-14).
- **Resultado esperado**: Por defecto, ve los turnos de todas las
  profesionales mezclados, igual que antes de esta ampliación.
- **Reglas de negocio y validaciones**: ninguna adicional a RF-14.
- **Criterio de aceptación**: sin filtro aplicado, la agenda muestra los
  turnos de todas las profesionales activas e inactivas.
- **Prioridad**: Alta.
- **Trazabilidad**: extiende RF-14 al escenario de varias profesionales sin
  perder la vista consolidada.

#### RF-A02 — Resumen desglosado por profesional
- **Actor**: Administradora.
- **Disparador / precondición**: La administradora consulta el Resumen de
  actividad (RF-17) con varias profesionales activas.
- **Resultado esperado**: Además de las métricas generales, se muestra la
  cantidad de turnos e ingreso estimado de cada profesional en el rango
  consultado.
- **Reglas de negocio y validaciones**: un turno de combo mixto (RF-C06)
  cuenta para las dos profesionales del par, no solo para la que quedó
  asociada en la columna `profesional_id`.
- **Criterio de aceptación**: la suma de los turnos de cada profesional
  por separado es consistente con el total general del período (salvo los
  combos mixtos, que se cuentan dos veces, una por profesional).
- **Prioridad**: Media.
- **Trazabilidad**: la administradora necesita esta información para medir
  la carga de trabajo y el rendimiento de cada profesional.

#### RF-A03 — Filtrar la agenda por profesional
- **Actor**: Administradora.
- **Disparador / precondición**: La administradora quiere ver solo los
  turnos de una profesional en particular.
- **Resultado esperado**: La agenda se acota a los turnos de esa
  profesional — incluidos los de un combo mixto donde atiende la otra
  categoría (mismo criterio que RF-P01).
- **Reglas de negocio y validaciones**: el filtro solo ofrece profesionales
  activas.
- **Criterio de aceptación**: con el filtro aplicado, la agenda no muestra
  ningún turno que no corresponda a esa profesional.
- **Prioridad**: Media.
- **Trazabilidad**: agiliza la revisión del trabajo de una profesional en
  particular sin tener que leer toda la agenda general.

## 2. Requerimientos no funcionales (RNF)

| # | Categoría | Requerimiento | Métrica / valor objetivo |
|---|---|---|---|
| RNF-01 | Seguridad | Las contraseñas se almacenan con hash (nunca en texto plano). | 100 % de las credenciales con hash bcrypt/argon2. |
| RNF-02 | Seguridad | Todo endpoint que exponga datos de un usuario valida la autorización por rol y por titularidad del recurso en el servidor. | 0 endpoints sin verificación de rol/propiedad sobre datos sensibles. |
| RNF-03 | Seguridad | Las entradas del usuario se validan y sanitizan en el backend para prevenir inyección SQL y XSS. | 100 % de los endpoints con validación de entrada mediante reglas del framework. |
| RNF-04 | Rendimiento | Los endpoints de consulta (catálogo, disponibilidad, agenda) responden en un tiempo razonable con el volumen de datos de prueba. | Tiempo de respuesta ≤ 500 ms en entorno local con datos de prueba (~200 turnos). |
| RNF-05 | Usabilidad | La interfaz se adapta a pantallas de escritorio y de celular. | Diseño responsivo verificado en al menos 2 anchos de viewport (≥1024 px y ≤480 px). |
| RNF-06 | Usabilidad | El sistema brinda retroalimentación visual ante toda acción (carga, éxito, error). | 100 % de las acciones de alta/baja/modificación con estado de carga y mensaje de resultado. |
| RNF-07 | Compatibilidad | La aplicación funciona en los navegadores de uso más extendido. | Verificación funcional en Chrome y Firefox (últimas versiones estables). |
| RNF-08 | Mantenibilidad | El código del backend separa responsabilidades entre presentación (controladores), lógica de negocio y acceso a datos. | Ausencia de lógica de negocio directamente en controladores HTTP; uso de una capa de servicios/modelos. |
| RNF-09 | Despliegue | La aplicación puede levantarse en un entorno limpio siguiendo `docs/instalacion.md`, sin pasos no documentados. | Instalación reproducible en un entorno nuevo en ≤ 15 minutos siguiendo la guía. |
| RNF-10 | Confiabilidad | Ante un error del servidor, el usuario recibe un mensaje claro y no una pantalla en blanco o un error técnico crudo. | 100 % de los errores 4xx/5xx manejados con un mensaje comprensible en la interfaz. |

## 3. Historial de cambios de alcance

Los ajustes de alcance solicitados por el docente en su rol de Product Owner (punto
1.11 del Acta Acuerdo) se registran aquí a medida que se produzcan.

| Fecha | Cambio solicitado | Origen |
|---|---|---|
| 07/11/2026 | Ampliación multi-profesional (módulo nuevo, sección 1): de una única profesional a varias, con categorías, catálogo real, combos, chat interno y panel propio. | Usuaria (dueña del negocio, revisión y mejora propia — no un pedido del docente como Product Owner; se documenta igual aquí para que el alcance real del sistema quede trazado). |
| 08/11/2026 | RF-R05: la clienta ya no carga el monto del recargo por servicio ajeno; solo marca la opción y el sistema aplica un recargo fijo configurable. | Usuaria (prueba local del sistema). |
| 08/11/2026 | RF-D01: la pantalla de disponibilidad pasa a cargar franjas por profesional y categoría (antes las guardaba a nombre de la administradora y no tenían efecto en las reservas). Solo la administradora carga horarios; la profesional se los pide por el chat. | Usuaria (prueba local del sistema). |
| 18/11/2026 | RF-CH03 y RF-W01: chat individual clienta–profesional, WhatsApp y mapa; además, combos Activos/Bajas, alta de profesional con celular, franjas horarias editables, aviso sin turnos y precios en formato argentino. Mercado Pago queda pendiente. | Docente (devolución de la demo). |

## 4. Estado del documento

Documento revisado y cerrado como entregable del **Sprint 1** (24/08 – 07/09):
relevamiento de requerimientos funcionales y no funcionales. Los roles referenciados
en cada RF se detallan en [`roles-y-permisos.md`](./roles-y-permisos.md). El módulo
"Ampliación multi-profesional" (Sprint 6) se agregó el 07/11/2026, una vez
implementado y validado en la rama `sprint-ampliacion` — ver
[`decisiones.md`](./decisiones.md) para el detalle de cada tarea.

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
| — | Sin cambios registrados hasta el momento. | — |

## 4. Estado del documento

Documento revisado y cerrado como entregable del **Sprint 1** (24/08 – 07/09):
relevamiento de requerimientos funcionales y no funcionales. Los roles referenciados
en cada RF se detallan en [`roles-y-permisos.md`](./roles-y-permisos.md).

# Fundamentación del proyecto

## 1. Problema

Los emprendimientos unipersonales de manicura y estética de uñas —muy comunes como
actividad independiente— gestionan hoy sus turnos de forma manual: agendas en papel,
cuadernos, o listas de WhatsApp con las clientas. Esta modalidad genera problemas
recurrentes:

- **Superposición de turnos**: al no existir una vista centralizada de la agenda, es fácil
  anotar dos clientas en el mismo horario.
- **Pérdida de historial**: no queda registro simple de qué servicio se le hizo a cada
  clienta, cuándo fue su última visita, ni sus preferencias (color, tipo de esmaltado,
  alergias).
- **Tiempo administrativo no remunerado**: la profesional dedica tiempo fuera de horario
  de atención a coordinar turnos por mensajes de texto, uno por uno.
- **Ausentismo sin aviso**: al no haber un canal formal de confirmación/cancelación, las
  inasistencias sin aviso previo son frecuentes y le hacen perder tiempo productivo a la
  profesional.
- **Falta de información del negocio**: sin registro digital, es difícil saber cuántos
  turnos se atendieron en un período, qué servicios son los más solicitados o cuáles son
  los ingresos estimados por turnos confirmados.

## 2. Usuarios destinatarios

El sistema está pensado para un emprendimiento de manicura de pequeña escala,
gestionado por una única profesional (la administradora del negocio), con dos perfiles
de usuario:

- **La profesional / administradora del emprendimiento**: dueña del negocio, responsable
  de definir los servicios que ofrece, gestionar su disponibilidad horaria y administrar
  los turnos y las clientas.
- **Las clientas**: personas que solicitan turnos para recibir un servicio de manicura o
  pedicura, consultan la disponibilidad y pueden ver su propio historial de turnos.

## 3. Valor esperado

Para la profesional, TurnoFácil debe reducir el tiempo administrativo dedicado a
coordinar turnos manualmente, evitar superposiciones de agenda, dar visibilidad sobre la
actividad del negocio (turnos por período, servicios más solicitados) y mantener un
historial de clientas accesible. Para las clientas, debe ofrecer una forma simple de ver
la disponibilidad real de la profesional y reservar un turno sin depender de un
intercambio de mensajes uno a uno.

## 4. Alcance

### 4.1. Incluye (alcance del Proyecto Integrador Final)

- Gestión de servicios ofrecidos por el emprendimiento (alta, edición, baja lógica),
  con duración estimada y precio.
- Gestión de la disponibilidad horaria de la profesional (días y franjas en que atiende).
- Reserva, reprogramación y cancelación de turnos, con validación de disponibilidad
  para evitar superposiciones.
- Gestión de clientas: alta de datos de contacto y consulta de su historial de turnos.
- Autenticación y autorización diferenciada por rol (profesional / clienta).
- Panel de la profesional con la agenda del día/semana y un resumen básico de
  actividad (turnos por estado, por servicio).
- Notificación en la aplicación (feedback visual) del estado de cada turno
  (pendiente, confirmado, cancelado, atendido).

### 4.2. No incluye (fuera del alcance de esta entrega)

- Pasarela de pago o cobro en línea de los turnos.
- Envío de notificaciones del estado de los turnos por correo electrónico, SMS o
  WhatsApp (queda como mejora futura; en esta versión el estado del turno se
  consulta dentro de la aplicación). Se exceptúa de esta exclusión el envío de un
  único correo transaccional para la recuperación de contraseña (ver
  [`requerimientos.md`, RF-18](./requerimientos.md#rf-18--recuperación-de-contraseña)),
  que es un mecanismo de seguridad de la cuenta y no un sistema de notificaciones
  del negocio.
- Gestión de múltiples profesionales o sucursales (el sistema está pensado para una
  única profesional).
- Aplicación móvil nativa (la interfaz web responsiva cubre el uso desde celular).
- Facturación o gestión contable/impositiva.

## 5. Fundamentación de la elección

Se eligió este proyecto por tratarse de un problema real y verosímil, de alcance
acotado y abordable en el período de la Parte B (cuatro sprints de desarrollo), que
permite poner en juego la totalidad de las competencias exigidas por el dispositivo:
modelo de datos con relaciones no triviales (servicios, disponibilidad, turnos,
clientas), autenticación y autorización por al menos dos roles con permisos
diferenciados, una API propia consumida por un frontend con navegación distinta según
el rol, y reglas de negocio concretas y testeables (evitar superposición de turnos,
validar disponibilidad).

## 6. Estado del documento

Documento revisado y cerrado como entregable del **Sprint 1** (24/08 – 07/09):
elección y fundamentación del proyecto. Cambios posteriores de alcance quedan
registrados en el historial de cambios de [`requerimientos.md`](./requerimientos.md).

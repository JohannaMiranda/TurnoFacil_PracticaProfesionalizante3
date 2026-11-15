# Manual de usuario de TurnoFácil

TurnoFácil es una aplicación web para reservar y administrar turnos de servicios de
belleza (uñas, pestañas y cejas). Este manual explica cómo usarla según tu rol. Si
buscás la documentación técnica (instalación, arquitectura, API), consultá el
[`README`](./README.md) de esta carpeta.

**Dirección de la aplicación desplegada:** <http://149.34.224.89:8084>

## 1. Roles

La aplicación tiene tres tipos de usuaria y cada una ve solamente las pantallas que le
corresponden.

| Rol | Qué hace | Cómo obtiene su cuenta |
|---|---|---|
| **Clienta** | Reserva, reprograma y cancela sus turnos. | Se registra ella misma. |
| **Profesional** | Atiende turnos y gestiona su propia agenda. | La crea la administradora. |
| **Administradora** | Gestiona el negocio completo: servicios, profesionales, agenda general y resumen. | Se crea al desplegar el sistema. |

Para el detalle de permisos de cada rol, ver [`roles-y-permisos.md`](./roles-y-permisos.md).

## 2. Primeros pasos (todas las usuarias)

### 2.1 Pantalla de inicio

Al entrar a la dirección de la aplicación se ve la pantalla de inicio. Desde ahí podés
registrarte o iniciar sesión. El aspecto visual (colores) cambia solo según la estación
del año.

![Pantalla de inicio](./capturas/00-inicio.png)

### 2.2 Registrarse (solo clientas)

1. Hacé clic en **Registrarse**.
2. Completá tus datos de contacto y una contraseña.
3. Enviá el formulario. Al terminar quedás con la sesión iniciada.

![Formulario de registro](./capturas/02-registro.png)

Las profesionales y la administradora **no** se registran: sus cuentas las crea la
administradora o el sistema.

### 2.3 Iniciar y cerrar sesión

1. Hacé clic en **Iniciar sesión** e ingresá tu email y contraseña.
2. Según tu rol, el menú muestra distintas opciones.

![Pantalla de inicio de sesión](./capturas/01-login.png)
3. Para salir, usá **Cerrar sesión** en el menú.

## 3. Manual de la clienta

### 3.1 Ver el catálogo de servicios

En **Catálogo** primero elegís la categoría (Uñas o Pestañas y cejas) y después ves los
servicios disponibles, con su precio y duración. También se ofrecen **combos** (varios servicios juntos) y **adicionales**
(por ejemplo nail art, piedrería o retirado) que se suman a un servicio principal.

![Catálogo: elección de categoría](./capturas/03-clienta-categorias.png)

![Catálogo: servicios de la categoría](./capturas/04-clienta-catalogo.png)

### 3.2 Reservar un turno

1. En el **Catálogo**, elegí la categoría y después el servicio (o el combo) que querés.
2. Elegí la **profesional** que va a atenderte. Se muestra su disponibilidad.
3. Si querés, sumá uno o más **adicionales**. El precio y la duración total se
   actualizan solos.
4. Elegí un **día y horario** entre los libres.
5. Confirmá la reserva.

Al elegir un horario, la pantalla te avisa que el turno quedó reservado y pendiente de
confirmación.

![Elección de profesional, fecha, adicionales y horario](./capturas/05-clienta-elegir-horario.png)

![Aviso de turno reservado](./capturas/06-clienta-reserva-confirmada.png)

El turno queda en estado **Pendiente** hasta que la profesional o la administradora lo
confirmen. El sistema no permite reservar un horario que se superponga con otro turno.

### 3.3 Ver mis turnos

En **Mis turnos** ves tu historial: turnos futuros y pasados, con su estado, precio y los
botones para reprogramar o cancelar. Los estados posibles son:

![Historial de turnos de la clienta](./capturas/07-clienta-mis-turnos.png)


| Estado | Significado |
|---|---|
| Pendiente | Reservado, a la espera de confirmación. |
| Confirmado | Confirmado por la profesional o la administradora. |
| Atendido | El servicio ya se realizó. |
| Cancelado | El turno fue cancelado. |

### 3.4 Reprogramar un turno

1. En **Mis turnos**, elegí el turno y hacé clic en **Reprogramar**.
2. Seleccioná un nuevo día y horario libre.
3. Confirmá el cambio.

![Reprogramación de un turno](./capturas/08-clienta-reprogramar.png)

Solo podés reprogramar tus propios turnos y **con al menos 2 horas de anticipación**
respecto del horario original. Si falta menos, el sistema rechaza el cambio y explica el
motivo.

### 3.5 Cancelar un turno

En **Mis turnos**, elegí el turno y hacé clic en **Cancelar**. Rige la misma
anticipación mínima de 2 horas. El horario queda libre para otras clientas.

## 4. Manual de la profesional

### 4.1 Mi agenda

En **Mi agenda** ves tus turnos por día y por semana, con el detalle de cada uno:
clienta, servicios, adicionales, domicilio y precio. Solo ves tus propios turnos. Podés
moverte entre semanas con los botones **Semana anterior** y **Semana siguiente**.

![Agenda de la profesional](./capturas/20-profesional-agenda.png)

### 4.2 Gestionar un turno

Sobre cada turno propio podés:

- **Confirmar** un turno pendiente.
- **Marcar como atendido** cuando realizaste el servicio.
- **Reprogramar** a otro horario libre (elegís la nueva fecha y hora).
- **Cancelar** el turno.

Un turno ya atendido o cancelado no admite más cambios.

### 4.3 Combos

Desde **Combos** podés crear, editar y eliminar combos (conjuntos de servicios con un
precio propio).

![Gestión de combos](./capturas/21-profesional-combos.png)

### 4.4 Chat interno

En **Chat** te comunicás con la administradora y con las demás profesionales. Las
clientas no tienen acceso al chat.

![Chat interno](./capturas/22-profesional-chat.png)

## 5. Manual de la administradora

### 5.1 Catálogo de servicios

En **Servicios** (menú de la administradora) podés:

- **Crear** un servicio nuevo: nombre, categoría, precio y duración. Podés marcarlo como
  **adicional** para que se sume a otros servicios.
- **Editar** un servicio existente.
- **Eliminar** un servicio. Es una baja lógica: deja de ofrecerse, pero los turnos
  históricos que lo usaron se conservan.

![Gestión de servicios](./capturas/10-admin-servicios.png)

![Alta de un servicio](./capturas/11-admin-servicio-nuevo.png)

### 5.2 Combos

Igual que las profesionales, podés crear y editar combos desde **Combos**.

### 5.3 Profesionales

En **Profesionales** podés dar de alta, editar y dar de baja a las profesionales. Al
crear una profesional se define:

- Sus datos y su usuario de acceso (el email tiene que ser real).
- Sus **especialidades** (uñas, pestañas y cejas, o ambas).
- Los **servicios del catálogo** que ofrece.

![Listado de profesionales](./capturas/12-admin-profesionales.png)

![Alta de una profesional](./capturas/13-admin-profesional-nueva.png)

### 5.4 Disponibilidad horaria

En **Disponibilidad** definís los días y franjas horarias en que se pueden reservar
turnos. Podés agregar franjas nuevas y quitar las que ya no corresponden. Las clientas
solo ven como libres los horarios que cargues acá y que no estén ocupados.

![Disponibilidad horaria](./capturas/14-admin-disponibilidad.png)

### 5.5 Agenda general

En **Agenda** ves los turnos de **todas** las profesionales, y podés filtrar por una en
particular. Sobre cualquier turno podés confirmar, marcar como atendido, reprogramar o
cancelar.

![Agenda general](./capturas/15-admin-agenda.png)

### 5.6 Clientas

En **Clientas** ves el listado completo y, al abrir una, su historial de turnos.

![Listado de clientas](./capturas/16-admin-clientas.png)

![Historial de una clienta](./capturas/16b-admin-clienta-historial.png)

### 5.7 Resumen de actividad

En **Resumen** se muestra la actividad del negocio: turnos por estado, por servicio, por
profesional y por período, junto con el ingreso estimado. Se puede cambiar el rango de fechas.

![Resumen de actividad](./capturas/17-admin-resumen.png)

### 5.8 Chat interno

Podés leer y escribir en el chat con las profesionales.

![Chat de la administradora](./capturas/19-admin-chat.png)

## 6. Modo de fecha simulada (solo para la demo)

Para la presentación existe un selector de **fecha y hora simuladas** que permite probar
el flujo sin esperar a que llegue el día. Solo aparece si el sistema fue configurado
para eso y **no está activo en el uso normal**. La guía completa está en
[`fecha-simulada.md`](./fecha-simulada.md).

## 7. Preguntas frecuentes

**No puedo reprogramar ni cancelar mi turno.**
Faltan menos de 2 horas para el horario original, o el turno ya fue atendido o
cancelado. Comunicate con el local.

**No veo un horario que esperaba.**
Ese horario ya está ocupado, o la profesional elegida no tiene disponibilidad cargada
ese día. Probá con otra profesional u otro día.

**Veo un mensaje de acceso denegado.**
Estás intentando entrar a una pantalla reservada a otro rol, por ejemplo una clienta al
chat o a la administración.

**Olvidé mi contraseña.**
En esta versión no hay una pantalla para recuperarla por sí misma. Pedile a la
administradora que te ayude.

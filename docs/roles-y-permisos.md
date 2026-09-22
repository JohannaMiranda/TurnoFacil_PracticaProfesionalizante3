# Roles de usuario y permisos

TurnoFácil define dos roles de usuario, con autenticación y autorización diferenciada.
Todo endpoint de la API valida el rol del usuario autenticado en el servidor (no solo en
la interfaz).

## 1. Administradora (profesional del emprendimiento)

Es la dueña del emprendimiento de manicura. Existe una única cuenta con este rol por
instalación (no es necesario un alta pública: se crea mediante un seeder al desplegar
el sistema). Para que "Recuperar contraseña olvidada" (RF-18) sea funcional también
para este rol, el email de la cuenta sembrada debe ser una dirección real y
configurable por variable de entorno (p. ej. `ADMIN_EMAIL` en `backend/.env`), nunca
un valor de ejemplo fijo en el código del seeder.

### Permisos

| Acción | Permitido |
|---|---|
| Iniciar sesión | Sí |
| Recuperar contraseña olvidada | Sí |
| Gestionar el catálogo de servicios (alta, edición, baja lógica) | Sí |
| Gestionar su disponibilidad horaria (días y franjas de atención) | Sí |
| Ver la agenda completa de turnos (propios y de todas las clientas) | Sí |
| Confirmar, reprogramar o cancelar cualquier turno | Sí |
| Marcar un turno como atendido | Sí |
| Ver el listado de clientas y el historial de turnos de cada una | Sí |
| Ver el resumen de actividad (turnos por estado, por servicio, por período) | Sí |
| Reservar un turno para sí misma como clienta | No aplica (fuera de alcance) |
| Editar los datos de otra administradora | No aplica (rol único) |

## 2. Clienta

Persona que solicita turnos para recibir un servicio. Se registra por sí misma en el
sistema con sus datos de contacto.

### Permisos

| Acción | Permitido |
|---|---|
| Registrarse e iniciar sesión | Sí |
| Recuperar contraseña olvidada | Sí |
| Ver el catálogo de servicios disponibles | Sí |
| Consultar la disponibilidad horaria de la profesional | Sí |
| Reservar un turno propio, sujeto a disponibilidad | Sí |
| Reprogramar o cancelar **sus propios** turnos (respetando la anticipación mínima) | Sí |
| Ver **su propio** historial de turnos | Sí |
| Ver o modificar turnos de otras clientas | No |
| Gestionar el catálogo de servicios o la disponibilidad horaria | No |
| Ver el resumen de actividad del negocio | No |

## 3. Resumen de autorización por capa

- **Backend**: cada endpoint valida el rol del usuario autenticado (middleware de
  autorización); una clienta que intenta acceder a un turno que no le pertenece, o a un
  endpoint reservado para la administradora, recibe `403 Forbidden`.
- **Frontend**: la navegación, el menú y las vistas disponibles se adaptan al rol del
  usuario autenticado; una clienta no ve las pantallas de gestión de servicios ni el
  panel de actividad del negocio.

## 4. Estado del documento

Definición de roles aprobada como entregable del **Sprint 1** (24/08 – 07/09). El
documento sigue vivo: se actualiza cada vez que un requerimiento nuevo o modificado en
[`requerimientos.md`](./requerimientos.md) agrega o cambia un permiso (por ejemplo,
RF-18 — recuperación de contraseña).

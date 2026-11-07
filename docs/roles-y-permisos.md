# Roles de usuario y permisos

TurnoFácil define tres roles de usuario, con autenticación y autorización diferenciada.
Todo endpoint de la API valida el rol del usuario autenticado en el servidor (no solo en
la interfaz).

**Nota (Sprint 6, ampliación multi-profesional)**: el rol Profesional (sección 3) se
agregó en esta ampliación — hasta entonces, la única profesional del sistema era la
propia administradora.

## 1. Administradora (dueña del emprendimiento)

Es la dueña del emprendimiento. Gestiona el negocio en conjunto —catálogo, precios,
profesionales, agenda general y resumen— pero no atiende turnos ella misma; quien
atiende es el rol Profesional (sección 3). Existe una única cuenta con este rol por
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
| Gestionar el catálogo de servicios y combos (alta, edición, baja lógica) | Sí |
| Gestionar las profesionales (alta, edición, baja lógica, especialidades y servicios que ofrece cada una) | Sí |
| Ver la agenda completa de turnos, de todas las profesionales (filtrable por una en particular) | Sí |
| Confirmar, reprogramar o cancelar cualquier turno | Sí |
| Marcar un turno como atendido | Sí |
| Ver el listado de clientas y el historial de turnos de cada una | Sí |
| Ver el resumen de actividad (turnos por estado, por servicio, por profesional, por período) | Sí |
| Ver y escribir en el chat interno con las profesionales | Sí |
| Atender turnos / tener disponibilidad horaria propia | No aplica (lo hace el rol Profesional, no la administradora) |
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
| Ver el catálogo de servicios y combos disponibles | Sí |
| Elegir profesional al reservar y consultar su disponibilidad horaria | Sí |
| Reservar un turno propio, sujeto a disponibilidad | Sí |
| Reprogramar o cancelar **sus propios** turnos (respetando la anticipación mínima) | Sí |
| Ver **su propio** historial de turnos | Sí |
| Ver o modificar turnos de otras clientas | No |
| Gestionar el catálogo de servicios o la disponibilidad horaria | No |
| Ver el resumen de actividad del negocio | No |
| Ver o escribir en el chat interno | No (devuelve `403`) |

## 3. Profesional (manicurista y/o lashista)

Atiende turnos: cada profesional tiene su propia disponibilidad horaria, sus propias
especialidades (categorías de servicio que atiende — uñas, pestañas y cejas, o ambas)
y los servicios del catálogo que ofrece. A diferencia de la administradora, puede
haber varias cuentas con este rol (una por profesional). Cada profesional tiene su
propio usuario de acceso, creado junto con el alta de la profesional por la
administradora (no hay alta pública); mismo motivo que con `ADMIN_EMAIL`, el email de
cada una debe ser real y configurable por variable de entorno (`PROFESIONAL_<NOMBRE>_EMAIL`
en `backend/.env`) para que RF-18 sea funcional también para este rol.

### Permisos

| Acción | Permitido |
|---|---|
| Iniciar sesión | Sí |
| Recuperar contraseña olvidada | Sí |
| Ver y gestionar **su propia** agenda de turnos (por día y por semana) | Sí |
| Confirmar, reprogramar, cancelar o marcar como atendido un turno **propio** | Sí |
| Crear o editar combos | Sí |
| Ver el detalle de **sus** turnos (clienta, servicios, adicionales, domicilio, precio) | Sí |
| Ver y escribir en el chat interno con la administradora y las demás profesionales | Sí |
| Ver o modificar turnos de otra profesional | No |
| Ver el resumen de actividad general del negocio | No |
| Gestionar el catálogo de servicios, precios o el alta de otras profesionales | No |
| Reservar un turno para sí misma como clienta | No aplica (fuera de alcance) |

## 4. Resumen de autorización por capa

- **Backend**: cada endpoint valida el rol del usuario autenticado (middleware de
  autorización); una clienta o una profesional que intenta acceder a un turno que no
  le pertenece, o a un endpoint reservado para otro rol, recibe `403 Forbidden`.
- **Frontend**: la navegación, el menú y las vistas disponibles se adaptan al rol del
  usuario autenticado (clienta, administradora o profesional); ninguna ve las
  pantallas reservadas a otro rol.

## 5. Estado del documento

Definición de roles aprobada como entregable del **Sprint 1** (24/08 – 07/09). El
documento sigue vivo: se actualiza cada vez que un requerimiento nuevo o modificado en
[`requerimientos.md`](./requerimientos.md) agrega o cambia un permiso (por ejemplo,
RF-18 — recuperación de contraseña).

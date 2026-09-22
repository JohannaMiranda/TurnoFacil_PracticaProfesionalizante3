# Product backlog y planificación de sprints (3 a 6)

Backlog inicial priorizado (historias de usuario) y planificación de los sprints
de desarrollo, exigidos para el Sprint 2 (Acta Acuerdo, punto 1.7; Dispositivo,
Sección 11): "Definir el product backlog inicial (historias de usuario
priorizadas) y planificar los sprints 3 a 6 (objetivo y entregable de cada uno)".
Cada historia de usuario traza directamente a un requerimiento funcional (RF) de
[`requerimientos.md`](./requerimientos.md); el orden de prioridad y la
asignación a sprint tienen en cuenta las dependencias técnicas ya documentadas en
[`03_modelo_de_datos.md`](./03_modelo_de_datos.md),
[`diseno-api.md`](./diseno-api.md) y [`diseno-interfaz.md`](./diseno-interfaz.md)
(por ejemplo, no se puede reservar un turno (RF-10) sin antes tener servicios
(RF-04) y disponibilidad (RF-08) cargados).

## 1. Product backlog inicial

| ID | Historia de usuario | Rol | Prioridad | RF | Sprint |
|---|---|---|---|---|---|
| US-01 | Como clienta no registrada, quiero crear una cuenta con mis datos de contacto, para poder reservar turnos sin depender de que la administradora me dé de alta. | Clienta | Alta | RF-01 | 3 |
| US-02 | Como usuaria registrada (clienta o administradora), quiero iniciar sesión con mi email y contraseña, para acceder a las funciones de mi rol. | Ambos roles | Alta | RF-02 | 3 |
| US-03 | Como usuaria autenticada, quiero poder cerrar sesión, para proteger mi cuenta en un dispositivo compartido. | Ambos roles | Media | RF-03 | 3 |
| US-04 | Como administradora, quiero dar de alta un nuevo servicio con su duración y precio, para ofrecerlo a las clientas. | Administradora | Alta | RF-04 | 3 |
| US-05 | Como administradora, quiero editar el nombre, la duración o el precio de un servicio, para mantener el catálogo actualizado sin afectar turnos ya reservados. | Administradora | Media | RF-05 | 3 |
| US-06 | Como administradora, quiero dar de baja un servicio que ya no ofrezco, para que deje de listarse sin perder el historial de turnos que lo usaron. | Administradora | Media | RF-06 | 3 |
| US-07 | Como clienta, quiero ver el catálogo de servicios activos con su duración y precio, para elegir cuál reservar. | Clienta | Alta | RF-07 | 3 |
| US-08 | Como administradora, quiero configurar mis días y franjas horarias de atención, para que solo puedan reservarse turnos dentro de mi disponibilidad real. | Administradora | Alta | RF-08 | 3 |
| US-09 | Como clienta, quiero ver los horarios libres para el servicio que elegí, para reservar sin generar una superposición. | Clienta | Alta | RF-09 | 4 |
| US-10 | Como clienta, quiero reservar un turno en un horario disponible, para asegurar mi lugar con la profesional. | Clienta | Alta | RF-10 | 4 |
| US-11 | Como clienta, quiero reprogramar un turno propio con la anticipación suficiente, para ajustar mi reserva sin perderla. | Clienta | Media | RF-11 | 4 |
| US-12 | Como clienta, quiero cancelar un turno propio con la anticipación suficiente, para liberar el horario si ya no puedo asistir. | Clienta | Media | RF-12 | 4 |
| US-16 | Como clienta, quiero ver mi propio historial de turnos pasados y futuros, para hacer seguimiento de mi actividad. | Clienta | Media | RF-16 | 4 |
| US-13 | Como administradora, quiero confirmar, marcar como atendido o cancelar cualquier turno, para llevar el control operativo de mi agenda. | Administradora | Alta | RF-13 | 5 |
| US-14 | Como administradora, quiero ver mi agenda agrupada por fecha, para organizar mi jornada de trabajo. | Administradora | Alta | RF-14 | 5 |
| US-15 | Como administradora, quiero ver el listado de clientas y el historial de turnos de cada una, para conocer la relación con cada clienta. | Administradora | Media | RF-15 | 5 |
| US-17 | Como administradora, quiero ver un resumen de turnos por estado, servicios más solicitados e ingreso estimado en un rango de fechas, para conocer el desempeño de mi negocio. | Administradora | Baja | RF-17 | 5 |

El backlog está ordenado por prioridad dentro de cada sprint (Alta antes que
Media antes que Baja) y agrupado por dependencia funcional: las historias de
autenticación y catálogo (US-01 a US-08) habilitan las de reserva (US-09 a
US-12, US-16), y estas a su vez habilitan las de gestión operativa de la
administradora (US-13 a US-15, US-17), que necesitan turnos ya reservados para
tener contenido que gestionar.

## 2. Planificación de sprints 3 a 6

Continuando el cronograma de Sprint 1 (24/08–07/09) y Sprint 2 (07/09–21/09) ya
documentado en [`README.md`](./README.md), los sprints restantes de desarrollo
(Acta Acuerdo: 6 sprints en total) se planifican en bloques de dos semanas, hasta
completar las 70 horas de dedicación mínima entre el 07/09 y el 16/11 (Acta
Acuerdo, puntos 1.4 y 1.8; ver
[`01_requisitos_oficiales.md`](./01_requisitos_oficiales.md)):

### Sprint 3 — Núcleo del backend (21/09 – 05/10)

- **Objetivo**: tener el backend operativo con autenticación, autorización por
  rol, gestión de servicios y disponibilidad horaria, sentando la base de datos
  sobre la que se apoya todo lo demás.
- **Historias incluidas**: US-01 a US-08.
- **Entregable**: migraciones y seeders del modelo de datos aplicados; registro,
  login y logout funcionando (RF-01 a RF-03); CRUD de servicios con baja lógica
  (RF-04 a RF-06) y su catálogo (RF-07); configuración de disponibilidad horaria
  (RF-08); tests unitarios y de feature de estos módulos corriendo contra SQLite
  local.

### Sprint 4 — Flujo de reserva de la clienta (05/10 – 19/10)

- **Objetivo**: completar de punta a punta el flujo por el que una clienta
  reserva, reprograma, cancela y consulta sus propios turnos — el núcleo de
  valor del proyecto (ver [`fundamentacion.md`](./fundamentacion.md)).
- **Historias incluidas**: US-09, US-10, US-11, US-12, US-16.
- **Entregable**: cálculo de horarios disponibles sin superposición (RF-09),
  alta de turno con control de concurrencia (RF-10), reprogramación y
  cancelación con anticipación mínima (RF-11, RF-12) e historial propio de
  turnos (RF-16), implementados en backend y en las vistas Vue+Inertia
  correspondientes de [`diseno-interfaz.md`](./diseno-interfaz.md) (sección 2).
  Arranca formalmente `docs/pruebas.md` (plan de pruebas, casos, cobertura).

### Sprint 5 — Panel de administración (19/10 – 02/11)

- **Objetivo**: dar a la administradora control operativo completo sobre la
  agenda, las clientas y el desempeño del negocio.
- **Historias incluidas**: US-13, US-14, US-15, US-17.
- **Entregable**: vista de agenda agrupada por fecha con las transiciones de
  estado de un turno (RF-13, RF-14), listado de clientas con historial (RF-15) y
  resumen de actividad con ingreso estimado (RF-17), implementados en backend y
  en las vistas correspondientes de `diseno-interfaz.md` (sección 3).

### Sprint 6 — Integración continua, despliegue y cierre (02/11 – 16/11)

- **Objetivo**: dejar el sistema desplegado en producción, con pruebas
  automatizadas ejecutándose en cada cambio, y la documentación del proyecto
  cerrada para la entrega final.
- **Historias incluidas**: ninguna historia funcional nueva; trabajo de
  estabilización, pruebas end-to-end e infraestructura sobre lo construido en
  los sprints 3 a 5.
- **Entregable**: integración continua con GitHub Actions ejecutando la suite de
  pruebas en cada push/PR (`01_requisitos_oficiales.md`, sección 4);
  `Dockerfile` y `docker-compose.yml` reales, implementados a partir de la
  estructura documentada en
  [`08_despliegue_docker_servidor_docente.md`](./08_despliegue_docker_servidor_docente.md);
  despliegue efectivo en el servidor Linux del docente, publicado en el puerto
  8084; `docs/instalacion.md` y `docs/decisiones.md` completos; entrega final
  del proyecto.

## 3. Mantenimiento del backlog

Todo cambio de alcance solicitado por el docente en su rol de Product Owner
(agregar, eliminar o modificar un requerimiento) se refleja primero en el
historial de cambios de [`requerimientos.md`](./requerimientos.md) y luego se
traslada a este backlog: se agrega, quita o repriorizan las historias de usuario
afectadas y, si corresponde, se reubican en otro sprint de la planificación de
la sección 2.

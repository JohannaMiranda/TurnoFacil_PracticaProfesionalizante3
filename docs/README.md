# TurnoFácil — Documentación técnica

Sistema de gestión de turnos, clientas y servicios para un emprendimiento de
manicura. Proyecto Integrador Final — Práctica Profesionalizante III, Parte B
(Tecnicatura Superior en Desarrollo de Software, IES «René Favaloro»).

Esta carpeta contiene la documentación técnica del proyecto, versionada junto con el
código, conforme al punto 1.7 del Acta Acuerdo (los repositorios son privados, por lo
que la documentación no se hace en la Wiki de GitHub sino como Markdown en `docs/`).

## Índice

| Documento | Contenido |
|---|---|
| [`fundamentacion.md`](./fundamentacion.md) | Problema, usuarios destinatarios, alcance y valor esperado. |
| [`requerimientos.md`](./requerimientos.md) | Requerimientos funcionales (RF) y no funcionales (RNF), con su historial de cambios de alcance. |
| [`roles-y-permisos.md`](./roles-y-permisos.md) | Roles de usuario del sistema y permisos diferenciados por rol. |
| [`04_arquitectura.md`](./04_arquitectura.md) | Arquitectura del sistema: capas, flujo Laravel-Inertia-Vue, estructura de carpetas y justificación técnica. |
| [`03_modelo_de_datos.md`](./03_modelo_de_datos.md) | Modelo de datos: entidades, diagrama entidad-relación (Mermaid), diccionario de datos, reglas de integridad y normalización (3FN). Equivale al `modelo-de-datos.md` exigido por el Dispositivo; se mantiene el prefijo numérico por consistencia con el resto de los documentos de esta carpeta (`01_`, `02_`, `04_`, `08_`). |
| [`diseno-api.md`](./diseno-api.md) | Diseño de rutas del monolito Inertia: tabla de rutas por módulo, métodos, autorización por rol y esquema de autenticación. |
| [`sprint3_migraciones.md`](./sprint3_migraciones.md) | Documentación técnica de las migraciones del Sprint 3: columnas, tipos, claves foráneas e índices tal como quedaron implementados. |
| [`sprint3_modelos.md`](./sprint3_modelos.md) | Documentación técnica de los modelos Eloquent del Sprint 3: relaciones, casts y enums de dominio. |
| [`sprint3_controladores.md`](./sprint3_controladores.md) | Documentación técnica de los controllers del Sprint 3: qué hace cada método, qué valida y qué regla de negocio aplica. |
| [`sprint3_rutas.md`](./sprint3_rutas.md) | Tabla completa de rutas HTTP vigentes al cierre del Sprint 3, con middleware y rol requerido por ruta. |
| [`diseno-interfaz.md`](./diseno-interfaz.md) | Wireframes de las vistas principales por rol y mapa de navegación (diagrama Mermaid). |
| [`stack.md`](./stack.md) | Stack tecnológico: backend, base de datos, frontend, herramientas (control de versiones, gestión de proyecto, pruebas, despliegue) y requisitos del entorno de desarrollo. |
| [`08_despliegue_docker_servidor_docente.md`](./08_despliegue_docker_servidor_docente.md) | Despliegue en el servidor Linux del docente vía Docker: infraestructura asignada (SSH, puerto), estructura del `Dockerfile`/`docker-compose.yml` y justificación técnica. |
| [`backlog-y-planificacion.md`](./backlog-y-planificacion.md) | Product backlog inicial (historias de usuario priorizadas) y planificación de los sprints 3 a 6 (objetivo y entregable de cada uno). |
| [`instalacion.md`](./instalacion.md) | Procedimiento de instalación reproducible en desarrollo (SQLite) y guía de despliegue en producción (Docker, servidor del docente). |
| [`bitacora-transmisiones.md`](./bitacora-transmisiones.md) | Registro de transmisiones en vivo por YouTube como evidencia audiovisual del avance del proyecto. |
| [`problemas-tecnicos.md`](./problemas-tecnicos.md) | Registro de incidentes técnicos relevantes durante el desarrollo, con su evidencia. |
| [`decisiones.md`](./decisiones.md) | Registro de decisiones técnicas relevantes, con el proceso de prueba y arreglos que las respalda. |
| [`pruebas.md`](./pruebas.md) | Plan de pruebas, casos por módulo (caja negra), cobertura de la suite (55 tests, 202 assertions), ejecución y registro de defectos. |

## Estado del proyecto

- **Sprint 3 (21/09 – 05/10, cerrado)** — núcleo del backend: autenticación,
  autorización por rol, gestión de servicios y disponibilidad horaria (historias
  US-01 a US-08 de `backlog-y-planificacion.md`, trazadas como issues en el
  [milestone Sprint 3](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/milestone/1)
  y gestionadas en el
  [tablero Kanban](https://github.com/users/JohannaMiranda/projects/2)).
  El repositorio quedó reordenado (0 PRs sin integrar) a partir de la devolución
  del profesor sobre la Entrega 1 (nota 9/aprobado): de ahora en más, los merges a
  `master` se realizan al cierre de cada sprint. Con el cierre del Sprint 3, la
  integración de `sprint3` quedó incorporada a `master`.
- **Sprint 4** (05/10 – 19/10) — próximo sprint, flujo de reserva de la clienta.
  Su planificación está en `backlog-y-planificacion.md`.
- **Sprint 2** (07/09 – 21/09): modelo de datos, diseño de la API, wireframes,
  product backlog y planificación de sprints, entregado en la Entrega 1
  (Anteproyecto) el viernes 18/09.
- **Sprint 1** (24/08 – 07/09): elección y fundamentación del proyecto, relevamiento
  de requerimientos y definición de roles — documentado en `fundamentacion.md`,
  `requerimientos.md` y `roles-y-permisos.md`.

## Idea de proyecto

**TurnoFácil** — gestión de turnos, clientas y servicios para un emprendimiento de
manicura, según lo registrado en el Anexo del Acta Acuerdo (estudiante: Miranda
Muñoz, Cynthia Johanna).

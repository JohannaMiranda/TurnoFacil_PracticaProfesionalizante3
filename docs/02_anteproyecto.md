# Anteproyecto — TurnoFácil

Documento de Anteproyecto correspondiente a la **Entrega 1** de la Parte B (Práctica
Profesionalizante III), según lo exigido en el **Acta Acuerdo - PP III - Proyecto
Integrador Final 2026** y el **Dispositivo PP III - Proyecto Integrador Final 2026**
(ver el detalle sistematizado de ambas fuentes en
[`01_requisitos_oficiales.md`](./01_requisitos_oficiales.md)).

- **Proyecto**: TurnoFácil.
- **Estudiante**: Miranda Muñoz, Cynthia Johanna.
- **Carrera**: Tecnicatura Superior en Desarrollo de Software — IES «René Favaloro».
- **Modalidad**: individual (no aplica la Rúbrica 7 de trabajo por partes e
  integración, reservada a proyectos grupales).
- **Repositorio**: [`TurnoFacil_PracticaProfesionalizante3`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3).

Este documento resume y da coherencia a la documentación inicial ya publicada en
`docs/`: [`fundamentacion.md`](./fundamentacion.md),
[`requerimientos.md`](./requerimientos.md) y
[`roles-y-permisos.md`](./roles-y-permisos.md). En caso de discrepancia de detalle,
esos documentos son la fuente de referencia; este anteproyecto es la síntesis
exigida para la Entrega 1.

## 1. Problema

Los emprendimientos unipersonales de manicura y estética de uñas —una actividad
independiente muy extendida— gestionan hoy sus turnos de forma manual: agendas en
papel, cuadernos o listas de conversaciones de WhatsApp con las clientas. Esta
modalidad genera problemas recurrentes y verificables:

- **Superposición de turnos**, al no existir una vista centralizada de la agenda.
- **Pérdida de historial**: no queda registro simple de qué servicio se le hizo a
  cada clienta, cuándo fue su última visita ni sus preferencias.
- **Tiempo administrativo no remunerado**, dedicado fuera del horario de atención a
  coordinar turnos mensaje por mensaje.
- **Ausentismo sin aviso**, por falta de un canal formal de confirmación o
  cancelación.
- **Falta de información del negocio**: sin registro digital, es difícil saber
  cuántos turnos se atendieron en un período, qué servicios son los más solicitados
  o cuál es el ingreso estimado por turnos confirmados.

El detalle completo del relevamiento del problema está en
[`fundamentacion.md`](./fundamentacion.md), sección 1.

## 2. Solución propuesta

TurnoFácil es un sistema web de gestión de turnos, clientas y servicios pensado para
una única profesional independiente de manicura. Reemplaza la coordinación manual
por una agenda digital centralizada, con dos roles diferenciados:

- La **profesional/administradora** carga su catálogo de servicios y su
  disponibilidad horaria, y desde un panel único ve y administra toda su agenda.
- Las **clientas** consultan la disponibilidad real (ya descontados los turnos
  ocupados) y reservan, reprograman o cancelan sus propios turnos sin depender de un
  intercambio de mensajes uno a uno.

El sistema valida en el servidor que ningún turno se reserve fuera de la
disponibilidad configurada ni se superponga con otro ya existente, y conserva el
historial completo de turnos por clienta y por período, resolviendo directamente los
problemas descriptos en la sección 1.

### 2.1. Arquitectura general

Aplicación monolítica **Laravel + Inertia.js + Vue** (ver justificación del stack en
la sección 6): el backend expone la lógica de negocio y persiste los datos en una
base relacional; el frontend, sin una API pública separada ni un cliente HTTP propio,
se sirve como páginas Vue renderizadas vía Inertia dentro del mismo proyecto Laravel.
La autenticación y autorización distinguen los dos roles en cada capa —servidor y
cliente—, como se detalla en [`roles-y-permisos.md`](./roles-y-permisos.md).

## 3. Objetivos

### 3.1. Objetivo general

Desarrollar e implementar, en el plazo de los sprints 3 a 6 de la Parte B, un sistema
web funcional de gestión de turnos para un emprendimiento unipersonal de manicura,
que elimine la coordinación manual de la agenda y reduzca la superposición de turnos,
la pérdida de historial y el tiempo administrativo no remunerado de la profesional.

### 3.2. Objetivos específicos

1. Modelar y persistir el catálogo de servicios, la disponibilidad horaria de la
   profesional, las clientas y los turnos, con las relaciones e integridad necesarias
   para que ningún turno pueda superponerse a otro.
2. Implementar autenticación y autorización por rol (administradora / clienta), con
   verificación de permisos en el servidor sobre cada recurso.
3. Ofrecer a la clienta un flujo de reserva de turnos que solo muestre horarios
   realmente disponibles, calculados a partir de la disponibilidad configurada y los
   turnos ya ocupados.
4. Dar a la profesional un panel de agenda y un resumen básico de actividad del
   negocio (turnos por estado, por servicio, por período) sin intervención manual.
5. Cubrir con pruebas automatizadas las reglas de negocio críticas (no superposición
   de turnos, transiciones de estado válidas, autorización por rol), documentadas en
   `docs/pruebas.md` a partir del Sprint 4.
6. Entregar, en cada sprint, la documentación técnica exigida por la cátedra
   (modelo de datos, diseño de API, interfaz, decisiones técnicas) versionada en
   `docs/` junto con el código.

## 4. Usuarios destinatarios

- **La profesional / administradora del emprendimiento**: dueña del negocio,
  responsable de definir los servicios que ofrece, gestionar su disponibilidad
  horaria y administrar los turnos y las clientas. Existe una única cuenta con este
  rol por instalación.
- **Las clientas**: personas que solicitan turnos para recibir un servicio de
  manicura o pedicura, consultan la disponibilidad real y pueden ver su propio
  historial de turnos.

El valor esperado para cada perfil está desarrollado en
[`fundamentacion.md`](./fundamentacion.md), sección 3.

## 5. Roles y permisos

El sistema define dos roles con autorización diferenciada, validada tanto en el
backend (middleware sobre cada endpoint) como en el frontend (navegación y vistas
adaptadas al rol autenticado). Resumen de permisos:

| Acción | Administradora | Clienta |
|---|---|---|
| Registrarse / iniciar sesión | Solo inicio de sesión (cuenta única, sembrada) | Sí |
| Gestionar catálogo de servicios (alta, edición, baja lógica) | Sí | No |
| Gestionar disponibilidad horaria | Sí | No |
| Ver el catálogo y la disponibilidad | Sí | Sí |
| Reservar un turno propio | No aplica (fuera de alcance) | Sí, sujeto a disponibilidad |
| Reprogramar o cancelar turnos | Cualquier turno, sin límite de anticipación | Solo los propios, con anticipación mínima de 2 h |
| Confirmar o marcar un turno como atendido | Sí | No |
| Ver historial de turnos | De todas las clientas | Solo el propio |
| Ver el resumen de actividad del negocio | Sí | No |

El detalle completo de reglas de autorización por capa está en
[`roles-y-permisos.md`](./roles-y-permisos.md).

## 6. Alcance

### 6.1. Incluye (alcance del Proyecto Integrador Final)

- Gestión de servicios ofrecidos por el emprendimiento (alta, edición, baja lógica),
  con duración estimada y precio.
- Gestión de la disponibilidad horaria de la profesional (días y franjas en que
  atiende).
- Reserva, reprogramación y cancelación de turnos, con validación de disponibilidad
  y control de concurrencia para evitar superposiciones.
- Gestión de clientas: alta de datos de contacto y consulta de su historial de
  turnos.
- Autenticación y autorización diferenciada por rol (profesional / clienta),
  incluyendo recuperación de contraseña (RF-18).
- Panel de la profesional con la agenda del día/semana y un resumen básico de
  actividad (turnos por estado, por servicio).
- Retroalimentación visual del estado de cada turno (pendiente, confirmado,
  cancelado, atendido) dentro de la aplicación.

### 6.2. No incluye (fuera del alcance de esta entrega)

- Pasarela de pago o cobro en línea de los turnos.
- Envío de notificaciones por correo electrónico, SMS o WhatsApp (el estado del
  turno se consulta dentro de la aplicación; queda como mejora futura).
- Gestión de múltiples profesionales o sucursales (el sistema está pensado para una
  única profesional).
- Aplicación móvil nativa (la interfaz web responsiva cubre el uso desde celular).
- Facturación o gestión contable/impositiva.

El alcance se considera abordable en los cuatro sprints de desarrollo (Sprints 3 a 6)
por tratarse de un modelo de datos con relaciones acotadas pero no triviales
(servicios, disponibilidad, turnos, clientas), dos roles con permisos diferenciados y
un conjunto identificable de reglas de negocio testeables. El detalle completo de
requerimientos funcionales (RF) y no funcionales (RNF) está en
[`requerimientos.md`](./requerimientos.md).

## 7. Justificación del stack tecnológico

| Capa | Elección | Justificación |
|---|---|---|
| Backend | **Laravel 13** (PHP ^8.3) | Framework maduro con ORM (Eloquent), sistema de migraciones, autenticación y autorización (Gates/Policies) y validación de entrada incorporados, que cubren directamente los requerimientos de seguridad (RNF-01 a RNF-03) y de separación de responsabilidades (RNF-08) sin depender de librerías adicionales de terceros para lo esencial. |
| Frontend | **Vue 3** vía **Inertia.js** (`@inertiajs/vue3` ^2.0), en el mismo monolito Laravel | Se descartó una SPA separada con API REST propia (ver [`decisiones.md`](./decisiones.md)) en favor de un monolito con Inertia: permite construir vistas reactivas con Vue sin mantener una capa de API pública ni un cliente HTTP adicional, reduciendo la superficie de trabajo para un proyecto individual con plazos acotados, a la vez que conserva rutas, controladores y autorización centralizados en Laravel. |
| Estilos | **Tailwind CSS 4** | Utilidades CSS que permiten un diseño responsivo (RNF-05) consistente entre las vistas de ambos roles sin escribir una hoja de estilos propia extensa. |
| Build / tooling | **Vite** (`laravel-vite-plugin`, `@vitejs/plugin-vue`) | Integración oficial de Laravel para compilar los assets de Vue/Tailwind, con recarga en caliente durante el desarrollo. |
| Base de datos | **SQLite** en desarrollo (`DB_CONNECTION=sqlite`), motor relacional compatible (MySQL/PostgreSQL) en despliegue | SQLite no requiere un servidor de base de datos aparte durante el desarrollo local, lo que simplifica cumplir con la instalación reproducible exigida por RNF-09; el modelo de datos relacional (servicios, disponibilidad, turnos, clientas) es igualmente válido sobre un motor de producción sin cambios de diseño. |
| Autenticación de sesión | Sesiones de Laravel (`SESSION_DRIVER=database`) | Evita dependencias externas de autenticación para un proyecto de alcance acotado; las contraseñas se almacenan con hash (RNF-01) mediante el hashing incorporado del framework. |
| Control de versiones | **Git + GitHub**, con ramas por tarea y Pull Requests | Exigido por la Rúbrica 1 (Dispositivo, Sección 12): commits descriptivos, ramas por feature, PRs con revisión antes del merge e Issues/Projects para la gestión del trabajo. |
| Pruebas | **PHPUnit** (`phpunit/phpunit` ^12) | Incluido por defecto en el scaffolding de Laravel; permite cubrir con pruebas automatizadas las reglas de negocio críticas desde el Sprint 4, e integrarse a GitHub Actions en el Sprint 6 (Dispositivo, Secciones 3 y 7). |

Esta elección prioriza reducir la cantidad de piezas técnicas distintas a
integrar y mantener (un único framework, un único repositorio, sin API pública
separada), dado que el proyecto es individual y el plazo de desarrollo es de solo
cuatro sprints.

## 8. Riesgos y mitigación

| # | Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|---|
| R-01 | Condiciones de carrera al reservar turnos: dos clientas reservan el mismo horario de forma simultánea. | Media | Alto (rompe la regla central del sistema: evitar superposición de turnos) | Validación de disponibilidad en el servidor dentro de una transacción de base de datos con restricción de unicidad sobre el horario del turno (RF-10), y prueba automatizada específica de concurrencia. |
| R-02 | Plazo ajustado: cuatro sprints de desarrollo para un proyecto individual. | Media | Alto (riesgo de no llegar con el alcance completo a la Entrega 3) | Alcance acotado desde el Anteproyecto (sección 6.2) y backlog priorizado por prioridad de cada RF (Alta primero), de forma que un eventual recorte afecte primero a los requerimientos de prioridad Baja/Media. |
| R-03 | Discontinuidad en la evidencia de trabajo (transmisión en vivo y ritmo de commits) por problemas técnicos de conexión, ya ocurridos el 13/09 y el 14/09. | Alta (ya se manifestó) | Medio (afecta la Rúbrica 1, no el desarrollo en sí) | Registro inmediato de cualquier incidente en Discussions (categoría *Problemas técnicos*) y en `docs/bitacora-transmisiones.md`, con reintentos de conexión documentados; commits acotados y frecuentes que no dependen de que la transmisión esté activa. |
| R-04 | Desvíos de alcance solicitados por el docente en su rol de Product Owner durante el desarrollo. | Media | Medio | Todo cambio de alcance se registra en `requerimientos.md` (sección "Historial de cambios de alcance") y en el product backlog, conforme al punto 1.11 del Acta Acuerdo, antes de implementarlo. |
| R-05 | Falta de dominio previo de Inertia.js (tecnología nueva para la estudiante) que retrase el cableado inicial del frontend. | Baja (ya mitigado) | Medio | Verificación temprana con build real y servidor levantado (no solo lectura de código), documentada en [`decisiones.md`](./decisiones.md), que detectó y corrigió a tiempo el middleware y el plugin de Vite faltantes. |
| R-06 | Volumen de datos de prueba insuficiente para validar el rendimiento de las consultas (agenda, disponibilidad). | Baja | Bajo | Seeders con datos de prueba representativos (~200 turnos) antes de medir el RNF-04 de rendimiento. |

## 9. Entregables

### 9.1. Entregable de esta instancia — Entrega 1 (Anteproyecto, cierre del Sprint 2)

Conforme a la Rúbrica 2 (Dispositivo, Sección 12), la Entrega 1 consiste en este
documento de anteproyecto junto con la documentación inicial completa en `docs/`:

- Este documento (`docs/02_anteproyecto.md`): problema, solución, alcance,
  objetivos, usuarios, roles, justificación del stack, riesgos y entregables.
- [`fundamentacion.md`](./fundamentacion.md) — problema, usuarios y valor esperado.
- [`requerimientos.md`](./requerimientos.md) — RF y RNF numerados y trazables.
- [`roles-y-permisos.md`](./roles-y-permisos.md) — roles y permisos diferenciados.
- `modelo-de-datos.md` — DER normalizado y diccionario de datos (pendiente, en
  curso durante el Sprint 2).
- `diseno-api.md` — recursos, endpoints, métodos y esquema de autenticación
  (pendiente, en curso durante el Sprint 2).
- `diseno-interfaz.md` — wireframes de las vistas principales y mapa de navegación
  por rol (pendiente, en curso durante el Sprint 2).
- `stack.md` — documentación técnica ampliada del stack (backend, frontend,
  herramientas, entorno de desarrollo), a partir de la justificación resumida en la
  sección 7 de este documento (pendiente, en curso durante el Sprint 2).
- Product backlog inicial (historias de usuario priorizadas) y planificación de los
  sprints 3 a 6, con objetivo y entregable de cada uno (pendiente, en curso durante
  el Sprint 2).

### 9.2. Entregables previstos en los sprints siguientes

| Sprint | Entregable previsto |
|---|---|
| Sprint 3 | Implementación del backend: modelo de datos, autenticación por rol y los RF de mayor prioridad (cuentas, servicios, disponibilidad). |
| Sprint 4 | Implementación de la reserva, reprogramación y cancelación de turnos; primeras pruebas automatizadas documentadas en `docs/pruebas.md`. |
| Sprint 5 | Panel de la profesional (agenda, resumen de actividad) y consolidación de las vistas Vue/Inertia de ambos roles; ampliación de la cobertura de pruebas. |
| Sprint 6 | Integración continua con GitHub Actions (tests en cada push/PR), cierre de RF/RNF pendientes, documentación final en `docs/` (`instalacion.md`, `decisiones.md` consolidado) y preparación de la Entrega final. |

La planificación detallada en historias de usuario, con prioridad y criterios de
aceptación por sprint, se publicará en el product backlog inicial exigido para el
cierre de este mismo Sprint 2 (ver sección 9.1).

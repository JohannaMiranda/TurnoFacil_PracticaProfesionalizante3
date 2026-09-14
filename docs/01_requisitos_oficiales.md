# Requisitos oficiales de la Parte B — Práctica Profesionalizante III

Extracto y sistematización de las exigencias obligatorias establecidas por la
cátedra para el Proyecto Integrador Final (Parte B), a partir de las dos fuentes
normativas entregadas por el docente:

- **Acta Acuerdo** — *Acta Acuerdo - PP III - Proyecto Integrador Final 2026 (6
  sprints)*, firmada entre el profesor Hibrich, Sergio Fabián, y los/as
  estudiantes de tercer año.
- **Dispositivo** — *Dispositivo PP III - Proyecto Integrador Final 2026 (6
  sprints)*, que desarrolla en detalle lo acordado en el Acta.

Ambos documentos tienen carácter obligatorio para los/las estudiantes (punto 13
del Acta Acuerdo). Este archivo no reemplaza a las fuentes originales: es una
guía de consulta rápida para verificar el cumplimiento de los requisitos a lo
largo del proyecto **TurnoFácil**.

## 1. Documentación inicial y carpeta `docs/`

- Los repositorios de la materia son privados, por lo que la documentación del
  proyecto **no se hace en la Wiki de GitHub** sino como archivos Markdown
  dentro de una carpeta `docs/` en el mismo repositorio, versionada junto con
  el código (Acta, punto 1.7).
- Para aprobar la **Entrega 1 (Anteproyecto)**, la carpeta `docs/` debe
  contener como mínimo la **documentación inicial del proyecto**: los
  requerimientos del sistema y los detalles técnicos de la tecnología que se
  utilizará (Acta, punto 1.7; Dispositivo, Sección 13). Sin esta documentación
  inicial completa, la Entrega 1 no se aprueba **aunque el documento del
  anteproyecto sea correcto** (Dispositivo, Sección 13).
- Estructura de archivos esperada en `docs/` según la Rúbrica 2 (Dispositivo,
  Sección 12): `README.md` (índice), `fundamentacion.md`,
  `requerimientos.md` (RF/RNF), `roles-y-permisos.md`, `modelo-de-datos.md`,
  `diseno-api.md`, `diseno-interfaz.md`, `stack.md`, `instalacion.md` y
  `decisiones.md`. Más adelante en el proyecto se agrega `pruebas.md` (ver
  Sección 4 de este documento).
- Todo cambio de alcance solicitado por el docente en su rol de Product Owner
  (agregar, eliminar o modificar requerimientos) debe reflejarse en
  `docs/requerimientos.md` y en el product backlog (Acta, punto 1.11;
  Dispositivo, Sección 1).

## 2. Anteproyecto (Sprints 1 y 2 — Entrega 1)

### Sprint 1 (24/08 – 07/09)

- Elegir y fundamentar el proyecto: problema, usuarios destinatarios, alcance,
  funcionalidades principales y valor esperado.
- Relevar requerimientos (entrevistas reales o simuladas) y redactar los
  requerimientos funcionales (RF) y no funcionales (RNF).
- Definir los roles de usuario del sistema.
- Crear el repositorio propio del proyecto en GitHub, incorporar al docente
  como colaborador con permisos de lectura y activar la pestaña
  **Discussions** con las categorías: Anuncios, Preguntas, Dudas de consigna,
  Problemas técnicos y Horario de trabajo (canal oficial de comunicación).

### Sprint 2 (07/09 – 21/09)

- Diseñar el modelo de datos: diagrama entidad-relación (DER) normalizado y
  diccionario de datos por entidad.
- Definir el diseño preliminar de la API: recursos, endpoints (o esquema
  equivalente), métodos, formato de request/response y esquema de
  autenticación.
- Elaborar los wireframes de las vistas principales y el mapa de navegación
  por rol.
- Definir el product backlog inicial (historias de usuario priorizadas) y
  planificar los sprints 3 a 6 (objetivo y entregable de cada uno).
- Elegir y justificar el stack tecnológico (framework de backend, frontend,
  CSS, librerías, servicio de despliegue).
- Publicar en `docs/` la documentación inicial completa.
- Redactar y presentar el **Anteproyecto** (documento individual) para su
  aprobación por el docente.

### Entrega 1

- **Fecha límite:** viernes 18/09/2026 — cierre del Sprint 2.
- **Contenido:** documento de anteproyecto + documentación inicial en `docs/`
  (requerimientos del sistema y detalles técnicos del stack a utilizar).
- **Devolución del docente:** entre el 22/09 y el 25/09 (aprobado / con
  observaciones / a rehacer).
- **Evaluación:** cierra el **Parcial 2**, con Rúbrica 2 (70 %) y Rúbrica 1
  (30 %); nota mínima de aprobación: 6.

Requisitos mínimos de contenido del anteproyecto y de `docs/`, según la
Rúbrica 2 (Dispositivo, Sección 12):

- **Fundamentación y alcance:** problema, usuarios y valor claramente
  definidos; alcance abordable en los 4 sprints de desarrollo (Sprints 3 a 6).
- **Requerimientos funcionales:** al menos 12 RF (en proyecto individual),
  numerados (RF-NN), agrupados por módulo, cada uno con actor,
  disparador/precondición, resultado esperado, reglas de negocio y
  validaciones, criterio de aceptación observable, prioridad y trazabilidad al
  objetivo.
- **Requerimientos no funcionales:** numerados por categoría (seguridad,
  rendimiento, usabilidad, compatibilidad, mantenibilidad, despliegue),
  concretos y medibles (métrica + valor objetivo).
- **Modelo de datos:** DER normalizado + diccionario de datos por entidad
  (campo, tipo, obligatoriedad, descripción), que cubra todos los RF.
- **Diseño de la API y de la interfaz:** tabla de endpoints coherente con el
  modelo y los RF (método, ruta, autenticación, rol); esquema de
  autenticación; wireframes de las vistas principales y mapa de navegación por
  rol.
- **Planificación ágil:** backlog priorizado (historias de usuario) + plan de
  los sprints 3–6, con entregable concreto por sprint y fechas.
- **Documentación técnica del stack:** backend (framework/lenguaje + versión,
  base de datos), frontend (framework + CSS + librerías), herramientas
  (control de versiones, gestión de proyecto, pruebas, despliegue), requisitos
  del entorno de desarrollo y justificación de cada elección.

## 3. Evidencias del trabajo realizado

Conforme al punto 1.9 del Acta Acuerdo y a la Sección 13 del Dispositivo, a
partir de la semana del 7 de septiembre de 2026 el trabajo se acredita con
**dos formas de evidencia combinadas**:

1. **Transmisión de video en vivo por YouTube** durante las sesiones de
   trabajo, de modo que el docente pueda ingresar a corroborar la actividad en
   tiempo real; el video debe quedar grabado y disponible para revisión
   posterior.
2. **Ritmo aproximado de 1 (un) commit por hora de trabajo** en el repositorio
   del proyecto.

La ausencia de evidencia —por cualquiera de las dos formas— en una semana
equivale a una semana sin trabajo (Dispositivo, Sección 13).

**Canal de la evidencia:** cada estudiante debe informar en las Discussions
del repositorio (categoría *Horario de trabajo*) y por el grupo de WhatsApp
qué dirección de YouTube u otro servicio utiliza para transmitir y/o
almacenar los videos; todo cambio de servicio, cuenta o dirección debe
notificarse de inmediato por ambos canales (Acta, punto 1.12).

**Salidas de campo:** se computan como tiempo de trabajo las entrevistas o
visitas a stakeholders, sin exigir video ni ritmo de commits, pero sí el
material recopilado (notas, audios, fotografías, cuestionarios, minutas de
reunión), que se incorpora a la carpeta de campo y a `docs/`. Requieren aviso
previo al docente para tramitar los permisos institucionales (Acta, punto
1.10).

**Dedicación semanal mínima:** 7 horas semanales de trabajo efectivo fuera del
horario escolar, durante 10 semanas (de la semana del 7/09 a la del 16/11),
totalizando 70 horas reloj. El horario es de libre elección; el tramo
concreto de cada día se registra semanalmente en la categoría *Horario de
trabajo* de las Discussions y se confirma en el Scrum Daily (Acta, puntos 1.4,
1.8 y 5.2).

## 4. Commits y control de versiones

- Ritmo esperado: **aproximadamente 1 commit por hora de trabajo** (ver
  Sección 3).
- **Commit semanal obligatorio:** al menos un commit propio por semana
  calendario, desde el inicio del Sprint 1 hasta la Entrega 3. Las semanas de
  receso institucional no se computan. Tres o más semanas sin commit propio o
  sin evidencia de trabajo, o la inactividad total durante un sprint,
  constituyen un incumplimiento que habilita el artículo 35 de la Resolución
  N.º 984/21 y bloquea la regularización de la Parte B (Acta, punto 6.4;
  Dispositivo, Sección 13).
- Buenas prácticas exigidas por la Rúbrica 1 (Dispositivo, Sección 12):
  issues y tablero (GitHub Projects) actualizados, commits descriptivos,
  ramas por feature y pull requests con revisión antes del merge.
- A partir del Sprint 6, la integración continua con GitHub Actions ejecuta la
  suite de pruebas en cada push y pull request, y el merge a la rama principal
  queda condicionado a que las pruebas pasen (Dispositivo, Secciones 3 y 7).
- Todos los tests y pruebas realizados durante el proyecto deben registrarse
  en `docs/pruebas.md`: plan de pruebas, casos diseñados (técnica de caja
  negra: clases de equivalencia, valores límite), cobertura de la suite,
  comando de ejecución, resultado de la última corrida (local y en CI) y
  defectos con su estado (Acta, punto 1.7; Dispositivo, Sección 3).

## 5. Transmisión en vivo

Ver el detalle completo en la Sección 3 de este documento. En síntesis:

- Transmisión en vivo por YouTube (u otro servicio equivalente) durante las
  sesiones de trabajo, con grabación disponible para revisión posterior.
- Aviso obligatorio, por Discussions y WhatsApp, del canal/cuenta utilizado y
  de cualquier cambio posterior.
- Constituye, junto con el ritmo de commits, la evidencia de cumplimiento de
  la dedicación semanal mínima (7 hs/semana) y se pondera en la **Rúbrica 1 —
  Proceso, participación y regularidad**, dentro del criterio "Dedicación
  semanal y evidencia".
- El registro de las transmisiones de TurnoFácil se mantiene en
  [`docs/bitacora-transmisiones.md`](./bitacora-transmisiones.md).

## 6. Criterios de evaluación — Parcial 2 (Entrega 1 — Anteproyecto)

El Parcial 2 corresponde al cierre del Sprint 2 y evalúa el anteproyecto y la
documentación inicial en `docs/` con dos rúbricas (Acta, punto 7.3 y Sección
12; Dispositivo, Secciones 12 y 13):

| Rúbrica | Peso (individual) | Qué evalúa |
|---|---|---|
| Rúbrica 2 — Anteproyecto y documentación inicial | 70 % | Fundamentación y alcance, requerimientos funcionales y no funcionales, modelo de datos, diseño de la API y de la interfaz, planificación ágil, documentación técnica del stack, coherencia y redacción. |
| Rúbrica 1 — Proceso, participación y regularidad | 30 % | Asistencia al Scrum Daily, participación, regularidad de commits, dedicación semanal y evidencia (video + commits), gestión en GitHub, cumplimiento de compromisos, comunicación y autonomía. |

- **Escala de puntuación por criterio:** 1 a 10 (Insuficiente 1–4, Regular 5,
  Bueno 6–7, Muy bueno 8, Distinguido 9, Sobresaliente 10). La nota de cada
  rúbrica es el promedio de sus criterios; la nota del parcial es el promedio
  ponderado de sus rúbricas.
- **Nota mínima de aprobación:** 6 (tanto del parcial como, en definitiva, de
  cada instancia parcial de la Parte B).
- **Condición no promediable:** cumplir los requisitos de regularidad de la
  Sección 13 del Dispositivo (dedicación semanal, evidencia de trabajo,
  commit semanal, asistencia mínima del 75 % al Scrum Daily). Estos requisitos
  se verifican semana a semana y **no se compensan** con una nota alta en
  otras instancias.
- **Modalidad individual** (caso de TurnoFácil): no se aplica la Rúbrica 7
  (trabajo por partes e integración), reservada a proyectos grupales.

## 7. Referencia rápida — hoja de ruta del Sprint 2 (07/09 – 21/09)

Según la hoja de ruta detallada del Dispositivo (Sección 11):

| Fechas | Tarea | Subtareas principales |
|---|---|---|
| 07/09 – 14/09 | Diseño preliminar | DER y diccionario de datos; diseño de la API (recursos, endpoints, métodos, autenticación); wireframes y mapa de navegación por rol; elección y justificación del stack. |
| 14/09 – 18/09 | Planificación ágil y cierre del anteproyecto | Product backlog inicial; planificación de los sprints 3 a 6; creación del repositorio en GitHub con Discussions activado; publicación de la documentación inicial en `docs/`; redacción y entrega del Anteproyecto. |

## Fuentes

- Acta Acuerdo - PP III - Proyecto Integrador Final 2026 (6 sprints) — Instituto
  de Educación Superior «René Favaloro», Tecnicatura Superior en Desarrollo de
  Software.
- Dispositivo PP III - Proyecto Integrador Final 2026 (6 sprints) — Instituto
  de Educación Superior «René Favaloro», Tecnicatura Superior en Desarrollo de
  Software.

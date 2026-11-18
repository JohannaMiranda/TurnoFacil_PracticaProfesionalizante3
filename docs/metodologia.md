# Modelos de proceso: comparación aplicada a TurnoFácil

Este documento compara los modelos de proceso de software más usados con la forma en que
se trabajó realmente en TurnoFácil, y justifica por qué se adoptó Scrum con un tablero
Kanban y algunas prácticas de Programación Extrema (XP). La comparación se apoya en
evidencia del propio repositorio, no en una descripción teórica.

## 1. Contexto del proyecto

- Proyecto individual de un cuatrimestre (24/08 al 16/11/2026), con una sola desarrolladora.
- Un docente que cumple el rol de cliente simulado, Product Owner y Scrum Master (Acta
  Acuerdo y Dispositivo de PP III).
- Requerimientos que **cambiaron durante el proceso**: el anteproyecto preveía una única
  profesional y en el Sprint 6 se amplió a un esquema multi-profesional (ver
  [`requerimientos.md`](./requerimientos.md), sección "Historial de cambios de alcance").
- Entregas parciales exigidas (Entrega 1, 2 y 3), cada una evaluada por el docente.

## 2. Comparación de modelos

| Aspecto | Cascada | Scrum | Kanban | XP |
|---|---|---|---|---|
| Estructura | Fases secuenciales (requerimientos, diseño, implementación, pruebas, entrega) | Iteraciones de tiempo fijo (sprints) con objetivo y entregable | Flujo continuo, sin iteraciones, limitando el trabajo en curso | Iteraciones muy cortas con prácticas técnicas estrictas |
| Cambios de requerimientos | Costosos: se pactan al inicio | Se incorporan entre sprints, ordenando el backlog | Se incorporan en cualquier momento | Se aceptan en cualquier momento |
| Feedback del cliente | Al final del proyecto | Al final de cada sprint (Sprint Review) | Continuo, sin hitos fijos | Continuo (cliente en el equipo) |
| Roles | Definidos por fase | Product Owner, Scrum Master y equipo | No define roles | Cliente, programadores, coach |
| Planificación | Plan completo inicial | Backlog priorizado y planificación por sprint | Tablero con límites de trabajo en curso | Planificación por historias, iteración corta |
| Prácticas técnicas | No las prescribe | No las prescribe | No las prescribe | Pruebas automatizadas, integración continua, refactorización, programación en pareja |
| Entregas | Una final | Incrementos al cierre de cada sprint | Continuas | Continuas y frecuentes |

## 3. Cómo se aplicó cada uno en TurnoFácil

### Scrum (modelo principal)

| Elemento de Scrum | Evidencia en el proyecto |
|---|---|
| Product backlog priorizado | Historias de usuario US-01 a US-17 trazadas a requerimientos ([`backlog-y-planificacion.md`](./backlog-y-planificacion.md)). |
| Sprints con objetivo | 6 sprints de dos semanas; el objetivo y el entregable de cada uno están planificados en el mismo documento. |
| Milestones por sprint | Sprint 3: 10 de 10 issues cerradas; Sprint 4: 5 de 5; Sprint 5: 5 de 5; Sprint 6: 45 de 45. |
| Scrum Daily | Reunión diaria con el docente (Acta, punto 1.4), con registro de la participación. |
| Sprint Review y retrospectiva | Al cierre de cada sprint con el docente (Dispositivo, sección 6). |
| Roles | El docente actúa como Product Owner y Scrum Master; la estudiante es el equipo de desarrollo. |

### Kanban (complemento)

Además de los milestones por sprint, se usó un **tablero Kanban en GitHub Projects**
(con automatizaciones: vincular un pull request pasa la
issue a In Progress y cerrarla la pasa a Done). Aporta visibilidad del flujo dentro de cada
sprint. Es una combinación habitual conocida como *Scrumban*: iteraciones de Scrum con
tablero de flujo de Kanban.

### Prácticas de XP incorporadas

- **Integración continua:** GitHub Actions corre la suite completa en cada push y pull
  request, y bloquea el merge si falla.
- **Pruebas automatizadas:** 316 tests de PHPUnit.
- **Refactorización:** por ejemplo, la extracción del caso de uso de reserva a un servicio
  con inyección de dependencias, un Form Request y una Policy
  ([`04_arquitectura.md`](./04_arquitectura.md)).
- **Integración frecuente en ramas pequeñas:** una rama y un pull request por cambio.
- **No se aplicó** la programación en pareja (el proyecto es individual) ni el desarrollo
  guiado por pruebas estricto: en general las pruebas se escribieron junto con o después de
  la funcionalidad, no antes.

### Cascada (descartado)

Se descartó por tres razones del propio proyecto: el cliente simulado necesita ver
avances en cada sprint; el alcance **realmente cambió** a mitad del proceso (ampliación
multi-profesional); y los defectos de diseño aparecieron recién al implementar (por
ejemplo, el índice SQL anulado por `whereDate()` en el Sprint 4, ver
[`decisiones.md`](./decisiones.md)). Con una única entrega final, esos hallazgos se habrían
descubierto tarde y con un costo mayor.

## 4. Por qué Scrum con Kanban y prácticas de XP

1. **Cambio de requerimientos:** un modelo iterativo permitió incorporar la ampliación
   multi-profesional en el Sprint 6 sin rehacer un plan completo.
2. **Feedback temprano:** las Sprint Reviews con el docente permitieron validar el avance
   antes de las entregas formales.
3. **Calidad:** las prácticas de XP (CI y pruebas automatizadas) sostuvieron la calidad al
   cambiar el código, algo que Scrum no prescribe por sí solo.
4. **Visibilidad:** el tablero Kanban hizo visible el estado de cada tarea en un proyecto
   donde una sola persona cumple todos los roles técnicos.

## 5. Limitaciones y autocrítica

- **Scrum con un equipo de una persona** pierde parte de su valor: no hay planificación ni
  retrospectiva con pares, y el docente concentra los roles de Product Owner y Scrum
  Master.
- **Revisión de código:** el Sprint 4 integró 8 pull requests sin revisión; se hizo una
  revisión retrospectiva ([`decisiones.md`](./decisiones.md)). En un equipo real la
  revisión por pares es parte del proceso.
- **Cierre formal de milestones:** los milestones de los Sprints 4 y 5 tienen todas sus
  issues cerradas pero figuran como abiertos en GitHub.
- **Pruebas después del código:** al no aplicar desarrollo guiado por pruebas, algunos
  defectos se detectaron recién al escribir los tests (ver el registro de defectos en
  [`pruebas.md`](./pruebas.md)).

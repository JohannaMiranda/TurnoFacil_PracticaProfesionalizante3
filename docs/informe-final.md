# Informe Final del Proyecto Integrador — TurnoFácil

**Unidad curricular:** Práctica Profesionalizante III, Parte B
**Carrera:** Tecnicatura Superior en Desarrollo de Software, IES «René Favaloro»
**Estudiante:** Johanna Miranda (proyecto individual)
**Repositorio:** https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3
**Aplicación desplegada:** http://149.34.224.89:8084
**Período de ejecución:** 24/08/2026 – 16/11/2026 (6 sprints de dos semanas)

## 1. Resumen

TurnoFácil es una aplicación web de gestión de turnos, clientas y servicios para un
emprendimiento de belleza (uñas, pestañas y cejas). Reemplaza la coordinación manual de
la agenda (papel, mensajes) por un sistema que solo ofrece horarios realmente libres,
evita superposiciones y conserva el historial de cada clienta. El sistema distingue tres
roles (clienta, profesional y administradora) y quedó desplegado en un contenedor Docker
en el servidor del docente.

## 2. Problema y objetivos

**Problema.** Las emprendedoras independientes de belleza gestionan sus turnos de forma
manual, con superposiciones de agenda, pérdida de historial y tiempo administrativo no
remunerado (ver [`fundamentacion.md`](./fundamentacion.md)).

**Objetivo general.** Desarrollar un sistema web funcional de gestión de turnos que
elimine la coordinación manual y reduzca las superposiciones.

**Objetivos específicos** (de [`02_anteproyecto.md`](./02_anteproyecto.md)): modelar y
persistir el catálogo, la disponibilidad, las clientas y los turnos; autenticación y
autorización por rol; flujo de reserva que muestre solo horarios disponibles; panel de
agenda y resumen de actividad; pruebas automatizadas de las reglas críticas; y
documentación técnica versionada en `docs/`.

## 3. Alcance realizado

**Cumplido según lo previsto:** catálogo de servicios (alta, edición, baja lógica),
disponibilidad horaria, reserva con control de concurrencia, reprogramación y
cancelación con anticipación mínima de 2 horas, historial de turnos, agenda, listado de
clientas y resumen de actividad.

**Ampliaciones respecto del anteproyecto** (Sprint 6): el anteproyecto preveía una única
profesional. Se amplió a un esquema **multi-profesional** con rol Profesional propio,
combos de servicios, servicios adicionales, turnos a domicilio, chat interno y paneles
por rol. También se agregaron temas visuales por estación y un modo de fecha simulada
para la presentación (ver [`requerimientos.md`](./requerimientos.md) y
[`decisiones.md`](./decisiones.md)).

**Pago en línea** (después de la demo): pago opcional de un turno con **Mercado Pago**
(Checkout Pro) desde «Mis turnos». Un webhook recibe el aviso, verifica el pago contra la API
de Mercado Pago y lo registra en el turno. Está desplegado con una cuenta de prueba (sandbox).

**No implementado:** recuperación de contraseña por sí misma (RF-18), notificaciones por
correo/SMS/WhatsApp.

## 4. Metodología

Se trabajó con Scrum en 6 sprints de dos semanas, con Scrum Daily, Sprint Review y
retrospectiva. La gestión se hizo íntegramente en GitHub: issues, milestones por sprint
y un tablero Kanban (GitHub Projects). El flujo de ramas fue una rama por cambio con su
pull request. El sprint 6 cerró con 45 issues en su milestone. La bitácora de las
transmisiones está en [`bitacora-transmisiones.md`](./bitacora-transmisiones.md).

## 5. Diseño y tecnología

| Capa | Elección |
|---|---|
| Backend | PHP 8.3+ y Laravel 13 |
| Frontend | Vue 3 integrado con Inertia.js (monolito), con dos stores de Pinia (fecha efectiva y avisos) |
| Base de datos | SQLite en desarrollo y pruebas; MySQL en producción |
| Pruebas y CI | PHPUnit (backend), Vitest (frontend) y GitHub Actions con cobertura de código |
| Despliegue | Docker (`Dockerfile` y `docker-compose.yml`) con nginx y PHP 8.4 |

La arquitectura es un **monolito Laravel + Inertia + Vue**: se priorizó la simplicidad y
evitar mantener una API y un frontend separados para un proyecto individual de un
cuatrimestre. El detalle y su justificación están en
[`04_arquitectura.md`](./04_arquitectura.md), [`stack.md`](./stack.md),
[`03_modelo_de_datos.md`](./03_modelo_de_datos.md) y [`diseno-api.md`](./diseno-api.md).

**Patrones de diseño aplicados.** Se separaron responsabilidades con clases dedicadas: **Form Requests** para validar la entrada en todos los controladores; **servicios** (`ReservaTurnoService`, `ServicioService`, `ComboService`, `ProfesionalService`, `MercadoPagoService`) que concentran los casos de uso y se reciben por **inyección de dependencias** en el constructor de los controladores de turnos, pagos, servicios, combos y profesionales; **Policies** (`TurnoPolicy`, `ServicioPolicy`, `ComboPolicy`, `ProfesionalPolicy`) para la autorización por instancia; un **Repository** de turnos (`TurnoRepositoryInterface` y `EloquentTurnoRepository`, enlazados en el contenedor); y un **Observer** (`TurnoObserver`) que registra cada cambio de estado de un turno. En el frontend hay dos **stores de Pinia** (fecha efectiva y avisos) y composables reutilizables. Los controladores de agendas, resumen, clientas, disponibilidad, horarios, chats y autenticación siguen consultando Eloquent directamente, y solo los turnos tienen repositorio: la documentación de arquitectura describe lo implementado, no el diseño inicial.

Decisiones técnicas relevantes (completas en [`decisiones.md`](./decisiones.md)):
MySQL como motor de producción, borrado lógico del catálogo para conservar el
historial, control de concurrencia en la reserva y zona horaria argentina.

## 6. Pruebas y calidad

La suite automatizada tiene **383 tests y 1996 assertions**, ejecutados en cada push mediante GitHub Actions. Cubre las reglas críticas: no superposición de turnos, transiciones de estado válidas, anticipación mínima y autorización por rol. Se hizo además un plan de casos por módulo con técnica de caja negra. La cobertura de código del backend, medida en la CI con PCOV, es del 92,3 %. El frontend tiene 261 pruebas con Vitest en 53 archivos (stores, composables, componentes, layout, `app.js` y las 29 páginas), con **100 % de cobertura** de sentencias, ramas, funciones y líneas sobre todo el código del frontend. El detalle y los cuatro defectos hallados y corregidos durante el desarrollo están en [`pruebas.md`](./pruebas.md).

## 7. Despliegue

La aplicación corre en un contenedor Docker sobre el servidor Linux del docente, en el
puerto 8084. El procedimiento está en [`instalacion.md`](./instalacion.md) y
[`08_despliegue_docker_servidor_docente.md`](./08_despliegue_docker_servidor_docente.md).
Durante el despliegue hubo limitaciones del servidor (cuota de disco, configuración del
runtime de contenedores sin privilegios) que se resolvieron y quedaron documentadas.

## 8. Dificultades y aprendizajes

Dificultades registradas en [`problemas-tecnicos.md`](./problemas-tecnicos.md): cortes
en las transmisiones en vivo, un merge directo sin PR en el sprint 3 (incidente de
proceso documentado) y las trampas del servidor de despliegue.

**Reflexión personal.** Este proyecto fue mi primera experiencia usando Claude como
asistente de desarrollo, y también la primera vez que trabajé con Inertia.js y con una
arquitectura monolítica. Hasta ahora había pensado las aplicaciones web como un backend
y un frontend separados que se comunican por una API. Con Laravel, Inertia y Vue
descubrí que el servidor puede entregar directamente las páginas con sus datos, sin
mantener dos proyectos. Al principio me costó entender cómo viaja la información entre
el controlador y el componente Vue, y varios problemas de cableado (registrados en
[`decisiones.md`](./decisiones.md)) me sirvieron para comprender el flujo completo de una
petición.

Usé a Claude de dos maneras. De forma **libre**, para consultar dudas, explorar
alternativas y resolver errores a medida que aparecían. Y de forma **guiada**, integrando
su uso en el propio repositorio: el proyecto incluye archivos de instrucciones
(`CLAUDE.md` y `AGENTS.md` en `backend/`) con las convenciones del código, el flujo de
trabajo (una rama y un pull request por cambio) y las reglas de documentación. Eso hizo
que el asistente trabajara con el mismo criterio en cada sesión y que su aporte quedara
trazado como cualquier otro cambio: en ramas, pull requests, pruebas automatizadas y
registro de decisiones.

Aprendí que la ayuda de la IA no reemplaza entender lo que se incorpora. Revisar cada
cambio, exigir pruebas y dejar por escrito las decisiones fue lo que me permitió defender
el proyecto con conocimiento. Lo más difícil fue mantener ese criterio cuando el ritmo
de avance era muy rápido. Lo que haría distinto es, por un lado, incorporar antes las
pruebas automatizadas y las capturas de pantalla del manual, en vez de dejarlas para el
cierre. Y por otro, implementar **múltiples agentes de IA trabajando al mismo tiempo de
manera organizada y guiada**, cada uno con una tarea acotada (por ejemplo, uno en el
backend, otro en el frontend y otro en las pruebas y la documentación), coordinados por
las mismas instrucciones del repositorio y revisados por mí antes de integrar.

## 9. Aporte propio

Proyecto individual: la totalidad del análisis, diseño, backend, frontend, pruebas,
integración continua, despliegue y documentación fue realizada por la estudiante, con el
uso de asistentes de inteligencia artificial permitido por el dispositivo (sin
restricciones ni obligación de declararlo). El asistente utilizado fue Claude (Claude
Code), tanto de manera libre como guiada por las instrucciones del repositorio (ver la
sección 8). Cada cambio pasó por una rama, un pull request y la integración continua.

## 10. Mejoras futuras

- Recuperación de contraseña por correo (RF-18).
- Notificaciones por correo, SMS o WhatsApp para recordar turnos.
- Mercado Pago con credenciales de producción (hoy funciona en modo de prueba) y cobro de una seña al reservar.
- Aplicación móvil o PWA.
- Redespliegue automático desde CI al servidor.
- Reportes con exportación (PDF o CSV).
- Extender los servicios con inyección de dependencias y las Policies a los controladores que todavía consultan Eloquent directamente (agendas, resumen, chats, disponibilidad), y llevar el patrón Repository a los demás modelos (hoy solo los turnos lo tienen). El Observer de estado de turno hoy solo registra en el log; podría enviar una notificación a la clienta (correo o WhatsApp).
- Más stores de Pinia (por ejemplo, el borrador de una reserva) y más lógica reutilizable en composables; pruebas de punta a punta en un navegador real (las del frontend usan jsdom y dobles de Inertia).

## 11. Conclusiones

Se cumplieron los objetivos del anteproyecto y se los superó con la ampliación multi-profesional, con una aplicación desplegada, una suite de 383 pruebas automatizadas del backend y 261 del frontend, con 100 % de cobertura, y documentación completa con manual de usuario. La conclusión principal es la **facilidad y rapidez** con la que pude construir el proyecto gracias a la ayuda de Claude: un trabajo de este alcance, con una arquitectura que nunca había usado, habría sido mucho más lento y difícil sin una herramienta así, que antes no teníamos disponible. Esa velocidad exige criterio, porque lo construido hay que comprenderlo, probarlo y poder explicarlo. Con ese cuidado, la IA fue un acelerador del aprendizaje y no un atajo.

## 12. Referencias

Documentación del proyecto en [`docs/`](./README.md); Acta Acuerdo y Dispositivo de PP
III; documentación oficial de Laravel, Inertia.js, Vue y Docker.

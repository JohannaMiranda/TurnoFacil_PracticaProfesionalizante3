# Stack tecnológico

Documentación técnica del stack elegido para **TurnoFácil**, exigida para el
Sprint 2 (Acta Acuerdo, punto 1.7; Dispositivo, Sección 12): backend, frontend,
base de datos, herramientas de control de versiones, gestión de proyecto,
pruebas y despliegue, requisitos del entorno de desarrollo, y la justificación
técnica de cada elección. Complementa a
[`04_arquitectura.md`](./04_arquitectura.md) (que ya justifica el estilo
arquitectónico monolito Laravel+Inertia frente a SPA+API o microservicios): este
documento se concentra en *qué versiones y herramientas concretas* componen ese
stack, no en por qué se eligió esa arquitectura.

## 1. Backend

| Componente | Elección | Versión |
|---|---|---|
| Lenguaje | PHP | `^8.3` |
| Framework | Laravel | `^13.17` |
| Puente Inertia (servidor) | `inertiajs/inertia-laravel` | `^3.3` |
| Gestor de dependencias | Composer | — |

**Justificación**: Laravel es el framework de referencia del ecosistema PHP para
aplicaciones web con autenticación, autorización, ORM y enrutamiento integrados
"de fábrica" — exactamente lo que necesita el dominio de TurnoFácil (usuarios con
rol, turnos, servicios), sin tener que ensamblar esas piezas desde cero ni evaluar
alternativas de menor adopción para un proyecto de un cuatrimestre. PHP 8.3 es la
versión mínima exigida por Laravel 13 y aporta mejoras de tipado (propiedades
tipadas, enums nativos) que se aprovechan en el modelo de datos (por ejemplo, el
campo `rol` de `usuarios` y el `estado` de `turnos`, ver
[`03_modelo_de_datos.md`](./03_modelo_de_datos.md)).

## 2. Base de datos

| Entorno | Motor | Notas |
|---|---|---|
| Producción | **MySQL** | Motor definitivo de despliegue; el proyecto debe ser escalable, y MySQL es un motor cliente-servidor probado en producción, con soporte de índices, réplicas y herramientas de administración maduras. |
| Desarrollo y pruebas previas al despliegue | **SQLite** | Motor local de conveniencia: no requiere instalar ni administrar un servidor de base de datos aparte para desarrollar o correr la suite de tests. |

**Justificación**: Eloquent (el ORM de Laravel) abstrae las diferencias de
dialecto SQL entre SQLite y MySQL, por lo que se puede desarrollar y correr los
tests localmente contra SQLite sin reescribir modelos ni migraciones, y desplegar
en producción contra MySQL cambiando únicamente la configuración de conexión
(`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
`DB_PASSWORD`), como ya se documentó en
[`04_arquitectura.md`](./04_arquitectura.md) (sección 7) y en
[`08_despliegue_docker_servidor_docente.md`](./08_despliegue_docker_servidor_docente.md)
(el contenedor `db` del `docker-compose.yml` corre `mysql:8.0`). MySQL no es una
alternativa entre varias: es un requisito del proyecto por su necesidad de
escalabilidad en producción; SQLite es solo el motor de conveniencia mientras el
proyecto no está desplegado.

## 3. Frontend

| Componente | Elección | Versión |
|---|---|---|
| Framework de UI | Vue | `^3.5.42` (Composition API, `<script setup>`) |
| Puente Inertia (cliente) | `@inertiajs/vue3` | `^2.0.0` |
| CSS | Tailwind CSS | `^4.0.0` (vía `@tailwindcss/vite`) |
| Build tool | Vite | `^8.0.0` |
| Plugin de Vue para Vite | `@vitejs/plugin-vue` | `^6.0.8` |
| Integración Laravel–Vite | `laravel-vite-plugin` | `^3.1` |

**Justificación**: Vue 3 con Composition API es la continuidad natural del
scaffolding inicial de Laravel, que trae soporte de primera clase para Inertia +
Vue (ver `04_arquitectura.md`, sección 7); no se evaluaron React ni Svelte porque
cambiar de framework de UI no aporta ningún beneficio a este proyecto y sí una
curva de aprendizaje adicional para una sola desarrolladora en un cuatrimestre.
Tailwind CSS se eligió por sobre escribir CSS a mano o usar un framework de
componentes prearmado (Bootstrap, Vuetify) porque permite construir las vistas
por rol (catálogo, agenda, panel de administración) con clases utilitarias
directamente en los componentes `.vue`, sin mantener hojas de estilo separadas ni
pelear con la especificidad de CSS a medida que crece la cantidad de pantallas.
Vite es el build tool que Laravel integra por defecto desde la versión 13
(reemplazo de Laravel Mix): compila los assets de `resources/js/` y `resources/css/`
con recarga en caliente durante el desarrollo (`npm run dev`) y un build optimizado
para producción (`npm run build`), como ya se describe en
`04_arquitectura.md` (sección 4).

## 4. Herramientas

### 4.1. Control de versiones

- **Git** + **GitHub**, con el repositorio del proyecto (`TurnoFacil_PracticaProfesionalizante3`)
  privado y el docente incorporado como colaborador con permisos de lectura,
  conforme al Acta Acuerdo (punto 1.7).
- **Convención de trabajo**: una rama por tarea/feature y un Pull Request por
  cambio (Rúbrica 1, Dispositivo, Sección 12); los PR se integran a `master`
  recién al cierre de cada sprint, según lo acordado con el docente a partir de
  su devolución sobre la Entrega 1 (evitar que los PR queden abiertos
  indefinidamente sin ningún criterio de integración).

### 4.2. Gestión de proyecto

- **GitHub Issues** para registrar tareas puntuales y su seguimiento, agrupadas
  por sprint en un milestone (uno por sprint, p. ej.
  [Sprint 3](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/milestone/1)).
- **GitHub Projects** (tablero Kanban) como tablero de gestión ágil, exigido por
  la Rúbrica 1 ("issues y tablero actualizados"):
  [TurnoFácil — Tablero Sprint](https://github.com/users/JohannaMiranda/projects/2).
- **GitHub Discussions**, con las categorías *Anuncios*, *Preguntas*, *Dudas de
  consigna*, *Problemas técnicos* y *Horario de trabajo*, como canal oficial de
  comunicación con el docente (Acta Acuerdo, punto 1.7), donde se registra
  semanalmente el horario de trabajo y se referencian los Pull Requests de
  evidencia (ver [`bitacora-transmisiones.md`](./bitacora-transmisiones.md)).

**Justificación**: se usan las herramientas nativas de GitHub (Issues, Projects,
Discussions) en lugar de un servicio externo (Trello, Jira, Slack) porque el
repositorio del proyecto ya vive en GitHub y el Acta Acuerdo exige que la
comunicación oficial y la documentación queden versionadas ahí mismo (al ser
repositorios privados, sin Wiki pública); sumar una herramienta externa
duplicaría el lugar de referencia sin necesidad, para un proyecto individual.

### 4.3. Pruebas

| Herramienta | Uso | Versión |
|---|---|---|
| PHPUnit | Framework de tests (Feature y Unit) | `^12.5.12` |
| Mockery | Dobles de prueba (mocks/stubs) | `^1.6` |
| FakerPHP | Generación de datos de prueba en factories | `^1.23` |
| Laravel Pint | Formateo de código (estilo PSR-12) | `^1.27` |
| Laravel Pail | Visor de logs en desarrollo | `^1.2.5` |
| Nunomaduro Collision | Salida de errores legible en consola/CLI | `^8.6` |

**Justificación**: PHPUnit es el framework de pruebas que trae Laravel por
defecto, con `tests/Feature/` (pruebas de extremo a extremo por caso de uso HTTP,
según `04_arquitectura.md`) y `tests/Unit/` (reglas de dominio aisladas) ya
scaffoldeados en el proyecto; no se evaluó Pest (alternativa con sintaxis más
concisa) porque el objetivo de esta materia es demostrar dominio de pruebas
automatizadas, no elegir la sintaxis más moderna, y PHPUnit tiene más
documentación y soporte para quien lo usa por primera vez. El detalle del plan
de pruebas, casos y cobertura se documentará en `docs/pruebas.md` (pendiente,
Sprint 4 en adelante) y la ejecución en CI se incorpora recién a partir del
Sprint 6, según lo acordado (`01_requisitos_oficiales.md`, sección 4).

### 4.4. Despliegue

Ver el detalle completo en
[`08_despliegue_docker_servidor_docente.md`](./08_despliegue_docker_servidor_docente.md).
En síntesis: **Docker**, sobre un servidor Linux provisto por el docente y
compartido entre los proyectos de la cátedra, con acceso por SSH (usuario
`miranda`) y publicación exclusiva en el puerto **8084**. No es una elección
entre alternativas de hosting (Railway, Render, hosting compartido): es la
infraestructura de despliegue obligatoria comunicada por la cátedra para la
Parte B de esta Práctica Profesionalizante.

## 5. Requisitos del entorno de desarrollo

| Requisito | Versión mínima | Uso |
|---|---|---|
| PHP | 8.3 | Ejecutar la aplicación Laravel y sus tests. |
| Composer | 2.x | Instalar dependencias de backend (`composer install`). |
| Node.js | 24.x (LTS) | Compilar assets de frontend con Vite (`npm install && npm run dev`/`build`). |
| npm | Incluido con Node 24 | Gestor de paquetes de frontend. |
| Git | Cualquier versión reciente | Control de versiones. |
| SQLite | Incluido en PHP (extensión `pdo_sqlite`) | Base de datos local de desarrollo, sin instalación de servidor aparte. |
| MySQL | 8.0 (solo si se prueba localmente contra el motor de producción) | Opcional en desarrollo; obligatorio en el contenedor `db` de producción (ver sección 2). |

Estos requisitos son consistentes con la etapa `frontend-build` (`node:24-alpine`)
y la etapa `app` (`php:8.3-fpm`, con `pdo_mysql`) del `Dockerfile` documentado en
`08_despliegue_docker_servidor_docente.md`: el entorno de desarrollo y el de
producción usan las mismas versiones base de PHP y Node, para minimizar
diferencias de comportamiento entre ambos.

## 6. Próximos pasos

Este documento cierra la documentación técnica inicial exigida para la Entrega 1
(anteproyecto). El detalle de instalación reproducible paso a paso (RNF-09,
`requerimientos.md`) se redactará en `docs/instalacion.md` (pendiente), y los
wireframes y el mapa de navegación por rol, en `docs/diseno-interfaz.md`
(pendiente).

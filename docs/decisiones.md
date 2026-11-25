# Registro de decisiones técnicas

Este documento registra decisiones técnicas relevantes del proyecto, junto con el
proceso de prueba y verificación que las respalda, a los fines de dejar evidencia de
trabajo y de las razones detrás de cada cambio no trivial.

## Integración de Inertia.js con Vue en el monolito Laravel

**Fecha:** 13/09/2026
**Rama / PR:** [`feat/wire-inertia-vue`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/pull/10)

### Contexto

El proyecto se armó como un monolito Laravel con Inertia.js + Vue como capa de
frontend (en vez de una SPA separada; ver el commit
[`5189ffe`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/commit/5189ffe)
que elimina la carpeta `frontend/` con la SPA Vue independiente que se había
evaluado inicialmente). El scaffolding de Laravel ya traía instaladas las
dependencias de Inertia (`inertiajs/inertia-laravel` en Composer,
`@inertiajs/vue3` en npm), pero el cableado end-to-end (middleware, vista raíz,
página Vue de ejemplo, configuración de Vite) todavía no estaba completo ni
probado.

### Trabajo realizado

1. Se configuró `resources/js/app.js` con `createInertiaApp`, resolviendo páginas
   Vue desde `resources/js/Pages/**/*.vue` vía `import.meta.glob`.
2. Se creó la vista raíz `resources/views/app.blade.php` (con las directivas
   `@vite`, `@inertiaHead` e `@inertia`) y se eliminó `welcome.blade.php`, que
   quedaba obsoleta al pasar a renderizar todo a través de Inertia.
3. Se actualizó `routes/web.php` para que la ruta `/` responda con
   `Inertia::render('Welcome', [...])` en lugar de una vista Blade tradicional.
4. Se creó la primera página Vue de prueba, `resources/js/Pages/Welcome.vue`.

### Problemas encontrados durante la verificación y sus arreglos

Antes de dar por terminada la integración, se corrió el proceso de build y se
levantó el servidor local para confirmar que la cadena completa (ruta → Inertia →
Vue → navegador) funcionaba, no solo que el código "se veía bien". Ese paso de
verificación encontró dos problemas que el cableado inicial no cubría:

- **Middleware de Inertia sin registrar.** La clase
  `App\Http\Middleware\HandleInertiaRequests` ya existía en el proyecto (generada
  por el scaffolding), pero no estaba dada de alta en el stack `web` de
  `bootstrap/app.php`. Sin este middleware, Inertia no comparte los datos ni
  intercepta las respuestas correctamente. Se agregó su registro explícito con
  `$middleware->web(append: [HandleInertiaRequests::class])`.
- **Falta el plugin de Vue en Vite.** `vite.config.js` no incluía
  `@vitejs/plugin-vue` (aunque el paquete sí estaba instalado en
  `package.json`). Sin él, Vite no sabe interpretar los archivos `.vue` y el
  build fallaba con el error `[PARSE_ERROR] Unexpected JSX expression` al toparse
  con el bloque `<script setup>` de `Welcome.vue`. Se agregó el plugin `vue()` a
  la lista de `plugins` de Vite.

### Verificación realizada

- `php artisan route:list`: confirma que las rutas cargan sin errores tras
  registrar el middleware (antes del fix no fallaba en este comando, pero el
  middleware faltante hubiera roto el comportamiento en runtime).
- `npm run build`: falló primero con el error de parseo de `.vue` descripto
  arriba; tras agregar `@vitejs/plugin-vue`, compiló correctamente y generó
  `public/build/manifest.json` junto con los assets de `app.js`/`app.css`.
- `php artisan serve` + `curl http://127.0.0.1:8000/`: se levantó el servidor
  local, se pidió la ruta `/` y se inspeccionó el HTML devuelto. La respuesta
  contiene el atributo `data-page` con
  `{"component":"Welcome","props":{...,"appName":"Laravel"},...}`, y las
  etiquetas `<link>`/`<script>` apuntando a los assets compilados de Vite
  (`app-*.css`, `app-*.js`). Esto confirma que el servidor arma correctamente la
  respuesta de Inertia y que el bundle de Vue se sirve.
- **Verificación visual en navegador (13/09/2026, verificación posterior).**
  Ante la falta de `chromium-cli` y de herramientas de `claude-in-chrome`
  conectadas en este entorno Windows, se usó Google Chrome instalado
  localmente en modo headless (`chrome.exe --headless=new --screenshot=...`)
  contra `http://127.0.0.1:8000/` para capturar una screenshot de la página
  renderizada, y `chrome.exe --headless=new --dump-dom` para inspeccionar el
  HTML final generado por Vue en el cliente. El resultado confirma que el
  componente Vue se monta correctamente: el `<div id="app">` queda con el
  atributo `data-v-app`, y adentro aparece exactamente el `<h1>` y el `<p>`
  esperados de `Welcome.vue`
  (`<h1 class="text-3xl font-semibold">Laravel</h1><p class="text-gray-600">Gestión
  de turnos, clientas y servicios para un emprendimiento de manicura.</p>`),
  sin errores de consola de la aplicación. La screenshot mostraba algunas
  palabras del párrafo con un color distinto al resto; se descartó como bug
  real comparándolo contra el `dump-dom`, que muestra un único nodo de texto
  sin ningún `<span>` ni clase adicional — es decir, es un artefacto del
  renderizado de fuentes del modo headless (no hay ninguna regla de CSS en el
  proyecto que coloree palabras sueltas), no un problema de la aplicación. El
  texto "Laravel" en el título corresponde a `APP_NAME` en el `.env` local
  (el componente usa `config('app.name')` como prop, con fallback a
  "TurnoFácil" solo cuando esa variable no está definida), por lo que también
  es el comportamiento esperado y no un error.

### Lección para próximos cableados de frontend

No alcanza con que el código "se vea correcto": correr el build y levantar el
servidor real detectó dos fallas (middleware sin registrar, plugin de Vite
faltante) que una simple lectura del código no hubiera mostrado. Para cualquier
integración de frontend nueva, conviene repetir este mismo proceso — build +
servidor + inspección de la respuesta — antes de dar la tarea por terminada.

## Motor de base de datos de producción: MySQL

**Fecha:** 16/09/2026
**Rama / PR:** [`sprint2/arquitectura`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/pull/34)

### Contexto

`04_arquitectura.md` describía originalmente a SQLite como motor "por defecto" y
mencionaba una eventual migración a MySQL/PostgreSQL solo "si el despliegue
final lo requiere", como si fuera una alternativa condicional entre varias.

### Decisión

El proyecto debe ser escalable y se despliega en producción sobre **MySQL**:
es el motor definitivo de base de datos, no una opción entre varias. **SQLite**
queda como motor de conveniencia exclusivamente para desarrollo local y para las
pruebas previas al despliegue, sin requerir instalar ni administrar un servidor
de base de datos aparte durante esa etapa.

### Justificación

Eloquent (el ORM de Laravel) abstrae el dialecto SQL entre ambos motores, por lo
que desarrollar contra SQLite y desplegar contra MySQL no exige tocar modelos ni
migraciones — solo cambiar la configuración de conexión. Esto permite mantener
la conveniencia de SQLite en desarrollo sin resignar el motor cliente-servidor
que el proyecto necesita en producción por requisito de escalabilidad. Se
corrigieron en consecuencia la tabla de capas y la tabla de justificación
técnica de `04_arquitectura.md` (sección 2 y sección 7), que hasta ese momento
describían la elección como condicional en lugar de un requisito ya definido.

## Infraestructura de despliegue: servidor Linux del docente con Docker

**Fecha:** 16/09/2026
**Rama / PR:** [`sprint2/despliegue-docker`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/pull/36)

### Contexto

El Dispositivo PP III exige documentar un servicio de despliegue como parte del
stack tecnológico (`stack.md`, sección 4.4), pero hasta este momento el proyecto
no tenía definida su infraestructura de producción.

### Decisión

TurnoFácil se despliega en un **servidor Linux administrado por el docente**,
compartido entre los proyectos de todos los/as estudiantes de la Parte B, en un
**contenedor Docker exclusivo** del proyecto. El acceso administrativo es por
**SSH** con el usuario asignado **`miranda`**, y la aplicación se publica
**exclusivamente en el puerto `8084`** (mismo puerto usado también para el
acceso SSH), sin mapear otros puertos al host.

### Justificación

No es una elección entre alternativas de hosting (Railway, Render, hosting
compartido): es la infraestructura obligatoria comunicada por la cátedra para
todos los proyectos de esta Práctica Profesionalizante. Docker resuelve el
problema de que varios proyectos de estudiantes, con dependencias y versiones
potencialmente distintas, convivan aislados en el mismo servidor físico/virtual,
y le permite al docente aplicar un procedimiento de despliegue uniforme
(`docker compose build && docker compose up -d`) sin importar el stack
particular de cada proyecto. El detalle completo —estructura esperada del
`Dockerfile` y del `docker-compose.yml`, y el procedimiento de despliegue— está
documentado en
[`08_despliegue_docker_servidor_docente.md`](./08_despliegue_docker_servidor_docente.md).

## Divergencia detectada en la cadena de PRs de bitácora del 22/09

**Fecha:** 28/09/2026
**Rama / PR:** revisión de cierre de tareas de Sprint 3, sin PR de código propio.

### Contexto

Al revisar el estado de los PRs abiertos de Sprint 3 se reconfirmó la cadena de
bitácoras del 22/09 (PR #49 → #50 → #65 → #68 → #69, cada uno con la rama del
anterior como base), ya identificada como pendiente de resolver al cierre del
sprint según la propia bitácora (entrada del 24/09, 08:30–09:30). Esa entrada
solo registraba que la cadena existía y que se resolvería más tarde; no se había
verificado todavía si el merge en cadena planeado (49→50→65→68→69, en orden)
iba a poder aplicarse sin conflictos.

### Hallazgo

`git merge-base` entre cada rama hija y el tip actual de su rama base muestra
que las **cuatro ramas hijas (#50, #65, #68, #69) divergieron de sus respectivas
ramas base**: el commit que GitHub reporta como base de cada una ya no es
ancestro del punto donde esa rama hija se creó. Esto coincide con que GitHub
marca esos cuatro PRs como `CONFLICTING` en vez de `MERGEABLE`. En la práctica
esto significa que el plan original ("mergear la cadena en orden, cada PR ya
trae los commits del anterior") no alcanza tal cual estaba pensado: al llegar
al cierre del sprint va a hacer falta resolver conflictos manualmente (o
rebasear) en al menos alguno de los cuatro merges, no un simple fast-forward
sucesivo.

Los cuatro PRs de bitácora restantes que sí están basados directo en `master`
(#72, #78, #79, #80) no tienen este problema — están `MERGEABLE` cada uno por
separado contra el estado actual de `master`.

### Decisión

Documentar el hallazgo y dejar la resolución para el cierre del sprint, junto
con el resto de la integración de PRs acumulados — mismo criterio ya acordado
para esta cadena. No se tocó ninguna rama ni PR de la cadena en esta revisión.

### Verificación realizada

`git fetch` de las 5 ramas de la cadena y `git merge-base <hija> <base>`
comparado contra `git rev-parse <base>` para cada uno de los 4 pares
consecutivos, confirmando divergencia en los 4; `gh pr view --json mergeable`
sobre los 10 PRs abiertos de Sprint 3 para contrastar el estado reportado por
GitHub.

## Migraciones y seeders del modelo de datos (Sprint 3)

**Fecha:** 23/09/2026
**Rama / PR:** `feat/migraciones-seeders-modelo-datos`

### Contexto

Primera implementación de código del Sprint 3 (issue #61): migraciones y
seeders de las cuatro entidades documentadas en `03_modelo_de_datos.md`.

### Decisión

- La tabla y el modelo Eloquent de autenticación de Laravel (`users` / `User`)
  se renombraron a `usuarios` / `Usuario`, con los campos exactos del
  diccionario de datos (`nombre`, `apellido`, `telefono`, `rol`) en lugar del
  `name` único que trae el scaffolding por defecto; se quitaron `email_verified_at`
  y `remember_token`, que no forman parte del modelo documentado. `config/auth.php`
  se actualizó para apuntar el provider de autenticación a `Usuario::class`.
- Los campos enumerados del modelo (`rol`, `dia_semana`, `estado` de turno) se
  implementaron como PHP backed enums (`app/Enums/`) en lugar de strings
  sueltos, para que Eloquent los tipe y valide automáticamente (RNF-08).
- El seeder de la administradora (`AdministradoraSeeder`) lee `ADMIN_EMAIL` y
  `ADMIN_PASSWORD` desde el entorno y **falla explícitamente** (`RuntimeException`)
  si no están definidas, en lugar de usar un valor de ejemplo fijo como
  respaldo silencioso — así se cumple al pie de la letra lo que exige
  `roles-y-permisos.md` para que RF-18 sea funcional con esa cuenta. Ambas
  variables se agregaron a `backend/.env.example` (vacías, a completar por
  quien instale el proyecto).
- Se agregaron `ServicioSeeder` y `DisponibilidadSeeder` con datos de ejemplo
  (catálogo y franjas horarias de lunes a viernes) para tener un entorno de
  desarrollo utilizable de inmediato tras `migrate:fresh --seed`.

### Justificación

Seguir el diccionario de datos al pie de la letra (nombres de tabla, campos y
tipos) evita que el modelo de datos ya evaluado por el docente (Sprint 2,
Entrega 1) diverja del código real a partir del Sprint 3. Falla explícita en
el seeder de administradora en lugar de un valor fijo es la única forma de
cumplir la exigencia textual de `roles-y-permisos.md` ("nunca un valor de
ejemplo fijo en el código del seeder").

### Problema encontrado y arreglo

Al correr `migrate:fresh --seed` por primera vez, `DisponibilidadSeeder` falló
con `no such table: disponibilidads`: la pluralización automática de Eloquent
(basada en reglas del inglés) convierte `Disponibilidad` en `disponibilidads`
en lugar de `disponibilidades`. Se corrigió agregando `protected $table =
'disponibilidades';` explícito al modelo `Disponibilidad` (los otros tres
modelos no lo necesitan porque su pluralización en inglés coincide por
casualidad con la española: `usuario→usuarios`, `servicio→servicios`,
`turno→turnos`). Verificado corriendo `migrate:fresh --seed` contra SQLite
local y `php artisan test` (suite en verde) tras el arreglo.

## Registro de clienta y archivos de idioma (Sprint 3)

**Fecha:** 23/09/2026
**Rama / PR:** [`feat/us-01-registro-clienta`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/pull/67)

### Contexto

Primera pantalla real de la aplicación (US-01, RF-01): formulario de registro
de clienta, según el diseño de rutas de `diseno-api.md` y el wireframe de
`diseno-interfaz.md`.

### Decisión

- La validación del `password` sigue exactamente lo documentado (requerido,
  mínimo 8 caracteres), sin agregar un campo de confirmación que el wireframe
  no tiene.
- `Usuario::create()` no llama a `Hash::make()` manualmente: el cast
  `'password' => 'hashed'` del modelo ya hashea el valor en texto plano al
  asignarlo, evitando duplicar esa responsabilidad entre el controller y el
  modelo.
- La violación de unicidad de email por una condición de carrera (dos
  registros concurrentes con el mismo email) se captura explícitamente
  (`UniqueConstraintViolationException`) y se traduce a un error de
  validación legible, en vez de dejar pasar un `500` crudo — así se cumple
  RNF-10 también en ese caso límite, no solo en el camino feliz.

### Problema encontrado y arreglo: faltaban los archivos de idioma

Al verificar el mensaje real que recibiría la usuaria ante un email
duplicado, se encontró que el proyecto **no tenía ningún archivo en
`lang/`**: con `APP_LOCALE=es` pero sin `lang/es`, Laravel devolvía la clave
de traducción cruda (por ejemplo `"validation.unique"`) en lugar de un
mensaje legible — para **cualquier** validación de la aplicación, no
solamente esta, incumpliendo RNF-10 ("100 % de los errores 4xx/5xx
manejados con un mensaje comprensible"). El test original
(`assertSessionHasErrors('email')`) no lo detectaba porque solo verifica que
exista un error en esa clave, no el contenido del mensaje.

Se corrigió publicando `lang/en` (`php artisan lang:publish`, comando nativo
de Laravel, sin agregar dependencias) y agregando `lang/es/validation.php`,
`auth.php`, `passwords.php` y `pagination.php` con las traducciones al
español, más los nombres de campo del dominio (`nombre`, `apellido`,
`telefono`, `password` → "contraseña"). Verificado con
`php artisan tinker` invocando el validador directamente: el mismo caso que
antes devolvía `"validation.unique"` ahora devuelve `"El email ya está en
uso."`.

### Verificación realizada

`php artisan test` (5/5 en verde, incluye 3 tests nuevos de RF-01),
`npm run build`, y un flujo real end-to-end con `curl` contra el servidor
local (con token CSRF real): `POST /registro` responde `302` a `/` y la
cuenta queda creada en la base de datos con el rol correcto.

## Inicio de sesión (Sprint 3)

**Fecha:** 23/09/2026
**Rama / PR:** [`feat/us-02-inicio-sesion`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/tree/feat/us-02-inicio-sesion)

### Contexto

Segunda historia del núcleo de autenticación (US-02, RF-02): login con email
y contraseña para ambos roles (clienta y administradora), contraparte del
registro implementado en US-01.

### Decisión

- El error de credenciales inválidas se adjunta siempre a la clave `email`
  del formulario (`ValidationException::withMessages(['email' => ...])`),
  sea cual sea el dato que en realidad falló, para cumplir la regla de
  negocio de RF-02 de no revelar si el error es el email o la contraseña.
  El mensaje reutiliza `auth.failed` (`lang/es/auth.php`), ya publicado
  durante US-01.
- En esta versión (US-01) no se agregó límite de intentos: la propia
  historia de usuario lo aclaraba ("Máximo de intentos no limitado en esta
  versión"). **Esa decisión quedó superada:** el login hoy limita los intentos
  fallidos con `RateLimiter` (5 por minuto, por combinación de email e IP; ver
  `AuthenticatedSessionController` y el PR #253).
- El logout (cierre de sesión) no se incluyó acá: es una historia aparte
  (US-03, issue #55) con su propio criterio de aceptación.

### Dependencia con US-01 y migraciones

`feat/us-02-inicio-sesion` necesita el modelo `Usuario` (tabla `usuarios`,
roles) y los archivos de idioma agregados por `feat/migraciones-seeders-modelo-datos`
(PR #66) y `feat/us-01-registro-clienta` (PR #67). Como esos dos PR seguían
abiertos, se los mergeó primero a `sprint3` (la rama de integración del
sprint) para que esta y las próximas ramas feature partan de una base con
el dominio real, en vez de duplicar un modelo de usuarios incompatible.

### Verificación realizada

`php artisan test` (8/8 en verde, incluye los 3 tests nuevos de RF-02:
login válido, email inexistente y password incorrecta), `vendor/bin/pint
--dirty` sin cambios pendientes, y `php artisan route:list --path=login`
confirmando el registro de `GET|POST /login`.

## Cierre de sesión (Sprint 3)

**Fecha:** 23/09/2026
**Rama / PR:** [`feat/us-03-cierre-sesion`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/tree/feat/us-03-cierre-sesion)

### Contexto

Tercera historia del núcleo de autenticación (US-03, RF-03): cerrar sesión,
para proteger la cuenta en un dispositivo compartido.

### Decisión

- El método `destroy()` se agregó al mismo `AuthenticatedSessionController`
  que ya tenía `create()`/`store()` de US-02, siguiendo el controller
  RESTful de auth que ya define `diseno-api.md` para las tres acciones
  (`create`, `store`, `destroy`), en vez de crear un controller aparte.
- `POST /logout` queda protegida por el middleware `auth` (no tiene sentido
  cerrar una sesión que no existe), a diferencia de `/login` y `/registro`
  que son `guest`.
- No se agregó ninguna vista Vue ni botón de "cerrar sesión": todavía no
  existe ninguna pantalla autenticada en la aplicación (el catálogo
  protegido es RF-07/US-07, pendiente); esta historia cubre solo el
  mecanismo de sesión en el backend, que es lo único que su criterio de
  aceptación exige.

### Verificación del criterio de aceptación

El criterio de US-03 pide comprobar que, tras cerrar sesión, "un intento de
acceder a una vista protegida redirige al login" y que "cualquier solicitud
posterior con el token anterior es rechazada". Como todavía no existe
ninguna vista protegida más allá de la propia `/logout`, se usó esa misma
ruta para probarlo de forma realista: loguear a una usuaria de verdad
(`POST /login`), cerrar sesión (`POST /logout`), y volver a pedir
`POST /logout` con la misma sesión de test — la segunda solicitud redirige
a `/login` en vez de ejecutarse, porque el middleware `auth` ya no
encuentra una sesión válida (se invalidó con `session()->invalidate()` y
se regeneró el token con `session()->regenerateToken()`).

### Verificación realizada

`php artisan test` (10/10 en verde, incluye los 2 tests nuevos de RF-03),
`vendor/bin/pint --dirty` sin cambios pendientes, y
`php artisan route:list --path=logout` confirmando el registro de
`POST /logout`.

## Merge directo de `sprint3` a `master` sin PR (24/09) — incidente de proceso

**Fecha:** 24/09/2026
**Commit:** [`0f96e33`](https://github.com/JohannaMiranda/TurnoFacil_PracticaProfesionalizante3/commit/0f96e33)

### Contexto

Inmediatamente después de mergear la PR #63, se ejecutó localmente
`git merge origin/sprint3` sobre `master` y se pusheó el resultado directo al
remoto, sin pasar por un Pull Request. Como consecuencia, `sprint3` y `master`
quedaron en el mismo commit (`0f96e33`), integrando a `master` todo el trabajo
del Sprint 3 completado hasta ese momento (US-01 a US-08, migraciones y
seeders) semanas antes del cierre formal del sprint (previsto recién junto con
la Entrega 2).

### Por qué se documenta como incidente, no como práctica válida

El flujo acordado con el docente —a partir de su devolución sobre el
desorden del repositorio en la Entrega 1— es explícito: cada tarea va en su
propia rama con su propio PR, que queda abierto durante el sprint, y los
merges a `master` se hacen recién al cierre de cada sprint, siempre vía PR.
Este merge directo salteó dos pasos de ese acuerdo a la vez: no fue al cierre
del sprint, y no pasó por PR ni por revisión. No es una interpretación válida
del criterio de "cierre anticipado"; fue un error de ejecución.

### Impacto real

No rompió nada: al momento del merge no había conflictos entre `sprint3` y
`master`, y el contenido integrado (US-01 a US-08) era exactamente el que de
todos modos iba a integrarse al cierre del sprint. El único costo es de
proceso — un merge sin el registro/revisión que da un PR — no de código ni de
datos.

### Decisión hacia adelante

No se revierte (deshacerlo generaría más ruido que dejarlo, dado que no hay
conflicto ni contenido indebido en `master`), pero se deja constancia expresa
de que **no se repite**: de acá en adelante, todo merge a `master` se hace
exclusivamente vía Pull Request y únicamente en el cierre formal de cada
sprint, sin excepciones por conveniencia. Precedente relacionado: el commit
inicial de Sprint 1 (`871154e`, fundamentación + requerimientos + roles)
también se hizo directo sobre `master` sin PR, antes de que se acordara esta
disciplina de ramas — tampoco se repitió después de esa aclaración.

## Revisión de código retrospectiva del Sprint 4 — hallazgos aplicados

**Fecha:** 14/10/2026

### Contexto

Los 8 PR del Sprint 4 (#112 a #116, #118 a #120) se mergearon sin revisión de
código (ni comentarios ni reviews en GitHub, a diferencia de los PR de
Sprint 3 como el #74), detectado al auditar el repositorio contra la hoja de
ruta del Dispositivo ("Crear pull requests por feature y realizar revisión de
código", ítem 30 del Sprint 4). Se hizo entonces, de forma retrospectiva, la
misma revisión de código que debería haberse hecho PR por PR, sobre el total
del código de Turnos acumulado en el sprint. Se encontraron y aplicaron tres
hallazgos.

### Hallazgos aplicados

1. **Índice de `turnos` anulado por `whereDate()`.** `Turno::horariosLibres()`
   filtraba con `whereDate('fecha', ...)`, que envuelve la columna en
   `DATE()` y le impide a MySQL usar el índice `(fecha, hora_inicio)` creado
   específicamente para esta consulta (comentario de la migración). Se
   cambió a `where('fecha', ...)` (comparación directa, sargable).

   Este cambio, al principio, **rompió 4 tests** (`HorariosDisponiblesTest`,
   `ReprogramarTurnoTest`, `ReservarTurnoTest`) — reveló un problema de fondo
   más serio que el índice: el cast `'fecha' => 'date'` del modelo `Turno`
   persiste con hora (`"Y-m-d 00:00:00"`), que una columna `DATE` de MySQL
   trunca automáticamente al guardar pero que SQLite (motor de los tests)
   conserva tal cual, como texto. `whereDate()` disimulaba esta
   inconsistencia extrayendo la fecha en SQL en ambos motores; una vez
   quitado, la comparación directa dejó de matchear en SQLite. Se corrigió
   de raíz cambiando el cast a `'fecha' => 'date:Y-m-d'`, que fuerza el
   formato sin hora en cualquier motor. Verificado: suite completa en verde
   (87 passed, 368 assertions) tras el arreglo.

2. **Regla de modificabilidad duplicada.** `TurnoController::verificarModificable()`
   reimplementaba la misma regla ("pendiente/confirmado + ≥ 2 h de
   anticipación") que ya existía en `Turno::esModificable()` (la que calcula
   `puedeCancelar` en el historial). Se unificó: `verificarModificable()`
   ahora llama a `esModificable()`, para que un cambio futuro de la regla no
   pueda aplicarse en un solo lugar y desincronizar lo que la UI muestra de
   lo que el servidor realmente permite.

3. **Bloqueo de concurrencia demasiado amplio.** `store()`, `reprogramar()` y
   `cancelar()` bloqueaban (`lockForUpdate()`) **todas** las cuentas
   administradora del sistema antes de verificar disponibilidad, serializando
   entre sí reservas de fechas y servicios completamente distintos — en
   contra del objetivo de escalabilidad que motivó elegir MySQL como base de
   datos de producción (sección "Motor de base de datos de producción:
   MySQL" de este mismo documento). Se agregó `Turno::bloquearAgenda(Carbon $fecha)`, que bloquea en cambio las
   franjas de `Disponibilidad` del día de semana de esa fecha: dos reservas
   de fechas con distinto día de semana ya no se serializan entre sí: solo
   lo hacen las del mismo día de semana (aproximación consciente, ya que
   todavía no hay un recurso natural por fecha exacta que bloquear sin
   introducir una tabla o un lock con nombre).

### Verificación

`vendor/bin/pint --dirty` sin hallazgos y `php artisan test` en verde (87
passed, 368 assertions) tras cada uno de los tres cambios.

## Revisión de código del PR de US-13 — antes del merge (Sprint 5)

**Fecha:** 15/10/2026
**Rama / PR:** `feature/us-13-gestion-turnos-admin` → `sprint5` (PR #131)

### Contexto

A diferencia del Sprint 4 (revisión retrospectiva, ver sección anterior), acá
la revisión de código se hizo **antes** de mergear el PR, como corresponde
("crear pull requests por feature y revisar el código antes del merge",
Dispositivo, hoja de ruta). Se encontraron y aplicaron tres hallazgos sobre
`AdminTurnoController` (US-13, RF-13) antes de integrar a `sprint5`.

### Hallazgos aplicados

1. **Condición de carrera en confirmar/atender/cancelar.** Estos tres métodos
   leían el estado del turno y lo actualizaban sin bloqueo ni relectura —a
   diferencia de `reprogramar()`, que sí bloquea y relee—, por lo que dos
   solicitudes concurrentes sobre el mismo turno (p. ej. la clienta
   cancelándolo mientras la administradora lo confirma en otra pestaña)
   podían pisarse sin que ninguna de las dos viera un error. Se agregó un
   método privado `bloquear()` que relee el turno con
   `Turno::lockForUpdate()->findOrFail()` dentro de una `DB::transaction`,
   usado por los tres métodos antes de validar su estado.

2. **Duplicación de la lógica de reprogramación entre RF-11 y RF-13.**
   `AdminTurnoController::reprogramar()` repetía casi textual la transacción,
   el bloqueo de agenda y la comprobación de disponibilidad de
   `TurnoController::reprogramar()`, con la única diferencia real de que RF-13
   no exige la anticipación mínima de 2 horas de RF-11. Se extrajo a
   `Turno::reprogramarA(Carbon $nuevaFecha, string $horaInicio, ?callable
   $validarAdicional = null)`: encapsula la transacción, el bloqueo y la
   comprobación de disponibilidad: `$validarAdicional`, si se pasa, corre
   después de comprobar que el turno sigue activo y es donde
   `TurnoController` agrega la anticipación mínima que no aplica a
   `AdminTurnoController`.

3. **Fecha por defecto incorrecta en el formulario de reprogramación.** Si no
   se pasaba `fecha` por query string, el formulario mostraba por defecto la
   fecha **propia** del turno — pero si esa fecha ya pasó (turno pendiente sin
   gestionar, p. ej. la clienta no se presentó), `Turno::horariosLibres()` no
   filtra horas ya transcurridas para una fecha que no es "hoy", así que el
   formulario ofrecía horas de un día pasado que `reprogramar()` iba a
   rechazar siempre por la regla `after_or_equal:today`. El bug ya existía
   también en `TurnoController::formularioReprogramar()` (RF-11, sin tocar
   por el PR de US-13, pero con el mismo código) — se corrigió en **ambos**
   controllers: `$turno->fecha->copy()->max(Carbon::today())` en vez de
   `$turno->fecha->copy()` a secas, para no ofrecer nunca una fecha pasada
   por defecto. Se agregó un caso de prueba de regresión en los dos archivos
   de test correspondientes.

### Verificación

`vendor/bin/pint --dirty` sin hallazgos y `php artisan test` en verde (105
passed, 430 assertions, +2 respecto de antes de esta revisión: los dos casos
de regresión del hallazgo 3).

## Dockerfile y docker-compose.yml reales (Sprint 6)

**Fecha:** 03/11/2026
**Rama / PR:** `infra/dockerfile-docker-compose-produccion`

### Contexto

`docs/08_despliegue_docker_servidor_docente.md` documentaba, desde el Sprint 2,
una estructura de referencia para el `Dockerfile` y el `docker-compose.yml` del
despliegue en el servidor Linux del docente (usuario `miranda`, puerto 8084),
aclarando explícitamente que esa estructura era "documentación, sin
implementar". Esta tarea de Sprint 6 implementa los archivos reales a partir de
esa referencia. Al implementarla surgieron dos ajustes respecto de la
estructura documentada, que se registran acá como pide la sección 6 de ese
documento.

### Ajustes respecto de la estructura documentada

1. **Se agregó Nginx dentro de la imagen `app`.** La estructura de referencia
   usaba como imagen final solo `php:8.3-fpm` exponiendo el puerto 80, pero
   PHP-FPM por sí mismo no sirve HTTP: solo escucha FastCGI en el puerto 9000
   y necesita un servidor web delante que reciba las peticiones HTTP y las
   reenvíe. Sin este ajuste, el contenedor no respondería nada en el puerto
   8084. Se optó por instalar Nginx en la misma imagen `app` (en vez de sumar
   un tercer contenedor) para no romper el requisito documentado de
   "contenedor Docker exclusivo" de TurnoFácil: `docker/entrypoint.sh` arranca
   `php-fpm` en segundo plano y `nginx` en primer plano (proceso principal del
   contenedor), y `docker/nginx.conf` define el `server` que sirve
   `backend/public` y reenvía las rutas `*.php` a `php-fpm` por FastCGI en
   `127.0.0.1:9000`.
2. **El archivo `.env` del servidor pasa variables completas de Laravel, no
   solo las de base de datos.** La estructura de referencia solo definía
   `DB_*` en `environment:` del servicio `app`, asumiendo implícitamente que el
   resto de las variables de Laravel (`APP_KEY`, `APP_URL`, etc.) ya estarían
   disponibles de algún otro modo — pero la imagen no las incluye (no se
   versiona ningún `.env` dentro del repositorio). Se agregó un `.env.example`
   en la raíz del repositorio con las variables mínimas necesarias
   (`APP_KEY`, `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`,
   `DB_ROOT_PASSWORD`) que `docker-compose.yml` interpola vía `${VAR}`; en el
   servidor se copia a `.env` (no versionado, ver `.gitignore` de la raíz) con
   los valores reales, siguiendo la misma práctica de secretos por variable de
   entorno que ya describía el documento original.

3. **Falta `libonig-dev` para compilar `mbstring`.** La imagen base `php:8.3-fpm`
   no trae esa librería nativa; sin ella, `docker-php-ext-install mbstring`
   fallaba siempre (`configure: error ... oniguruma`). Se detectó al validar
   el build por primera vez con Docker ya disponible.
4. **Cambio de base Debian a Alpine (`php:8.4-fpm-alpine`) para entrar en la
   cuota de espacio del servidor del docente.** La cátedra fijó un límite de
   **1.5 GB en total** para lo que cada estudiante sube a ese servidor
   (usuario `miranda`), y no se puede instalar nada de forma global en el
   servidor: cada estudiante trabaja dentro de su propio usuario. La imagen
   `app` sobre Debian con Nginx + extensiones de PHP + Composer pesaba varios
   cientos de MB de más de lo necesario; sobre Alpine (instalando
   `$PHPIZE_DEPS`/`oniguruma-dev` solo para compilar y borrándolos después con
   `apk del .build-deps`) la imagen final quedó en **233 MB**. De paso, el PHP
   base pasó de `8.3` a `8.4`: `backend/composer.lock` ya estaba resuelto con
   paquetes `symfony/*` que requieren PHP ≥ 8.4.1 (se generó con el PHP 8.4
   local), así que `php:8.3-fpm` nunca iba a poder instalar esas dependencias
   — no era solo un ajuste de tamaño, sino un bug real que rompía el build.
   El `docker-compose.yml`/CI ya usaban PHP 8.4, así que esto los alinea.
   Nginx en Alpine sirve su configuración desde `/etc/nginx/http.d/` en vez de
   `/etc/nginx/sites-enabled/` (Debian): `docker/nginx.conf` se copia ahora a
   `/etc/nginx/http.d/default.conf`.
5. **`backend/public/hot` rompía el modo producción cuando se construía la
   imagen desde esta máquina.** Ese archivo lo genera `npm run dev` (le indica
   a Vite/Inertia que use el servidor de desarrollo en vez de los assets
   compilados); está en `backend/.gitignore` así que nunca llega por `git
   pull` a un clon limpio del servidor, pero si existe localmente al momento
   de `docker compose build`, `.dockerignore` no lo excluía y quedaba
   copiado dentro de la imagen por `COPY backend ./`, haciendo que el HTML
   apuntara a `http://[::1]:5173` (el dev server) en vez de a
   `/build/assets/...`. Se agregó `backend/public/hot` (y `backend/public/build`,
   que de todos modos se regenera en la etapa `frontend-build`) a
   `.dockerignore`.

### Verificación

Con Docker ya disponible, se validó localmente el flujo completo:
`docker compose build` (imagen `app` final: 233 MB), `docker compose up -d`,
generación de `APP_KEY` (ver nota más abajo) y `docker compose exec app php
artisan migrate --force` contra el contenedor `db`. La aplicación respondió
`200` en `http://localhost:8084/` sirviendo los assets ya compilados.

Nota operativa para el `.env` del servidor: como ese archivo solo existe fuera
del repositorio (`environment:` de `docker-compose.yml` lo interpola, no hay
`.env` dentro de la imagen), `php artisan key:generate` **no funciona dentro
del contenedor** (intenta escribir un `/var/www/html/.env` que no existe). La
`APP_KEY` se genera una sola vez fuera del contenedor (por ejemplo,
`php -r "echo 'base64:'.base64_encode(random_bytes(32));"` o `php artisan
key:generate --show` en cualquier entorno con PHP) y se pega directamente en
el `APP_KEY=` del `.env` de la raíz, antes de levantar los contenedores.

**Cuota del servidor del docente — confirmada (07/11/2026)**: el docente
confirmó que la cuota real es de **2 GB por alumno**, no 1.5 GB en total como
se había asumido al principio (ver el dato original en
`docs/08_despliegue_docker_servidor_docente.md`, sección 1). Con la imagen
`mysql:8.0` oficial (1.1 GB) más la imagen `app` en Alpine (233 MB), el total
de imágenes queda en ~1.33 GB, con margen holgado dentro de los 2 GB (sin
contar el volumen de datos, que crece con el uso real pero no con el tamaño
de las imágenes). No hace falta cambiar el motor de base de datos ni achicar
más la imagen `app` por este motivo. Sigue pendiente la prueba del despliegue
efectivo en el servidor real del docente (lo validado hasta ahora fue solo
local).

## Ampliación multi-profesional — modelo de datos (rama `sprint-ampliacion`)

**Fecha:** 06/11/2026
**Rama / PR:** `feature/profesionales-modelo-datos` (base `sprint-ampliacion`, creada desde `master`)

### Contexto

La usuaria preparó un documento de requerimientos ("TurnoFácil – Requerimientos
de la ampliación multi-profesional") para que el negocio pase de una única
profesional (la administradora) a varias (manicuristas y/o lashistas: Cynthia
Miranda, Doris Miranda, Lelia Paz), con categorías de servicio, catálogo real,
adicionales, combos y un panel propio por profesional. Es una revisión y
mejora propia, todavía sin pedido formal del docente como Product Owner — por
eso no se cargó como cambio de alcance en `docs/requerimientos.md` (sección 3
de ese documento, reservada a pedidos del docente) hasta que corresponda. La
usuaria pidió implementarlo ya, dentro del Sprint 6, asumiendo el riesgo de
tiempo (el sprint cierra el 16/11 con alcance oficial de CI/despliegue, no
funcionalidad nueva), organizado en una rama de sprint propia
(`sprint-ampliacion`, desde `master`) y una rama de feature por tarea, cada
una mergeada a `sprint-ampliacion` antes de empezar la siguiente.

### Decisiones y ajustes respecto del documento original

1. **No se crea una tabla `profesionales` separada.** El documento pide una
   tabla nueva (`id`, `nombre`, `activa`, `usuario_id`). Se decidió en cambio
   generalizar la tabla `usuarios` ya existente — mismo patrón que el
   proyecto ya usa para administradora/clienta (un enum `rol`, sin tablas
   paralelas por rol, justificado en `docs/03_modelo_de_datos.md` sección 1):
   nuevo caso `Profesional` en el enum `Rol` y columna `activo` (boolean) en
   `usuarios`. Motivo: menos tablas, sin duplicar `nombre` entre dos tablas
   que describen a la misma persona, y coherente con la convención ya
   establecida.
2. **Corrección de `manicurista_id` → `profesional_id`.** El RF-T03 del
   documento pide un índice sobre "manicurista_id", pero el resto del
   documento (sección 4, RF-T02) usa `profesional_id` de forma consistente.
   Se corrigió para que coincida con el resto del modelo.
3. **El índice de `turnos` sigue sin ser `UNIQUE`.** Aunque RF-T03 dice
   "índice único", un `UNIQUE` real sobre `(profesional_id, fecha,
   hora_inicio)` rompería el comportamiento ya probado de que un turno
   cancelado no impide volver a reservar el mismo horario (los turnos
   cancelados no se eliminan, solo cambian de estado). Se mantiene como
   índice de soporte de consulta — misma filosofía que ya documentaba
   `turnos` antes de esta ampliación — y la exclusividad real sigue
   validándose en la transacción de la capa de servicios.
4. **`turnos.profesional_id` queda nullable a nivel de esquema.** Cuando
   corre la migración de esta tarea todavía no existe ninguna fila con rol
   Profesional (se siembran en la tarea siguiente), así que no hay a quién
   asignarle los turnos que ya existan en una base de desarrollo. RNF-01 pide
   asignarlos a una profesional por defecto una vez que exista una — ese
   backfill queda para el seeder de profesionales, no para esta migración
   (ver detalle en `docs/03_modelo_de_datos.md`, sección 9.3).
5. **`servicios.duracion_min`/`duracion_max` sin `NOT NULL` estricto.** El
   proyecto no tiene instalado `doctrine/dbal` (necesario para `change()` en
   migraciones de Laravel) y agregarlo es un cambio de dependencias que no
   corresponde a esta tarea (`backend/CLAUDE.md`: "Do not change the
   application's dependencies without approval"). Se optó por columnas
   nullable con backfill de los datos existentes (`duracion_min =
   duracion_max = duracion_minutos`) en la misma migración, en vez de un
   `change()` a NOT NULL.
6. **Contrato externo de "duración" sin cambios por ahora.** Los formularios
   y la respuesta de `ServicioController`, `TurnoController`,
   `HorarioDisponibleController` y `AdminTurnoController` siguen hablando de
   `duracion_minutos` como un único número (ahora mapeado a `duracion_max`
   internamente): exponer el rango real y la categoría al ABM de servicios es
   tarea de la siguiente rama de la ampliación (`feature/profesionales-abm-admin`),
   para no mezclar el cambio de esquema con el de UI en la misma rama.
7. **`Turno::horariosLibres()`/`bloquearAgenda()` aceptan un `profesional`
   opcional, retrocompatible.** Mientras el flujo de reserva no pida elegir
   profesional (tarea `feature/profesionales-reserva`), estos métodos del
   modelo siguen funcionando exactamente igual que antes de la ampliación si
   no se les pasa profesional — evita romper `TurnoController`,
   `HorarioDisponibleController` y `AdminTurnoController` a mitad de camino
   entre esta rama y la de reserva.

### Verificación

Las 9 migraciones nuevas corrieron sin errores contra la base de desarrollo
ya poblada (no se usó `migrate:fresh`), confirmando que el backfill de
`duracion_min`/`duracion_max` y el default de `categoria` funcionan sobre
datos reales. `php artisan test` en verde (126 passed, 612 assertions, sin
cambios respecto de antes de esta rama) y `vendor/bin/pint --dirty` sin
hallazgos.

## Ampliación multi-profesional — seeders (rama `feature/profesionales-seeders`)

**Fecha:** 06/11/2026

### Bug encontrado: faltaba actualizar el CHECK del enum `rol`

Al intentar sembrar la primera profesional con `ProfesionalSeeder`, SQLite
rechazó el insert: `CHECK constraint failed: rol`. La tarea anterior
(`feature/profesionales-modelo-datos`) agregó el caso `Profesional` al enum
de PHP `App\Enums\Rol`, pero nunca tocó la restricción `CHECK ("rol" IN
('administradora', 'clienta'))` que Laravel genera en SQLite para la columna
`usuarios.rol` — esa restricción vive a nivel de base de datos, no de PHP, y
nadie la había actualizado.

No se pudo usar `Schema::table(...)->enum('rol', ...)->change()` (la forma
habitual de Laravel para alterar una columna existente) porque requiere
`doctrine/dbal`, que el proyecto no tiene instalado (agregar una dependencia
nueva no corresponde a esta tarea). SQLite tampoco soporta alterar un `CHECK`
existente con `ALTER TABLE`, a diferencia de MySQL. Se resolvió con una
migración nueva (`add_profesional_to_rol_enum_on_usuarios_table`) que:

- en SQLite, reconstruye la tabla `usuarios` completa (crea `usuarios_nuevo`
  con el `CHECK` correcto, copia los datos, borra la vieja y renombra),
  con `PRAGMA foreign_keys = OFF` alrededor de la operación — por eso la
  migración corre con `$withinTransaction = false`, ya que ese pragma no
  tiene efecto dentro de una transacción activa en SQLite;
- en MySQL (producción), usa `ALTER TABLE ... MODIFY rol ENUM(...)` por SQL
  nativo, que no necesita `dbal`.

Queda como lección para las migraciones restantes de esta ampliación: cada
vez que se agregue un caso nuevo a un enum de PHP que ya tiene una columna
`enum()` existente en la base de datos, hace falta una migración explícita
para el `CHECK`/`ENUM` de esa columna — el cast de PHP solo no alcanza.

### Contenido de la tarea

- `ProfesionalSeeder` nuevo: siembra a Cynthia Miranda, Doris Miranda y Lelia
  Paz (rol Profesional) con sus especialidades, usando el mismo patrón de
  `AdministradoraSeeder` (email/contraseña reales por variable de entorno,
  para que RF-18 funcione también para este rol). También reasigna a
  Cynthia (por defecto) cualquier turno que haya quedado sin `profesional_id`
  (RNF-01).
- `ServicioSeeder`: reemplaza el catálogo de ejemplo por el real (secciones
  3.1/3.2 del documento de requerimientos) y asigna a cada profesional todos
  los servicios de las categorías que atiende (`profesional_servicio`).
- `DisponibilidadSeeder`: horario real de Doris (lunes/miércoles/viernes
  uñas, martes/jueves/sábado pestañas y cejas, combo mixto solo el lunes).
  Cynthia y Lelia quedan con el mismo horario de uñas que Doris como
  **placeholder** (el documento original deja sus horarios "pendientes por
  definir"; la usuaria confirmó usar ese placeholder hasta poder cargar los
  reales).
- `docs/roles-y-permisos.md`: nueva sección "3. Profesional", y ajustes en
  las secciones de Administradora y Clienta para reflejar que la
  administradora ya no es quien atiende los turnos.

### Verificación

`php artisan db:seed` corrido de punta a punta sobre la base de desarrollo
(con las 3 profesionales, 24 servicios del catálogo real, especialidades y
disponibilidad de las 3); verificado por tinker que cada profesional tiene
los servicios y la disponibilidad esperados, y que no quedó ningún turno sin
`profesional_id`. `php artisan test` en verde (126 passed, 612 assertions) y
`vendor/bin/pint --dirty` sin hallazgos.

## Ampliación multi-profesional — ABM de profesionales y servicios (rama `feature/profesionales-abm-admin`)

**Fecha:** 06/11/2026

### Contenido de la tarea

- `ProfesionalController` nuevo: alta (crea el usuario con rol Profesional,
  sus especialidades y los servicios que ofrece en una sola operación — no
  puede existir una profesional sin usuario, RF-M02), edición (reemplaza por
  completo especialidades y servicios ofrecidos, no es un merge incremental)
  y baja lógica (RF-M04). Rutas bajo `/admin/profesionales/*`, protegidas por
  el mismo middleware `administradora` que el resto del panel — gestionar
  profesionales es tarea de la administradora, no de las profesionales entre
  sí.
- `ServicioController` dejó de usar el shim de la tarea 1
  (`duracion_minutos` mapeado a `duracion_max`): ahora el formulario y la
  validación piden directamente `categoria`, `duracion_min`, `duracion_max`
  y `es_adicional` (RF-S01, RF-S02). Esto rompía los tests existentes de
  `AltaServicioTest`/`EditarServicioTest`/`CatalogoServicios*Test` (que
  posteaban/afirmaban `duracion_minutos`); se actualizaron en esta misma
  rama, como ya estaba previsto en la decisión de la tarea 1 ("exponer el
  rango real... es tarea de la siguiente rama, para no mezclar el cambio de
  esquema con el de UI en la misma rama").
- Vistas nuevas `Admin/Profesionales/{Index,Crear,Editar}.vue`; `Servicios/
  {Crear,Editar}.vue` y el componente `ServicioForm.vue` actualizados con los
  campos nuevos. Link "Profesionales" agregado a la navegación de la
  administradora en `AuthenticatedLayout.vue`.
- `docs/diseno-api.md` (nueva sección 7.9) y `docs/diseno-interfaz.md`
  (mapa de navegación y nueva sección 3.6) actualizados.

### Decisión: sin tabla pivote por categoría en la asignación de servicios

El formulario de alta/edición de una profesional lista **todos** los
servicios activos agrupados por categoría (uñas / pestañas y cejas) para que
la administradora marque cuáles ofrece; no hay validación de servidor que
cruce la categoría del servicio elegido contra las especialidades de la
profesional. Es una simplificación deliberada por tiempo: el riesgo de una
asignación "incoherente" (una profesional sin esa especialidad con un
servicio de esa categoría marcado) es bajo porque lo decide la misma
administradora que también gestiona las especialidades, y corregirlo
agregaría una regla de validación cruzada que no estaba en el documento
original.

### Verificación

Tests nuevos en `tests/Feature/Admin/ProfesionalesTest.php` (alta, validación
de especialidades/email, edición, baja lógica, listado, autorización por
rol). Suite completa en verde (136 passed, 653 assertions, +10 respecto de
la tarea anterior). `npm run build` sin errores y `vendor/bin/pint --dirty`
sin hallazgos.

## Ampliación multi-profesional — reserva: elegir profesional, adicionales, a domicilio, servicio ajeno (rama `feature/profesionales-reserva`)

**Fecha:** 06/11/2026

### Contenido de la tarea

- `HorarioDisponibleController@index` ahora acepta `profesional_id` opcional;
  sin él, es "cualquiera disponible" (RF-R02): se calcula la **unión** de los
  horarios libres de todas las profesionales que ofrecen el servicio. También
  expone `adicionalesDisponibles` (servicios `es_adicional = true` de la
  misma categoría) para que la clienta los marque antes de reservar.
- `TurnoController@store` recibe `profesional_id` (opcional), `adicionales[]`,
  `a_domicilio`/`direccion` y `servicio_ajeno`/`recargo_servicio_ajeno`;
  calcula `precio_total` y `duracion_total` (principal + adicionales +
  recargo) y crea una fila en `turno_servicio` por cada adicional. Con
  "cualquiera disponible", prueba cada profesional candidata en orden y
  asigna la primera libre en ese horario exacto, dentro de la misma
  transacción con lock (RF-T01 a RF-T03).
- `Turno::horariosLibres()`/`bloquearAgenda()` y `reprogramarA()` ahora usan
  siempre la profesional y la duración real (`duracion_total`) del turno al
  reprogramar, en vez de ignorarlas como hacían con el parámetro opcional de
  la tarea 1.
- `Reserva/Horarios.vue`: selector de profesional ("cualquiera disponible" +
  cada una elegible), checkboxes de adicionales, a domicilio y servicio
  ajeno, con un resumen de precio/duración estimados calculado en el cliente
  (no valida disponibilidad por sí solo — eso lo hace el servidor).

### Bug encontrado: `Rule::exists()->where('columna', false)` no filtra nada

`Rule::exists('servicios', 'id')->where('es_adicional', false)` dejaba pasar
**cualquier** `servicio_id`, incluidos los que no existían. Causa: la regla
`exists` de Laravel se serializa como string (`exists:tabla,columna,col,"valor"`),
y `(string) false` es `""`, no `"0"` — la comparación generada terminaba
siendo `WHERE es_adicional = ''`, que nunca matchea una columna boolean
(guardada como `0`/`1`). Se corrigió pasando `0` en vez de `false`. Con
`true` no pasa (`(string) true` es `"1"`), por eso no se había notado antes
en el resto del código. Lección para el resto de la ampliación: nunca pasar
un booleano literal a `Rule::exists()->where()`; usar `0`/`1`.

### Bug encontrado: `TurnoServicio` apuntaba a una tabla que no existe

El modelo `TurnoServicio` (de la tarea 1) no declaraba `$table`, así que
Eloquent asumía la pluralización automática (`turno_servicios`), pero la
migración creó la tabla en singular (`turno_servicio`, mismo criterio que
`profesional_servicio`/`profesional_especialidad`). Cualquier reserva con
adicionales fallaba silenciosamente (la transacción completa se revertía,
incluido el `Turno::create()` ya hecho) con "no such table: turno_servicios".
Se corrigió agregando `protected $table = 'turno_servicio';` al modelo.

### Decisión: la grilla de horarios no se recalcula al tocar los adicionales

`Turno::horariosLibres()` para mostrar la grilla sigue usando solo la
duración del servicio principal (no la de los adicionales, que la clienta
puede tocar después de ver la grilla); la duración real (principal +
adicionales) solo se valida en el servidor al confirmar la reserva, dentro
de la transacción. Es una limitación de UX conocida y deliberada por tiempo:
un horario que se muestra como libre podría, en un caso límite, no serlo ya
una vez sumados los adicionales (la reserva se rechaza igual, con el mensaje
de "horario ya no disponible", nunca se crea un turno inconsistente — solo
hay que volver a intentar con otro horario). Una versión futura podría
recalcular la grilla por AJAX cada vez que cambian los adicionales elegidos.

### Verificación

Tests nuevos/actualizados en `tests/Feature/Turnos/ReservarTurnoTest.php`
(dos profesionales distintas a la misma hora, "cualquiera disponible",
precio/duración con adicionales, rechazo por profesional que no ofrece el
servicio) y en los tests de reprogramar/cancelar/horarios que dependían del
supuesto de una sola profesional implícita (`ReprogramarTurnoTest`,
`FormularioReprogramarTurnoTest`, `CancelarTurnoTest`,
`Admin/GestionTurnosTest`, `Reserva/HorariosDisponiblesTest`), adaptados para
crear una profesional real con `profesional_servicio` en vez de una
administradora suelta. Suite completa en verde (140 passed, 673 assertions).
`npm run build` sin errores y `vendor/bin/pint --dirty` sin hallazgos (con un
auto-fix de orden de imports en `HorarioDisponibleController`).

## Ampliación multi-profesional — combos (rama `feature/profesionales-combos`)

**Fecha:** 07/11/2026

### Contenido de la tarea

- `ComboController`: alta (precio = suma de servicios × 0,8, duración fija
  120 min, RF-C02), edición (reemplaza los servicios por completo, recalcula
  el precio) y baja lógica (RF-C01, RF-C05). Accesible a administradora **y**
  profesional — middleware nuevo `EnsureUserManagesCombos`
  (`gestiona_combos`), porque RF-C01 es el único caso del proyecto donde dos
  roles de gestión comparten las mismas rutas.
- `Turno::horariosLibresParaCombo()`: usa la duración fija del combo (no
  suma la de cada servicio) y, si el combo mezcla categorías, solo ofrece
  los días con `disponibilidades.permite_combo_mixto = true` (RF-C06); si es
  de una sola categoría, alcanza con el día normal de esa categoría. Se
  extrajo el cálculo de slots (franjas − turnos vigentes) de
  `Turno::horariosLibres()` a un método privado compartido
  (`calcularHorariosLibres()`) para no duplicar esa lógica entre servicios y
  combos.
- `TurnoController@store` acepta `combo_id` como alternativa a
  `servicio_id` (uno de los dos, no ambos); las profesionales candidatas son
  las que ofrecen **todos** los servicios del combo (RF-C04). No admite
  adicionales, a domicilio ni servicio ajeno — no están previstos para
  combos en el documento de requerimientos.
- `Turno::reprogramarA()` distingue si el turno es de combo (usa
  `horariosLibresParaCombo()`) o de servicio suelto (usa `horariosLibres()`
  con la duración total ya guardada).
- Rutas nuevas: `/combos/*` (ABM) y `GET /reservar/combo/{combo}/horarios`
  (reserva); vistas `Combos/{Index,Crear,Editar}.vue` y
  `Reserva/HorariosCombo.vue`; el catálogo de la clienta
  (`Servicios/Catalogo.vue`) ahora también lista los combos activos.

### Decisión: `turnos.servicio_id` en una reserva de combo guarda un servicio "de referencia"

El documento original no define qué va en `turnos.servicio_id` cuando se
reserva un combo (la columna es `NOT NULL` desde antes de esta ampliación).
Hacerla nullable requeriría el mismo tipo de reconstrucción de tabla en
SQLite que ya hizo falta para el enum `rol` de la tarea 2 (sin
`doctrine/dbal`), por una columna que en la práctica casi no se usaría como
nula. Se optó por guardar ahí el primer servicio del combo, como referencia
histórica/de compatibilidad — el precio, la duración y el combo real están
en `precio_total`, `duracion_total` y `combo_id`, que son las columnas que
hay que leer para cualquier cosa relacionada con un turno de combo.

### Verificación

Tests nuevos en `tests/Feature/Combos/` (`GestionCombosTest`:
alta/edición/baja lógica, autorización administradora+profesional vs.
clienta; `ReservarComboTest`: solo profesionales que ofrecen todos los
servicios, precio/duración fija, combo mixto solo en días que lo admiten,
combo dado de baja no admite reservas). Suite completa en verde (151
passed, 733 assertions). `npm run build` sin errores y `vendor/bin/pint
--dirty` sin hallazgos (con un auto-fix de orden de imports en
`ComboController`).

## Ampliación multi-profesional — corrección del horario real y regla "solo combos" (rama `feature/disponibilidad-horarios-reales`)

### Contexto

La usuaria compartió un segundo documento de requerimientos, más preciso que
el original, con el horario real de las tres profesionales. El
`DisponibilidadSeeder` sembrado en la tarea de seeders (ver sección anterior)
no coincidía: tenía un único bloque 09:00-18:00 por día como placeholder para
Cynthia y Lelia, y a Doris con categoría `unas` el lunes. El horario real es
**dos turnos por día** (8 a 12 y 14 a 20), con excepciones puntuales, y
aparece una regla nueva, no contemplada antes: lunes y miércoles son días
"solo combos", sin servicios sueltos.

### Decisión y contenido de la tarea

- **Columna nueva `disponibilidades.solo_combos`** (boolean, default
  `false`): marca las franjas donde no se ofrecen servicios sueltos, solo
  combos. `Turno::horariosLibres()` (el cálculo de horarios para servicios
  sueltos) ahora filtra `->where('solo_combos', false)`; deliberadamente no
  se agrega este filtro a `horariosLibresParaCombo()` (rama de combos,
  PR #159, todavía sin mergear) — ahí es donde sí deben ofrecerse horarios
  esos días.
- **Columna nueva `turno_servicio.profesional_id`** (FK a `usuarios`,
  nullable): un combo mixto (lunes) lo atienden dos profesionales a la vez
  sobre un único turno, una por categoría — no entra en la única FK
  `turnos.profesional_id`. Cada fila de `turno_servicio` pasa a guardar
  también qué profesional hizo ese servicio puntual; para un adicional de un
  servicio suelto o un combo de una sola categoría, todas las filas de un
  mismo turno llevan la misma profesional que `turnos.profesional_id`. Queda
  nullable porque las filas de adicionales ya sembradas antes de esta columna
  no la tienen, y porque la lógica que la completa para combos mixtos todavía
  no existe (queda para la rama de combos).
- **`DisponibilidadSeeder` reescrito por completo** con la matriz real: lunes
  a sábado, dos turnos por día, con las excepciones (lunes: Cynthia solo
  tarde, Lelia solo mañana, ambas marcando `permite_combo_mixto`; miércoles:
  Doris solo tarde) y la categoría correcta de Doris el lunes
  (`pestanas_cejas`, exclusiva de combos mixtos — no hay pestañas sueltas ni
  combo de pestañas solo ese día). Ya no hace falta el placeholder de
  Cynthia/Lelia que había quedado pendiente de confirmar: el documento nuevo
  define su horario real. El seeder limpia primero cualquier fila vieja de
  las tres profesionales (`updateOrCreate` matchea por `hora_inicio`, que
  cambió de franja única a dos franjas).

### Verificación

Datos sembrados verificados por consulta directa (agrupados por profesional/
día/turno): coinciden con la matriz del documento. Test nuevo en
`tests/Feature/Reserva/HorariosDisponiblesTest.php`
(`test_un_dia_solo_combos_no_ofrece_horarios_para_servicios_sueltos`) cubre el
rechazo de sueltos en un día `solo_combos`; los tests ya existentes del mismo
archivo (con `solo_combos` en `false` por defecto) siguen cubriendo la
aceptación normal. Suite completa en verde (140 passed, 673 assertions).

## Ampliación multi-profesional — combos mixtos (rama `feature/profesionales-combos`, PR #159)

### Contexto

El segundo documento de requerimientos de la usuaria corrige cómo funciona
un combo mixto (uñas + pestañas y cejas a la vez, el lunes): lo atienden
**dos profesionales a la vez**, una por categoría, no una sola profesional
que domine las dos. La implementación original de la tarea de combos (antes
de este documento) no contemplaba esto — su filtro de "profesionales que
ofrecen todos los servicios del combo" dejaba pasar, por accidente, a una
profesional que conociera ambas categorías (caso real: Doris), cuando la
regla real exige dos agendas distintas bloqueadas a la vez.

### Decisiones y contenido de la tarea

- **`Turno::horariosLibresParaCombo()`** (combo de una sola categoría) ahora
  excluye `permite_combo_mixto = true`: esas franjas (p. ej. el lunes de
  Cynthia/Lelia) solo se ofrecen para un combo mixto, nunca para uno de una
  sola categoría — si no, el lunes se mezclaría con la lógica de combos de
  una sola categoría.
- **`Turno::horariosLibresParaComboMixto(Combo, Carbon, Usuario $profesionalA, Usuario $profesionalB)`**
  (nuevo): intersección de los horarios libres de cada profesional, cada una
  calculada con sus propias franjas `permite_combo_mixto = true` del día.
- **`Turno::turnosVigentesDe()`** (nuevo, privado, usado por los tres
  cálculos de horarios): los turnos vigentes que ocupan la agenda de una
  profesional ya no son solo los que tienen su `profesional_id` en
  `turnos` — también los de un combo mixto donde atiende la otra categoría,
  registrados en `turno_servicio.profesional_id` (ver tarea anterior). Sin
  este cambio, una profesional podía quedar "doble reservada" en un combo
  mixto sin que el sistema lo detectara, porque `turnos.profesional_id` solo
  guarda una de las dos.
- **`TurnoController::reservarComboMixto()`** (nuevo, extraído de
  `reservarCombo()`): busca, entre las candidatas de cada categoría, un par
  con el horario pedido libre en las dos a la vez; bloquea las agendas de
  **todas** las candidatas de ambas categorías (no solo las del par elegido)
  en el mismo orden (por `id`) dentro de la transacción, para no generar un
  deadlock cruzado con otra reserva concurrente que evalúe los mismos pares
  en otro orden. No admite elegir profesional — la clienta no ve selector
  (RF-C06). `turnos.profesional_id` guarda la de menor `id` del par, como
  referencia; crea una fila de `turno_servicio` por cada servicio del combo,
  con la `profesional_id` real que lo atiende.
- **`Combo::esMixto()`** y **`Combo::candidatasPorCategoria()`** (nuevos):
  centralizan en el modelo la lógica de "profesionales que ofrecen todos los
  servicios de una categoría del combo", antes duplicada entre
  `TurnoController` y `HorarioDisponibleController`.
- **`HorarioDisponibleController::combo()`**: si el combo es mixto, no
  calcula ni expone `profesionales` (queda `[]`) — expone `mixto: true` en
  su lugar, y `horarios` es la unión de los horarios libres de todos los
  pares posibles. `Reserva/HorariosCombo.vue` oculta el selector de
  profesional cuando `mixto` es `true`.
- **Bug encontrado y corregido de paso**: las pantallas de "elegir nuevo
  horario al reprogramar" (`TurnoController::formularioReprogramar` y
  `AdminTurnoController::formularioReprogramar`) seguían calculando los
  horarios con la lógica de servicio suelto para **cualquier** turno,
  incluido uno de combo — nunca usaban `horariosLibresParaCombo()`. Se
  extrajo la lógica de `Turno::reprogramarA()` (que sí distinguía
  correctamente) a un método público nuevo, `Turno::horariosLibresParaReprogramar()`,
  que ambos controladores y el propio `reprogramarA()` usan ahora por igual;
  también contempla el caso de combo mixto (bloquea y consulta la
  disponibilidad de la otra profesional, vía `Turno::otraProfesionalDeComboMixto()`).

### Verificación

Test nuevo `tests/Feature/Combos/ReservarComboMixtoTest.php`: reserva de un
combo mixto con el par libre (incluida la fila de `turno_servicio` por
profesional), rechazo de un segundo combo mixto superpuesto sin par libre,
aceptación de un combo mixto en paralelo con otra pareja distinta, rechazo
en un día sin franja `permite_combo_mixto`, tres combos de una sola
categoría simultáneos con profesionales distintas, y rechazo de dos combos
superpuestos con la misma profesional. Se reemplazó el test viejo de
`ReservarComboTest` que modelaba un combo mixto con una sola profesional
(escenario que ya no es válido). Test nuevo en `ReprogramarTurnoTest` para
el bug de reprogramar un turno de combo. Suite completa en verde.

## Ampliación multi-profesional — chat interno (rama `feature/chat-interno`)

### Contexto

El segundo documento de requerimientos de la usuaria pide un chat interno
entre la administradora y las profesionales, para acordar combos y precios
antes de cargarlos en el sistema — un único grupo (no conversaciones
privadas entre dos personas), sin acceso para las clientas, con una
"notificación por mensaje nuevo" que se interpreta como un indicador de no
leídos en la navegación, no como email/SMS/WhatsApp (el proyecto ya excluye
esos canales salvo la excepción puntual de RF-18 — ver
`docs/fundamentacion.md`).

Esta tarea es independiente de las dos anteriores de la ampliación
(horario real y combos mixtos, ramas `feature/disponibilidad-horarios-reales`
y `feature/profesionales-combos`): no necesitó ninguno de esos cambios, así
que partió directamente de `sprint-ampliacion` sin esperar a que esos dos PR
se mergearan — de hecho, se mergeó esta rama después de las otras dos, y
esta misma sección se reordenó al resolver el conflicto de merge contra
`sprint-ampliacion`.

### Decisiones y contenido de la tarea

- **Tabla nueva `mensajes`**: `usuario_id` (FK a `usuarios`, quien escribe,
  `restrictOnDelete` para no perder historial si se da de baja a esa
  profesional), `texto`, timestamps.
- **Columna nueva `usuarios.chat_visto_en`** (timestamp, nullable): cuándo
  vio esta usuaria el chat por última vez, para el indicador de no leídos.
- **Middleware nuevo `EnsureUserEsPersonal`** (alias `personal`): acepta
  `administradora` o `profesional`, rechaza con `403` a cualquier otro rol
  (en los hechos, solo puede ser una clienta). No se reutilizó el
  `EnsureUserManagesCombos`/`gestiona_combos` de la rama de combos (mismo
  criterio de acceso, administradora + profesional) porque, al momento de
  escribir esta tarea, esa rama todavía no estaba mergeada a
  `sprint-ampliacion`. Queda como una pequeña duplicación a consolidar en
  una tarea de limpieza posterior (unificar en un solo middleware/alias más
  genérico, como ya anticipaba el plan de esta ampliación) — ambos alias
  conviven hoy en `bootstrap/app.php` sin conflicto.
- **`MensajeController`**: `index()` devuelve el historial completo (del
  más antiguo al más reciente, con autor/fecha/hora de cada mensaje) y
  marca `chat_visto_en = now()`; `store()` crea el mensaje y también marca
  `chat_visto_en` de quien lo envía. No valida ni modifica combos o
  precios — son datos de referencia que la administradora carga a mano
  después de acordarlos por este chat.
- **Indicador de no leídos**: se expone como prop compartida de Inertia
  (`chat.noLeidos`) en **todas** las páginas, no solo `/chat`, vía
  `HandleInertiaRequests::share()` — cuenta los mensajes de **otras**
  personas posteriores a `chat_visto_en` (o todos, si nunca visitó el chat);
  siempre `0` para una clienta. `AuthenticatedLayout.vue` lo muestra como
  badge junto al link "Chat". De paso, se agregó la primera entrada de
  navegación para el rol `profesional` en ese layout (hasta ahora no tenía
  ninguna, porque el panel propio de la profesional — tarea 6 del plan
  original — todavía no se implementó): por ahora solo el link al chat: la
  tarea 6 la va a completar con el resto de su panel.

### Verificación

Tests nuevos en `tests/Feature/Chat/ChatTest.php`: historial visible para
administradora y profesional, envío de mensaje por cada una, rechazo de un
mensaje vacío, `403` a una clienta (ver y escribir), redirección a login sin
sesión, y el indicador de no leídos (cuenta los mensajes de otras personas,
no los propios, y se reinicia al visitar `/chat`). Suite completa en verde
(150 passed, 757 assertions).

## Ampliación multi-profesional — panel propio de la profesional (rama `feature/profesionales-panel-propio`)

### Contexto

Última pieza funcional pendiente del plan original de la ampliación (tarea
6): cada profesional necesita ver y gestionar su propia agenda, sin ver ni
tocar los turnos de las demás. Hasta ahora el rol `profesional` solo tenía
acceso al chat y a la gestión de combos — ninguna pantalla propia de
turnos.

### Decisiones y contenido de la tarea

- **Middleware nuevo `EnsureUserIsProfesional`** (alias `profesional`),
  mismo patrón que `EnsureUserIsAdministradora`: rechaza con `403` a
  cualquier rol que no sea `profesional` (una clienta o, a diferencia del
  resto del panel de gestión, también la administradora — ella no atiende
  turnos, así que no tiene sentido que vea "su" agenda).
- **`Turno::deProfesional()`** (scope nuevo): los turnos que atiende una
  profesional — los que tienen su `profesional_id`, o los de un combo mixto
  donde atiende la otra categoría (`turno_servicio.profesional_id`, ver la
  tarea de combos mixtos). Sin el segundo caso, a una de las dos
  profesionales de un combo mixto le faltaría ese turno en su propia
  agenda — es el mismo ajuste que ya se le hizo a `turnosVigentesDe()`,
  generalizado para listar (no solo para calcular disponibilidad).
- **`Turno::perteneceA(Usuario $profesional)`** (helper nuevo): si esa
  profesional atiende el turno (mismo criterio que `deProfesional()`, pero
  para un turno puntual) — es la base del chequeo de autorización de
  `ProfesionalTurnoController`, igual que `abort_unless($turno->clienta_id
  === ..., 403)` ya hace para la clienta en `TurnoController`.
- **`ProfesionalAgendaController`**: agenda semanal (mismo contrato que
  `AgendaController` de la administradora), pero acotada a `deProfesional()`
  y con más detalle por turno (nombre del combo si corresponde, adicionales,
  a domicilio/dirección, precio total) — el permiso RF-P01/RF-P03 pide
  explícitamente ver ese detalle, no solo el nombre del servicio. Las filas
  de `turno_servicio` de un combo (asignación de profesional por servicio,
  no adicionales reales) se excluyen de la lista de "adicionales" que se
  muestra — mostrarlas ahí confundiría una cosa con la otra.
- **`ProfesionalTurnoController`**: confirmar/atender/cancelar/reprogramar,
  mismo criterio que `AdminTurnoController` (sin la anticipación mínima de
  2 horas que sí aplica a la clienta), con el chequeo `perteneceA()` antes
  de cualquier acción.
- Rutas nuevas bajo `/mi-agenda` y `/profesional/turnos/*`, con el
  middleware `profesional` (no reutiliza el prefijo `/admin/*`, que es
  exclusivo de la administradora). Vistas `Profesional/Agenda/Index.vue` y
  `Profesional/Turnos/Reprogramar.vue`, calcadas de las de `Admin/` con los
  campos adicionales. `AuthenticatedLayout.vue` agrega "Mi agenda" y
  "Combos" a la navegación de la profesional (el chat ya estaba).

### Verificación

Tests nuevos en `tests/Feature/Profesional/` (`AgendaTest`: agenda propia,
exclusión de turnos de otra profesional, inclusión de un turno de combo
mixto donde atiende la otra categoría, detalle con adicionales/domicilio/
precio, `403` a clienta y a administradora; `GestionTurnosTest`: confirmar/
atender/cancelar/reprogramar turnos propios, `403` sobre turnos de otra
profesional, y que la otra profesional de un combo mixto también puede
gestionarlo). Suite completa en verde (191 passed, 954 assertions).
`npm run build` sin errores y `vendor/bin/pint --dirty` sin hallazgos.

## Ampliación multi-profesional — agenda y resumen filtrados por profesional (rama `feature/profesionales-agenda-resumen-admin`)

### Contexto

Última tarea funcional del plan original (tarea 7): la administradora
gestiona varias profesionales, pero la Agenda y el Resumen seguían
mostrando todo mezclado, sin poder filtrar ni desglosar por profesional
(RF-A01 a RF-A03).

Esta tarea depende de la lógica que agregó la tarea 6
(`Turno::deProfesional()`, PR #162): para que el filtro/desglose cuente
correctamente los turnos de un combo mixto en las dos profesionales del
par, no solo en la que quedó como `turnos.profesional_id`. Por eso se
mergeó el PR #162 antes de empezar esta rama (a pedido de la usuaria), en
vez de duplicar esa lógica en dos ramas independientes.

### Decisiones y contenido de la tarea

- **`AgendaController::index()`**: nuevo filtro opcional `profesional_id`
  (RF-A01, RF-A03) vía `Turno::deProfesional()`; sin filtro, muestra las de
  todas (comportamiento sin cambios). Expone `profesionales` (activas, para
  el selector) y el nombre de la profesional en cada turno — antes no se
  mostraba, tenía sentido cuando solo existía una.
- **`ResumenController::index()`**: nuevo `resumenPorProfesional` (RF-A02),
  una entrada por profesional activa con su cantidad de turnos e ingreso
  estimado en el rango, con el mismo criterio de `deProfesional()` (un
  combo mixto cuenta para las dos).
- **Bug encontrado y corregido de paso**: `ingresoEstimado` sumaba
  `precio_servicio`, que desde la ampliación ya no es el precio real de un
  turno — con adicionales, a domicilio o un combo, el monto correcto está
  en `precio_total` (una diferencia que no existía antes de la ampliación,
  cuando ambas columnas coincidían siempre). Se corrigió para sumar
  `precio_total`, y se ajustó el helper de `ResumenTest` que antes solo
  fijaba `precio_servicio` en el turno de prueba.
- Vistas `Admin/Agenda/Index.vue` (selector de profesional, nombre de la
  profesional en cada fila) y `Admin/Resumen/Index.vue` (sección "Por
  profesional") actualizadas.

### Verificación

Tests nuevos en `Admin/AgendaTest` (filtro por profesional, filtro por la
otra profesional de un combo mixto) y `Admin/ResumenTest` (desglose por
profesional, combo mixto contado para las dos). Suite completa en verde
(195 passed, 1008 assertions). `npm run build` sin errores y
`vendor/bin/pint --dirty` sin hallazgos.

## Temas por estación (sub-rama `sprint6-estilos`, PR #184 a #191)

**Fecha:** 08/11/2026 al 11/11/2026
**Issues:** #175 a #183

### Contexto

La interfaz usaba colores fijos de Tailwind (`bg-gray-100`, `text-red-600`,
etc.) repartidos por cada pantalla. Se pidió que la aplicación cambie de
aspecto según la estación del año, de forma automática, sin perder
legibilidad. Para ordenar el trabajo se abrió la sub-rama `sprint6-estilos`
con nueve features, cada una en su rama y su PR.

### Decisiones

- **Colores definidos una sola vez, como tokens semánticos** (#175, PR
  #184). En `resources/css/app.css`, `@theme static` define la paleta de
  primavera (`--color-fondo`, `--color-superficie`, `--color-texto`,
  `--color-texto-suave`, `--color-primario`, `--color-acento`,
  `--color-peligro`, `--color-exito-*`, `--color-borde`) y cada estación la
  redefine con `:root[data-estacion='verano' | 'otono' | 'invierno']`. Las
  páginas usan `bg-fondo`, `text-texto-suave`, `border-borde`, etc.: nombres
  por función, no por color, así un mismo componente sirve para las cuatro
  paletas. Otoño e invierno son temas oscuros y declaran `color-scheme: dark`
  para que los controles nativos del navegador acompañen.
- **Estación según la fecha del dispositivo, hemisferio sur** (#176, PR
  #185). Primavera 21/09–20/12, verano 21/12–20/03, otoño 21/03–20/06,
  invierno 21/06–20/09. No hay selector manual ni se guarda nada (ni
  `localStorage` ni cookies).
- **Sin parpadeo al cargar.** La detección es un script inline en el
  `<head>` (`resources/views/partials/estacion.blade.php`), incluido en
  `app.blade.php` antes de los estilos: fija `data-estacion` en `<html>`
  antes de que se dibuje la página. Si la fecha cambia con la página
  abierta, el script lo revisa cada minuto y al volver a la pestaña, y los
  colores pasan a la nueva paleta con una transición de 600 ms (clase
  `.cambiando-estacion`, solo durante el cambio y sin transición si se
  prefiere movimiento reducido).
- **`?estacion=` solo en local.** Para probar y mostrar las cuatro
  estaciones se puede forzar una con `?estacion=invierno`, únicamente con
  `APP_ENV=local`. Lo decide el servidor al renderizar la plantilla
  (`app()->isLocal()`), así en producción el parámetro se ignora.
- **Contraste AA verificado de forma automática** (#177, PR #186).
  `tests/Unit/ContrasteTemasTest.php` lee las cuatro paletas de `app.css` y
  calcula el contraste WCAG 2.1 de cada par que la interfaz usa junto: 4,5:1
  para texto (criterio 1.4.3) y 3:1 para el borde de los controles (1.4.11).
  Si un color deja de cumplir, se ajusta la paleta, no el umbral.
- **Migración pantalla por pantalla** (#178 a #181, PR #187 a #190): menú,
  bienvenida y acceso; pantallas de la clienta; de la administradora; de la
  profesional y el chat.
- **Test anti colores fijos** (#181, PR #190).
  `tests/Unit/SinColoresFijosTest.php` recorre `resources/js` y
  `app.blade.php` y falla si aparece una utilidad de color de la paleta de
  Tailwind, indicando archivo, línea y clase. Evita que una pantalla nueva
  quede con colores que no cambian con la estación o sin contraste en los
  temas oscuros.
- **Decoración liviana en la página de inicio** (#182, PR #191). Pétalos,
  sol, hojas o copos con los colores del tema y baja opacidad, decorativos
  (`aria-hidden`, sin clics). Una primera versión colgaba el navegador al
  sacar capturas: Edge headless con `--virtual-time-budget` espera a que la
  página quede quieta y las animaciones infinitas no terminan nunca. Se
  corrigió así: se anima solo `transform`, `will-change` solo en las piezas
  que caen, la mitad de piezas en pantallas de menos de 640 px, pausa con la
  pestaña oculta (`visibilitychange`) y sin animación con
  `prefers-reduced-motion`. `tests/Unit/AnimacionesLivianasTest.php` exige
  que los `@keyframes` animen solo `transform` y `opacity`. Las capturas se
  sacan con `--force-prefers-reduced-motion`, sin esperar a las animaciones.

### Alternativas descartadas

- **Selector manual de tema guardado en `localStorage` o cookie.** El
  pedido fue que el tema cambie solo con la fecha. Además, guardar la
  elección exigiría leerla antes de dibujar la página y resolver qué pasa
  cuando cambia la estación con una elección vieja guardada.
- **Detectar la estación en el servidor.** Usaría la fecha y la zona
  horaria del servidor, no la de quien usa la aplicación, y cambiaría la
  respuesta según el día, lo que complica las pruebas. La fecha del
  dispositivo no necesita configuración.
- **Detectar la estación después de montar Vue.** La página se dibujaría
  primero con la paleta por defecto y después cambiaría de colores: el
  parpadeo que se quería evitar.
- **Variante `dark:` de Tailwind en cada clase.** Solo distingue claro y
  oscuro; con cuatro paletas habría que repetir cada color en cada
  componente. Con tokens, una pantalla escribe `bg-superficie` una vez y
  sirve para las cuatro estaciones.
- **Revisar el contraste a mano.** Cualquier ajuste de color futuro podría
  romperlo sin que nadie lo note; el test lo controla en cada corrida de CI.

### Verificación

Suite completa en verde al cierre de la sub-rama (280 passed, 1379
assertions), con los casos de contraste de las cuatro paletas, el test anti
colores fijos y el de animaciones livianas. Cada PR incluyó capturas con
Edge headless de las pantallas tocadas en las cuatro estaciones.

## Fecha y hora simuladas para la presentación (sub-rama `sprint6-fecha-simulada`)

**Fecha:** 11/11/2026
**Issues:** #217 a #221

### Contexto

Las reglas que dependen del calendario (días solo combos, solo combos mixtos
los lunes, horarios ya pasados, turnos en días anteriores, estación del tema)
no se pueden mostrar en una presentación sin esperar al día que corresponde.
Se pidió un modo de fecha y hora simuladas, solo para la presentación. La
guía de uso está en [`fecha-simulada.md`](./fecha-simulada.md).

### Decisiones

- **Apagado por defecto y atado a una variable de entorno** (`SIMULAR_FECHA`,
  `config('app.simular_fecha')`). Con el modo apagado, las rutas responden 404
  y el middleware no aplica nada aunque la sesión tenga un offset guardado.
  Así, encenderlo y apagarlo depende de quien administra el servidor, no de
  una sesión. **No debe activarse en producción.**
- **Offset en la sesión, no una fecha fija.** Se guarda la diferencia en
  segundos entre la fecha elegida y la real; en cada petición se aplica
  `Carbon::setTestNow(real + offset)`. La hora sigue corriendo desde el
  momento elegido, como en un día real.
- **Middleware global antes de Inertia** (`AplicarFechaSimulada`). Toda la
  lógica que usa `now()`/`today()` —disponibilidad, validación de fechas
  pasadas, timestamps de turnos y mensajes— queda simulada sin tocarla. Va
  antes de `HandleInertiaRequests` para que las props compartidas se calculen
  con el reloj simulado, y al final restaura el reloj y la zona horaria.
- **Zona horaria del negocio durante la simulación.** `config/app.php` usa
  `UTC`, pero las franjas de atención están en hora argentina. Sin cambiar la
  zona, "lunes 12:30" se leía como las 15:30 y se perdían como "pasados" los
  horarios de 14 a 15:30. Con el modo activo, la petición corre en
  `America/Argentina/Buenos_Aires`. El test
  `test_los_horarios_pasados_se_calculan_con_la_hora_simulada` falla si se
  quita ese cambio.
- **El frontend usa la fecha del servidor.** La prop compartida `fecha`
  (`ahora`, `hoy`, `simulacion`) y el composable `useFechaEfectiva`
  reemplazan a `new Date()` en las seis pantallas que calculaban "hoy".
  `SinFechaDelDispositivoTest` impide volver a tomar la fecha del dispositivo.
- **Estación del tema.** El script del `<head>` recibe la fecha simulada del
  servidor; la barra recarga la página al simular o volver, porque ese script
  solo corre al cargar.
- **Barra montada junto a la app de Inertia**, no dentro de un layout, para que
  aparezca en todas las páginas, también en la bienvenida y el acceso.

### Alternativas descartadas

- **Guardar una fecha fija en la sesión.** La hora quedaría congelada y no se
  podría mostrar cómo un horario pasa a ser "pasado".
- **Simular solo en el frontend.** Las reglas se validan en el servidor; la
  pantalla mostraría horarios que el servidor después rechazaría.
- **Cambiar la fecha del sistema operativo o del contenedor.** Afecta a todo
  el servidor y a todas las sesiones, y requiere permisos que no hay en el
  servidor del docente.
- **Activarlo por usuario o por rol.** La presentación recorre varios roles y
  pantallas sin sesión; un interruptor por entorno es más simple y más fácil
  de garantizar apagado en producción.

### Verificación

`FechaSimuladaTest` (10 tests), `FechaSimuladaEscenariosTest` (6 tests, con el
horario real de los seeders) y `SinFechaDelDispositivoTest`. Se probó además
contra el servidor local con `SIMULAR_FECHA=true`: simular el lunes 16/11 a las
10:00 y volver a hoy real, y la barra en la bienvenida y en el acceso con el
tema de otoño.

## Zona horaria de la aplicación: hora argentina en vez de UTC

**Fecha:** 11/11/2026
**Rama:** `fix/zona-horaria-argentina`

### Contexto

`config/app.php` tenía `'timezone' => 'UTC'`, el valor por defecto de Laravel.
Las franjas de atención (`disponibilidades.hora_inicio`/`hora_fin`) y las fechas
de los turnos están en hora argentina, pero `now()` y `today()` devolvían la
hora UTC, 3 horas adelantada. Se detectó al implementar la fecha simulada (ver
la sección anterior), que tuvo que fijar la zona del negocio en cada petición
para que los escenarios de la presentación dieran bien.

### Problema concreto

- **Horarios pasados:** a las 10:00 en Argentina el sistema leía las 13:00 y
  ocultaba como "pasados" los inicios de 10:00 a 13:00 del día.
- **"Hoy":** desde las 21:00 en Argentina, en UTC ya es el día siguiente. La
  validación `after_or_equal:today` rechazaba consultar o reservar para el día
  en curso, y la agenda y el resumen arrancaban en el día equivocado.
- **Fechas guardadas:** `created_at` de turnos y mensajes quedaba en UTC, y la
  interfaz las mostraba sin convertir: el chat mostraba la hora de cada
  mensaje 3 horas adelantada.

### Decisión

`'timezone' => env('APP_TIMEZONE', 'America/Argentina/Buenos_Aires')`, con
`APP_TIMEZONE` en `.env.example`. Todo el código ya usaba `now()`/`today()` y
fechas sin zona explícita, así que no hizo falta tocar la lógica: alcanza con
que la zona por defecto sea la del negocio.

- No se agregó conversión en la base de datos: MySQL guarda los `timestamp`
  tal como los manda Laravel, que ahora los formatea en hora argentina.
- El middleware de la fecha simulada sigue fijando la misma zona; ahora
  coincide con la de la aplicación, y queda como resguardo por si alguien
  configurara otra.

### Alternativas descartadas

- **Mantener UTC y convertir en cada cálculo.** Habría que acordarse de
  convertir en cada `now()`, `today()` y validación de fecha; un olvido vuelve
  a producir el error.
- **Guardar en UTC y mostrar en hora argentina.** Es lo habitual en sistemas
  con usuarios en varias zonas. TurnoFácil atiende un solo local, y sus franjas
  y fechas de turno ya son hora local sin zona, así que mezclar las dos
  convenciones agregaba riesgo sin beneficio.

### Impacto en datos existentes

Los `created_at`/`updated_at` guardados antes de este cambio están en UTC (3
horas adelantados). En desarrollo se resuelve con `php artisan migrate:fresh
--seed`. El despliegue en el servidor del docente todavía no se hizo con datos
reales, así que no hace falta migrar nada.

### Verificación

`tests/Feature/ZonaHorariaTest.php` fija instantes en UTC y verifica cómo se
leen en Argentina: la zona configurada, los horarios pasados del día (10:00 AR
= 13:00 UTC), "hoy" a las 22:30 (ya es el día siguiente en UTC) y la fecha
compartida con el frontend. Tres de los cuatro tests fallaban con `UTC`. Suite
completa en verde: 307 passed, 1620 assertions.

## Estilos v2: tokens estructurales y componentes base (Sprint 6, issues #233 a #235)

### Contexto

En la demo del 11/11 se observó que la estética debía ser más profesional, moderna y liviana. Se organizó en tres pasos, cada uno con su issue.

### Decisiones

- **Tokens estructurales (PR #236):** `--radius-control`, `--radius-tarjeta`, `--shadow-tarjeta` y `--shadow-tarjeta-hover` en `resources/css/app.css`, definidos en los namespaces de Tailwind v4 para que generen directamente `rounded-tarjeta` y `shadow-tarjeta`. No son de color ni varían por estación, así que no afectan a `ContrasteTemasTest` ni a `SinColoresFijosTest`.
- **Componentes base (PR #237):** `Boton.vue`, `Tarjeta.vue` e `Input.vue`, basados en esos tokens y en los tokens de color existentes.
- **Migración de pantallas (issue #235, PR #239 a #242):** por tandas, una rama y un PR por tanda, para que cada cambio se revise y se pruebe por separado.

### Revisión de código (PR #238)

La revisión de los componentes base dio 8 hallazgos, todos corregidos: en `Input`, `class` y `style` van al contenedor, el error se asocia al campo con `aria-invalid` y `aria-describedby`, y el valor numérico se emite como número; en `Boton`, el hover ya no se aplica a un botón deshabilitado y todas las variantes tienen foco visible; `Tarjeta` suma las props `como` y `sinPadding`; se eliminó `--transicion-control`, que no se usaba. Se verificó que los tokens `peligro` estén definidos en los 4 temas.

### Verificación

Suite completa en verde (307 passed) y `npm run build` sin errores.

## Devolución de la demo: mejoras de la interfaz y chat con profesionales (PR #261 a #281)

**Fecha:** 18/11 y 19/11/2026

### Contexto

Tras la demo, el docente pidió un frontend más moderno y una lista de mejoras. Se atendieron todas salvo Mercado Pago, cada una con su rama y su PR.

### Decisiones

- **Avisos sin ventanas del navegador (PR #262, #263):** se reemplazaron `confirm()` y `prompt()` por un modal propio (con token de tema para el velo) y los guardados y bajas redirigen al listado con un aviso.
- **Combos Activos y Bajas (PR #264):** las bajas se muestran desplegables y se pueden volver a habilitar.
- **Profesionales (PR #265, #266):** alta con celular en tres pasos y perfil con nombre, celular, correo y lo que realiza.
- **Disponibilidad (PR #267):** las franjas horarias se pueden editar.
- **Contacto y mapa (PR #268 a #270):** botón de WhatsApp, «Dónde estamos» y vista previa de la dirección a domicilio.
- **Chat individual (PR #275):** tabla `mensajes_directos`; la clienta elige a qué profesional escribirle, la profesional solo responde, y el chat interno con la administradora no cambia. Se actualiza por sondeo cada 5 s. Requiere `php artisan migrate` al desplegar.
- **Estética (PR #271 a #281):** componentes `EncabezadoPagina`, `FormularioReprogramar` y `MarcoAcceso`; los títulos pierden el sufijo «— TurnoFácil»; precios con formato argentino (PR #274); aviso cuando no hay turnos (PR #273).
- **Mercado Pago:** no implementado. Falta definir el alcance (pago obligatorio, seña o botón opcional) y credenciales de prueba; el aviso de pago exige un servidor accesible desde internet.

### Verificación

363 tests de PHP y 72 de Vitest en verde, build correcto y revisión en un navegador real.

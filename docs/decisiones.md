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
- No se agregó límite de intentos (`RateLimiter`/lockout): la propia
  historia de usuario lo aclara explícitamente ("Máximo de intentos no
  limitado en esta versión"), así que sumar throttling sería una regla no
  pedida.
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

**Pendiente, a confirmar con el docente**: la imagen `mysql:8.0` oficial pesa
**1.1 GB** por sí sola — sumada a la imagen `app` (233 MB) deja prácticamente
sin margen la cuota de 1.5 GB, sin contar el volumen de datos de MySQL. Se
decidió mantener MySQL en contenedor propio (es el motor de base de datos
fijado para el proyecto, no es intercambiable por uno más liviano sin
autorización) y preguntarle al docente si la cuota de 1.5 GB aplica por
imagen/aplicación o al total de lo que cada proyecto sube al servidor, antes
de validar el despliegue efectivo ahí. La prueba en el servidor real del
docente (más allá de esta validación local) sigue pendiente.

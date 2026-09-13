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

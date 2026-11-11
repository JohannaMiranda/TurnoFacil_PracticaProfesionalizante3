# Fecha y hora simuladas (modo presentación)

> **⚠️ No activar nunca en producción.** Con este modo encendido, cualquier
> persona que entre al sistema —incluso sin iniciar sesión— puede mover la
> fecha y la hora de su sesión. En el servidor del docente y en cualquier
> despliegue real, `SIMULAR_FECHA` tiene que quedar en `false` o no estar
> definida.

## Para qué sirve

Varias reglas del negocio dependen del día y la hora: los lunes y miércoles
son días "solo combos" (el lunes, además, solo combos mixtos), los horarios ya
pasados no se ofrecen, no se puede reservar para un día anterior a hoy y el
tema visual cambia según la estación. Para mostrarlas en la presentación sin
esperar a que llegue el día, este modo permite elegir una fecha y hora
simuladas, y toda la aplicación pasa a usarlas.

## Cómo activarlo

1. En `backend/.env`, agregar o cambiar:

   ```dotenv
   SIMULAR_FECHA=true
   ```

2. Si la configuración está cacheada, limpiarla: `php artisan config:clear`.
3. Recargar el sistema en el navegador. Abajo a la derecha aparece una barra
   en **todas las páginas** y para todos los roles (también sin sesión).

## Cómo se usa la barra

- **Hoy (real)** / **Hoy (simulado)**: el día de la semana, la fecha y la hora
  efectivas. El reloj sigue corriendo.
- **Fecha** y **Hora**: el momento al que se quiere ir, en hora argentina.
- **Ir a ese día**: aplica la simulación y recarga la página.
- **Volver a hoy real**: quita la simulación.
- **−** / **+**: colapsa o expande la barra. El navegador recuerda la elección.

La simulación se guarda en la sesión, así que vale para quien la eligió y
mientras dure su sesión. Al cerrar sesión, la fecha vuelve a la real.

### Ejemplos para la presentación

| Qué mostrar | Fecha y hora a simular |
|---|---|
| Lunes: solo combos mixtos (sin servicios sueltos ni combos de uñas) | un lunes, 07:00 |
| Miércoles: combos de uñas, sin servicios sueltos | un miércoles, 07:00 |
| Horarios ya pasados del día | cualquier día con atención, 12:30 |
| Tema de invierno | un día entre el 21/06 y el 20/09 |

## Cómo desactivarlo

Poner `SIMULAR_FECHA=false` (o borrar la línea) en `backend/.env` y correr
`php artisan config:clear`. Con el modo apagado, las rutas de la barra
responden 404 y la fecha vuelve a ser la real **aunque alguna sesión tenga una
simulación guardada**: no hace falta cerrar sesiones.

## Cómo funciona

- La sesión no guarda una fecha fija sino la **diferencia (offset)** entre la
  fecha elegida y la real. Por eso la hora simulada sigue avanzando desde el
  momento elegido.
- El middleware `AplicarFechaSimulada`, en todas las rutas web, aplica
  `Carbon::setTestNow(ahora real + offset)` en cada petición y corre la
  petición en la zona horaria `America/Argentina/Buenos_Aires`. Así toda la
  lógica usa la fecha simulada: franjas libres, validación de turnos pasados,
  días solo combos, parejas de combos mixtos, estado de los turnos, mensajes
  del chat y fecha de creación de los turnos. Al terminar la petición restaura
  el reloj y la zona horaria.
- La fecha efectiva llega al frontend en la prop compartida `fecha` de
  Inertia, y las pantallas la leen con el composable `useFechaEfectiva` en vez
  de `new Date()`. El test `SinFechaDelDispositivoTest` impide volver a tomar
  la fecha del dispositivo.
- El tema por estación toma la fecha simulada, que el servidor manda al
  script del `<head>` (`resources/views/partials/estacion.blade.php`).
- Las rutas `POST /fecha-simulada` y `DELETE /fecha-simulada` validan en el
  servidor la fecha (`aaaa-mm-dd`, entre 2020 y 2100) y la hora (`hh:mm`).

### Limitaciones conocidas

- Los turnos y mensajes creados durante la simulación quedan guardados con la
  fecha simulada: después de la presentación conviene volver a sembrar la
  base de datos (`php artisan migrate:fresh --seed`) si se usó una base
  compartida.
- Mientras dura la simulación, las fechas se guardan en hora argentina; fuera
  de ella, en UTC (`config/app.php`). Es otra razón para no mezclar datos de
  la presentación con datos reales.

## Pruebas

- `tests/Feature/FechaSimuladaTest.php`: apagado (404 y fecha real aun con un
  offset guardado), simular, volver a hoy real, la hora avanza, validación y
  estación del tema.
- `tests/Feature/FechaSimuladaEscenariosTest.php`: con el horario real de los
  seeders, el lunes habilita los combos mixtos y bloquea los servicios sueltos,
  el miércoles habilita los combos de uñas, los horarios pasados se calculan
  con la hora simulada, y los turnos y los mensajes del chat usan la fecha
  simulada.

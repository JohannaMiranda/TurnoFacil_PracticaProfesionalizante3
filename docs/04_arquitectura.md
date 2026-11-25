# Arquitectura del sistema

Este documento describe la arquitectura técnica de **TurnoFácil**: el estilo
arquitectónico elegido, las capas del sistema, el flujo de una petición a través del
stack Laravel + Inertia.js + Vue, la estructura de carpetas y la responsabilidad de
cada una, y la justificación técnica de las decisiones tomadas, conforme a lo pedido
en el Dispositivo de Práctica Profesionalizante III (Parte B).

## 1. Estilo arquitectónico

TurnoFácil se implementa como un **monolito modular**: una única aplicación Laravel
que sirve tanto la lógica de backend (rutas, controladores, modelos, persistencia)
como las vistas de frontend (componentes Vue), usando **Inertia.js** como puente
entre ambas capas.

No se optó por una arquitectura de **SPA + API REST separada** (frontend y backend
como proyectos independientes, comunicados por HTTP/JSON) ni por **microservicios**.
La razón es directa: el proyecto lo desarrolla una sola persona, en un cronograma de
cuatrimestre, para un dominio de negocio acotado (turnos, clientas, servicios de un
único emprendimiento). Separar frontend y backend en dos proyectos, o el dominio en
varios servicios, agrega costos reales (dos repositorios o dos builds, autenticación
duplicada entre capas, versionado de contratos de API, orquestación de despliegue)
sin un beneficio correspondiente a esta escala. Inertia.js permite escribir las
vistas como componentes Vue "de verdad" (con reactividad, props tipadas y SFCs) sin
pagar el costo de mantener una API REST/JSON documentada aparte: el backend sigue
siendo la única fuente de verdad de rutas, sesión y autorización, y el frontend deja
de necesitar su propio cliente HTTP, su propio manejo de tokens o su propio router.

## 2. Capas del sistema

| Capa | Responsabilidad | Tecnología |
|---|---|---|
| **Presentación** | Renderizar la interfaz, capturar interacción del usuario, mostrar estado según el rol autenticado. | Vue 3 (Composition API, `<script setup>`), Tailwind CSS 4 |
| **Puente presentación ↔ servidor** | Resolver qué componente Vue renderizar para cada ruta, pasar props desde el backend, manejar la navegación entre páginas sin recarga completa. | Inertia.js (`@inertiajs/vue3` en el cliente, `inertiajs/inertia-laravel` en el servidor) |
| **Aplicación / HTTP** | Enrutar peticiones, autenticar y autorizar por rol, validar entrada, orquestar el caso de uso y devolver la respuesta Inertia correspondiente. | Rutas de Laravel (`routes/web.php`), Controllers (reciben sus servicios por constructor), Form Requests (validación de la entrada), Policies (autorización por instancia, con `Gate::authorize`), Middleware de rol |
| **Dominio** | Reglas de negocio del turnero: disponibilidad horaria, anticipación mínima para reprogramar/cancelar, estados de un turno, casos de uso de reserva y de gestión del catálogo. | Eloquent Models (con parte de la lógica de negocio como métodos de dominio, p. ej. los horarios libres en `Turno`), Services (`ReservaTurnoService`, `ServicioService`, `ComboService`, `ProfesionalService`, `MercadoPagoService`), Enums, Observer de turnos |
| **Persistencia** | Almacenar y recuperar el estado del sistema (usuarias, servicios, turnos, disponibilidad). | Migrations + Eloquent ORM; un Repository solo para los turnos (`TurnoRepositoryInterface` / `EloquentTurnoRepository`); **MySQL** como motor de base de datos de producción, SQLite como motor local de desarrollo y pruebas previas al despliegue |

Estas capas conviven en un mismo proceso Laravel: no hay una "capa de presentación"
desplegada por separado, sino un directorio (`resources/js/`) compilado por Vite y
servido a través de las mismas rutas HTTP que atiende el backend.

## 3. Flujo de una petición: Laravel → Inertia → Vue

1. **Navegación inicial (primera carga o F5).** El navegador pide una URL (por
   ejemplo `/`). Laravel la resuelve en `routes/web.php`, pasa por el stack de
   middleware `web` —incluido `HandleInertiaRequests`— y llega al controlador (o a
   una closure de ruta, para pantallas simples).
2. **El controlador responde con `Inertia::render(...)`.** En vez de devolver una
   vista Blade con HTML armado a mano, el controlador indica *qué componente Vue*
   debe mostrarse y con *qué props* (por ejemplo
   `Inertia::render('Welcome', ['appName' => config('app.name')])`).
3. **Primera respuesta: HTML completo.** Como es una navegación de navegador (no una
   petición AJAX de Inertia), el paquete de servidor arma una respuesta HTML normal
   a partir de la vista raíz `resources/views/app.blade.php`. Esa vista incluye los
   assets de Vite (`@vite`) y un `<div id="app" data-page="...">` con los datos de
   Inertia (componente + props) serializados en JSON dentro del atributo `data-page`.
4. **Hidratación en el cliente.** `resources/js/app.js` llama a `createInertiaApp`,
   que lee ese `data-page`, resuelve el componente Vue correspondiente con
   `import.meta.glob('./Pages/**/*.vue')` y lo monta con `createApp(...).use(plugin)
   .mount(el)`. A partir de acá la página es una aplicación Vue normal, con estado
   reactivo y props recibidas del backend.
5. **Navegaciones siguientes (dentro de la sesión).** Cuando la usuaria hace clic en
   un `<Link>` de Inertia (por ejemplo, de "Catálogo de servicios" a "Mi agenda"),
   el cliente de Inertia **no** hace una recarga completa de navegador: dispara una
   petición XHR a la misma ruta, con el header `X-Inertia`. El servidor detecta ese
   header (vía `HandleInertiaRequests`) y responde solo con el JSON `{ component,
   props, url, version }`, no con el HTML completo. El cliente reemplaza el
   componente montado por el nuevo, conservando el layout compartido si corresponde.
   Esto da la sensación de una SPA (sin parpadeo de página completa) sin necesidad
   de mantener rutas ni estado duplicado en el frontend.
6. **Autorización en cada paso.** Tanto en la primera carga como en cada navegación
   XHR, el middleware de autenticación/rol de Laravel se ejecuta igual que en
   cualquier ruta web tradicional: si la usuaria no tiene el rol requerido, el
   backend responde con `403`/redirect antes de que Inertia llegue a resolver ningún
   componente. La lógica de "qué puede ver cada rol" nunca vive solo en el cliente.

```
Navegador                    Laravel                         Vue (cliente)
   |  GET /agenda                |                                |
   |----------------------------->|                                |
   |                    middleware web (auth, rol, Inertia)         |
   |                              |                                |
   |                    Controller -> Inertia::render('Agenda', $props)
   |                              |                                |
   |   HTML (1ra carga) o JSON   |                                |
   |   {component, props} (XHR)  |                                |
   |<-----------------------------|                                |
   |                                        createInertiaApp resuelve
   |                                        Pages/Agenda.vue y monta/actualiza
   |                                        con los props recibidos
```

## 4. Estructura de carpetas

El proyecto vive en `backend/` (aplicación Laravel; ver nota sobre `frontend/` en
la sección 6). Carpetas relevantes para la arquitectura:

```
backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/     # Orquestan cada caso de uso HTTP
│   │   ├── Middleware/      # HandleInertiaRequests, autenticación, autorización por rol
│   │   └── Requests/        # Form Requests: validación de la entrada
│   ├── Models/               # Entidades de dominio (Eloquent): Usuario, Servicio, Combo, Turno, Disponibilidad, …
│   ├── Observers/            # TurnoObserver: registra los cambios de estado de un turno
│   ├── Policies/             # TurnoPolicy, ServicioPolicy, ComboPolicy, ProfesionalPolicy
│   ├── Providers/            # AppServiceProvider: enlaza el repositorio y asocia ProfesionalPolicy a Usuario
│   ├── Repositories/         # TurnoRepositoryInterface y EloquentTurnoRepository
│   └── Services/             # Casos de uso: reserva, catálogo, combos, profesionales, Mercado Pago
├── bootstrap/
│   └── app.php                # Registro de middleware, rutas y manejo de excepciones
├── config/                    # Configuración de la app (auth, database, session, …)
├── database/
│   ├── migrations/           # Esquema de la base de datos, versionado junto al código
│   ├── factories/            # Generación de datos de prueba
│   └── seeders/              # Carga inicial (p. ej. la única cuenta de Administradora)
├── resources/
│   ├── css/app.css            # Entrada de Tailwind CSS
│   ├── js/
│   │   ├── app.js             # Bootstrap de Inertia + Vue (createInertiaApp)
│   │   ├── Pages/             # Un componente .vue por pantalla/ruta (resuelto por nombre desde el backend)
│   │   ├── Components/        # Componentes Vue reutilizables entre páginas
│   │   ├── Composables/       # Lógica reutilizable: fechas, precios, confirmaciones, formularios
│   │   ├── Stores/            # Stores de Pinia: fechaEfectiva y avisos
│   │   └── Layouts/           # Layouts compartidos (p. ej. shell con navegación por rol)
│   └── views/
│       └── app.blade.php      # Única vista Blade raíz: monta el `<div id="app">` de Inertia
├── routes/
│   └── web.php                 # Rutas de la aplicación; cada una resuelve un componente de Pages/
├── tests/
│   ├── Feature/                # Tests de extremo a extremo por caso de uso HTTP
│   └── Unit/                   # Tests de reglas de dominio aisladas
├── vite.config.js              # Build de assets: plugin de Laravel, plugin de Vue, Tailwind
├── package.json                 # Dependencias de frontend (Vue, Inertia, Tailwind, Vite)
└── composer.json                # Dependencias de backend (Laravel, Inertia-Laravel)
```

### Responsabilidades por carpeta

| Carpeta | Qué contiene | Qué NO debe contener |
|---|---|---|
| `app/Http/Controllers/` | Un método por caso de uso; recibe la petición (ya validada por un Form Request), autoriza, delega en un servicio o en el modelo y llama a `Inertia::render`. | Reglas de negocio complejas (van a un servicio o al modelo), HTML. |
| `app/Http/Requests/` | Reglas de validación de la entrada. | Lógica de negocio. |
| `app/Services/` | Casos de uso con varias escrituras o reglas de negocio (reserva de un turno, alta y edición de servicios, combos y profesionales). Se reciben por constructor. | Acceso a la `Request` o a la respuesta HTTP. |
| `app/Repositories/` | Acceso a datos de los turnos detrás de una interfaz. | Reglas de negocio. |
| `app/Policies/` | Autorización por instancia (quién puede gestionar qué recurso). | Validación de datos. |
| `app/Http/Middleware/` | Autenticación, resolución de rol, wiring de Inertia. | Lógica específica de una sola pantalla. |
| `app/Models/` | Reglas de negocio del dominio (p. ej. si un turno puede reprogramarse dada la anticipación mínima), relaciones Eloquent. | Lógica de presentación, formato de fecha para mostrar en pantalla. |
| `database/migrations/` | Definición versionada del esquema. | Datos de prueba (eso es `factories/`/`seeders/`). |
| `resources/js/Pages/` | Un componente por pantalla, recibe props del controlador vía Inertia. | Llamadas directas a la base de datos, lógica de autorización (se confía en lo que ya filtró el backend). |
| `resources/js/Components/` | UI reutilizable sin conocimiento de una ruta específica. | Fetch de datos propio (reciben todo por props). |
| `routes/web.php` | Mapeo URL → controlador/componente. | Lógica de negocio inline (solo para pantallas triviales sin controlador dedicado). |

## 5. Autenticación y autorización por rol

La arquitectura de roles (ver [`roles-y-permisos.md`](./roles-y-permisos.md)) se
apoya en las mismas capas descriptas arriba:

- **Backend (fuente de verdad):** cada ruta/controlador que requiere un rol
  específico lo valida con middleware de rol (`administradora`, `profesional`, `personal`, `gestiona_combos`) y, para recursos propios (por ejemplo un turno), con una Policy (`Gate::authorize`, p. ej. `TurnoPolicy`) o, donde no hay policy, con chequeos explícitos dentro del controlador (`abort_unless(...)`, `403`). Una petición de una
  Clienta a un recurso de otra Clienta, o a una acción reservada para la
  Administradora, se rechaza en el servidor (`403`) **antes** de que Inertia
  resuelva ningún componente Vue.
- **Frontend (experiencia, no seguridad):** los componentes de `Pages/` y el layout
  de navegación se adaptan a los props que ya vienen filtrados por rol desde el
  backend (por ejemplo, el menú no muestra "Gestión de servicios" si la sesión no es
  de Administradora). Esto mejora la experiencia de uso, pero no reemplaza la
  validación del servidor: el frontend nunca es la barrera de seguridad.

## 6. Estado de implementación y nota sobre `frontend/`

Al momento de este documento, la rama base (`master`) todavía conserva una carpeta
`frontend/` con una SPA Vue independiente (`Vite` + `Vue` sueltos, sin Inertia) que
se había generado como scaffolding inicial. Esa SPA **no** representa la arquitectura
adoptada: la decisión técnica es eliminarla en favor del monolito Laravel + Inertia +
Vue documentado en este archivo (registrado en `docs/decisiones.md` en la rama
`docs/decisiones-tecnicas-inertia-vue`, todavía no fusionada). Ese trabajo se hizo en
las ramas `chore/remove-frontend-spa` (elimina `frontend/`) y `feat/wire-inertia-vue`
(cablea Inertia + Vue en `backend/`), ambas pendientes de Pull Request sin fusionar
todavía, siguiendo la política de esta práctica de una rama y un PR por cambio. Este
documento describe la arquitectura **objetivo/decidida** del sistema, que es la que
deben seguir los próximos cableados de backend y frontend.

## 7. Justificación técnica (síntesis)

| Decisión | Alternativa descartada | Motivo |
|---|---|---|
| Monolito Laravel + Inertia | SPA (Vue) + API REST separada | Un solo desarrollador, un cuatrimestre de plazo, dominio acotado: evita duplicar autenticación/routing/validación entre dos proyectos y dos despliegues. |
| Monolito | Microservicios | El dominio (turnos de un único emprendimiento) no tiene módulos con ciclos de vida, equipos o escalas independientes que justifiquen separarlos; microservicios agregarían complejidad operativa sin beneficio real a esta escala. |
| Inertia.js como puente | API JSON documentada a mano (OpenAPI, versionado de contrato) | Las páginas Vue reciben props tipadas directamente del controlador Laravel; no hace falta mantener un contrato de API independiente para un frontend que solo consume el propio backend. |
| Vue 3 (Composition API) | React u otro framework | Continuidad con el scaffolding inicial de Laravel + Inertia (que ya trae soporte de primera clase para Vue) y curva de aprendizaje más corta para un proyecto individual. |
| MySQL como motor de producción, con SQLite como motor local durante el desarrollo (`DB_CONNECTION`) | Un único motor (SQLite o MySQL) en todos los entornos desde el inicio | El proyecto debe ser escalable y se despliega en producción sobre MySQL: es el motor definitivo, no una alternativa entre varias. SQLite se usa mientras tanto como motor local de conveniencia (cero configuración) para desarrollo y para las pruebas previas al despliegue; el cambio de motor no requiere tocar modelos ni migraciones, porque Eloquent abstrae las diferencias de dialecto SQL entre ambos. |
| Autorización server-side (middleware de rol + chequeos de propiedad en el controlador) | Confiar en ocultar opciones en el frontend | El frontend puede inspeccionarse o manipularse desde el navegador; la única autorización confiable es la que valida el servidor en cada petición. |

## Alcance real de la arquitectura de capas

Este documento describe la arquitectura tal como está **implementada**. Para evitar
confusiones con el diseño inicial, se aclaran las diferencias:

- **Validación (Form Requests).** Ningún controlador valida inline: toda la entrada se
  valida con clases de `App\Http\Requests`. Algunas son específicas (`ReservarTurnoRequest`,
  `ReprogramarTurnoRequest`, `LoginRequest`, `RegistroRequest`, `GuardarServicioRequest`,
  `GuardarComboRequest`, `GuardarProfesionalRequest`, `GuardarDisponibilidadRequest`,
  `SimularFechaRequest`) y otras se reutilizan entre controladores (`CancelarTurnoRequest`,
  `FechaReprogramacionRequest`, `ReprogramarTurnoPersonalRequest`, `RangoFechasRequest`,
  `FechaDisponibleRequest`, `GuardarMensajeRequest`). Las que sirven para alta y edición
  (`GuardarServicioRequest`, `GuardarComboRequest`, `GuardarProfesionalRequest`) distinguen el caso por
  el parámetro de la ruta. Solo `ReprogramarTurnoRequest` también autoriza (con `TurnoPolicy`); en
  el resto, `authorize()` devuelve `true` porque el acceso por rol lo resuelve el middleware.
- **Policies.** `TurnoPolicy` (`gestionar`: la clienta solo opera sobre sus turnos) se aplica con
  `Gate::authorize` en `TurnoController` y `PagoController`. `ServicioPolicy` (solo la
  administradora), `ComboPolicy` (administradora y profesionales) y `ProfesionalPolicy` (solo la
  administradora; se asocia al modelo `Usuario` en `AppServiceProvider`) se aplican con
  `Gate::authorize` en `ServicioController`, `ComboController` y `ProfesionalController`. El middleware
  de rol se mantiene en las rutas: las policies agregan la autorización dentro del controlador. Siguen
  como chequeos explícitos, sin policy: que un turno pertenezca a la profesional
  (`abort_unless($turno->perteneceA(...), 403)` en `ProfesionalTurnoController`), las reglas de
  quién puede escribirle a quién en `ConversacionController`, y los `abort_unless(..., 404)` que
  verifican el estado del recurso (servicio o combo dado de baja, usuaria que no es profesional).
- **Servicios con inyección de dependencias.** `ReservaTurnoService` (reserva de turnos),
  `ServicioService`, `ComboService` y `ProfesionalService` (consultas y escrituras del catálogo, los
  combos y las profesionales) y `MercadoPagoService` (pago) se reciben por constructor en
  `TurnoController`, `PagoController`, `ServicioController`, `ComboController` y
  `ProfesionalController`. Los demás controladores (agendas, resumen, clientas, disponibilidad,
  horarios disponibles, chats, autenticación, fecha simulada, perfil) consultan Eloquent
  directamente y no tienen servicio propio.
- **Repository (solo turnos).** `TurnoRepositoryInterface` y `EloquentTurnoRepository` (crear, buscar,
  superposición de horarios, cambiar estado, listar por profesional y por clienta, bloquear la
  agenda) están enlazados en `AppServiceProvider::register()`. Lo reciben por constructor
  `ReservaTurnoService`, `TurnoController`, `AdminTurnoController`, `ProfesionalTurnoController` y
  `ProfesionalAgendaController`. El resto de los modelos (servicios, combos, usuarias, mensajes,
  disponibilidad) no tiene repositorio. Además, los cálculos de horarios libres siguen siendo
  métodos estáticos del modelo `Turno`, que consultan Eloquent directamente (no pasan por el repositorio).
- **Observer**: `App\Observers\TurnoObserver` (registrado con `#[ObservedBy]` en el modelo `Turno`) deja
  en el log cada cambio de estado de un turno, sin importar desde qué controlador se origine. Es el
  único observer.
- **Frontend.**
  - Hay **dos stores de Pinia**: `Stores/fechaEfectiva.js` (la fecha y hora efectivas del negocio, la
    simulada o la real; lo usan las pantallas a través del composable `useFechaEfectiva`) y
    `Stores/avisos.js` (el aviso de éxito o de error que deja el servidor al redirigir; lo muestra el
    componente `AvisosFlash`, presente en nueve pantallas). El resto del estado llega como props de Inertia
    y el estado local se maneja en cada componente.
  - Los composables de `Composables/` son `formatearPrecio`, `fechasDeReserva`, `formatoFechas`,
    `useConfirmacion`, `useFechaEfectiva` y `useFormulario` (envoltorio de `useForm` que reinicia campos;
    lo usan Login, Registro y los dos chats). Los demás formularios usan `useForm` de Inertia directamente.
  - Tienen pruebas con Vitest los stores, los composables, varios componentes y cinco de las 29
    páginas (mis turnos, combos, servicios de la administradora, perfil de la profesional y la
    elección de horario de la reserva); ver [`pruebas.md`](./pruebas.md), sección 4.4.

Lo que **todavía no** existe: policies para los chequeos explícitos mencionados arriba, servicios
para los controladores que no los tienen, repositorios para modelos distintos de `Turno`, y pruebas
de las 24 páginas restantes (ver el
[informe final](./informe-final.md)).

## Referencias

- [`fundamentacion.md`](./fundamentacion.md) — problema, usuarias destinatarias y alcance.
- [`requerimientos.md`](./requerimientos.md) — requerimientos funcionales y no funcionales.
- [`roles-y-permisos.md`](./roles-y-permisos.md) — roles de usuario y permisos por rol.
- `docs/decisiones.md` (rama `docs/decisiones-tecnicas-inertia-vue`, aún sin fusionar) — registro de decisiones técnicas y su verificación.

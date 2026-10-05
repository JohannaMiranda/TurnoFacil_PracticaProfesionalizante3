# Plan y registro de pruebas

Este documento reúne el plan de pruebas, los casos diseñados, la cobertura de la suite
automatizada, su ejecución (local y en CI) y el registro de defectos, conforme a lo exigido
por el Dispositivo de la Parte B (obligatorio desde que existen tests automatizados en el
proyecto).

## 1. Estrategia de pruebas

- **Tipo**: pruebas de feature (HTTP) automatizadas con PHPUnit sobre el framework de testing
  de Laravel, que ejercitan la aplicación de punta a punta (ruta → middleware → controlador →
  validación → base de datos), sin mockear la capa de persistencia.
- **Entorno de ejecución**: SQLite en memoria (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`,
  configurado en `backend/phpunit.xml`), independiente de la base de datos de desarrollo
  (MySQL). Cada test usa el trait `RefreshDatabase` de Laravel, que migra un esquema limpio
  antes de cada test.
- **Datos de prueba**: se generan con las factories de cada modelo (`UsuarioFactory`,
  `ServicioFactory`, `DisponibilidadFactory`, `TurnoFactory`), con estados nombrados donde
  corresponde (`administradora()`, `inactivo()`).
- **Técnica de diseño de casos**: caja negra, combinando **clases de equivalencia** (ej.
  usuaria autenticada como administradora / como clienta / no autenticada) y **valores
  límite** (ej. `duracion_minutos = 0` como límite inválido, `precio = -1` como límite
  inválido, `hora_inicio = hora_fin` como límite inválido de una franja horaria).
- **Alcance actual**: los módulos implementados a la fecha (Sprint 3): autenticación
  (RF-01 a RF-03), gestión de servicios (RF-04 a RF-07) y disponibilidad horaria (RF-08). Los
  módulos de turnos, historial y resumen de actividad (RF-09 en adelante) se prueban a medida
  que se implementan, en los sprints siguientes.

## 2. Casos de prueba por módulo

### 2.1. Autenticación y cuentas (RF-01, RF-02, RF-03)

**`tests/Feature/Auth/RegistroTest.php`** (RF-01) — 3 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Datos válidos | Clase de equivalencia válida | Crea la cuenta, autentica y redirige |
| Email ya existente | Clase de equivalencia inválida | Error de validación, no crea la cuenta |
| Contraseña de 7 caracteres | Valor límite inválido (mínimo 8) | Error de validación, no crea la cuenta |

**`tests/Feature/Auth/LoginTest.php`** (RF-02) — 3 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Credenciales válidas | Clase de equivalencia válida | Autentica y redirige a `/` |
| Email inexistente | Clase de equivalencia inválida | Error genérico, sin autenticar |
| Contraseña incorrecta | Clase de equivalencia inválida | Mismo error genérico, sin autenticar |

**`tests/Feature/Auth/LogoutTest.php`** (RF-03) — 2 casos
| Caso | Técnica | Resultado esperado |
|---|---|---|
| Cierre de sesión | Camino feliz | Invalida la sesión y redirige al login |
| Solicitud posterior al cierre | Postcondición | Redirige al login en vez de procesarse |

### 2.2. Servicios (RF-04, RF-05, RF-06, RF-07)

**`tests/Feature/Servicios/AltaServicioTest.php`** (RF-04) — 8 casos: alta válida por la
administradora; clienta sin permiso (403); usuaria no autenticada (redirect a login); nombre
vacío; `duracion_minutos = 0` (valor límite); `precio = -1` (valor límite); nombre duplicado
entre servicios activos; reutilización del nombre de un servicio inactivo (permitido).

**`tests/Feature/Servicios/EditarServicioTest.php`** (RF-05) — 13 casos: edición válida;
un turno ya reservado conserva precio/duración originales tras editar el servicio; clienta sin
permiso; no autenticada; mismas validaciones de campo que el alta (nombre, duración, precio);
nombre duplicado con otro servicio activo; edición conservando el propio nombre; nombre de un
servicio inactivo sí reutilizable al editar; el campo `activo` no es editable por este flujo; un
servicio dado de baja no puede editarse (404) ni mostrar su formulario de edición (404).

**`tests/Feature/Servicios/BajaServicioTest.php`** (RF-06) — 6 casos: baja lógica por la
administradora; el servicio dado de baja no aparece entre los activos; sigue visible en el
historial de turnos que lo usaron; la baja física con turnos asociados falla a nivel de base de
datos (`QueryException`, por la FK `restrictOnDelete`); clienta sin permiso; no autenticada.

**`tests/Feature/Servicios/CatalogoServiciosTest.php`** (RF-07) — 5 casos: la clienta ve el
catálogo de servicios activos con duración y precio; los inactivos no aparecen; catálogo vacío
sin servicios activos; el listado está ordenado por nombre; usuaria no autenticada.

**`tests/Feature/Servicios/CatalogoServicioIntegracionTest.php`** (RF-04 + RF-05 + RF-07) — 2
casos de integración cruzada, agregados para cerrar el gap detectado en el issue #62: un
servicio recién dado de alta aparece en el catálogo con los valores con los que se creó; el
catálogo muestra los valores actualizados de un servicio tras editarlo. A diferencia de los
tests anteriores (que prueban cada módulo por separado), estos recorren el flujo completo
alta/edición → catálogo en la misma base de datos.

### 2.3. Disponibilidad horaria (RF-08)

**`tests/Feature/Disponibilidad/ConfigurarDisponibilidadTest.php`** — 11 casos: alta de una
franja válida; `hora_inicio >= hora_fin` rechazado (valor límite, dos variantes: mayor e
igual); franja superpuesta con otra del mismo día rechazada; franja no superpuesta permitida;
mismo horario permitido en un día distinto; clienta sin permiso para configurar ni para listar;
usuaria no autenticada; el listado solo muestra las franjas de la administradora autenticada
(aislamiento entre administradoras); eliminación de una franja propia; una administradora no
puede eliminar la franja de otra (403).

## 3. Cobertura de la suite

| Módulo | Archivo | Casos |
|---|---|---|
| Registro (RF-01) | `Auth/RegistroTest.php` | 3 |
| Login (RF-02) | `Auth/LoginTest.php` | 3 |
| Logout (RF-03) | `Auth/LogoutTest.php` | 2 |
| Alta de servicio (RF-04) | `Servicios/AltaServicioTest.php` | 8 |
| Edición de servicio (RF-05) | `Servicios/EditarServicioTest.php` | 13 |
| Baja de servicio (RF-06) | `Servicios/BajaServicioTest.php` | 6 |
| Catálogo de servicios (RF-07) | `Servicios/CatalogoServiciosTest.php` | 5 |
| Integración alta/edición → catálogo (RF-04/05/07) | `Servicios/CatalogoServicioIntegracionTest.php` | 2 |
| Disponibilidad horaria (RF-08) | `Disponibilidad/ConfigurarDisponibilidadTest.php` | 11 |
| **Total** | 9 archivos | **53 casos** |

Además se mantienen, sin modificar, los `ExampleTest` por defecto de Laravel en
`tests/Feature/` y `tests/Unit/` (smoke tests de arranque de la aplicación).

Cada caso cubre, como mínimo, el camino feliz, un rechazo por rol incorrecto y un rechazo por
falta de autenticación — de forma que la autorización por rol (punto central del diseño,
ver [`roles-y-permisos.md`](./roles-y-permisos.md)) queda verificada en cada endpoint mutante.

## 4. Ejecución

### 4.1. Local

```bash
cd backend
php artisan test
```

### 4.2. Resultado de la última ejecución

Corrida del 30/09/2026, en local, con `php artisan test`:

```
Tests:      55 passed (202 assertions)
Duration:   57.38s
```

Los 55 tests incluyen los 53 casos de negocio descriptos en la sección 2 más los 2
`ExampleTest` por defecto de Laravel (smoke tests de arranque). Suite en verde, sin fallos.

### 4.3. Integración continua

GitHub Actions todavía no está configurado (corresponde al Sprint 6, según el Dispositivo). Por
ahora la suite se corre solo en local antes de cada pull request.

## 5. Registro de defectos

| # | Descripción | Detectado en | Estado |
|---|---|---|---|
| — | Sin defectos registrados hasta el momento. | — | — |

Los defectos que se detecten a partir de ahora se registran acá y, si ameritan seguimiento
propio, también como issue de GitHub con su ciclo de vida.

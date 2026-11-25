# Convenciones de código

Este documento describe las convenciones que ya se vienen aplicando en el código del
backend de TurnoFácil (`backend/`), a partir del Sprint 3. No son reglas nuevas: son un
relevamiento de lo que el código real ya hace, para que quede documentado como exige la
Rúbrica (Sección 12) y para que cualquier funcionalidad nueva las siga sin tener que
inferirlas leyendo el código existente.

Las convenciones generales de Laravel (estructura de carpetas, PSR-12, etc.) están
cubiertas por las guías de Laravel Boost en `backend/CLAUDE.md` y no se repiten acá; este
documento cubre únicamente las decisiones propias de TurnoFácil.

## 1. Idioma del dominio

El código de dominio (modelos, tablas, columnas, rutas, mensajes de validación y nombres
de tests) se escribe en **español**, porque así lo exige el diccionario de datos de
[`03_modelo_de_datos.md`](./03_modelo_de_datos.md) y porque el resto de la documentación
del proyecto (requerimientos, roles) también está en español. El código de infraestructura
genérica (nombres de clases base de Laravel, convenciones del framework como
`RefreshDatabase`, `Authenticatable`, etc.) se deja en inglés, tal como los provee el
framework.

Ejemplo: la tabla y el modelo de usuarios reemplazan a los `users`/`User` por defecto de
Laravel:

```php
// app/Models/Usuario.php
class Usuario extends Authenticatable
{
    public function disponibilidades(): HasMany { /* ... */ }
    public function turnos(): HasMany { /* ... */ }
}
```

## 2. Modelos

- Un modelo por entidad del DER (`Usuario`, `Servicio`, `Disponibilidad`, `Turno`), sin
  modelos de soporte adicionales.
- Las relaciones Eloquent se declaran con el tipo de retorno explícito
  (`HasMany`, `BelongsTo`) y un docblock de una línea explicando el sentido de la relación
  en términos de dominio (no solo repitiendo el nombre del método), por ejemplo:

  ```php
  /**
   * Franjas de disponibilidad que definió esta usuaria (solo rol administradora).
   *
   * @return HasMany<Disponibilidad, $this>
   */
  public function disponibilidades(): HasMany
  ```

- `fillable` y `hidden` se declaran con los atributos PHP nativos de Laravel 12
  (`#[Fillable([...])]`, `#[Hidden([...])]`) en vez de propiedades de array, y los casts
  se definen con el método `casts()` tipado, no la propiedad `$casts`.
- Los enums de dominio (`Rol`, `DiaSemana`, `EstadoTurno`) viven en `app/Enums/` y se usan
  como cast de Eloquent (`'rol' => Rol::class`), nunca como strings sueltos.

## 3. Controladores y validación

- Un controlador por entidad gestionada desde la UI (`ServicioController`,
  `DisponibilidadController`), con los métodos REST estándar de Laravel
  (`index`, `create`, `store`, `edit`, `update`, `destroy`) según lo que esa entidad
  necesite — no se crean todos los métodos si el recurso no los usa (por ejemplo,
  `DisponibilidadController` no tiene `edit`/`update` porque el flujo real es
  alta/baja de franjas, no edición).
- La validación de request se hace con **Form Requests** (`app/Http/Requests/`), no inline. Cuando una misma validación sirve para varios métodos o controladores se reutiliza la clase (`RangoFechasRequest`, `CancelarTurnoRequest`) y, para alta y edición de una entidad, una sola clase distingue el caso por el parámetro de la ruta (`GuardarServicioRequest`).
- Las validaciones de negocio que requieren una consulta a la base de datos y no alcanzan
  con las reglas declarativas de Laravel (por ejemplo, unicidad de nombre solo entre
  servicios activos) se resuelven dentro de una transacción con bloqueo pesimista
  (`DB::transaction` + `lockForUpdate()`), documentado con un comentario que explica la
  condición de carrera que se está evitando.
- Los métodos de controlador llevan un docblock de una línea que referencia el requerimiento
  funcional que implementan (`RF-04`, `RF-07`, etc.), para trazabilidad contra
  [`requerimientos.md`](./requerimientos.md).

## 4. Autorización por rol

- La autorización se verifica **en el servidor**, nunca solo en el frontend.
- El mecanismo actual es un middleware por rol (`EnsureUserIsAdministradora`, con alias
  `administradora` registrado en `bootstrap/app.php`), aplicado a nivel de grupo de rutas
  en `routes/web.php` — no se repite el chequeo de rol dentro de cada método de
  controlador si ya está cubierto por el middleware del grupo.
- Un rechazo por rol responde `403` (`abort_unless(...)`), nunca un redirect silencioso ni
  un error genérico.
- No se usan Policies todavía (no hacían falta para los recursos de Sprint 3, que son
  gestionados enteramente por un único rol). Si un recurso futuro necesita autorización a
  nivel de instancia (por ejemplo, que una clienta solo pueda cancelar sus propios turnos),
  corresponde introducir una Policy en `app/Policies/` en vez de resolverlo con
  condicionales sueltos en el controlador.

## 5. Rutas

- Todas las rutas viven en `routes/web.php`, sin prefijo `/admin` ni un `routes/api.php`
  separado — el proyecto es una aplicación Inertia monolítica, sin una API REST/JSON
  independiente (ver [`04_arquitectura.md`](./04_arquitectura.md)).
- Las rutas se agrupan por middleware (`guest`, `auth`, `['auth', 'administradora']`), no
  por entidad, para que el nivel de acceso de cada bloque sea explícito de un vistazo.
- Toda ruta mutante (POST/PUT/DELETE) tiene nombre (`->name(...)`) para poder referenciarla
  desde los tests y desde los redirects, en vez de hardcodear el path.

## 6. Tests

- Un archivo de test por historia de usuario o módulo (`tests/Feature/<Módulo>/<Caso>Test.php`),
  agrupados en subcarpetas por dominio (`Auth/`, `Servicios/`, `Disponibilidad/`), no por
  tipo de test.
- Son tests de feature (HTTP), no unitarios: ejercitan ruta → middleware → controlador →
  validación → base de datos con `RefreshDatabase`, sin mockear la persistencia.
- Los métodos de test se nombran en español, en minúsculas y con guion bajo, describiendo
  el escenario completo en lenguaje de negocio:

  ```php
  public function test_una_administradora_da_de_alta_un_servicio_con_datos_validos(): void
  public function test_una_clienta_no_puede_dar_de_alta_un_servicio(): void
  ```

- Cada caso mutante prueba como mínimo tres variantes: el camino feliz, un rechazo por rol
  incorrecto y un rechazo por falta de autenticación — así la autorización por rol queda
  verificada en cada endpoint, no solo documentada. El detalle caso por caso está en
  [`pruebas.md`](./pruebas.md).
- El estilo de código se valida con Pint (`vendor/bin/pint --test` antes de cada PR); no
  hay reglas de estilo adicionales a las que trae el preset por defecto de Laravel.

## 7. Convención de commits y ramas

Cubierta en detalle por el flujo de trabajo del equipo (rama por tarea → PR → integración
al cierre de sprint), no se repite acá. Los mensajes de commit siguen el prefijo
`Tipo: descripción` (`Feat:`, `Fix:`, `Docs:`, `Test:`, `Bitácora:`), visible en el
historial de `git log`.

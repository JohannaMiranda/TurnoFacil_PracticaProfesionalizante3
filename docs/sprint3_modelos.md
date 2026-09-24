# Sprint 3 — Modelos

Documentación técnica de los modelos Eloquent implementados en el Sprint 3, sus
relaciones, casts y enums de dominio asociados. Corresponden 1 a 1 a las tablas
descriptas en [`sprint3_migraciones.md`](./sprint3_migraciones.md).

## Enums de dominio (`app/Enums/`)

| Enum | Valores | Usado en |
|---|---|---|
| `Rol` | `administradora`, `clienta` | `Usuario::rol` |
| `DiaSemana` | `lunes`, `martes`, `miercoles`, `jueves`, `viernes`, `sabado`, `domingo` | `Disponibilidad::dia_semana` |
| `EstadoTurno` | `pendiente`, `confirmado`, `cancelado`, `atendido` | `Turno::estado` |

Los tres son *backed enums* de PHP 8.1+ (`enum X: string`), casteados en los
modelos vía el método `casts()` para que Eloquent los hidrate/persista como
instancias del enum en vez de strings sueltos.

## `App\Models\Usuario` (tabla `usuarios`)

Extiende `Illuminate\Foundation\Auth\User` (no el `App\Models\User` por defecto
de Laravel, renombrado como parte del issue #61) y usa los traits `HasFactory` y
`Notifiable`.

- **`$fillable`**: `nombre`, `apellido`, `email`, `telefono`, `password`, `rol`
  (declarado con el atributo `#[Fillable(...)]` de Laravel 12, no la propiedad
  clásica `protected $fillable`).
- **`$hidden`**: `password` (atributo `#[Hidden(...)]`), para que nunca se
  serialice en las respuestas JSON/Inertia.
- **Casts**: `password` → `hashed` (hashea automáticamente al asignar);
  `rol` → `Rol`.
- **Relaciones**:
  - `disponibilidades(): HasMany<Disponibilidad>` — franjas horarias que definió
    esta usuaria (aplica solo si su rol es `administradora`; no hay una
    restricción de base de datos que lo garantice, es una convención de uso).
  - `turnos(): HasMany<Turno>` — turnos reservados por esta usuaria (aplica solo
    si su rol es `clienta`).

## `App\Models\Servicio` (tabla `servicios`)

Modelo simple (`Illuminate\Database\Eloquent\Model`), con `HasFactory`.

- **`$fillable`**: `nombre`, `duracion_minutos`, `precio`, `activo`.
- **Casts**: `duracion_minutos` → `integer`, `precio` → `decimal:2`,
  `activo` → `boolean`.
- **Relaciones**:
  - `turnos(): HasMany<Turno>` — turnos que reservaron este servicio; se
    conserva aunque el servicio se dé de baja lógica (RF-06), porque la clave
    foránea `turnos.servicio_id` tiene `restrictOnDelete()`.

No tiene relación con `Usuario`: es un catálogo global de la administradora
única de la instalación, no un catálogo por administradora (ver la nota de
`03_modelo_de_datos.md` sobre "un único usuario con rol administradora por
instalación").

## `App\Models\Disponibilidad` (tabla `disponibilidades`)

- **`$table`**: declarado explícitamente como `'disponibilidades'`, porque el
  pluralizador automático de Eloquent no conoce las reglas del español y
  generaría `disponibilidads` a partir de `Disponibilidad` (bug detectado y
  corregido durante la implementación del issue #61, documentado en
  `docs/decisiones.md`).
- **`$fillable`**: `administradora_id`, `dia_semana`, `hora_inicio`, `hora_fin`.
- **Casts**: `dia_semana` → `DiaSemana`.
- **Relaciones**:
  - `administradora(): BelongsTo<Usuario>` (clave foránea `administradora_id`).

## `App\Models\Turno` (tabla `turnos`)

- **`$fillable`**: `clienta_id`, `servicio_id`, `fecha`, `hora_inicio`,
  `hora_fin`, `precio_servicio`, `estado`, `motivo_cancelacion`.
- **Casts**: `fecha` → `date`, `precio_servicio` → `decimal:2`,
  `estado` → `EstadoTurno`.
- **Relaciones**:
  - `clienta(): BelongsTo<Usuario>` (clave foránea `clienta_id`).
  - `servicio(): BelongsTo<Servicio>` (clave foránea por convención,
    `servicio_id`).

Modelo y migración ya existen, pero **todavía no hay ningún controller que lo
use** (ver la nota de estado en `sprint3_migraciones.md`, sección 4).

## Diagrama de relaciones (Sprint 3)

```
Usuario (rol=administradora) 1───N Disponibilidad
Usuario (rol=clienta)        1───N Turno N───1 Servicio
                                              1───N Turno (relación inversa)
```

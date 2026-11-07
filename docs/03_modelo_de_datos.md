# Modelo de datos — TurnoFácil

Diseño del modelo de datos del sistema, exigido para el Sprint 2 (Acta Acuerdo,
punto 1.7; Dispositivo, Sección 11): diagrama entidad-relación (DER) normalizado y
diccionario de datos por entidad, que cubre la totalidad de los requerimientos
funcionales definidos en [`requerimientos.md`](./requerimientos.md). El modelo
sostiene los dos roles descriptos en [`roles-y-permisos.md`](./roles-y-permisos.md)
y el alcance fijado en [`02_anteproyecto.md`](./02_anteproyecto.md).

**Nota (Sprint 6, ampliación multi-profesional)**: las secciones 1 a 8 son el
diseño original del Sprint 2, con una única profesional (la administradora). La
sección 9 documenta los cambios reales introducidos para soportar varias
profesionales — es la que vale para el estado actual del modelo, igual que
`diseno-api.md` separa su diseño preliminar de su "estado real de
implementación".

## 1. Entidades del modelo

El sistema se modela con cuatro entidades propias, más las tablas de
infraestructura que aporta el framework (Laravel) para sesiones y recuperación de
contraseña:

- **usuarios**: unifica los dos roles del sistema (administradora y clienta) en
  una sola tabla, diferenciados por el campo `rol`. Se optó por una tabla única en
  lugar de dos tablas separadas porque ambos roles comparten el mismo mecanismo de
  autenticación (email + contraseña) y los mismos campos base de identificación; la
  alternativa de tablas separadas (`administradoras` y `clientas`) obligaría a
  duplicar la lógica de autenticación y no aporta beneficio de normalización, dado
  que no hay atributos exclusivos de un rol que generen columnas vacías en el otro.
- **servicios**: catálogo de servicios que ofrece el emprendimiento (RF-04 a
  RF-07).
- **disponibilidades**: franjas horarias en las que la administradora atiende
  (RF-08).
- **turnos**: reservas de las clientas sobre un servicio, en un horario concreto
  (RF-09 a RF-14).

Tabla de infraestructura de Laravel utilizada sin modificaciones de diseño propias:
`sessions` (sesión activa del usuario autenticado, RF-02/RF-03). No se documenta en
el diccionario de datos por ser una tabla estándar del framework, sin atributos de
negocio propios de TurnoFácil.

## 2. Diagrama entidad-relación

```mermaid
erDiagram
    USUARIOS ||--o{ DISPONIBILIDADES : "define (solo rol administradora)"
    USUARIOS ||--o{ TURNOS : "reserva (solo rol clienta)"
    SERVICIOS ||--o{ TURNOS : "se presta en"

    USUARIOS {
        bigint id PK
        string nombre
        string apellido
        string email UK
        string telefono
        string password
        enum rol
        timestamp created_at
        timestamp updated_at
    }

    SERVICIOS {
        bigint id PK
        string nombre UK
        int duracion_minutos
        decimal precio
        boolean activo
        timestamp created_at
        timestamp updated_at
    }

    DISPONIBILIDADES {
        bigint id PK
        bigint administradora_id FK
        enum dia_semana
        time hora_inicio
        time hora_fin
        timestamp created_at
        timestamp updated_at
    }

    TURNOS {
        bigint id PK
        bigint clienta_id FK
        bigint servicio_id FK
        date fecha
        time hora_inicio
        time hora_fin
        decimal precio_servicio
        enum estado
        string motivo_cancelacion
        timestamp created_at
        timestamp updated_at
    }
```

## 3. Relaciones y cardinalidades

| Relación | Cardinalidad | Descripción |
|---|---|---|
| `usuarios` (rol = administradora) → `disponibilidades` | 1 a N | Una administradora define cero o más franjas horarias de atención; cada franja pertenece a una única administradora. En esta versión existe una única fila con `rol = administradora` (sembrada por seeder), pero se modela con clave foránea en lugar de una constante fija en la aplicación, para no acoplar el diseño de datos a esa restricción de negocio. |
| `usuarios` (rol = clienta) → `turnos` | 1 a N | Una clienta puede tener cero o más turnos (pasados, presentes o futuros); cada turno pertenece a una única clienta. |
| `servicios` → `turnos` | 1 a N | Un servicio puede estar asociado a cero o más turnos; cada turno referencia un único servicio. Un servicio dado de baja lógica (`activo = false`) conserva sus turnos históricos (RF-06), por lo que la relación no se elimina en cascada. |

No existe una relación directa entre `disponibilidades` y `turnos` a nivel de
clave foránea: la validación de que un turno caiga dentro de una franja disponible
y no se superponga con otro turno vigente (RF-09, RF-10) es una regla de negocio
que se resuelve en la capa de servicios del backend al momento de crear o
reprogramar el turno (ver sección 5), no una restricción estructural del modelo.

## 4. Diccionario de datos

### 4.1. `usuarios`

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `id` | bigint (PK, autoincremental) | Sí | Identificador único del usuario. |
| `nombre` | string(255) | Sí | Nombre de pila. |
| `apellido` | string(255) | Sí | Apellido. |
| `email` | string(255), único | Sí | Correo electrónico; usado como credencial de inicio de sesión (RF-01, RF-02). |
| `telefono` | string(30) | No | Teléfono de contacto; opcional según RF-01. |
| `password` | string(255) | Sí | Contraseña con hash (bcrypt/argon2, RNF-01). Nunca se expone en las respuestas de la API. |
| `rol` | enum(`administradora`, `clienta`) | Sí | Determina los permisos del usuario (ver [`roles-y-permisos.md`](./roles-y-permisos.md)). |
| `created_at` / `updated_at` | timestamp | Sí (automático) | Fecha de alta y de última modificación del registro. |

**Regla de negocio no expresable como restricción de columna**: solo puede
existir un usuario con `rol = administradora` por instalación; se garantiza por
seeder, no por una restricción de base de datos, ya que el motivo es operativo
(alcance de un único profesional) y no estructural.

### 4.2. `servicios`

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `id` | bigint (PK, autoincremental) | Sí | Identificador único del servicio. |
| `nombre` | string(255), único entre activos | Sí | Nombre del servicio (p. ej. "Esmaltado semipermanente"), RF-04. |
| `duracion_minutos` | int, entero, > 0 | Sí | Duración estimada del servicio en minutos; se usa para calcular los horarios disponibles (RF-09). |
| `precio` | decimal(10,2), ≥ 0 | Sí | Precio vigente del servicio. |
| `activo` | boolean, por defecto `true` | Sí | Baja lógica (RF-06): en `false`, el servicio deja de listarse en el catálogo (RF-07) pero conserva su historial de turnos. |
| `created_at` / `updated_at` | timestamp | Sí (automático) | Fecha de alta y de última modificación. |

### 4.3. `disponibilidades`

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `id` | bigint (PK, autoincremental) | Sí | Identificador único de la franja. |
| `administradora_id` | bigint (FK → `usuarios.id`) | Sí | Administradora dueña de la franja. |
| `dia_semana` | enum(`lunes`…`domingo`) | Sí | Día de la semana en que aplica la franja. |
| `hora_inicio` | time | Sí | Hora de inicio de la franja (RF-08). |
| `hora_fin` | time | Sí | Hora de fin de la franja; debe ser mayor a `hora_inicio` (validación de aplicación). |
| `created_at` / `updated_at` | timestamp | Sí (automático) | Fecha de alta y de última modificación. |

**Regla de negocio no expresable como restricción de columna**: no pueden
cargarse dos franjas superpuestas para la misma administradora y el mismo
`dia_semana` (RF-08); se valida en la capa de servicios antes de insertar o
actualizar.

### 4.4. `turnos`

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `id` | bigint (PK, autoincremental) | Sí | Identificador único del turno. |
| `clienta_id` | bigint (FK → `usuarios.id`) | Sí | Clienta titular del turno. |
| `servicio_id` | bigint (FK → `servicios.id`) | Sí | Servicio reservado. |
| `fecha` | date | Sí | Fecha calendario del turno. |
| `hora_inicio` | time | Sí | Hora de inicio del turno. |
| `hora_fin` | time | Sí | Hora de fin, calculada como `hora_inicio` + `duracion_minutos` del servicio al momento de la reserva. |
| `precio_servicio` | decimal(10,2) | Sí | **Copia** (snapshot) del precio del servicio al momento de la reserva; no se recalcula si el precio del servicio cambia después (RF-05), para que el historial y el resumen de actividad (RF-17) reflejen lo efectivamente pactado. |
| `estado` | enum(`pendiente`, `confirmado`, `cancelado`, `atendido`) | Sí | Estado del turno (RF-10, RF-13); ver máquina de estados en la sección 5. |
| `motivo_cancelacion` | string(255) | No | Motivo opcional que registra la administradora al cancelar un turno (RF-13). |
| `created_at` / `updated_at` | timestamp | Sí (automático) | Fecha de creación (reserva) y de última modificación de estado. |

**Índice recomendado**: `(fecha, hora_inicio)` como índice único parcial (o
validado a nivel de aplicación dentro de una transacción) para los turnos en
estado `pendiente` o `confirmado`, de forma que dos reservas simultáneas sobre el
mismo horario no puedan concretarse ambas (RF-10, control de concurrencia).

## 5. Reglas de integridad y validaciones

- **Claves foráneas con restricción `ON DELETE RESTRICT`** en `disponibilidades.administradora_id`,
  `turnos.clienta_id` y `turnos.servicio_id`: ningún usuario ni servicio referenciado por
  disponibilidades o turnos puede eliminarse físicamente mientras existan esas
  referencias, lo que en la práctica refuerza que las bajas sean siempre lógicas
  (`servicios.activo`), acorde a RF-06.
- **Máquina de estados de `turnos.estado`** (RF-13): las únicas transiciones
  válidas son `pendiente → confirmado`, `confirmado → atendido`,
  `pendiente → cancelado` y `confirmado → cancelado`. Se valida en la capa de
  servicios del backend; no existe una transición válida hacia o desde un turno ya
  `atendido` o `cancelado` salvo las indicadas.
- **No superposición de turnos** (RF-09, RF-10): antes de insertar o reprogramar un
  turno, el backend verifica —dentro de una transacción— que no exista otro turno
  en estado `pendiente` o `confirmado` cuyo rango `[hora_inicio, hora_fin)` se
  solape con el nuevo, para el mismo `fecha`.
- **Turno dentro de una franja disponible** (RF-08, RF-09): el rango
  `[hora_inicio, hora_fin)` del turno debe estar contenido en alguna fila de
  `disponibilidades` cuyo `dia_semana` corresponda a la `fecha` del turno.
- **Anticipación mínima de 2 horas** para reprogramar o cancelar un turno propio
  (RF-11, RF-12): se valida comparando `fecha` + `hora_inicio` original contra el
  momento actual; no es una restricción de base de datos sino de la capa de
  servicios.

## 6. Normalización

El modelo está en **Tercera Forma Normal (3FN)**:

- **1FN**: todos los atributos son atómicos (no hay listas ni estructuras
  repetidas dentro de una columna); no se almacenan, por ejemplo, varias franjas
  horarias en un mismo campo de texto.
- **2FN**: todas las tablas tienen clave primaria simple (`id`), por lo que no hay
  dependencias parciales posibles.
- **3FN**: no hay atributos que dependan de otro atributo no clave. El caso que
  podría parecer una excepción —`turnos.precio_servicio`— es una decisión de
  diseño deliberada y no una dependencia transitiva accidental: es una copia
  histórica del precio vigente en `servicios.precio` al momento de la reserva, y
  se documenta explícitamente en la sección 4.4 para que su redundancia
  (obligatoria para cumplir RF-05) sea intencional y trazable, no un error de
  normalización.

## 7. Trazabilidad a los requerimientos

| Entidad / regla | Requerimientos que cubre |
|---|---|
| `usuarios` (rol, autenticación) | RF-01, RF-02, RF-03, RNF-01, RNF-02 |
| `servicios` | RF-04, RF-05, RF-06, RF-07 |
| `disponibilidades` | RF-08, RF-09 |
| `turnos` (alta, estados, snapshot de precio) | RF-09, RF-10, RF-11, RF-12, RF-13, RF-14, RF-15, RF-16, RF-17 |
| No superposición de turnos (sección 5) | RF-09, RF-10 (núcleo del problema descripto en [`fundamentacion.md`](./fundamentacion.md), punto 1) |

## 8. Próximos pasos

Este modelo es la base del diseño preliminar de la API (`docs/diseno-api.md`,
pendiente) y de las migraciones de Laravel que se implementarán a partir del
Sprint 3. Cualquier cambio de alcance que afecte a estas entidades se registrará,
como el resto de los requerimientos, en la sección "Historial de cambios de
alcance" de [`requerimientos.md`](./requerimientos.md).

## 9. Ampliación multi-profesional (Sprint 6)

El negocio pasa de una única profesional (la administradora) a varias
profesionales (manicuristas y/o lashistas), cada una con su propia
disponibilidad, sus propios servicios ofrecidos y su propia agenda. Detalle
completo de la motivación y de los requerimientos en el documento de la
usuaria y en `docs/decisiones.md` ("Ampliación multi-profesional").

### 9.1. Cambios en entidades existentes

- **`usuarios`**: nuevo caso `profesional` en el enum `rol` (junto a
  `administradora` y `clienta`); nueva columna `activo` (boolean, default
  `true`) para la baja lógica de una profesional (conserva su historial de
  turnos). **Se usa la misma tabla única, no una tabla `profesionales`
  separada** — ver la decisión y su justificación en `docs/decisiones.md`.
- **`servicios`**: nueva columna `categoria` (enum `unas` | `pestanas_cejas`,
  default `unas`); nueva columna `es_adicional` (boolean, default `false`);
  `duracion_minutos` se reemplaza por `duracion_min` y `duracion_max` (la
  duración real es un rango, p. ej. "45 a 60 minutos"; la agenda bloquea el
  máximo del rango).
- **`disponibilidades`**: `administradora_id` se renombra a `profesional_id`
  (mismo FK a `usuarios`, generalizado a cualquier rol `profesional`); nueva
  columna `categoria` (enum, default `unas`) — cada franja es de una sola
  categoría, no mixta; nueva columna `permite_combo_mixto` (boolean, default
  `false`) para los días que admiten un combo que mezcla ambas categorías;
  nueva columna `solo_combos` (boolean, default `false`) para los días que no
  ofrecen servicios sueltos, solo combos (lunes y miércoles en el horario
  real de las profesionales — ver `docs/decisiones.md`).
- **`turnos`**: nuevas columnas `profesional_id` (FK a `usuarios`, nullable a
  nivel de esquema — ver nota de migración abajo), `combo_id` (FK a `combos`,
  nullable), `a_domicilio` (boolean), `direccion` (string, nullable),
  `servicio_ajeno` (boolean), `recargo_servicio_ajeno` (decimal, nullable),
  `precio_total` (decimal, nullable) y `duracion_total` (int, nullable). El
  índice `(fecha, hora_inicio)` se reemplaza por `(profesional_id, fecha,
  hora_inicio)` — sigue siendo un índice de soporte de consulta, no un
  `UNIQUE`: un turno cancelado no debe impedir reservar el mismo horario de
  nuevo, así que la exclusividad real sigue validándose en la transacción de
  la capa de servicios (igual que antes de esta ampliación).

### 9.2. Entidades nuevas

- **`profesional_especialidad`**: qué categorías atiende cada profesional
  (`usuario_id`, `categoria`). Una profesional puede tener una o las dos
  (caso real: Doris Miranda, manicurista y lashista).
- **`profesional_servicio`**: qué servicios del catálogo ofrece cada
  profesional (no todas ofrecen lo mismo).
- **`combos`**: agrupa varios servicios en un turno con duración fija (120
  minutos) y precio propio (suma de sus servicios menos 20 %, calculado y
  guardado, no derivado en cada consulta — mismo principio que
  `turnos.precio_servicio`). Columnas: `id`, `nombre`, `precio`,
  `duracion_minutos`, `activo`, `creado_por` (FK a `usuarios`).
- **`combo_servicio`**: qué servicios incluye cada combo.
- **`turno_servicio`**: adicionales de un turno (nail art, piedrería,
  retirado, a domicilio, etc.), con el precio de cada uno al momento de la
  reserva. El servicio principal sigue en `turnos.servicio_id`/
  `precio_servicio`, no se duplica aquí. Nueva columna `profesional_id` (FK a
  `usuarios`, nullable): qué profesional hizo ese servicio puntual —
  necesario para un combo mixto (ver sección 9.1), donde dos profesionales
  atienden categorías distintas de un mismo turno y no entran en la única FK
  `turnos.profesional_id`; para un adicional de un servicio suelto o un combo
  de una sola categoría, coincide con `turnos.profesional_id`.

### 9.3. Nota de migración: `turnos.profesional_id` nullable

A diferencia de las demás columnas nuevas obligatorias en la práctica,
`turnos.profesional_id` queda **nullable a nivel de esquema**: cuando corre la
migración todavía no existe ninguna fila con rol `profesional` a la cual
asignarle los turnos que ya existan en una base de desarrollo (se siembran en
la tarea siguiente del plan de la ampliación). Es el mismo patrón que
`docs/requerimientos.md` ya documenta para "una única administradora por
instalación" (sección 4.1 de este documento): una regla de negocio que no se
garantiza con una restricción de base de datos sino con la aplicación (todo
turno nuevo lo exige en la validación del controlador) y, en este caso
puntual, con el seeder de profesionales que completa los turnos viejos.

### 9.4. Diagrama entidad-relación actualizado

```mermaid
erDiagram
    USUARIOS ||--o{ DISPONIBILIDADES : "define (rol profesional)"
    USUARIOS ||--o{ TURNOS : "reserva (rol clienta)"
    USUARIOS ||--o{ TURNOS : "atiende (rol profesional)"
    USUARIOS ||--o{ PROFESIONAL_ESPECIALIDAD : "tiene"
    USUARIOS }o--o{ SERVICIOS : "ofrece (profesional_servicio)"
    SERVICIOS ||--o{ TURNOS : "se presta en (principal)"
    SERVICIOS }o--o{ TURNOS : "se suma a (turno_servicio, adicional)"
    COMBOS }o--o{ SERVICIOS : "incluye (combo_servicio)"
    COMBOS ||--o{ TURNOS : "se reserva en"

    USUARIOS {
        bigint id PK
        string nombre
        string apellido
        string email UK
        string telefono
        string password
        enum rol
        boolean activo
        timestamp created_at
        timestamp updated_at
    }

    PROFESIONAL_ESPECIALIDAD {
        bigint id PK
        bigint usuario_id FK
        enum categoria
    }

    DISPONIBILIDADES {
        bigint id PK
        bigint profesional_id FK
        enum dia_semana
        enum categoria
        boolean permite_combo_mixto
        boolean solo_combos
        time hora_inicio
        time hora_fin
    }

    SERVICIOS {
        bigint id PK
        string nombre UK
        enum categoria
        int duracion_min
        int duracion_max
        boolean es_adicional
        decimal precio
        boolean activo
    }

    COMBOS {
        bigint id PK
        string nombre UK
        decimal precio
        int duracion_minutos
        boolean activo
        bigint creado_por FK
    }

    TURNOS {
        bigint id PK
        bigint clienta_id FK
        bigint profesional_id FK
        bigint servicio_id FK
        bigint combo_id FK
        date fecha
        time hora_inicio
        time hora_fin
        decimal precio_servicio
        boolean a_domicilio
        string direccion
        boolean servicio_ajeno
        decimal recargo_servicio_ajeno
        decimal precio_total
        int duracion_total
        enum estado
        string motivo_cancelacion
    }

    USUARIOS ||--o{ MENSAJES : "escribe"

    MENSAJES {
        bigint id PK
        bigint usuario_id FK
        text texto
        timestamp created_at
        timestamp updated_at
    }
```

### 9.5. Chat interno (Sprint 6)

Chat entre administradora y profesionales para acordar combos y precios
antes de cargarlos — un único grupo, sin conversaciones privadas entre dos
personas; una clienta no tiene acceso (RF-CH01).

- **`mensajes`** (nueva): `usuario_id` (FK a `usuarios`, quien escribe),
  `texto`, timestamps. El chat no modifica precios ni combos directamente —
  son datos de referencia que la administradora lee y carga a mano después.
- **`usuarios`**: nueva columna `chat_visto_en` (timestamp, nullable) —
  cuándo vio esta usuaria el chat por última vez, para el indicador de
  mensajes no leídos (RF-CH02). `null` significa que nunca lo visitó.

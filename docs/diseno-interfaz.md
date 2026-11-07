# Diseño de la interfaz

Wireframes de las vistas principales y mapa de navegación por rol, exigidos para
el Sprint 2 (Acta Acuerdo, punto 1.7; Dispositivo, Sección 11). Cada pantalla se
corresponde 1 a 1 con un componente Inertia de `resources/js/Pages/` y con una
ruta de [`diseno-api.md`](./diseno-api.md); los datos que muestra cada wireframe
provienen de las entidades definidas en
[`03_modelo_de_datos.md`](./03_modelo_de_datos.md) y cubren los requerimientos de
[`requerimientos.md`](./requerimientos.md). Los wireframes son de baja fidelidad
(estructura y contenido, no estilo visual final): el estilo se resuelve con
Tailwind CSS al implementar (ver [`stack.md`](./stack.md)).

**Nota (Sprint 6, ampliación multi-profesional)**: se agrega un tercer rol,
Profesional, que atiende turnos con su propia agenda (antes lo hacía la
administradora). El mapa de navegación y la sección 3 se actualizan a
continuación (sección 3.6) sin rehacer el diagrama original completo.

## 1. Mapa de navegación por rol

```mermaid
flowchart TD
    Start([Visitante sin sesión]) --> Login[Login]
    Start --> Registro[Registro<br/>RF-01]

    Registro -->|cuenta creada, sesión iniciada| Catalogo
    Login -->|rol = clienta| Catalogo[Catálogo de servicios<br/>RF-07]
    Login -->|rol = administradora| Agenda[Agenda<br/>RF-14]
    Login -->|rol = profesional| AgendaPropia[Agenda propia<br/>RF-P01]

    subgraph Clienta [Navegación — Clienta]
        Catalogo -->|elige servicio y profesional| Horarios[Horarios disponibles<br/>RF-09, RF-R01 a RF-R03]
        Horarios -->|elige horario y confirma| Reserva{Reserva creada<br/>RF-10}
        Reserva --> MisTurnos[Mis turnos<br/>RF-16]
        Catalogo --> MisTurnos
        MisTurnos -->|dentro de la anticipación mínima| Reprogramar[Reprogramar turno<br/>RF-11]
        MisTurnos -->|dentro de la anticipación mínima| Cancelar[Cancelar turno<br/>RF-12]
        Reprogramar --> MisTurnos
        Cancelar --> MisTurnos
    end

    subgraph Administradora [Navegación — Administradora]
        Agenda -->|confirmar / atender / cancelar turno| Agenda
        Agenda --> Profesionales[Gestión de profesionales<br/>RF-M01 a RF-M05]
        Agenda --> Servicios[Gestión de servicios<br/>RF-04 a RF-06, RF-S01]
        Agenda --> Disponibilidad[Disponibilidad horaria<br/>RF-08]
        Agenda --> Clientas[Listado de clientas<br/>RF-15]
        Clientas -->|ver historial| HistorialClienta[Historial de la clienta<br/>RF-15]
        Agenda --> Resumen[Resumen de actividad<br/>RF-17, RF-A02]
    end

    subgraph Profesional [Navegación — Profesional]
        AgendaPropia -->|confirmar / atender / cancelar / reprogramar turno propio| AgendaPropia
    end

    MisTurnos -.->|Cerrar sesión, RF-03| Login
    Agenda -.->|Cerrar sesión, RF-03| Login
    AgendaPropia -.->|Cerrar sesión, RF-03| Login
```

El menú de navegación (layout compartido, ver `resources/js/Layouts/` en
`04_arquitectura.md`, sección 4) se adapta al rol de la sesión: una clienta nunca
ve las opciones de "Gestión de servicios", "Disponibilidad", "Clientas" ni
"Resumen de actividad" en su menú, y una administradora no ve "Catálogo" ni "Mis
turnos" con ese alcance (ella opera turnos de todas las clientas desde la
Agenda). Como se aclara en `04_arquitectura.md` (sección 5), esto es una ayuda de
experiencia de uso, no una barrera de seguridad: la autorización real se valida
siempre en el servidor.

## 2. Wireframes — Clienta

### 2.1. Login / Registro (`Auth/Login`, `Auth/Registro`)

```
+--------------------------------------------------+
|                    TurnoFácil                     |
|                                                    |
|   [ Email                                    ]    |
|   [ Contraseña                               ]    |
|                                                    |
|              ( Iniciar sesión )                   |
|                                                    |
|   ¿No tenés cuenta? Registrate                    |
+--------------------------------------------------+

+--------------------------------------------------+
|              Crear cuenta — TurnoFácil            |
|                                                    |
|   [ Nombre           ]  [ Apellido           ]    |
|   [ Email                                    ]    |
|   [ Teléfono (opcional)                      ]    |
|   [ Contraseña                               ]    |
|                                                    |
|                ( Registrarme )                    |
|                                                    |
|   ¿Ya tenés cuenta? Iniciar sesión                |
+--------------------------------------------------+
```
RF-01, RF-02. Errores de validación (email duplicado, contraseña corta,
credenciales inválidas) se muestran debajo del campo correspondiente.

### 2.2. Catálogo de servicios (`Catalogo/Index`)

```
+--------------------------------------------------+
| TurnoFácil   [Catálogo] [Mis turnos]   [Salir]    |  <- menú clienta
+--------------------------------------------------+
| Servicios disponibles                             |
|                                                    |
|  +----------------------+  +--------------------+ |
|  | Esmaltado semiperm.   |  | Manicura clásica   | |
|  | 45 min · $8.000       |  | 30 min · $5.000    | |
|  |     ( Reservar )      |  |    ( Reservar )    | |
|  +----------------------+  +--------------------+ |
|                                                    |
|  (solo se listan servicios activos — RF-07)       |
+--------------------------------------------------+
```
RF-07. El botón "Reservar" navega a los horarios disponibles del servicio
elegido (RF-09).

### 2.3. Horarios disponibles / Reserva (`Reserva/Horarios`)

```
+--------------------------------------------------+
| TurnoFácil   [Catálogo] [Mis turnos]   [Salir]    |
+--------------------------------------------------+
| Reservar: Esmaltado semipermanente (45 min)       |
|                                                    |
|  Fecha: [ 18/09/2026 ▾ ]                          |
|                                                    |
|  Horarios disponibles ese día:                    |
|   ( 09:00 )  ( 10:00 )  ( 14:30 )  ( 16:00 )      |
|                                                    |
|  (los horarios ocupados o fuera de la              |
|   disponibilidad configurada no se muestran)      |
|                                                    |
|                ( Confirmar reserva )              |
+--------------------------------------------------+
```
RF-09, RF-10. Si el horario elegido deja de estar disponible entre que se
muestra y se confirma (control de concurrencia), se informa el error y se
recalculan los horarios.

### 2.4. Mis turnos (`Turnos/Historial`)

```
+--------------------------------------------------+
| TurnoFácil   [Catálogo] [Mis turnos]   [Salir]    |
+--------------------------------------------------+
| Mis turnos                                        |
|                                                    |
|  18/09/2026 09:00 · Esmaltado semiperm. · Pendiente|
|      ( Reprogramar )   ( Cancelar )               |
|                                                    |
|  10/09/2026 16:00 · Manicura clásica  · Atendido  |
|                                                    |
|  05/09/2026 10:00 · Esmaltado semiperm. · Cancelado|
|                                                    |
|  (de más reciente a más antiguo — RF-16)          |
+--------------------------------------------------+
```
RF-16. Las acciones "Reprogramar"/"Cancelar" (RF-11, RF-12) solo aparecen sobre
turnos propios en estado `pendiente` o `confirmado`, y se deshabilitan (con
mensaje explicativo) si ya no queda la anticipación mínima de 2 horas.

## 3. Wireframes — Administradora

### 3.1. Agenda (`Admin/Agenda/Index`)

```
+--------------------------------------------------+
| TurnoFácil [Agenda][Servicios][Disponibilidad]    |
|            [Clientas][Resumen]         [Salir]    |  <- menú administradora
+--------------------------------------------------+
| Profesional: [ Todas ▾ ]                          |  <- filtro, Sprint 6
| Agenda — semana del 14/09 al 20/09                |
|                                                    |
|  Lunes 14/09                                      |
|   09:00  María Gómez · Manicura clásica · Cynthia ·Confirmado|
|              ( Atender )        ( Cancelar )      |
|   10:00  Ana Ruiz · Esmaltado semiperm. · Doris · Pendiente|
|              ( Confirmar )      ( Cancelar )      |
|                                                    |
|  Martes 15/09                                     |
|   14:30  Lucía Paz · Manicura clásica · Cynthia · Cancelado |
|   (turno cancelado: se muestra tachado, no oculto)|
+--------------------------------------------------+
```
RF-13, RF-14, RF-A01, RF-A03. Los botones de acción cambian según el estado
del turno (`pendiente → confirmado → atendido`, o `→ cancelado`),
respetando la máquina de estados de `03_modelo_de_datos.md` (sección 5). El
filtro "Profesional" (Sprint 6) acota la lista a los turnos de una sola —
incluidos los de un combo mixto donde atiende la otra categoría (RF-C06).

### 3.2. Gestión de servicios (`Admin/Servicios/Index`)

```
+--------------------------------------------------+
| TurnoFácil [Agenda][Servicios][Disponibilidad]    |
|            [Clientas][Resumen]         [Salir]    |
+--------------------------------------------------+
| Servicios                          ( + Nuevo )    |
|                                                    |
|  Esmaltado semipermanente · 45 min · $8.000       |
|              ( Editar )        ( Dar de baja )    |
|  Manicura clásica · 30 min · $5.000               |
|              ( Editar )        ( Dar de baja )    |
|  ---------------------------------------------    |
|  Inactivos                                        |
|  Pedicura spa · 60 min · $9.000  (de baja)        |
+--------------------------------------------------+
```
RF-04, RF-05, RF-06. "Dar de baja" es siempre lógica (`activo = false`); un
servicio inactivo se lista aparte y no aparece en el catálogo de la clienta.

### 3.3. Disponibilidad horaria (`Admin/Disponibilidad/Index`)

```
+--------------------------------------------------+
| TurnoFácil [Agenda][Servicios][Disponibilidad]    |
|            [Clientas][Resumen]         [Salir]    |
+--------------------------------------------------+
| Disponibilidad horaria             ( + Franja )   |
|                                                    |
|  Lunes     09:00 - 13:00        ( Eliminar )      |
|  Lunes     14:00 - 18:00        ( Eliminar )      |
|  Miércoles 09:00 - 18:00        ( Eliminar )      |
|  Viernes   09:00 - 13:00        ( Eliminar )      |
+--------------------------------------------------+
```
RF-08. Al agregar una franja, se rechaza si se superpone con otra ya cargada
para el mismo día.

### 3.4. Clientas e historial (`Admin/Clientas/Index`, `Admin/Clientas/Historial`)

```
+--------------------------------------------------+
| TurnoFácil [Agenda][Servicios][Disponibilidad]    |
|            [Clientas][Resumen]         [Salir]    |
+--------------------------------------------------+
| Clientas                                          |
|                                                    |
|  María Gómez · maria@mail.com     ( Ver historial)|
|  Ana Ruiz · ana@mail.com          ( Ver historial)|
+--------------------------------------------------+

+--------------------------------------------------+
| Historial de María Gómez                          |
|                                                    |
|  14/09/2026 09:00 · Manicura clásica  · Confirmado|
|  01/09/2026 10:00 · Esmaltado semiperm. · Atendido|
|  20/08/2026 09:00 · Manicura clásica  · Cancelado |
+--------------------------------------------------+
```
RF-15. El historial incluye turnos en cualquier estado, de más reciente a más
antiguo.

### 3.5. Resumen de actividad (`Admin/Resumen/Index`)

```
+--------------------------------------------------+
| TurnoFácil [Agenda][Servicios][Disponibilidad]    |
|            [Clientas][Resumen]         [Salir]    |
+--------------------------------------------------+
| Resumen de actividad                              |
|  Rango: [ 01/09/2026 ] a [ 16/09/2026 ]           |
|                                                    |
|  Turnos por estado:                               |
|    Pendiente: 3   Confirmado: 5   Atendido: 20    |
|    Cancelado: 2                                   |
|                                                    |
|  Servicios más solicitados:                       |
|    1. Esmaltado semipermanente (14)               |
|    2. Manicura clásica (9)                        |
|                                                    |
|  Ingreso estimado del período: $164.000           |
|  (suma de precio_total de turnos "atendido")      |
|                                                    |
|  Por profesional (Sprint 6):                      |
|    Cynthia Miranda: 12 turnos · $96.000           |
|    Doris Miranda: 10 turnos · $68.000             |
+--------------------------------------------------+
```
RF-17, RF-A02. El ingreso estimado solo suma turnos en estado `atendido`,
como se define en `03_modelo_de_datos.md` y `diseno-api.md`. El desglose
por profesional cuenta un combo mixto para las dos (RF-C06), no solo para
la que quedó como `turnos.profesional_id`.

### 3.6. Profesionales (`Admin/Profesionales/Index`, `Crear`, `Editar` — Sprint 6)

```
+--------------------------------------------------+
| TurnoFácil [Profesionales][Agenda][Clientas]      |
|                              [Resumen]  [Salir]   |
+--------------------------------------------------+
| Profesionales                    [Nueva profesional] |
|                                                    |
|  Cynthia Miranda — cynthia@turnofacil.test        |
|  Uñas                           [Editar][Dar de baja] |
|                                                    |
|  Doris Miranda — doris@turnofacil.test            |
|  Uñas · Pestañas y cejas        [Editar][Dar de baja] |
|                                                    |
|  Lelia Paz (dada de baja) — lelia@turnofacil.test |
|  Uñas                                    [Editar] |
+--------------------------------------------------+
```
RF-M01 a RF-M05. El formulario de alta/edición pide nombre, apellido, email,
contraseña inicial (solo en el alta), especialidades (uñas / pestañas y
cejas) y los servicios del catálogo que ofrece, agrupados por categoría. Una
profesional dada de baja (`activo = false`) se sigue listando (atenuada, sin
botón de baja) para no perder su historial, pero no aparece al elegir
profesional en la reserva (RF-M04).

### 3.7. Combos (`Combos/Index`, `Crear`, `Editar` — Sprint 6)

```
+--------------------------------------------------+
| TurnoFácil [Profesionales][Combos][Agenda][...]   |
+--------------------------------------------------+
| Combos                              [Nuevo combo] |
|                                                    |
|  Manos y pestañas - Soft gel + Lifting            |
|  120 min · $44.000                 [Editar][Baja] |
+--------------------------------------------------+
```
RF-C01, RF-C02. El formulario pide nombre y los servicios (checkboxes
agrupados por categoría, mínimo 2); el precio (suma menos 20 %) y la
duración (120 min fija) los calcula el servidor, se muestran como vista
previa informativa. Accesible también para las profesionales (RF-C01), no
solo para la administradora. La clienta ve los combos activos en el mismo
catálogo que los servicios sueltos (`Servicios/Catalogo`), con su propio
flujo de horarios (`Reserva/HorariosCombo`, análogo a `Reserva/Horarios`
pero sin adicionales/a domicilio/servicio ajeno, que no están previstos
para combos).

## 4. Wireframes — Profesional (Sprint 6)

### 4.1. Agenda propia (`Profesional/Agenda/Index`)

```
+--------------------------------------------------+
| TurnoFácil [Mi agenda][Combos][Chat (2)]  [Salir] |  <- menú profesional
+--------------------------------------------------+
| Mi agenda — semana del 14/09 al 20/09             |
|                                                    |
|  Lunes 14/09                                      |
|   08:00  Ana Ruiz · Combo mixto · Confirmado      |
|          Adicionales: (ninguno, es un combo)      |
|              ( Atender )        ( Cancelar )      |
|   10:00  Lucía Paz · Semipermanente · Pendiente   |
|          Adicionales: Nail art · A domicilio: Sí  |
|              ( Confirmar )      ( Cancelar )      |
+--------------------------------------------------+
```
RF-P01, RF-P03. Mismo contrato que la Agenda de la administradora
(sección 3.1), acotada a los turnos propios — incluidos los de un combo
mixto donde esta profesional atiende la otra categoría (RF-C06), aunque
`turnos.profesional_id` guarde a la compañera. El detalle de cada turno
(combo o servicio, adicionales, a domicilio, precio) está siempre visible,
sin una pantalla aparte.

### 4.2. Reprogramar turno propio (`Profesional/Turnos/Reprogramar`)

```
+--------------------------------------------------+
| TurnoFácil [Mi agenda][Combos][Chat]      [Salir] |
+--------------------------------------------------+
| Reprogramar turno — Lucía Paz · Semipermanente    |
| actualmente 14/09 a las 10:00 hs                  |
|                                                    |
| Nueva fecha: [ 21/09 ▾ ]                          |
|                                                    |
|  ( 09:00 )  ( 09:30 )  ( 10:00 )                  |
|  ( 10:30 )  ( 11:00 )                             |
|                                                    |
|      [ Confirmar nuevo horario de las 10:30 hs ]  |
+--------------------------------------------------+
```
RF-P02. Mismo contrato que `Admin/Turnos/Reprogramar` (sin la anticipación
mínima de 2 horas que sí exige RF-11 a la propia clienta); respeta la
lógica de combo mixto si el turno lo es (horario libre en las dos agendas
a la vez).

### 4.3. Chat interno (`Chat/Index` — compartido con la administradora)

```
+--------------------------------------------------+
| TurnoFácil [Mi agenda][Combos][Chat (2)]  [Salir] |
+--------------------------------------------------+
| Chat interno                                      |
|                                                    |
|  Johanna Miranda (administradora) · 09:15         |
|  ¿Cargamos el combo de lifting + laminado?        |
|                                                    |
|  Cynthia Miranda (profesional) · 09:20            |
|  Sí, dale                                         |
|                                                    |
| [ Escribir un mensaje...                       ]  |
|                            [ Enviar ]             |
+--------------------------------------------------+
```
RF-CH01, RF-CH02. Un único grupo, visible para administradora y
profesionales (nunca para una clienta); la insignia junto a "Chat" en el
menú muestra los mensajes de otras personas posteriores a la última
visita, y se reinicia al entrar a esta pantalla.

## 5. Componentes reutilizables entre vistas

Conforme a la estructura de carpetas de `04_arquitectura.md` (sección 4,
`resources/js/Components/`), estos elementos se repiten entre wireframes y se
implementan como componentes Vue reutilizables, sin lógica de datos propia
(reciben todo por props):

| Componente | Dónde se usa |
|---|---|
| Tarjeta de servicio (nombre, duración, precio, acción) | Catálogo (2.2), Gestión de servicios (3.2) |
| Selector de horario | Reserva (2.3) |
| Fila de turno (fecha, clienta u servicio, estado, acciones) | Mis turnos (2.4), Agenda (3.1), Historial de clienta (3.4) |
| Insignia de estado (`pendiente`/`confirmado`/`atendido`/`cancelado`) | Mis turnos, Agenda, Historial de clienta |
| Menú de navegación por rol (Layout) | Todas las vistas autenticadas |

## 6. Trazabilidad a los requerimientos

| Vista | RF que cubre |
|---|---|
| Login / Registro | RF-01, RF-02, RF-03 |
| Catálogo de servicios | RF-07 |
| Horarios disponibles / Reserva | RF-09, RF-10 |
| Mis turnos | RF-11, RF-12, RF-16 |
| Agenda (administradora) | RF-13, RF-14 |
| Gestión de servicios | RF-04, RF-05, RF-06 |
| Disponibilidad horaria | RF-08 |
| Clientas e historial | RF-15 |
| Resumen de actividad | RF-17 |
| Profesionales (Sprint 6) | RF-M01 a RF-M05 |
| Combos (Sprint 6) | RF-C01 a RF-C06 |
| Agenda propia / reprogramar (profesional, Sprint 6) | RF-P01 a RF-P04 |
| Chat interno (Sprint 6) | RF-CH01, RF-CH02 |

## 7. Próximos pasos

Estos wireframes son la base de los componentes `.vue` de `resources/js/Pages/`
que se implementarán a partir del Sprint 3, y del maquetado visual con Tailwind
CSS (`stack.md`). El detalle de accesibilidad y responsividad (RNF-05,
`requerimientos.md`) se resuelve al implementar cada componente, no a nivel de
wireframe.

# Sprint 3 — Rutas

Tabla completa de rutas HTTP definidas en `backend/routes/web.php` al cierre del
Sprint 3. El detalle de qué hace cada acción de controller está en
[`sprint3_controladores.md`](./sprint3_controladores.md).

| Método | Ruta | Nombre | Controller@acción | Middleware | Rol requerido |
|---|---|---|---|---|---|
| GET | `/` | — | closure (renderiza `Welcome`) | — | Ninguno |
| GET | `/registro` | `registro` | `RegisteredUserController@create` | `guest` | No autenticada |
| POST | `/registro` | — | `RegisteredUserController@store` | `guest` | No autenticada |
| GET | `/login` | `login` | `AuthenticatedSessionController@create` | `guest` | No autenticada |
| POST | `/login` | — | `AuthenticatedSessionController@store` | `guest` | No autenticada |
| POST | `/logout` | `logout` | `AuthenticatedSessionController@destroy` | `auth` | Cualquier usuaria autenticada |
| GET | `/servicios` | `servicios.index` | `ServicioController@index` | `auth` | Cualquier usuaria autenticada |
| GET | `/servicios/nuevo` | `servicios.create` | `ServicioController@create` | `auth`, `administradora` | Administradora |
| POST | `/servicios` | `servicios.store` | `ServicioController@store` | `auth`, `administradora` | Administradora |
| GET | `/servicios/{servicio}/editar` | `servicios.edit` | `ServicioController@edit` | `auth`, `administradora` | Administradora |
| PUT | `/servicios/{servicio}` | `servicios.update` | `ServicioController@update` | `auth`, `administradora` | Administradora |
| DELETE | `/servicios/{servicio}` | `servicios.destroy` | `ServicioController@destroy` | `auth`, `administradora` | Administradora |
| GET | `/disponibilidad` | `disponibilidad.index` | `DisponibilidadController@index` | `auth`, `administradora` | Administradora |
| POST | `/disponibilidad` | `disponibilidad.store` | `DisponibilidadController@store` | `auth`, `administradora` | Administradora |
| DELETE | `/disponibilidad/{disponibilidad}` | `disponibilidad.destroy` | `DisponibilidadController@destroy` | `auth`, `administradora` | Administradora |

## Notas

- Las rutas `{servicio}` y `{disponibilidad}` usan *route model binding*
  implícito de Laravel: el parámetro se resuelve directamente al modelo
  Eloquent correspondiente por su clave primaria.
- `servicios.index` (el catálogo) es la única ruta de gestión que **no** exige
  rol `administradora` — la consultan también las clientas para elegir qué
  reservar (RF-07).
- No hay, todavía, ninguna ruta para `Turno` (alta, reprogramación, cancelación,
  listado): el modelo y la migración existen (ver `sprint3_migraciones.md`), pero
  la implementación de esos endpoints corresponde a RF-09 a RF-16, planificados
  para los Sprints 4 y 5.
- Tampoco hay, todavía, ninguna ruta para que la administradora liste o
  gestione clientas — la única interacción actual con `Usuario` del lado
  clienta es el autorregistro (`POST /registro`).
- El middleware `guest` (de Laravel) impide que una usuaria ya autenticada
  vuelva a acceder a `/registro` o `/login`; el middleware `auth` exige sesión
  activa; el middleware `administradora`
  (`App\Http\Middleware\EnsureUserIsAdministradora`) exige además
  `rol === Rol::Administradora`.

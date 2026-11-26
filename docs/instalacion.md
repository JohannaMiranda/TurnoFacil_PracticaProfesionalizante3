# Instalación y despliegue

Procedimiento de instalación reproducible en un entorno limpio, exigido por
RNF-09 ([`requerimientos.md`](./requerimientos.md)): "la aplicación puede
levantarse en un entorno limpio siguiendo `docs/instalacion.md`, sin pasos no
documentados", con un tiempo objetivo de instalación reproducible ≤ 15 minutos.
Los requisitos de software y las versiones exactas están justificados en
[`stack.md`](./stack.md); este documento se limita a los pasos concretos para
instalar el proyecto en desarrollo local y para desplegarlo en el servidor de
producción.

## 1. Alcance y estado actual de este documento

Desde el Sprint 3, el proyecto ya incluye las migraciones y los seeders
propios de TurnoFácil (`usuarios`, `servicios`, `disponibilidades`, `turnos`),
con la cuenta de administradora sembrada desde variables de entorno y datos de
ejemplo de catálogo/disponibilidad (ver `decisiones.md`). Los pasos de esta
guía instalan y levantan el proyecto de forma reproducible; a medida que
avance la implementación del resto del backlog
([`backlog-y-planificacion.md`](./backlog-y-planificacion.md)), este documento
se actualiza.

## 2. Requisitos previos

Ver el detalle completo (versiones y justificación) en `stack.md`, sección 5:

- PHP 8.3 o superior, con la extensión `pdo_sqlite` habilitada (viene incluida
  en la mayoría de las distribuciones de PHP).
- Composer 2.x.
- Node.js 24.x (LTS) y npm (se instala junto con Node).
- Git.

No se necesita instalar un servidor de base de datos aparte para desarrollo
local: SQLite se maneja como un único archivo, sin proceso de servidor.

## 3. Instalación en entorno local (desarrollo, SQLite)

Desde la raíz del repositorio:

```bash
# 1. Clonar el repositorio y ubicarse en la carpeta del backend
git clone <url-del-repositorio>
cd TurnoFacil_PracticaProfesionalizante3/backend

# 2. Instalar las dependencias de PHP
composer install

# 3. Copiar las variables de entorno de ejemplo
cp .env.example .env

# 4. Generar la clave de la aplicación (APP_KEY)
php artisan key:generate

# 5. Completar ADMIN_EMAIL y ADMIN_PASSWORD en .env (email real, no de ejemplo:
#    ver roles-y-permisos.md) — el seeder de la administradora falla sin esto.

# 6. Crear el archivo de base de datos SQLite (DB_CONNECTION=sqlite por defecto en .env)
touch database/database.sqlite
# En PowerShell (Windows), si no se cuenta con `touch`:
#   New-Item -ItemType File -Path database/database.sqlite -Force

# 7. Ejecutar las migraciones y los seeders (usuarios, servicios, disponibilidad)
php artisan migrate --seed

# 8. Instalar las dependencias de frontend
npm install

# 9. Compilar los assets de frontend
npm run build

# 10. Levantar el servidor de desarrollo
php artisan serve
```

La aplicación queda disponible en `http://localhost:8000`.

**Atajo equivalente**: los pasos 2 a 4, 7 (sin seed) y 8 a 9 están agrupados en
el script `composer run setup` (definido en `backend/composer.json`); igual hay
que completar `ADMIN_EMAIL`/`ADMIN_PASSWORD` (paso 5) y crear el archivo
`database/database.sqlite` (paso 6) antes de correrlo, si no existe.

**Desarrollo con recarga en caliente**: en lugar de `npm run build` (paso 8) y
`php artisan serve` (paso 9) por separado, `composer run dev` levanta el
servidor de la aplicación junto con Vite en modo desarrollo (recarga en
caliente de los assets al guardar un archivo `.vue`).

## 4. Verificación de la instalación

- Visitar `http://localhost:8000` y confirmar que la página carga sin errores.
- Correr la suite de tests: `php artisan test` (o `composer run test`), y
  confirmar que no hay fallos.

Con esto, la instalación en un entorno nuevo debería completarse dentro de los
15 minutos exigidos por RNF-09 (tiempo de descarga de dependencias aparte,
según la conexión a internet disponible).

## 5. Variables de entorno relevantes

| Variable | Valor por defecto (`.env.example`) | Uso |
|---|---|---|
| `APP_KEY` | *(vacío, se completa con `key:generate`)* | Clave de cifrado de la aplicación; obligatoria. |
| `APP_URL` | `http://localhost:8000` | URL base usada para generar enlaces absolutos. |
| `APP_TIMEZONE` | `America/Argentina/Buenos_Aires` | Zona horaria del negocio: "hoy", los horarios ya pasados y las fechas guardadas se interpretan en hora argentina. No cambiarla a `UTC`. |
| `DB_CONNECTION` | `sqlite` | Motor de base de datos activo (`sqlite` en desarrollo, `mysql` en producción — ver sección 6). |
| `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Comentadas (no se usan con `sqlite`) | Se completan solo al cambiar `DB_CONNECTION` a `mysql`. |
| `SESSION_DRIVER` | `database` | Persistencia de sesión (autenticación, RF-02/RF-03). |
| `ADMIN_EMAIL` / `ADMIN_PASSWORD` | *(vacías, a completar)* | Credenciales de la única cuenta con rol administradora, sembrada por `AdministradoraSeeder`; el email debe ser real (no de ejemplo) para que RF-18 sea funcional. Sin estas variables, el seed falla. |
| `SIMULAR_FECHA` | `false` | Solo para la presentación: muestra la barra de fecha y hora simuladas (ver [`fecha-simulada.md`](./fecha-simulada.md)). **Nunca en `true` en producción.** |

## 6. Despliegue en producción (servidor del docente, Docker)

El despliegue de producción se realiza en el servidor Linux del docente,
mediante Docker, según lo documentado en detalle en
[`08_despliegue_docker_servidor_docente.md`](./08_despliegue_docker_servidor_docente.md):
acceso por SSH con el usuario `miranda`, publicación exclusiva en el puerto
`8084`, contenedor Docker exclusivo del proyecto, y `DB_CONNECTION=mysql`
contra el contenedor `db` (en lugar de `sqlite`).

El `Dockerfile` y el `docker-compose.yml` de la raíz del repositorio ya están
implementados (Sprint 6). Procedimiento en el servidor:

```bash
# 1. Conectarse por SSH con el usuario asignado (host y puerto de SSH, según
#    lo indicado por el docente)
ssh miranda@<host-del-servidor>

# 2. Obtener el código
git clone <url-del-repositorio> && cd TurnoFacil_PracticaProfesionalizante3
#    (si ya está clonado: git pull)

# 3. Crear el .env de la raíz (junto a docker-compose.yml) y completarlo
cp .env.example .env
#    - APP_URL: http://<host-del-servidor>:8084
#    - DB_PASSWORD y DB_ROOT_PASSWORD: contraseñas de MySQL
#    - ADMIN_EMAIL y ADMIN_PASSWORD: cuenta de la administradora (email real)
#    - PROFESIONAL_<CYNTHIA|DORIS|LELIA>_EMAIL y _PASSWORD: cuentas de las
#      profesionales (emails reales); sin ellas el seed falla
#    - SIMULAR_FECHA: false, salvo durante la presentación

# 4. Generar APP_KEY y pegarla en el .env
docker compose run --rm --no-deps app php artisan key:generate --show

# 5. Construir y levantar los contenedores (app y db)
docker compose build
docker compose up -d

# 6. Migrar y sembrar los datos iniciales (la primera vez)
docker compose exec app php artisan migrate --force --seed
```

En los redeploys siguientes alcanza con `git pull`, `docker compose build`,
`docker compose up -d` y `docker compose exec app php artisan migrate --force`
(sin `--seed`, para no volver a sembrar datos ya cargados).

Verificación: `docker compose ps` debe mostrar `turnofacil_app` y
`turnofacil_db` en ejecución, y `http://<host-del-servidor>:8084` debe cargar
la página de inicio. Si algo falla, `docker compose logs app` muestra el error.

Notas del despliegue real en el servidor del docente (14 al 15/11/2026):

- **Espacio:** el disco de Docker de la cuenta es de ~1,5 GB (no 2 GB), y las
  imagenes `mysql:8.0` + `app` ya ocupan ~1,3 GB. Por eso `docker-compose.yml`
  reduce el redo log de MySQL (`--innodb-redo-log-capacity=8388608`); con el
  valor por defecto no llega a inicializar ("no space left on device"). Tras
  construir la imagen conviene liberar el cache con `docker builder prune -af`
  (ocupa ~900 MB) antes de bajar `mysql:8.0`.
- **Docker rootless:** si ningun contenedor arranca ("unable to apply cgroup
  configuration ... interactive authentication"), crear
  `~/.config/docker/daemon.json` con
  `{"exec-opts":["native.cgroupdriver=cgroupfs"]}` y correr
  `systemctl --user restart docker`.
- **Comandos con `docker compose run`:** el `entrypoint.sh` ahora ejecuta el
  comando recibido; antes siempre levantaba nginx y el comando quedaba colgado.

Detalle de la estructura de los contenedores, la cuota de espacio (2 GB por
alumno) y las decisiones tomadas: `08_despliegue_docker_servidor_docente.md`.

## 7. Problemas comunes

- **Error de permisos en `storage/` o `bootstrap/cache/`**: el usuario que
  ejecuta PHP necesita permisos de escritura sobre esas carpetas; en Linux,
  `chmod -R 775 storage bootstrap/cache` (o el usuario correcto vía `chown`).
- **`could not find driver` al migrar**: falta habilitar la extensión
  `pdo_sqlite` (desarrollo) o `pdo_mysql` (producción) en la instalación de PHP.
- **Los assets de frontend no se ven actualizados**: correr `npm run build`
  nuevamente, o usar `composer run dev` durante el desarrollo activo para que
  se recompilen automáticamente.

## 8. Próximos pasos

Este documento se actualizará junto con el resto de la implementación de los
Sprints 3 a 6 (`backlog-y-planificacion.md`): los pasos reales de build/deploy
con Docker, y cualquier variable de entorno nueva que se agregue. Los cambios relevantes se registran
también en [`docs/decisiones.md`](./decisiones.md).

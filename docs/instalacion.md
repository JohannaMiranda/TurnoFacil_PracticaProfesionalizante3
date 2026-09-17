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

Al momento de esta redacción (cierre del Sprint 2), la rama `master` todavía
contiene únicamente el esqueleto base de Laravel: **sin** Inertia/Vue cableados
(ese trabajo vive en la rama `feat/wire-inertia-vue`, sin fusionar) y **sin**
las migraciones ni los seeders propios de TurnoFácil (usuarios, servicios,
disponibilidades, turnos), que se implementan a partir del Sprint 3 según
[`backlog-y-planificacion.md`](./backlog-y-planificacion.md). Los pasos de esta
guía instalan y levantan lo que existe hoy en el repositorio de forma
reproducible; a medida que esas ramas se fusionen y avance la implementación,
este documento se actualiza para incorporar los pasos de seed de la cuenta de
Administradora y la carga de datos de ejemplo.

## 2. Requisitos previos

Ver el detalle completo (versiones y justificación) en `stack.md`, sección 5:

- PHP 8.3 o superior, con la extensión `pdo_sqlite` habilitada (viene incluida
  en la mayoría de las distribuciones de PHP).
- Composer 2.x.
- Node.js 20.x y npm (se instala junto con Node).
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

# 5. Crear el archivo de base de datos SQLite (DB_CONNECTION=sqlite por defecto en .env)
touch database/database.sqlite
# En PowerShell (Windows), si no se cuenta con `touch`:
#   New-Item -ItemType File -Path database/database.sqlite -Force

# 6. Ejecutar las migraciones (y los seeders, cuando existan)
php artisan migrate --seed

# 7. Instalar las dependencias de frontend
npm install

# 8. Compilar los assets de frontend
npm run build

# 9. Levantar el servidor de desarrollo
php artisan serve
```

La aplicación queda disponible en `http://localhost:8000`.

**Atajo equivalente**: los pasos 2 a 4, 6 (sin seed) y 7 a 8 están agrupados en
el script `composer run setup` (definido en `backend/composer.json`); igual hay
que crear el archivo `database/database.sqlite` (paso 5) antes de correrlo, si
no existe.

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
| `DB_CONNECTION` | `sqlite` | Motor de base de datos activo (`sqlite` en desarrollo, `mysql` en producción — ver sección 6). |
| `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | Comentadas (no se usan con `sqlite`) | Se completan solo al cambiar `DB_CONNECTION` a `mysql`. |
| `SESSION_DRIVER` | `database` | Persistencia de sesión (autenticación, RF-02/RF-03). |

## 6. Despliegue en producción (servidor del docente, Docker)

El despliegue de producción se realiza en el servidor Linux del docente,
mediante Docker, según lo documentado en detalle en
[`08_despliegue_docker_servidor_docente.md`](./08_despliegue_docker_servidor_docente.md):
acceso por SSH con el usuario `miranda`, publicación exclusiva en el puerto
`8084`, contenedor Docker exclusivo del proyecto, y `DB_CONNECTION=mysql`
contra el contenedor `db` (en lugar de `sqlite`).

A alto nivel, una vez que el `Dockerfile` y el `docker-compose.yml` reales
existan (planificados para el Sprint 6 en
[`backlog-y-planificacion.md`](./backlog-y-planificacion.md)):

```bash
ssh miranda@<host-del-servidor> -p 8084
git pull
docker compose build
docker compose up -d
docker compose exec app php artisan migrate --force
```

Este documento se completará con los comandos exactos (y cualquier ajuste
necesario) una vez implementados esos archivos; el detalle de su estructura
prevista ya está documentado en `08_despliegue_docker_servidor_docente.md`,
secciones 3 y 4.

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

Este documento se actualizará junto con la implementación de los Sprints 3 a 6
(`backlog-y-planificacion.md`): seeders con datos de ejemplo y la cuenta de
Administradora, los pasos reales de build/deploy con Docker, y cualquier
variable de entorno nueva que se agregue. Los cambios relevantes se registran
también en `docs/decisiones.md` (pendiente).

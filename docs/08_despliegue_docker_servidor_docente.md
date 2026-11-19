# Despliegue: servidor Linux del docente con Docker

Documenta el método de despliegue obligatorio de **TurnoFácil**, comunicado por la
cátedra en el marco del Acta Acuerdo y el Dispositivo PP III (Proyecto Integrador
Final, Parte B): un servidor Linux provisto por el docente, compartido entre los
proyectos de todos los/as estudiantes, en el que cada proyecto corre en Docker y se
publica por un puerto asignado individualmente. Este documento describe el esquema de despliegue; la sección 3 y 4 muestran la
estructura de referencia original a partir de la cual se implementaron, en el
Sprint 6, el [`Dockerfile`](../Dockerfile) y el
[`docker-compose.yml`](../docker-compose.yml) reales del proyecto (ver los
ajustes respecto de esta referencia en
[`decisiones.md`](./decisiones.md#dockerfile-y-docker-composeyml-reales-sprint-6)).
El build y el levantamiento local ya se validaron; el despliegue efectivo en
el servidor del docente sigue pendiente (ver sección 6).

Este documento complementa a [`04_arquitectura.md`](./04_arquitectura.md) (capas del
sistema y motor de base de datos) y a `docs/stack.md` (pendiente): mientras esos
documentos describen *qué* se ejecuta, este describe *dónde y cómo* se publica.

## 1. Infraestructura de despliegue asignada

| Ítem | Valor asignado a este proyecto |
|---|---|
| **Servidor** | Servidor Linux del docente, compartido entre los proyectos de la cátedra (Parte B — PP III). |
| **Mecanismo de despliegue** | Docker: cada proyecto corre en su propio contenedor (o conjunto de contenedores), aislado de los demás proyectos que comparten el mismo servidor físico/virtual. |
| **Acceso administrativo** | SSH, con el usuario asignado a este proyecto: **`miranda`**. |
| **Puerto asignado** | **8084** — es el mismo puerto usado tanto para el acceso al proyecto por SSH como para la publicación de la aplicación desplegada. La aplicación **debe** publicarse en el puerto 8084 y no en otro: al ser un servidor compartido, cada proyecto tiene un puerto reservado para no colisionar con los de otros/as estudiantes. |
| **Alcance del contenedor** | Contenedor Docker **exclusivo** de TurnoFácil: no se comparte con contenedores de otros proyectos ni de otras materias que puedan convivir en el mismo servidor. |
| **Cuenta de ejecución** | Todo se construye y corre bajo el usuario `miranda` (`docker compose build`/`up` por usuario), nunca instalado ni levantado de forma global/como root en el servidor compartido. |
| **Cuota de espacio** | **2 GB por alumno**, confirmado por el docente el 07/11/2026 (se había asumido 1.5 GB en total al principio, ver sección 6). Con la imagen `mysql:8.0` oficial (1.1 GB) más la imagen `app` en Alpine (233 MB), el total de imágenes queda en ~1.33 GB, con margen holgado. |

**Regla no negociable de esta infraestructura**: como el servidor es compartido, el
puerto 8084 identifica a este proyecto frente al resto; publicar la aplicación en un
puerto distinto rompería la asignación acordada con la cátedra y podría chocar con el
puerto de otro proyecto.

## 2. Por qué Docker y por qué este servidor (justificación técnica)

- **Aislamiento en un servidor compartido**: al alojarse varios proyectos de
  estudiantes en el mismo servidor físico/virtual, Docker aísla las dependencias
  (versión de PHP, extensiones, versión de Node para el build de assets, base de
  datos) de cada proyecto entre sí y del sistema operativo del host. Sin esa
  separación, dos proyectos con requisitos de versión distintos (por ejemplo, otra
  materia con PHP 7 y TurnoFácil con PHP ^8.3) no podrían convivir en el mismo
  servidor sin conflicto.
- **Reproducibilidad del entorno** (RNF-09, `requerimientos.md`): la imagen Docker
  fija exactamente qué versión de PHP, qué extensiones y qué dependencias corren en
  producción, evitando el problema de "funciona en mi máquina" entre el entorno de
  desarrollo local (Sprint 2 en adelante, con SQLite) y el de producción (MySQL en
  este servidor).
- **Paridad con la arquitectura ya decidida**: `04_arquitectura.md` ya establece a
  MySQL como motor de base de datos de producción; Docker permite declarar ese motor
  como un servicio separado (contenedor de base de datos) sin instalarlo a mano en
  el servidor del docente para cada proyecto.
- **Estandarización impuesta por la cátedra**: al ser una infraestructura
  administrada centralizadamente para todos los proyectos de la Parte B, Docker le
  permite al docente aplicar el mismo procedimiento de despliegue (build de imagen +
  `docker compose up`) sin importar el stack tecnológico particular de cada
  proyecto, y asignar un puerto por proyecto de forma predecible.
- **No es una elección alternativa entre varias**: a diferencia del motor de base de
  datos (donde sí se evaluaron opciones en `04_arquitectura.md`), el servidor y el
  mecanismo de despliegue **no son una decisión de diseño del proyecto**, sino una
  infraestructura ya provista y obligatoria según lo comunicado por la cátedra; este
  documento la describe y la respeta, no la justifica como alternativa elegida entre
  varias.

## 3. Estructura de referencia del `Dockerfile`

El `Dockerfile` de TurnoFácil se construye en **dos etapas** (multi-stage build),
para no llevar a producción las herramientas de compilación de assets del frontend:

```dockerfile
# Etapa 1: compilar assets de frontend (Vue + Tailwind) con Node
FROM node:20-alpine AS frontend-build
WORKDIR /app
COPY backend/package*.json ./
RUN npm ci
COPY backend/resources ./resources
COPY backend/vite.config.js ./
RUN npm run build          # genera backend/public/build

# Etapa 2: imagen de ejecución con PHP + extensiones necesarias
FROM php:8.3-fpm AS app
WORKDIR /var/www/html
# Extensiones requeridas por Laravel + el driver de MySQL (pdo_mysql)
RUN docker-php-ext-install pdo pdo_mysql mbstring bcmath
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --optimize-autoloader
COPY backend ./
COPY --from=frontend-build /app/public/build ./public/build
RUN chown -R www-data:www-data storage bootstrap/cache
EXPOSE 80
```

Notas sobre esta estructura de referencia:

- La etapa `frontend-build` corre `npm run build` (mismo comando que
  `backend/package.json` ya define, ver `04_arquitectura.md`, sección 4) y descarta
  Node en la imagen final: la imagen de producción no necesita el toolchain de
  compilación, solo los assets ya compilados.
- La imagen final expone el puerto **80** *dentro* del contenedor; el mapeo al
  puerto **8084** del servidor se resuelve en `docker-compose.yml` (sección 4), no
  en el `Dockerfile`. Esto mantiene la imagen reutilizable sin importar a qué puerto
  externo se publique.
- `pdo_mysql` es la extensión de PHP necesaria para que Eloquent hable con MySQL en
  producción, acorde a la decisión de motor de base de datos de
  `04_arquitectura.md`.

## 4. Estructura de referencia del `docker-compose.yml`

```yaml
services:
  app:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: turnofacil_app
    restart: unless-stopped
    ports:
      - "8084:80"          # puerto asignado (host) : puerto interno del contenedor
    environment:
      DB_CONNECTION: mysql
      DB_HOST: db
      DB_PORT: 3306
      DB_DATABASE: turnofacil
      DB_USERNAME: turnofacil
      DB_PASSWORD: ${DB_PASSWORD}
    depends_on:
      - db
    networks:
      - turnofacil_network

  db:
    image: mysql:8.0
    container_name: turnofacil_db
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: turnofacil
      MYSQL_USER: turnofacil
      MYSQL_PASSWORD: ${DB_PASSWORD}
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}
    volumes:
      - turnofacil_mysql_data:/var/lib/mysql
    networks:
      - turnofacil_network
    # Sin mapeo de puertos al host: MySQL solo es accesible desde el
    # contenedor "app" a través de la red interna "turnofacil_network",
    # no se expone al servidor ni a internet.

networks:
  turnofacil_network:
    driver: bridge

volumes:
  turnofacil_mysql_data:
```

Notas sobre esta estructura de referencia:

- **Único punto de entrada externo**: solo el servicio `app` publica un puerto hacia
  el servidor (`8084:80`), y es el único puerto expuesto de todo el proyecto. El
  servicio `db` no mapea puertos al host: queda accesible únicamente desde `app`
  dentro de la red interna `turnofacil_network`, reduciendo la superficie expuesta
  del servidor compartido.
- **Contenedor exclusivo por proyecto**: `container_name` fija nombres propios de
  TurnoFácil (`turnofacil_app`, `turnofacil_db`) para que no colisionen con los
  contenedores de otros proyectos en el mismo servidor.
- **Persistencia de datos**: el volumen nombrado `turnofacil_mysql_data` sobrevive a
  un `docker compose down`/`up` (reinicio de los contenedores), para no perder datos
  de producción en cada redeploy.
- **Secretos por variable de entorno**: `DB_PASSWORD` y `DB_ROOT_PASSWORD` se leen
  de un archivo `.env` en el servidor (no versionado en el repositorio, siguiendo la
  práctica ya usada para `backend/.env`), nunca hardcodeados en `docker-compose.yml`.

## 5. Procedimiento de despliegue (a alto nivel)

1. Conexión por SSH al servidor del docente con el usuario asignado `miranda`.
2. Obtención de la última versión del código (`git pull`) sobre la rama que se
   decida desplegar.
3. Construcción de la imagen y levantamiento de los contenedores:
   `docker compose build && docker compose up -d`.
4. Verificación de que la aplicación responde en `http://<host-del-servidor>:8084`.
5. Ejecución de migraciones sobre la base de datos MySQL del contenedor `db` (p. ej.
   `docker compose exec app php artisan migrate --force`), sin afectar el volumen de
   datos ya persistido.

El detalle paso a paso, reproducible desde cero, está en
`docs/instalacion.md` (sección 6), que además debe cumplir RNF-09
(`requerimientos.md`): instalación reproducible en un entorno limpio en ≤ 15
minutos.

## 5.1 Registro de imágenes desplegadas

| N.º | Fecha | Imagen | Tamaño | Contenido | Estado |
|---|---|---|---|---|---|
| 1 | 14-15/11/2026 | `app` (compose), base `php:8.4-fpm-alpine` + Nginx | ~233 MB | Primera imagen subida al servidor `149.34.224.89:8084` (usuario `miranda`, código en `~/turnofacil`). Entrega final al docente. Incluye `git`, `unzip` y Composer dentro de la imagen y tiene el *entrypoint* viejo (hay que usar `--entrypoint php` con `compose run`). | Reemplazada por la imagen 2 |
| 2 | 19/11/2026 | `app` (compose), misma base | ~213 MB (medida con `docker images`, 20 MB menos) | Agrega el pago opcional con Mercado Pago, el chat clienta↔profesional y el rediseño de pantallas. Imagen más compacta: Composer, `git` y `unzip` se descartan tras instalar las dependencias y se excluyen del contexto `tests`, `.claude` y archivos de desarrollo. | A desplegar |

Disco de Docker del servidor: ~1,5 GB. Con `mysql:8.0` (~1,1 GB) la imagen `app`
nueva y la anterior no caben juntas: tras construir la nueva se elimina la
anterior (`docker image prune -f`) y el caché de construcción
(`docker builder prune -af`). Los datos de MySQL están en el volumen
`turnofacil_mysql_data`, que no se toca al borrar imágenes.

## 6. Próximos pasos

- ~~Escribir el `Dockerfile` y el `docker-compose.yml` reales del proyecto~~:
  implementados en el Sprint 6 (ver [`Dockerfile`](../Dockerfile),
  [`docker-compose.yml`](../docker-compose.yml) y los ajustes registrados en
  [`decisiones.md`](./decisiones.md#dockerfile-y-docker-composeyml-reales-sprint-6)).
- ~~Probar el build y el levantamiento local de los contenedores~~: validado
  con Docker ya disponible — `docker compose build` (imagen `app`: 233 MB,
  base `php:8.4-fpm-alpine`), `docker compose up -d`, `APP_KEY` generada y
  pegada en el `.env` de la raíz, `docker compose exec app php artisan
  migrate --force`. La app respondió `200` en `http://localhost:8084/` con
  los assets ya compilados. Ver los ajustes y la verificación completa en
  [`decisiones.md`](./decisiones.md#dockerfile-y-docker-composeyml-reales-sprint-6).
- ~~Confirmar con el docente la cuota de espacio~~: resuelto el 07/11/2026 — la
  cuota real es de **2 GB por alumno**, no 1.5 GB en total como se había
  asumido. Con la imagen `mysql:8.0` oficial (1.1 GB) más la imagen `app`
  (233 MB), el total de imágenes queda en ~1.33 GB, con margen holgado; no
  hace falta cambiar el motor de base de datos ni achicar más la imagen
  `app`.
- Probar el despliegue efectivo en el servidor real del docente, publicado en
  el puerto 8084 con el usuario `miranda` (la validación de arriba fue local,
  en la máquina de desarrollo).
- ~~Redactar `docs/instalacion.md`~~: la sección 6 de [`instalacion.md`](./instalacion.md)
  tiene el procedimiento paso a paso del despliegue en el servidor (MySQL + Docker).

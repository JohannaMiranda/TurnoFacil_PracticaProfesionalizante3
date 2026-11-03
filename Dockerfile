# Etapa 1: compilar assets de frontend (Vue + Tailwind) con Node
FROM node:20-alpine AS frontend-build
WORKDIR /app
COPY backend/package*.json ./
RUN npm ci
COPY backend/resources ./resources
COPY backend/vite.config.js ./
RUN npm run build          # genera /app/public/build

# Etapa 2: imagen de ejecucion con PHP-FPM + Nginx
FROM php:8.3-fpm AS app
WORKDIR /var/www/html

# Nginx sirve HTTP y reenvia las peticiones .php a php-fpm por FastCGI;
# unzip/git son necesarios para que Composer pueda instalar paquetes sin
# la extension ext-zip (no incluida en la imagen base de PHP); libonig-dev
# es la libreria nativa que necesita mbstring para compilar (no la trae
# la imagen base de PHP).
RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx unzip git libonig-dev \
    && rm -rf /var/lib/apt/lists/*

# Extensiones requeridas por Laravel + el driver de MySQL (pdo_mysql)
RUN docker-php-ext-install pdo pdo_mysql mbstring bcmath

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY backend ./
COPY --from=frontend-build /app/public/build ./public/build

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/nginx.conf /etc/nginx/sites-enabled/default
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]

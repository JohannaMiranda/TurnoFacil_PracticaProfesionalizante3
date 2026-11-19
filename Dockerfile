# Etapa 1: compilar assets de frontend (Vue + Tailwind) con Node
FROM node:20-alpine AS frontend-build
WORKDIR /app
COPY backend/package*.json ./
RUN npm ci
COPY backend/resources ./resources
COPY backend/vite.config.js ./
RUN npm run build          # genera /app/public/build

# Etapa 2: base de ejecucion con PHP-FPM + Nginx
# Base Alpine (en vez de Debian) para que la imagen final entre en la cuota
# de espacio del servidor del docente: Alpine + extensiones compiladas pesa
# una fraccion de lo que pesa la misma imagen sobre Debian.
FROM php:8.4-fpm-alpine AS base
WORKDIR /var/www/html

# Nginx sirve HTTP y reenvia las peticiones .php a php-fpm por FastCGI.
# oniguruma-dev es la libreria nativa que necesita mbstring para compilar; se
# instala junto con las herramientas de build en un grupo ".build-deps" que se
# borra despues de compilar las extensiones, para no dejar ese peso en la
# imagen final (oniguruma, sin el "-dev", se deja porque mbstring la usa en
# runtime).
RUN apk add --no-cache nginx oniguruma     && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS oniguruma-dev     && docker-php-ext-install pdo pdo_mysql mbstring bcmath     && apk del .build-deps     && rm -rf /tmp/*

# Etapa 3: instalar dependencias de PHP. Composer, git y unzip (necesarios para
# instalar paquetes sin ext-zip) viven solo en esta etapa y no llegan a la
# imagen final, que no usa Composer en ejecucion.
FROM base AS vendor
RUN apk add --no-cache git unzip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY backend ./
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Etapa 4: imagen final
FROM base AS app
COPY --from=vendor /var/www/html ./
COPY --from=frontend-build /app/public/build ./public/build
RUN chown -R www-data:www-data storage bootstrap/cache

COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]

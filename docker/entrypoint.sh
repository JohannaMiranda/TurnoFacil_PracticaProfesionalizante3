#!/bin/sh
set -e

# Si se pasa un comando (docker compose run app php artisan ...), se ejecuta
# ese comando en vez de levantar el servidor web.
if [ "$#" -gt 0 ]; then
    exec "$@"
fi

php-fpm -D
nginx -g 'daemon off;'

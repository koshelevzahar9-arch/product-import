#!/bin/sh
set -e
mkdir -p var/uploads var/cache var/log
if [ -f composer.json ]; then
  composer install --prefer-dist --no-interaction --no-progress || true
fi
php bin/console doctrine:schema:update || true
php bin/console fixtures:admin || true
if [ "$1" = "php-fpm" ] || [ -z "$1" ]; then
  exec php-fpm
fi
exec "$@"

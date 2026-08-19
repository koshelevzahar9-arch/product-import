# syntax=docker/dockerfile:1

FROM php:8.3-fpm-bookworm AS app_base
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libpq-dev libicu-dev libzip-dev librabbitmq-dev \
        libsqlite3-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo_pgsql pdo_sqlite intl zip opcache gd \
    && pecl install amqp \
    && docker-php-ext-enable amqp \
    && apt-get purge -y $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html

FROM app_base AS vendor
COPY backend/composer.json backend/composer.lock* ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction

FROM app_base AS app
COPY backend/ /var/www/html/
COPY --from=vendor /var/www/html/vendor /var/www/html/vendor
RUN mkdir -p var/uploads var/cache var/log && chown -R www-data:www-data var
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh
ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]

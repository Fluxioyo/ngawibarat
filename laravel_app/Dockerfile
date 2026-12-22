FROM node:22-alpine AS assets
WORKDIR /app
COPY laravel_app/package.json laravel_app/package-lock.json ./
RUN npm ci
COPY laravel_app/ ./
RUN npm run build

FROM php:8.3-fpm-trixie

RUN apt-get update \
    && apt-get upgrade -y \
    && apt-get install -y --no-install-recommends \
        git \
        libicu-dev \
        libonig-dev \
        libsqlite3-dev \
        libzip-dev \
        unzip \
        zip \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        mbstring \
        pdo_mysql \
        pdo_sqlite \
        zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY laravel_app/ /var/www/html/
COPY data/reference/ /var/www/data/reference/
COPY data/processed/transjakarta_model_ready.csv /var/www/data/processed/transjakarta_model_ready.csv
COPY data/processed/transjakarta_hourly_observed.csv /var/www/data/processed/transjakarta_hourly_observed.csv
COPY --from=assets /app/public/build /var/www/html/public/build
COPY laravel_app/docker/entrypoint.sh /usr/local/bin/laravel-entrypoint
RUN chmod +x /usr/local/bin/laravel-entrypoint \
    && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data
ENTRYPOINT ["/usr/local/bin/laravel-entrypoint"]
CMD ["php-fpm"]

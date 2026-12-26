FROM composer:2.10.2@sha256:d020706319701a44468968321dccd0fce6620190159a7a9ec195d78e6e971c71 AS composer
FROM dunglas/frankenphp:1.14.1-php8.4-bookworm@sha256:a8e7f9af00fb55bc3357693f703166ca82b4dca4865f1f6cf8ca158c6e40e5c4 AS php
RUN install-php-extensions pdo_pgsql pdo_mysql intl pcntl redis-6.3.0
WORKDIR /app

FROM php AS build
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY composer.json ./
COPY app app
COPY src src
RUN COMPOSER_ALLOW_SUPERUSER=1 composer require --no-interaction --no-scripts --no-plugins --no-update \
    monkeyscloud/monkeyslegion:2.3.0 monkeyscloud/monkeyslegion-runtime:0.1.0 \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --no-dev --prefer-dist \
        --no-plugins --no-scripts --optimize-autoloader \
    && composer check-platform-reqs --no-dev

FROM php
COPY --from=build /app /app
COPY config config
COPY resources resources
COPY public public
COPY bin/frankenphp-worker.php bin/frankenphp-worker.php
COPY docker/frankenphp/Caddyfile /etc/caddy/Caddyfile
RUN setcap -r /usr/local/bin/frankenphp \
    && install -d -o www-data -g www-data /app/var/cache /app/var/log /app/var/logs /app/var/sessions \
    /app/storage/cache /app/storage/logs /app/storage/logs/audit /tmp/ml-data /tmp/ml-config
ENV ML_EXPERIMENTAL_WORKER=1 APP_ENV=production APP_DEBUG=false \
    XDG_CONFIG_HOME=/tmp/ml-config XDG_DATA_HOME=/tmp/ml-data
USER www-data
EXPOSE 8080
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]

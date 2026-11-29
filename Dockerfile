# syntax=docker/dockerfile:1
# Imagen de producción. La construye GitHub Actions en cada push (.github/workflows/deploy.yml).
# Probar en la compu:  docker build -t landing-integrataller .
ARG PHP_VERSION=8.5

# ---------- Base: PHP 8.5 + nginx (serversideup/php) con las extensiones que usa la app ----------
FROM serversideup/php:${PHP_VERSION}-fpm-nginx AS base
USER root
RUN install-php-extensions gd intl bcmath exif
USER www-data
WORKDIR /var/www/html

# ---------- Dependencias de PHP (sin las de desarrollo) ----------
FROM base AS vendor
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

# ---------- Front: CSS y JS con Vite ----------
FROM node:22-slim AS assets
WORKDIR /app
ENV VITE_APP_NAME="IntegraTaller"
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

# ---------- Imagen final ----------
FROM base
ENV PHP_OPCACHE_ENABLE=1 \
    HEALTHCHECK_PATH=/up
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize --no-interaction \
 && mkdir -p storage/app/public storage/app/private storage/database storage/framework/cache/data \
             storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

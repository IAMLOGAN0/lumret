# LUMRET PHP images (PHP 8.4). Build context: repository root.
# Targets:
#   base       runtime with required extensions
#   dev        base + Composer, git, unzip (local development and CI tests; backend/ is bind-mounted)
#   api        application code + production vendor, php-fpm on :9000      (non-root)
#   worker     same image, queue worker                                    (non-root)
#   scheduler  same image, single scheduler process                        (non-root)
# Example: docker build -f infra/docker/php/Dockerfile --target api -t lumret-api .

FROM php:8.4-fpm-alpine AS base
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql pgsql redis intl bcmath zip opcache pcntl \
    && rm /usr/local/bin/install-php-extensions
WORKDIR /app

FROM base AS dev
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apk add --no-cache git unzip \
    && mkdir -p /tmp/composer && chown www-data:www-data /tmp/composer
ENV COMPOSER_HOME=/tmp/composer \
    COMPOSER_CACHE_DIR=/tmp/composer/cache
USER www-data

# --- production dependencies (no dev packages, authoritative class map) ---
FROM dev AS vendor
USER root
COPY backend/composer.json backend/composer.lock /app/
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist
COPY backend/ /app/
RUN rm -f /app/.env \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && php artisan package:discover --ansi

# --- public runtime bundle (runtime/ → public/runtime) ---
FROM node:22-alpine AS runtime-assets
WORKDIR /src/runtime
COPY runtime/package.json runtime/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY runtime/ ./
RUN mkdir -p /src/backend/public && npx vite build

# --- application image shared by api, worker and scheduler ---
FROM base AS app
COPY infra/docker/php/conf/production.ini /usr/local/etc/php/conf.d/zz-lumret.ini
COPY infra/docker/php/conf/www.conf /usr/local/etc/php-fpm.d/zz-lumret.conf
COPY infra/docker/php/entrypoint.sh /usr/local/bin/lumret-entrypoint
COPY --from=vendor --chown=www-data:www-data /app /app
COPY --from=runtime-assets --chown=www-data:www-data /src/backend/public/runtime /app/public/runtime
RUN chmod 0755 /usr/local/bin/lumret-entrypoint \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=json
ENTRYPOINT ["lumret-entrypoint"]

FROM app AS api
EXPOSE 9000
HEALTHCHECK --interval=10s --timeout=3s --retries=6 CMD nc -z 127.0.0.1 9000 || exit 1
CMD ["php-fpm", "--nodaemonize"]

FROM app AS worker
# Queue worker. Horizon (with an authenticated dashboard) replaces it once platform administration exists (DEC-012).
CMD ["php", "artisan", "queue:work", "redis", "--queue=default", "--sleep=1", "--tries=3", "--max-time=3600"]

FROM app AS scheduler
CMD ["php", "artisan", "schedule:work"]

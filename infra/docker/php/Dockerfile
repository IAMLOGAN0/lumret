# LUMRET PHP image (PHP 8.4). Targets:
#   base  – runtime with required extensions, non-root user
#   dev   – base + Composer, git, unzip (local development, CI tests)
# Production targets (api, worker, scheduler) are added in 01-T6.
# Build: docker build -f infra/docker/php/Dockerfile --target dev -t lumret-php:dev .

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

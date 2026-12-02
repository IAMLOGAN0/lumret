#!/usr/bin/env bash
# Run a command in the PHP 8.4 dev container with backend/ mounted at /app, on the LUMRET compose network.
# Usage: bash scripts/php.sh php artisan test
#        bash scripts/php.sh composer require vendor/package
# Requires: local infrastructure running (docker compose ... up -d) and a root .env (copy of .env.example).
set -euo pipefail
cd "$(dirname "$0")/.."

IMAGE="${LUMRET_PHP_IMAGE:-lumret-php:dev}"
if ! docker image inspect "$IMAGE" >/dev/null 2>&1; then
  docker build -q -f infra/docker/php/Dockerfile --target dev -t "$IMAGE" infra/docker/php >/dev/null
fi

[ -f .env ] || { echo "missing .env — copy .env.example to .env and set the passwords" >&2; exit 2; }
set -a; . ./.env; set +a
# Configuration reaches the container as environment variables; an empty backend/.env (git-ignored) stops
# phpdotenv from probing for a missing file on every boot.
[ -f backend/.env ] || : > backend/.env

root="$(pwd)"
# On Linux/macOS the bind mount keeps host file ownership, so the container runs as the invoking host user
# (never root) to be able to write backend/vendor, caches and logs. Docker Desktop on Windows ignores
# ownership on bind mounts; there the image's default non-root user (www-data) is kept.
user_args=()
if command -v cygpath >/dev/null 2>&1; then
  root="$(cygpath -w "$root")"
elif [ "$(id -u)" != "0" ]; then
  user_args=(--user "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer-home -e COMPOSER_CACHE_DIR=/tmp/composer-home/cache)
fi
tty_flag=""; [ -t 0 ] && [ -t 1 ] && tty_flag="-it"

MSYS_NO_PATHCONV=1 exec docker run --rm $tty_flag ${user_args[@]+"${user_args[@]}"} \
  --network lumret_dev \
  -v "$root/backend:/app" \
  -v "$root/api:/api:ro" \
  -e LUMRET_OPENAPI_SPEC=/api/openapi/lumret-v1.yaml \
  -e APP_ENV=local \
  -e DB_HOST=postgres -e DB_PORT=5432 \
  -e DB_USERNAME=lumret_app -e DB_PASSWORD="${LUMRET_DB_APP_PASSWORD:-}" \
  -e DB_OWNER_USERNAME="${LUMRET_DB_USER:-lumret_owner}" -e DB_OWNER_PASSWORD="${LUMRET_DB_PASSWORD}" \
  -e DB_PLATFORM_USERNAME=lumret_platform -e DB_PLATFORM_PASSWORD="${LUMRET_DB_PLATFORM_PASSWORD:-}" \
  -e REDIS_HOST=redis -e REDIS_PORT=6379 \
  "$IMAGE" "$@"

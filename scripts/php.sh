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
command -v cygpath >/dev/null 2>&1 && root="$(cygpath -w "$root")"
tty_flag=""; [ -t 0 ] && [ -t 1 ] && tty_flag="-it"

MSYS_NO_PATHCONV=1 exec docker run --rm $tty_flag \
  --network lumret_dev \
  -v "$root/backend:/app" \
  -v "$root/api:/api:ro" \
  -e LUMRET_OPENAPI_SPEC=/api/openapi/lumret-v1.yaml \
  -e DB_HOST=postgres -e DB_PORT=5432 \
  -e DB_USERNAME="${LUMRET_DB_USER:-lumret_owner}" -e DB_PASSWORD="${LUMRET_DB_PASSWORD}" \
  -e REDIS_HOST=redis -e REDIS_PORT=6379 \
  "$IMAGE" "$@"

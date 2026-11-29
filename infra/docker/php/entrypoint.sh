#!/bin/sh
# Builds Laravel's configuration, route, event and view caches from the container environment, then runs the command.
# Caches are built at start (not at image build) because configuration comes from the runtime environment.
set -eu

if [ -z "${APP_KEY:-}" ]; then
  echo "lumret-entrypoint: APP_KEY is not set" >&2
  exit 64
fi

php artisan optimize --quiet

exec "$@"

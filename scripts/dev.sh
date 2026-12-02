#!/usr/bin/env bash
# LUMRET developer commands (`make` is not available on every development machine, so this script is the entry point).
#
#   bash scripts/dev.sh setup    first-time setup: .env with generated secrets, images, dependencies, database, full stack
#   bash scripts/dev.sh up       start infrastructure + application (rebuilds changed images)
#   bash scripts/dev.sh down     stop all LUMRET containers (data volumes are kept)
#   bash scripts/dev.sh smoke    check the running stack: /health/ready 200 and the app shell loads
#   bash scripts/dev.sh test     backend, frontend and runtime test suites
#   bash scripts/dev.sh check    every CI gate that runs locally (lint, analysis, tests, builds, budgets, audits)
#   bash scripts/dev.sh verify   repository verification (scripts/verify.sh)
#
# Requirements: Docker with Compose v2, bash (Git Bash on Windows), curl. Node.js 22 for `test`/`check` and for
# frontend work on the host. PHP is never needed on the host: it runs in the lumret-php:dev container.
set -euo pipefail
cd "$(dirname "$0")/.."

COMPOSE=(docker compose --env-file .env -f infra/docker/compose.yml)
WEB_URL_DEFAULT="http://127.0.0.1:58080"

say() { printf '\n==> %s\n' "$*"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }

random_secret() { head -c "${1:-24}" /dev/urandom | base64 | tr -d '\n=+/' | head -c "${2:-32}"; }
app_key() { printf 'base64:%s' "$(head -c 32 /dev/urandom | base64 | tr -d '\n')"; }

# Sets KEY=value in .env only if KEY is missing or present with an empty value (never overwrites a secret).
# A key missing from an older .env is appended, so existing checkouts pick up secrets added later.
fill_if_empty() {
  local key="$1" value="$2"
  grep -qE "^${key}=" .env || printf '%s=\n' "$key" >> .env
  if grep -qE "^${key}=$" .env; then
    local tmp; tmp="$(mktemp)"
    awk -v k="$key" -v v="$value" 'BEGIN{FS=OFS="="} $1==k && $2=="" {print k"="v; next} {print}' .env > "$tmp"
    mv "$tmp" .env
    echo "  generated ${key}"
  fi
}

ensure_env() {
  if [ ! -f .env ]; then
    cp .env.example .env
    echo "  created .env from .env.example"
  fi
  fill_if_empty LUMRET_DB_PASSWORD "$(random_secret 24 32)"
  fill_if_empty LUMRET_DB_APP_PASSWORD "$(random_secret 24 32)"
  fill_if_empty LUMRET_DB_PLATFORM_PASSWORD "$(random_secret 24 32)"
  fill_if_empty LUMRET_S3_ROOT_PASSWORD "$(random_secret 24 32)"
  fill_if_empty LUMRET_APP_KEY "$(app_key)"
  git check-ignore -q .env || die ".env is not git-ignored — refusing to continue"
}

env_value() { grep -E "^$1=" .env | tail -1 | cut -d= -f2-; }

web_url() {
  local port; port="$(env_value LUMRET_WEB_PORT)"
  [ -n "$port" ] && echo "http://127.0.0.1:${port}" || echo "$WEB_URL_DEFAULT"
}

wait_healthy() {
  local service="$1" tries="${2:-60}"
  for _ in $(seq 1 "$tries"); do
    local state; state="$("${COMPOSE[@]}" ps --format '{{.Service}} {{.Health}}' 2>/dev/null | awk -v s="$service" '$1==s{print $2}')"
    [ "$state" = "healthy" ] && return 0
    sleep 2
  done
  die "service ${service} did not become healthy"
}

ensure_test_database() {
  local user db
  user="$(env_value LUMRET_DB_USER)"; user="${user:-lumret_owner}"
  db="$(env_value LUMRET_DB_NAME)"; db="${db:-lumret}"
  if ! "${COMPOSE[@]}" exec -T postgres psql -U "$user" -d "$db" -tAc "select 1 from pg_database where datname='lumret_test'" | grep -q 1; then
    "${COMPOSE[@]}" exec -T postgres psql -U "$user" -d "$db" -qc "CREATE DATABASE lumret_test"
    echo "  created database lumret_test"
  fi
}

# Creates/updates the login roles lumret_app and lumret_platform (cluster-wide, so once for both databases) with
# the passwords from .env. Idempotent. Grants are applied by migrations.
provision_roles() {
  local user db
  user="$(env_value LUMRET_DB_USER)"; user="${user:-lumret_owner}"
  db="$(env_value LUMRET_DB_NAME)"; db="${db:-lumret}"
  "${COMPOSE[@]}" exec -T postgres psql -q -U "$user" -d "$db" \
    -v app_password="$(env_value LUMRET_DB_APP_PASSWORD)" \
    -v platform_password="$(env_value LUMRET_DB_PLATFORM_PASSWORD)" \
    -f - < infra/docker/postgres/roles.sql >/dev/null
  echo "  database roles provisioned (lumret_app, lumret_platform, lumret_readonly)"
}

cmd_up() {
  ensure_env
  say "Starting infrastructure"
  "${COMPOSE[@]}" up -d postgres redis object-storage mail
  wait_healthy postgres; wait_healthy redis
  provision_roles
  say "Building and starting the application (api, worker, scheduler, web)"
  "${COMPOSE[@]}" --profile app up -d --build
  wait_healthy api 90; wait_healthy web 60
  say "Applying database migrations"
  "${COMPOSE[@]}" exec -T api php artisan migrate --database=pgsql_owner --force --no-interaction
  say "Seeding reference data and demo tenants (idempotent)"
  "${COMPOSE[@]}" exec -T api php artisan db:seed --force --no-interaction
}

cmd_smoke() {
  local url; url="$(web_url)"
  say "Smoke test against ${url}"
  local ready; ready="$(curl -fsS "${url}/health/ready")" || die "/health/ready did not answer 200"
  echo "  /health/ready → 200 ${ready}"
  local html; html="$(curl -fsS "${url}/")" || die "app shell did not answer 200"
  echo "$html" | grep -q '<div id="root"></div>' || die "app shell HTML has no #root element"
  local asset; asset="$(echo "$html" | grep -oE '/assets/index-[A-Za-z0-9_-]+\.js' | head -1)"
  [ -n "$asset" ] || die "app shell references no script bundle"
  curl -fsS -o /dev/null "${url}${asset}" || die "app shell bundle ${asset} did not load"
  echo "  /            → 200 app shell, bundle ${asset} → 200"
  echo "  OK — open ${url}"
}

cmd_setup() {
  command -v docker >/dev/null || die "Docker is required"
  docker info >/dev/null 2>&1 || die "the Docker engine is not running (start Docker Desktop)"
  say "Environment file"
  ensure_env
  say "PHP development image"
  docker build -q -f infra/docker/php/Dockerfile --target dev -t lumret-php:dev infra/docker/php >/dev/null
  say "Infrastructure"
  "${COMPOSE[@]}" up -d postgres redis object-storage mail
  wait_healthy postgres; wait_healthy redis
  ensure_test_database
  say "Backend dependencies (in the PHP 8.4 container)"
  bash scripts/php.sh composer install --no-interaction --no-progress
  if command -v npm >/dev/null; then
    say "Node dependencies (frontend, runtime, api contract tooling)"
    for dir in frontend runtime api; do (cd "$dir" && npm ci --no-audit --no-fund --loglevel=error); done
  else
    echo "  npm not found — skipping host Node dependencies (the images build the frontend themselves)"
  fi
  cmd_up
  cmd_smoke
}

cmd_down() { "${COMPOSE[@]}" --profile app down; }

cmd_test() {
  say "Backend tests"; bash scripts/php.sh vendor/bin/pest
  say "Frontend tests"; (cd frontend && npm test)
  say "Runtime tests"; (cd runtime && npm test)
}

cmd_check() {
  say "Backend: pint, phpstan, tests, audit"
  bash scripts/php.sh composer check
  bash scripts/php.sh composer audit --no-interaction
  say "Frontend"; (cd frontend && npm run check && npm audit --audit-level=high)
  say "Runtime"; (cd runtime && npm run check && npm audit --audit-level=high)
  say "API contract"; (cd api && npm run lint && npm audit --audit-level=high)
  say "Repository"; bash scripts/verify.sh
}

case "${1:-}" in
  setup) cmd_setup ;;
  up) cmd_up; cmd_smoke ;;
  down) cmd_down ;;
  smoke) cmd_smoke ;;
  test) cmd_test ;;
  check) cmd_check ;;
  verify) bash scripts/verify.sh ;;
  *) sed -n '2,13p' "$0"; exit 2 ;;
esac

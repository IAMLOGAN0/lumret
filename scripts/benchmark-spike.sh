#!/usr/bin/env bash
# 02-T8 benchmark spike (docs/benchmarks/BENCHMARK_SPIKE_02.md). Creates the dedicated database lumret_bench in the
# local LUMRET PostgreSQL container, loads synthetic data, measures, and drops the database again.
#
#   bash scripts/benchmark-spike.sh [scale] [iterations]     scale: fraction of the full target (default 0.1)
#
# Only ever touches lumret_bench (fixed name, never the development or test database). Local only.
set -euo pipefail
cd "$(dirname "$0")/.."

SCALE="${1:-0.1}"
ITERATIONS="${2:-20}"
DB=lumret_bench
[[ "$SCALE" =~ ^(0(\.[0-9]+)?|1(\.0+)?)$ ]] || { echo "scale must be a number between 0 and 1" >&2; exit 2; }
[[ "$ITERATIONS" =~ ^[0-9]+$ ]] || { echo "iterations must be a positive integer" >&2; exit 2; }

COMPOSE=(docker compose --env-file .env -f infra/docker/compose.yml)
user="$(grep -E '^LUMRET_DB_USER=' .env | cut -d= -f2-)"; user="${user:-lumret_owner}"
psql_db() { "${COMPOSE[@]}" exec -T postgres psql -X -q -U "$user" -d "$1" "${@:2}"; }

started=$(date +%s)
echo "==> Recreating ${DB} (scale ${SCALE}, ${ITERATIONS} iterations per query)"
psql_db postgres -c "drop database if exists ${DB}" -c "create database ${DB}"
trap 'psql_db postgres -c "drop database if exists '"${DB}"'" >/dev/null 2>&1 || true' EXIT

echo "==> Schema"
psql_db "$DB" -f - < infra/benchmark/schema.sql
echo "==> Loading synthetic data"
load_start=$(date +%s)
psql_db "$DB" -v scale="$SCALE" -f - < infra/benchmark/load.sql
echo "  load took $(( $(date +%s) - load_start )) s"
echo "==> Measuring"
psql_db "$DB" -v iterations="$ITERATIONS" -f - < infra/benchmark/bench.sql
echo "==> Total $(( $(date +%s) - started )) s (database ${DB} is dropped on exit)"

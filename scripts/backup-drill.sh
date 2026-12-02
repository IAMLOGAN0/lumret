#!/usr/bin/env bash
# Backup and restore drill (docs/runbooks/BACKUP_RESTORE.md, 02-T9). Local LUMRET PostgreSQL container only.
#
#   bash scripts/backup-drill.sh
#
# 1. exact row counts of every table in the development database (lumret)
# 2. pg_dump (custom format) → 3. restore into the scratch database lumret_restore_drill
# 4. compare row counts, check the schema against the committed snapshot, run the integrity check on the restore
# 5. drop the scratch database and the dump. Never writes to lumret; the scratch name is fixed.
set -euo pipefail
cd "$(dirname "$0")/.."

SOURCE=lumret
SCRATCH=lumret_restore_drill
DUMP=/tmp/lumret-drill.dump
COMPOSE=(docker compose --env-file .env -f infra/docker/compose.yml)
user="$(grep -E '^LUMRET_DB_USER=' .env | cut -d= -f2-)"; user="${user:-lumret_owner}"
pg() { "${COMPOSE[@]}" exec -T postgres "$@"; }

counts() {
  # Exact counts through the parents (partitions included); the owner bypasses RLS locally (superuser).
  pg psql -X -q -At -U "$user" -d "$1" -c "
    select string_agg(format('%s=%s', relname, (xpath('/row/c/text()',
             query_to_xml(format('select count(*) as c from %I', relname), false, true, '')))[1]::text), ' ' order by relname)
      from pg_class
     where relnamespace = 'public'::regnamespace and relkind in ('r', 'p') and not relispartition"
}

cleanup() {
  pg psql -X -q -U "$user" -d postgres -c "drop database if exists ${SCRATCH}" >/dev/null 2>&1 || true
  pg rm -f "$DUMP" >/dev/null 2>&1 || true
}
trap cleanup EXIT

echo "==> Row counts in ${SOURCE}"
before="$(counts "$SOURCE")"; echo "  $before"

echo "==> pg_dump (custom format)"
t0=$(date +%s%N)
pg pg_dump -U "$user" -d "$SOURCE" -Fc -f "$DUMP"
dump_ms=$(( ($(date +%s%N) - t0) / 1000000 ))
size="$(pg sh -c "du -h $DUMP | cut -f1")"
echo "  dump ${size} in ${dump_ms} ms"

echo "==> Restore into ${SCRATCH}"
pg psql -X -q -U "$user" -d postgres -c "drop database if exists ${SCRATCH}" -c "create database ${SCRATCH}"
t0=$(date +%s%N)
pg pg_restore -U "$user" -d "$SCRATCH" --exit-on-error "$DUMP"
restore_ms=$(( ($(date +%s%N) - t0) / 1000000 ))
echo "  restored in ${restore_ms} ms"

echo "==> Verification"
after="$(counts "$SCRATCH")"
if [ "$before" = "$after" ]; then echo "  row counts identical"; else
  echo "  ROW COUNTS DIFFER"; echo "  before: $before"; echo "  after:  $after"; exit 1; fi
bash scripts/php.sh env DB_DATABASE="$SCRATCH" php artisan lumret:db:schema-snapshot --check
bash scripts/php.sh env DB_DATABASE="$SCRATCH" php artisan lumret:db:integrity
echo "==> Drill passed: dump ${size} / ${dump_ms} ms, restore ${restore_ms} ms (scratch database and dump removed on exit)"

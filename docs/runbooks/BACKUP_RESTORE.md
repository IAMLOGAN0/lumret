# Runbook: backup and restore (PostgreSQL)

Status: **v1, Phase 02 (02-T9)** — procedure and local drill. The staging drill and production settings follow once
hosting is decided (BLK-003); retention and RPO/RTO targets are owner decisions (BLK-009).

## 1. What is backed up

| Data | Where | Backup |
|---|---|---|
| Database `lumret` (all tenants, audit, outbox) | PostgreSQL 16 | continuous WAL archiving + daily base backup (PITR), encrypted at rest — managed service where available (ARCHITECTURE §9) |
| Files (uploads, exports, PDFs) | S3-compatible storage | versioned bucket + provider replication (Phase 18) |
| Redis (queues, cache, locks) | Redis | **not** backed up: queue state is rebuilt from the database (outbox, invitation states); nothing in Redis is the only copy of anything |
| Secrets | secret manager | the secret manager's own backup; never in database dumps or this repository |

Database roles (`lumret_app`, `lumret_platform`, `lumret_readonly`) are cluster-level and **not** inside a database
dump: they are provisioned by `infra/docker/postgres/roles.sql` (passwords from the secret manager) before a restore.

## 2. Targets (proposals until BLK-009 is signed off)

| Item | Proposal |
|---|---|
| RPO (max. data loss) | 5 minutes (WAL archiving) |
| RTO (max. time to restore service) | 4 hours for a full-database restore |
| Retention of backups | 35 days PITR window; monthly logical dump kept 12 months |
| Drill frequency | staging: monthly automated restore + verification; production: quarterly restore into an isolated environment |

## 3. Restore procedure

1. **Decide the target time** (PITR) or the logical dump to use; record the incident id in the change log.
2. **Provision roles** on the target cluster: `psql -v app_password=… -v platform_password=… -f infra/docker/postgres/roles.sql`.
3. **Restore into a new database** (never over the live one): managed PITR → new instance; logical dump →
   `createdb <scratch>` then `pg_restore -d <scratch> --exit-on-error <dump>`.
4. **Verify before switching** (all must pass):
   - `php artisan lumret:db:schema-snapshot --check` — schema identical to the release's committed snapshot;
   - `php artisan lumret:db:integrity` — schema rules, row-level security, data invariants;
   - row counts / latest `audit_events.occurred_at` match the expected restore point.
5. **Switch** the application's database endpoint (secret manager), restart api/worker/scheduler, run `dev.sh smoke`
   equivalent (`/health/ready` 200).
6. **After the switch:** the outbox publisher resumes from unpublished rows; the partition maintenance job runs once
   (`php artisan lumret:partitions:maintain`); note the restore in EXECUTION_LOG / incident report.

Destructive commands (`migrate:fresh`, `db:wipe`, …) are refused outside local/testing (`DestructiveCommandGuard`),
so a mistaken command against staging or production stops before touching data.

## 4. Local drill (automated)

`bash scripts/backup-drill.sh` — dumps the development database, restores it into `lumret_restore_drill`, compares
exact row counts of every table, checks the schema against the committed snapshot, runs the integrity check on the
restored database, and removes the scratch database and the dump.

### Drill log

| Date | Environment | Source size | Dump | Restore | Result |
|---|---|---|---|---|---|
| 2026-12-02 | local (Docker, PostgreSQL 16.16), dev DB with demo tenants, 13 tables | 68 K dump | 369 ms | 1 054 ms | PASS — counts identical, snapshot matches, integrity OK |
| — | staging | — | — | — | open (BLK-012) |

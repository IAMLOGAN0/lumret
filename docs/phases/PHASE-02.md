# Phase 02 — Database foundation & seed framework

**Phase status:** `[x] Completed` (approved 2026-12-02, merged `0272505`, tag `phase-02-complete`) — was `[~] In progress` (started 2026-12-01 on `phase/02-database-foundation`, branched from `phase/01-technical-foundation` @ `191d015`; owner approval quoted in EXECUTION_LOG 2026-12-01) · Estimate: L (2–3 weeks)

## 1. Objective
PostgreSQL foundation: conventions, roles, row-level security, partitioning, audit/outbox, seed framework with demo tenants, data-integrity suite, backups — proven on synthetic volume.

## 2. Scope
**In scope:** Migration conventions; roles (owner/app/platform/readonly); RLS template + CI check; core tables (tenants, tenant settings/modules, audit events, outbox, feature flags, seed runs); partition management; reference-data seeder; tenant-aware factories; demo tenants with generated credentials; integrity suite; benchmark spike; backup/restore drill on staging.

**Out of scope:** Module tables (added by their phases).

## 3. Dependencies
Phase 01.

## 4. Features
No product features; platform/process work only.

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [x] 02-T1 Logical data model and ERD v1 (docs/ARCHITECTURE §6 principles)
  - Tests: verify.sh requires `docs/DATA_MODEL.md` (negative test: file removed → FAIL). Rules marked **[checked]** in the model are enforced by 02-T3 (RLS check) and 02-T7 (integrity suite).
  - Files: `docs/DATA_MODEL.md` (naming/types, roles, RLS template, partitioning plan, Phase 02 tables + ERD, entity-level model of later phases), `docs/ARCHITECTURE.md` §6 link, `scripts/verify.sh`.
  - Evidence (2026-12-01): verify.sh `PASS (1 warning)`; with the file removed `[FAIL] missing or empty: docs/DATA_MODEL.md`.
- [x] 02-T2 Migration conventions: reversible, expand/contract, `tenant_id` + composite FKs, check constraints, case-insensitive keys
  - Tests: `tests/Unit/Kernel/Database/DdlTest.php` (SQL shape, identifier/value/expression injection rejected), `tests/Feature/Database/MigrationConventionsTest.php` (real PostgreSQL: identity always, PK `(tenant_id, id)`, cross-tenant FK rejected, restrict on delete, allowed values, citext uniqueness per tenant, timestamptz defaults), `tests/Feature/Database/MigrationFilesTest.php` (file name, strict types, anonymous class, up+down, no raw/interpolated SQL, no enums).
  - Files: `backend/app/Kernel/Database/{Conventions,Ddl}.php`, migration `2026_12_02_000001_enable_citext_extension.php`, `backend/stubs/migration{,.create,.update}.stub`, `docs/DATA_MODEL.md` §8.
  - Evidence (2026-12-02): new tests red before the implementation (25 failed / 4 passed), then 29 passed (68 assertions); negative test — probe migration without strict types and with an interpolated `DB::statement` → 2 failed, removed; `make:migration` produces the convention stub; `bash scripts/dev.sh check` exit 0 — Pint PASS 66 files, PHPStan `[OK] No errors`, **Pest 96 passed (242 assertions)**, frontend/runtime/OpenAPI gates green, verify.sh PASS (1 warning).
- [x] 02-T3 Roles and RLS: `SET LOCAL app.tenant_id` per transaction; CI check that every tenant table has RLS
  - Tests: `tests/Unit/Kernel/Database/RlsTest.php` (policy SQL, root table on `id`, inverse, identifier validation); `tests/Feature/Database/RowLevelSecurityTest.php` against the real roles — app role not superuser/no BYPASSRLS, zero rows without context (SEC-XT-11), only own tenant with context, context transaction-local, cross-tenant insert and tenant move rejected, foreign rows invisible to update/delete, platform sees all, missing context fails closed, no DDL / no migration ledger for the app role, migrated schema has no RLS violations, audit detects unprotected and unforced fixtures.
  - Files: `infra/docker/postgres/roles.sql`; `backend/config/database.php` (`pgsql` = lumret_app, `pgsql_owner`, `pgsql_platform`); migration `2026_12_02_000002_grant_application_roles.php`; `backend/app/Kernel/Database/{Rls,RlsAudit,TenantDatabase}.php`; `backend/tests/Concerns/RefreshDatabaseAsOwner.php`; `backend/phpunit.xml`; `scripts/{dev,php,verify}.sh`; `infra/docker/compose.yml`; `.env.example`; `.github/workflows/ci.yml` (roles step, app/owner/platform credentials); `docs/DATA_MODEL.md` §2–§3; README.
  - Evidence (2026-12-02): `dev.sh up` on the existing checkout → two new secrets appended to `.env`, roles provisioned, migrations as owner, smoke 200; running app `current_user` = `lumret_app`. Pest 112 passed (281 assertions). Mutation test — policy `using (true)` → 7 RLS tests failed (incl. the schema audit), restored. `dev.sh check` exit 0 (Pint PASS 73 files, PHPStan `[OK] No errors`). DEC-015.
- [x] 02-T4 Core tables: tenants, tenant_modules, tenant_settings, audit_events (partitioned), outbox, feature_flags, seed_runs
  - Tests: `tests/Feature/Database/CoreTablesTest.php` (real roles: own tenant row only, defaults and constraints, app cannot create/delete tenants, settings/modules unique + isolated, FK to tenants, flags read-only for the app + tenant overrides, audit append-only + platform events hidden + allowed actor types, partitions not directly reachable, outbox written by app / published by platform, seed_runs hidden + unique per version); `tests/Unit/Kernel/Ids/PublicIdTest.php`; RLS schema audit (02-T3) now covers the real tables.
  - Files: migration `2026_12_02_000003_create_core_tables.php` (+ `tenant_feature_flags`, `audit_events_default` partition), `backend/app/Kernel/Ids/PublicId.php`, `Conventions::belongsToTenant()`, `docs/DATA_MODEL.md` §5.3.
  - Evidence (2026-12-02): CoreTablesTest 10 passed (33 assertions) on first run; mutation — audit revoke removed → 1 failed, restored; `migrate` → `rollback --step=1` → `migrate` on `lumret_test` DONE/DONE; `dev.sh check` exit 0 — PHPStan `[OK] No errors`, **Pest 125 passed (333 assertions)**, verify.sh PASS (1 warning).
- [x] 02-T5 Partition management (monthly, created ahead, retention job)
  - Tests: `tests/Feature/Database/PartitionMaintenanceTest.php` (audit_events registered and partitioned 4 months ahead by the migration; UTC month bounds and idempotent creation; new partitions without direct privileges + RlsAudit detects a granted partition; retention drop with cutoff; null retention keeps all; unregistered table refused; app role cannot execute; default-partition rows block their month; command processes all tables; command reports a failing table, still runs the others, exits 1).
  - Files: migration `2026_12_02_000004_create_partition_management.php`; `backend/app/Kernel/Database/Partitions/{PartitionMaintenance,PartitionResult,MaintainPartitionsCommand}.php`; `RlsAudit` partition check; `KernelServiceProvider` (command); `routes/console.php` (schedule); `docs/DATA_MODEL.md` §4.
  - Evidence (2026-12-02): red first (10 failed); fixes during the task — `create or replace function` (functions survive `migrate:fresh`), test `pluck` of a raw expression; database suite 44 passed (168 assertions). Mutation — no revoke on new partitions → 2 failed (direct-access test + schema audit), restored → 44 passed. `migrate:rollback --step=1` → `migrate` DONE. Dev DB migrated; `schedule:list` → `15 2 * * * lumret:partitions:maintain`; manual run → `audit_events: ok`. `dev.sh check` exit 0 — PHPStan `[OK] No errors`, **Pest 135 passed (377 assertions)**.
- [x] 02-T6 Seed framework: idempotent reference-data seeder; dev/test seeders refuse production; tenant-aware factories; demo tenants `demo-alpha`, `demo-beta` with generated credentials
  - Scope note (DEC-016): there are no users before Phase 03, so the demo tenants have no login credentials yet; generating the owners' credentials (printed once, never fixed) is part of 03-T8.
  - Tests: `tests/Feature/Database/SeedingTest.php` (reference data once + `seed_runs` record; changed data under an applied version refused; reference allowed in production; development seeder refuses production; DatabaseSeeder in production = reference only; demo tenants idempotent with modules/settings visible only to their tenant; TenantFactory distinct valid synthetic tenants; tenant-owned factory writes only into its tenant).
  - Files: `backend/app/Kernel/Seeding/{DevelopmentSeeder,SeedingRefused,ReferenceDataChanged}.php`; `backend/database/seeders/{DatabaseSeeder,ReferenceDataSeeder,DemoTenantsSeeder}.php`; `backend/database/factories/{TenantFactory,TenantSettingFactory}.php`; `scripts/dev.sh` (seed after migrate); README; DEVELOPMENT_RULES §6. Also `infra/docker/nginx/default.conf` (separate fix commit, see EXECUTION_LOG).
  - Evidence (2026-12-02): SeedingTest 8 passed (22 assertions) — tests written before the code, but the red run was not executed; compensated by a mutation: production guard disabled → "development seeders refuse production" failed, restored. Real commands: `APP_ENV=production db:seed --class=DemoTenantsSeeder` → `SeedingRefused`; `dev.sh up` → "Reference data version 1 already applied", "Demo tenant demo-alpha ready", "demo-beta ready". `dev.sh check` exit 0 — PHPStan `[OK] No errors`, **Pest 143 passed (408 assertions)**.
- [x] 02-T7 Data-integrity suite: schema snapshot, constraints present, migrations up/down/up, orphan queries, invariants
  - Tests: `tests/Feature/Database/SchemaIntegrityTest.php` (schema = committed snapshot; schema rules + RLS clean; one fixture per rule detected — 8 kinds; leading-column index satisfies the FK rule), `tests/Feature/Database/DataIntegrityTest.php` (up/down/up → only `migrations` after reset, identical snapshot after re-migrate; clean invariants + command OK; default-partition rows, NOT VALID constraint, outbox ordering reported; command exits 1).
  - Files: `backend/app/Kernel/Database/Integrity/{SchemaSnapshot,SchemaRules,DataInvariants,CheckIntegrityCommand,SchemaSnapshotCommand}.php`; `backend/database/schema/lumret.snapshot`; migration `2026_12_02_000005_index_tenant_feature_flags_flag.php` (gap found by the rules); `KernelServiceProvider`, `routes/console.php` (nightly 03:00 UTC); `docs/DATA_MODEL.md` §9; README.
  - Evidence (2026-12-02): first `lumret:db:integrity` on the migrated test DB → `tenant_feature_flags...feature_flag_id_foreign: foreign key without an index` → new migration → `Database integrity: OK`. Database tests 61 passed (242 assertions). Mutations — index migration removed → 4 SchemaIntegrityTest failures; `down()` of core tables not dropping `seed_runs` → round-trip test failed; both restored → 61 passed. `dev.sh check` exit 0 — PHPStan `[OK] No errors`, **Pest 152 passed (451 assertions)**.
- [x] 02-T8 Benchmark spike with synthetic volume (50 M responses / 100 M answers / 50 M invitations / 200 tenants)
  - Scope (DEC-017, owner): scaled to 1/10 locally on provisional tables; full volume repeated on staging (BLK-003, open).
  - Tests/harness: `scripts/benchmark-spike.sh` (dedicated `lumret_bench`, dropped on exit), `infra/benchmark/{schema,load,bench}.sql` — p50/p95/max as `lumret_app` with RLS, EXPLAIN ANALYZE for the largest tenant.
  - Files: the harness above; report `docs/benchmarks/BENCHMARK_SPIKE_02.md`; raw output `docs/benchmarks/02-spike-scale-0.1.log`.
  - Evidence (2026-12-02): tiny dry run (scale 0.0002) 4 s; scale 0.1 → 200 tenants, 5 M invitations, 5 M responses, 10 M answers, 3.87 M roll-up rows, 4.9 GB, load 463 s, total 501 s. Lists p95 ≤ 16.6 ms; roll-up dashboards p95 618.6 / 247.6 ms; raw-answer dashboard p95 2 801.9 ms (fails → roll-ups mandatory); findings 1–7 in the report.
- [x] 02-T9 Backup and restore drill on staging; destructive commands blocked outside local/CI
  - Scope (DEC-018, owner): guard + local drill + runbook now; **open sub-item: the staging drill (BLK-012)**.
  - Tests: `tests/Feature/Database/DestructiveCommandGuardTest.php` (migrate:fresh/refresh/reset/rollback and db:wipe refused on production and staging, allowed on local/testing, unknown/typo environments refused); `SchemaIntegrityTest` (snapshot `--check` passes, fails after a schema change); `tests/Feature/Kernel/TestEnvironmentTest.php` (tests always `testing` + `lumret_test`, even with `APP_ENV`/`DB_DATABASE` passed into the container); drill script `scripts/backup-drill.sh`.
  - Files: `backend/app/Kernel/Database/DestructiveCommandGuard.php` (+ `KernelServiceProvider`), `SchemaSnapshotCommand --check`, `scripts/backup-drill.sh`, `scripts/php.sh` (`APP_ENV=local`), `backend/phpunit.xml` (`<server>` pins), `docs/runbooks/BACKUP_RESTORE.md`.
  - Evidence (2026-12-02): guard tests 7 passed; mutation (guard never prohibits) → 5 failed, restored. Drill on the dev DB → counts identical (13 tables), snapshot matches, integrity OK, dump 68 K / 369 ms, restore 1 054 ms, scratch DB and dump removed. Found and fixed: `APP_ENV=local` from `php.sh` overrode phpunit's forced `<env>` (Laravel reads `$_SERVER` first) → `<server>` pins; proven with `DB_DATABASE=lumret APP_ENV=production` passed in (test passes; without the fix it fails). `dev.sh check` exit 0 — PHPStan `[OK] No errors`, **Pest 161 passed (507 assertions)**; dev data intact.

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Schema v1, ERD, seed framework, demo tenants, integrity suite, benchmark report, backup runbook.

## 7. Acceptance criteria
- [x] RLS denies all rows without tenant context and foreign rows with it (02-T3 `RowLevelSecurityTest`, 02-T4 `CoreTablesTest`)
- [x] Integrity suite green (02-T7 `SchemaIntegrityTest`, `DataIntegrityTest`; `lumret:db:integrity` OK on dev, test and restored databases)
- [x] Benchmark queries meet TESTING_STRATEGY targets — at 1/10 scale with extrapolation (DEC-017, `docs/benchmarks/BENCHMARK_SPIKE_02.md`); full-volume confirmation on staging open (BLK-012)
- [x] Seeders refuse to run in production (02-T6 `SeedingTest`; real `db:seed` in production → `SeedingRefused`)

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-02-complete` created after approval.

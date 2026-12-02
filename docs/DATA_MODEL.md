# Data model (logical model and ERD v1)

Status: **v1, Phase 02 (task 02-T1)**. This document is the logical model of the whole LUMRET database. The tables of
Phase 02 (§5) are specified column by column; the tables of later phases (§6) are specified at entity level and get
their columns in the owning phase's requirement spec. Changes to this document follow the owning phase's tasks.

Principles come from [ARCHITECTURE.md](ARCHITECTURE.md) §5–§6. Where this document is more specific, it is binding
for migrations; the data-integrity suite (02-T7) checks the rules marked **[checked]**.

## 1. Naming and types

| Item | Rule |
|---|---|
| Schema | single schema `public`; one database per environment (DEC-003: a fresh database, nothing imported) |
| Table names | plural `snake_case`, prefixed by nothing; module ownership recorded in §6, not in the name |
| Internal id | `id bigint generated always as identity` **[checked]** — never exposed in URLs or APIs |
| Public id | `public_id text` — random token (≥ 128 bits, URL-safe), unique; only on entities that appear in URLs/APIs |
| Tenant column | `tenant_id bigint not null` on every tenant-owned table **[checked]** |
| Keys of tenant tables | `primary key (tenant_id, id)`; foreign keys to tenant tables are composite `(tenant_id, x_id) → (tenant_id, id)` so a row can never point into another tenant **[checked]** |
| Indexes | led by `tenant_id` on tenant tables **[checked]** |
| Timestamps | `timestamptz`, UTC; `created_at`, `updated_at` not null with defaults; soft delete only where a feature needs it (`deleted_at`) |
| Case-insensitive keys | `citext` (e-mail, slugs, codes) or a normalised companion column with a unique index; collation semantics pending BLK-001 (R3.1) |
| Enumerations | `text` + `check (col in (...))` (adding a value = an expand migration); no PostgreSQL enum types (cannot drop values) |
| Money / scores | `numeric` with explicit precision; never `float` |
| Open shapes | `jsonb` only for: versioned survey definitions, AI artifact specs, provider payloads, audit diffs, tenant setting values |
| Personal data | envelope-encrypted columns (`bytea`) + blind-index columns (`bytea`, HMAC) for lookup; never in logs, audit diffs or outbox payloads |

## 2. Database roles

| Role | Laravel connection | Login | Purpose | RLS |
|---|---|---|---|---|
| `lumret_owner` | `pgsql_owner` | yes (migrations only) | owns schema and tables; runs `php artisan migrate --database=pgsql_owner`; never used by request handling | tables use `force row level security`, so the owner is subject to the policies too — **except** where it is a superuser (local Docker, CI), which always bypasses RLS |
| `lumret_app` | `pgsql` (default) | yes | the API, runtime and tenant-aware jobs; DML only, no DDL, no access to `migrations` | **subject to RLS**, `NOSUPERUSER NOBYPASSRLS` **[checked]** |
| `lumret_platform` | `pgsql_platform` | yes | named cross-tenant jobs (outbox publisher, partition maintenance, roll-ups, retention); every use is audited | `NOBYPASSRLS`; sees all rows through the explicit `platform_access` policy on each tenant table |
| `lumret_readonly` | — | no (until a consumer exists) | support/reporting read access | `SELECT` only, subject to RLS |

- Roles are cluster-level objects with passwords, so they are **provisioned outside migrations** by
  `infra/docker/postgres/roles.sql` (idempotent; passwords as psql variables): locally by `scripts/dev.sh` (`setup`/`up`,
  passwords `LUMRET_DB_APP_PASSWORD` / `LUMRET_DB_PLATFORM_PASSWORD` generated into `.env`), in CI by the backend job,
  in production by the deployment (Phase 18).
- **Privileges** are schema objects, so a migration applies them (`2026_12_02_000002_grant_application_roles`): schema
  usage, DML on all tables and default privileges for future tables; the migration ledger is owner-only. Tables that
  need narrower rights (append-only `audit_events`, platform-only tables) revoke in their own migration.
- No role has `BYPASSRLS` (creating one needs superuser rights, which managed PostgreSQL services do not grant).
- Locally the api container also receives the owner credentials so `dev.sh` can migrate; production runs migrations
  as a separate release step with its own credentials (Phase 18).

## 3. Tenant isolation (row-level security)

Every tenant-owned table:

```sql
alter table <t> enable row level security;
alter table <t> force row level security;
create policy tenant_isolation on <t>
  using      (tenant_id = nullif(current_setting('app.tenant_id', true), '')::bigint)
  with check (tenant_id = nullif(current_setting('app.tenant_id', true), '')::bigint);
```

- `App\Kernel\Database\Rls::enableTenantIsolation($table)` (migrations) creates exactly this, plus
  `create policy platform_access on <t> to lumret_platform using (true) with check (true)`.
- The application sets the context per transaction with `App\Kernel\Database\TenantDatabase::transaction()`:
  `select set_config('app.tenant_id', <TenantContext::id()>, true)` (≙ `set local`, ends with the transaction, never
  leaks on a pooled connection). The value comes from `TenantContext` only, never from request input; without a
  context the call throws `TenantContextMissing`.
- Without context the setting is empty → `null` → the comparison is never true → **zero rows** (SEC-XT-11).
- `App\Kernel\Database\RlsAudit` lists every table with a `tenant_id` column (plus `tenants`) that lacks RLS, `force`,
  a `tenant_isolation` policy reading `app.tenant_id`, or `platform_access`; `RowLevelSecurityTest` fails the build when
  the migrated schema has any violation **[checked]**.
- `tenants` is the root: its policy compares `id` instead of `tenant_id` (§5.2).
- **User isolation** (DEC-020): global, user-owned tables — `users` (on `id`) and tables with `user_id` but no
  `tenant_id` (`user_mfa_totp`, `mfa_recovery_codes`, `password_reset_tokens`) — use the same shape with policy
  `user_isolation` on `nullif(current_setting('app.user_id', true), '')::bigint` (`Rls::enableUserIsolation`);
  `RlsAudit` checks both kinds **[checked]**.
- Platform tables (no `tenant_id`, e.g. `feature_flags`, `seed_runs`) have no RLS; `lumret_app` gets only the grants it needs (02-T3).

## 4. Partitioning

Declarative range partitioning by month on the event timestamp. Partition key is part of the primary key, therefore
partitioned tenant tables use `primary key (tenant_id, id, <ts>)`. Partitions are created ahead (02-T5), named
`<table>_yYYYYmMM`, and dropped/detached by a retention job only after the retention period of the table.

| Table (owning phase) | Partition key | Retention (proposal, owner sign-off) |
|---|---|---|
| `audit_events` (02) | `occurred_at` | 24 months |
| `invitations` (09) | `created_at` | per tenant data-retention setting |
| `delivery_attempts` (09) | `attempted_at` | 13 months |
| `responses` (10) | `started_at` | per tenant data-retention setting |
| `answers` (10) | `started_at` (copied from the response) | follows `responses` |
| `import_rows` (08) | `created_at` | 3 months |
| `ai_usage` (15) | `occurred_at` | 24 months |

**Mechanics (02-T5, migration `2026_12_02_000004_create_partition_management`)**
- Registry `partitioned_tables (table_name, retention_months, months_ahead)`; `null` retention keeps every partition.
  Readable by `lumret_platform` only; rows are added by the migration that creates a partitioned table.
- Partition DDL runs in two `SECURITY DEFINER` functions owned by the schema owner, executable only by `lumret_platform`
  and only for registered tables: `lumret_ensure_partitions(table, from, months)` (creates missing **UTC** months,
  idempotent) and `lumret_drop_expired_partitions(table, today)` (drops partitions whose month ended on or before
  `month(today) − retention`).
- Each partitioned table has a `<table>_default` partition as a safety net. Rows waiting there for a month block the
  creation of that month's partition (PostgreSQL refuses) — the maintenance run reports the table as failed.
- Every partition has **no** direct privileges for `lumret_app`, `lumret_platform`, `lumret_readonly` (a partition
  queried directly would skip the parent's RLS); `RlsAudit` reports any partition that is directly accessible **[checked]**.
- `php artisan lumret:partitions:maintain` (scheduled daily 02:15 UTC, `withoutOverlapping`, `onOneServer`) creates the
  current month + `months_ahead` and drops expired partitions for every registered table; one failing table does not
  stop the others; exit code 1 if any failed.

Foreign keys **into** partitioned tables are supported by PostgreSQL 16 only when they reference the full key; where
a child needs to reference a partitioned parent (e.g. `answers → responses`) the child carries the parent's partition
key column.

## 5. Phase 02 tables (specified)

### 5.1 ERD

```mermaid
erDiagram
    tenants ||--o{ tenant_modules : "enables"
    tenants ||--o{ tenant_settings : "configures"
    tenants ||--o{ tenant_feature_flags : "overrides"
    feature_flags ||--o{ tenant_feature_flags : "is overridden by"
    tenants |o--o{ audit_events : "scopes"
    tenants |o--o{ outbox_messages : "scopes"

    tenants {
        bigint id PK
        text public_id UK
        citext slug UK
        text name
        text status "active | suspended | closed"
        boolean sending_paused
        text default_locale "cs | sk | de | hu | pl | en"
        text timezone
        timestamptz created_at
        timestamptz updated_at
    }
    tenant_modules {
        bigint tenant_id PK,FK
        bigint id PK
        text module UK "with tenant_id"
        boolean enabled
        timestamptz created_at
        timestamptz updated_at
    }
    tenant_settings {
        bigint tenant_id PK,FK
        bigint id PK
        text key UK "with tenant_id"
        jsonb value
        timestamptz created_at
        timestamptz updated_at
    }
    feature_flags {
        bigint id PK
        text key UK
        text description
        boolean default_enabled
        timestamptz created_at
        timestamptz updated_at
    }
    tenant_feature_flags {
        bigint tenant_id PK,FK
        bigint id PK
        bigint feature_flag_id FK
        boolean enabled
        timestamptz created_at
        timestamptz updated_at
    }
    audit_events {
        bigint tenant_id "null = platform event"
        bigint id PK
        timestamptz occurred_at PK "partition key"
        text actor_type
        bigint actor_id
        bigint impersonator_id
        text action
        text subject_type
        bigint subject_id
        text request_id
        jsonb changes "no personal data"
    }
    outbox_messages {
        bigint tenant_id "null = platform message"
        bigint id PK
        text event_type
        jsonb payload "no personal data"
        timestamptz occurred_at
        timestamptz available_at
        timestamptz published_at
        integer attempts
        text last_error
    }
    seed_runs {
        bigint id PK
        text seeder
        text version
        text checksum
        text environment
        timestamptz ran_at
    }
```

### 5.2 Table notes

| Table | Kind | Notes |
|---|---|---|
| `tenants` | root | Platform-created (DEC-004). RLS policy compares `id` (not `tenant_id`) with `app.tenant_id`, so the application sees only its own tenant row. `sending_paused` implements R1.7. |
| `tenant_modules` | tenant | Which modules (package) a tenant has; capability = role ∩ package (R1.4) builds on it in Phase 04. Unique `(tenant_id, module)`. |
| `tenant_settings` | tenant | Key/value settings; `value jsonb` validated by a typed settings DTO per key. Unique `(tenant_id, key)`. |
| `feature_flags` | platform | Global flag definitions (e.g. future self-service sign-up, DEC-005). Unique `key`. |
| `tenant_feature_flags` | tenant | Per-tenant override; unique `(tenant_id, feature_flag_id)`. |
| `audit_events` | tenant + platform, partitioned | Append-only (no `update`/`delete` grants for `lumret_app`). `tenant_id` nullable for platform events; such rows are invisible under RLS. PK `(id, occurred_at)`, index `(tenant_id, occurred_at)`. Actor/subject are internal ids; `impersonator_id` set during impersonation (R1.6). |
| `outbox_messages` | tenant + platform | Written in the same transaction as the domain change; published by a `lumret_platform` job with `for update skip locked`; idempotent consumers. Index on `(published_at, available_at)` for unpublished rows. |
| `seed_runs` | platform | Records each seeder run; unique `(seeder, version)` makes the reference-data seeder idempotent (02-T6). |

### 5.3 Privileges and constraints (implemented in 02-T4, migration `2026_12_02_000003_create_core_tables`)

| Table | `lumret_app` | `lumret_platform` | Constraints beyond keys |
|---|---|---|---|
| `tenants` | select, update (own row under RLS) — no insert/delete | all DML (via `platform_access`) | status ∈ active/suspended/closed; locale ∈ cs/sk/de/hu/pl/en; `public_id` 22 base64url chars (`App\Kernel\Ids\PublicId`); slug lower-case `[a-z0-9-]`, ≤ 63, citext-unique; name/timezone not blank; defaults `active`, `cs`, `Europe/Prague` |
| `tenant_modules` | DML under RLS | DML | module `^[a-z][a-z0-9_]*$`; unique per tenant |
| `tenant_settings` | DML under RLS | DML | dotted key; unique per tenant |
| `feature_flags` | select only | DML | key `^[a-z][a-z0-9_]*$`, unique |
| `tenant_feature_flags` | DML under RLS | DML | FK to `feature_flags` (restrict); unique per tenant+flag |
| `audit_events` (+ partitions) | select, insert under RLS | select, insert | append-only: no update/delete/truncate for either role; partitions (incl. `audit_events_default`) not accessible directly; actor_type ∈ user/api_client/system/platform; action `domain.verb` |
| `outbox_messages` | select, insert under RLS | DML | event_type `domain.event`; attempts ≥ 0; partial index on unpublished rows |
| `seed_runs` | none | DML | unique `(seeder, version)` |

All tenant tables reference `tenants(id)` with `on delete restrict` (`Conventions::belongsToTenant`).

Nullable `tenant_id` in `audit_events` and `outbox_messages` is a deliberate exception to "`tenant_id not null`":
both tables also carry platform-level records. The CI check (02-T3) lists them as known exceptions; RLS still applies.

## 6. Logical model of later phases (entity level)

Each module owns its tables; other modules access them only through the module's application services (ARCHITECTURE §4).
All entities below are tenant-owned unless marked *platform*. ⧗ = partitioned.

| Module (phase) | Entities |
|---|---|
| Identity (03) | **implemented (03-T2, migration `2026_12_02_000006`)**: `users` (global, user isolation; e-mail `citext` unique; argon2id hash; status, locale, `is_platform_admin`, `auth_version`), `user_invitations` (tenant-owned; token stored as sha256 hex, unique; 7-day expiry), `password_reset_tokens` (platform role only), `user_mfa_totp` (encrypted secret, last used step), `mfa_recovery_codes` (hashed, single use). Sessions are in Redis (DEC-019). |
| Tenancy & authorization (04) | packages *platform*, package_capabilities *platform*, roles, role_capabilities, memberships (user ↔ tenant, role), impersonation_sessions |
| Administration (05) | invitations_to_join, api_clients (hashed secrets), sms_channels, sending_pauses (history of `tenants.sending_paused`) |
| Visibility (06) | divisions (tree: `parent_id` + materialised path), membership_divisions, visibility_policies, visibility_policy_rules |
| Surveys (07) | touchpoints, surveys, survey_versions (`definition jsonb`, immutable once published), custom_fields, field_options, languages, message_templates, channel_settings, reminder_schedules |
| Respondents & imports (08) | respondents (encrypted personal data + blind indexes; unique `(tenant_id, email_bidx)`), respondent_field_values, imports (idempotency key unique per tenant, R3.5), import_rows ⧗, blocking_rules |
| Delivery (09) | survey_requests, invitations ⧗ (unique `(tenant_id, survey_request_id)`, R4.1), delivery_attempts ⧗ (unique `(invitation_id, kind, attempt_no)`), rejections, unsubscribes, campaigns |
| Runtime / Responses (10) | responses ⧗ (one per invitation; QR/link responses without invitation), answers ⧗, response_edits (audited, R5.8) |
| Reporting (11) | metric_rollups_daily (incremental), reports, dashboards, dashboard_widgets, goals, exports |
| Cases (12) | cases, case_rules, case_events, case_comments, case_tags, rotation_pools, delegations, case_notifications (unique per case+rule+window, R6.5) |
| Reviews (13) | review_sources, reviews, review_sync_runs |
| Terminals / Widgets (14) | terminals (device keys hashed), widget_sites (site keys, allowed origins) |
| AI (15) | ai_artifacts (`spec jsonb`), ai_tags, response_ai_tags, ai_usage ⧗, ai_budgets |
| Notifications (16) | report_schedules, report_links (signed, expiring), wallboards |
| Protocols / Content / Client extensions (17) | protocols, protocol_items; wiki_pages *platform*, news *platform*, release_notes *platform*; extension-specific tables behind capabilities |

Key relationships (all composite on `tenant_id`):

```mermaid
erDiagram
    tenants ||--o{ memberships : ""
    users ||--o{ memberships : ""
    memberships }o--|| roles : ""
    tenants ||--o{ divisions : ""
    divisions ||--o{ divisions : "parent"
    tenants ||--o{ touchpoints : ""
    touchpoints ||--o{ surveys : ""
    surveys ||--o{ survey_versions : ""
    tenants ||--o{ respondents : ""
    imports ||--o{ import_rows : ""
    import_rows |o--o| survey_requests : "creates"
    respondents ||--o{ survey_requests : ""
    survey_requests ||--o| invitations : "at most one (R4.1)"
    invitations ||--o{ delivery_attempts : ""
    invitations |o--o| responses : ""
    survey_versions ||--o{ responses : ""
    responses ||--o{ answers : ""
    responses |o--o{ cases : ""
```

## 7. Open points

- BLK-001: case-insensitive comparison semantics (R3.1) and collation for Czech sorting (R8.3) — affects `citext` vs. ICU nondeterministic collations.
- Retention periods in §4 are proposals; owner sign-off with the data-retention settings (Phase 08/18).
- Encryption key management (envelope keys, rotation) is designed with the respondent store (Phase 08); hosting/KMS is BLK-003-related.

## 8. Migration conventions (02-T2)

| Rule | How it is enforced |
|---|---|
| File `YYYY_MM_DD_HHMMSS_<snake_case>.php`, `declare(strict_types=1)`, anonymous class, `up()` **and** `down()` | `tests/Feature/Database/MigrationFilesTest.php` |
| Reversible: `down()` undoes `up()` exactly; migrations up/down/up in CI | `MigrationFilesTest` (presence) · integrity suite 02-T7 (execution) |
| Never edited after merge into a phase branch; fixes are new migrations | review + schema snapshot (02-T7) |
| Breaking changes use **expand/contract**: (1) add the new column/table, dual-write; (2) backfill in batches by a job; (3) switch reads; (4) drop the old shape in a later release | review; one phase of overlap minimum |
| Keys and columns via `App\Kernel\Database\Conventions`: `identity()`, `tenantKeys()`, `tenantForeign()`, `citext()`, `timestamps()` | `tests/Feature/Database/MigrationConventionsTest.php` (identity always, PK order, composite FK across tenants, restrict on delete, citext uniqueness, timestamptz) |
| Enumerations and other check constraints via `App\Kernel\Database\Ddl::allowedValues()` / `check()` — validated identifiers and values, no interpolated free text | `tests/Unit/Kernel/Database/DdlTest.php` (injection attempts rejected) |
| No `DB::raw`, `DB::unprepared`, interpolated `DB::statement`, `->enum()` or `create type` in migrations | `MigrationFilesTest` |
| `php artisan make:migration` produces a convention-following skeleton | `backend/stubs/migration*.stub` |
| Framework tables (`jobs`, `job_batches`, `failed_jobs`) keep Laravel's shape; they are platform tables, listed as exceptions in the integrity suite | 02-T7 |

## 9. Data-integrity suite (02-T7)

| Check | Where | When |
|---|---|---|
| **Schema snapshot**: tables, columns, constraints, indexes, RLS policies, privileges of the three roles, functions (body hash, config, ACL), extensions — partitions excluded | `App\Kernel\Database\Integrity\SchemaSnapshot`, committed file `backend/database/schema/lumret.snapshot`, `SchemaIntegrityTest` | every CI run; after adding a migration run `php artisan lumret:db:schema-snapshot` and commit the reviewed diff with it |
| **Schema rules**: primary key; `id` identity always; `tenant_id` not null (except `audit_events`, `outbox_messages`) with FK to `tenants(id)`; no `timestamp` without time zone; no `json`; every FK has an index leading with its columns; no enum types. Framework tables (`migrations`, `jobs`, `job_batches`, `failed_jobs`) exempt | `SchemaRules`, `SchemaIntegrityTest` (clean schema + one fixture per rule) | every CI run; nightly |
| **Row-level security** (§3) and directly accessible partitions (§4) | `RlsAudit` | every CI run; nightly |
| **Migrations up/down/up**: `migrate:reset` leaves only `migrations`; re-migrating yields the identical snapshot | `DataIntegrityTest` | every CI run |
| **Data invariants**: no `NOT VALID` constraints (unchecked existing rows = possible orphans); default partitions empty; outbox rows not published before they occurred. Each later module adds its invariants | `DataInvariants`, `DataIntegrityTest` | nightly `php artisan lumret:db:integrity` (03:00 UTC, exit 1 on any violation) |

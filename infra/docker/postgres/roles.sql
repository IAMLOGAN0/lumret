-- LUMRET database roles (docs/DATA_MODEL.md §2). Cluster-level objects with passwords, so they are provisioned
-- outside migrations: locally by `scripts/dev.sh` (setup/up), in CI by the backend job, in production by the
-- deployment (Phase 18). Idempotent: creates missing roles and (re)applies attributes and passwords.
--
-- Run as the schema owner, with passwords as psql variables (never in this file):
--   psql -v app_password=... -v platform_password=... -f roles.sql
-- Grants on tables are applied by migrations (2026_12_02_000002_grant_application_roles).
\set ON_ERROR_STOP on

SELECT format('CREATE ROLE %I', r)
  FROM unnest(ARRAY['lumret_app', 'lumret_platform', 'lumret_readonly']) AS r
 WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r)
\gexec

-- Application: API, public runtime, tenant-aware jobs. Always subject to row-level security.
ALTER ROLE lumret_app WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS PASSWORD :'app_password';
-- Platform: named cross-tenant jobs. No BYPASSRLS: cross-tenant access comes from an explicit per-table policy.
ALTER ROLE lumret_platform WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS PASSWORD :'platform_password';
-- Read-only: support/reporting. No login until a consumer exists.
ALTER ROLE lumret_readonly WITH NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS;

# Phase 18 — Database & production readiness

**Phase status:** `[ ] Not started` · Estimate: M (1–2 weeks)

## 1. Objective
Production-ready database and data integrity/isolation proven across the full schema.

## 2. Scope
**In scope:** Schema review, initialization runbooks, seed completeness, integrity and isolation suites at volume, production database setup, restore drill, retention policies.

**Out of scope:** Any data import from other systems (none, by decision).

## 3. Dependencies
Phases 02–17.

## 4. Features
No product features; platform/process work only.

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 18-T1 Schema review (tenant_id, RLS, composite FKs, indexes)
- [ ] 18-T2 Initialization runbooks (roles, extensions, migrations as release step, reference seeder, first platform admin)
- [ ] 18-T3 Seed completeness (every Keep feature demonstrable on demo tenants)
- [ ] 18-T4 Integrity suite at staging volume
- [ ] 18-T5 Isolation suite for every route and table; isolation report
- [ ] 18-T6 Production database setup (TLS, encryption, PITR, off-site backups, pooling, monitoring)
- [ ] 18-T7 Restore drill; RPO/RTO measured
- [ ] 18-T8 Retention policies

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Production-ready database, runbooks, reports.

## 7. Acceptance criteria
- [ ] Integrity and isolation suites green
- [ ] Restore within agreed RPO/RTO

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-18-complete` created after approval.

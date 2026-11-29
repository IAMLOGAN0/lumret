# Phase 01 — Technical foundation

**Phase status:** `[ ] Not started` · Estimate: M (1–2 weeks)

## 1. Objective
Production-shaped, empty application skeleton: Laravel API, React SPA, public runtime bundle, Docker images, CI/CD, observability, API contract skeleton, coding standards enforced by tooling.

## 2. Scope
**In scope:** Backend/frontend/runtime scaffolding; static analysis and formatting; test runners; Docker images; CI pipeline (lint, analysis, tests, contract lint, arch tests, secret scan, dependency audit, image build); health endpoints; logging/error handling; i18n scaffold; design tokens and app shell; UI preferences (theme, menu rail).

**Out of scope:** Business modules; database schema beyond framework needs.

## 3. Dependencies
Phase 00 approved.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-008 — UI preferences: light/dark theme, collapsible menu rail (reference also had a legacy/new design switch)

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 01-T1 Scaffold `backend/` (latest supported Laravel, PHP 8.4, strict types) with module folder layout and Kernel (TenantContext stub, RFC 9457 errors, request id, JSON logging)
- [ ] 01-T2 Static analysis at max level, Pint, arch tests (module boundaries), Pest/PHPUnit setup
- [ ] 01-T3 Scaffold `frontend/` (React + TS strict + Vite), router, query client, generated API client pipeline, i18n (6 locales), design tokens, app shell, error/empty/loading primitives, theme + menu rail preferences (F-008)
- [ ] 01-T4 Scaffold `runtime/` (server-rendered page + small TS bundle) for public surfaces
- [ ] 01-T5 OpenAPI skeleton `api/openapi/lumret-v1.yaml` with health endpoints and lint
- [ ] 01-T6 Docker images for api/worker/scheduler/runtime; extend `infra/docker/compose.yml`; `.env.example` complete and documented
- [ ] 01-T7 CI pipeline: all gates blocking; secret scanning; dependency audit; container build
- [ ] 01-T8 Observability baseline: OpenTelemetry, error tracking hook, log redaction of personal data
- [ ] 01-T9 Developer tooling: make/scripts targets for setup, test, verify; README quick start updated

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Running skeleton locally and in CI; health endpoints; documented setup.

## 7. Acceptance criteria
- [ ] Fresh clone → documented setup → app shell loads and `/health/ready` returns 200
- [ ] CI green with all gates blocking
- [ ] Static analysis at max level with zero errors
- [ ] App shell bundle < 250 kB gzip

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-01-complete` created after approval.

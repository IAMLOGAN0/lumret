# Phase 04 — Multi-tenancy & authorization core

**Phase status:** `[ ] Not started` · Estimate: L (2–4 weeks)

## 1. Objective
Memberships, roles, packages, capabilities, deny-by-default policies, tenant context for HTTP and jobs, audited impersonation, multi-tenant switching, audit log, cross-tenant test suite as a CI gate.

## 2. Scope
**In scope:** Capability catalogue; role ⊆ package invariant; tenant middleware; job tenant middleware; every-route-has-a-policy test; impersonation; switching between own memberships; audit events and viewer.

**Out of scope:** User/role management screens (Phase 05); data scopes (Phase 06).

## 3. Dependencies
Phase 03; capability list confirmation (BLK-001).

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-015 — Audit log viewer
- F-022 — Super-admin: company list → log in as owner
- F-023 — Super-admin: all users list
- F-024 — **Login as / impersonation / multi-account switch**

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 04-T1 Requirement spec: capability catalogue (≈150 permissions, grouped) and role semantics
- [ ] 04-T2 Tables: packages, capabilities, package_capabilities, memberships, roles, role_capabilities
- [ ] 04-T3 TenantContext resolution; `tenant` and `can:` middleware; RLS session variable; TenantAware job middleware
- [ ] 04-T4 Policy registry + build-failing test for routes without policy
- [ ] 04-T5 Impersonation (platform admins; owners within own tenant if granted; reason; time-box; banner; audit)
- [ ] 04-T6 Switch between own memberships
- [ ] 04-T7 Audit events writer + viewer API/screen
- [ ] 04-T8 Cross-tenant suite SEC-XT-01…05, 10, 11, 13, 14 in CI (blocking)

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Authorization core, capability catalogue, audit log, security suite.

## 7. Acceptance criteria
- [ ] Cross-tenant suite green and blocking
- [ ] Impersonation cannot target platform admins or other tenants
- [ ] Role editor cannot exceed package

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-04-complete` created after approval.

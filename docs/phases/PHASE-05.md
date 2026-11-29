# Phase 05 — Platform & tenant administration

**Phase status:** `[ ] Not started` · Estimate: L (2–4 weeks)

## 1. Objective
Administrator-controlled tenant creation and lifecycle; packages; tenant users and roles; settings; sending pause; SMS channels; API clients; profile; data removal; accounts views.

## 2. Scope
**In scope:** Platform admin: tenants, packages, owner invitation. Tenant admin: users, roles, settings, pause, SMS channels, API clients, removal tool, accounts/internal accounts, user access report, UI usage statistics.

**Out of scope:** Divisions and visibility (06).

## 3. Dependencies
Phase 04; platform-administration requirements confirmation (BLK-002).

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-009 — UI usage statistics (design adoption telemetry)
- F-010 — User list / add / detail (divisions, filters, group, multi-account list)
- F-011 — User groups + per-group feature flags
- F-012 — Package (feature set) per company
- F-014 — User access report
- F-016 — Pause sending per company ("status" page)
- F-017 — SMS gateway settings
- F-018 — Remove data (terminal / insights)
- F-019 — Dashboard configuration (enterprise, terminal, universal, duplicate)
- F-020 — Account requests (internal requests)
- F-021 — Own profile, avatar, language
- F-025 — Administration general settings
- F-026 — Company-wide user picker "all companies"
- F-027 — Nomination availability flag on users
- F-028 — Tenant provisioning (create company, create tenant tables)
- F-030 — Accounts list / detail / respondents / retention
- F-031 — Internal accounts list / detail / employees / tips
- F-032 — Locked page (no permission)
- F-246 — Application credentials store (e.g. link-encryption key)
- F-324 — Work item page

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 05-T1 Requirement spec (incl. platform administration requirements PA-1…PA-5, docs/requirements/INTEGRATIONS §1)
- [ ] 05-T2 Tenant creation by platform admin (profile, modules, package, owner invitation); suspend; delete with retention
- [ ] 05-T3 Package management (capability sets)
- [ ] 05-T4 User management within tenant (invite, edit, deactivate, reactivate, role, memberships)
- [ ] 05-T5 Role editor constrained by package
- [ ] 05-T6 Tenant settings: general, languages, sending pause (blocks imports and all sending), SMS channels (encrypted), API clients (hashed secrets, IP allow-list)
- [ ] 05-T7 Profile: name, avatar (object storage), language, password, MFA
- [ ] 05-T8 Data removal tool (confirmation, audit, async)
- [ ] 05-T9 Accounts and internal-accounts views; user access report; UI usage statistics; work item page
- [ ] 05-T10 Seeds/factories; parity checklist for the phase

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Administration module and screens.

## 7. Acceptance criteria
- [ ] Platform admin creates a tenant and the invited owner can log in
- [ ] Pause stops imports and sending
- [ ] No cross-tenant user operations possible

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-05-complete` created after approval.

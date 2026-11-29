# Phase 06 — Divisions & data visibility

**Phase status:** `[ ] Not started` · Estimate: M (1–2 weeks)

## 1. Objective
Division hierarchy and visibility policies (divisions, touchpoints, field filters, combinations) compiled into one Scope applied by every query.

## 2. Scope
**In scope:** Division tree, visibility policies, assignment, scope compiler, scoped queries, scope preview, saved personal filters.

**Out of scope:** Report screens (11).

## 3. Dependencies
Phase 05.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-013 — Data visibility groups
- F-080 — Divisions (hierarchy)
- F-325 — Saved personal filters for case, opportunity, website-widget and account lists

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 06-T1 Requirement spec (BUSINESS_RULES §2)
- [ ] 06-T2 Divisions with tree paths; move/rename; cycle prevention
- [ ] 06-T3 Visibility policies + rules + assignment
- [ ] 06-T4 Scope compiler and ScopedQuery; caching with invalidation
- [ ] 06-T5 Screens: tree editor, policy editor, "what can this user see" preview; saved personal filters
- [ ] 06-T6 Seeds (`demo-restricted`); scope tests

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Visibility module, screens, scope library.

## 7. Acceptance criteria
- [ ] A user scoped to "London + Electronics" sees exactly the expected rows
- [ ] Scope cannot be widened by request parameters

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-06-complete` created after approval.

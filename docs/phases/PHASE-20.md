# Phase 20 — Pilot, UAT, production readiness & controlled launch

**Phase status:** `[ ] Not started` · Estimate: L (2–4 weeks + hypercare)

## 1. Objective
Launch safely: parity verification, pilot deployment, user acceptance testing, production readiness review, controlled onboarding waves.

## 2. Scope
**In scope:** Pilot customers onboarded fresh, UAT per role, readiness review (SLOs, on-call, legal, support), launch waves with capacity limits and kill switches, customer communication.

**Out of scope:** Import of historical data (none).

## 3. Dependencies
Phase 19.

## 4. Features
No product features; platform/process work only.

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 20-T1 Feature parity verification report (220 features)
- [ ] 20-T2 Pilot deployment
- [ ] 20-T3 User acceptance testing per role
- [ ] 20-T4 Production readiness review
- [ ] 20-T5 Controlled launch waves with hypercare
- [ ] 20-T6 Customer communication pack

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Live LUMRET with onboarded customers.

## 7. Acceptance criteria
- [ ] Pilot and UAT signed off
- [ ] First wave within SLOs
- [ ] Owner approval

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-20-complete` created after approval.

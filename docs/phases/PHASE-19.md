# Phase 19 — End-to-end, performance & security testing

**Phase status:** `[ ] Not started` · Estimate: L (2–4 weeks)

## 1. Objective
Prove functional, performance, security, accessibility and operability gates at production volume.

## 2. Scope
**In scope:** Playwright suite per role/channel, load and soak tests, fault injection, external penetration test, accessibility audit, operational readiness, feature coverage audit.

**Out of scope:** —

## 3. Dependencies
Phase 18.

## 4. Features
No product features; platform/process work only.

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 19-T1 End-to-end suite on seeded staging
- [ ] 19-T2 Load/soak tests to targets
- [ ] 19-T3 Fault injection incl. IDEM suite at volume
- [ ] 19-T4 External penetration test; fix critical/high
- [ ] 19-T5 Accessibility audit (WCAG 2.2 AA)
- [ ] 19-T6 Operational readiness (runbooks, alerts, game day, DR)
- [ ] 19-T7 Feature coverage audit: all 220 features completed or approved deferral

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Test, pen-test and readiness reports.

## 7. Acceptance criteria
- [ ] All gates met; no open critical/high findings

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-19-complete` created after approval.

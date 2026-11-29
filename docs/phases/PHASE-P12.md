# Phase P12 — Early pilot gate (optional)

**Phase status:** `[ ] Not started` · Estimate: M (1–2 weeks + pilot period)

## 1. Objective
Onboard one real customer (fresh) for the core loop after Phase 12 — only if every gate criterion passes.

## 2. Scope
**In scope:** Core loop: configure → import → send e-mail/SMS → collect → reports → cases.

**Out of scope:** Phases 13–17 features.

## 3. Dependencies
Phases 01–12 completed; pilot customer chosen (BLK-007).

## 4. Features
No product features; platform/process work only.

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] P12-G1 Cross-tenant suite green for all routes in scope
- [ ] P12-G2 Idempotency fault-injection suite green; duplicate-send alert verified
- [ ] P12-G3 Full regression green; no skipped tests
- [ ] P12-G4 Integrity suite green; production restore drill passed
- [ ] P12-G5 Security review of pilot surfaces; no open critical/high
- [ ] P12-G6 Rollback rehearsed (flags, previous release); communication template
- [ ] P12-G7 Monitoring, alerts, support channel; DPA signed
- [ ] P12-G8 Owner written approval

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Pilot plan, weekly pilot reports, exit decision.

## 7. Acceptance criteria
- [ ] All gate items G1–G8 `[x]`
- [ ] Pilot period completes without Sev-1

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-P12-complete` created after approval.

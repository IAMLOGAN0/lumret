# Phase 13 — External reviews & social

**Phase status:** `[ ] Not started` · Estimate: L (2–4 weeks)

## 1. Objective
Review sources (OAuth and feed platforms), scheduled sync with status, review list and review reports.

## 2. Scope
**In scope:** Sources, OAuth connect, fetchers per platform, sync jobs, reviews, review reports on the metrics engine, i18n.

**Out of scope:** AI on reviews (15).

## 3. Dependencies
Phases 06, 11A.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-160 — Review sources list/add/edit/preview
- F-161 — OAuth connect Google / Meta (Facebook, Instagram) / LinkedIn
- F-162 — Review fetching per platform (Google, Facebook, Instagram, LinkedIn, Heureka, Firmy.cz, Booking)
- F-163 — Feedbacks list
- F-164 — Google / Heureka / Firmy reports (score, frequency, progress, segment, distribution)
- F-165 — Review i18n

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 13-T1 Requirement spec per platform
- [ ] 13-T2 Fetcher interface + fetchers (Google, Facebook, Instagram, LinkedIn, Heureka, Firmy.cz, Booking) with recorded-fixture tests
- [ ] 13-T3 OAuth flows (state/PKCE, encrypted tokens, refresh, reconnect)
- [ ] 13-T4 Sync scheduler (one job per source, status, backoff)
- [ ] 13-T5 Reviews store (unique per source + external id); list; reports

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Reviews module.

## 7. Acceptance criteria
- [ ] Fetcher tests green on recorded fixtures
- [ ] Sync idempotent

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-13-complete` created after approval.

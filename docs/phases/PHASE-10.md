# Phase 10 — Survey runtime & response collection

**Phase status:** `[ ] Not started` · Estimate: L (3–5 weeks)

## 1. Objective
Fast public survey runtime with autosave, 3-hour resume (configurable), completion lock, scanner-click protection before save, QR and link surveys, and a single response store.

## 2. Scope
**In scope:** Opaque links; renderer for published versions and templates; autosave; resume/lock; robot guard; response write path + events; QR/link surveys; thank-you pages; staff add/upload/edit of responses.

**Out of scope:** Terminals and widgets (14).

## 3. Dependencies
Phases 07, 09.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-054 — Add responses manually / upload responses (incl. client "client extension G")
- F-110 — Public survey page (several link forms, language selection)
- F-111 — E-mail embedded score buttons → AJAX save
- F-112 — Real-time incremental saving (partial, level, custom, contact)
- F-113 — Resume unfinished survey within 3 h; no re-fill after completion
- F-114 — E-mail scanner (robot) click protection
- F-115 — QR survey
- F-116 — Feedback / thank-you pages
- F-117 — Conference score page
- F-118 — Combine reference result tables into common table
- F-119 — Duplicate-survey and robot-survey clean-ups
- F-120 — Respondent geolocation from IP address
- F-121 — Public CSRF token endpoint
- F-304 — Staff edit of an individual response (score, survey fields, division, language, touchpoint)

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 10-T1 Requirement spec (BUSINESS_RULES §5)
- [ ] 10-T2 Opaque public tokens for invitation, score, resume, unsubscribe
- [ ] 10-T3 Runtime renderer (all question types, themes, languages, accessibility)
- [ ] 10-T4 Scanner-click protection: GET never records; human-interaction POST; suspects excluded from metrics
- [ ] 10-T5 Autosave per answer; resume window; completion lock; auto-close switch
- [ ] 10-T6 Response store write path + ResponseCompleted event
- [ ] 10-T7 QR and link surveys with abuse limits; thank-you pages
- [ ] 10-T8 Staff add/upload responses; audited edit of a response
- [ ] 10-T9 Burst load test; seeds; parity checklist

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Runtime, response store.

## 7. Acceptance criteria
- [ ] p95 TTFB < 300 ms at 1,000 concurrent respondents per tenant
- [ ] Simulated scanner clicks record nothing
- [ ] Resume/lock rules pass boundary tests

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-10-complete` created after approval.

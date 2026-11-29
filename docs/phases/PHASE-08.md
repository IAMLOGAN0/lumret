# Phase 08 — Respondents & imports

**Phase status:** `[ ] Not started` · Estimate: L (2–4 weeks)

## 1. Objective
Respondent store with encrypted personal data and four import paths (manual, CSV/Excel, API, SFTP) producing duplicate-free invitation requests; blocking rules; respondent views; erasure.

## 2. Scope
**In scope:** Respondents, imports, mapping, staging, idempotency keys, blocking, respondent list/detail/analytics, URL generator, admin respondents page, erasure and export of personal data, deletion of a survey/response; import compatibility layer if DEC-006 applies.

**Out of scope:** Validation/frequency at send time (09).

## 3. Dependencies
Phase 07; import-compatibility evidence (BLK-004).

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-040 — Manual respondent add
- F-041 — Bulk CSV/Excel import with mapping, verify, import
- F-042 — SFTP automatic import (copy → process → import)
- F-043 — REST import API (asynchronous, chunked processing)
- F-044 — Synchronous single-request import variant
- F-045 — Bulk JSON import variant (backend only in reference)
- F-046 — Update respondents via API
- F-047 — Response list via API
- F-048 — API credentials / interface page
- F-049 — Blocking conditions (exclude at import)
- F-051 — All respondents / survey lists / respondent detail
- F-056 — URL generator for link surveys + document
- F-057 — Survey-field value de-duplication
- F-058 — Delete a survey/response
- F-059 — Respondent data erasure (GDPR)
- F-060 — Second-database importer
- F-305 — Respondent detail analytics (score trend, recommendation chart, retention/review history, latest comments, activities)
- F-316 — Admin respondents page (search, update, remove respondent and their surveys — tenant-scoped)

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 08-T1 Requirement spec (BUSINESS_RULES §3)
- [ ] 08-T2 Respondents with envelope-encrypted personal data and blind indexes; customer-field overwrite per e-mail
- [ ] 08-T3 Import jobs, staging rows, invitation requests with unique idempotency key, field values
- [ ] 08-T4 CSV/Excel: streamed upload, mapping, saved mappings, verify step, chunked processing, progress
- [ ] 08-T5 Import API `/import/v1` (+ compatibility layer per DEC-006 if evidence requires)
- [ ] 08-T6 SFTP ingest: a row is marked processed only after commit
- [ ] 08-T7 Manual add; blocking rules; within-import duplicate detection
- [ ] 08-T8 Respondent list/detail/analytics; URL generator; admin respondents; erasure + export; survey/response deletion (audited)
- [ ] 08-T9 Seeds; idempotency tests; parity checklist

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Respondents and imports modules, screens, import API.

## 7. Acceptance criteria
- [ ] Same import submitted twice creates no duplicate requests
- [ ] 100k-row synthetic file imports within target with flat memory
- [ ] Crash mid-import loses no rows

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-08-complete` created after approval.

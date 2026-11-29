# Phase 17 — Protocols, content & client extensions

**Phase status:** `[ ] Not started` · Estimate: L (2–5 weeks)

## 1. Objective
Handover protocols (web + mobile API), wiki/news/release notes, mobile privacy page, and every client extension behind capabilities; internal tooling features preserved per DEC-002.

## 2. Scope
**In scope:** Protocols and mobile API (OpenAPI contract), content module, client extensions A–H, nominations, demo/voice and custom survey pages, internal tools (non-public).

**Out of scope:** —

## 3. Dependencies
Phase 05 (and 11 for extension reports); mobile app requirements (BLK-002).

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-140 — Monthly driver nominations & voting
- F-225 — Handover protocols web (list, all, add, edit, detail, PDF)
- F-226 — Handover protocols mobile API (token auth, OpenAPI contract)
- F-227 — Protocol crons: hourly e-mails, admin notifications, Dropbox sync, temp-PDF clean-up
- F-228 — Mobile app problem reports and their admin listing
- F-229 — Mobile API docs page
- F-230 — Wiki (main + ISI wiki), wiki manager
- F-231 — Company news + read tracking + popup
- F-232 — Release notes
- F-233 — Video manual
- F-234 — Client extension C employee survey
- F-235 — Client extension D temperature / weather
- F-236 — Demo voice
- F-237 — Client extension A: regional reports and notifications
- F-238 — Client extension B report, client extension F import, client extension E fixes
- F-239 — Activity popover and news popup in the app chrome
- F-240 — Tenant schema maintenance jobs (reference-specific)
- F-241 — Test and debug tools (internal only, never public)
- F-242 — Unused screens and handlers in reference (catalogued for completeness)
- F-243 — Table backup command
- F-244 — One-off data-fix tools
- F-245 — Old-data XML imports
- F-317 — Mobile app privacy page
- F-318 — Demo survey generator script
- F-320 — Client-specific user list (client extension B) and driver filter
- F-321 — Encryption helper endpoints (client extension H and generic)
- F-323 — Custom survey page

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 17-T1 Requirement spec per item; implementation-approach decisions with owner (never removal)
- [ ] 17-T2 Content: wiki, news with read tracking and popup, release notes, video manual
- [ ] 17-T3 Protocols: types, files/photos/signatures, PDF, e-mail, file-storage sync, mobile API from the OpenAPI contract
- [ ] 17-T4 Client extensions as capability-gated sub-modules (no tenant-id checks)
- [ ] 17-T5 Internal tools (non-public, admin-only) for items preserved by DEC-002

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Content, protocols and extension modules.

## 7. Acceptance criteria
- [ ] Mobile API contract tests green
- [ ] Each extension demonstrable on a demo tenant

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-17-complete` created after approval.

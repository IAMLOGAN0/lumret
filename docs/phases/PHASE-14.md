# Phase 14 — Terminals & website widgets

**Phase status:** `[ ] Not started` · Estimate: L (3–5 weeks)

## 1. Objective
Terminal and widget channels writing into the response store with secure device/site authentication, configuration, schedules, runtime and response lists.

## 2. Scope
**In scope:** Terminal configuration, devices, schedules, terminal runtime (QR, external link, preview, device UI), widget sites/rules/config API/loader/submission/preview, response lists, dashboard.

**Out of scope:** Reports (merged into 11).

## 3. Dependencies
Phases 10, 11A; terminal runtime requirements confirmation (BLK-002).

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-190 — Terminal touchpoints + pages (overview, NPS, levels, custom, contact, thanks, texts, design, employees, terminals)
- F-191 — Terminal dashboard
- F-194 — Respondent list/detail, response removal
- F-195 — Scheduled touchpoint switching on terminals
- F-196 — Terminal runtime (device UI)
- F-197 — Conference terminal score page
- F-200 — Websites/widgets settings (general, targeting, NPS page, levels, custom, free comment, contacts, thanks, preview)
- F-201 — Widget data API (embed)
- F-202 — Widget preview
- F-204 — Website-widget response list/detail
- F-205 — Tracking-code verification
- F-322 — Terminal response save; survey column update

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 14-T1 Requirement spec (INTEGRATIONS §2–§3)
- [ ] 14-T2 Terminal devices (hashed device keys), schedules, employees, design, ambassador image
- [ ] 14-T3 Terminal runtime web app (device UI, QR entry, external link, preview)
- [ ] 14-T4 Widgets: site keys, allowed origins, targeting, config API, loader with SRI, submission, preview
- [ ] 14-T5 Response lists/detail; removal capability; terminal dashboard
- [ ] 14-T6 Protocol contract tests; seeds (`demo-terminal`)

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Terminals and widgets modules.

## 7. Acceptance criteria
- [ ] Emulated terminal and test website submit responses that appear in reports

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-14-complete` created after approval.

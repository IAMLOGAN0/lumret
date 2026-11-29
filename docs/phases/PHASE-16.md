# Phase 16 — Notification reports, displays & scheduled reports

**Phase status:** `[ ] Not started` · Estimate: M (1–3 weeks)

## 1. Objective
Scheduled e-mail reports with secure landing pages and wallboard displays via signed, scoped tokens; daily reports; event-following pages.

## 2. Scope
**In scope:** Scheduled reports, blocks, recipients, schedules, report links, displays, config screens, token lifecycle, daily e-mail report, survey e-mail from schedules, event-following pages.

**Out of scope:** —

## 3. Dependencies
Phase 11.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-220 — Notification report configuration (per module), preview, duplicate
- F-221 — Scheduled notification report e-mails + landing page
- F-222 — External display configuration
- F-223 — Public external display / wallboard
- F-224 — Event-following pages (important events, solved events, targets) and static display prototypes
- F-319 — Survey e-mail sending from the notification cron
- F-326 — Daily e-mail report cron

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 16-T1 Requirement spec
- [ ] 16-T2 Scheduled reports + e-mail rendering
- [ ] 16-T3 Report links (hashed token, frozen scope, expiry)
- [ ] 16-T4 Displays (hashed token, layout, refresh) + public display page
- [ ] 16-T5 Configuration screens, preview, duplicate; token lifecycle
- [ ] 16-T6 Event-following pages; daily report

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Notifications module.

## 7. Acceptance criteria
- [ ] Tokens cannot read other tenants or other blocks
- [ ] Schedules fire once per window

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-16-complete` created after approval.

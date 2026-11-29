# Phase 12 — Cases: retention, opportunity & internal requests

**Phase status:** `[ ] Not started` · Estimate: XL (4–7 weeks)

## 1. Objective
One case model for all case types and sources with rules, assignment, rotation, delegation, escalation, notifications, templates, communication and statistics.

## 2. Scope
**In scope:** Cases, events, comments, tags, attachments; rule engine; rotation; vacation delegation; escalations; e-mail templates; inbound replies; statistics; export; activity timeline; internal-request categories and fields; decreasing-score rules.

**Out of scope:** AI drafts (15).

## 3. Dependencies
Phases 11A, 09.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-055 — Communication list (respondent e-mail replies) + attachment download
- F-170 — Insights retention: overview / opened / closed / follow-up / case detail
- F-171 — Auto-open rules (conditions on answers + import data, responsible person, rotation)
- F-172 — Case opening on survey completion / manually
- F-173 — Case opening by cron (decreasing average; responses without comments)
- F-174 — Opportunity overview / opened / closed
- F-175 — AI auto-tagging → opportunities; keyword tagging rules
- F-176 — Case work: statuses, delegation, comments, follow-up, activity timeline, priority
- F-177 — Respondent e-mail replies captured from mailbox into case
- F-178 — Notifications & escalations hourly/daily/weekly
- F-179 — Vacancy (out-of-office) delegation auto-update
- F-180 — Terminal retention
- F-181 — Website-widget retention
- F-182 — Internal retention (cases raised internally)
- F-183 — Respondent tips
- F-306 — Internal-request categories, custom fields and filter blocks
- F-307 — Terminal decreasing-score retention rules
- F-308 — Case e-mail templates (rich text, defaults, image upload, attachments)
- F-309 — Case statistics and respondent communication (responsible-person, employee, long-open reports; message/comment to respondent)
- F-310 — Case export to Excel
- F-314 — Activity timeline (save, history, seen, remove)

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 12-T1 Requirement spec (BUSINESS_RULES §6)
- [ ] 12-T2 Case model and status workflows
- [ ] 12-T3 Rule engine (answers, scores, fields, channel; decreasing average; no-comment rule) — idempotent per response+rule
- [ ] 12-T4 Assignment, rotation pools, vacation delegation with auto-revert
- [ ] 12-T5 Notifications/escalations hourly/daily/weekly (unique per case, rule, window)
- [ ] 12-T6 Case e-mail templates; respondent communication; inbound replies (provider webhook); attachments with policy-checked download
- [ ] 12-T7 Screens: overview, opened, closed, follow-up, detail, statistics, export, activity timeline, internal-request categories
- [ ] 12-T8 Seeds; notification idempotency tests; parity checklist

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Cases module and screens.

## 7. Acceptance criteria
- [ ] Rule scenarios open exactly the expected cases
- [ ] No duplicate notifications under retries

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-12-complete` created after approval.

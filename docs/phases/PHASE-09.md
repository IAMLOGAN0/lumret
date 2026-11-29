# Phase 09 — Invitation engine & delivery

**Phase status:** `[ ] Not started` · Estimate: XL (4–6 weeks)

## 1. Objective
Exactly-once-effect delivery of invitations and reminders by e-mail and SMS with validation, frequency rules, delays/windows, campaigns, tracking, unsubscribe and kill switches.

## 2. Scope
**In scope:** State machine, validator, frequency ledger, dispatcher with claim, delivery attempts, providers + webhooks, reminders, manual campaigns, resend policies, opened tracking, unsubscribe, queue/sent views, response tracking list, kill switches, scheduled tasks.

**Out of scope:** WhatsApp (DEC: new feature decision).

## 3. Dependencies
Phase 08; scheduling requirements (docs/requirements/INTEGRATIONS §4); provider choice (BLK-006).

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-050 — Duplicate / validity / frequency / unsubscribe rejection
- F-090 — Automatic invitation sending (validate → queue → job claim → send)
- F-091 — E-mail delivery via local MTA
- F-092 — SMS delivery via SMS gateway (+ extra channels)
- F-093 — Manual sending wizard + batch sender
- F-094 — Delayed sending / sending windows
- F-095 — Automatic reminders
- F-096 — Manual reminders
- F-097 — Additional mail
- F-098 — Mail body preparation step (no-op in reference)
- F-099 — Queue / sent lists, automatic sending list/detail
- F-100 — Resend survey with resend policies (once only, only after reminder, editable)
- F-101 — Survey-opened tracking
- F-102 — Unsubscribe
- F-104 — WhatsApp channel
- F-313 — Response tracking — survey-request list, column settings, sent requests

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 09-T1 Requirement spec (BUSINESS_RULES §4)
- [ ] 09-T2 Invitation state machine and rejection reasons
- [ ] 09-T3 Validator worker + frequency ledger
- [ ] 09-T4 Dispatcher: claim (`FOR UPDATE SKIP LOCKED`), unique delivery attempts, provider idempotency keys, rate limits, transient retries
- [ ] 09-T5 E-mail provider + signed webhooks; SMS gateway + channels
- [ ] 09-T6 Reminders (claim-based), manual campaigns, delays/windows, resend policies
- [ ] 09-T7 Opened tracking, unsubscribe with signed token + confirmation
- [ ] 09-T8 Queue/sent/automatic views; response tracking list
- [ ] 09-T9 Per-tenant and global kill switches; scheduler entries
- [ ] 09-T10 Fault-injection suite IDEM-01…06 (blocking)

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Delivery module, providers, screens.

## 7. Acceptance criteria
- [ ] IDEM suite green under fault injection
- [ ] Duplicate-send detector alert verified
- [ ] Every rejection reason covered by a scenario test

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-09-complete` created after approval.

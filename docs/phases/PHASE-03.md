# Phase 03 — Identity: registration & authentication

**Phase status:** `[~] In progress` (started 2026-12-02 on `phase/03-identity` from `main` @ `0272505`) · Estimate: M (1–2 weeks)

## 1. Objective
Invitation-based user registration, login, logout, password reset and confirmation, sessions, locale, MFA.

## 2. Scope
**In scope:** Users (global identity), invitations, login throttling, uniform responses, session hardening, MFA (mandatory for platform admins), reset e-mails with platform default templates.

**Out of scope:** Self-service tenant sign-up (DEC-005: future option only).

## 3. Dependencies
Phase 02.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-001 — Login (email + password, session, throttle 5/min)
- F-002 — Logout
- F-003 — Forgot / reset password, custom templated e-mail
- F-004 — Confirm password
- F-005 — Self-registration
- F-006 — Session-wide "inactive user" logout on next request
- F-007 — Locale selection per user and session (default Czech)

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 03-T1 Requirement spec for features in scope (docs/requirements/BUSINESS_RULES §1)
- [ ] 03-T2 Users, sessions, password reset tokens, MFA secrets/recovery codes
- [ ] 03-T3 Invitation acceptance → account creation with password policy and e-mail verification
- [ ] 03-T4 Login/logout/reset/confirm API + screens; throttling per e-mail+IP and per IP; inactive/deleted users rejected and logged out on next request
- [ ] 03-T5 Session hardening (secure, HttpOnly, SameSite, rotation, idle + absolute timeout)
- [ ] 03-T6 TOTP MFA + recovery codes
- [ ] 03-T7 Locale per user/session (6 languages)
- [ ] 03-T8 Seeds/factories; security tests (enumeration, brute force) — includes owner users for the demo tenants `demo-alpha`/`demo-beta` with generated credentials printed once (moved from 02-T6, DEC-016)

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Identity module, screens, tests.

## 7. Acceptance criteria
- [ ] Invited user can register, verify, log in with MFA, reset password in all 6 locales
- [ ] No user enumeration; rate limits engage
- [ ] Inactive users cannot log in

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-03-complete` created after approval.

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

**Requirement spec (03-T1, 2026-12-02)** — from BUSINESS_RULES §1 (R1.1–R1.3, R1.6), FEATURE_CHECKLIST, DEC-004/005.

*Boundaries with later phases.* Phase 03 builds the **global identity** (people, credentials, sessions, MFA, locale)
and the **invitation** a person accepts. Memberships, roles and tenant context per request are Phase 04: on acceptance
Phase 03 writes the outbox event `identity.invitation_accepted` in the same transaction, and Phase 04's consumer
creates the membership. The screens that *send* invitations are Phase 05 (tenant users, platform admin creating a
tenant owner); Phase 03 provides the service, seeds and tests. Tenant-customised e-mail templates (F-003 "custom
templated") use the message templates of Phase 07; Phase 03 ships the **platform default** templates in all six
languages, which always exist (R1.2).

*S1 Users (global identity).* One user per person, e-mail unique case-insensitively (`citext`). Fields: public id,
e-mail, name, password hash (**argon2id**), status `active | inactive`, `deleted_at`, locale (default `cs`),
`is_platform_admin`, `email_verified_at`, `last_login_at`, `auth_version` (int, see S5). Users are platform-level rows
(no `tenant_id`); row-level security lets the application role see **only the signed-in user**
(`id = app.user_id`); lookups that must happen before authentication (login, password reset, invitation acceptance)
run in the Identity module through the platform role (DEC-020). Platform administrators are never impersonated (R1.6,
enforced in Phase 04).

*S2 Password policy* (NIST SP 800-63B): 12–128 characters, any characters (Unicode normalised NFC); not equal to or
containing the e-mail's local part; not in a bundled list of the most common passwords. No composition rules, no
periodic expiry. Errors are field errors (422) naming the broken rule.

*S3 Invitation acceptance (F-005 as invitation-based registration, DEC-005: no self-service tenant sign-up).*
An invitation (tenant-owned, RLS) holds the e-mail, a token stored only as a SHA-256 hash, inviter, expiry
(**7 days**), `accepted_at`, `revoked_at`. The link `…/invitations/{token}` is the e-mail verification: accepting it
sets `email_verified_at`.
- No account for the e-mail → the person sets name, password (S2) and locale → account created, signed in.
- Account exists → the person proves it is their account by giving **that account's password** in the accept request
  (03-T3 refinement: no session needed; 5 attempts per minute per IP and invitation; wrong password, inactive and
  deleted accounts all answer the same 401). **03-T6** adds the MFA code for enrolled accounts; **03-T4** signs the
  person in after a successful acceptance (both paths).
- Expired, revoked or already accepted → 410 with one generic message; an unknown token → 404 with the same message.
  The page shows only the tenant name and the invited e-mail (the token holder already knows it).
- Acceptance is idempotent per invitation (row lock; a second request after success → 410).

*S4 Login / logout / confirm (F-001, F-002, F-004, R1.1).*
- `POST /api/v1/auth/login {email, password}`: wrong e-mail, wrong password, inactive and deleted users all answer
  **401 with the same body and similar timing** (a dummy hash is verified for unknown e-mails) — no enumeration.
- Throttling: **5 failed attempts per minute per e-mail+IP** (R1.1) and **20 per minute per IP**; then 429 with
  `Retry-After`. A successful login clears the e-mail+IP counter.
- MFA enrolled (or platform admin, S6): password success → 200 `{mfa_required: true}`; the session is *pending* until
  `POST /api/v1/auth/mfa {code | recovery_code}` succeeds (5 attempts per minute per pending session, then the
  pending state is dropped).
- `POST /api/v1/auth/logout` only (GET is not a route) → session invalidated, 204.
- 03-T4 notes: until 03-T6 a platform administrator signs in with the password alone (MFA enrolment is enforced
  there). Every write under `/api/v1` needs the CSRF header; a missing/stale token answers **419** (Laravel).
- `POST /api/v1/auth/confirm-password {password}` (F-004) → confirmation valid **15 minutes**; required before
  disabling MFA, regenerating recovery codes and (Phase 05) changing e-mail/password.

*S5 Sessions (F-006, 03-T5).* Laravel session in Redis, same-origin SPA with cookie + CSRF token
(`X-XSRF-TOKEN`), no bearer tokens for the SPA (DEC-019). Cookie `Secure` (outside local), `HttpOnly`,
`SameSite=Lax`, host-only. Session id regenerated on login, MFA completion and logout. **Idle timeout 30 min,
absolute 12 h**. Each session stores the user's `auth_version`; every request compares it — an inactive/deleted user
or a changed `auth_version` (password reset, "sign out everywhere", deactivation) ends the session on the **next
request** with 401 (F-006).

*S6 MFA (03-T6).* TOTP (RFC 6238: SHA-1, 6 digits, 30 s, ±1 step), secret encrypted at rest, a code accepted once
(last used step stored). Enrolment: start → secret + `otpauth://` URI (QR in the UI) → confirm with a valid code →
**10 single-use recovery codes** shown once (stored hashed). **Mandatory for platform administrators**: until enrolled
they can only reach enrolment. Others: optional (a tenant-level requirement is Phase 05). Disabling needs a recent
password confirmation and is refused for platform administrators. Using a recovery code is audited and shows how
many remain.

*S7 Password reset (F-003, R1.2).* `POST /api/v1/auth/forgot-password {email}` → always **202 with the same body**
(3 requests per hour per e-mail, 10 per minute per IP; excess requests are silently not sent, still 202). Token single
use, **60 minutes**, stored hashed; e-mail in the user's locale from the platform default template. The link carries
**only the token** (`/reset-password?token=…`); the reset page asks for the e-mail, so addresses never appear in URLs
or access logs. `POST
/api/v1/auth/reset-password {token, email, password}` → 204; invalid/expired token or e-mail mismatch → 422 with one
generic message. A successful reset increments `auth_version` (all sessions end), invalidates other reset tokens and
does **not** sign in; inactive users get no e-mail.

*S8 Locale (F-007).* Languages `cs, sk, de, hu, pl, en`; default `cs`. Signed-in: the user's locale
(`PATCH /api/v1/me {locale}`); the session may override it temporarily (switcher on public pages); anonymous pages use
the session choice, else `Accept-Language` if supported, else `cs`. E-mails use the recipient's locale.

*S9 Audit and logging.* Audit events (platform-level unless a tenant is involved): `auth.login_succeeded`,
`auth.login_failed` (actor unknown → no e-mail stored; request id only), `auth.logged_out`,
`auth.password_reset_requested`, `auth.password_reset_completed`, `auth.mfa_enabled`, `auth.mfa_disabled`,
`auth.mfa_recovery_code_used`, `identity.invitation_accepted` (tenant-scoped). Logs never contain e-mails,
passwords, tokens, TOTP secrets or codes.

*Acceptance examples.*
- Given 5 failed logins for `a@example.test` from one IP within a minute, when a 6th arrives (even with the right
  password), then 429 and no session.
- Given an unknown e-mail and a known e-mail with a wrong password, then both responses are byte-identical 401s.
- Given a signed-in user whose status is set to inactive, when they make their next request, then 401 and the session
  is gone.
- Given a platform administrator without MFA, when they log in with the right password, then they can reach only MFA
  enrolment.
- Given a reset link used once, when it is used again, then 422 generic.
- Given an invitation accepted, when the same link is opened again, then 410 generic, and exactly one
  `identity.invitation_accepted` outbox message exists.
- Given locale `de` on a user, when they request a password reset, then the e-mail is German.

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [x] 03-T1 Requirement spec for features in scope (docs/requirements/BUSINESS_RULES §1)
  - Files: §4 "Requirement spec" above (S1–S9, acceptance examples); DEC-019 (SPA session auth), DEC-020 (users RLS + pre-auth lookups via the platform role).
  - Evidence (2026-12-02): spec written against R1.1–R1.3/R1.6, F-001…F-007, DEC-004/005; verify.sh PASS. Each later task cites the S-section it implements.
- [x] 03-T2 Users, sessions, password reset tokens, MFA secrets/recovery codes (spec S1, S3, S6, S7)
  - Tests: `tests/Feature/Identity/IdentitySchemaTest.php` (app sees only the signed-in user; own-row update only, no create/delete; user constraints; MFA rows per user; reset tokens invisible to the app; invitations tenant-isolated with globally unique token hashes; RlsAudit covers user tables and detects an unprotected one); `tests/Unit/Kernel/Database/RlsTest.php` (user-isolation SQL); snapshot, schema rules and round trip (02-T7 suite).
  - Files: migration `2026_12_02_000006_create_identity_tables.php`; `Rls::enableUserIsolation`; `RlsAudit` (tenant + user scopes); `backend/database/schema/lumret.snapshot`; `docs/DATA_MODEL.md` §3, §6.
  - Evidence (2026-12-02): red first (9 failed); `bytea` token hashes failed through PDO (text binding) → sha256 hex text with a format check; mutation — RLS on `mfa_recovery_codes` removed → 2 failed, restored; snapshot diff additions only, reviewed; readonly role revoked from MFA tables. `dev.sh check` exit 0 — PHPStan `[OK] No errors`, **Pest 170 passed (546 assertions)**.
- [x] 03-T3 Invitation acceptance → account creation with password policy and e-mail verification (spec S2, S3; F-005)
  - Tests: `tests/Unit/Modules/Identity/{PasswordPolicyTest,InvitationTest}.php`; `tests/Feature/Identity/InvitationAcceptanceTest.php` (show; new account verified + argon2id + one outbox event with ids only + tenant audit event; accepted once; one message for unknown/malformed/expired/revoked; 7-day expiry; policy 422s; existing account by its password; inactive/deleted = 401; rate limit 429; tokens stored hashed); `tests/Contract/InvitationContractTest.php` (200/201/401/404/410/422 against the spec); `frontend/src/modules/identity/InvitationPage.test.tsx` (new account, client length check, server rule message, existing account + wrong password, unavailable, Czech).
  - Files: `backend/app/Modules/Identity/**` (first module: Domain PasswordPolicy/CommonPasswords/InvitationToken/InvitationStatus; Application InvitationService + port + DTOs + problems; Infrastructure DatabaseInvitationRepository on `pgsql_platform`; Http controller + request; IdentityServiceProvider with rate limiters), `App\Kernel\Errors\ProblemException` (+ renderer), `config/hashing.php` (argon2id), `routes/api.php`, `api/openapi/lumret-v1.yaml` (2 paths, shared responses), frontend: router split (staff shell / public layout), `PublicLayout`, `modules/identity/{invitations.ts,InvitationPage.tsx}`, 23 messages × 6 languages (non-English drafts), react-hook-form 7.92.0 + zod 4.6.7 + @hookform/resolvers 7.0.10 (exact pins).
  - Evidence (2026-12-02): backend identity/unit 30 passed; mutation — policy check disabled → 1 failed, restored; contract 2 passed; frontend identity 6 passed; `dev.sh check` exit 0 — PHPStan `[OK] No errors`, **Pest 198 passed (664 assertions)**, **Vitest 72 passed**, bundle **160.2 kB** gzip ≤ 250 kB (+39 kB: form libraries + page), audits 0. Live stack: issue → GET 200 → SPA 200 → accept 201 → GET 410.
  - Follow-ups recorded: sign-in after acceptance (03-T4), MFA code for enrolled accounts (03-T6), frontend fallback locale is `en` but spec S8 says `cs` (03-T7).
- [x] 03-T4 Login/logout/reset/confirm API + screens; throttling per e-mail+IP and per IP; inactive/deleted users rejected and logged out on next request (spec S4, S5 part, S7; F-001…F-004, F-006)
  - Tests: `tests/Feature/Identity/AuthenticationTest.php` (sign-in + session + audit; four failure kinds byte-identical; 5/min per e-mail+IP locks even the right password; 20/min per IP; success clears the counter; sign-out; POST-only logout; deactivation and auth_version end the session on the next request; confirm-password; argon2id cost upgrade; invitation acceptance signs in), `tests/Feature/Identity/PasswordResetTest.php` (mail in the user's language with token-only link, hash stored; unknown/inactive same answer no mail; 3/hour; reset once + all sessions end + other tokens void; generic invalid-link answer incl. expiry; policy keeps the token), `tests/Contract/AuthContractTest.php` (all six endpoints), `tests/Concerns/CarriesSession.php` (requests behave like browser requests); frontend `src/modules/identity/AuthPages.test.tsx` (guard redirect, sign-in + CSRF header, failure and throttle messages, sign-out, forgot, reset success / invalid link / rejected password / missing token).
  - Files: Identity `Application/Authentication/*` (LoginService, PasswordResetService, ports, problems), `Infrastructure/Authentication/*` (account/reset repositories on `pgsql_platform`, mailer + `PasswordResetMail`), `Http/Authentication/{IdentityUser,IdentityUserProvider}`, `Http/SessionAuthenticator`, `Http/Middleware/EnsureSessionIsValid`, controllers + requests; `config/auth.php` (provider `identity`), `bootstrap/app.php` (`spa` group: cookies, session, CSRF, session check), `routes/api.php`, `resources/views/mail/identity/password-reset-text.blade.php`, `lang/{cs,sk,de,hu,pl,en}/identity.php`; OpenAPI (6 paths, cookie security scheme); frontend: API client CSRF middleware, `session.ts`, `LoginPage`, `ForgotPasswordPage`, `ResetPasswordPage`, router with context + staff guard, shell user name + sign-out, 20 messages × 6 languages.
  - Evidence (2026-12-04): backend identity 35 passed; mutation — session check disabled → 2 failed, restored; `dev.sh check` exit 0 — PHPStan `[OK] No errors`, **Pest 218 passed (845 assertions)**, **Vitest 81 passed**, bundle 163.4 kB gzip. Live stack: session `{"authenticated":false}` → login **without CSRF header 419** → with header 200 → session authenticated → cookies `lumret-session` HttpOnly host-only, `XSRF-TOKEN` readable → logout 204 → anonymous; forgot-password 202 → Mailpit "Reset your LUMRET password" with token-only link.
- [x] 03-T5 Session hardening (secure, HttpOnly, SameSite, rotation, idle + absolute timeout) — F-006 · `config/session.php`, `config/lumret.php` (`sessions.absolute_minutes`), `EnsureSessionIsValid`, `SessionAuthenticator`, SPA `onSessionEnded` · tests `SessionHardeningTest` (7), `AuthPages.test.tsx` (+2) · EXECUTION_LOG 2026-12-05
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

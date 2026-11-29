# Business rules (LUMRET requirements)

These rules were established by studying the reference system and are restated here in LUMRET terms. Each phase's
requirement spec refines them into testable scenarios. Rules marked **(confirm)** depend on BLK-001.
Where the reference behaved incorrectly, the rule below states the **intended** behaviour.

## 1. Identity and access (Phases 03–05)
- R1.1 Login by e-mail + password; throttle 5 failed attempts per minute per e-mail+IP; inactive or deleted users cannot log in and are logged out on their next request.
- R1.2 Password reset by e-mail link (single use, 60 min); responses never reveal whether an account exists; a platform default template always exists so reset can never fail for lack of a tenant template.
- R1.3 Users join a tenant by invitation; one person (e-mail) may belong to several tenants and switch between them; switching never grants access to tenants without a membership.
- R1.4 A role's capabilities are always a subset of the tenant package's capabilities.
- R1.5 Tenant owners get the full package; other users get their role's capabilities.
- R1.6 Impersonation only by platform administrators (and by owners within their own tenant if granted); never of platform administrators; audited.
- R1.7 Pausing sending for a tenant stops imports **and** every sending path (invitations, reminders, manual campaigns).
- R1.8 Tenants are created by platform administrators (DEC-004).

## 2. Data visibility (Phase 06)
- R2.1 By default a user sees all data of their tenant.
- R2.2 Visibility can be restricted by division (including all sub-divisions), touchpoint, and values of survey/customer fields; restrictions combine with AND across dimensions (e.g. city = London AND assortment = Electronics) and OR within a dimension.
- R2.3 Every list, report, dashboard, export, notification report and AI dataset applies the same scope.
- R2.4 Division membership matching is exact by identifier (never substring matching).

## 3. Respondents and imports (Phase 08)
- R3.1 A respondent is identified by e-mail (or phone) within a tenant; comparisons are case-insensitive **(confirm collation semantics)**.
- R3.2 Required import fields: e-mail or phone, touchpoint, division, language. Survey fields belong to one survey request; customer fields belong to the respondent and are overwritten on each import of the same e-mail (inactive / "do not import" fields are skipped).
- R3.3 Four import paths (manual, CSV/Excel with column mapping and verification, API, SFTP with saved mapping) produce the same outcome for the same data.
- R3.4 Within one import, duplicates by e-mail+touchpoint (or phone+touchpoint) are reported, not imported twice; invalid e-mail/phone rows are rejected with a reason.
- R3.5 Re-submitting the same import must not create duplicate survey requests (idempotency key).
- R3.6 A row is considered processed only after it is committed; failures never lose rows.
- R3.7 Blocking conditions exclude matching rows from import.
- R3.8 Personal fields (names, phone, city, country, salutation, …) are stored encrypted; erasure removes the respondent and anonymises their responses.

## 4. Delivery (Phase 09)
- R4.1 Each imported request becomes at most one invitation; an invitation is sent at most once per kind (invitation, each reminder).
- R4.2 Before sending, an invitation is rejected with a reason when: duplicate within the pending queue for the same respondent+touchpoint; respondent unsubscribed or blocked; language stopped; frequency window not elapsed (per touchpoint, e.g. 90 days since the last sent survey for the same respondent+touchpoint); a survey for the same respondent+touchpoint is still pending **(confirm full reason list)**.
- R4.3 Test recipients bypass frequency checks and their responses are excluded from reports.
- R4.4 Delayed sending and sending windows: invitations wait until their scheduled time; a missing SMS channel parks the invitation (visible, not lost).
- R4.5 Reminders follow the touchpoint's reminder schedule, only for unanswered invitations, claimed exactly like invitations.
- R4.6 Resend policies per role: resend allowed / only once / only after a reminder / with editable content.
- R4.7 "Opened" is recorded when the survey page is opened.
- R4.8 Unsubscribe links are signed and confirmed; an unsubscribed respondent receives nothing further from that tenant.
- R4.9 A sending failure after the provider accepted a message must not cause a second send; transient failures retry with the same idempotency key.

## 5. Survey runtime (Phase 10)
- R5.1 Answers are saved in real time per question.
- R5.2 An unfinished survey can be resumed for 3 hours from its start; after that it is closed. The 3-hour close can be disabled per touchpoint ("auto-close" off).
- R5.3 A completed survey cannot be filled again; the respondent sees an "already answered" page.
- R5.4 Rating buttons embedded in e-mails pre-select a score; opening the link (GET) never records a score. A score is recorded only after a human interaction on the page. Responses identified as automated (e.g. several identical submissions for the same invitation within seconds) are excluded from metrics.
- R5.5 Question types: multiple-answer, single-answer, NPS (0–10), star rating (comparison), free comment, CSAT, CES, MAXDIFF (best/worst choice).
- R5.6 Follow-up touchpoints: a completed survey can trigger a chained survey.
- R5.7 QR and link surveys (no invitation) are rate-limited against abuse.
- R5.8 Staff can add responses manually, upload responses, and edit an individual response (score, survey fields, division, language, touchpoint) — every edit audited.

## 6. Cases (Phase 12)
- R6.1 Case types: retention (typically dissatisfied respondents), opportunity (from tags/AI), internal request.
- R6.2 Auto-open rules evaluate answers, scores, survey fields, customer fields and channel on response completion; each rule opens at most one case per response.
- R6.3 Additional rules: decreasing average score over a period (terminals); responses without comments.
- R6.4 Assignment to a responsible person, rotation pools for fair distribution, vacation delegation that reverts automatically after the end date.
- R6.5 Notifications and escalations per hour/day/week window, at most once per case, rule and window.
- R6.6 Case work: statuses, delegation, comments, follow-up, tags, priority, activity timeline, respondent communication by e-mail, inbound replies attached to the case, export.

## 7. AI (Phase 15)
- R7.1 Never invent questions, options, scales or scores; if data for custom questions is missing, show "not available" — never substitute NPS/CSAT/CES/OES/ISI values.
- R7.2 Aggregate custom-question answers in SQL; never load full response tables into memory.
- R7.3 MAXDIFF is a best/worst ranking (result = best% − worst%), not a satisfaction score; it does not use the satisfaction colour palette.
- R7.4 Prompts contain only the current tenant's data within the user's scope; respondent text is treated as data, not instructions.
- R7.5 Token usage is recorded per tenant and feature; budgets per tenant.

## 8. Reporting (Phase 11)
- R8.1 One metrics engine for NPS, CSAT, CES, OES, ISI and MAXDIFF used by every report, dashboard, export and AI dataset.
- R8.2 Period grouping (day, week, month, year) follows one documented calendar **(confirm week numbering)**.
- R8.3 Grouping by text values is case/accent-insensitive where the reference was **(confirm)**; sorting follows Czech collation for Czech locale.
- R8.4 Comment word search matches substrings.
- R8.5 Exports are asynchronous and never truncated.

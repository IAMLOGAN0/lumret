# Integration and operations requirements (LUMRET terms)

## 1. Platform administration (Phase 05; partly open — BLK-002)
| Req | Requirement |
|---|---|
| PA-1 | Platform admin creates a tenant: profile, enabled modules, package, owner invitation. |
| PA-2 | Package management: packages are named sets of capabilities. |
| PA-3 | Tenant lifecycle: active, suspended, deleted (with retention period). |
| PA-4 | New tenant defaults: root division, enabled languages, default message templates (no per-tenant tables). |
| PA-5 | Platform health view: migration status and integrity checks visible to platform admins. |
Open (BLK-002): any further platform screens (billing, usage limits, SMS credits, content authoring).

## 2. Satisfaction terminals (Phase 14; partly open — BLK-002)
| Req | Requirement |
|---|---|
| T-1 | Terminal runtime web app served by LUMRET: device survey UI, QR entry per terminal, external link entry, preview. |
| T-2 | Terminal reads published configuration: touchpoint, levels, custom questions, design, employees (ambassador image), active schedule. |
| T-3 | Terminal writes responses into the single response store (channel = terminal), incl. custom-question answers, comments, activity events. |
| T-4 | Scheduled touchpoint switching per terminal. |
| T-5 | Devices authenticate with device keys; no guessable URLs. |
Open: offline behaviour, kiosk/device management, response payload details.

## 3. Website widgets (Phase 14)
W-1 site keys bound to allowed origins · W-2 targeting rules (pages, timing, frequency) · W-3 configuration API
(cacheable) · W-4 loader script with integrity hash · W-5 submission into the response store (channel = widget) ·
W-6 preview · W-7 rate limits per site and IP.

## 4. Scheduled work and queues (Phase 09 onward)
Starting cadences (to be confirmed when the owner provides the reference schedule; LUMRET prefers events over polling):

| Work | Cadence | LUMRET mechanism |
|---|---|---|
| Invitation validation | continuous | queue consumer |
| Invitation/manual dispatch | every minute | scheduled dispatcher, `withoutOverlapping` |
| Reminders | every 2–5 minutes | scheduled, claim-based |
| Delayed sending | via `scheduled_at` | dispatcher |
| File (SFTP) imports | on arrival (≤ every 2–5 minutes) | ingest watcher + import jobs |
| Inbound e-mail replies | on arrival / every 5 minutes | provider webhook or mailbox poller |
| Case rules (no-comment, decreasing average) | on response completion + hourly safety sweep / period jobs | events + scheduled |
| Case notifications and escalations | hourly, daily, weekly windows | scheduled, unique per case/rule/window |
| Vacation delegation revert | daily | scheduled |
| Terminal schedules | every 5 minutes | scheduled |
| Review sync | hourly per source | one job per source |
| Scheduled reports, daily report | hourly / daily | scheduled |
| AI analyses | on response completion + budgeted backlog sweep | queued |
| Protocol e-mails, file sync, temp-file clean-up | hourly / daily | scheduled |

Queues (separate worker pools): `delivery` (highest priority), `imports`, `runtime-post`, `cases`, `notifications`,
`reviews`, `ai`, `exports`, `rollups`. Every job: idempotent, tenant-aware, explicit tries/backoff/timeout. A job's run
time must stay below its interval (alert if not).

## 5. Import API
- LUMRET contract: `/import/v1` (JSON, API-client credentials with hashed secrets, proper HTTP status codes, asynchronous processing in chunks, idempotency key).
- Conditional compatibility layer (DEC-006): `/import/compat/v1/*`, per-API-client flag (off by default), accepting the reference format: header `auth-key` plus Basic auth or `username`/`password` headers (or key-only with optional IP allow-list); body containing flat JSON objects (array or one per line); keys `email`, `touchpoint`, optional `division`, `language`, respondent keys (`firstname`, `lastname`, `salutation`, `phone`, `totalrevenue`, `country`, `city`, one free customer key), plus survey and customer fields by their configured import name; response always HTTP 200 with `{success, error, result}` (opt-in strict status codes). Also `update-respondents` and `response-list` endpoints if evidence requires them.

## 6. External providers
E-mail provider (sending + delivery/bounce/complaint webhooks + optional inbound) · SMS gateway (multiple channels per
tenant) · AI providers (Anthropic Messages API; optionally OpenAI) · review platforms (Google Business Profile, Meta Graph
for Facebook/Instagram, LinkedIn, Heureka, Firmy.cz, Booking) · file-storage sync (Dropbox) for protocols · IP
geolocation (HTTPS only, privacy-reviewed) · object storage. All credentials per tenant are encrypted; platform
credentials live only in the secret manager.

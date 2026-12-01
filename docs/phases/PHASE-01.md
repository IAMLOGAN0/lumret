# Phase 01 — Technical foundation

**Phase status:** `[~] In progress` (started 2026-11-29 after owner approval of Phase 00) · Estimate: M (1–2 weeks)
**Branch:** `phase/01-technical-foundation` (from `main` @ `b925a16`); task branches `phase/01/t<n>-<slug>` merged into it with `--no-ff`.

## 1. Objective
Production-shaped, empty application skeleton: Laravel API, React SPA, public runtime bundle, Docker images, CI/CD, observability, API contract skeleton, coding standards enforced by tooling.

## 2. Scope
**In scope:** Backend/frontend/runtime scaffolding; static analysis and formatting; test runners; Docker images; CI pipeline (lint, analysis, tests, contract lint, arch tests, secret scan, dependency audit, image build); health endpoints; logging/error handling; i18n scaffold; design tokens and app shell; UI preferences (theme, menu rail).

**Out of scope:** Business modules; database schema beyond framework needs; authentication (Phase 03); tenant tables and RLS policies (Phases 02/04 — only the `TenantContext` stub exists here).

## 3. Dependencies
Phase 00 approved (2026-11-29, tag `phase-00-complete`). BLK-005 closed (Docker running). BLK-010 (no remote) blocks only the criterion "CI green" — the pipeline is built and its jobs are executed locally with the same commands until a remote exists.

**Toolchain rule:** PHP 8.4 and Composer run **inside containers** (`infra/docker/php/Dockerfile`); the host has PHP 8.3, which is not used. Node runs on the host (LTS 22) and in CI/containers.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-008 — UI preferences: light/dark theme, collapsible menu rail (reference also had a legacy/new design switch)

**Requirement spec F-008 (Phase 01 part)**
- Theme: `light`, `dark`, `system` (default `system`, follows `prefers-color-scheme` and reacts to its change). Applied as `data-theme` on `<html>` before first paint (no flash). Persisted per browser (`localStorage`, key `lumret.ui.theme`); invalid stored values fall back to `system`. Server-side per-user persistence is added when users exist (Phase 03).
- Menu rail: expanded/collapsed, toggle button with `aria-expanded` and `aria-controls`, keyboard operable, label translated; persisted (`lumret.ui.rail`). Collapsed rail shows icons with accessible names (tooltips).
- Both controls reachable by keyboard, visible focus, contrast AA in both themes.
- Legacy/new design switch: LUMRET has one design; the switch is **not built** in Phase 01 and is raised as an owner question (DEC-002 requires approval for removal) — see BLOCKERS / handover.

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [x] 01-T1 Scaffold `backend/` (latest supported Laravel, PHP 8.4, strict types) with module folder layout and Kernel (TenantContext stub, RFC 9457 errors, request id, JSON logging)
  - Files: `infra/docker/php/Dockerfile` (php 8.4 base + pdo_pgsql, redis, intl, bcmath, zip, opcache, pcntl; `dev` target with Composer), `backend/**` (Laravel skeleton, `declare(strict_types=1)` in every PHP file), `backend/app/Kernel/{Tenancy,Http,Errors,Logging}/*`, `backend/app/Modules/README.md`, `backend/routes/{api,health}.php`, `backend/phpunit.xml` (PostgreSQL test DB `lumret_test`).
  - Kernel: `TenantContext` (request-scoped; unset → `TenantContextMissing`; set once; never read from input), `RequestId` middleware (accepts inbound `X-Request-Id` only if it matches `^[A-Za-z0-9-]{8,64}$`, else generates ULID; echoed in response; put in log context), RFC 9457 problem-details renderer for all API/health errors (`application/problem+json`; `type,title,status,detail,instance,request_id`; validation → `errors`; 500 never leaks message/trace when `APP_DEBUG=false`), JSON log formatter (`timestamp,level,message,request_id,tenant_id,context`).
  - Health: `GET /health/live` (process up, no dependencies) · `GET /health/ready` (PostgreSQL `select 1` + Redis `PING`; 200 `{"status":"ok","checks":{…}}`, else 503 problem with failing check names only).
  - Route registry rule: every route is either behind auth middleware or explicitly marked `public` (route default `public=true`); a test fails otherwise.
  - Tests: Unit `TenantContextTest`; Feature `RequestIdTest`, `ProblemDetailsTest` (404, 405, 422, 500 debug-off), `HealthTest` (live 200, ready 200, ready 503 with DB down), `JsonLogTest` (request_id present), `RouteMarkerTest`.
  - Feature IDs: — (platform).
  - Evidence (2026-11-29): `bash scripts/php.sh php artisan test` → 27 passed (83 assertions) on PHP 8.4.28 / Laravel 13 against PostgreSQL 16.13 + Redis 7; negative tests (unmarked route, disabled request-id validation) → 5 expected failures. Laravel skeleton v13.11.0, framework 13.44.x.
- [x] 01-T2 Static analysis at max level, Pint, arch tests (module boundaries), Pest/PHPUnit setup
  - Files: `backend/phpstan.neon` (Larastan, `level: max`, no baseline), `backend/pint.json`, `backend/tests/Arch/*`, composer scripts `lint`, `lint:fix`, `analyse`, `test`, `check`.
  - Arch rules: strict types everywhere in `app/`; no `dd/dump/var_dump/ray/env()` outside `config/`; `App\Kernel` must not depend on `App\Modules`; a module may use another module only via `Application` (no `Domain`/`Infrastructure`/`Http` cross-imports); `Domain` does not depend on `Illuminate\Http`/`Illuminate\Support\Facades`; controllers do not use `DB`.
  - Tests: arch suite; a deliberately violating fixture proves each rule fails (negative test, then removed); `phpstan` 0 errors; `pint --test` clean.
  - Evidence (2026-11-29): `composer check` → Pint 45 files PASS, PHPStan level max "[OK] No errors" (no baseline; only `tests/Arch/ArchTest.php` excluded — Pest DSL), Pest 33 passed (94 assertions). Fixtures (modules Alpha/Beta, Kernel class with dd/env/no strict types) → 7 expected arch failures; removed → 6 passed. Larastan 3.15.0, Pest 4.7.8.
- [x] 01-T3 Scaffold `frontend/` (React + TS strict + Vite), router, query client, generated API client pipeline, i18n (6 locales), design tokens, app shell, error/empty/loading primitives, theme + menu rail preferences (F-008)
  - Files: `frontend/**` (Vite + React + TS `strict`, ESLint flat config, Vitest + Testing Library + vitest-axe), `src/app/{router,queryClient,AppShell}`, `src/design-system/{tokens.css,primitives/*}`, `src/i18n/{index.ts,messages/{cs,sk,de,hu,pl,en}.json}` (ICU via FormatJS), `src/api/generated/*` (from OpenAPI, T5), `src/modules/preferences/*`, `scripts/check-bundle-size.mjs`.
  - Tests: theme default/persist/invalid fallback/system change; rail toggle persists + `aria-expanded`; all 6 locale files have identical key sets and valid ICU; primitives (Loading/Empty/Error with retry) render and are accessible (axe: 0 violations); shell renders and health status query uses the generated client; `tsc --noEmit`, ESLint 0 errors; bundle size < 250 kB gzip.
  - Feature IDs: F-008.
  - Evidence (2026-11-29): `npm run check` → API drift PASS, ESLint 0, `tsc -b` 0, Vitest 66 passed (5 files), build OK, app shell 121.3 kB gzip (budget 250 kB) PASS. Negative tests: tampered generated client → drift FAIL; hand-written `fetch` → lint error; budget 100 kB → FAIL; low-contrast token → 2 contrast failures. F-008 `[~]`: theme + rail done; per-user persistence Phase 03; design switch BLK-011.
- [x] 01-T4 Scaffold `runtime/` (server-rendered page + small TS bundle) for public surfaces
  - Files: `runtime/**` (Vite library build, TS strict, Vitest), `backend/resources/views/runtime/layout.blade.php` (CSP nonce, manifest-based asset tags, `lang`), a non-production preview route `/r/_shell` (local/testing only, marked public).
  - Tests: runtime unit tests (progressive enhancement boots without errors; no-JS page still usable); backend feature test: preview page 200 with CSP header and nonce on script, 404 in production env; bundle < 30 kB gzip.
  - Evidence (2026-11-29): `runtime: npm run check` → ESLint 0, tsc 0, Vitest 11 passed, bundle 0.54 kB gzip (budget 30 kB) PASS; backend `composer check` → Pint PASS 52 files, PHPStan max OK, Pest 44 passed (126 assertions) incl. 6 runtime-shell tests.
- [x] 01-T5 OpenAPI skeleton `api/openapi/lumret-v1.yaml` with health endpoints and lint
  - Files: `api/openapi/lumret-v1.yaml` (OpenAPI 3.1: `/health/live`, `/health/ready`, `Problem` schema), `api/redocly.yaml`, `backend/tests/Contract/*`, frontend generation script (`openapi-typescript`) + drift check.
  - Tests: spec lint 0 errors; contract tests validate live/ready (200 and 503) responses against the spec; generated client is up to date (drift check fails on change).
  - Evidence (2026-11-29, executed before 01-T3 because the generated client depends on the spec): `npm run lint` (Redocly 2.84.0, recommended-strict) → valid; `composer check` → 38 passed (101 assertions) incl. 5 contract tests (osteel/openapi-httpfoundation-testing 0.15). The generated-client drift check is delivered with 01-T3.
- [x] 01-T6 Docker images for api/worker/scheduler/runtime; extend `infra/docker/compose.yml`; `.env.example` complete and documented
  - Files: `infra/docker/php/Dockerfile` targets `base`, `dev`, `api` (php-fpm), `worker` (Horizon), `scheduler` (`schedule:work`); `infra/docker/nginx/{Dockerfile,default.conf}` (api reverse proxy + SPA + runtime static); compose profile `app` (api, nginx, worker, scheduler) with healthchecks; `.env.example` with every variable commented, no values for secrets.
  - Tests: all images build; `docker compose --profile app up` → `/health/ready` 200 via nginx; worker and scheduler stay running; containers run as non-root; image sizes recorded.
  - Evidence (2026-11-29): `docker compose --profile app build` → 4 images built (api/worker/scheduler 260 MB, web 84.6 MB); `up -d` → api + web healthy, worker + scheduler running; via nginx :58080 → `/health/ready` 200 `{"status":"ok",…}`, `/` + SPA deep link 200, `/r/_shell` 200, unknown API 404 problem+json, dotfiles 404; users www-data / nginx. Worker runs `queue:work` until Horizon (DEC-012).
- [x] 01-T7 CI pipeline: all gates blocking; secret scanning; dependency audit; container build
  - Files: `.github/workflows/ci.yml` (jobs: repo-verify, backend [pint, phpstan, pest with PostgreSQL 16 + Redis 7 services], frontend [eslint, tsc, vitest, build, bundle size], runtime, openapi [lint, drift], secret-scan [gitleaks], dependency-audit [`composer audit`, `npm audit --audit-level=high`], images [docker build]); existing `verify.yml` folded in.
  - Tests: every job's command executed locally and green (recorded); workflow syntax validated (`actionlint`). **CI run on GitHub blocked by BLK-010.**
  - Evidence (2026-11-29): `.github/workflows/ci.yml` (9 jobs, actions pinned to SHAs) — actionlint 1.7.12 exit 0; locally green: pint, phpstan, pest 67/180, composer audit, frontend check + audit, runtime check + audit, openapi lint + audit, verify.sh, 4 image builds + non-root check; gitleaks 8.30.1 history scan "no leaks found" (11 commits), planted-secret probe → detected. **State `[~]`: the workflow has never run on a GitHub runner (BLK-010).**
  - Evidence (2026-11-30, session 3): first GitHub run 46273463901 (`9b4f394`) **failed** — backend Pest 2 failed / 65 passed (`RuntimeShellTest`: no compiled-view directory in a clean checkout); images job skipped; other 7 jobs green. Reproduced locally on a fresh tree; fixed by tracking the Laravel `storage/framework` skeleton + verify.sh guard (`3da24ea`); `dev.sh check` green locally. **Not yet re-run on GitHub: the new developer's account cannot push (403, BLK-010).**
  - Evidence (2026-12-01, session 4): the account now has `push: true` on `origin`; `phase/01-technical-foundation` @ `89e6e98` is on `origin`. GitHub run **46694636521** (push of `89e6e98`, 2026-12-01 16:43 UTC, 2m13s) → **success, all 8 jobs green**: repository verification, workflow lint (actionlint), secret scan (gitleaks), backend (pint, phpstan, tests, audit), frontend, public runtime, API contract lint, container images (first GitHub run of the images job). No job uses `continue-on-error`, `always()` or `|| true` → every gate blocks. **01-T7 `[x]`.**
- [x] 01-T8 Observability baseline: OpenTelemetry, error tracking hook, log redaction of personal data
  - Files: `backend/app/Kernel/Observability/*` (OTel tracer provider, HTTP span middleware, OTLP exporter configured by env, disabled by default), `ErrorReporter` interface + log/null implementations wired into the exception handler, Monolog redaction processor (e-mail, phone, IBAN-like, bearer tokens, `password`/`token`/`secret` keys).
  - Tests: redaction unit tests (each pattern, nested context); span created per request with `http.route`, `request_id`, no query string/PII; reported exceptions reach `ErrorReporter` once; exporter off → no network.
  - Evidence (2026-11-29): `composer check` → Pint PASS 60 files, PHPStan max OK, Pest 67 passed (180 assertions) incl. 14 redaction + 8 observability tests. Negative: redaction processor removed from the json channel → end-to-end test fails; restored → passes. OpenTelemetry api 1.13 / sdk 1.18 / exporter-otlp 1.6.
- [x] 01-T9 Developer tooling: make/scripts targets for setup, test, verify; README quick start updated
  - Files: `scripts/dev.sh` (`setup`, `up`, `down`, `test`, `check`, `verify`; `make` is not available on the Windows host), README quick start, `scripts/verify.sh` extended to check the new structure.
  - Tests: fresh clone into a temp folder → `scripts/dev.sh setup` → app shell loads, `/health/ready` 200 (acceptance criterion 1); `scripts/dev.sh check` runs every gate.
  - Evidence (2026-11-29): `scripts/dev.sh` (setup, up, down, smoke, test, check, verify), README quick start, verify.sh section 8 (22 structure files; no tracked dependency/build output — negative test: force-added runtime manifest → FAIL). `dev.sh smoke` against the running stack → `/health/ready` 200, app shell + bundle 200. **Open:** the fresh-clone run (clean volumes, new clone, `dev.sh setup`) was started and interrupted by the owner during `composer install` for the handover — not completed, so acceptance criterion 1 is unverified.
  - Evidence (2026-11-30, session 3, Linux): first fresh-clone run failed at `composer install` (dev container user could not write the bind mount) → fixed in `scripts/php.sh` (`e122e13`). Acceptance run on a genuinely fresh clone of `121f671` (no LUMRET containers/volumes/images) → `dev.sh setup` exit 0, `/health/ready` 200, app shell + bundle 200, shell rendered in headless Chrome; Pest 67 passed in the clone. **Acceptance criterion 1 verified.**

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Running skeleton locally and in CI; health endpoints; documented setup.

## 7. Acceptance criteria
- [x] Fresh clone → documented setup → app shell loads and `/health/ready` returns 200 (2026-11-30, fresh clone of `121f671`, see EXECUTION_LOG)
- [x] CI green with all gates blocking (2026-12-01, GitHub run 46694636521 on `89e6e98`, 8/8 jobs success; earlier failure 46273463901 fixed in `3da24ea`)
- [x] Static analysis at max level with zero errors (PHPStan max, no baseline — 01-T2…T8)
- [x] App shell bundle < 250 kB gzip (121.3 kB — 01-T3)

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

Phase 01 note: the only routes are public health/preview routes; the route-marker test (01-T1) covers "every route has a policy or an explicit public marker". Cross-tenant suites start with tenant data (Phase 04).

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-01-complete` created after approval.

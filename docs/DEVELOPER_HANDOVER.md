# Developer handover

This file always contains the **latest** handover report (section A) and the permanent protocols (sections B–C).
Older reports are kept in EXECUTION_LOG.md. The report must be factual: anything not verified is listed as
incomplete or unverified, never as done.

---

## A. Latest handover report

**Date:** 2026-11-29 · **Developer:** Claude Code session 2 (for the project owner) · **Session goal:** close Phase 00, implement Phase 01, hand over to a new developer

1. **Current phase and task** — Phase **01 Technical foundation `[~]`** on branch `phase/01-technical-foundation`. 7 of 9 tasks `[x]`; **01-T9 `[~]`** (fresh-clone acceptance run not completed) and **01-T7 `[~]`** (CI never observed on GitHub). Phase 00 is `[x]`, approved and tagged.
2. **Completed tasks (verified, with evidence in EXECUTION_LOG)**
   - Phase 00 closure: owner approval quoted; annotated tag `phase-00-complete` → `ff7755b`; DEC-005 confirmed.
   - BLK-005 closed: Docker engine started and the infrastructure smoke-tested (PostgreSQL 16.13, Redis, S3 put/get/delete, Mailpit). MinIO images can no longer be pulled → SeaweedFS 4.55 (DEC-011).
   - 01-T1 backend: Laravel 13 / PHP 8.4 in containers; Kernel (TenantContext, request id, RFC 9457 problems, JSON logs, health probes, route "public"-marker rule). 27 tests at the time.
   - 01-T2 Pint, PHPStan **max** (no baseline), Pest architecture rules per module (negative fixtures: 7/7 failed as expected).
   - 01-T5 OpenAPI 3.1 contract + Redocly lint + contract tests (finding: validator ignores `const` → enums + lint rule).
   - 01-T3 frontend: React 19 / TS 6 strict, TanStack Router/Query, ICU i18n in 6 languages, generated API client + drift check, app shell, F-008 theme + menu rail; 66 tests; shell **121.3 kB gzip** (budget 250).
   - 01-T4 public runtime bundle (0.54 kB gzip) + Blade layout with nonce CSP; preview `/r/_shell` (local/testing only).
   - 01-T6 images api/worker/scheduler/web (non-root) + compose profile `app`; full stack answered through nginx on 127.0.0.1:58080 (`/health/ready` 200, SPA 200).
   - 01-T8 OpenTelemetry request spans (off by default, no path/query), ErrorReporter hook, log redaction of personal data.
3. **Incomplete / unverified tasks**
   - **01-T9 / acceptance criterion 1** — the fresh-clone run (`down -v`, new clone, `bash scripts/dev.sh setup`) was interrupted by the owner during `composer install`. Steps before it worked (secret generation, PHP image, infrastructure). Not verified end to end.
   - **01-T7 / acceptance criterion 2** — `.github/workflows/ci.yml` (9 blocking jobs) is valid (actionlint) and every job's commands pass locally, but no GitHub Actions run has been checked yet. Pushing in this handover triggers the first run.
   - F-008 stays `[~]`: per-user persistence belongs to Phase 03; the legacy/new design switch needs an owner decision (BLK-011).
   - Translations cs/sk/de/hu/pl are developer drafts; a native-speaker review is needed before release.
4. **Files and modules changed** — new: `backend/`, `frontend/`, `runtime/`, `api/`, `infra/docker/php/`, `infra/docker/nginx/`, `infra/docker/postgres/init/`, `.dockerignore`, `.github/workflows/ci.yml` (replaces `verify.yml`), `scripts/dev.sh`, `scripts/php.sh`. Changed: `infra/docker/compose.yml`, `.env.example`, `.gitignore`, `scripts/verify.sh` (secret regex fix, dependency folders excluded from the scan, app-profile validation, structure section), `README.md`, docs. Full list: `git diff --stat main...phase/01-technical-foundation`.
5. **Git** — work branch `phase/01-technical-foundation` (9 task branches `phase/01/t<n>-*` merged with `--no-ff`; T5, T8 were done before T3, T7 because of dependencies). Latest verified code commit: `6931ddb` (01-T9 tooling); this handover is the docs commit on top of merge `96d33b0`. `main` = `b925a16` (Phase 00 approval docs). Tag `phase-00-complete` → `ff7755b`. **Pushed to `origin`:** `main`, `phase/01-technical-foundation`, tag `phase-00-complete` (task branches not pushed; their history is in the phase branch). Phase 01 is **not** merged into `main` (needs both open criteria + owner approval).
6. **Tests executed and actual results** (last runs in this session)
   - `bash scripts/php.sh composer check` → Pint PASS 60 files · PHPStan `[OK] No errors` · **Pest 67 passed (180 assertions)** · `composer audit` no advisories.
   - `cd frontend && npm run check` → drift PASS · ESLint 0 · tsc 0 · **Vitest 66 passed** · build OK · 121.3 kB ≤ 250 kB; `npm audit --audit-level=high` 0.
   - `cd runtime && npm run check` → **11 passed**, 0.54 kB ≤ 30 kB; audit 0. `cd api && npm run lint` → valid; audit 0.
   - actionlint → exit 0; gitleaks history (11 commits) → no leaks; images build, all non-root.
   - `bash scripts/verify.sh` → `RESULT: PASS (0 warning(s))` (on the owner's machine; without `.forbidden-terms.local` it prints 1 warning).
7. **Known bugs and blockers** — no known bugs. Blockers: BLK-001…004, 006…009 (later phases), **BLK-010 partly resolved** (remote exists, push authorized; CI result pending), **BLK-011** (design switch decision). Operational notes: Docker Hub/ghcr pulls on this machine hit intermittent TLS timeouts (retry fixes); the first `npm ci` inside an image build once failed transiently.
8. **Technical decisions made** — DEC-005 confirmed by owner; DEC-011 (SeaweedFS instead of MinIO, pinned images); DEC-012 (worker uses `queue:work` until Horizon gets an authenticated platform-admin dashboard). Smaller choices are recorded in EXECUTION_LOG per task (TypeScript 6.0.3 because typescript-eslint supports `<6.1`; `axe-core` direct instead of unmaintained `vitest-axe`; health endpoints implemented in 01-T1).
9. **Environment or setup changes** — owner's machine: Docker Desktop started; LUMRET containers and volumes are **currently removed** (clean state after the interrupted clone test); the repository's local `.env` (git-ignored) holds generated dev secrets incl. `LUMRET_APP_KEY` — run `bash scripts/dev.sh setup` to recreate the stack. Images built locally: `lumret-php:dev`, `lumret-{api,worker,scheduler,web}:local|ci`. `.forbidden-terms.local` (independence-scan terms) is not in Git; the new developer gets it from the owner through a private channel. No other project, container or system was touched.
10. **Exact next recommended task**
    1. Verify acceptance criterion 1 (finish 01-T9): on a machine with no LUMRET volumes, fresh clone → `bash scripts/dev.sh setup` → expect `OK — open http://127.0.0.1:58080`; open the URL and confirm the shell renders; record the result.
    2. Check the first GitHub Actions run of `ci.yml` on `phase/01-technical-foundation`; fix runner-specific failures without weakening any gate; record the result (finish 01-T7).
    3. When all four acceptance criteria pass: update docs, then ask the owner: *"Phase 01 is complete. All required acceptance criteria have passed. Do you approve proceeding to Phase 02?"* Merge into `main` and tag `phase-01-complete` only after approval.
    Do not start Phase 02 or any business feature.
11. **Commands to verify the current project**
    ```bash
    git fetch && git checkout phase/01-technical-foundation
    git status && git log --oneline -15
    bash scripts/verify.sh
    bash scripts/dev.sh setup     # first time: .env, images, dependencies, stack, migrations, smoke test
    bash scripts/dev.sh check     # every local CI gate
    bash scripts/dev.sh smoke     # stack is up: /health/ready 200 + app shell
    bash scripts/handover-snapshot.sh
    ```

### Discrepancies found at session start (session 2)
- The owner reported Docker Desktop as running; the engine was not reachable (WSL distro stopped). Started by the session; BLK-005 then closed with evidence.
- The owner's message contained the unfilled template text for the remote URL → treated as "stay local". Later in the session a remote `origin` appeared (configured outside this session) and the owner authorized the push.
- The Git status snapshot given to the session showed no commits; the actual repository had `095be2f` and `ff7755b`, matching this file. No conflict with the code.

---

## B. New developer / new session onboarding protocol (mandatory)

1. Read `CLAUDE.md`.
2. Read `README.md` and `docs/PROJECT_OVERVIEW.md`.
3. Read `docs/ARCHITECTURE.md`.
4. Read `docs/CURRENT_STATUS.md`.
5. Read this file (section A).
6. Read the current phase checklist `docs/phases/PHASE-<NN>.md`.
7. Inspect `git status`, the current branch and recent commits (`git log --oneline -15`).
8. Inspect the actual implementation and the relevant tests.
9. Compare section A with the repository: branch, latest commit, file changes, task states, test results (re-run `scripts/verify.sh` and the tests named in item 6).
10. Identify the exact next incomplete task.

Then post a concise **resumption summary**: phase/task, verified state, discrepancies, next task — and begin the
next **authorized** task. Do not restart verified work. Do not ask the owner for information already in the repository.

If section A conflicts with the code or Git state: stop new work, investigate, record the discrepancy here
("Discrepancies found at session start") and in EXECUTION_LOG, correct task states to what is verified, then continue.
If the working tree contains uncommitted changes from someone else: do not discard or overwrite them; record them and ask the owner.

## C. Handover report template (copy into section A at the end of every session)

```
**Date:** · **Developer:** · **Session goal:**
1. Current phase and task —
2. Completed tasks (verified, with evidence) —
3. Incomplete / unverified tasks —
4. Files and modules changed —
5. Git — branch, latest commit hash + message, tags, pushed? —
6. Tests executed and actual results (command → counts/failures) —
7. Known bugs and blockers —
8. Technical decisions made (DEC-IDs) —
9. Environment or setup changes —
10. Exact next recommended task —
11. Commands to verify the current project —
### Discrepancies found at session start
```
Before writing it, run `bash scripts/handover-snapshot.sh` and copy facts from its output.

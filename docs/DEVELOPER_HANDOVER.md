# Developer handover

This file always contains the **latest** handover report (section A) and the permanent protocols (sections B–C).
Older reports are kept in EXECUTION_LOG.md. The report must be factual: anything not verified is listed as
incomplete or unverified, never as done.

---

## A. Latest handover report

**Date:** 2026-12-02 · **Developer:** Claude Code session 4 (Linux machine, for the project owner) · **Session goal:** Phases 01–02 completed and approved; Phase 03 started

1. **Current phase and task** — **Phase 03 Identity `[~]`** on `phase/03-identity` (from `main` @ `0272505`), pushed. 03-T1 `[x]` (spec S1–S9 in PHASE-03 §4), 03-T2 `[x]` (identity tables). **Next: 03-T3 invitation acceptance** (spec S3), then T4 (login/logout/reset/confirm API + screens), T5 (session hardening), T6 (TOTP MFA), T7 (locale), T8 (seeds, security tests, demo owner credentials — DEC-016).
2. **Completed tasks (verified)** — Phase 01 `[x]` (tag `phase-01-complete`), Phase 02 `[x]` (approved 2026-12-02, merged `0272505`, tag `phase-02-complete`, CI green on `main`), 03-T1, 03-T2 — evidence in EXECUTION_LOG.
3. **Incomplete / unverified** — 03-T3…T8 not started. Open: BLK-012 (staging: full-volume benchmark, staging backup drill), DEC-016 owner confirmation, BLK-011 (F-008), `.forbidden-terms.local` (verify.sh warning).
4. **Files changed in Phase 03 so far** — `docs/phases/PHASE-03.md` (spec), DEC-019/020, migration `2026_12_02_000006_create_identity_tables.php`, `Rls` (user isolation), `RlsAudit` (tenant + user scopes), `tests/Feature/Identity/IdentitySchemaTest.php`, `backend/database/schema/lumret.snapshot`, `docs/DATA_MODEL.md`.
5. **Git** — `phase/03-identity` @ `925510c` (+ this docs commit); task branches `phase/03/t1-requirement-spec`, `phase/03/t2-identity-tables` pushed. `main` = `0272505`; tags `phase-00/01/02-complete`.
6. **Tests** — last `bash scripts/dev.sh check` → exit 0: PHPStan `[OK] No errors`, **Pest 170 passed (546 assertions)**, frontend 66, runtime 11, verify.sh PASS (1 warning).
7. **Known bugs and blockers** — none open in code. Blockers as in item 3 plus BLK-001…004, 006…009.
8. **Decisions** — this session: DEC-013…020 (see DECISIONS_LOG).
9. **Environment** — `.env` has `LUMRET_DB_APP_PASSWORD`/`LUMRET_DB_PLATFORM_PASSWORD`; app connects as `lumret_app`; migrations `--database=pgsql_owner` (dev.sh does it); `php.sh` runs with `APP_ENV=local`; after a migration run `bash scripts/php.sh env DB_DATABASE=lumret_test php artisan lumret:db:schema-snapshot` and commit the reviewed diff. Stack running (`dev.sh down` to stop).
10. **Exact next recommended task** — 03-T3 on a task branch `phase/03/t3-invitation-acceptance`: Identity module (`app/Modules/Identity`), invitation service (create with token → hash, accept new/existing user, outbox `identity.invitation_accepted`, `email_verified_at`), public endpoints `GET/POST /api/v1/invitations/{token}` in the OpenAPI spec first, contract + feature tests per S3; then T4.
11. **Commands to verify**
    ```bash
    git fetch && git checkout phase/03-identity && git log --oneline -15
    bash scripts/verify.sh
    bash scripts/dev.sh setup     # or: up
    bash scripts/dev.sh check
    gh run list --branch phase/03-identity --limit 5
    ```

### Discrepancies found at session start (session 4, 2026-12-01)
- Handover §3/§5/§7 said the branch was not pushed (403) and BLK-010 open; actually `origin/phase/01-technical-foundation` = `89e6e98` (= local HEAD) and the account now has `push: true`. The push happened outside the sessions; CI run 46694636521 was already finished and green.
- Handover §10 expected "all 9 jobs"; `ci.yml` defines **8** jobs (repository, workflow-lint, secret-scan, backend, frontend, runtime, openapi, images). The "9" was a miscount; all 8 ran.

### Discrepancies found at session start (session 3, 2026-11-30, fresh clone on a new machine)
- First GitHub CI run 46273463901 (push of `9b4f394`) **failed** in the backend job: 2 of 67 Pest tests (`RuntimeShellTest`, "Please provide a valid cache path"); images job skipped. §3/§6 above said the run was unchecked and Pest 67 passed.
- Cause: `backend/storage/framework/{cache/data,sessions,testing,views}` are not tracked (root `.gitignore` ignores them; the excepted `.gitkeep` was never committed). Local runs passed only because the previous machine had the ignored folders.
- The GitHub account on the new developer's machine has no push permission on `origin` (403) → BLK-010 re-opened.
- `.forbidden-terms.local` not yet received → verify.sh `PASS (1 warning)`.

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

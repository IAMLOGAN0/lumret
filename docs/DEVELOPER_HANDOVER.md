# Developer handover

This file always contains the **latest** handover report (section A) and the permanent protocols (sections B–C).
Older reports are kept in EXECUTION_LOG.md. The report must be factual: anything not verified is listed as
incomplete or unverified, never as done.

---

## A. Latest handover report

**Date:** 2026-12-02 · **Developer:** Claude Code session 4 (Linux machine, for the project owner) · **Session goal:** finish Phase 01, then Phase 02 (owner-approved)

1. **Current phase and task** — **Phase 02 Database foundation & seed framework: all 9 tasks `[x]`, all 4 acceptance criteria `[x]`**, branch `phase/02-database-foundation` (pushed, CI green). Waiting for the owner's approval to proceed to Phase 03; then merge into `main` + tag `phase-02-complete`. Phase 01 is `[x]`: merged into `main` (`1cad36f`), tag `phase-01-complete`, CI green on `main` (DEC-013/014).
2. **Completed tasks (verified, evidence in EXECUTION_LOG 2026-12-01/02)**
   - 01-T7 / Phase 01 criterion 2: CI run 46694636521 green (8/8).
   - 02-T1 data model + ERD (`docs/DATA_MODEL.md`) · 02-T2 migration conventions (`Conventions`, `Ddl`, citext, stubs) · 02-T3 roles + RLS (`roles.sql`, `lumret_app`/`pgsql_owner`/`pgsql_platform` connections, `Rls`, `RlsAudit`, `TenantDatabase`; DEC-015) · 02-T4 core tables (tenants, tenant_modules, tenant_settings, feature_flags, tenant_feature_flags, audit_events ⧗, outbox_messages, seed_runs; `PublicId`) · 02-T5 partition management (registry, SECURITY DEFINER functions, `lumret:partitions:maintain` daily) · 02-T6 seed framework (reference data versioned, `DevelopmentSeeder`, demo tenants, tenant-aware factories; DEC-016) · 02-T7 integrity suite (schema snapshot, `SchemaRules`, round trip, `DataInvariants`, `lumret:db:integrity` nightly) · 02-T8 benchmark spike at 1/10 (DEC-017, `docs/benchmarks/BENCHMARK_SPIKE_02.md`) · 02-T9 destructive-command guard + local backup drill + runbook (DEC-018).
   - Mutation tests recorded for T3 (RLS), T4 (audit append-only), T5 (partition privileges), T6 (production guard), T7 (snapshot, round trip), T9 (guard).
3. **Incomplete / unverified tasks**
   - Phase 02 open sub-items (owner-accepted, BLK-012): full-volume benchmark and backup drill on **staging** (no staging yet, BLK-003).
   - DEC-016 (demo-tenant owner credentials move to 03-T8) — developer decision, **owner to confirm**.
   - 02-T6: the red run of `SeedingTest` was not executed before the implementation (compensated by a mutation test) — recorded honestly.
   - Carried over: F-008 `[~]` (BLK-011), `.forbidden-terms.local` not received (verify.sh warning), translations are drafts.
4. **Files and modules changed** — `backend/app/Kernel/Database/**` (Conventions, Ddl, Rls, RlsAudit, TenantDatabase, DestructiveCommandGuard, Partitions/*, Integrity/*), `backend/app/Kernel/Ids/PublicId.php`, `backend/app/Kernel/Seeding/*`, `backend/database/migrations/2026_12_02_00000{1..5}_*`, `backend/database/{seeders,factories,schema}/*`, `backend/stubs/*`, `backend/config/database.php`, `backend/routes/console.php`, `backend/phpunit.xml`, tests under `backend/tests/{Unit/Kernel,Feature/Database,Feature/Kernel,Concerns}`; `infra/docker/postgres/roles.sql`, `infra/docker/compose.yml`, `infra/docker/nginx/default.conf` (per-request upstream resolution fix), `infra/benchmark/*`; `scripts/{dev,php,verify,benchmark-spike,backup-drill}.sh`; `.env.example`; `.github/workflows/ci.yml`; docs (DATA_MODEL, ARCHITECTURE link, DEVELOPMENT_RULES §6, README, phases 01–03, PHASE_CHECKLIST, DECISIONS DEC-013…018, BLOCKERS BLK-010 closed / BLK-012, runbooks, benchmarks).
5. **Git** — `phase/02-database-foundation` @ `04cf161` (+ this handover commit), pushed; all task branches `phase/02/t1…t9` and `phase/01/t9-fresh-clone-fixes` pushed. `main` = `1cad36f` (Phase 01 merge), tags `phase-00-complete`, `phase-01-complete` (pushed). Phase 02 not yet merged into `main`, no `phase-02-complete` tag (needs approval).
6. **Tests executed and actual results** — final `bash scripts/dev.sh check` → exit 0: Pint PASS, PHPStan `[OK] No errors`, **Pest 161 passed (507 assertions)**, frontend Vitest 66 passed, runtime 11 passed, bundle 121.3 kB ≤ 250 kB, audits 0, verify.sh PASS (1 warning). GitHub `ci` on `04cf161` (run 46921545452) → success 8/8; every earlier Phase 02 merge commit green. `backup-drill.sh` PASS; `benchmark-spike.sh 0.1 20` results in the report.
7. **Known bugs and blockers** — no open bugs. Fixed this session: nginx stale api IP after api recreation (502); `$_SERVER` override of phpunit env. Blockers: BLK-012 (staging), BLK-003 (hosting), BLK-009 (retention/RPO/RTO, performance targets), BLK-011 (F-008), BLK-001/002/004/006/007/008 later phases. BLK-010 closed.
8. **Technical decisions made** — DEC-013 (Phase 02 approval), DEC-014 (Phase 01 merged now), DEC-015 (roles without BYPASSRLS, provisioning outside migrations), DEC-016 (demo credentials → 03-T8, owner to confirm), DEC-017 (scaled benchmark), DEC-018 (local drill + guard).
9. **Environment or setup changes** — `.env` gains `LUMRET_DB_APP_PASSWORD` / `LUMRET_DB_PLATFORM_PASSWORD` (generated automatically by `dev.sh up`/`setup` on existing checkouts); the app connects as `lumret_app`; migrations: `php artisan migrate --database=pgsql_owner` (dev.sh does it); `dev.sh up` also seeds reference data + demo tenants; `php.sh` runs with `APP_ENV=local`. Stack is **running** (`bash scripts/dev.sh down` to stop).
10. **Exact next recommended task**
    1. Ask the owner: *"Phase 02 is complete. All required acceptance criteria have passed. Do you approve proceeding to Phase 03?"* — mention BLK-012 (staging follow-ups) and DEC-016 (confirm).
    2. After an explicit YES / APPROVED: merge `phase/02-database-foundation` into `main` (`--no-ff`), push, confirm CI green on `main`, tag `phase-02-complete` and push it; set Phase 02 `[x]` in PHASE_CHECKLIST.
    3. Then branch `phase/03-<slug>` from `main` and start Phase 03 (`docs/phases/PHASE-03.md`); 03-T8 includes the demo-tenant owner credentials.
11. **Commands to verify the current project**
    ```bash
    git fetch && git checkout phase/02-database-foundation
    git status && git log --oneline -15
    bash scripts/verify.sh
    bash scripts/dev.sh setup     # first time (also provisions DB roles, migrates as owner, seeds)
    bash scripts/dev.sh check     # every local CI gate
    bash scripts/dev.sh smoke
    bash scripts/php.sh php artisan lumret:db:integrity
    bash scripts/backup-drill.sh
    gh run list --branch phase/02-database-foundation --limit 5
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

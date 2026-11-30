# Developer handover

This file always contains the **latest** handover report (section A) and the permanent protocols (sections B–C).
Older reports are kept in EXECUTION_LOG.md. The report must be factual: anything not verified is listed as
incomplete or unverified, never as done.

---

## A. Latest handover report

**Date:** 2026-11-30 · **Developer:** Claude Code session 3 (new developer, fresh clone on a Linux machine, for the project owner) · **Session goal:** finish the open Phase 01 items (acceptance criteria 1 and 2) without starting Phase 02

1. **Current phase and task** — Phase **01 Technical foundation `[~]`** on branch `phase/01-technical-foundation`. 8 of 9 tasks `[x]`. Open: **01-T7 `[~]`** — the CI fix is committed locally but cannot be pushed (BLK-010), so "CI green" (acceptance criterion 2) is unverified. Criteria 1, 3, 4 are `[x]`.
2. **Completed tasks (verified, with evidence in EXECUTION_LOG 2026-11-30)**
   - **01-T9 / acceptance criterion 1 `[x]`**: a genuinely fresh clone of `121f671` (no LUMRET containers, volumes or images) → `bash scripts/dev.sh setup` exit 0 → `/health/ready` 200 `{"status":"ok","checks":{"database":"ok","redis":"ok"}}`, app shell + bundle 200, shell rendered in headless Chrome ("All systems are operational"); Pest 67 passed in the clone.
   - Fresh-clone defect 1 (Linux): the PHP dev container (`www-data`, uid 82) could not write the bind-mounted `backend/` → `composer install` failed. Fixed in `scripts/php.sh` (`e122e13`): runs as the host user on Linux/macOS (never root), Windows unchanged.
   - Fresh-clone defect 2 = the cause of the failed CI run: `backend/storage/framework/*` skeleton not tracked → "Please provide a valid cache path" in `RuntimeShellTest`. Fixed (`3da24ea`): skeleton `.gitignore`s tracked, root `.gitignore` corrected, verify.sh guard (negative test FAIL → restored PASS). Reproduced before the fix (2 failed / 65 passed, identical to CI), 67/67 after.
3. **Incomplete / unverified tasks**
   - **01-T7 / acceptance criterion 2** — GitHub run 46273463901 (on `9b4f394`) failed: backend Pest 2 failed / 65 passed; `container images` skipped; the other 7 jobs passed. The fix is in `121f671` but **not pushed**: the GitHub account on the new developer's machine has `push: false` on `origin` (`git push` → 403). A green GitHub run has never been observed. The `images` job has never run on GitHub (images build locally).
   - F-008 stays `[~]` (per-user persistence Phase 03; design switch BLK-011). Translations cs/sk/de/hu/pl are drafts (native review needed before release).
   - Independence scan not executed this session: `.forbidden-terms.local` not yet received from the owner (verify.sh warning).
4. **Files and modules changed (this session)** — `scripts/php.sh` (dev container user), `.gitignore` (storage negations), `backend/storage/framework/{cache,cache/data,sessions,testing,views}/.gitignore` (new), `scripts/verify.sh` (+5 structure files); docs: `EXECUTION_LOG.md`, `DEVELOPER_HANDOVER.md`, `CURRENT_STATUS.md`, `BLOCKERS.md` (BLK-010 re-opened), `phases/PHASE-01.md`.
5. **Git** — branch `phase/01-technical-foundation`; latest code commit `121f671` "Merge 01-T9/01-T7 fresh-clone fixes (dev container user, storage skeleton) into phase/01-technical-foundation" (task branch `phase/01/t9-fresh-clone-fixes`: `e122e13`, `3da24ea`, merged `--no-ff`); the handover docs commit follows it. `origin/phase/01-technical-foundation` is still `9b4f394` — **local commits not pushed (403, BLK-010)**. `main` = `b925a16`, tag `phase-00-complete` → `ff7755b`. Phase 01 not merged into `main`, no `phase-01-complete` tag (requires criterion 2 + owner approval).
6. **Tests executed and actual results (this session)**
   - `bash scripts/dev.sh check` → exit 0: Pint PASS 60 files · PHPStan `[OK] No errors` · **Pest 67 passed (180 assertions)** · composer audit no advisories · frontend drift PASS, ESLint 0, tsc 0, **Vitest 66 passed**, build OK, **121.3 kB gzip ≤ 250 kB**, npm audit 0 · runtime **11 passed**, 0.54 kB ≤ 30 kB, audit 0 · OpenAPI valid, audit 0 · verify.sh PASS.
   - Before the fix on a clean tree: Pest **2 failed, 65 passed (171 assertions)** (reproduces CI).
   - `dev.sh setup` runs: #1 unmodified clone → FAIL at composer install (exit 1); #2 with fix → exit 0; #3 fresh clone of `121f671` → exit 0, smoke OK, headless-Chrome render OK.
   - verify.sh negative test (skeleton file removed) → `RESULT: FAIL`; restored → `PASS (1 warning)`.
   - Final `bash scripts/verify.sh` → `RESULT: PASS (1 warning(s))` — the warning is the missing `.forbidden-terms.local`.
7. **Known bugs and blockers** — no known open bugs. **BLK-010 re-opened**: write access to `origin` for the new developer (or the owner pushes the branch). BLK-001…004, 006…009 (later phases), BLK-011 (design switch decision).
8. **Technical decisions made** — no new DEC entries. Small choice: the PHP dev container runs as the host uid/gid on Linux/macOS instead of `www-data` (dev only; production images unchanged, still non-root).
9. **Environment or setup changes** — new developer machine: Linux, Docker 29.10.0, Compose v5.8.0, Node 24.15.0 (README asks for Node 22; all gates pass with 24). LUMRET stack is **running** from the main working copy (`bash scripts/dev.sh down` to stop); repo `.env` (git-ignored) holds generated dev secrets. Images `lumret-php:dev`, `lumret-{api,worker,scheduler,web}:local`. Other projects' containers on this machine were not touched. `.forbidden-terms.local` still to be provided by the owner.
10. **Exact next recommended task**
    1. Owner: grant the new developer write access to the GitHub repository (or push `phase/01-technical-foundation` yourself). Then `git push origin phase/01-technical-foundation`.
    2. Watch the triggered `ci` run (`gh run list --branch phase/01-technical-foundation`, `gh run watch <id>`). Expect all 9 jobs green incl. `container images` (first time on GitHub). Fix any runner-specific failure without weakening a gate; record the run id and result; set 01-T7 `[x]` and criterion 2 `[x]`.
    3. Receive `.forbidden-terms.local` from the owner and re-run `bash scripts/verify.sh` → expect `PASS (0 warning(s))`.
    4. Then ask the owner: *"Phase 01 is complete. All required acceptance criteria have passed. Do you approve proceeding to Phase 02?"* Merge into `main` and tag `phase-01-complete` only after approval. Do not start Phase 02.
11. **Commands to verify the current project**
    ```bash
    git fetch && git checkout phase/01-technical-foundation
    git status && git log --oneline -15
    bash scripts/verify.sh
    bash scripts/dev.sh setup     # first time: .env, images, dependencies, stack, migrations, smoke test
    bash scripts/dev.sh check     # every local CI gate
    bash scripts/dev.sh smoke     # stack is up: /health/ready 200 + app shell
    gh run list --branch phase/01-technical-foundation --limit 5
    bash scripts/handover-snapshot.sh
    ```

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

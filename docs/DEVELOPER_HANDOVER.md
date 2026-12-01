# Developer handover

This file always contains the **latest** handover report (section A) and the permanent protocols (sections B–C).
Older reports are kept in EXECUTION_LOG.md. The report must be factual: anything not verified is listed as
incomplete or unverified, never as done.

---

## A. Latest handover report

**Date:** 2026-12-01 · **Developer:** Claude Code session 4 (same Linux machine as session 3, for the project owner) · **Session goal:** finish Phase 01 (acceptance criterion 2 "CI green") without starting Phase 02

1. **Current phase and task** — Phase **01 Technical foundation** on branch `phase/01-technical-foundation`: **all 9 tasks `[x]`, all 4 acceptance criteria `[x]`**. Remaining boundary steps need the owner: approval → merge into `main` → CI green on `main` → tag `phase-01-complete`. Phase stays `[~]` in PHASE_CHECKLIST until then. Phase 02 **not started**.
2. **Completed tasks (verified, with evidence in EXECUTION_LOG 2026-12-01)**
   - **01-T7 / acceptance criterion 2 `[x]`**: GitHub run **46694636521** (push of `89e6e98`, 2026-12-01 16:43 UTC) → success, **8/8 jobs green** incl. `container images` (first time on GitHub) and backend (pint, phpstan, Pest, audit). The earlier failure (46273463901) is fixed by `3da24ea`. `ci.yml` has no `continue-on-error`, `always()` or `|| true` → every gate blocks.
   - Session 3 work (01-T9, criterion 1, fresh-clone fixes `e122e13`, `3da24ea`) unchanged — see EXECUTION_LOG 2026-11-30.
3. **Incomplete / unverified tasks**
   - Phase boundary (owner approval, merge into `main`, CI on `main`, tag) — not done; waits for the owner's explicit YES / APPROVED.
   - F-008 stays `[~]` (per-user persistence Phase 03; design switch → BLK-011, owner decision). Translations cs/sk/de/hu/pl are drafts (native review needed before release).
   - Independence scan not executed: `.forbidden-terms.local` not yet received from the owner (verify.sh warning).
4. **Files and modules changed (this session)** — docs only: `DEVELOPER_HANDOVER.md`, `CURRENT_STATUS.md`, `EXECUTION_LOG.md`, `BLOCKERS.md` (BLK-010 closed), `phases/PHASE-01.md` (01-T7 `[x]`, criterion 2 `[x]`). No code changes.
5. **Git** — branch `phase/01-technical-foundation`; latest code state `121f671`; `89e6e98` (handover docs) was already on `origin` at session start (pushed outside this session) and is the commit CI verified; this session's docs commit follows it. `main` = `b925a16`, tag `phase-00-complete` → `ff7755b`. Phase 01 not merged, no `phase-01-complete` tag (requires owner approval).
6. **Tests executed and actual results (this session)**
   - `gh run view 46694636521` → `headSha 89e6e98…`, conclusion `success`; jobs: public runtime, frontend, secret scan, repository verification, API contract lint, workflow lint, backend, container images — all `success`.
   - `gh api repos/<origin>` → `push: true`.
   - `bash scripts/dev.sh up` → all 8 containers up, migrations "Nothing to migrate", smoke `/health/ready` 200 `{"database":"ok","redis":"ok"}`, app shell + bundle 200.
   - `bash scripts/verify.sh` → `RESULT: PASS (1 warning(s))` — warning: no `.forbidden-terms.local`.
7. **Known bugs and blockers** — no known open bugs. BLK-010 **closed**. Open: BLK-001…004, 006…009 (later phases), BLK-011 (F-008 design switch decision).
8. **Technical decisions made** — none.
9. **Environment or setup changes** — none. LUMRET stack **stopped** (`bash scripts/dev.sh down`; data volumes kept). Linux, Docker 29.10.0, Compose v5.8.0, Node 24.15.0.
10. **Exact next recommended task**
    1. Ask the owner: *"Phase 01 is complete. All required acceptance criteria have passed. Do you approve proceeding to Phase 02?"* (mention the open owner items: BLK-011 for F-008, `.forbidden-terms.local`).
    2. After an explicit YES / APPROVED (quote it in EXECUTION_LOG): `git checkout main && git merge --no-ff phase/01-technical-foundation`, push `main` (authorized push), confirm the `ci` and `verify` runs on `main` are green, then `git tag -a phase-01-complete -m "..."` and push the tag. Set Phase 01 `[x]` in PHASE_CHECKLIST.
    3. Only then create `phase/02-<slug>` from `main` and start Phase 02 (`docs/phases/PHASE-02.md`).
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

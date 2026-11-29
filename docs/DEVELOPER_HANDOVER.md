# Developer handover

This file always contains the **latest** handover report (section A) and the permanent protocols (sections B–C).
Older reports are kept in EXECUTION_LOG.md. The report must be factual: anything not verified is listed as
incomplete or unverified, never as done.

---

## A. Latest handover report

**Date:** 2026-11-29 · **Developer:** Claude Code session (for the project owner) · **Session goal:** Phase 00 project foundation

1. **Current phase and task** — Phase 00, all tasks 00-T1…00-T8 done; phase **awaiting owner approval**. No Phase 01 work started.
2. **Completed tasks (verified)**
   - 00-T1 repository (`git init -b main`), `.gitignore` (excludes `.env`, keys, `.forbidden-terms.local`), `.gitattributes`, `.editorconfig`, `.env.example` (no values).
   - 00-T2 `infra/docker/compose.yml` (PostgreSQL 16, Redis 7, MinIO, Mailpit; own network `lumret_dev`, volumes `lumret_*`, ports on 127.0.0.1).
   - 00-T3 documentation system (16 required documents + requirements).
   - 00-T4 22 phase specifications (00–20 + P12) with 164 tasks/gates.
   - 00-T5 `docs/requirements/BUSINESS_RULES.md`, `docs/requirements/INTEGRATIONS.md`.
   - 00-T6 `scripts/verify.sh`, `scripts/handover-snapshot.sh`, `.github/workflows/verify.yml`.
   - 00-T7 verification run (results in item 6). A defect in the first version of the independence scan was found and fixed in this session: Git Bash `grep -w -F -i` crashed and the crash was counted as "not found"; the scan now uses a regex word boundary, treats any grep exit code other than 0/1 as a failure, and was proven with a negative test.
   - 00-T8 initial commit (item 5).
3. **Incomplete / unverified**
   - Compose configuration **validated** (`docker compose config`), but the services were **never started**: the Docker engine was not running on this machine (BLK-005).
   - CI workflow **never executed**: no remote repository (BLK-010).
   - DEC-005 (self-service sign-up not required for launch) awaits owner confirmation.
4. **Files and modules changed** — all files in the repository are new in this session (see `git show --stat` of the commits in item 5).
5. **Git** — branch `main`; commits: `095be2f83e107066e3080f2a040f85921d9814c5` "chore: establish LUMRET project foundation and documentation system" (48 files) — latest **verified** commit; this handover update is committed on top of it as a docs-only commit; no tags; no remote; nothing pushed.
6. **Tests executed and actual results** — `bash scripts/verify.sh` → `RESULT: PASS (0 warning(s))` (sections 1–7 all PASS: 21 required files, 22 phase files with 10 sections each, 1 phase in progress, 220 unique features, no secrets/.env, independence scan 24 terms clean — proven by a negative test, compose configuration valid). No application tests exist (no application code yet).
7. **Known bugs and blockers** — no known bugs. Blockers BLK-001…BLK-010 in docs/BLOCKERS.md.
8. **Technical decisions made** — DEC-001…DEC-010 (docs/DECISIONS_LOG.md); DEC-010 (local ports/volume names) taken in this session.
9. **Environment or setup changes** — new folder for this repository only. An untracked local file `.forbidden-terms.local` (independence scan terms, owner-maintained) exists on this machine and is intentionally not committed; a new developer receives it from the owner or creates their own. No other project or system was touched.
10. **Exact next recommended task** — After the owner approves Phase 00: start Phase 01 with **01-T1** (scaffold `backend/`, branch `phase/01-technical-foundation` from `main`). Before that, resolve BLK-005 (start Docker) and decide BLK-010 (remote).
11. **Commands to verify the current project**
    ```bash
    git status && git branch --show-current && git log --oneline -10
    bash scripts/verify.sh
    bash scripts/handover-snapshot.sh
    # optional, Docker running:
    LUMRET_DB_PASSWORD=x LUMRET_S3_ROOT_PASSWORD=x docker compose -f infra/docker/compose.yml config --quiet && echo ok
    ```

### Discrepancies found at session start
None (new repository).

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

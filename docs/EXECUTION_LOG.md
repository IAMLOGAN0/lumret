# Execution log

Append-only. Each entry: date · developer · phase/task · what was done · commands run with actual results ·
decisions · open issues. Never edit past entries; correct them with a new entry.

---

## 2026-11-29 · Claude Code session · Phase 00

**Done**
- Created the repository in its own folder (empty folder confirmed before use; not a Git repository before), `git init -b main`.
- Added repository configuration (`.gitignore`, `.gitattributes`, `.editorconfig`, `.env.example`), local infrastructure definition (`infra/docker/compose.yml`), documentation system, 22 phase specifications, requirements, verification tooling and CI workflow.
- Feature checklist: 220 features, each assigned to exactly one phase; obsolete/duplicate features preserved (DEC-002).
- Created untracked `.forbidden-terms.local` (git-ignored) for the independence scan.

**Commands and results**
- `bash scripts/verify.sh` (first run) → reported PASS, **but the independence scan was invalid**: `grep -rIiqwF` crashed ("Aborted (core dumped)") for all 24 terms and the script counted crashes as "not found". Fixed: regex word-boundary match, exit codes other than 0/1 fail the check.
- Negative test: a term known to be present (`ARCHITECTURE`) → `[FAIL] forbidden term found` (detection proven); real term list restored.
- Independent cross-check with plain `grep -ril` for 15 key terms → 0 files.
- `docker compose -f infra/docker/compose.yml config --quiet` (inside verify.sh) → valid (runs without the Docker engine). Services not started: engine not running (BLK-005).
- Final `bash scripts/verify.sh` → recorded in the handover entry below.

**Decisions**: DEC-001…DEC-009 recorded from owner instructions; DEC-010 taken (local ports, names).

**Open**: owner approval of Phase 00; BLK-001…BLK-010.

- Commit `095be2f` on `main` (48 files). A Git-for-Windows crash dump (`grep.exe.stackdump`) produced by the failed scan was unstaged and deleted before committing; `*.stackdump` added to `.gitignore`.
- Final `bash scripts/verify.sh` → `RESULT: PASS (0 warning(s))`.
- Phase 00 tasks 00-T1…00-T8 marked `[x]`; phase remains `[~]` awaiting owner approval. Not pushed (no remote).

---

## 2026-11-29 · Claude Code session 2 · Phase 00 closure

**Owner approval (quoted):** "Phase 00 is APPROVED. Create the annotated tag phase-00-complete on the current main commit, mark Phase 00 [x] in PHASE_CHECKLIST.md, and log my approval in EXECUTION_LOG.md."
**Owner decision (quoted):** "DEC-005 is confirmed: self-service sign-up is not required for launch." → DEC-005 status set to approved.
**Remote:** the owner's message contained the unfilled template placeholder for the remote URL; per the safe default offered in that template ("none yet — stay local, do not push") nothing is pushed and BLK-010 stays open.

**Start-of-session verification**
- `git status` clean on `main`; `git log` = `ff7755b`, `095be2f` — matches DEVELOPER_HANDOVER §5. No discrepancy in Git state.
- `bash scripts/verify.sh` → `RESULT: PASS (0 warning(s))`.
- Docker: the owner reported Docker Desktop running, but at session start the engine was **not** reachable (`failed to connect to the docker API at npipe:////./pipe/dockerDesktopLinuxEngine`; WSL distro `docker-desktop` Stopped; no Docker processes). Recorded as a discrepancy. Docker Desktop was started by this session; engine reachable after ~3 s wait loop (server 29.4.1, Compose v5.1.3).

**Checkpoint**
- Annotated tag `phase-00-complete` created on `ff7755becdcec810704f6b6bc790ae2a63f15804` (the current `main` commit at approval). Phase 00 was developed directly on `main` (no phase branch) and its CI workflow never ran (no remote, BLK-010); the owner approved with this known state.
- PHASE_CHECKLIST: Phase 00 `[x]`; PHASE-00.md status `[x]`.

---

## 2026-11-29 · Claude Code session 2 · Phase 01 start

- Branch `phase/01-technical-foundation` created from `main` (`b925a16`); `git rev-list --count main..HEAD` → `0`.
- **BLK-005 closure / infrastructure fix.** `docker compose up -d` failed: `pull access denied for minio/minio, repository does not exist`; `quay.io/minio/minio:latest` → `401 UNAUTHORIZED`. Replaced by SeaweedFS `chrislusf/seaweedfs:4.55` (`mini` mode), Mailpit pinned to `v1.34.0` (DEC-011). Probe container: anonymous `GET /` → 403, SigV4 create bucket → 200.
- `docker compose --env-file .env -f infra/docker/compose.yml up -d` → all 4 services started; postgres, redis, mail healthy. Smoke tests: `select version()` → PostgreSQL 16.13; extensions citext, ltree, pg_trgm, pgcrypto, unaccent available; `redis-cli ping` → PONG; S3 signed put/get/delete → 200 / "hello" / 204, anonymous object GET → 403; Mailpit `/api/v1/info` → 200. BLK-005 closed.
- Local `.env` created from `.env.example` with random passwords (git-ignored, verified with `git check-ignore`).
- Phase 01 detailed checklist written into `docs/phases/PHASE-01.md` (files, tests, feature IDs per task; F-008 requirement spec; owner question about the legacy/new design switch).
- `bash scripts/verify.sh` → `RESULT: PASS (0 warning(s))`.

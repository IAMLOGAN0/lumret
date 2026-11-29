# CLAUDE.md — instructions for every Claude Code session and every developer

LUMRET is an independent, multi-tenant customer-feedback SaaS built from scratch. This file is binding. If anything
here conflicts with a request, stop and ask the project owner.

## 1. Start-of-session protocol (mandatory, in this order)

1. Read this file.
2. Read `README.md` and `docs/PROJECT_OVERVIEW.md`.
3. Read `docs/ARCHITECTURE.md`.
4. Read `docs/CURRENT_STATUS.md`.
5. Read `docs/DEVELOPER_HANDOVER.md`.
6. Read the current phase file in `docs/phases/` (named in CURRENT_STATUS).
7. Run `git status`, `git branch --show-current`, `git log --oneline -15`.
8. Inspect the actual implementation and tests for the current phase (do not trust documents alone).
9. Compare the handover report with the repository: branch, latest commit, changed files, task states, test results. Run `scripts/verify.sh`.
10. Identify the exact next incomplete task.

Then report a **resumption summary** (current phase/task, verified state, discrepancies found, next task) and begin
the next **authorized** task. Do not ask the owner to repeat anything that is already documented in the repository.

If the handover conflicts with the code or Git state: do not proceed with new work; investigate, record the
discrepancy in `docs/EXECUTION_LOG.md` and `docs/DEVELOPER_HANDOVER.md` (section "Discrepancies"), correct task
states to what is actually verified, then continue.

Never restart work that is verified as completed. Never discard or overwrite uncommitted changes you did not make —
if the working tree is dirty at session start, record it and ask the owner.

## 2. End-of-session protocol (mandatory before stopping)

Update `docs/DEVELOPER_HANDOVER.md` with all eleven items (template inside the file), update `docs/CURRENT_STATUS.md`,
append to `docs/EXECUTION_LOG.md`, run `scripts/verify.sh`, and commit the documentation update. A task is marked
`[x]` only when its implementation exists **and** its tests were run and passed in this session or are re-verified.

## 3. Phase discipline

- One phase at a time; never start the next phase without the owner's explicit **YES** / **APPROVED** (quote it in the log).
- Work in small, independently verifiable tasks; tests are written with the implementation (tests first where a rule is specified).
- Task states: `[ ] Not started` · `[~] In progress` · `[x] Completed` · `[!] Blocked` (with reason in `docs/BLOCKERS.md`).
- Never silently skip a task; never disable, skip or weaken a failing test.
- At a phase boundary: all acceptance criteria verified, docs updated, Git checkpoint (see §5), then stop and ask:
  *"Phase [X] is complete. All required acceptance criteria have passed. Do you approve proceeding to Phase [X+1]?"*

## 4. Architecture rules (summary — details in docs/ARCHITECTURE.md and docs/DEVELOPMENT_RULES.md)

- Laravel (PHP 8.4, `declare(strict_types=1)`, static analysis at max level) API-first modular monolith; React + TypeScript (strict) SPA; PostgreSQL 16+; Redis; S3-compatible storage; Docker + Nginx. No microservices without an approved decision.
- **Multi-tenancy is non-negotiable:** every tenant-owned row has `tenant_id`; tenant context comes only from the authenticated membership, never from request input; PostgreSQL row-level security is enabled on every tenant table; every route has an authorization policy; cross-tenant tests run in CI.
- No raw SQL with interpolated input; no request arrays written to the database; validated DTOs at module boundaries.
- Sending must be idempotent: a respondent is never queued or sent the same invitation twice (database uniqueness + claim before send).
- Large data: never load full datasets into memory; paginate, stream, aggregate in SQL.
- AI features must never invent questions, options, scales or scores; missing data is shown as "not available".
- Secrets only in environment/secret manager; never in code, docs, tests or commits.

## 5. Git rules

- Branch from an explicit base: `git checkout -b <branch> main` (or the phase branch), then verify with `git rev-list --count <base>..HEAD` (= 0 for a fresh branch).
- Branch names: `phase/<NN>-<slug>` for a phase, `phase/<NN>/t<n>-<slug>` for a task.
- Meaningful commits (`<type>(<scope>): <summary>`, types: feat, fix, test, docs, chore, refactor, ci).
- Never commit `.env`, keys, credentials, customer data or generated build output.
- Phase checkpoint: merge the phase branch into `main` with history kept, CI green, then annotated tag `phase-<NN>-complete` **after** the owner's approval.
- Push only when the owner authorizes it and a remote is configured.

## 6. Independence and safety rules

- LUMRET has no runtime dependency on any other application. Do not connect to, call, read from or write to any other system's databases, URLs, logs, storage or infrastructure.
- Do not modify any other project's source code or environment.
- Do not put names, URLs, credentials or infrastructure details of any other application into this repository. Business requirements are described in LUMRET's own terms (`docs/requirements/`).
- Development and test data are synthetic only. No real customer data in any non-production environment.
- Destructive commands (`migrate:fresh`, `db:wipe`, dropping volumes) only against LUMRET's own local/CI databases.

## 7. Where things are

| Need | File |
|---|---|
| What LUMRET is | docs/PROJECT_OVERVIEW.md |
| How it is built | docs/ARCHITECTURE.md |
| Coding/process rules | docs/DEVELOPMENT_RULES.md, docs/QUALITY_CHECKLIST.md |
| Plan | docs/MASTER_ROADMAP.md, docs/PHASE_CHECKLIST.md, docs/phases/ |
| Features to build | docs/FEATURE_CHECKLIST.md, docs/requirements/ |
| Where we are | docs/CURRENT_STATUS.md, docs/DEVELOPER_HANDOVER.md |
| History / decisions / blockers | docs/EXECUTION_LOG.md, docs/DECISIONS_LOG.md, docs/BLOCKERS.md |
| Dependencies | docs/DEPENDENCIES.md |
| Testing | docs/TESTING_STRATEGY.md |
| Verify the repository | `scripts/verify.sh` |

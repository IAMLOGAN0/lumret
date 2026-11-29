# Phase 00 — Project foundation & documentation system

**Phase status:** `[x] Completed — APPROVED by owner 2026-11-29; tag phase-00-complete → ff7755b` · Estimate: S (≤ 1 week)

## 1. Objective
Establish LUMRET as an independent repository with its documentation system, roadmap, phase and feature checklists, development rules, handover protocol, local infrastructure configuration and repository verification — before any application code.

## 2. Scope
**In scope:** Repository, Git setup, ignore/attribute/editor config, environment template, local infrastructure compose file (not started), documentation system, phase specs, feature checklist, requirements, verification script, CI workflow for verification.

**Out of scope:** Any application code (backend, frontend, runtime scaffolding is Phase 01); any business feature; any connection to other systems.

## 3. Dependencies
None.

## 4. Features
No product features; platform/process work only.

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [x] 00-T1 Create independent repository (own folder, `git init -b main`), `.gitignore`, `.gitattributes`, `.editorconfig`, `.env.example`
- [x] 00-T2 Local infrastructure definition `infra/docker/compose.yml` (PostgreSQL 16, Redis 7, S3-compatible storage, mail catcher; own network/volumes; ports on 127.0.0.1)
- [x] 00-T3 Documentation system: CLAUDE.md, README, PROJECT_OVERVIEW, ARCHITECTURE, DEVELOPMENT_RULES, MASTER_ROADMAP, PHASE_CHECKLIST, FEATURE_CHECKLIST, DEPENDENCIES, CURRENT_STATUS, DEVELOPER_HANDOVER, EXECUTION_LOG, DECISIONS_LOG, BLOCKERS, TESTING_STRATEGY, QUALITY_CHECKLIST
- [x] 00-T4 Phase specifications PHASE-00 … PHASE-20 and pilot gate P12 with task checklists
- [x] 00-T5 Requirements in LUMRET terms (`docs/requirements/`): business rules and integration requirements
- [x] 00-T6 Verification tooling: `scripts/verify.sh`, `scripts/handover-snapshot.sh`; CI workflow running verification
- [x] 00-T7 Verify: run `scripts/verify.sh`; validate compose file syntax; independence scan (no other application names/URLs/credentials)
- [x] 00-T8 Initial commit(s) on `main`; record commit in DEVELOPER_HANDOVER; tag-free (phase tag only after owner approval)

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Repository with documentation system, checklists, verification tooling, initial commits.

## 7. Acceptance criteria
- [x] `scripts/verify.sh` exits 0
- [x] Every required document exists and has its responsibility filled
- [x] All 220 features present in FEATURE_CHECKLIST with a phase
- [x] Every phase file has objective, scope, features/tasks, dependencies, deliverables, acceptance, testing, security, completion
- [x] No secrets committed; `.env` ignored
- [x] Independence scan clean
- [x] Handover report factual and complete

## 8. Testing requirements
Repository verification script; compose configuration validation when Docker is available.

## 9. Security requirements
No secrets in repository; environment template without values; local services bound to 127.0.0.1.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-00-complete` created after approval.

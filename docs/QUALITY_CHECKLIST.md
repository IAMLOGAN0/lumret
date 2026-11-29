# Quality checklist (definition of done)

## 1. Task done
- [ ] Requirement spec for the task's feature IDs exists in the phase file (rules, edge cases, examples).
- [ ] Tests written with the implementation (first where a rule is specified); they fail without the change.
- [ ] Implementation follows ARCHITECTURE (module boundaries, Domain/Application/Infrastructure/Http separation).
- [ ] Tenant context and scope applied; RLS on any new tenant table; policy on any new route.
- [ ] Input validated into DTOs; no raw SQL with variables; no secrets or personal data in logs.
- [ ] Static analysis (max level), formatting, linters clean; no new baseline entries.
- [ ] Relevant test layers run and green; command and result recorded in EXECUTION_LOG.
- [ ] OpenAPI updated and contract tests green (if an endpoint changed).
- [ ] Migrations reversible (or expand/contract documented).
- [ ] UI: i18n keys for all text, accessibility checked, loading/empty/error states present.
- [ ] Phase checklist and FEATURE_CHECKLIST updated with the verified state.
- [ ] Meaningful commit on a branch created from an explicit base.

## 2. Phase done
- [ ] Every task `[x]` with evidence; no `[!]` left without an owner-accepted resolution.
- [ ] Every acceptance criterion in the phase file verified (evidence linked in EXECUTION_LOG).
- [ ] Full regression, security (cross-tenant, capability bypass) and data-integrity suites green.
- [ ] Performance requirements of the phase met.
- [ ] Documentation updated: phase file, PHASE_CHECKLIST, FEATURE_CHECKLIST, CURRENT_STATUS, DEVELOPER_HANDOVER, DECISIONS_LOG, BLOCKERS.
- [ ] Phase branch merged into `main` with history kept; CI green on `main`.
- [ ] Owner approval received and quoted; tag `phase-<NN>-complete` created afterwards.

## 3. Session end (handover)
- [ ] DEVELOPER_HANDOVER.md updated with all 11 items (factual; unverified work not marked done).
- [ ] CURRENT_STATUS.md updated.
- [ ] EXECUTION_LOG.md entry appended (what, commands, results).
- [ ] `scripts/verify.sh` run and its result recorded.
- [ ] Work committed (no secrets); uncommitted changes, if any, listed in the handover.

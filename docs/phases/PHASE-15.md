# Phase 15 — AI functionality

**Phase status:** `[ ] Not started` · Estimate: L (3–5 weeks)

## 1. Objective
Tenant-safe AI: sentiment, tagging, survey analysis, report builder, explanations, reply drafts, contexts, usage accounting.

## 2. Scope
**In scope:** Provider abstraction, dataset builders on the metrics engine, background analyses with budgets, artifacts, explanation panel, drafts, contexts and files, token usage and price screens, terminal AI reports.

**Out of scope:** —

## 3. Dependencies
Phases 11, 12.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-103 — AI token price / statistics pages
- F-184 — AI draft of message to respondent
- F-193 — Terminal sentiment reports + summarisation download
- F-210 — AI report builder: compose, save, share, versions
- F-211 — AI explanation floating panel on reports (chat with tools)
- F-212 — Company AI contexts + files
- F-213 — Comment sentiment analysis (scheduled, AI provider)
- F-214 — Whole-survey analysis
- F-215 — Sentiment trend/segment/overview/evolution, OES reports, summarisation download
- F-216 — Respondent auto-tagging cron
- F-217 — AI token usage accounting
- F-218 — AI schema-maintenance jobs (reference-specific)

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 15-T1 Requirement spec incl. no-invention rules (BUSINESS_RULES §7)
- [ ] 15-T2 Provider abstraction (models per feature, timeouts, retries, streaming)
- [ ] 15-T3 Dataset builders (SQL aggregation; missing data → "not available"; MAXDIFF as best/worst ranking)
- [ ] 15-T4 Background analyses (sentiment, tagging, survey analysis) with per-tenant budgets
- [ ] 15-T5 Report builder artifacts (compose, render, save, version, share)
- [ ] 15-T6 Explanation panel with bounded tool use; reply drafts using case context and AI contexts
- [ ] 15-T7 Usage ledger, token price/statistics screens

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
AI module.

## 7. Acceptance criteria
- [ ] No-invention tests green
- [ ] No foreign-tenant data in any prompt payload
- [ ] Budgets enforced

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-15-complete` created after approval.

# Phase 11 — Reporting & analytics

**Phase status:** `[ ] Not started` · Estimate: XL (8–14 weeks)

## 1. Objective
Every report and dashboard from one metrics engine over the response store, with correct calendar/collation semantics and fast roll-ups.

## 2. Scope
**In scope:** 11A metrics engine (NPS, CSAT, CES, OES, ISI, MAXDIFF) + roll-ups + filters; 11B dashboards; 11C report library (incl. terminal and widget reports merged); 11D lists, exports, custom/unified reports, goals, PDF, comment translation.

**Out of scope:** AI reports (15), notification rendering (16).

## 3. Dependencies
Phases 10, 06; calendar/collation settings evidence (BLK-001).

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-052 — Response list with ~35 filters, comment word search
- F-053 — Response export
- F-130 — Metrics: NPS, CSAT, CES, OES, ISI scoring
- F-131 — Enterprise dashboard (+ csat/ces/isi variants)
- F-132 — Universal dashboard (configurable blocks)
- F-133 — NPS score / trend
- F-134 — Evolution
- F-135 — Segment / segment distribution
- F-136 — Levels (L1/L2 root cause)
- F-137 — Frequency
- F-138 — Progress
- F-139 — Comparison (incl. client extension E, average)
- F-141 — Monetization
- F-142 — SWOT
- F-143 — Deliverability, data flow
- F-144 — Companies, custom, CS rating
- F-145 — Total ratings, survey analysis, distribution, activity timeline
- F-146 — Tag reports, sentiment reports (insights)
- F-147 — Custom reports (sales, monthly …)
- F-148 — Unified common report
- F-149 — Server-side paged tables and Excel export
- F-150 — Client extension A numbers report
- F-151 — Report filters: period, touchpoint, division, saved filters, survey fields, methodology, review sources
- F-152 — Goals and goal report
- F-153 — PDF generation (protocols, AI summaries)
- F-192 — Terminal reports (NPS, segments, root cause, distribution, trend, progress, response rate, custom + comparison "client extension B", contacts NPS/CSAT/CES)
- F-203 — Website-widget dashboards & reports NPS/CSAT/CES
- F-303 — Comment translation stored on the response
- F-315 — Default dashboard per user; universal-dashboard sorting and redirect links

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 11-T1 Formula catalogue per report (periods, week numbering, rounding, segments)
- [ ] 11-T2 11A metrics engine + methodology strategies + daily roll-ups + filter grammar
- [ ] 11-T3 11B dashboards (all block types), default dashboard per user
- [ ] 11-T4 11C report definitions and generic report UI
- [ ] 11-T5 11D server-side lists, comment search, async exports, custom and unified reports, goals, PDF
- [ ] 11-T6 Metric tests on scenario seeds; performance tests

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Reporting module, report library, formula catalogue.

## 7. Acceptance criteria
- [ ] Metric tests exact (counts) on scenario seeds incl. year boundaries and case/diacritic grouping
- [ ] Dashboards p95 < 1.5 s at 10 M responses

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-11-complete` created after approval.

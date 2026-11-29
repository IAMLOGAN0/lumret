# Testing strategy

## 1. Layers and gates
| Layer | Tooling | Scope | Gate |
|---|---|---|---|
| Repository verification | `scripts/verify.sh` | documentation system, checklists, independence, secrets | every commit (CI) |
| Static | Larastan/PHPStan max, Pint, ESLint, `tsc --noEmit`, arch tests (module boundaries), secret scan, dependency audit | all code | blocking |
| Unit | Pest/PHPUnit, Vitest | domain rules (metrics, frequency, rejection reasons, case rules, scope compiler, state machines) | blocking; ≥ 90% line coverage on `Modules/*/Domain` |
| Integration | Pest with real PostgreSQL + Redis | repositories, RLS, queues, scheduler, providers (fakes) | blocking |
| Contract | OpenAPI response validation | every endpoint (`/api/v1`, `/public/v1`, `/import/v1`, `/api/mobile/v1`) | blocking |
| Security | cross-tenant suite SEC-XT-01…15, capability bypass, injection, XSS, upload, auth abuse | every route (generated list) | blocking from Phase 04 |
| Data integrity | schema snapshot, constraints, migrations up/down/up, orphans, invariants, roll-up consistency | every migration change + nightly | blocking from Phase 02 |
| Scenario (business rules) | scenario seeds + expected outcomes from requirement specs | per feature ID | blocking for the owning phase |
| End-to-end | Playwright per role and channel | critical journeys | blocking at phase completion |
| Performance | k6, `EXPLAIN ANALYZE` budgets, queue throughput harness | where listed per phase; full in Phase 19 | blocking at phase completion |
| Fault injection | worker kill, duplicate job delivery, provider timeouts, DB failover | delivery, imports, cases | blocking (Phases 09, 12, 19) |
| Accessibility | axe-core in Playwright + manual checks | UI phases | WCAG 2.2 AA, no critical issues |

## 2. Cross-tenant suite (from Phase 04)
SEC-XT-01 foreign resource ids → 404, no data · 02 forged tenant header/param ignored · 03 restricted user sees only
own scope · 04 impersonation limits · 05 switch to non-member tenant denied · 06 public token tampering/replay ·
07 report/display token scope · 08 widget origin/site key · 09 import API tenant binding · 10 job without tenant
context fails closed · 11 RLS without `app.tenant_id` returns zero rows · 12 file download ownership/expiry ·
13 capability bypass on every route · 14 role cannot exceed package · 15 AI payloads contain no foreign-tenant data.

## 3. Sending idempotency suite (Phase 09)
IDEM-01 same import twice → no duplicate requests · 02 worker killed after provider accepted → never two successful
attempts · 03 concurrent dispatchers → each invitation claimed once · 04 duplicated reminder job → one reminder ·
05 scheduler restart mid-batch → no loss, no duplicate · 06 deploy during a large campaign → no loss, no duplicate.

## 4. Test data
Synthetic only: factories, scenario seeds, volume generators; reserved domains (`example.com/.test`) and reserved
phone ranges; no fixed credentials. No real customer data in any non-production environment.

## 5. Performance targets (proposals; owner sign-off in BLK-009)
Public survey page TTFB p95 < 300 ms at 1,000 concurrent respondents per tenant (5,000 platform-wide) · autosave
p95 < 150 ms · staff API p95 < 300 ms · dashboards p95 < 1.5 s at 10 M responses/12 months · list pages p95 < 1 s ·
import ≥ 100,000 rows/10 min/tenant · delivery ≥ 50,000 e-mails/hour (provider-limited) · export of 1 M rows < 10 min
streamed.

## 6. Definition of "tests pass"
All blocking layers green on the task/phase branch and on `main` after merge; no skipped, disabled or quarantined
tests in scope; flaky tests fixed, not retried. Results (command, counts, failures) are recorded in EXECUTION_LOG.

## 7. Phase 00
Only repository verification applies (`scripts/verify.sh`) and, when Docker is available, compose configuration
validation. No application tests exist yet.

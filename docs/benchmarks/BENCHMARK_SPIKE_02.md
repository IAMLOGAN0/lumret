# Benchmark spike — Phase 02 (02-T8)

**Date:** 2026-12-02 · **Scale:** 1/10 of the target volume (DEC-017) · **Raw output:** [02-spike-scale-0.1.log](02-spike-scale-0.1.log)
**Reproduce:** `bash scripts/benchmark-spike.sh 0.1 20` (dedicated database `lumret_bench`, dropped afterwards)

## 1. Purpose

Check, before the module tables exist, that the data design of [DATA_MODEL.md](../DATA_MODEL.md) — keys led by
`tenant_id`, monthly partitions, forced row-level security, daily roll-ups — can meet the performance targets of
[TESTING_STRATEGY.md](../TESTING_STRATEGY.md) §5 (proposals, BLK-009): **dashboards p95 < 1.5 s at 10 M responses /
12 months; list pages p95 < 1 s**.

## 2. Setup

| Item | Value |
|---|---|
| Machine | developer laptop: 4 cores, 5 GB RAM, NVMe; PostgreSQL 16.16 in Docker with default settings (`shared_buffers` 128 MB, `work_mem` 4 MB, 2 parallel workers) — far below a production server |
| Schema | provisional tables shaped after DATA_MODEL §6 (`infra/benchmark/schema.sql`): tenants, divisions, touchpoints, respondents, invitations ⧗, responses ⧗, answers ⧗, metric_rollups_daily; 14 monthly partitions + default; RLS forced with the real policy |
| Data | 200 tenants · 2.5 M respondents · 5 M invitations · 5 M responses · 10 M answers · 3.87 M daily roll-up rows; 12 months; tenant sizes skewed (largest tenant **854 k responses** = 17 %) — 4.9 GB, loaded in 463 s |
| Measurement | as `lumret_app` with `app.tenant_id` set (RLS active), warm cache, 20 runs per query, p50/p95/max (`infra/benchmark/bench.sql`) |

## 3. Results (1/10 scale)

| Query | Tenant | p50 ms | p95 ms | max ms | Target |
|---|---|---|---|---|---|
| Q1 responses list, first page (keyset, 50) | weighted random | 9.2 | 16.6 | 34.2 | list < 1 s ✔ |
| Q1 responses list, first page (keyset, 50) | largest | 0.9 | 1.3 | 1.4 | list < 1 s ✔ |
| Q2 responses list, page 6 months back (keyset) | largest | 1.4 | 1.7 | 4.9 | list < 1 s ✔ |
| Q3 NPS by month, 12 months, **raw answers** | largest | 699.5 | **2 801.9** | 3 248.4 | dashboard < 1.5 s ✘ |
| Q4 NPS by month, 12 months, **daily roll-up** | largest | 224.8 | 618.6 | 1 984.4 | dashboard < 1.5 s ✔ |
| Q5 NPS by division, 12 months, daily roll-up | largest | 170.7 | 247.6 | 279.4 | dashboard < 1.5 s ✔ |
| Q6 frequency check (last send, respondent + touchpoint, 90 days) | weighted random | 7.8 | 11.1 | 40.2 | delivery path |
| Q7 claim 100 due invitations (`for update skip locked`) | largest | 2.1 | 10.3 | 156.9 | delivery path |
| Q8 comment substring search, 30 days | largest | 33.4 | 56.0 | 419.7 | list < 1 s ✔ |

## 4. Extrapolation to full volume (50 M / 100 M / 50 M, largest tenant ≈ 8.5 M responses)

| Query | Scaling | Expected at full volume | Verdict |
|---|---|---|---|
| Q1/Q2 lists (keyset on `(tenant_id, started_at desc, id desc)`) | index depth only (log n) | still ~1–20 ms | ✔ comfortably |
| Q3 raw aggregation | linear in the tenant's answers (10×) | p50 ≈ 7 s, p95 ≈ 28 s | ✘ — **dashboards must never aggregate raw answers** |
| Q4/Q5 daily roll-up | bounded by days × touchpoints × divisions (365 × 10 × 50 = 182 500 rows for a tenant), not by responses; already near the bound for the largest tenant | ≈ same as measured (p95 ≈ 0.6 s) | ✔ within 1.5 s, but the margin is thin on this hardware |
| Q6 frequency check | index lookup per partition (all 14 scanned) | ≈ same | ✔ |
| Q7 claim | partial index on due rows | ≈ same | ✔ |
| Q8 substring search | linear in the tenant's 30-day comments (10×) | p95 ≈ 0.5–0.6 s | ⚠ near the limit; longer periods exceed it |

## 5. Findings and decisions for later phases

1. **Roll-ups are mandatory for every dashboard and report** (confirms ARCHITECTURE §1/§6, R8.1). Phase 11 builds the
   metrics engine only on incremental roll-ups; raw-answer aggregation is allowed only for drill-downs bounded by
   a small period or a single division.
2. **Roll-up grain:** the day × touchpoint × division grain dominates Q4 (60 k rows read per worker). Phase 11 adds a
   coarser roll-up (tenant × day × touchpoint, ≈ 3 650 rows/tenant/year) for top-level dashboards and keeps the fine
   grain for division filters; target p95 < 100 ms.
3. **Frequency check (R4.2):** the predicate on `sent_at` cannot prune partitions keyed on `created_at`, so all 14
   partitions are probed. Cheap today; Phase 09 adds `created_at >= now() - <window>` (an invitation is always created
   before it is sent) so only the window's partitions are touched.
4. **Comment search (R8.4, substring match):** Phase 11 adds a `pg_trgm` GIN index on comments (per partition) and
   keeps searches period-bounded.
5. **RLS overhead** is visible as a one-time filter per partition and is negligible (< 1 ms in every plan).
6. **Weighted vs. largest tenant on lists:** small tenants were slower (p50 9 ms vs 1 ms) because their pages were
   not in the 128 MB buffer cache — a cold-cache effect, not a plan problem (same index-only scans).
7. **Loading:** 463 s for 1/10 → ≈ 80 min and ≈ 50 GB at full volume; the staging run needs that budget.

## 6. Acceptance and open items

- Acceptance criterion "Benchmark queries meet TESTING_STRATEGY targets": **met at 1/10 scale** for every query the
  design intends to serve (lists, roll-up dashboards, delivery paths); the extrapolation keeps them within target at
  full volume. Raw-answer dashboards fail by design and are excluded (finding 1).
- **Open:** repeat at full volume on staging with production-like PostgreSQL settings (BLK-003), and re-run against the
  real module tables in Phases 09–11 (their phase acceptance includes performance).

# Current status

_Last updated: 2026-12-01 · by: Claude Code session 4 (CI re-run verified green, Phase 01 acceptance complete — awaiting owner approval)_

| Item | Value |
|---|---|
| Current phase | **01 — Technical foundation** (`[~]` — all tasks and acceptance criteria verified; awaiting owner approval, merge into `main` and tag `phase-01-complete`) |
| Previous phase | 00 — `[x]` APPROVED by owner 2026-11-29, tag `phase-00-complete` → `ff7755b` |
| Current task | Phase 01 boundary: owner approval → merge `phase/01-technical-foundation` into `main` (history kept), CI green on `main`, tag `phase-01-complete`. Phase 02 not started. |
| Application code | empty production-shaped skeleton (backend, frontend, runtime, API contract, images, CI); no business features |
| Branch | `phase/01-technical-foundation` (from `main` @ `b925a16`); pushed to `origin` |
| Latest verified commit | see DEVELOPER_HANDOVER.md §5 |
| Verification | `scripts/verify.sh` — result in DEVELOPER_HANDOVER.md §6 |
| Local infrastructure | defined in `infra/docker/compose.yml` (PostgreSQL 16, Redis 7, SeaweedFS S3, Mailpit + app profile); **stopped** on the developer's Linux machine (`dev.sh down` 2026-12-01; data volumes kept; `dev.sh up` to start) |
| Open blockers | BLK-001…004, 006…009 (later phases), 011 (F-008 design switch decision). BLK-010 **closed** 2026-12-01 |

## Phase 01 task state
| Task | State |
|---|---|
| 01-T1 Backend scaffold + Kernel | [x] |
| 01-T2 Static analysis, Pint, arch tests | [x] |
| 01-T3 Frontend scaffold + F-008 | [x] (F-008 `[~]`, BLK-011) |
| 01-T4 Runtime scaffold | [x] |
| 01-T5 OpenAPI skeleton + contract tests | [x] |
| 01-T6 Docker images + compose app profile | [x] |
| 01-T7 CI pipeline | [x] (GitHub run 46694636521 on `89e6e98`: 8/8 jobs green, 2026-12-01) |
| 01-T8 Observability baseline | [x] |
| 01-T9 Developer tooling + README | [x] (2026-11-30: fresh-clone acceptance run passed after fixing the dev-container user on Linux, `e122e13`) |

## Phase 01 acceptance criteria
| Criterion | State |
|---|---|
| Fresh clone → documented setup → app shell loads and `/health/ready` 200 | [x] 2026-11-30, fresh clone of `121f671` |
| CI green with all gates blocking | [x] 2026-12-01, run 46694636521, 8/8 jobs success |
| Static analysis at max level with zero errors | [x] |
| App shell bundle < 250 kB gzip | [x] 121.3 kB |

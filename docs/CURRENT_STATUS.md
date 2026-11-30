# Current status

_Last updated: 2026-11-30 · by: Claude Code session 3 (new developer: fresh-clone acceptance, CI failure fix, handover)_

| Item | Value |
|---|---|
| Current phase | **01 — Technical foundation** (`[~]`) |
| Previous phase | 00 — `[x]` APPROVED by owner 2026-11-29, tag `phase-00-complete` → `ff7755b` |
| Current task | 01-T7: push `phase/01-technical-foundation` (blocked: new developer has no write access, BLK-010) and confirm the CI re-run is green (see DEVELOPER_HANDOVER §10) |
| Application code | empty production-shaped skeleton (backend, frontend, runtime, API contract, images, CI); no business features |
| Branch | `phase/01-technical-foundation` (from `main` @ `b925a16`); pushed to `origin` |
| Latest verified commit | see DEVELOPER_HANDOVER.md §5 |
| Verification | `scripts/verify.sh` — result in DEVELOPER_HANDOVER.md §6 |
| Local infrastructure | defined in `infra/docker/compose.yml` (PostgreSQL 16, Redis 7, SeaweedFS S3, Mailpit + app profile); **running** on the new developer's Linux machine (started with `dev.sh up`, smoke OK) |
| Open blockers | BLK-001…004, 006…009, 011; **BLK-010 re-opened** (new developer's GitHub account has no push permission; first CI run checked → failed, fixed locally, re-run pending) |

## Phase 01 task state
| Task | State |
|---|---|
| 01-T1 Backend scaffold + Kernel | [x] |
| 01-T2 Static analysis, Pint, arch tests | [x] |
| 01-T3 Frontend scaffold + F-008 | [x] (F-008 `[~]`, BLK-011) |
| 01-T4 Runtime scaffold | [x] |
| 01-T5 OpenAPI skeleton + contract tests | [x] |
| 01-T6 Docker images + compose app profile | [x] |
| 01-T7 CI pipeline | [~] (first GitHub run failed — storage skeleton missing in clean checkouts; fixed in `3da24ea`, all gates green locally; GitHub re-run pending push access) |
| 01-T8 Observability baseline | [x] |
| 01-T9 Developer tooling + README | [x] (2026-11-30: fresh-clone acceptance run passed after fixing the dev-container user on Linux, `e122e13`) |

## Phase 01 acceptance criteria
| Criterion | State |
|---|---|
| Fresh clone → documented setup → app shell loads and `/health/ready` 200 | [x] 2026-11-30, fresh clone of `121f671` |
| CI green with all gates blocking | [ ] run 46273463901 failed (backend tests); fix committed locally, not pushed (BLK-010) |
| Static analysis at max level with zero errors | [x] |
| App shell bundle < 250 kB gzip | [x] 121.3 kB |

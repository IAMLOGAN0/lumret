# Blockers and external inputs

A task that depends on an open blocker is marked `[!]` with the blocker ID. Close a blocker only with evidence.

| ID | Blocker / input | Needed by | Owner | Status | Notes |
|---|---|---|---|---|---|
| BLK-001 | Confirmation of reference business-rule details that only exist as data definitions: full permission list (≈150), all real state values (invitation, case, touchpoint, question types), calendar/week and text-comparison semantics, existing uniqueness rules | Phases 04, 09, 11 requirement specs | Project owner | Open | Provided as schema metadata from the reference system's operator (no customer data). Until provided, specs carry flagged assumptions. |
| BLK-002 | Requirements of three external parts of the reference product: platform administration (tenant creation, packages), terminal runtime (device UI, QR/external links, response payload), mobile protocols app (build/config) | Phases 05, 14, 17 | Project owner | Open | Partial requirements already in requirements/INTEGRATIONS.md §1–§3. |
| BLK-003 | Hosting provider, regions, EU data residency, managed services | Phase 18 (staging earlier) | Project owner | Open | Local development not blocked. |
| BLK-004 | Evidence whether existing customer integrations need the reference JSON import format | Phase 08 (DEC-006) | Project owner | Open | Default without evidence: only `/import/v1`. |
| BLK-005 | Docker Desktop available on the development machine | Phase 01 local work; optional Phase 00 compose validation | Developer | **Closed 2026-11-29** | At Phase 00 close the Docker engine was not running. 2026-11-29: engine was again not running at session start (despite report); Docker Desktop started by the session → server 29.4.1, Compose v5.1.3. Evidence: `docker compose up -d` → postgres/redis/mail healthy, object storage up; `psql select version()` → PostgreSQL 16.13; `redis-cli ping` → PONG; S3 signed put/get/delete 200/200/204, anonymous 403; Mailpit API 200 (EXECUTION_LOG). |
| BLK-006 | E-mail delivery provider (with webhooks) and SMS gateway accounts | Phase 09 | Project owner | Open | Fakes used in tests until then. |
| BLK-007 | Pilot customer(s) | P12, Phase 20 | Project owner | Open | — |
| BLK-008 | Highcharts licence status (else Apache ECharts) | Phase 11 | Project owner | Open | — |
| BLK-009 | Retention periods (import rows, API logs, delivery events, audit events) and RPO/RTO targets | Phase 18 | Project owner | Open | Proposals in TESTING_STRATEGY §5 and ARCHITECTURE §9. |
| BLK-010 | Remote Git repository (hosting, access) and push authorization | Phase 01 CI (task 01-T7, acceptance "CI green") | Project owner | Open | Repository is local only; nothing has been pushed. 2026-11-29: the owner message contained the unfilled remote-URL placeholder → stay local. `.github/workflows/ci.yml` is ready; its jobs pass locally but it has never run on GitHub. |
| BLK-011 | Owner decision on the legacy/new **design switch** mentioned in F-008: LUMRET has a single design, so a switch has nothing to switch between. Options: (a) not built, recorded as an approved removal in DECISIONS_LOG (DEC-002 requires owner approval), or (b) build a "classic/compact" layout variant. | F-008 completion (Phase 01 ends with theme + rail only) | Project owner | Open | Theme and menu rail are implemented; F-008 stays `[~]` until decided. |

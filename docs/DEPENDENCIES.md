# Dependencies

## 1. Phase dependencies
See the dependency graph in [MASTER_ROADMAP.md](MASTER_ROADMAP.md). A phase may start only when every phase it
depends on is `[x]` in PHASE_CHECKLIST and the owner approved the transition.

| Phase | Hard dependencies | External inputs (see BLOCKERS.md) |
|---|---|---|
| 01 | 00 | — |
| 02 | 01 | hosting decision for staging backups (BLK-003, not blocking local work) |
| 03 | 02 | — |
| 04 | 03 | BLK-001 (capability list confirmation) |
| 05 | 04 | BLK-002 (platform administration requirements) |
| 06 | 05 | — |
| 07 | 06 | — |
| 08 | 07 | BLK-004 (import compatibility evidence) |
| 09 | 08 | BLK-006 (e-mail/SMS provider choice), BLK-001 (delivery states) |
| 10 | 07, 09 | — |
| 11 | 10, 06 | BLK-001 (calendar/collation semantics) |
| 12 | 11A, 09 | — |
| P12 | 01–12 | BLK-007 (pilot customer) |
| 13 | 06, 11A | provider app registrations (Google, Meta, LinkedIn) |
| 14 | 10, 11A | BLK-002 (terminal runtime requirements) |
| 15 | 11, 12 | AI provider accounts |
| 16 | 11 | — |
| 17 | 05 (11) | BLK-002 (mobile app requirements) |
| 18 | 02–17 | BLK-003 (hosting) |
| 19 | 18 | external penetration tester |
| 20 | 19 | BLK-007 (pilot customers) |

## 2. Technical dependencies (versions pinned in Phase 01)
| Component | Version policy | Purpose |
|---|---|---|
| PHP | 8.4+ | backend runtime |
| Laravel | latest supported major at Phase 01 start | backend framework (Horizon, Sanctum, scheduler) |
| Node.js | current LTS | frontend/runtime build |
| React, TypeScript, Vite | current stable | SPA |
| PostgreSQL | 16+ (extensions: citext, ltree, pg_trgm, unaccent, pgcrypto) | primary database |
| Redis | 7+ | queues, cache, locks, rate limits |
| S3-compatible storage | any (local: SeaweedFS 4.55, DEC-011) | files |
| Docker / Docker Compose | current | local and deployment containers |
| Nginx | current stable | reverse proxy / static files |

## 3. External service dependencies (accounts owned by the project owner; none exist yet)
E-mail delivery provider with webhooks · SMS gateway · AI providers (Anthropic, optionally OpenAI) · review platforms
(Google Business Profile, Meta Graph, LinkedIn, Heureka, Firmy.cz, Booking) · file-storage sync (Dropbox) · error
tracking/monitoring · hosting (BLK-003).

## 4. Local development dependencies
Git; Docker Desktop (or Docker Engine) with Compose v2; bash (Git Bash on Windows); PHP 8.4 and Node LTS are provided
inside containers from Phase 01 (host installs optional).

# LUMRET

LUMRET is a multi-tenant SaaS platform for collecting customer feedback (NPS, CSAT, CES and related methodologies)
through e-mail, SMS, QR codes, links, satisfaction terminals and website widgets; reporting on the results; and managing
follow-up cases (retention, opportunities, internal requests) with AI-assisted analysis.

**Current state:** Phase 01 (technical foundation): an empty, production-shaped skeleton with no business features yet.
See [docs/CURRENT_STATUS.md](docs/CURRENT_STATUS.md) for the authoritative status.

## For a new developer
1. Read [CLAUDE.md](CLAUDE.md). It contains the mandatory start-of-session and handover protocols.
2. Follow the reading order there, then use the quick start below.

## Quick start
Requirements: **Docker** with Compose v2 (Docker Desktop on Windows/macOS), **bash** (Git Bash on Windows), **curl**,
and **Node.js 22** for frontend work and the full check. PHP is not needed on your machine; it runs in a container.

```bash
git clone <repository> lumret && cd lumret
bash scripts/dev.sh setup
```
`setup` creates `.env` from `.env.example` and generates its secrets (passwords, `APP_KEY`). It never overwrites a
value you already set. It then builds the images, installs dependencies, starts the infrastructure and the application,
runs the migrations, and finishes with a smoke test. When it succeeds:

| What | Where |
|---|---|
| Staff app shell | http://127.0.0.1:58080 |
| Readiness probe | http://127.0.0.1:58080/health/ready (200 when PostgreSQL and Redis answer) |
| Public page layout preview (local only) | http://127.0.0.1:58080/r/_shell |
| Mail catcher | http://127.0.0.1:58025 |
| Frontend dev server (hot reload, proxies `/api` and `/health` to :58080) | `cd frontend && npm run dev` → http://127.0.0.1:55173 |

## Everyday commands
```bash
bash scripts/dev.sh up       # start everything (rebuilds changed images), migrate, seed reference data + demo tenants, smoke test
bash scripts/dev.sh down     # stop all containers (data volumes are kept)
bash scripts/dev.sh smoke    # /health/ready 200 + app shell and bundle load
bash scripts/dev.sh test     # backend, frontend and runtime tests
bash scripts/dev.sh check    # every local CI gate: lint, static analysis, tests, builds, size budgets, audits
bash scripts/dev.sh verify   # repository verification (docs, checklists, secrets, independence, structure)
bash scripts/php.sh <cmd>    # any PHP/Composer/artisan command in the PHP 8.4 container, e.g. php artisan about
bash scripts/php.sh php artisan migrate --database=pgsql_owner   # migrations run as the schema owner (the app role has no DDL)
bash scripts/php.sh env DB_DATABASE=lumret_test php artisan lumret:db:schema-snapshot   # after a migration: refresh the schema snapshot, review, commit
```

## Repository layout
```
CLAUDE.md                 binding rules for every session/developer
README.md                 this file
backend/                  Laravel API (PHP 8.4): app/Kernel (tenancy, errors, logging, health, observability), app/Modules
frontend/                 React + TypeScript staff SPA (app shell, design system, i18n, generated API client)
runtime/                  public runtime bundle (progressive enhancement for server-rendered public pages)
api/openapi/              OpenAPI 3.1 contract — source of truth for the API (lint: cd api && npm run lint)
docs/                     project documentation system (see table below)
  phases/                 one specification + task checklist per phase
  requirements/           business requirements and rules, in LUMRET terms
infra/docker/             compose.yml (infrastructure + "app" profile), php/ and nginx/ images
scripts/dev.sh            developer commands (above)
scripts/php.sh            run commands in the PHP 8.4 development container
scripts/verify.sh         repository verification
scripts/handover-snapshot.sh  facts for the handover report (branch, commit, status, verify result)
.github/workflows/ci.yml  CI: all gates blocking (see docs/TESTING_STRATEGY.md)
```

## Documentation map
| File | Responsibility |
|---|---|
| [docs/PROJECT_OVERVIEW.md](docs/PROJECT_OVERVIEW.md) | Product, users, modules, scope |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Approved architecture and target structure |
| [docs/DEVELOPMENT_RULES.md](docs/DEVELOPMENT_RULES.md) | Engineering rules and workflow |
| [docs/MASTER_ROADMAP.md](docs/MASTER_ROADMAP.md) | Phases, order, estimates |
| [docs/PHASE_CHECKLIST.md](docs/PHASE_CHECKLIST.md) | Status of every phase and link to its checklist |
| [docs/FEATURE_CHECKLIST.md](docs/FEATURE_CHECKLIST.md) | Every feature to build, its phase and status |
| [docs/DEPENDENCIES.md](docs/DEPENDENCIES.md) | Phase, technical and external dependencies |
| [docs/CURRENT_STATUS.md](docs/CURRENT_STATUS.md) | Where the project is right now |
| [docs/DEVELOPER_HANDOVER.md](docs/DEVELOPER_HANDOVER.md) | Latest handover report + onboarding protocol |
| [docs/EXECUTION_LOG.md](docs/EXECUTION_LOG.md) | Append-only work history with test evidence |
| [docs/DECISIONS_LOG.md](docs/DECISIONS_LOG.md) | Architecture and product decisions |
| [docs/BLOCKERS.md](docs/BLOCKERS.md) | Open blockers and external inputs |
| [docs/TESTING_STRATEGY.md](docs/TESTING_STRATEGY.md) | Test layers, gates, targets |
| [docs/QUALITY_CHECKLIST.md](docs/QUALITY_CHECKLIST.md) | Definition of done for tasks and phases |

## Licence and ownership
Proprietary. All rights reserved by the project owner.

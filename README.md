# LUMRET

LUMRET is a multi-tenant SaaS platform for collecting customer feedback (NPS, CSAT, CES and related methodologies)
through e-mail, SMS, QR codes, links, satisfaction terminals and website widgets; reporting on the results; and managing
follow-up cases (retention, opportunities, internal requests) with AI-assisted analysis.

**Current state:** Phase 00 (project foundation and documentation) — no application code yet.
See [docs/CURRENT_STATUS.md](docs/CURRENT_STATUS.md) for the authoritative status.

## For a new developer
1. Read [CLAUDE.md](CLAUDE.md) — it contains the mandatory start-of-session and handover protocols.
2. Follow the reading order there; then run the verification below.

## Verify the repository
```bash
bash scripts/verify.sh          # documentation system, checklists, forbidden content, secrets, git state
```
Optional (local infrastructure config check; Docker required):
```bash
cp .env.example .env            # then set the empty passwords locally
docker compose --env-file .env -f infra/docker/compose.yml config --quiet && echo "compose config OK"
```

## Repository layout
```
CLAUDE.md                 binding rules for every session/developer
README.md                 this file
docs/                     project documentation system (see table below)
  phases/                 one specification + task checklist per phase
  requirements/           business requirements and rules, in LUMRET terms
infra/docker/compose.yml  local infrastructure: PostgreSQL 16, Redis 7, S3-compatible storage, mail catcher
scripts/verify.sh         repository verification
scripts/handover-snapshot.sh  facts for the handover report (branch, commit, status, verify result)
.github/workflows/        CI (documentation verification for now)
```
Application code (`backend/`, `frontend/`, `runtime/`) is created in Phase 01 — see [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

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

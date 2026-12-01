# Architecture (approved — decision DEC-001)

## 1. Stack
| Layer | Choice |
|---|---|
| Backend | Laravel (latest supported major at Phase 01), PHP 8.4+, `declare(strict_types=1)`, Larastan/PHPStan max level, Pint |
| Frontend | React + TypeScript (strict), Vite, TanStack Router/Query/Table, React Hook Form + Zod (generated from OpenAPI), ICU i18n |
| Public runtime | Server-rendered HTML + small TypeScript bundle (survey pages, widget loader, terminal UI) |
| Database | PostgreSQL 16+ with row-level security, declarative partitioning |
| Queues / cache / locks | Redis (Laravel Horizon) |
| Files | S3-compatible object storage |
| Runtime | Docker containers (api, worker, scheduler, runtime), Nginx |
| API | REST, OpenAPI 3.1 spec-first, `/api/v1` |
| Observability | OpenTelemetry traces/metrics, structured JSON logs (tenant_id, request_id, no personal data), error tracking |

No microservices. A module is extracted only when a measured need meets the criteria in §8 and the owner approves.

## 2. System view
```
Browser (staff) ── CDN ── React SPA ─────────────┐
Respondent ────────────── public runtime ────────┤
Website / terminal ────── widget / terminal API ─┤
Integrator ────────────── import API ────────────┤
Mobile app ────────────── mobile API ────────────┤
                                                 ▼
                    LUMRET API (Laravel modular monolith)
                    /api/v1 · /public/v1 · /import/v1 · /api/mobile/v1 · /webhooks
                        │                │                 │
                 PostgreSQL 16+     Redis (queues,     Object storage
                 (RLS, partitions,  cache, locks,      (uploads, exports,
                 roll-ups, PITR)    rate limits)       PDFs, attachments)
                        │
   Workers (Horizon queues): delivery · imports · runtime-post · cases · notifications · reviews · ai · exports · rollups
   Scheduler (single leader, withoutOverlapping)
   External providers: e-mail (with webhooks), SMS gateway, AI providers, review platforms, file storage sync
```

## 3. Target repository structure (created from Phase 01)
```
backend/                      Laravel application
  app/Kernel/                 TenantContext, Scope, ScopedQuery, Ids/Tokens, Errors (RFC 9457), Audit, Outbox
  app/Modules/<Module>/       Domain/ (entities, value objects, rules) · Application/ (services, DTOs)
                              Infrastructure/ (repositories, providers) · Http/ (controllers, requests, resources)
  database/migrations|seeders|factories
  tests/Unit|Integration|Contract|Security|Database
frontend/                     React SPA (src/app, src/modules/<module>, src/design-system, src/api (generated))
runtime/                      public runtime bundle (survey, widget loader, terminal)
api/openapi/lumret-v1.yaml    API contract (source of truth)
infra/docker/                 compose files and Dockerfiles
infra/deploy/                 deployment definitions (Phase 18+)
docs/                         documentation system
scripts/                      verification and developer tooling
```

## 4. Modules and boundaries
Identity · Tenancy · Administration · Visibility · Surveys · Respondents · Imports · Delivery · Runtime · Responses ·
Reporting · Cases · Reviews · Terminals · Widgets · AI · Notifications · Protocols · Content · ClientExtensions.

Rules: each module owns its tables; other modules use its application services and DTOs only; cross-module
reactions go through domain events published via a transactional outbox; architecture tests enforce allowed
dependencies. Business logic never lives in controllers, jobs or views.

## 5. Multi-tenancy and authorization
- Every tenant-owned table: `tenant_id bigint not null`, composite primary/foreign keys `(tenant_id, id)`, indexes led by `tenant_id`.
- `TenantContext` resolved from the authenticated membership (staff), API client (integrations), device/site key (terminals/widgets) or signed token (public links) — never from request parameters.
- Every database transaction runs `SET LOCAL app.tenant_id`; row-level security policies on all tenant tables; the application role has no BYPASSRLS; a separate audited platform role for legitimate cross-tenant jobs.
- Two checks on every request: **capability** (role ∩ package) and **data scope** (tenant + division subtree + visibility policies), compiled into one `Scope` used by every list, report, export and AI dataset.
- Deny by default: a test fails the build if any route lacks a policy or an explicit `public` marker.
- Impersonation: platform administrators only (or owners within their tenant if granted), reason required, time-boxed, banner, every action audited with actor and subject.

## 6. Data design principles
Internal ids `bigint identity`; public ids random tokens; JSONB only for open shapes (versioned survey definitions,
AI artifact specs, provider payloads, audit diffs); foreign keys everywhere; monthly partitions for invitations,
delivery attempts, responses, answers, import rows, audit events and AI usage; incremental daily metric roll-ups for
reports; `citext`/normalised keys for case-insensitive comparisons; personal data envelope-encrypted with blind
indexes for lookup; expand/contract reversible migrations; no runtime DDL. Logical model, roles, RLS template and ERD: [DATA_MODEL.md](DATA_MODEL.md).

## 7. Background work
Separate Horizon queues and worker pools (delivery has priority). Delivery claims invitations with
`FOR UPDATE SKIP LOCKED`; a unique `(invitation_id, kind, attempt_no)` prevents double sends; provider idempotency keys;
retries only for transient errors. Every job is tenant-aware (context restored by job middleware) and idempotent.
Scheduled tasks replace any notion of HTTP-triggered cron.

## 8. When to extract a service
Only when measured and approved: independent scaling the worker split cannot provide (public runtime, delivery),
a separate compliance boundary (personal-data vault), a separate team, or failure isolation that queues and
timeouts cannot provide.

## 9. Environments
Local (Docker Compose, `infra/docker/compose.yml`) · CI (ephemeral PostgreSQL + Redis) · Staging (synthetic volume
data) · Production (managed PostgreSQL/Redis where available, PITR, encrypted backups). Hosting provider and region
are open decisions (see BLOCKERS.md).

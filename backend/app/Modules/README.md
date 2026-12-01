# Modules

Each business module lives in `app/Modules/<Module>/` with four layers (see docs/ARCHITECTURE.md §3–§4):

| Layer | Contains | May depend on |
|---|---|---|
| `Domain/` | entities, value objects, rules, domain events | `App\Kernel` (ids, errors), PHP |
| `Application/` | services (use cases), readonly DTOs, ports | own `Domain/`, other modules' `Application/` |
| `Infrastructure/` | repositories, providers, jobs | own `Domain/` + `Application/`, framework |
| `Http/` | controllers, form requests, resources | own `Application/`, framework |

Rules (enforced by architecture tests from 01-T2): other modules are used only through their `Application/` layer;
cross-module reactions go through domain events and the outbox; business logic never lives in controllers, jobs or views.

No modules exist in Phase 01 — the first ones arrive in Phase 03 (Identity).

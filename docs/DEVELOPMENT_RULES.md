# Development rules

## 1. Workflow
1. Work on the current approved phase only (docs/CURRENT_STATUS.md). Never start the next phase without the owner's explicit approval.
2. Before coding a feature, write or refresh its **requirement spec** in the phase file (rules, edge cases, acceptance examples) from `docs/requirements/` and FEATURE_CHECKLIST.
3. Break the phase into tasks of at most about one day of review effort. Each task lists: tests, files, feature IDs.
4. Per task: branch from an explicit base → tests (first where a rule is specified) → implementation → local checks → commit → review → merge into the phase branch.
5. Update the phase checklist, FEATURE_CHECKLIST, CURRENT_STATUS and EXECUTION_LOG as you go — not at the end.
6. End of session: handover protocol (CLAUDE.md §2).

## 2. Task status rules
`[ ] Not started` · `[~] In progress` · `[x] Completed` · `[!] Blocked`.
A task is `[x]` only if (a) the implementation exists in the repository, (b) its tests exist and passed in a recorded run,
(c) documentation affected by it is updated. "Implemented but untested" is `[~]`. A blocked task names its blocker ID.

## 3. Code rules (backend)
- `declare(strict_types=1)` everywhere; typed properties, parameters and returns; readonly DTOs at module boundaries.
- Static analysis at the maximum level; no baseline file for new code; Pint formatting.
- Query builder/repositories with bindings only; no string-built SQL with variables; no `DB::raw` with input.
- No request arrays passed to the database; validated Form Requests → DTOs.
- Controllers: orchestration only; business rules in `Domain/` and `Application/`.
- Every query on tenant data goes through `TenantContext`/`ScopedQuery`.
- Errors: RFC 9457 problem details; no silently swallowed exceptions; log with context, never with personal data or secrets.
- Jobs: idempotent, tenant-aware, explicit tries/backoff/timeout.
- Migrations: reversible where practical, expand/contract for breaking changes, never edited after merge.

## 4. Code rules (frontend)
- TypeScript strict; no `any` without a justified comment; API types generated from OpenAPI only.
- Server state via TanStack Query; forms via React Hook Form + Zod; no hand-written fetch calls.
- Components from the design system; accessibility (labels, focus, keyboard, contrast) is part of done.
- All user-visible text through i18n keys (cs, sk, de, hu, pl, en).

## 5. Security rules
Deny by default; capability + scope checks on every endpoint; signed, expiring tokens for public links; file uploads
to object storage with MIME sniffing, size limits and random keys; HTML from tenants sanitised by allow-list; CSP;
rate limits on login, reset, public runtime, widget, import API, exports and AI; audit events for authentication,
impersonation, permission changes, exports, deletions, settings and case actions.

## 6. Data rules
Synthetic data only outside production; no fixed demo credentials (seeders generate and print them once); seeders
refuse to run in production except the reference-data seeder (`App\Kernel\Seeding\DevelopmentSeeder` enforces it;
reference data is versioned in `ReferenceDataSeeder::VERSION` and recorded in `seed_runs`; tenant-owned factories take
the tenant as a constructor argument); destructive database commands only on LUMRET's own
local/CI databases.

## 7. Git rules
See CLAUDE.md §5. In addition: one concern per commit; commit messages explain *why*; never rewrite published history;
never discard another developer's uncommitted work; record the latest verified commit in the handover.

## 8. Independence rules
No runtime dependency on, connection to, or reference to any other application's databases, URLs, logs, storage,
infrastructure, names or credentials. Requirements are written in LUMRET terms.

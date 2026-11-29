# Decisions log

Append-only. Format: ID · date · decision · status · rationale · consequences. Owner decisions are binding.
Superseding a decision requires a new entry that references the old one.

| ID | Date | Decision | Status |
|---|---|---|---|
| DEC-001 | 2026-11-29 | Stack: Laravel + PHP 8.4 backend, React + TypeScript frontend, PostgreSQL 16+, Redis, S3-compatible storage, Docker + Nginx, API-first modular monolith; strict typing, maximum practical static analysis, clean architecture; no microservices unless extraction criteria are met and approved. | Approved by owner |
| DEC-002 | 2026-11-29 | Feature preservation: all 220 catalogued features are in scope and preserved by default, including features that were obsolete or duplicate in the reference system. Removal only with explicit owner approval recorded here. | Approved by owner |
| DEC-003 | 2026-11-29 | Fresh application: completely new PostgreSQL database; no historical data import, no user import, no synchronization with any other system, no cutover. | Approved by owner |
| DEC-004 | 2026-11-29 | Onboarding: administrator-controlled tenant creation (platform admin creates tenant and invites the owner) is the initial onboarding option. | Approved by owner |
| DEC-005 | 2026-11-29 | Self-service tenant sign-up is not required for launch (no working equivalent existed in the reference); possible future option behind a feature flag. | Approved by owner (confirmed 2026-11-29) |
| DEC-006 | 2026-11-29 | Import API: LUMRET's own `/import/v1` contract; an additional compatibility layer accepting the reference system's JSON import format is built in Phase 08 **only if** evidence shows existing integrations that need it (BLK-004) or the owner names one. Contract summary in requirements/INTEGRATIONS.md §5. | Approved by owner (conditional) |
| DEC-007 | 2026-11-29 | Implementation control: phase-by-phase; detailed checklist, dependencies, independent implementation, automated + security + regression tests, all acceptance criteria, status/log updates, Git checkpoint per phase, explicit owner approval before the next phase. | Approved by owner |
| DEC-008 | 2026-11-29 | Independence: LUMRET is a separate repository with its own environment, configuration and database; no runtime dependency on, connection to, or naming/URL/credential reference of any other application. Requirements are written in LUMRET terms. | Approved by owner |
| DEC-009 | 2026-11-29 | Developer handover protocol: DEVELOPER_HANDOVER.md is updated at the end of every session with 11 mandatory items; onboarding protocol in CLAUDE.md §1 is mandatory for every new developer/session. | Approved by owner |
| DEC-010 | 2026-11-29 | Local infrastructure uses non-default host ports bound to 127.0.0.1 (PostgreSQL 55432, Redis 56379, S3 59000/59001, mail 51025/58025) and LUMRET-specific volume/network names to avoid clashing with other projects on the same machine. | Taken in Phase 00 (developer decision) |
| DEC-011 | 2026-11-29 | Local S3-compatible storage is SeaweedFS (`chrislusf/seaweedfs:4.55`, Apache-2.0, `mini` mode) instead of MinIO: the `minio/minio` (Docker Hub) and `quay.io/minio/minio` images can no longer be pulled anonymously (pull access denied / 401). Only the S3 API is published (127.0.0.1:59000); the former console port 59001 (DEC-010) is dropped. Images are pinned (no `latest`). Application code uses only the generic S3 API, so production may use any S3-compatible service (BLK-003). | Taken in Phase 01 (developer decision) |

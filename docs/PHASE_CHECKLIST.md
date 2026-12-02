# Phase checklist

Authoritative phase status. Only one phase may be `[~]`. A phase becomes `[x]` only after all its acceptance
criteria are verified, its Git checkpoint exists and the owner has approved it (quote in EXECUTION_LOG).

Status: `[ ] Not started` · `[~] In progress` · `[x] Completed` · `[!] Blocked`

| Status | Phase | Name | Tasks | Features | Approval / checkpoint |
|---|---|---|---|---|---|
| [x] | [00](phases/PHASE-00.md) | Project foundation & documentation system | 8 | 0 | APPROVED by owner 2026-11-29 · tag `phase-00-complete` → `ff7755b` |
| [x] | [01](phases/PHASE-01.md) | Technical foundation | 9 | 1 | APPROVED by owner 2026-12-01 (DEC-013) · merged into `main` `1cad36f` · tag `phase-01-complete` → `1cad36f` |
| [x] | [02](phases/PHASE-02.md) | Database foundation & seed framework | 9 | 0 | APPROVED by owner 2026-12-02 · merged into `main` `0272505` · tag `phase-02-complete` → `0272505` · staging follow-ups BLK-012 |
| [~] | [03](phases/PHASE-03.md) | Identity: registration & authentication | 8 | 7 | started 2026-12-02 on `phase/03-identity` |
| [ ] | [04](phases/PHASE-04.md) | Multi-tenancy & authorization core | 8 | 4 | — |
| [ ] | [05](phases/PHASE-05.md) | Platform & tenant administration | 10 | 20 | — |
| [ ] | [06](phases/PHASE-06.md) | Divisions & data visibility | 6 | 3 | — |
| [ ] | [07](phases/PHASE-07.md) | Survey configuration | 6 | 23 | — |
| [ ] | [08](phases/PHASE-08.md) | Respondents & imports | 9 | 18 | — |
| [ ] | [09](phases/PHASE-09.md) | Invitation engine & delivery | 10 | 16 | — |
| [ ] | [10](phases/PHASE-10.md) | Survey runtime & response collection | 9 | 14 | — |
| [ ] | [11](phases/PHASE-11.md) | Reporting & analytics | 6 | 29 | — |
| [ ] | [12](phases/PHASE-12.md) | Cases | 8 | 21 | — |
| [ ] | [P12](phases/PHASE-P12.md) | Early pilot gate (optional) | 8 gates | — | — |
| [ ] | [13](phases/PHASE-13.md) | External reviews & social | 5 | 6 | — |
| [ ] | [14](phases/PHASE-14.md) | Terminals & website widgets | 6 | 12 | — |
| [ ] | [15](phases/PHASE-15.md) | AI functionality | 7 | 12 | — |
| [ ] | [16](phases/PHASE-16.md) | Notification reports, displays & scheduled reports | 6 | 7 | — |
| [ ] | [17](phases/PHASE-17.md) | Protocols, content & client extensions | 5 | 27 | — |
| [ ] | [18](phases/PHASE-18.md) | Database & production readiness | 8 | 0 | — |
| [ ] | [19](phases/PHASE-19.md) | End-to-end, performance & security testing | 7 | 0 | — |
| [ ] | [20](phases/PHASE-20.md) | Pilot, UAT, production readiness & controlled launch | 6 | 0 | — |

Totals: 164 tasks/gates · 220 features (all mapped to exactly one phase).

## Phase boundary procedure
1. All tasks `[x]` with evidence; acceptance criteria verified; QUALITY_CHECKLIST §2 satisfied.
2. Docs updated (this file, phase file, FEATURE_CHECKLIST, CURRENT_STATUS, DEVELOPER_HANDOVER, EXECUTION_LOG).
3. Phase branch merged into `main` with history kept; CI green on `main`.
4. Ask the owner: *"Phase [X] is complete. All required acceptance criteria have passed. Do you approve proceeding to Phase [X+1]?"*
5. After **YES**/**APPROVED**: create annotated tag `phase-<NN>-complete`; record the quote, merge commit and tag in EXECUTION_LOG; set the next phase `[~]`.

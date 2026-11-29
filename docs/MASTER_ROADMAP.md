# Master roadmap

21 phases plus an optional pilot gate. One phase is active at a time; each ends with a Git checkpoint and the
owner's explicit approval. Estimates assume one full-time developer using Claude Code (review and verification are
the bottleneck); ranges are ±30% until each phase's requirement spec exists, and exclude waiting for external inputs.

| Phase | Name | Depends on | Size | Focused weeks |
|---|---|---|---|---|
| [00](phases/PHASE-00.md) | Project foundation & documentation system | — | S | ≤ 1 |
| [01](phases/PHASE-01.md) | Technical foundation (skeletons, CI, observability) | 00 | M | 1–2 |
| [02](phases/PHASE-02.md) | Database foundation & seed framework | 01 | L | 2–3 |
| [03](phases/PHASE-03.md) | Identity: registration & authentication | 02 | M | 1–2 |
| [04](phases/PHASE-04.md) | Multi-tenancy & authorization core | 03 | L | 2–4 |
| [05](phases/PHASE-05.md) | Platform & tenant administration | 04 | L | 2–4 |
| [06](phases/PHASE-06.md) | Divisions & data visibility | 05 | M | 1–2 |
| [07](phases/PHASE-07.md) | Survey configuration (07A–07D) | 06 | XL | 4–7 |
| [08](phases/PHASE-08.md) | Respondents & imports | 07 | L | 2–4 |
| [09](phases/PHASE-09.md) | Invitation engine & delivery | 08 | XL | 4–6 |
| [10](phases/PHASE-10.md) | Survey runtime & response collection | 07, 09 | L | 3–5 |
| [11](phases/PHASE-11.md) | Reporting & analytics (11A–11D) | 10, 06 | XL | 8–14 |
| [12](phases/PHASE-12.md) | Cases: retention, opportunity, internal requests | 11A, 09 | XL | 4–7 |
| [P12](phases/PHASE-P12.md) | Early pilot gate (optional) | 01–12 | M | 1–2 + pilot |
| [13](phases/PHASE-13.md) | External reviews & social | 06, 11A | L | 2–4 |
| [14](phases/PHASE-14.md) | Terminals & website widgets | 10, 11A | L | 3–5 |
| [15](phases/PHASE-15.md) | AI functionality | 11, 12 | L | 3–5 |
| [16](phases/PHASE-16.md) | Notification reports, displays & scheduled reports | 11 | M | 1–3 |
| [17](phases/PHASE-17.md) | Protocols, content & client extensions | 05 (11) | L | 2–5 |
| [18](phases/PHASE-18.md) | Database & production readiness | 02–17 | M | 1–2 |
| [19](phases/PHASE-19.md) | End-to-end, performance & security testing | 18 | L | 2–4 |
| [20](phases/PHASE-20.md) | Pilot, UAT, production readiness & controlled launch | 19 | L | 2–4 + hypercare |
| | **Total** | | | **≈ 51–94** (pilot reachable after ≈ 35–62) |

```mermaid
graph LR
  P00-->P01-->P02-->P03-->P04-->P05-->P06-->P07-->P08-->P09-->P10
  P07-->P10
  P10-->P11
  P06-->P11
  P11-->P12
  P09-->P12
  P12-->PG[P12 pilot gate]
  P11-->P13
  P06-->P13
  P10-->P14
  P11-->P14
  P11-->P15
  P12-->P15
  P11-->P16
  P05-->P17
  P13 & P14 & P15 & P16 & P17-->P18-->P19-->P20
```

Delivery strategy: build → feature verification inside every phase → optional pilot after Phase 12 (only if every
gate passes) → remaining modules → production readiness → end-to-end testing → pilot, UAT and controlled launch.
Customers start fresh; there is no data import from any other system.

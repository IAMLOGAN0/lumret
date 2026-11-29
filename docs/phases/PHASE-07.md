# Phase 07 — Survey configuration

**Phase status:** `[ ] Not started` · Estimate: XL (4–7 weeks)

## 1. Objective
Touchpoints with versioned survey definitions, all question types, custom fields, languages, message templates, channel settings, rating settings and reference data.

## 2. Scope
**In scope:** Sub-phases 07A touchpoints & questions (builder, preview, copy, display conditions, follow-up touchpoints, ambassador image, custom variables); 07B fields & languages; 07C channels & templates (e-mail, SMS, QR, terminals, automation); 07D misc settings.

**Out of scope:** Sending (09), runtime (10).

## 3. Dependencies
Phase 06.

## 4. Features
From [FEATURE_CHECKLIST.md](../FEATURE_CHECKLIST.md) (status is tracked there):

- F-070 — Touchpoint list / status / deleted touchpoints
- F-071 — Touchpoint overview, NPS question, levels (L1/L2), custom survey, additional feedback, general texts, thank-you, design, preview
- F-072 — Survey builder + templates
- F-073 — Question types: multiple-answer, single-answer, NPS, star rating (comparison), free comment, CSAT, CES, MAXDIFF
- F-074 — Channel: e-mail invitation/reminder templates, preview, signatures
- F-075 — Channel: SMS templates
- F-076 — Channel: QR codes (generation)
- F-077 — Channel: terminals assignment
- F-078 — Automation (send rules, delays, frequency)
- F-079 — Survey fields / customer fields / general fields
- F-081 — Languages
- F-082 — Survey rating settings + AI preview
- F-083 — Activity types, retention/opportunity types
- F-084 — Reference tables
- F-085 — Text analysis setup
- F-086 — Touchpoint groups, methodology colours
- F-087 — Survey auto-close
- F-088 — Survey page templates (selectable rendering variants per tenant)
- F-300 — Follow-up ("following") touchpoints — a survey chained after a response
- F-301 — Ambassador (employee) image on survey and terminal templates
- F-302 — Custom survey variables (placeholders in texts)
- F-311 — Display conditions for level/custom questions; question deactivation
- F-312 — Touchpoint copy / duplication

## 5. Tasks
Status: `[ ]` not started · `[~]` in progress · `[x]` completed (verified) · `[!]` blocked (see BLOCKERS.md)

- [ ] 07-T1 Requirement spec per sub-phase
- [ ] 07-T2 07A touchpoints, survey versions (immutable on publish), questions (all types incl. MAXDIFF), translations, options; builder UI; preview; copy; display conditions; follow-up touchpoints
- [ ] 07-T3 07B custom fields (survey/customer/general) with normalised unique values; languages
- [ ] 07-T4 07C message templates (sanitised HTML, variables, preview, test send); channel settings; QR generation; automation (delays, windows, frequency, auto-close)
- [ ] 07-T5 07D rating settings, activity/case types, reference tables, touchpoint groups, methodology colours, text-analysis setup
- [ ] 07-T6 Seeds; visual preview tests; parity checklist

Each task, when started, gets: tests · files · feature IDs · evidence (EXECUTION_LOG entry).

## 6. Expected deliverables
Surveys module and screens.

## 7. Acceptance criteria
- [ ] A complex survey with every question type can be built, previewed, published and copied
- [ ] Templates are sanitised and render in all languages

## 8. Testing requirements
Unit tests for domain rules; integration tests against PostgreSQL + Redis; contract tests for every new endpoint against the OpenAPI spec; cross-tenant and capability-bypass tests for every new route; full regression suite green; no skipped or weakened tests.

## 9. Security requirements
Tenant context from membership/credential only; RLS on new tenant tables; policy on every route; validated input DTOs; no secrets or personal data in logs; audit events for state-changing administrative actions.

## 10. Completion criteria
All tasks `[x]` with evidence in EXECUTION_LOG; acceptance criteria verified; QUALITY_CHECKLIST phase section satisfied; CURRENT_STATUS, DEVELOPER_HANDOVER, FEATURE_CHECKLIST updated; phase branch merged with CI green; owner approval quoted; tag `phase-07-complete` created after approval.

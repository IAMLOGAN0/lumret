# Project overview

## 1. What LUMRET is
A multi-tenant SaaS for enterprises that send tens of thousands to millions of survey invitations per month. Each
customer (a **tenant**) configures surveys, imports respondents, sends invitations, collects responses, analyses
results in reports and dashboards, and works follow-up **cases** with respondents.

LUMRET is a fresh application. Its functional scope was derived from a study of an existing product (the "reference
system"), but LUMRET shares no code, database, data, users, URLs or infrastructure with it. Requirements are
described in LUMRET's own terms in [requirements/](requirements/).

## 2. Users
| Role | Description |
|---|---|
| Platform administrator | Operates LUMRET; creates tenants, manages packages, supports tenants (audited impersonation). |
| Tenant owner | Main account of a customer; full control of the tenant. |
| Tenant administrator | Manages users, roles, settings, surveys. |
| Analyst | Reads reports and dashboards within their data scope. |
| Case handler | Works retention/opportunity/internal cases. |
| Restricted user | Sees only data in their division/field scope (e.g. "London + Electronics"). |
| Respondent | Answers surveys (no account). |
| Integrator | Machine client using the import API. |

## 3. Modules
| Module | Purpose |
|---|---|
| Identity | Registration by invitation, login, sessions, MFA, password reset |
| Tenancy & authorization | Tenants, packages, capabilities, roles, memberships, audited impersonation, multi-tenant switching |
| Administration | Tenant creation by platform admins, users, roles, settings, sending pause, SMS channels, API clients |
| Visibility | Division hierarchy and data-visibility policies applied to every query |
| Surveys | Touchpoints (survey types), versioned survey definitions, question types, custom fields, languages, message templates, channel settings |
| Respondents & imports | Respondent store (encrypted personal data), manual / file / API / SFTP imports, blocking rules, erasure |
| Delivery | Invitations, validation (duplicates, frequency, status), e-mail and SMS sending, reminders, campaigns, tracking, unsubscribe |
| Runtime | Public survey pages, autosave, 3-hour resume, completion lock, scanner-click protection, QR and link surveys |
| Responses | Single response store for all channels |
| Reporting | Metrics engine (NPS, CSAT, CES, OES, ISI, MAXDIFF), dashboards, report library, exports, goals |
| Cases | Retention, opportunity and internal-request cases: rules, assignment, rotation, escalation, communication |
| Reviews | External review platforms (OAuth and feed sources), sync, review reports |
| Terminals | Satisfaction-terminal devices and their runtime |
| Widgets | Website feedback widgets |
| AI | Sentiment, tagging, survey analysis, AI report builder, explanations, reply drafts, usage accounting |
| Notifications | Scheduled e-mail reports, secure report links, wallboard displays |
| Protocols | Handover protocols with a mobile API |
| Content | Wiki, news, release notes |
| Client extensions | Customer-specific features behind capabilities |

## 4. Scope rules
- All 220 catalogued features are in scope and preserved by default, including those marked obsolete/duplicate in the reference; removal requires the owner's explicit approval ([FEATURE_CHECKLIST.md](FEATURE_CHECKLIST.md)).
- No historical data import from any other system; customers start fresh.
- Initial onboarding is administrator-controlled (platform admin creates the tenant and invites its owner); self-service sign-up is a possible future option.

## 5. Non-functional goals
Strict tenant isolation; idempotent high-volume sending; burst-tolerant public survey runtime; reports that stay fast
on tens of millions of responses; auditable administration; accessible UI (WCAG 2.2 AA); six UI languages
(cs, sk, de, hu, pl, en).

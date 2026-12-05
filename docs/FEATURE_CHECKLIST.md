# Feature checklist

All **220** features LUMRET must provide. Every feature is in scope and preserved by default (decision DEC-002),
including those that were obsolete or duplicate in the reference system; removing one needs the owner's explicit approval
recorded in DECISIONS_LOG.md. IDs are stable — never renumber.

Status: `[ ] Not started` · `[~] In progress` · `[x] Completed` (implemented **and** tests passed **and** acceptance verified) · `[!] Blocked` (see BLOCKERS.md).

"Decide" in the Decision column means the *implementation approach* is decided with the owner in the feature's phase — never removal.

"Reference status" describes the feature in the reference system that was studied: *Defective* / *Broken* means LUMRET implements the
intended behaviour, not the defect; *External app* means its requirements still need confirmation (BLK-002).

| Phase | Features |
|---|---|
| 01 — Platform foundation | 1 |
| 03 — Identity | 7 |
| 04 — Tenancy & authorization | 4 |
| 05 — Administration | 20 |
| 06 — Visibility | 3 |
| 07 — Surveys | 23 |
| 08 — Respondents & imports | 18 |
| 09 — Delivery | 16 |
| 10 — Runtime & responses | 14 |
| 11 — Reporting | 29 |
| 12 — Cases | 21 |
| 13 — Reviews | 6 |
| 14 — Terminals & widgets | 12 |
| 15 — AI | 12 |
| 16 — Notifications & displays | 7 |
| 17 — Protocols, content & client extensions | 27 |

## Phase 01 — Platform foundation

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [~] | F-008 | UI preferences: light/dark theme, collapsible menu rail (reference also had a legacy/new design switch) | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) · 2026-11-29: theme + rail done and tested in 01-T3 (per browser); per-user persistence Phase 03; design switch → BLK-011 |

## Phase 03 — Identity

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [x] | F-001 | Login (email + password, session, throttle 5/min) | Implemented | Keep · 2026-12-04 03-T4: session sign-in, uniform failures, 5/min per e-mail+IP and 20/min per IP |
| [x] | F-002 | Logout | Implemented | Keep (POST only) · 2026-12-04 03-T4: POST-only logout, session invalidated |
| [~] | F-003 | Forgot / reset password, custom templated e-mail | Defective in reference | Keep+Fix · 2026-12-04 03-T4: reset with platform default e-mail in 6 languages; tenant-customised templates Phase 07 |
| [~] | F-004 | Confirm password | Implemented | Keep · 2026-12-04 03-T4: confirm-password API (15 min); its dialog arrives with the first sensitive action (03-T6) |
| [~] | F-005 | Self-registration | Broken in reference | Rebuild — fresh sign-up / tenant registration is a new LUMRET requirement · 2026-12-02: invitation-based registration done in 03-T3 (sign-in after acceptance in 03-T4); self-service tenant sign-up stays a flag (DEC-005) |
| [x] | F-006 | Session-wide "inactive user" logout on next request | Implemented | Keep · 2026-12-04 03-T4: status + auth_version checked on every request · 2026-12-05 03-T5: idle 30 min / absolute 12 h, hardened cookie |
| [ ] | F-007 | Locale selection per user and session (default Czech) | Implemented | Keep |

## Phase 04 — Tenancy & authorization

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-015 | Audit log viewer | Defective in reference | Keep+Extend |
| [ ] | F-022 | Super-admin: company list → log in as owner | Implemented | Keep (secured) |
| [ ] | F-023 | Super-admin: all users list | Implemented | Keep |
| [ ] | F-024 | **Login as / impersonation / multi-account switch** | Defective in reference | Keep+Fix (redesign) |

## Phase 05 — Administration

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-009 | UI usage statistics (design adoption telemetry) | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-010 | User list / add / detail (divisions, filters, group, multi-account list) | Defective in reference | Keep+Fix |
| [ ] | F-011 | User groups + per-group feature flags | Defective in reference | Keep+Fix |
| [ ] | F-012 | Package (feature set) per company | External app in reference | Absorb |
| [ ] | F-014 | User access report | Implemented | Keep |
| [ ] | F-016 | Pause sending per company ("status" page) | Defective in reference | Keep+Fix |
| [ ] | F-017 | SMS gateway settings | Implemented | Keep |
| [ ] | F-018 | Remove data (terminal / insights) | Implemented | Keep (with audit + confirmation) |
| [ ] | F-019 | Dashboard configuration (enterprise, terminal, universal, duplicate) | Implemented | Keep |
| [ ] | F-020 | Account requests (internal requests) | Implemented | Keep |
| [ ] | F-021 | Own profile, avatar, language | Implemented | Keep+Fix |
| [ ] | F-025 | Administration general settings | Implemented | Keep |
| [ ] | F-026 | Company-wide user picker "all companies" | Defective in reference | Keep+Fix |
| [ ] | F-027 | Nomination availability flag on users | Defective in reference | Keep+Fix or Drop with F-140 |
| [ ] | F-028 | Tenant provisioning (create company, create tenant tables) | External app in reference | Absorb |
| [ ] | F-030 | Accounts list / detail / respondents / retention | Implemented | Keep |
| [ ] | F-031 | Internal accounts list / detail / employees / tips | Implemented | Keep |
| [ ] | F-032 | Locked page (no permission) | Implemented | Keep (generic 403 page) |
| [ ] | F-246 | Application credentials store (e.g. link-encryption key) | Implemented | Keep (with F-048) |
| [ ] | F-324 | Work item page | Implemented | Keep (purpose traced in phase) |

## Phase 06 — Visibility

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-013 | Data visibility groups | Defective in reference | Keep (generalise) |
| [ ] | F-080 | Divisions (hierarchy) | Implemented | Keep (Phase 06) |
| [ ] | F-325 | Saved personal filters for case, opportunity, website-widget and account lists | Implemented | Keep |

## Phase 07 — Surveys

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-070 | Touchpoint list / status / deleted touchpoints | Implemented | Keep |
| [ ] | F-071 | Touchpoint overview, NPS question, levels (L1/L2), custom survey, additional feedback, general texts, thank-you, design, preview | Implemented | Keep |
| [ ] | F-072 | Survey builder + templates | Implemented | Keep |
| [ ] | F-073 | Question types: multiple-answer, single-answer, NPS, star rating (comparison), free comment, CSAT, CES, MAXDIFF | Implemented | Keep |
| [ ] | F-074 | Channel: e-mail invitation/reminder templates, preview, signatures | Implemented | Keep |
| [ ] | F-075 | Channel: SMS templates | Implemented | Keep |
| [ ] | F-076 | Channel: QR codes (generation) | Defective in reference | Keep |
| [ ] | F-077 | Channel: terminals assignment | Implemented | Keep |
| [ ] | F-078 | Automation (send rules, delays, frequency) | Implemented | Keep |
| [ ] | F-079 | Survey fields / customer fields / general fields | Implemented | Keep |
| [ ] | F-081 | Languages | Implemented | Keep |
| [ ] | F-082 | Survey rating settings + AI preview | Implemented | Keep |
| [ ] | F-083 | Activity types, retention/opportunity types | Implemented | Keep |
| [ ] | F-084 | Reference tables | Implemented | Keep |
| [ ] | F-085 | Text analysis setup | Implemented | Keep |
| [ ] | F-086 | Touchpoint groups, methodology colours | Implemented | Keep |
| [ ] | F-087 | Survey auto-close | Implemented | Keep |
| [ ] | F-088 | Survey page templates (selectable rendering variants per tenant) | Implemented | Keep (as themes), retire unused |
| [ ] | F-300 | Follow-up ("following") touchpoints — a survey chained after a response | Implemented | Keep |
| [ ] | F-301 | Ambassador (employee) image on survey and terminal templates | Implemented | Keep |
| [ ] | F-302 | Custom survey variables (placeholders in texts) | Implemented | Keep |
| [ ] | F-311 | Display conditions for level/custom questions; question deactivation | Implemented | Keep |
| [ ] | F-312 | Touchpoint copy / duplication | Implemented | Keep |

## Phase 08 — Respondents & imports

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-040 | Manual respondent add | Defective in reference | Keep+Fix |
| [ ] | F-041 | Bulk CSV/Excel import with mapping, verify, import | Defective in reference | Keep+Fix |
| [ ] | F-042 | SFTP automatic import (copy → process → import) | Defective in reference | Keep+Fix |
| [ ] | F-043 | REST import API (asynchronous, chunked processing) | Defective in reference | Keep+Fix (new; reference JSON shape optional, DEC-006) |
| [ ] | F-044 | Synchronous single-request import variant | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-045 | Bulk JSON import variant (backend only in reference) | Backend only in reference | Preserve (owner approval needed to remove) |
| [ ] | F-046 | Update respondents via API | Implemented | Keep |
| [ ] | F-047 | Response list via API | Implemented | Keep |
| [ ] | F-048 | API credentials / interface page | Implemented | Keep (hashed secrets) |
| [ ] | F-049 | Blocking conditions (exclude at import) | Implemented | Keep |
| [ ] | F-051 | All respondents / survey lists / respondent detail | Implemented | Keep |
| [ ] | F-056 | URL generator for link surveys + document | Implemented | Keep |
| [ ] | F-057 | Survey-field value de-duplication | Implemented | Keep (or obsolete under new schema — decide in Phase 07) |
| [ ] | F-058 | Delete a survey/response | Defective in reference | Keep+Fix |
| [ ] | F-059 | Respondent data erasure (GDPR) | Implemented | Keep (formal DSR flow) |
| [ ] | F-060 | Second-database importer | Implemented | Decide |
| [ ] | F-305 | Respondent detail analytics (score trend, recommendation chart, retention/review history, latest comments, activities) | Implemented | Keep |
| [ ] | F-316 | Admin respondents page (search, update, remove respondent and their surveys — tenant-scoped) | Implemented | Keep (also the GDPR erasure path, F-059) |

## Phase 09 — Delivery

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-050 | Duplicate / validity / frequency / unsubscribe rejection | Implemented | Keep |
| [ ] | F-090 | Automatic invitation sending (validate → queue → job claim → send) | Implemented | Keep |
| [ ] | F-091 | E-mail delivery via local MTA | Implemented | Keep (provider abstraction) |
| [ ] | F-092 | SMS delivery via SMS gateway (+ extra channels) | Implemented | Keep+Fix |
| [ ] | F-093 | Manual sending wizard + batch sender | Defective in reference | Keep+Fix |
| [ ] | F-094 | Delayed sending / sending windows | Implemented | Keep |
| [ ] | F-095 | Automatic reminders | Defective in reference | Keep+Fix |
| [ ] | F-096 | Manual reminders | Implemented | Keep |
| [ ] | F-097 | Additional mail | Implemented | Decide |
| [ ] | F-098 | Mail body preparation step (no-op in reference) | Obsolete/duplicate in reference — preserved | Decide |
| [ ] | F-099 | Queue / sent lists, automatic sending list/detail | Defective in reference | Keep |
| [ ] | F-100 | Resend survey with resend policies (once only, only after reminder, editable) | Implemented | Keep |
| [ ] | F-101 | Survey-opened tracking | Implemented | Keep |
| [ ] | F-102 | Unsubscribe | Defective in reference | Keep+Fix |
| [ ] | F-104 | WhatsApp channel | Documented only | Decide (new feature, not parity) |
| [ ] | F-313 | Response tracking — survey-request list, column settings, sent requests | Implemented | Keep |

## Phase 10 — Runtime & responses

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-054 | Add responses manually / upload responses (incl. client extension G variant) | Defective in reference | Keep / Decide (client extension G) |
| [ ] | F-110 | Public survey page (several link forms, language selection) | Implemented | Keep (fresh opaque links; reference URL formats not carried over) |
| [ ] | F-111 | E-mail embedded score buttons → AJAX save | Defective in reference | Keep+Fix |
| [ ] | F-112 | Real-time incremental saving (partial, level, custom, contact) | Implemented | Keep |
| [ ] | F-113 | Resume unfinished survey within 3 h; no re-fill after completion | Implemented | Keep (specify) |
| [ ] | F-114 | E-mail scanner (robot) click protection | Defective in reference | Keep (redesign) |
| [ ] | F-115 | QR survey | Implemented | Keep |
| [ ] | F-116 | Feedback / thank-you pages | Implemented | Keep |
| [ ] | F-117 | Conference score page | Implemented | Decide |
| [ ] | F-118 | Combine reference result tables into common table | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-119 | Duplicate-survey and robot-survey clean-ups | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-120 | Respondent geolocation from IP address | Implemented | Decide (privacy) |
| [ ] | F-121 | Public CSRF token endpoint | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-304 | Staff edit of an individual response (score, survey fields, division, language, touchpoint) | Implemented | Keep (audited) |

## Phase 11 — Reporting

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-052 | Response list with ~35 filters, comment word search | Implemented | Keep |
| [ ] | F-053 | Response export | Defective in reference | Keep+Fix (async export) |
| [ ] | F-130 | Metrics: NPS, CSAT, CES, OES, ISI scoring | Defective in reference | Keep (single metrics engine) |
| [ ] | F-131 | Enterprise dashboard (+ csat/ces/isi variants) | Implemented | Keep |
| [ ] | F-132 | Universal dashboard (configurable blocks) | Implemented | Keep |
| [ ] | F-133 | NPS score / trend | Implemented | Keep |
| [ ] | F-134 | Evolution | Implemented | Keep |
| [ ] | F-135 | Segment / segment distribution | Implemented | Keep+Fix |
| [ ] | F-136 | Levels (L1/L2 root cause) | Implemented | Keep |
| [ ] | F-137 | Frequency | Defective in reference | Keep |
| [ ] | F-138 | Progress | Implemented | Keep |
| [ ] | F-139 | Comparison (incl. client extension E, average) | Defective in reference | Keep / Decide (client extension E) |
| [ ] | F-141 | Monetization | Implemented | Keep |
| [ ] | F-142 | SWOT | Implemented | Keep |
| [ ] | F-143 | Deliverability, data flow | Implemented | Keep |
| [ ] | F-144 | Companies, custom, CS rating | Implemented | Keep |
| [ ] | F-145 | Total ratings, survey analysis, distribution, activity timeline | Implemented | Keep |
| [ ] | F-146 | Tag reports, sentiment reports (insights) | Implemented | Keep |
| [ ] | F-147 | Custom reports (sales, monthly …) | Implemented | Keep |
| [ ] | F-148 | Unified common report | Implemented | Keep |
| [ ] | F-149 | Server-side paged tables and Excel export | Implemented | Keep (async exports) |
| [ ] | F-150 | Client extension A numbers report | Implemented | Decide |
| [ ] | F-151 | Report filters: period, touchpoint, division, saved filters, survey fields, methodology, review sources | Implemented | Keep |
| [ ] | F-152 | Goals and goal report | Implemented | Keep |
| [ ] | F-153 | PDF generation (protocols, AI summaries) | Implemented | Keep |
| [ ] | F-192 | Terminal reports (NPS, segments, root cause, distribution, trend, progress, response rate, custom + comparison "client extension B", contacts NPS/CSAT/CES) | Obsolete/duplicate in reference — preserved | Decide (expected: merge into the reporting module) |
| [ ] | F-203 | Website-widget dashboards & reports NPS/CSAT/CES | Obsolete/duplicate in reference — preserved | Keep (merged into the reporting module) |
| [ ] | F-303 | Comment translation stored on the response | Implemented | Keep |
| [ ] | F-315 | Default dashboard per user; universal-dashboard sorting and redirect links | Implemented | Keep |

## Phase 12 — Cases

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-055 | Communication list (respondent e-mail replies) + attachment download | Defective in reference | Keep+Fix |
| [ ] | F-170 | Insights retention: overview / opened / closed / follow-up / case detail | Implemented | Keep |
| [ ] | F-171 | Auto-open rules (conditions on answers + import data, responsible person, rotation) | Implemented | Keep |
| [ ] | F-172 | Case opening on survey completion / manually | Implemented | Keep |
| [ ] | F-173 | Case opening by cron (decreasing average; responses without comments) | Implemented | Keep |
| [ ] | F-174 | Opportunity overview / opened / closed | Implemented | Keep |
| [ ] | F-175 | AI auto-tagging → opportunities; keyword tagging rules | Implemented | Keep |
| [ ] | F-176 | Case work: statuses, delegation, comments, follow-up, activity timeline, priority | Implemented | Keep |
| [ ] | F-177 | Respondent e-mail replies captured from mailbox into case | Broken in reference | Keep (inbound e-mail via provider webhook) |
| [ ] | F-178 | Notifications & escalations hourly/daily/weekly | Implemented | Keep |
| [ ] | F-179 | Vacancy (out-of-office) delegation auto-update | Implemented | Keep |
| [ ] | F-180 | Terminal retention | Implemented | Decide (possible duplicate of the unified case model) |
| [ ] | F-181 | Website-widget retention | Implemented | Keep (merge into one case model) |
| [ ] | F-182 | Internal retention (cases raised internally) | Defective in reference | Keep |
| [ ] | F-183 | Respondent tips | Implemented | Keep |
| [ ] | F-306 | Internal-request categories, custom fields and filter blocks | Implemented | Keep |
| [ ] | F-307 | Terminal decreasing-score retention rules | Implemented | Keep |
| [ ] | F-308 | Case e-mail templates (rich text, defaults, image upload, attachments) | Implemented | Keep |
| [ ] | F-309 | Case statistics and respondent communication (responsible-person, employee, long-open reports; message/comment to respondent) | Implemented | Keep |
| [ ] | F-310 | Case export to Excel | Implemented | Keep |
| [ ] | F-314 | Activity timeline (save, history, seen, remove) | Implemented | Keep |

## Phase 13 — Reviews

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-160 | Review sources list/add/edit/preview | Implemented | Keep |
| [ ] | F-161 | OAuth connect Google / Meta (Facebook, Instagram) / LinkedIn | Implemented | Keep |
| [ ] | F-162 | Review fetching per platform (Google, Facebook, Instagram, LinkedIn, Heureka, Firmy.cz, Booking) | Defective in reference | Keep |
| [ ] | F-163 | Feedbacks list | Implemented | Keep |
| [ ] | F-164 | Google / Heureka / Firmy reports (score, frequency, progress, segment, distribution) | Implemented | Keep (one parameterised report set) |
| [ ] | F-165 | Review i18n | Implemented | Keep |

## Phase 14 — Terminals & widgets

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-190 | Terminal touchpoints + pages (overview, NPS, levels, custom, contact, thanks, texts, design, employees, terminals) | Implemented | Keep |
| [ ] | F-191 | Terminal dashboard | Defective in reference | Keep+Fix |
| [ ] | F-194 | Respondent list/detail, response removal | Implemented | Keep |
| [ ] | F-195 | Scheduled touchpoint switching on terminals | Implemented | Keep |
| [ ] | F-196 | Terminal runtime (device UI) | External app in reference | Absorb |
| [ ] | F-197 | Conference terminal score page | Implemented | Decide |
| [ ] | F-200 | Websites/widgets settings (general, targeting, NPS page, levels, custom, free comment, contacts, thanks, preview) | Implemented | Keep |
| [ ] | F-201 | Widget data API (embed) | Implemented | Keep+Fix (signed site key, origin check) |
| [ ] | F-202 | Widget preview | Implemented | Keep |
| [ ] | F-204 | Website-widget response list/detail | Implemented | Keep |
| [ ] | F-205 | Tracking-code verification | Backend only in reference | Decide |
| [ ] | F-322 | Terminal response save; survey column update | Implemented | Keep |

## Phase 15 — AI

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-103 | AI token price / statistics pages | Implemented | Keep (Phase 15) |
| [ ] | F-184 | AI draft of message to respondent | Implemented | Keep (Phase 15) |
| [ ] | F-193 | Terminal sentiment reports + summarisation download | Implemented | Keep (merge into the AI module) |
| [ ] | F-210 | AI report builder: compose, save, share, versions | Implemented | Keep |
| [ ] | F-211 | AI explanation floating panel on reports (chat with tools) | Implemented | Keep |
| [ ] | F-212 | Company AI contexts + files | Implemented | Keep |
| [ ] | F-213 | Comment sentiment analysis (scheduled, AI provider) | Implemented | Keep |
| [ ] | F-214 | Whole-survey analysis | Implemented | Keep |
| [ ] | F-215 | Sentiment trend/segment/overview/evolution, OES reports, summarisation download | Implemented | Keep |
| [ ] | F-216 | Respondent auto-tagging cron | Implemented | Keep |
| [ ] | F-217 | AI token usage accounting | Implemented | Keep |
| [ ] | F-218 | AI schema-maintenance jobs (reference-specific) | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |

## Phase 16 — Notifications & displays

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-220 | Notification report configuration (per module), preview, duplicate | Implemented | Keep |
| [ ] | F-221 | Scheduled notification report e-mails + landing page | Defective in reference | Keep+Fix (signed, expiring tokens) |
| [ ] | F-222 | External display configuration | Implemented | Keep |
| [ ] | F-223 | Public external display / wallboard | Defective in reference | Keep+Fix (display tokens) |
| [ ] | F-224 | Event-following pages (important events, solved events, targets) and static display prototypes | UI only in reference | Decide |
| [ ] | F-319 | Survey e-mail sending from the notification cron | Implemented | Keep (trace purpose in phase) |
| [ ] | F-326 | Daily e-mail report cron | Implemented | Keep |

## Phase 17 — Protocols, content & client extensions

| Status | ID | Feature | Reference status | Decision |
|---|---|---|---|---|
| [ ] | F-140 | Monthly driver nominations & voting | Implemented | Decide |
| [ ] | F-225 | Handover protocols web (list, all, add, edit, detail, PDF) | Implemented | Decide (client-specific) |
| [ ] | F-226 | Handover protocols mobile API (token auth, OpenAPI contract) | Implemented | Keep (contract unchanged) |
| [ ] | F-227 | Protocol crons: hourly e-mails, admin notifications, Dropbox sync, temp-PDF clean-up | Implemented | Keep with F-225 |
| [ ] | F-228 | Mobile app problem reports and their admin listing | Implemented | Keep |
| [ ] | F-229 | Mobile API docs page | Implemented | Keep |
| [ ] | F-230 | Wiki (main + ISI wiki), wiki manager | Implemented | Keep |
| [ ] | F-231 | Company news + read tracking + popup | Implemented | Keep |
| [ ] | F-232 | Release notes | Implemented | Keep |
| [ ] | F-233 | Video manual | Implemented | Keep |
| [ ] | F-234 | Client extension C employee survey | Defective in reference | Decide |
| [ ] | F-235 | Client extension D temperature / weather | Implemented | Decide |
| [ ] | F-236 | Demo voice | Implemented | Decide |
| [ ] | F-237 | Client extension A: regional reports and notifications | Implemented | Decide |
| [ ] | F-238 | Client extension B report, client extension F import, client extension E fixes | Implemented | Decide |
| [ ] | F-239 | Activity popover and news popup in the app chrome | Implemented | Keep |
| [ ] | F-240 | Tenant schema maintenance jobs (reference-specific) | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-241 | Test and debug tools (internal only, never public) | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-242 | Unused screens and handlers in reference (catalogued for completeness) | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-243 | Table backup command | Backend only in reference | Preserve (owner approval needed to remove) |
| [ ] | F-244 | One-off data-fix tools | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-245 | Old-data XML imports | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-317 | Mobile app privacy page | Implemented | Keep |
| [ ] | F-318 | Demo survey generator script | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-320 | Client-specific user list (client extension B) and driver filter | Implemented | Decide |
| [ ] | F-321 | Encryption helper endpoints (client extension H and generic) | Obsolete/duplicate in reference — preserved | Preserve (owner approval needed to remove) |
| [ ] | F-323 | Custom survey page | Implemented | Decide |

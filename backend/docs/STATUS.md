# Implementation status

As of 1 December 2026. "Done" means it has a database model, server-side
permission checks, pages and a working flow. Automated tests cover the main rules,
not every screen action.

## Done

- Login, logout, rate limiting, invitation acceptance, session list and revocation,
  password change. Password reset (needs email configured; not tested with a real provider).
- Roles, scoped permissions, permission matrix editor, user suspension, last-admin guard.
- Departments, positions, employee records, reporting lines.
- Projects, members, archive, health, CSV export.
- Tasks: status workflow, reviewer approval, blockers, dependencies, collaborators,
  watchers, checklist, comments with @email mentions, private files, history.
- Approval engine: sequential and parallel steps, amount and department rules,
  fallback, delegation, reject / changes / resubmit, history.
- Leave: types, entitlements, balance and overlap checks, approval, deduction.
- Expense claims: submit, three-step approval, separate payment record, CSV export.
- Offboarding on an effective date: account closed, sessions ended, roles removed,
  open tasks transferred, history kept.
- Audit log, global search (projects, tasks, people), in-app notifications,
  scheduled reminders with duplicate prevention.
- Company name, currency, timezone and working days settings.
- **Website management**: page wording, lists, products, services, case studies,
  menu, footer, logo, accent colour and WhatsApp, with picture upload, version
  history and restore. The public website reads it live. See [WEBSITE.md](WEBSITE.md).
- Contact form delivered to an admin inbox with status, notes and CSV export.
- **Client portal** (same sign-in page as staff): client companies, invited contacts,
  chosen projects, published progress, deliverables with accept / request changes,
  shared files and discussion. See [CLIENT-PORTAL.md](CLIENT-PORTAL.md).

## Partial

| Area | Missing |
|---|---|
| Dashboard | One permission-driven dashboard, not a designed dashboard per role; no date or department filters; no charts |
| Employee onboarding | Only record, invitation and default role. No checklist, equipment request or policy acknowledgement. Employment status is changed by hand |
| Self-service | Profile, tasks, leave, expenses, requests, sessions. No calendar, attendance, documents, payslips, assets or reviews |
| Lists and exports | Sorting only on projects; export only on projects, tasks and expenses |
| Approvals | No attachments on requests; escalation only notifies; request types are fixed in code |
| Task board | Grouped list by status; no drag-and-drop board or timeline |
| Time | Timestamps stored in UTC and shown in company time in histories. "Today" (overdue, offboarding date, delegation) is decided in UTC |
| Leave | No public holidays, half days, carry-over or cancelling approved leave |
| Notifications | In-app only. Reminders run inside the scheduled command, not as queued jobs with retry |
| Logo | The website logo is editable; the system's own header logo is still a file |
| Website | No draft or preview, no media library, no email for new messages, a few small labels fixed in code, production hosting untested |
| MySQL | Not tested; SQLite only |

## Not built

- CEO / MD: company goals, strategic initiatives, risk register, executive and operations reports.
- HR: recruitment, candidates, interviews, offers, probation reviews, attendance, performance, training, policies, HR documents.
- Finance: chart of accounts, double-entry ledger, invoices, credit notes, bills, receivables, payables, budgets, reconciliation, financial statements.
- Payroll.
- Procurement, suppliers, purchase orders, inventory, asset register.
- Sales and CRM, quotations, contracts, handover. Marketing.
- Support tickets, SLA, knowledge base. Incidents, deployments, IT assets and access requests.
- Engineering sprints, bugs, releases. QA test plans and runs. Design workspace.
- Client invoices and support tickets in the portal (they need the finance and support modules).
- Time tracking, milestones, risks, change requests, deliverables.
- Announcements, shared calendar, document library, reports module.
- MFA, data import, integrations layer.

## Suggested next order

1. Milestones, time tracking and onboarding checklist (finishes the delivery and HR basics).
2. CRM → deal won → project handover, then the client portal.
3. Accounting ledger first, then invoices, bills and budgets; payroll only after the
   company's real tax and deduction rules are provided.
4. Support, QA, IT, procurement and marketing.
5. Reports, calendar, documents, MFA.

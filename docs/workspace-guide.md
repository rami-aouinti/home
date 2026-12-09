# RA. Workspace — personal operating system

Entry: /workspace. An authenticated personal productivity application sharing the Symfony API and React frontend image. Access requires explicit ROLE_WORKSPACE.

## Modules and maturity

| Module | Current scope |
| --- | --- |
| Mission Control | Real dashboard, quick actions and operational summaries |
| Tasks & Projects | Task management, priorities, status, reminders and project organization |
| Calendar | Month/week/day/agenda, local events, recurrence, drag/resize, timezone-aware scheduling |
| Career Hub | Applications, follow-ups, interview preparation, scheduling, professional network and analytics |
| Document Vault | Metadata inventory, tags, expiration, reminders, history and career associations; binary transfers locked |
| SEO Studio | Browser-reported technical audits, history, optional Search Console and GA4 aggregate reporting |
| Security / settings | Sessions, preferences, notifications, workspace access |
| Portfolio Studio | Link to existing content administration |
| Knowledge, Finance, Developer, Communication, AI, Automation | Roadmap; do not treat as released modules |

## Daily workflow

Mission Control is the starting point. Use Tasks for work items and reminders, Calendar for appointments, Career Hub for job applications and interviews, and Documents to track which files are needed or available outside the vault. The command palette and launcher provide quick navigation. The shared recruiter CRM is not a tenant-isolated datastore.

## Calendar and Google

Local events support explicit timezone and revision validation. Recurring events are finite; edits to occurrences are independent. Google Calendar integration uses optional read-only OAuth, encrypted tokens and bounded snapshot synchronization. Imported Google events are read-only; scheduling an interview creates a local event, not a Google write. The documented rolling window is seven days back and sixty days ahead, not full historical synchronization. See [Google production](workspace-google-production.md) and [sync](workspace-google-sync.md).

## Career

Applications carry job links, work mode, salary ranges, priorities, technology and follow-up dates. Interview preparation, questions, checklists and outcomes are owner-scoped. The professional network stores companies, contacts and manual exchanges. Career analytics and CSV export summarize recorded data; no automatic sending or job application submission is implied.

## Documents

Create an inventory entry, categorize it, add tags and expiration/reminder settings, associate it with an application or interview and inspect metadata history. Available means a document may exist externally; it does not prove that a file is stored in the vault. Secure upload/download is disabled by the release gate. Never use public Media Studio as a substitute for private document storage.

## Source map

src/apps/workspace/Workspace.tsx contains the shell. Feature files include MissionControl.tsx, TaskManager.tsx, Calendar.tsx, TimeGrid.tsx, GoogleConnection.tsx, CareerHub.tsx, InterviewCenter.tsx, ProfessionalNetwork.tsx, CareerIntelligence.tsx, DocumentVault.tsx, SeoStudio.tsx and SecurityCenter.tsx. Backend modules live under backend/src/Workspace. Detailed notes are indexed [here](README.md).

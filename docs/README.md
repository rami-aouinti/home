# Documentation hub

These guides describe the current architecture and workflows. Earlier dated feature notes are retained as implementation history; where they describe an earlier state, the consolidated guides and current source take precedence. No new functionality is activated by documentation.

## Start here

- [Public frontend](frontend.md)
- [RA. Studio administration](admin-studio.md)
- [RA. Workspace](workspace-guide.md)
- [Backend and API](backend-guide.md)
- [Operations and deployment](operations.md)
- [Security and delivery status](security-status.md)

## Feature reference

| Area | Detailed notes |
| --- | --- |
| Public design | [Editorial design](public-portfolio-pro.md), [Signature edition](portfolio-signature-edition.md), [Project themes](portfolio-project-theme.md) |
| SEO | [SEO](seo.md), [SEO Studio](seo-studio.md) |
| Studio | [Navigation](admin-navigation.md), [Admin UX](admin-ux.md), [Contact](contact-profile.md), [Media](media-studio.md), [Screenshots](project-screenshot-upload.md), [CV](cv-studio.md), [Recruiter CRM](recruiter-studio.md) |
| Workspace foundation | [Initial architecture](workspace-architecture.md), [Desktop](workspace-desktop.md), [Mission control](mission-control.md), [Security](workspace-security.md) |
| Productivity | [Tasks](workspace-tasks.md), [Task automation](workspace-task-automation.md), [Task experience](workspace-task-experience.md) |
| Calendar | [Calendar](workspace-calendar.md), [Views](workspace-calendar-views.md), [Time grid](workspace-calendar-time-grid.md), [Grid editing](workspace-calendar-grid-edit.md), [Navigation](workspace-calendar-navigation.md), [Automation](workspace-calendar-automation.md), [Unified schedule](workspace-unified-schedule.md) |
| Google Calendar | [OAuth](workspace-google-oauth.md), [Import](workspace-google-import.md), [Sync](workspace-google-sync.md), [Production](workspace-google-production.md), [Connection UI](workspace-google-connection-ui.md) |
| Career | [Hub](workspace-career-hub.md), [Application metadata](workspace-career-application-metadata.md), [Follow-ups](workspace-career-followups.md), [Interviews](workspace-interview-center.md), [Scheduling](workspace-interview-scheduling.md), [Network](workspace-professional-network.md), [Intelligence](workspace-career-intelligence.md) |
| Documents | [Inventory](workspace-document-vault.md), [Metadata versions](workspace-document-versioning.md), [Career links](workspace-document-career.md), [Intelligence](workspace-document-intelligence.md), [File manager](workspace-vault-file-manager.md) |
| Vault internals (locked) | [Storage](workspace-vault-storage.md), [Key lifecycle](workspace-vault-key-lifecycle.md), [File pipeline](workspace-vault-file-pipeline.md), [Binary versions](workspace-vault-binary-versions.md), [Database boundary](workspace-vault-database-boundary.md), [Isolated repository](workspace-vault-isolated-repository.md), [Lifecycle](workspace-vault-lifecycle.md), [Isolated pipeline](workspace-vault-isolated-pipeline.md), [Routing](workspace-vault-routing.md) |
| Vault validation (pending activation) | [Scanner](workspace-vault-scanner.md), [Engine tests](workspace-vault-scanner-validation.md), [Benchmark](workspace-vault-scanner-production-benchmark.md), [Recovery](workspace-vault-recovery.md), [Controlled recovery](workspace-vault-controlled-recovery.md), [Crypto restore](workspace-vault-cryptographic-restore-tests.md), [Provisioning](workspace-vault-provisioning.md), [Cutover guard](workspace-vault-cutover-guard.md), [HTTP gates](workspace-vault-http-transfers.md), [Transfer tests](workspace-vault-transfer-security-tests.md) |
| Deployment history | [Original production runbook](production.md) — use the consolidated operations guide for the current shared deployment. |

## Documentation conventions

Describe what is implemented separately from what has been tested or deployed. Include actual paths, prerequisites, failure behavior and rollback limits. Never put secrets, private data or fabricated measurements in examples. Markdown diagrams represent architectural intent, not live monitoring.

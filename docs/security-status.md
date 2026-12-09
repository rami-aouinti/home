# Security, readiness and roadmap

## Boundaries

- Public: published profile, projects, portfolio media, CVs and selected metadata. Public assets must be explicitly reviewed.
- Administration: ROLE_ADMIN, server-side authorization and memory-only bearer tokens.
- Workspace: explicit ROLE_WORKSPACE; most personal records are owner-scoped. The legacy recruiter CRM is shared across administrators.
- Integrations: optional read-only Google scopes; protected credentials, no token exposure in UI logs.
- Production: loopback listeners, shared MySQL with separate credentials, not complete network or process isolation.

MFA, comprehensive audit retention, fully isolated sensitive-data runtime and independently verified disaster recovery are not claimed.

## Document Vault release boundary

Inventory, metadata versioning, tags, reminders and career links are implemented and the inventory-mode release was reported deployed on 9 December 2026. Binary storage code uses AES-256-GCM and authenticated owner/object/version context. The HTTP transfer release gate remains closed. The isolated schema and credential provisioning, full adapter benchmark with official antivirus definitions, consistent database and ciphertext restoration, live routing/lifecycle and end-to-end transfer acceptance remain prerequisites. Do not change flags or interlock to bypass them.

The synthetic ClamAV engine test is not a production antivirus service. Do not run the heavy official-definition benchmark on the constrained Strato host. Do not store sensitive documents in public media.

## Evidence and status

| Area | Status |
| --- | --- |
| Public portfolio and Studio | Implemented; deployment varies by release |
| Workspace foundation, tasks, calendar, career | Implemented |
| Google Calendar | Optional read-only integration; configuration dependent |
| SEO / GA4 | Optional reporting, not guaranteed configured or healthy |
| Document inventory | Deployed in inventory mode per reported smoke checks |
| Binary upload/download | Locked |
| Knowledge Hub and subsequent modules | Planned |
| Complete SEO advanced program | Planned |

Reported production smoke checks and successful HTTP responses do not prove all functionality, security or Google indexation. Confirm the running image markers and live checks for the exact release.

## Future work

Knowledge Hub; Finance Studio; Developer Studio; Communication Hub; AI Assistant; Automation Center; Enterprise Hardening. Advanced SEO work includes customizable slugs with redirects, richer metadata, sitemap lastmod, indexation monitoring and performance testing. These are roadmap proposals, not delivery commitments.

## Incident checklist

Stop exposing sensitive assets, preserve logs without secrets, revoke affected sessions and external grants as appropriate, identify the exact running release, verify backups and avoid destructive database operations. Rotate compromised credentials only with a coordinated recovery plan; loss of encryption keys may make data unrecoverable.

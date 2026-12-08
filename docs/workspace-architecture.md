# RA. Workspace — Foundation 00A

## Decision
Start a modular monolith inside the existing Symfony runtime and a lazy React application in the existing frontend image. No additional containers, database connections, dependencies or workers. Use /workspace on the existing domain first. All API routes are under /api/v1/admin/workspace and inherit existing ROLE_ADMIN protection. Tokens stay in memory and expire with existing admin TTL. Reuse existing administrator identity; no separate role, MFA or independent identity system yet. Portfolio Studio opens in a new tab; existing global recruiter CRM is embedded unchanged (single-owner deployment assumption). New preferences and notifications are scoped by authenticated owner ID.

## Persistence
New workspace_* tables in existing portfolio schema, additive migration Version20261208164500. Separate logical database and credentials deferred until a planned isolation migration; no highly sensitive documents, finance or external integration tokens should be added until security design and backup/restore review. Existing portfolio backup includes new tables. No automatic data deletion.

## Boundaries
Workspace/Domain: module catalog and preference rules.
Workspace/Application: overview query service.
Workspace/Infrastructure: DBAL persistence.
Workspace/Presentation/Http: authenticated routes.
Future modules expose application commands/queries and explicit interfaces, not direct cross-module table writes. No message bus or outbox introduced until needed. Existing CRM statistics read via existing store.

## UI
Lazy-loaded shell, dashboard real CRM counts (current statuses, not appointments), application launcher, Ctrl/Cmd+K, favorites dock, theme and density preferences, owner-scoped notification center, manually triggered test notification. Planned apps clearly disabled. No fake production data. App launcher search is local. No calendar/task functionality yet.

## Deployment
Same images and scripts. Run both CI workflows before deploy. Public portfolio and /admin unchanged. /workspace served by frontend nginx exact routes. A separate office.bro-world.tech DNS/Plesk/HTTPS configuration and host routing are deferred; do not expose an extra public API port. No external API or OAuth credentials required.

## Next
00B security foundation: explicit workspace access policy, audit, session management, storage boundaries, end-to-end tests, domain routing plan; then Mission Control and Tasks.

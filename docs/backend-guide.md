# Symfony backend and API

## Architecture

PHP 8.4, Symfony 7.4, Doctrine DBAL and migrations. The backend is a modular monolith: portfolio controllers and services coexist with Workspace Domain, Application, Infrastructure and Presentation/Http layers. Prefer validated application inputs, parameterized DBAL queries, explicit transactions for related state changes and owner checks derived from authenticated identity.

## API surface

Paths below are a navigation map, not a complete OpenAPI contract. Inspect Symfony route attributes and request validation before integrating.

| Surface | Routes / controller area | Access |
| --- | --- | --- |
| Published content | /api/v1, portfolio, project, career, technology controllers | Public |
| Appearance | GET /api/v1/appearance | Public |
| Admin auth | /api/v1/admin/login, /me, /logout (relative to admin prefix) | Login public; session operations authenticated |
| Studio | /api/v1/admin/* | ROLE_ADMIN |
| Media | /api/v1/admin/media, /api/v1/media/{id}.{extension} | Admin management; published files public |
| Appearance management | GET/PUT /api/v1/admin/appearance | ROLE_ADMIN |
| Workspace | /api/v1/admin/workspace/* | ROLE_WORKSPACE |
| Vault transfers | Workspace documents attachment routes | ROLE_WORKSPACE plus closed release gate |
| Health | /health/live, /health/ready | Internal API listener |

To discover exact methods and paths on a running local API:

```bash
docker compose --env-file .env.portfolio -f compose.backend.yaml exec --user www-data api php bin/console debug:router
```

## Persistence

Primary database: portfolio. Migrations live in backend/migrations. Production uses a dedicated account on shared MySQL; development uses standalone MySQL. Do not mix compose configurations. Media, CV and encrypted vault storage have distinct volumes. The isolated workspace_vault schema design is under backend/vault-schema; provisioning and live transfer activation remain separate operations.

## Security and failure behavior

Bearer tokens are memory-only in clients and stored hashed server-side; session TTL is 30 minutes. ROLE_ADMIN is distinct from ROLE_WORKSPACE. Workspace owner-scoped records must not accept caller-controlled owner IDs. Shared CRM and globally published portfolio content are explicit exceptions. Authentication, validation, optimistic conflicts and locked capabilities return distinct errors; never treat an unavailable integration as a successful response.

## Testing

Frontend CI runs node tests and production compilation. Backend CI builds the image, tests MySQL 8.0.33 and 8.4, applies migrations and exercises authenticated/public endpoints plus security and persistence regressions. Scanner engine validation is a separate disposable job. Review .github/workflows/backend.yaml for the exact commands. Run backend smoke after deployment; it does not validate every browser workflow or full disaster recovery.

For integration details see [SEO Studio](seo-studio.md), [Google Calendar](workspace-google-production.md) and [security](security-status.md).

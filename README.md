# RA. Portfolio & Workspace

A bilingual software engineering portfolio, a private content management studio and a personal productivity workspace, delivered from one repository.

[Public portfolio](https://bro-world.tech/) · [English portfolio](https://bro-world.tech/en) · [RA. Studio](https://bro-world.tech/admin) · [RA. Workspace](https://bro-world.tech/workspace)

## Applications

| Application | Route | Purpose |
| --- | --- | --- |
| Public portfolio | /, /en, /projects/:id, /en/projects/:id | Professional profile, career, skills, projects, CV and contact |
| RA. Studio | /admin | Manage multilingual content, media, CVs, appearance and recruiter CRM |
| RA. Workspace | /workspace | Personal dashboard, tasks, calendar, career, document inventory, SEO and security |
| Portfolio API | /api/v1 | Public published content and authenticated administration |

The public portfolio is server-prerendered for its initial HTML and enhanced with React. Project SEO pages and the dynamic sitemap are generated server-side. Studio and Workspace are lazy-loaded private application shells; authentication is enforced by the API, not merely by hiding UI elements.

## Stack

- React 19, TypeScript 5.7, Vite 6, local CSS and SVG.
- PHP 8.4, Symfony 7.4, Doctrine DBAL 4, Doctrine Migrations, Dompdf.
- MySQL 8.0.33 production shared server; standalone MySQL 8.4 development/CI option.
- Docker, Nginx frontend, Apache/PHP API, Plesk TLS reverse proxy, GitHub Actions and GHCR.

## Architecture

```mermaid
flowchart LR
  Browser --> Proxy[Plesk HTTPS reverse proxy]
  Proxy -->|Public UI and private shells| Web[Nginx / React]
  Proxy -->|Same-origin API| API[Symfony API]
  API --> DB[(portfolio schema)]
  API --> Media[(Media and CV volumes)]
  API -. optional read-only integrations .-> Google[Google APIs]
  API -. isolated vault preview / locked .-> Vault[(workspace_vault schema)]
```

The workspace is a modular monolith, not a second microservice platform. Production reuses the Commerce MySQL server via a dedicated portfolio account; the applications have their own schema and volumes. The proposed isolated binary vault is not activated.

## Documentation

Start with the [documentation index](docs/README.md).

| Guide | Description |
| --- | --- |
| [Frontend](docs/frontend.md) | Public pages, rendering, design system, SEO and performance |
| [Admin Studio](docs/admin-studio.md) | Content publishing, screenshots, appearance, media, CV and CRM |
| [Workspace](docs/workspace-guide.md) | Module catalog, daily workflows, calendar, career and documents |
| [Backend](docs/backend-guide.md) | Architecture, API, database, authorization and tests |
| [Operations](docs/operations.md) | Local setup, Strato releases, diagnostics, backup and recovery |
| [Security & status](docs/security-status.md) | Boundaries, limitations and release gates |

## Quick start (local)

Requirements: Node.js 22, npm, Docker with Compose v2. Use disposable local credentials, never production secrets.

```bash
npm install
npm test
npm run dev
```

For a production-like build:

```bash
npm run build
docker compose up -d --build
curl -fsS http://127.0.0.1:8188/healthz
```

The frontend can render static fallback content without the API. For a full local environment, see [local backend setup and same-origin routing](docs/operations.md). Do not use the shared production database for development.

## Production deployment

Production path: /opt/projects/home. Both CI workflows should be green for the selected commit, and both GHCR images must exist before a full release.

```bash
git pull --ff-only origin main
# Set RELEASE_SHA to a verified published commit, not a placeholder.
bash scripts/backend-shared-preflight.sh "$RELEASE_SHA" &&
bash scripts/deploy-backend-shared.sh "$RELEASE_SHA" &&
bash scripts/deploy.sh "$RELEASE_SHA" &&
bash scripts/backend-smoke.sh
```

For frontend-only changes, deploy.sh is sufficient when the deployed API already supports the frontend contract. Documentation-only commits do not require a production redeployment.

## Current scope

The portfolio, Studio and the Workspace foundation, tasks, calendar, career hub and document metadata inventory are implemented. Google Calendar is read-only and optional. Google Search Console and GA4 reporting require separately configured credentials. Binary document transfer is intentionally locked; a real scanner benchmark, isolated database cutover and verified restore are prerequisites. Knowledge Hub, Finance, Developer Studio, communication and AI remain roadmap items.

Never commit credentials, private documents, personal screenshots or real database dumps. Review public CVs and media before publishing. See [security and status](docs/security-status.md).

## Contributing

Keep changes focused, preserve DE/EN behavior, use the existing design tokens, add tests for behavior and update the relevant guide. The current maintainer workflow uses main directly; avoid force pushes and concurrent conflicting edits. Verify CI before a production rollout.

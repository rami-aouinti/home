# Rami Aouinti — Portfolio

React + TypeScript + Vite. German/English, persistent theme, responsive design, print to PDF.

## Development

npm install
npm run dev
npm run build

## Production

Docker multi-stage build: `docker compose up -d --build`. Endpoint: http://127.0.0.1:8188. Plesk reverse proxy and TLS for cv.bro-world.tech.

Review employment dates before publication. No original PDF or phone number published.

## Branding

Local initials-based visual identity, career timeline, expertise cards and illustrative project architecture. No third-party logo or portrait assets are included yet.

## Interactive showcase

Two curated personal projects, selectable architecture components, searchable skills and a recruiter overview. No live GitHub API calls or external tracking. Architecture is illustrative.

## Recruiter tools

Language-specific share URLs (?lang=de or ?lang=en), generated printable CV pages, full-profile print layout and GitHub contact link. CV pages are HTML with browser PDF export, not pre-generated PDF binaries. No personal email, portrait or phone is published yet. Public host and canonical metadata must be confirmed before launch.

## CI and registry deployment

GitHub Actions verifies the Docker build and HTTP endpoints, then publishes ghcr.io/rami-aouinti/home:<commit SHA> on main pushes. Check the Actions run before deploying. Authenticate to GHCR with read:packages if the package is private. On Strato run `git pull --ff-only origin main` and `bash scripts/deploy.sh <published SHA>`. The script pulls before switching, waits for health and checks both CV pages; it rolls back to the last recorded successful image if available. First deployment has no recorded rollback. Do not run development and production compose simultaneously. Plesk TLS/DNS remain external configuration. Dependencies do not yet have a lockfile.

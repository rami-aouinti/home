# Rami Aouinti — Portfolio

React + TypeScript + Vite. German/English, persistent theme, responsive design, print to PDF.

## Development

npm install
npm run dev
npm run build

## Production

Docker multi-stage build: `docker compose up -d --build`. Endpoint: http://127.0.0.1:8188. Plesk reverse proxy and TLS for cv.bro-world.tech.

Review employment dates before publication. The owner has published an original CV PDF and photo in public/. Review personal information in the PDF before sharing.

## Branding

Local initials-based visual identity, career timeline, expertise cards and illustrative project architecture. The owner-supplied portrait is displayed locally. No third-party logo assets are included.

## Interactive showcase

Two curated personal projects, selectable architecture components, searchable skills and a recruiter overview. No live GitHub API calls or external tracking. Architecture is illustrative.

## Recruiter tools

Language-specific share URLs (?lang=de or ?lang=en), generated printable CV pages, full-profile print layout and GitHub contact link. CV pages are HTML with browser PDF export, not pre-generated PDF binaries. The original public German PDF is linked; the English version remains a printable HTML page. Public host and canonical metadata must be confirmed before launch.

## CI and registry deployment

GitHub Actions verifies the Docker build and HTTP endpoints, then publishes ghcr.io/rami-aouinti/home:<commit SHA> on main pushes. Check the Actions run before deploying. Authenticate to GHCR with read:packages if the package is private. On Strato run `git pull --ff-only origin main` and `bash scripts/deploy.sh <published SHA>`. The script pulls before switching, waits for health and checks both CV pages; it rolls back to the last recorded successful image if available. First deployment has no recorded rollback. Do not run development and production compose simultaneously. Plesk TLS/DNS remain external configuration. Dependencies do not yet have a lockfile.

## Future dynamic backend

`src/profile.ts` defines the public profile contract. The resume remains static in `src/resume.ts` for now. Next: Symfony API, database-backed multilingual profile and experiences, authenticated administration, media storage and publishing workflow. No backend runtime is introduced by this release.

## Admin Studio
Open /admin. Login uses in-memory bearer tokens, not localStorage. Profile form, structured JSON editors for career/technology/project/translations, draft save/publish and history, translation coverage, media upload and publication, CV generation/download/publication are connected to /api/v1. Public React reads published profile, career, technology, project and UI labels with static fallback if API is unavailable. Existing print view, recruiter summary and original CV links remain static. No backend URL exposed directly: configure Apache same-origin ProxyPass /api/v1/ http://127.0.0.1:8189/api/v1/ BEFORE the catch-all frontend ProxyPass, on both hosts and both HTTP/HTTPS vhosts, only once backend CI passes. Do not expose port 8189. Admin route is a public shell; every private API is protected server-side. Structured editors need dedicated visual CRUD and unsaved-navigation safeguards. No browser tests performed yet.

## Production release gate
See docs/production.md and scripts/backend-preflight.sh, backend-backup.sh, deploy-backend.sh, backend-smoke.sh. Both image pipelines must pass at the same commit. Contact disabled by default until privacy requirements are addressed. No production rollout or restore drill performed by this change.

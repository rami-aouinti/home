# Operations — local development and Strato

## Local full stack

Use a disposable local environment. Create .env.portfolio with mode 600 containing independent random hex values for PORTFOLIO_DB_PASSWORD, PORTFOLIO_DB_ROOT_PASSWORD and PORTFOLIO_APP_SECRET. Do not commit the file. Set PORTFOLIO_CONTACT_ENABLED=0 and WORKSPACE_VAULT_ENABLED=0.

```bash
docker compose --env-file .env.portfolio -f compose.backend.yaml up -d --build
docker compose --env-file .env.portfolio -f compose.backend.yaml exec --user www-data api php bin/console doctrine:migrations:migrate --no-interaction
docker compose --env-file .env.portfolio -f compose.backend.yaml exec --user www-data api php bin/console portfolio:admin:create admin@example.test
docker compose --env-file .env.portfolio -f compose.backend.yaml exec --user www-data api php bin/console workspace:access admin@example.test grant
```

Frontend dev server or frontend container requires a same-origin reverse proxy forwarding /api/v1/ to localhost:8189 for full API functionality. Configure a local proxy separately; do not point development at production. Frontend-only fallback can run with npm run dev.

## Production topology

- Repository: /opt/projects/home
- Frontend container home-portfolio-1, loopback 8188.
- Backend container portfolio-backend-api-1, loopback 8189, 384 MiB limit, 0.75 CPU limit.
- Shared database host mysql-shared on external bro-world-platform_default network; portfolio schema.
- Plesk TLS and Apache reverse proxy; API rule must precede catch-all frontend rule.
- .env.portfolio (0600), mounted credential directories and named data volumes are host-managed.

Do not expose API/database ports or start the standalone database alongside shared mode. Do not run compose down -v. Never print environment secrets in diagnostics.

## Release

Verify both GitHub Actions workflows and manifests for the selected SHA. Review resource availability, migrations and backup. Then:

```bash
cd /opt/projects/home
git pull --ff-only origin main
# RELEASE_SHA must already be set to the verified commit.
for image in home home-api; do
  docker manifest inspect "ghcr.io/rami-aouinti/$image:$RELEASE_SHA" >/dev/null || exit 1
done
bash scripts/backend-shared-preflight.sh "$RELEASE_SHA" &&
bash scripts/deploy-backend-shared.sh "$RELEASE_SHA" &&
bash scripts/deploy.sh "$RELEASE_SHA" &&
bash scripts/backend-smoke.sh
```

The shared deploy script takes a backup, runs migrations and checks health. A frontend-only release can use deploy.sh alone if the backend contract is compatible. Docs-only updates require no redeployment.

## Diagnostics

```bash
cat .deployed-image .deployed-api-image
curl -fsS http://127.0.0.1:8189/health/ready
docker ps --filter name=portfolio
docker logs --tail 80 portfolio-backend-api-1
free -h
vmstat 1 5
curl -fsS https://bro-world.tech/robots.txt
curl -fsS https://bro-world.tech/sitemap.xml
```

Internal health is checked on 8189; public Plesk routing forwards only the API prefix. For stale frontend, compare hashed asset URLs from localhost:8188 and the public site, confirm release marker and use browser DevTools Disable cache before changing proxy configuration.

## Scheduled jobs and integrations

The production setup has used workspace:reminders:run every minute and scripts/workspace-google-sync.sh every five minutes via cron. Verify the actual host crontabs rather than assume they are installed. Google credentials and OAuth keys are optional and must remain protected. See [Google production](workspace-google-production.md) and [SEO Studio](seo-studio.md).

## Backup and rollback

Use scripts/backend-shared-backup.sh for the current production topology; it dumps the portfolio schema and archives app volumes, with optional isolated vault dump when provisioned. Verify with scripts/backend-backup-verify.py. Keep encrypted off-host backups and separately protected encryption keys. Restore drills must use disposable resources on an independent test host. A checksum is not proof of restorability.

Frontend rollback uses the recorded prior successful image; backend schema rollback is not generally automatic or safe. Review compatibility and restore into a clean environment before switching. Never delete volumes, databases or keys to resolve a failed deploy. See [security and status](security-status.md) and historical [production notes](production.md).

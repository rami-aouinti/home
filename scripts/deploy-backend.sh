#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
sha="${1:-}"
[[ "$sha" =~ ^[a-f0-9]{40}$ ]] || { echo "Usage: bash scripts/deploy-backend.sh COMMIT_SHA" >&2; exit 2; }
exec 9>.backend-deploy.lock
flock -n 9 || exit 1
[[ -f .env.portfolio ]] || { echo 'Missing .env.portfolio; see docs/production.md' >&2; exit 1; }
bash scripts/backend-preflight.sh "$sha"
export PORTFOLIO_API_IMAGE="ghcr.io/rami-aouinti/home-api:$sha"
compose(){ docker compose --env-file .env.portfolio -f compose.backend.yaml "$@"; }
old=$(cat .deployed-api-image 2>/dev/null || true)
compose pull api db
if [[ -n "$(compose ps -q db)" ]]; then
 [[ -n "$old" ]] || { echo 'Existing database but no recorded API version; backup and reconcile manually.' >&2; exit 1; }
 PORTFOLIO_API_IMAGE="$old" bash scripts/backend-backup.sh
fi
compose up -d --no-build --wait --wait-timeout 120 db
compose stop api
compose run --rm --no-deps --user www-data api php bin/console doctrine:migrations:migrate --no-interaction
compose up -d --no-build --wait --wait-timeout 120 api
if ! bash scripts/backend-smoke.sh; then
 echo "Deployment failed. API stopped; database migrations are not automatically reverted. Inspect logs and restore verified backup if needed." >&2
 compose stop api
 exit 1
fi
printf '%s\n' "$PORTFOLIO_API_IMAGE" > .deployed-api-image.tmp
mv .deployed-api-image.tmp .deployed-api-image
echo "Backend ready locally: $PORTFOLIO_API_IMAGE"

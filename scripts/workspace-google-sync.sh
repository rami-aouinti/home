#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
exec 9>.workspace-google-sync.lock
flock -n 9 || exit 0
exec 8<>.backend-deploy.lock
flock -s -n 8 || exit 0
[[ -s .deployed-api-image && -f .env.portfolio ]] || { echo 'Portfolio backend not deployed' >&2; exit 1; }
export PORTFOLIO_API_IMAGE
PORTFOLIO_API_IMAGE="$(cat .deployed-api-image)"
docker compose --env-file .env.portfolio -f compose.backend.shared.yaml exec -T --user www-data api php bin/console workspace:google-calendar:sync

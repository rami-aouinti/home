#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
sha="${1:-}"
exec 9>.backend-deploy.lock
flock -n 9
[[ -f .env.portfolio ]]
bash scripts/backend-shared-preflight.sh "$sha"
export PORTFOLIO_API_IMAGE="ghcr.io/rami-aouinti/home-api:$sha"
compose(){ docker compose --env-file .env.portfolio -f compose.backend.shared.yaml "$@"; }
old=$(cat .deployed-api-image 2>/dev/null || true)
compose pull api
# Refuse to mix standalone and shared DB deployments under one compose project.
[[ -z "$(docker ps -aq --filter label=com.docker.compose.project=portfolio-backend --filter label=com.docker.compose.service=db)" ]] || { echo 'Standalone database container exists; reconcile manually.' >&2; exit 1; }
if [[ -n "$old" ]]; then
 PORTFOLIO_API_IMAGE="$old" bash scripts/backend-shared-backup.sh
elif [[ -n "$(compose ps -aq api)" ]]; then
 echo 'Unrecorded existing API; reconcile manually.' >&2; exit 1
else
 # Use stdin to avoid shell quoting ambiguities.
 count=$(printf '%s\n' "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='portfolio';" | docker exec -i bro-world-platform-mysql-shared-1 sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N')
 [[ "$count" == 0 ]] || { echo 'Nonempty unrecorded database; backup and reconcile manually.' >&2; exit 1; }
fi
compose stop api
trap 'compose stop api >/dev/null 2>&1 || true; echo "Deployment failed; migrations are not automatically reverted." >&2' ERR
compose run --rm --no-deps --user www-data api php bin/console doctrine:migrations:migrate --no-interaction
compose up -d --no-build --wait --wait-timeout 120 api
bash scripts/backend-smoke.sh
printf '%s\n' "$PORTFOLIO_API_IMAGE" > .deployed-api-image.tmp
mv .deployed-api-image.tmp .deployed-api-image
trap - ERR
echo "Shared backend ready locally: $PORTFOLIO_API_IMAGE"

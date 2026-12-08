#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
sha="$1"
[[ "$sha" =~ ^[a-f0-9]{40}$ ]]
[[ "$sha" == "$(git rev-parse HEAD)" ]]
[[ "$(git status --porcelain --untracked-files=no)" == "" ]]
exec 9>.backend-deploy.lock
flock -n 9
[[ -f .env.portfolio && ! -e .deployed-api-image ]]
bash scripts/backend-shared-preflight.sh "$sha"
export PORTFOLIO_API_IMAGE="ghcr.io/rami-aouinti/home-api:$sha"
compose(){ docker compose --env-file .env.portfolio -f compose.backend.shared.yaml "$@"; }
db=bro-world-platform-mysql-shared-1
sql(){ docker exec -i "$db" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --batch --skip-column-names portfolio'; }
query(){ printf '%s\n' "$1" | sql; }
[[ -z "$(compose ps --status running -q api)" ]]
[[ -z "$(docker ps -aq --filter label=com.docker.compose.project=portfolio-backend --filter label=com.docker.compose.service=db)" ]]
compose pull api
# Only recover the precise, empty partial migration state.
[[ "$(query "SELECT COUNT(*) FROM doctrine_migration_versions WHERE RIGHT(version,20)='Version20261207225600'")" == 0 ]]
[[ "$(query "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='portfolio' AND table_name IN ('portfolio_contact','portfolio_opportunity')")" == 2 ]]
[[ "$(query "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='portfolio' AND table_name IN ('portfolio_opportunity_event','portfolio_cv_requests')")" == 0 ]]
[[ "$(query "SELECT (SELECT COUNT(*) FROM portfolio_contact)+(SELECT COUNT(*) FROM portfolio_opportunity)")" == 0 ]]
[[ "$(query "SELECT COUNT(*) FROM information_schema.key_column_usage WHERE referenced_table_schema='portfolio' AND referenced_table_name IN ('portfolio_contact','portfolio_opportunity')")" == 0 ]]
PORTFOLIO_API_IMAGE="$PORTFOLIO_API_IMAGE" bash scripts/backend-shared-backup.sh
# No other table or schema is modified. Both verified tables are empty.
query "DROP TABLE portfolio_contact, portfolio_opportunity;"
trap 'compose stop api >/dev/null 2>&1 || true; echo "Recovery failed; inspect migration state and verified backup." >&2' ERR
compose run --rm --no-deps --user www-data api php bin/console doctrine:migrations:migrate --no-interaction
compose up -d --no-build --wait --wait-timeout 120 api
bash scripts/backend-smoke.sh
printf '%s\n' "$PORTFOLIO_API_IMAGE" > .deployed-api-image.tmp
mv .deployed-api-image.tmp .deployed-api-image
trap - ERR
echo "CRM migration recovery complete"

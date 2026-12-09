#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
[[ -f .env.portfolio ]]
export PORTFOLIO_API_IMAGE="${PORTFOLIO_API_IMAGE:-$(cat .deployed-api-image)}"
compose(){ docker compose --env-file .env.portfolio -f compose.backend.shared.yaml "$@"; }
dir="${PORTFOLIO_BACKUP_DIR:-.portfolio-backups}"
mkdir -p "$dir"
target=$(mktemp -d "$dir/shared-$(date -u +%Y%m%dT%H%M%SZ)-XXXXXX")
was_running=$(compose ps --status running -q api)
trap 'if [[ -n "$was_running" ]]; then compose start api >/dev/null || echo "Restart portfolio API manually" >&2; fi' EXIT
compose stop api
docker exec bro-world-platform-mysql-shared-1 sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --no-tablespaces --set-gtid-purged=OFF --databases portfolio' | gzip -c > "$target/database.sql.gz"
compose run --rm --no-deps --entrypoint tar api -C /app/var -czf - media cv private-vault > "$target/assets.tar.gz"
# Include the staged vault schema if provisioned. Do not copy encryption keys.
vault_exists=$(docker exec bro-world-platform-mysql-shared-1 sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N -e "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name=CHAR(119,111,114,107,115,112,97,99,101,95,118,97,117,108,116)"' | tr -d '[:space:]')
if [[ "$vault_exists" == 1 ]]; then
 docker exec bro-world-platform-mysql-shared-1 sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --no-tablespaces --set-gtid-purged=OFF --databases workspace_vault' | gzip -c > "$target/vault.sql.gz"
 gzip -t "$target/vault.sql.gz"
elif [[ "$vault_exists" != 0 ]]; then
 echo 'Unexpected vault schema detection result' >&2; exit 1
fi
gzip -t "$target/database.sql.gz"
tar -tzf "$target/assets.tar.gz" >/dev/null
(cd "$target" && files=(database.sql.gz assets.tar.gz); [[ ! -f vault.sql.gz ]] || files+=(vault.sql.gz); sha256sum "${files[@]}" > SHA256SUMS)
if [[ -n "$was_running" ]]; then compose start api; fi
trap - EXIT
echo "Backup complete: $target"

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
gzip -t "$target/database.sql.gz"
tar -tzf "$target/assets.tar.gz" >/dev/null
(cd "$target" && sha256sum database.sql.gz assets.tar.gz > SHA256SUMS)
if [[ -n "$was_running" ]]; then compose start api; fi
trap - EXIT
echo "Backup complete: $target"

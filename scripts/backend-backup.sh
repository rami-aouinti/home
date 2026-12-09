#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
[[ -f .env.portfolio ]] || { echo 'Missing .env.portfolio' >&2; exit 1; }
compose(){ docker compose --env-file .env.portfolio -f compose.backend.yaml "$@"; }
dir="${PORTFOLIO_BACKUP_DIR:-.portfolio-backups}"
mkdir -p "$dir"
target=$(mktemp -d "$dir/backup-$(date -u +%Y%m%dT%H%M%SZ)-XXXXXX")
echo "Quiescing portfolio API only for consistent backup"
trap 'compose start api >/dev/null || echo "Restart API manually" >&2' EXIT
compose stop api
compose exec -T db sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --no-tablespaces --set-gtid-purged=OFF --databases portfolio' | gzip -c > "$target/database.sql.gz"
compose run --rm --no-deps --entrypoint tar api -C /app/var -czf - media cv private-vault > "$target/assets.tar.gz"
gzip -t "$target/database.sql.gz"
tar -tzf "$target/assets.tar.gz" >/dev/null
(cd "$target" && sha256sum database.sql.gz assets.tar.gz > SHA256SUMS)
compose start api
trap - EXIT
echo "Backup complete: $target"

#!/usr/bin/env bash
# Run only with trusted backup bundles on a disposable test host. No production connections.
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
backup="${1:?Usage: backend-restore-drill.sh BACKUP_DIRECTORY}"
[[ "${RESTORE_DRILL_CONFIRM:-}" == disposable ]] || { echo 'Set RESTORE_DRILL_CONFIRM=disposable on a test host only' >&2; exit 1; }
python3 scripts/backend-backup-verify.py "$backup"
name="portfolio-restore-drill-$(date +%s)-$$"
password=$(openssl rand -hex 24)
tmp=$(mktemp -d)
cleanup(){ docker rm -f -v "$name" >/dev/null 2>&1 || true; rm -rf -- "$tmp"; }
trap cleanup EXIT
# No network, host ports or production volumes. Use already available image.
docker image inspect mysql:8.0.33 >/dev/null
docker run -d --name "$name" --network none --memory 768m --cpus 1 -e MYSQL_ROOT_PASSWORD="$password" mysql:8.0.33 --innodb-buffer-pool-size=96M --performance-schema=OFF >/dev/null
ready=0
for i in $(seq 1 90); do
 if docker exec "$name" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "SELECT 1"' >/dev/null 2>&1; then ready=1; break; fi
 sleep 2
done
[[ "$ready" == 1 ]]
gzip -dc "$backup/database.sql.gz" | docker exec -i "$name" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot'
docker exec "$name" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N -e "SELECT COUNT(*) FROM portfolio.workspace_document_record"'
if [[ -f "$backup/vault.sql.gz" ]]; then
 gzip -dc "$backup/vault.sql.gz" | docker exec -i "$name" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot'
 docker exec "$name" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N -e "SELECT COUNT(*) FROM workspace_vault.vault_object"'
fi
# Verified tar only; extract into fresh scratch directory without restoring ownership or modes.
tar --extract --gzip --file "$backup/assets.tar.gz" --directory "$tmp" --no-same-owner --no-same-permissions
echo 'SQL import and archive extraction completed. Cryptographic restoration NOT verified.'

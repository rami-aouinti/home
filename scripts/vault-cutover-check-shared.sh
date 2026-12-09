#!/usr/bin/env bash
# Read-only offline guard. Does not switch environment or start the API.
set -Eeuo pipefail
cd "$(dirname "$0")/.."
backup="${1:?Usage: vault-cutover-check-shared.sh BACKUP_DIRECTORY}"
[[ "${VAULT_CUTOVER_CONFIRM:-}" == offline-preview ]] || { echo 'Stop all writers and confirm VAULT_CUTOVER_CONFIRM=offline-preview.' >&2; exit 1; }
[[ -f .env.portfolio && ! -L .env.portfolio && "$(stat -c %a .env.portfolio)" == 600 ]]
[[ -z "$(docker ps -q --filter name='^/portfolio-backend-api-1$')" ]] || { echo 'API must be stopped' >&2; exit 1; }
python3 scripts/backend-backup-verify.py "$backup"
[[ -f "$backup/vault.sql.gz" ]] || { echo 'Dedicated vault backup required' >&2; exit 1; }
export PORTFOLIO_API_IMAGE="$(cat .deployed-api-image)"
# One-off CLI, no HTTP port, no transfer or offline recovery flags.
docker compose --env-file .env.portfolio -f compose.backend.shared.yaml run --rm --no-deps --user www-data \
 -e WORKSPACE_VAULT_ENABLED=0 -e WORKSPACE_VAULT_OFFLINE_RECOVERY=0 -e WORKSPACE_VAULT_HTTP_TRANSFERS=0 \
 --entrypoint php api bin/console workspace:vault:cutover-check
echo 'Metadata preview preflight passed. No configuration changed. Review backup age, writer shutdown and rollback procedure before switching.'

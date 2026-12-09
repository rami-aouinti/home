#!/usr/bin/env bash
# Explicit operator action. Creates only a new empty schema and a fresh account.
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
[[ "${VAULT_PROVISION_CONFIRM:-}" == create-empty ]] || { echo 'Set VAULT_PROVISION_CONFIRM=create-empty after verifying backups and stopping all portfolio writers.' >&2; exit 1; }
[[ -f .env.portfolio && ! -L .env.portfolio ]]
[[ "$(stat -c %a .env.portfolio)" == 600 ]]
[[ -z "$(docker ps -q --filter name='^/portfolio-backend-api-1$')" ]] || { echo 'Stop portfolio API and all scheduled writers first.' >&2; exit 1; }
db=bro-world-platform-mysql-shared-1
mysql_root(){ docker exec -i "$db" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --batch --skip-column-names "$@"' sh "$@"; }
# No overwrite, account rotation, or cleanup of previously provisioned data.
existing=$(printf "SELECT (SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='workspace_vault')+(SELECT COUNT(*) FROM mysql.user WHERE user='workspace_vault_runtime');\n" | mysql_root)
[[ "$existing" == 0 ]] || { echo 'Existing schema/account found; refusing provisioning. Inspect manually.' >&2; exit 1; }
if grep -Eq '^[[:space:]]*(export[[:space:]]+)?WORKSPACE_VAULT_DATABASE_URL[[:space:]]*=' .env.portfolio; then
 echo 'Existing vault DSN found; refusing overwrite.' >&2; exit 1
fi
# Restrict account to the actual IPv4 subnet of the shared Docker network.
subnet=$(docker network inspect bro-world-platform_default --format '{{range .IPAM.Config}}{{println .Subnet}}{{end}}' | python3 -c 'import ipaddress,sys; nets=[ipaddress.ip_network(x.strip()) for x in sys.stdin if x.strip()]; v=[n for n in nets if n.version==4]; assert len(v)==1 and v[0].prefixlen>=16 and v[0].prefixlen<=30; print(str(v[0].network_address)+"/"+str(v[0].netmask))')
password=$(openssl rand -hex 32)
# Persist a protected recovery DSN before DDL; do not print credentials.
secret=$(mktemp .vault-provision-XXXXXX)
printf 'WORKSPACE_VAULT_DATABASE_URL=mysql://workspace_vault_runtime:%s@mysql-shared:3306/workspace_vault?serverVersion=8.0.33\n' "$password" > "$secret"
echo "Protected temporary DSN file: $secret"
# If an operation fails, preserve the DSN and partial schema for manual review.
trap 'echo "Provisioning interrupted. Do not retry blindly; inspect schema/account and protected DSN file." >&2' ERR
printf "CREATE DATABASE workspace_vault CHARACTER SET utf8mb4;\n" | mysql_root
mysql_root workspace_vault < backend/vault-schema/001-binary.sql
printf "CREATE USER 'workspace_vault_runtime'@'%s' IDENTIFIED BY '%s';\nGRANT SELECT, INSERT, UPDATE, DELETE ON workspace_vault.* TO 'workspace_vault_runtime'@'%s';\n" "$subnet" "$password" "$subnet" | mysql_root
unset password
printf '\n' >> .env.portfolio
cat "$secret" >> .env.portfolio
rm -f -- "$secret"
echo 'Empty vault provisioned. Leave legacy mode and transfers disabled. Run database-check and cutover-plan before any switch.'

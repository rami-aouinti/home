#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
exec 9>.backend-deploy.lock
flock -n 9
[[ ! -e .env.portfolio ]] || { echo 'Existing .env.portfolio; refuse to overwrite credentials.' >&2; exit 1; }
db=bro-world-platform-mysql-shared-1
root_sql(){ docker exec -i "$db" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --batch --skip-column-names'; }
existing=$(printf '%s\n' "SELECT (SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='portfolio')+(SELECT COUNT(*) FROM mysql.user WHERE user='portfolio');" | root_sql)
[[ "$existing" == 0 ]] || { echo 'Existing portfolio schema or account; reconcile manually.' >&2; exit 1; }
password=$(openssl rand -hex 32)
secret=$(openssl rand -hex 32)
# Persist credentials before SQL so partial provisioning can be investigated without losing the password.
( set -o noclobber; printf 'PORTFOLIO_DB_PASSWORD=%s\nPORTFOLIO_APP_SECRET=%s\nPORTFOLIO_CONTACT_ENABLED=0\n' "$password" "$secret" > .env.portfolio )
printf "CREATE DATABASE portfolio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nCREATE USER 'portfolio'@'%%' IDENTIFIED BY '%s' WITH MAX_USER_CONNECTIONS 5;\nGRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON portfolio.* TO 'portfolio'@'%%';\n" "$password" | root_sql
echo 'Dedicated portfolio database/account created. Credentials saved locally (0600).'

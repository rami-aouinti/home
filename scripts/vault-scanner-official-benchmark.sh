#!/usr/bin/env bash
# Dedicated disposable test host, NOT the production Strato VPS.
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
[[ "${VAULT_SCANNER_BENCHMARK_CONFIRM:-}" == disposable ]] || { echo 'Run on a disposable test host only, with VAULT_SCANNER_BENCHMARK_CONFIRM=disposable' >&2; exit 1; }
image=portfolio-vault-scanner-validation:local
db=$(mktemp -d)
trap 'rm -rf -- "$db"' EXIT
chmod 755 "$db"
docker build -f backend/Dockerfile.vault-scanner -t "$image" backend
# Update only this scratch database; never mount production keys or documents.
docker run --rm --user root --memory 3g --cpus 2 \
 --mount "type=bind,src=$db,dst=/var/lib/clamav" --entrypoint sh "$image" -ec '
   chown clamav:clamav /var/lib/clamav
   freshclam --datadir=/var/lib/clamav --stdout
   # FreshClam performs its own database validation. Inspect official headers.
   for db in main daily bytecode; do
     file="/var/lib/clamav/$db.cvd"
     [ -f "$file" ] || file="/var/lib/clamav/$db.cld"
     test -f "$file"
     sigtool --info "$file"
   done
   chmod a+r /var/lib/clamav/*.c[vldb]d 2>/dev/null || true
 '
# Offline execution, with measured child RSS and elapsed time. No scanner daemon.
docker run --rm --network none --memory 3g --cpus 1 \
 --mount "type=bind,src=$db,dst=/var/lib/clamav,readonly" \
 --entrypoint sh "$image" -ec '
   clamscan --version
   /usr/bin/time -v php /app/tests/vault-scanner-benchmark.php
   if [ -r /sys/fs/cgroup/memory.peak ]; then
     printf "Container memory peak bytes: "
     cat /sys/fs/cgroup/memory.peak
   fi
 '

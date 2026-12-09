#!/usr/bin/env bash
# Disposable CI/test host only. No production volumes.
set -Eeuo pipefail
umask 077
cd "$(dirname "$0")/.."
tmp=$(mktemp -d)
trap 'rm -rf -- "$tmp"' EXIT
printf 'RA.Vault.Synthetic.Test:0:*:' > "$tmp/test.ndb"
printf 'RA_VAULT_SYNTHETIC_SCAN_FIXTURE_2026' | od -An -v -tx1 | tr -d ' \n' >> "$tmp/test.ndb"
printf '\n' >> "$tmp/test.ndb"
chmod 644 "$tmp/test.ndb"
docker build -f backend/Dockerfile.vault-scanner -t portfolio-vault-scanner-validation:local backend
docker run --rm --network none --memory 512m --cpus 1 \
 --mount "type=bind,src=$tmp/test.ndb,dst=/var/lib/clamav/test.ndb,readonly" \
 --entrypoint sh portfolio-vault-scanner-validation:local -ec '
   set +e
   clean=$(printf "Workspace synthetic harmless scanner validation text." | clamscan --database=/var/lib/clamav/test.ndb --no-summary --stdout --alert-exceeds-max=yes --max-filesize=10M --max-scansize=50M --max-recursion=12 --max-files=1000 -)
   clean_code=$?
   infected=$(printf "RA_VAULT_SYNTHETIC_SCAN_FIXTURE_2026" | clamscan --database=/var/lib/clamav/test.ndb --no-summary --stdout --alert-exceeds-max=yes --max-filesize=10M --max-scansize=50M --max-recursion=12 --max-files=1000 -)
   infected_code=$?
   set -e
   php -r '\''require "/app/src/VaultScanResult.php"; if (App\\Workspace\\Infrastructure\\VaultScanResult::classify((int)$argv[1],$argv[2]) !== "cleared" || App\\Workspace\\Infrastructure\\VaultScanResult::classify((int)$argv[3],$argv[4]) !== "infected") exit(1); echo "Real engine and verdict parser checks passed\n";'\'' "$clean_code" "$clean" "$infected_code" "$infected"
 '

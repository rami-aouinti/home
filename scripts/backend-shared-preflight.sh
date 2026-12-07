#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")/.."
sha="${1:-}"
[[ "$sha" =~ ^[a-f0-9]{40}$ ]] || { echo "Usage: bash scripts/backend-shared-preflight.sh COMMIT_SHA" >&2; exit 2; }
command -v jq >/dev/null
docker network inspect bro-world-platform_default >/dev/null
[[ "$(docker inspect -f '{{.State.Running}}' bro-world-platform-mysql-shared-1)" == true ]]
docker inspect bro-world-platform-mysql-shared-1 --format '{{json .NetworkSettings.Networks}}' | jq -e '."bro-world-platform_default".Aliases | index("mysql-shared") != null' >/dev/null
available=$(awk '/MemAvailable:/ {print $2}' /proc/meminfo)
disk=$(df -Pk . | awk 'NR==2 {print $4}')
echo "Available RAM: $available KiB; disk: $disk KiB"
(( available >= 1048576 )) || { echo 'STOP: shared mode requires at least 1 GiB available RAM' >&2; exit 1; }
(( disk >= 5242880 )) || { echo 'STOP: less than 5 GiB free disk' >&2; exit 1; }
for image in "ghcr.io/rami-aouinti/home:$sha" "ghcr.io/rami-aouinti/home-api:$sha"; do docker manifest inspect "$image" >/dev/null; done
echo 'Shared preflight passed. Verify CI, recent vmstat and backup before continuing.'

#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")/.."
sha="${1:-}"
[[ "$sha" =~ ^[a-f0-9]{40}$ ]] || { echo "Usage: bash scripts/backend-preflight.sh COMMIT_SHA" >&2; exit 2; }
command -v jq >/dev/null
docker info >/dev/null
docker compose version
free -h
df -h .
docker stats --no-stream --format 'table {{.Name}}\t{{.MemUsage}}\t{{.CPUPerc}}'
available=$(awk '/MemAvailable:/ {print $2}' /proc/meminfo)
disk=$(df -Pk . | awk 'NR==2 {print $4}')
(( available >= 1310720 )) || { echo 'STOP: less than 1.25 GiB available RAM; do not start a separate database on this host.' >&2; exit 1; }
(( disk >= 5242880 )) || { echo 'STOP: less than 5 GiB free disk.' >&2; exit 1; }
for image in "ghcr.io/rami-aouinti/home:$sha" "ghcr.io/rami-aouinti/home-api:$sha"; do docker manifest inspect "$image" >/dev/null; done
echo "Preflight passed; verify both CI runs and backup before deployment."

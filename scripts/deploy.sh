#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")/.."
sha="${1:-}"
[[ "$sha" =~ ^[a-f0-9]{40}$ ]] || { echo "Usage: bash scripts/deploy.sh COMMIT_SHA" >&2; exit 2; }
exec 9>.deploy.lock
flock -n 9 || { echo "Deployment already running" >&2; exit 1; }
image="ghcr.io/rami-aouinti/home:$sha"
old="$(cat .deployed-image 2>/dev/null || true)"
export PORTFOLIO_IMAGE="$image"
compose(){ docker compose -f compose.production.yaml "$@"; }
compose pull portfolio
if compose up -d --no-build --wait --wait-timeout 60 && curl -fsS http://127.0.0.1:8188/healthz && curl -fsS http://127.0.0.1:8188/cv-de.html >/dev/null && curl -fsS http://127.0.0.1:8188/cv-en.html >/dev/null; then
 printf '%s\n' "$image" > .deployed-image.tmp
 mv .deployed-image.tmp .deployed-image
 echo "Deployed $image"
else
 echo "Deployment failed" >&2
 if [[ "$old" == ghcr.io/rami-aouinti/home:* ]]; then
   export PORTFOLIO_IMAGE="$old"
   compose up -d --no-build --wait --wait-timeout 60 || echo "Rollback failed; inspect logs" >&2
 else
   echo "No previous recorded release; inspect compose logs" >&2
 fi
 exit 1
fi

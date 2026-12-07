#!/usr/bin/env bash
set -Eeuo pipefail
base="${1:-http://127.0.0.1:8189}"
curl --max-time 10 -fsS "$base/health/live" | jq -e '.status == "up"'
curl --max-time 10 -fsS "$base/health/ready" | jq -e '.status == "up"'
for locale in de en; do
 for module in profile career technology project translation; do
  curl --max-time 10 -fsS "$base/api/v1/$module/$locale" | jq -e --arg locale "$locale" '.locale == $locale'
 done
done
for route in me media cv recruiter/inbox recruiter/opportunities recruiter/stats translation/coverage; do
 code=$(curl --max-time 10 -sS -o /dev/null -w '%{http_code}' "$base/api/v1/admin/$route")
 [[ "$code" == 401 ]] || { echo "Unexpected status $code on $route" >&2; exit 1; }
done
curl --max-time 10 -fsS "$base/api/v1/contact/status" | jq -e '.enabled | type == "boolean"'
echo "Backend smoke checks passed"

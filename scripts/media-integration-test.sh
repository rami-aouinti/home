#!/usr/bin/env bash
# Run only against the disposable backend CI stack.
set -euo pipefail
test -n "$TOKEN"
base=http://127.0.0.1:8189/api/v1
media="$base/admin/media"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
get(){ curl -fsS -H "Authorization: Bearer $TOKEN" "$1"; }
put(){ curl -fsS -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -X PUT -d "$2" "$1"; }
post(){ curl -fsS -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -X POST -d "$2" "$1"; }
status(){ local expected=$1; shift; local actual; actual=$(curl -sS -o "$tmp/body" -w '%{http_code}' "$@"); if [[ "$actual" != "$expected" ]]; then echo "Expected HTTP $expected, got $actual" >&2; cat "$tmp/body" >&2; exit 1; fi; }
echo 'Media integration: access and folder hierarchy'
status 401 "$media/integrity"
status 401 "$media/labels"
root=$(post "$media/folders" '{"name":"CI media root","parentId":null}' | jq -er .id)
child=$(post "$media/folders" "$(jq -nc --arg p "$root" '{name:"CI media child",parentId:$p}')" | jq -er .id)
status 422 -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -X PUT -d "$(jq -nc --arg p "$child" '{name:"CI media root",parentId:$p}')" "$media/folders/$root"
echo 'Media integration: upload and private delivery'
docker compose -f compose.backend.yaml exec -T api php -r '$i=imagecreatetruecolor(32,24); imagepng($i);' > "$tmp/ci-media.png"
asset=$(curl -fsS -H "Authorization: Bearer $TOKEN" -F "file=@$tmp/ci-media.png" -F "folderId=$child" "$media")
id=$(jq -er .id <<< "$asset")
jq -e --arg folder "$child" '.folderId==$folder and .width==32 and .height==24 and .published==false' <<< "$asset"
public="$base/media/$id.png"
status 404 "$public"
status 401 "$media/$id/file"
status 401 "$media/$id/thumbnail"
curl -fsS -H "Authorization: Bearer $TOKEN" -D "$tmp/private-headers" "$media/$id/file" -o "$tmp/original.png"
grep -qi '^cache-control:.*no-store' "$tmp/private-headers"
get "$media?folder=$child&q=ci-media" | jq -e --arg id "$id" '.items | any(.id==$id)'
echo 'Media integration: publication and conditional HTTP'
put "$media/$id" '{"altDe":"CI","altEn":"CI","published":true}' | jq -e '.published'
curl -fsS -D "$tmp/public-headers" "$public" -o "$tmp/public.png"
cmp "$tmp/original.png" "$tmp/public.png"
etag=$(awk 'tolower($1)=="etag:" {sub(/\r$/,"",$2); print $2}' "$tmp/public-headers")
test -n "$etag"
status 304 -H "If-None-Match: $etag" "$public"
payload=$(jq -nc --arg id "$id" '{ids:[$id]}')
status 422 -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -X PUT -d "$payload" "$media/batch/trash"
put "$media/$id" '{"altDe":"CI","altEn":"CI","published":false}' | jq -e '.published==false'
status 404 -H "If-None-Match: $etag" "$public"
echo 'Media integration: favorites, labels, versions and duplicate detection'
put "$media/$id/favorite" '{"favorite":true}' | jq -e '.favorite'
get "$media?favorites=1" | jq -e --arg id "$id" '.items | any(.id==$id)'
label=$(post "$media/labels" '{"kind":"collection","name":"CI collection"}' | jq -er .id)
put "$media/$id/labels" "$(jq -nc --arg id "$label" '{ids:[$id]}')" | jq -e --arg id "$label" '.items | any(.id==$id)'
get "$media?label=$label" | jq -e --arg id "$id" '.items | any(.id==$id)'
version=$(curl -fsS -H "Authorization: Bearer $TOKEN" -F "file=@$tmp/ci-media.png" -F "folderId=$child" -F "sourceAssetId=$id" -F 'transformation={"operation":"edit"}' "$media")
vid=$(jq -er .id <<< "$version")
jq -e --arg id "$id" '.rootAssetId==$id and .sourceAssetId==$id and .published==false' <<< "$version"
post "$media/batch/copy" "$(jq -nc --arg id "$id" --arg f "$child" '{ids:[$id],folderId:$f}')" | jq -e '.copied==1'
get "$media/$id/versions" | jq -e --arg id "$id" --arg vid "$vid" '.rootId==$id and (.items|length)==3 and (.items|any(.id==$vid))'
get "$media?duplicates=1" | jq -e --arg id "$id" '.items|any(.id==$id)'
echo 'Media integration: movement, trash, restoration, audit'
put "$media/batch/move" "$(jq -nc --arg id "$id" --arg f "$root" '{ids:[$id],folderId:$f}')" | jq -e '.moved==1'
get "$media?folder=$root" | jq -e --arg id "$id" '.items|any(.id==$id)'
put "$media/batch/trash" "$payload" | jq -e '.affected==1'
status 404 -H "Authorization: Bearer $TOKEN" "$media/$id/file"
get "$media?view=trash" | jq -e --arg id "$id" '.items|any(.id==$id)'
put "$media/batch/restore" "$payload" | jq -e '.affected==1'
get "$media?folder=$root" | jq -e --arg id "$id" '.items|any(.id==$id)'
get "$media/integrity?page=1" | jq -e --arg id "$id" '.items|any(.id==$id and .ok)'
get "$media/statistics" | jq -e '.total>=3 and .favorites>=1 and .duplicateCopies>=1'
echo 'Media integration passed'

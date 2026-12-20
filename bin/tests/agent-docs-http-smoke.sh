#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -ne 3 ]; then
    echo 'Usage: bash bin/tests/agent-docs-http-smoke.sh <base-url> <default-version> <older-version>' >&2
    exit 2
fi
base=${1%/}
latest=$2
older=$3
scratch=$(mktemp -d)
trap 'rm -rf -- "$scratch"' EXIT

fetch() {
    curl --fail --silent --show-error --max-time 10 -D "$scratch/headers" -o "$scratch/body" "$base/$1"
    tr -d '\r' < "$scratch/headers" > "$scratch/normalized"
}

fetch llms.txt
grep -Fxq "# MonkeysLegion $latest" "$scratch/body"
grep -Fq "($older/llms.txt)" "$scratch/body"
grep -iq '^content-type: text/plain; charset=utf-8$' "$scratch/normalized"
grep -iq '^cache-control: no-cache$' "$scratch/normalized"

fetch llms-full.txt
grep -Fxq "# MonkeysLegion $latest" "$scratch/body"
grep -Fq "($latest/guides/routing.md)" "$scratch/body"

fetch "$older/llms.txt"
grep -Fxq "# MonkeysLegion $older" "$scratch/body"
grep -iq '^cache-control: public, max-age=86400$' "$scratch/normalized"

fetch "$older/guides/routing.md"
test -s "$scratch/body"
grep -iq '^content-type: text/markdown; charset=utf-8$' "$scratch/normalized"
grep -iq '^x-content-type-options: nosniff$' "$scratch/normalized"

for path in README.md .env 3.0.0/llms.txt "$older/guides/not-a-guide.md" "$older/guides/"; do
    test "$(curl --silent --show-error --max-time 10 -o /dev/null -w '%{http_code}' "$base/$path")" = 404
done
printf 'HTTP smoke passed: default %s, retained %s, content types, caching, and 404s.\n' "$latest" "$older"

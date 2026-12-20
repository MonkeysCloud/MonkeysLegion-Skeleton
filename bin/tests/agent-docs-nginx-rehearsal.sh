#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -ne 3 ] || [ ! -d "$1" ]; then
    echo 'Usage: bash bin/tests/agent-docs-nginx-rehearsal.sh <bundle-directory> <default-version> <retained-version>' >&2
    exit 2
fi

script_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
site=$(cd -- "$1" && pwd -P)
config=$(cd -- "$script_dir/../../docker/agent-docs" && pwd -P)/default.conf
container=$(docker run --rm -d -p 127.0.0.1::8080 \
    --mount "type=bind,source=$config,target=/etc/nginx/conf.d/default.conf,readonly" \
    --mount "type=bind,source=$site,target=/srv/agent-docs,readonly" \
    nginx:1.28-alpine)
trap 'docker rm -f "$container" >/dev/null 2>&1 || true' EXIT

base=http://$(docker port "$container" 8080/tcp)
for attempt in {1..20}; do
    if curl --fail --silent --max-time 2 -o /dev/null "$base/llms.txt"; then
        bash "$script_dir/agent-docs-http-smoke.sh" "$base" "$2" "$3"
        exit 0
    fi
    sleep 1
done
docker logs "$container" >&2
exit 1

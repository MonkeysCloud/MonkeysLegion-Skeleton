#!/usr/bin/env bash
set -euo pipefail

image=${1:?usage: bash tests/smoke-frankenphp-container.sh IMAGE}
secret() { php -r 'echo "a", bin2hex(random_bytes(32));'; }
marker=$(php -r 'echo bin2hex(random_bytes(16));')
work=$(mktemp -d)
network=ml-worker-smoke-$marker
container='' redis=''
cleanup() {
    result=$?
    if (( result != 0 )) && [[ -n "$container" ]]; then docker logs "$container" >&2 || true; fi
    for id in "$container" "$redis"; do
        if [[ -n "$id" ]]; then docker rm -fv "$id" >/dev/null 2>&1 || true; fi
    done
    docker network rm "$network" >/dev/null 2>&1 || true
    rm -rf "$work"
}
trap cleanup EXIT
docker network create "$network" >/dev/null
redis=$(docker run --detach --network "$network" --network-alias redis \
    redis:7-alpine@sha256:7f7d30b7fdd09467bac58198a1f166dd69789d348d4fe859cccb20e0cf287fbe redis-server --save '')
for ((i=0; i<20; i++)); do
    if [[ $(docker exec "$redis" redis-cli ping 2>/dev/null || true) == PONG ]]; then break; fi
    sleep 1
done
[[ $(docker exec "$redis" redis-cli ping) == PONG ]]
container=$(docker run --detach --init --network "$network" --publish 127.0.0.1::8080 \
    --cap-drop ALL --security-opt no-new-privileges \
    --env "APP_KEY=$(secret)" --env "JWT_SECRET=$(secret)" --env REDIS_HOST=redis \
    --env SESSION_DRIVER=file --env QUEUE_DEFAULT=null \
    --env "ML_WORKER_SOAK_MARKER=$marker" "$image")
endpoint=http://$(docker port "$container" 8080/tcp)
probe() {
    curl -fsS --max-time 5 -D "$work/headers" -o "$work/body" "$endpoint$1" \
        && tr -d '\r' < "$work/headers" | grep -Eiq "^X-ML-Worker-Soak: $marker$" \
        && grep -Fq "$2" "$work/body"
}
header() {
    awk -v name="$1" 'tolower($1) == name { sub(/\r$/, "", $2); print $2 }' "$work/headers"
}
boot='' previous=0 replacements=0
check_worker() {
    local current sequence
    current=$(header x-ml-worker-boot:)
    sequence=$(header x-ml-worker-request:)
    [[ $current =~ ^[0-9a-f]{32}$ && $sequence =~ ^[1-9][0-9]{0,2}$ ]] || return 1
    (( sequence <= 250 )) || return 1
    if [[ -n $boot ]]; then
        if (( previous == 250 )); then
            [[ $current != "$boot" && $sequence == 1 ]] || return 1
            replacements=$((replacements + 1))
        else
            [[ $current == "$boot" && $sequence == "$((previous + 1))" ]] || return 1
        fi
    fi
    boot=$current previous=$sequence
}
ready=false
for ((i=0; i<30; i++)); do
    if probe / '<title>Welcome'; then ready=true; break; fi
    sleep 1
done
[[ $ready == true ]]
check_worker
for ((i=0; i<255; i++)); do
    if ((i % 2 == 0)); then
        probe / '<title>Welcome'
    else
        probe /about '<title>About MonkeysLegion'
    fi
    check_worker
done
(( replacements >= 1 && previous >= 2 ))
curl -fsS --max-time 5 -D "$work/headers" -o "$work/body" "$endpoint/assets/css/app.css"
test -s "$work/body"
grep -Eiq '^Content-Type: text/css' "$work/headers"
if grep -Eiq '^X-ML-Worker-(Soak|Boot|Request):' "$work/headers"; then exit 1; fi
docker stop --time 15 "$container" >/dev/null
[[ $(docker inspect -f '{{.State.ExitCode}} {{.State.OOMKilled}}' "$container") == '0 false' ]]
echo 'FrankenPHP container: production config, worker reuse and request-cap recycling, static assets and SIGTERM passed.'

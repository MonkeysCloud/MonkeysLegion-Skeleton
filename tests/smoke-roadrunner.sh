#!/usr/bin/env bash
set -euo pipefail

rr=${1:?usage: bash tests/smoke-roadrunner.sh /absolute/path/to/rr}
[[ $rr == /* && -x $rr ]] || { echo 'Provide an absolute path to RoadRunner.' >&2; exit 2; }
cd "$(dirname "$0")/.."
port=$(python3 -c 'import socket; s = socket.socket(); s.bind(("127.0.0.1", 0)); print(s.getsockname()[1])')
work=$(mktemp -d)
pid=''
cleanup() {
    local result=$?
    if [[ -n $pid ]]; then
        kill -TERM "$pid" 2>/dev/null || true
        wait "$pid" 2>/dev/null || true
    fi
    if (( result != 0 )); then cat "$work/server.log" >&2; fi
    rm -rf "$work"
}
trap cleanup EXIT
sed "s/127\.0\.0\.1:8082/127.0.0.1:$port/" docker/roadrunner/rr.experimental.yaml > "$work/rr.yaml"
secret() { php -r 'echo "a", bin2hex(random_bytes(32));'; }
APP_ENV=testing APP_DEBUG=false APP_URL="http://127.0.0.1:$port" \
    APP_KEY="$(secret)" JWT_SECRET="$(secret)" SESSION_DRIVER=file QUEUE_DEFAULT=null \
    ML_EXPERIMENTAL_WORKER=1 "$rr" serve -w "$PWD" -c "$work/rr.yaml" > "$work/server.log" 2>&1 &
pid=$!
endpoint=http://127.0.0.1:$port
probe() {
    curl -fsS --max-time 5 -o "$work/body" "$endpoint$1" && grep -Fq "$2" "$work/body"
}
ready=false
for ((i=0; i<30; i++)); do
    kill -0 "$pid"
    if probe / '<title>Welcome' 2>/dev/null; then ready=true; break; fi
    sleep 1
done
[[ $ready == true ]]
# One configured worker with a request cap of 250. Requests immediately after
# that boundary must still reach a worker and return the expected page.
for ((i=0; i<127; i++)); do
    probe / '<title>Welcome'
    probe /about '<title>About MonkeysLegion'
done
kill -TERM "$pid"
wait "$pid"
pid=''
echo 'RoadRunner: alternating pages across the request cap and clean shutdown passed.'

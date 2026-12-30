#!/usr/bin/env bash
set -euo pipefail

mode=${1:-frankenphp}
case "$mode" in frankenphp|fpm) ;; *) echo 'Usage: smoke-compose-runtime.sh [frankenphp|fpm]' >&2; exit 2;; esac
root=$(cd "$(dirname "$0")/.." && pwd)
work=$(mktemp -d)
project="ml-${mode}-$(php -r 'echo bin2hex(random_bytes(5));')"
trap 'rm -rf "$work"' EXIT
export ML_HTTP_PORT=0 ML_POSTGRES_PORT=0 ML_REDIS_PORT=0 ML_ENV_FILE="$work/fixture.env"
marker=$(php -r 'echo bin2hex(random_bytes(16));')
secret() { php -r 'echo "a", bin2hex(random_bytes(32));'; }
cat > "$ML_ENV_FILE" <<EOF
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost
APP_KEY=$(secret)
JWT_SECRET=$(secret)
DB_CONNECTION=pgsql
DB_HOST=postgres
REDIS_HOST=redis
SESSION_DRIVER=redis
QUEUE_DEFAULT=null
ML_WORKER_SOAK_MARKER=$marker
EOF
# Isolate any writable project data touched by the legacy FPM entry point.
rsync -a --exclude .git --exclude /.env --exclude '/.env.local*' --exclude local-packages --exclude planning \
    --exclude composer.lock --exclude vendor --exclude node_modules --exclude var --exclude storage --exclude public/build \
    "$root/" "$work/app/"
cp "$ML_ENV_FILE" "$work/app/.env"
mkdir -p "$work/app/public/build"
printf '/* compose-smoke */\n' > "$work/app/public/build/compose-smoke.css"
compose=(docker compose --project-name "$project" --project-directory "$work/app" -f "$work/app/docker-compose.yml")
frontend=app; port=8080
if [[ "$mode" == fpm ]]; then
    compose+=(-f "$work/app/docker-compose.fpm.yml")
    frontend=nginx; port=80
fi
cleanup() {
    local status=$? cleanup_status=0
    if ((status != 0)); then "${compose[@]}" logs --tail 30 >&2 || true; fi
    if [[ "$mode" == fpm && ( -d "$work/app/var" || -d "$work/app/storage" ) ]]; then
        # PHP-FPM's entrypoint changes ownership on these bind-mounted paths.
        # Restore ownership on the disposable copy, even after the app stops.
        "${compose[@]}" run --rm --no-deps --pull never --user 0:0 --entrypoint sh app \
            -ec 'for path in var storage public/build; do
                if [ -d "$path" ]; then chown -R "$1" "$path"; fi
            done' sh "$(id -u):$(id -g)" || cleanup_status=$?
    fi
    "${compose[@]}" down -v --remove-orphans >/dev/null 2>&1 || cleanup_status=$?
    rm -rf "$work" || cleanup_status=$?
    if ((status == 0)); then status=$cleanup_status; fi
    exit "$status"
}
trap cleanup EXIT
"${compose[@]}" up -d --build "$frontend"
endpoint=http://$("${compose[@]}" port "$frontend" "$port")
probe() {
    curl -fsS --max-time 5 -D "$work/headers" -o "$work/body" "$endpoint$1" && grep -Fq "$2" "$work/body"
}
for ((i=0; i<60; i++)); do
    if probe / '<title>Welcome' 2>/dev/null; then break; fi
    sleep 1
done
probe / '<title>Welcome'
probe /about '<title>About MonkeysLegion'
if [[ "$mode" == frankenphp ]]; then
    tr -d '\r' < "$work/headers" | grep -Eiq "^X-ML-Worker-Soak: $marker$"
else
    if grep -Eiq '^X-ML-Worker-Soak:' "$work/headers"; then exit 1; fi
fi
probe /build/compose-smoke.css 'compose-smoke'
if grep -Eiq '^X-ML-Worker-Soak:' "$work/headers"; then exit 1; fi
id=$("${compose[@]}" ps -q app)
"${compose[@]}" stop app >/dev/null
test "$(docker inspect --format '{{.State.ExitCode}}' "$id")" = 0
echo "Compose $mode: routes, runtime selection, built assets, and clean shutdown passed."

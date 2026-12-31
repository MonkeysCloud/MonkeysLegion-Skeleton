#!/usr/bin/env bash
# Run from the project root after a fresh Composer install (with scripts).
set -euo pipefail

# Exercise the generated .env rather than a secret injected into the server.
unset APP_KEY JWT_SECRET APP_ENV PHP_CLI_SERVER_WORKERS
php ml list >/dev/null
echo 'CLI command list loaded.'

address="127.0.0.1:${SMOKE_PORT:-18080}"
server_log=$(mktemp)
php -S "$address" -t public server.php > "$server_log" 2>&1 &
server_pid=$!
trap 'kill "$server_pid" 2>/dev/null || true; wait "$server_pid" 2>/dev/null || true; rm -f "$server_log"' EXIT

# Wait for the server to listen without making a warm-up HTTP request.
for attempt in {1..50}; do
    if grep -q 'Development Server .* started' "$server_log"; then
        break
    fi
    kill -0 "$server_pid" 2>/dev/null || break
    sleep 0.1
done
if ! grep -q 'Development Server .* started' "$server_log"; then
    cat "$server_log" >&2
    exit 1
fi

status=$(curl --noproxy '*' --silent --show-error --max-time 10 --output /dev/null --write-out '%{http_code}' "http://$address/")
if [[ "$status" != 200 ]]; then
    echo "Expected HTTP 200 on first GET /, got $status." >&2
    cat "$server_log" >&2
    exit 1
fi
echo 'First GET / returned HTTP 200.'

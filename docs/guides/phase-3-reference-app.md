# Phase 3 reference app: team tasks and notifications

Build a small, loopback-only team task API on the **published** skeleton. The exercise uses published Router, HTTP, Auth, Session, Database and Queue packages. It does not use the unpublished starters, a production configuration, or an unpublished dependency override. This example wires the packages explicitly so the behavior stays easy to trace.

## Setup

Required: PHP 8.4+ with `pdo_sqlite`, `redis` and the skeleton's required extensions, Composer, Node 20+, and Redis. Run from the framework skeleton checkout; keep the shell open so the exported paths remain available. The example uses plaintext HTTP on loopback, fixture users, and a dedicated Redis process. Never bind it to a public interface or use real account data.

```bash
repo=$PWD
run=$(mktemp -d)
HOME="$run" COMPOSER_HOME="$run/composer" composer create-project \
  --prefer-dist --no-interaction --no-scripts \
  monkeyscloud/monkeyslegion-skeleton "$run/project"
mkdir "$run/project/reference" "$run/state"
cp "$repo"/examples/phase-3-reference/* "$run/project/reference/"
cd "$run/project"
export ML_REFERENCE_STATE="$run/state"
export ML_REFERENCE_PASSWORD="$(openssl rand -hex 24)"
export ML_REFERENCE_REDIS_PORT=18879
export ML_REFERENCE_URL=http://127.0.0.1:18883
php reference/console.php init
```

Start these services in separate shells with the same exported variables, or start them in the background with logs in the disposable directory. Use free loopback ports and do not reuse a shared Redis instance. Binding the PHP document root to an empty directory prevents static exposure of source or state.

```bash
mkdir "$run/www"
redis-server --bind 127.0.0.1 --port "$ML_REFERENCE_REDIS_PORT" --save '' --appendonly no \
  > "$run/redis.log" 2>&1 &
redis_pid=$!
php -S 127.0.0.1:18883 -t "$run/www" reference/server.php > "$run/http.log" 2>&1 &
http_pid=$!
```

## Walk through the implementation

1. **Auth:** `GET /csrf` starts a file-backed session. Send the cookie and `X-CSRF-Token` on `POST /login` with JSON `email` and `password`. The SessionGuard rotates the session on sign-in; use the replacement cookie and token. The fixture gives Alice and Bob membership in different teams.
2. **Authorization and CRUD:** List/create tasks at `/api/teams/1/tasks` with `GET`/`POST`. Update/delete via `PATCH`/`DELETE` on `/api/teams/1/tasks/{id}`. Apply the membership check before dispatch, and scope the SQL to both task ID and team ID. Bob sees neither team 1 tasks nor its event feed. This is a JSON API, not a JSON:API conformance example.
3. **Queue:** Creating a task dispatches `NotifyTask` through the real Redis queue. `php reference/console.php work-once` pulls the job and passes it to the package worker. The worker stores a notification using a unique task ID. This demonstrates a duplicate-safe handler, not an atomic outbox: a crash between task insert and dispatch could lose the job.
4. **Realtime delivery:** Request `/api/teams/1/events`. The finite SSE response carries `task-created` events; an EventSource client reconnects after one second and sends `Last-Event-ID`. The endpoint scopes the feed to the authenticated team and does not hold the session lock during a long-lived stream. This is not a WebSocket or browser-rendering test.
5. **Logout:** `POST /logout` with the session cookie and request token invalidates the session. The API subsequently returns `401`.

The repeatable exercise performs those requests and invokes the one-shot worker itself. Run it after the server and Redis are listening; start fresh before repeating so the database and event feed begin empty.

```bash
node reference/smoke.mjs
composer audit --locked
kill "$http_pid" "$redis_pid"
```

## Record the result

Record elapsed install, setup and test time, tool/package versions, failing or unclear steps and their corrections. This measures a maintainer replay of a documented example, not time for a new developer to design and build the app from scratch. It does not attest live staging, newer starter dependencies, or deployment readiness.

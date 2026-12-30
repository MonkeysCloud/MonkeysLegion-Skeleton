# MonkeysLegion v2 — Docker Development Environment

A complete Docker setup for local development and testing of the MonkeysLegion platform.

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/) 24+
- [Docker Compose](https://docs.docker.com/compose/install/) v2.24.4+ (required for the PHP-FPM override)

## Quick Start

From the project directory, prepare `.env` and start the stack:

```bash
php bin/bootstrap-env.php --docker && docker compose up -d --build
```

The bootstrap keeps existing secrets and applies Docker settings only to missing or unchanged example values. Review any custom settings against `.env.docker`. If Compose reports a missing secret, rerun the bootstrap from the project root, then check `docker compose config --quiet`. Never commit `.env` or share the output of `docker compose config` without `--quiet`.

## Service URLs

| Service       | URL                        | Purpose                          |
|---------------|----------------------------|----------------------------------|
| **App**       | http://localhost:8000      | PHP application (FrankenPHP worker)|
| **Vite HMR**  | http://localhost:5173      | Vite dev server (hot reload)     |
| **Adminer**   | http://localhost:8080      | PostgreSQL DB management UI      |
| **Mailpit**   | http://localhost:8025      | Email testing inbox              |
| **Meilisearch**| http://localhost:7700     | Search engine dashboard          |
| **PostgreSQL**| localhost:5432             | Direct DB connection             |
| **Redis**     | localhost:6379             | Direct Redis connection          |

## Adminer Connection

Connect to PostgreSQL via Adminer at http://localhost:8080:

| Field   | Value        |
|---------|--------------|
| System  | PostgreSQL   |
| Server  | postgres     |
| Username| ml           |
| Password| ml_secret    |
| Database| ml_skeleton  |

## Common Commands

```bash
# ── Lifecycle ───────────────────────────────────────────────────────────────
docker compose up -d              # Start all services (background)
docker compose down               # Stop all services
docker compose down -v            # Stop + delete all data volumes
docker compose logs -f            # Follow all logs
docker compose logs -f app        # Follow app logs only

# ── PHP / CLI ────────────────────────────────────────────────────────────────
docker compose exec app bash                      # SSH into PHP container
docker compose exec app php bin/ml list            # List CLI commands
composer test                                     # Run tests on the host with dev dependencies
composer test:unit                                # Run unit tests on the host
composer phpstan                                  # Run static analysis on the host

# ── Frontend ─────────────────────────────────────────────────────────────────
docker compose logs -f node                       # Watch Vite dev server logs
docker compose run --rm node-build                # Build production assets
docker compose restart node                       # Restart Vite dev server

# ── Database ─────────────────────────────────────────────────────────────────
docker compose exec postgres psql -U ml -d ml_skeleton   # PostgreSQL CLI
docker compose exec redis redis-cli                      # Redis CLI
```

## Production Asset Build

To test production-style asset serving:

```bash
# 1. Build assets (outputs to public/build/manifest.json)
docker compose run --rm node-build

# 2. Switch the app to production mode
# Edit .env: APP_ENV=production, APP_DEBUG=false

# 3. Restart the app container
docker compose up -d --force-recreate app

# 4. Visit http://localhost:8000 — assets served from built manifest
```

To switch back to dev mode, set `APP_ENV=development` in `.env` and restart:
```bash
docker compose up -d --force-recreate app
```

## Runtime selection

FrankenPHP is the default Compose runtime for sequential, fully buffered responses. See the [FrankenPHP guide](frankenphp/README.md) for deployment constraints. [RoadRunner is opt-in beta](roadrunner/README.md); it does not change the default Composer dependencies.

To switch to PHP-FPM, stop the default stack (do not use `-v`), then start the fallback with the same project name:

```sh
docker compose down
docker compose -f docker-compose.yml -f docker-compose.fpm.yml up -d --build
```

Use both `-f` flags for subsequent fallback commands. To return to FrankenPHP, bring down the fallback with both flags and start the base stack. Named service volumes are retained in both directions. Use PHP-FPM for request-dependent streaming workloads and integrations that require a fresh PHP process state per request.

## Volumes

Persistent data is stored in named Docker volumes:

| Volume         | Service     | Data                          |
|----------------|-------------|-------------------------------|
| `pg_data`      | postgres    | PostgreSQL database files     |
| `redis_data`   | redis       | Redis append-only file        |
| `meili_data`   | meilisearch | Meilisearch index data        |
| `mailpit_data` | mailpit     | Mailpit stored messages       |

Vite source is bind-mounted for frontend hot reload. FrankenPHP PHP code is copied into the image; apply PHP changes with `docker compose up -d --build app`. PHP-FPM retains the source bind mount.

## Environment Configuration

The `.env` file is configured for Docker with these key settings:

- `DB_CONNECTION=pgsql`, `DB_HOST=postgres`
- `REDIS_HOST=redis`
- `CACHE_DRIVER=redis`, `SESSION_DRIVER=redis`, `QUEUE_DEFAULT=redis`
- `SEARCH_DRIVER=meilisearch`, `MEILISEARCH_HOST=http://meilisearch:7700`
- `MAIL_DRIVER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025`
- `FEATURE_FLAGS_DRIVER=redis`

See `.env.docker` for a full reference of Docker environment variables.

## Troubleshooting

### Port already in use

Set `ML_HTTP_PORT`, `ML_POSTGRES_PORT`, or `ML_REDIS_PORT` before running Compose to change the corresponding host port. Set `APP_URL` in `.env` to match the chosen HTTP port.

### Composer dependencies not found

FrankenPHP installs production dependencies at build time. Rebuild `app` after updating the manifest. Install development tools on the host with `composer install`, or use the PHP-FPM fallback for its container-managed development dependencies.

### Vite dev server not connecting

The Vite dev server binds to `0.0.0.0:5173`. Ensure no firewall is blocking port 5173. Check logs:
```bash
docker compose logs node
```

### Permission issues on Linux

The FrankenPHP image runs as `www-data`. Give the container read access to built frontend assets; app runtime directories are created in the image. The PHP-FPM development entry point initializes its bind-mounted runtime directories before starting FPM.

### Rebuild from scratch

```bash
docker compose down -v
docker compose build --no-cache
docker compose up -d
```

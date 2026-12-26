# FrankenPHP container

FrankenPHP is the default Docker Compose runtime. The Skeleton image is generally available for sequential HTTP workloads with fully buffered responses. The normal application Composer manifest is unchanged. For request-dependent streaming or libraries that require per-request process cleanup, use the [PHP-FPM fallback](../README.md#runtime-selection). This support commitment is for the Skeleton image, not a blanket GA claim for every framework package or a hosted certification.

```sh
docker build -f docker/frankenphp/Dockerfile -t ml-worker:local .
bash tests/smoke-frankenphp-container.sh ml-worker:local
```

The build pins the base image digests and the Framework and Runtime versions. Composer resolves compatible transitive packages at build time; promote the tested image by digest rather than rebuilding during deployment. The final container runs as `www-data`, listens on HTTP port 8080, and has no Caddy admin endpoint or binary capabilities. The smoke runs with all container capabilities dropped and uses disposable Redis on an unpublished bridge network. It checks the worker marker across the recycling boundary, direct static asset serving, and termination with exit status zero.

For staging, run behind a TLS terminator on a private network. Inject an application key and a distinct JWT secret with your deployment secret manager; never bake them into the build. Supply `REDIS_HOST`, `REDIS_PORT` and applicable credentials for the shared auth state backend. Configure the database, cache, and session drivers for your topology; use shared session storage for multiple replicas. Keep probes read-only and do not set `ML_WORKER_SOAK_MARKER` outside test runs. Set the orchestrator stop timeout above the configured ten-second drain period. Roll back to the existing PHP-FPM deployment if the worker fails readiness or error, latency, or memory budgets regress.

The smoke verifies a local deployment in production configuration, not a live rollout or multi-replica failover. Validate both against your staging infrastructure before sending production traffic.

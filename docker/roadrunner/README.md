# RoadRunner worker (beta)

The Skeleton can run its HTTP pipeline in a sequential RoadRunner worker. This configuration listens on loopback only. It is for local acceptance, not a production deployment template. FrankenPHP remains the Compose default; normal Skeleton installs do not pull in these optional dependencies.

From an installed Skeleton checkout, with PHP 8.4+, `ext-sockets`, and a verified [RoadRunner 3.5.1 binary](https://github.com/roadrunner-server/roadrunner/releases/tag/v3.5.1):

```bash
composer require 'monkeyscloud/monkeyslegion-runtime:^0.1' 'nyholm/psr7:^1.8' 'spiral/roadrunner-http:^4.2'
php bin/bootstrap-env.php
APP_URL=http://127.0.0.1:8082 ML_ROADRUNNER_WORKER=1 /path/to/rr serve -w "$PWD" -c docker/roadrunner/rr.experimental.yaml
```

Visit `http://127.0.0.1:8082/` or `/about`; use Ctrl+C to stop. The example serves application routes, not static assets or TLS. It uses a single worker with a 250-request or 128 MiB recycle limit.

To run the automated smoke instead, stop the manual server and run `bash tests/smoke-roadrunner.sh /absolute/path/to/rr` in a disposable checkout. The smoke needs Python 3 and curl. It starts a loopback server on an ephemeral port with disposable credentials, verifies consecutive page requests on one boot, replacement at the configured request cap, and clean shutdown. The smoke enables `ML_WORKER_SOAK_MARKER`; leave it unset outside test runs. It does not qualify the full functional suite, production traffic, or staging.

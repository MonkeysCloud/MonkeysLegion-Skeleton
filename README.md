# MonkeysLegion Skeleton

[![PHP Version](https://img.shields.io/badge/php-8.4%2B-8892BF.svg)](https://php.net)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Packagist](https://img.shields.io/packagist/v/monkeyscloud/monkeyslegion-skeleton.svg)](https://packagist.org/packages/monkeyscloud/monkeyslegion-skeleton)

**A PHP 8.4+ application template for web apps and APIs, using MonkeysLegion Framework `^2.5`.**

The framework, skeleton, and starter kits follow the **2.x** release line; their version numbers are independent. See the [release policy](docs/guides/release-policy.md).

## Choose a starting point

| Project | Use it for |
| --- | --- |
| **Skeleton** (this repository) | A general-purpose application with the full framework. |
| [API Starter](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Api) | JSON APIs with example resources and bearer-token authentication. |
| [Live Starter](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Live) | PHP-rendered account screens and an optional Live demo. |
| [Inertia Starter](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Inertia) | React and Vite with PHP routing and browser session authentication. |
| [Slim profile](https://github.com/MonkeysCloud/MonkeysLegion/tree/2.5.1/profiles/slim) | An opt-in, copyable profile for new stateless HTTP services; not a drop-in replacement for the full framework. |

## Documentation

[Local guides](docs/index.md) · [Agent instructions](AGENTS.md) · [Versioned docs and `llms.txt`](https://monkeyscloud.github.io/MonkeysLegion-Skeleton/llms.txt) · [Security guide](docs/guides/security.md) · [For Laravel developers](docs/guides/from-laravel.md) · [For Symfony developers](docs/guides/from-symfony.md)

## Upgrade an existing app

Work on a branch, back up persistent data, and keep your app source and configuration. Do not install a new project over an existing app.

With MonkeysLegion CLI 2.10 or newer, run `php vendor/bin/ml upgrade:check --json` for a read-only compatibility checklist. `php vendor/bin/ml about` shows the installed framework and an offline support baseline. See the [2.x upgrade guide](docs/guides/upgrading-2x.md) and [support windows](docs/guides/support-windows.md).

For optional source rewrites, install [MonkeysLegion Rector 1.x](https://packagist.org/packages/monkeyscloud/monkeyslegion-rector) as a development dependency (`composer require --dev monkeyscloud/monkeyslegion-rector:^1.0`). Use the `rector.php` example in the [2.x set documentation](https://github.com/MonkeysCloud/MonkeysLegion-Rector/tree/1.0.0#try-the-local-candidate) for app-owned PHP, then run `vendor/bin/rector process --dry-run` and review the proposed changes. Run your application tests before deploying.


## Quick start

### Install locally with PHP and Composer

Requires PHP 8.4+ and Composer 2. Enable the PHP extensions Composer reports as required, including DOM and SimpleXML.

```bash
composer create-project monkeyscloud/monkeyslegion-skeleton my-app
cd my-app

composer serve
# → http://127.0.0.1:8000
```

Composer creates `.env` from `.env.example` if needed and generates separate random values for missing or blank `APP_KEY` and `JWT_SECRET`. Existing non-empty values are kept. If you installed with `--no-scripts` or copied an older `.env`, run `php bin/bootstrap-env.php` before starting the server.

For deployed environments, manage both secrets separately in your deployment configuration. Never commit `.env`. Review the public routes in `config/auth.mlc` before deploying.

### Run with Docker Compose

After `composer create-project` and `cd my-app` above, start Docker Desktop (or Docker Engine with Compose v2), then run:

```sh
php bin/bootstrap-env.php --docker && docker compose up -d --build
```

The bootstrap fills in missing secrets, preserves existing keys, and switches untouched host service defaults to Docker defaults. It is safe to rerun. Review customized database or cache settings in `.env` before starting the stack. Do not commit `.env`.

Open [http://localhost:8000](http://localhost:8000). If the app is still starting, run `docker compose logs -f app`. Use `docker compose down` to stop the stack without deleting data. See the [Docker guide](docker/README.md) for the service URLs and troubleshooting.

The default Compose runtime is FrankenPHP. PHP-FPM is available as a fallback, and [RoadRunner](docker/roadrunner/README.md) is opt-in beta.

## Where to start in the code

| Task | Start here |
| --- | --- |
| Add a page or API route | `app/Controller/`, [routing guide](docs/guides/routing.md), and `resources/views/` for `.ml.php` views |
| Add persistence | [Database setup](docs/guides/database.md), `config/database.mlc`, and `app/Entity/` |
| Configure middleware or services | `config/middleware.mlc`, `config/app.php`, and the [architecture guide](docs/guides/architecture.md) |
| Use React with Inertia | Prefer the [Inertia Starter](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Inertia) for a ready-to-run example |
| Prepare for production | [Deployment guide](docs/guides/deployment.md) and [security guide](docs/guides/security.md) |

## CSV, SQS, SMS, and push

- **SQS:** Install `aws/aws-sdk-php`, set `QUEUE_DEFAULT=sqs`, and configure `queue.stores.sqs` in `config/queue.mlc`. Prefer IAM role credentials. Create one standard SQS queue per application queue and one for failed jobs (by default `ml_queue-default` and `ml_queue-failed`). Set `QUEUE_VISIBILITY_TIMEOUT` higher than the worker timeout. See the [Queue guide](https://github.com/MonkeysCloud/MonkeysLegion-Queue#amazon-sqs).
- **CSV:** Inject `MonkeysLegion\Serializer\Serializer` and call `toCsv()` or `fromCsv()`. Configure the delimiter, BOM, and formula escaping in `config/serializer.mlc`. Formula escaping is enabled in this template; any apostrophe it adds remains when the CSV is read back.
- **SMS and push:** Add `"sms"` or `"push"` to `notifications.channels` in `config/notifications.mlc`. Leave credential fields `null` to read your provider’s credentials from the environment. Enable `ext-curl` (with HTTP/2 for APNs) and `ext-openssl` for push, and define `routeNotificationForSms()` or `routeNotificationForPush()` on the recipient. See the [Notifications guide](https://github.com/MonkeysCloud/MonkeysLegion-Notifications).

The queue defaults to the null store and notifications default to mail. Never commit provider credentials.

## Verify changes

- `composer test` runs PHPUnit. Enable PDO SQLite for the SQLite tests.
- `composer check` runs PSR-12 checks, PHPStan, and PHPUnit.
- `bash tests/smoke-runtime.sh` checks the CLI and first HTTP request on a fresh install.
- See the [performance suite](tests/Performance/README.md) for reproducible benchmark commands. Microbenchmark results are not application throughput guarantees.

[Security reporting](SECURITY.md) · [MIT license](LICENSE)

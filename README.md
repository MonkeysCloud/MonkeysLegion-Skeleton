# MonkeysLegion Skeleton

[![PHP Version](https://img.shields.io/badge/php-8.4%2B-8892BF.svg)](https://php.net)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Packagist](https://img.shields.io/packagist/v/monkeyscloud/monkeyslegion-skeleton.svg)](https://packagist.org/packages/monkeyscloud/monkeyslegion-skeleton)

**A PHP 8.4+ application template for web apps and APIs, using MonkeysLegion Framework `^2.4`.**

The framework, skeleton, and starter kits follow the **2.x** release line; their version numbers are independent. See the [release policy](docs/guides/release-policy.md).

## Choose a starting point

| Project | Use it for |
| --- | --- |
| **Skeleton** (this repository) | A general-purpose application with the full framework. |
| [API Starter](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Api) | JSON APIs with example resources and bearer-token authentication. |
| [Live Starter](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Live) | PHP-rendered account screens and an optional Live demo. |
| [Inertia Starter](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Inertia) | React and Vite with PHP routing and browser session authentication. |
| [Slim profile](https://github.com/MonkeysCloud/MonkeysLegion/tree/2.4.1/profiles/slim) | An opt-in, copyable profile for new stateless HTTP services; not a drop-in replacement for the full framework. |

## Documentation

[Agent instructions](AGENTS.md) · [Versioned docs and `llms.txt`](https://monkeyscloud.github.io/MonkeysLegion-Skeleton/llms.txt) · [Security guide](docs/guides/security.md) · [For Laravel developers](docs/guides/from-laravel.md) · [For Symfony developers](docs/guides/from-symfony.md)

## Upgrade an existing app

Work on a branch, back up persistent data, and keep your app source and configuration. Do not install a new project over an existing app.

With MonkeysLegion CLI 2.10 or newer, run `php vendor/bin/ml upgrade:check --json` for a read-only compatibility checklist. `php vendor/bin/ml about` shows the installed framework and an offline support baseline. See the [2.x upgrade guide](https://monkeyscloud.github.io/MonkeysLegion-Skeleton/2.5.4/guides/upgrading-2x.md) and [support windows](https://monkeyscloud.github.io/MonkeysLegion-Skeleton/2.5.4/guides/support-windows.md).

For optional source rewrites, install [MonkeysLegion Rector 1.x](https://packagist.org/packages/monkeyscloud/monkeyslegion-rector) as a development dependency (`composer require --dev monkeyscloud/monkeyslegion-rector:^1.0`). Use the `rector.php` example in the [2.x set documentation](https://github.com/MonkeysCloud/MonkeysLegion-Rector/tree/1.0.0#try-the-local-candidate) for app-owned PHP, then run `vendor/bin/rector process --dry-run` and review the proposed changes. Run your application tests before deploying.

---

## ✨ Features Overview

| Category                 | Features                                                 |
| ------------------------ | -------------------------------------------------------- |
| **HTTP Stack**           | PSR-7/15 compliant, middleware pipeline, SAPI emitter    |
| **Routing**              | Attribute-based v2, auto-discovery, constraints, caching |
| **Dependency Injection** | PSR-11 container with `#[Singleton]`, `#[Provider]`      |
| **Database**             | Native PDO MySQL 8.4, Query Builder, Micro-ORM, Factories |
| **Authentication**       | JWT, RBAC, 2FA, OAuth (6 providers), API keys            |
| **API Documentation**    | Live OpenAPI 3.1 & Swagger UI                            |
| **Validation**           | DTO binding with attribute constraints                   |
| **Rate Limiting**        | `#[Throttle]` attribute, sliding-window (IP + User)      |
| **Templating**           | MLView with components, slots, caching                   |
| **CLI**                  | 35+ commands, React/Vue presets, TypeScript generator    |
| **Files**                | Multi-driver storage, image processing, chunked uploads  |
| **I18n**                 | Full internationalization & localization support         |
| **Telemetry**            | Prometheus metrics, OTLP tracing, PSR-3 logging          |
| **Mail**                 | SMTP, Markdown templates, DKIM support                   |
| **Caching**              | Multiple drivers (File, Redis, Memcached)                |
| **Feature Flags**        | Memory, Database, Redis drivers                          |
| **Webhooks**             | HMAC signing, retry, delivery tracking                   |
| **Search**               | Database full-text, Meilisearch integration              |
| **Notifications**        | Mail, Slack, Teams, Webhook channels                     |
| **Markdown**             | Pure PHP renderer with extensions                        |
| **Inertia.js**           | SSR + CSR fallback, lazy props, flash bridge             |
| **Vite**                 | Asset pipeline, HMR, manifest, route exporter            |
| **Security**             | CSP, GDPR, audit log, signed URLs, SQL guard             |
| **Health Checks**        | Database, cache, disk space monitoring                   |

---

## 🚀 Quick Start

### Install locally with PHP and Composer

Requires PHP 8.4+ and Composer 2.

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

### Frontend Setup (Inertia.js + Vite)

```bash
php ml frontend:install --preset=react
# or
php ml frontend:install --preset=vue

npm run dev    # Start Vite dev server (HMR)
npm run build  # Production build
```

---

## 📁 Project Structure

```text
my-app/
├─ app/
│  ├─ Controller/          # Attribute-routed controllers
│  │  └─ Api/              # API controllers (UserController, PostController, AuthController)
│  ├─ Dto/                 # Request DTOs with validation attributes
│  ├─ Entity/              # Entities with PHP 8.4 property hooks + casts
│  ├─ Enum/                # Backed enums with business logic
│  ├─ Event/               # Domain events (final readonly)
│  ├─ Job/                 # Queue jobs (ShouldQueue)
│  ├─ Listener/            # Event listeners (#[Listener])
│  ├─ Middleware/           # PSR-15 middleware
│  ├─ Policy/              # Authorization policies
│  ├─ Providers/            # Service providers (#[Provider])
│  ├─ Repository/           # EntityRepository<T> extensions
│  ├─ Resource/             # JSON:API resource transformers
│  └─ Service/              # Business logic (#[Singleton])
├─ config/
│  ├─ app.php              # DI container bindings (only PHP config file)
│  ├─ app.mlc              # Application settings
│  ├─ auth.mlc             # JWT, guards, 2FA, OAuth
│  ├─ cache.mlc            # Cache drivers
│  ├─ compression.mlc      # HTTP compression
│  ├─ cors.mlc             # CORS policy
│  ├─ database.mlc         # Database connection
│  ├─ feature-flags.mlc    # Feature flag drivers
│  ├─ inertia.mlc          # Inertia.js SSR config
│  ├─ logging.mlc          # Log channels
│  ├─ mail.mlc             # SMTP/mailer
│  ├─ markdown.mlc         # Markdown renderer
│  ├─ middleware.mlc        # Middleware pipeline + aliases
│  ├─ notifications.mlc    # Notification channels
│  ├─ queue.mlc            # Queue drivers
│  ├─ search.mlc           # Search engine config
│  ├─ security.mlc         # CSP, CSRF, GDPR, audit, signed URLs
│  ├─ session.mlc          # Session config
│  ├─ telemetry.mlc        # Metrics, tracing, logging
│  ├─ vite.mlc             # Vite asset pipeline
│  └─ webhooks.mlc         # Webhook signing + delivery
├─ public/index.php        # Application::create()->run()
├─ bootstrap.php           # Application::create()->boot()
├─ ml                      # CLI entry point
├─ src/helpers.php         # Global helper functions (base_path, asset, csrf, auth)
├─ resources/
│  └─ views/               # MLView templates & components
├─ storage/                # File uploads, logs
├─ var/
│  ├─ cache/               # Compiled templates, route cache
│  └─ migrations/          # Auto-generated SQL
├─ tests/
│  ├─ Unit/                # 100+ unit tests
│  ├─ Integration/         # Integration tests with DI container
│  ├─ Feature/             # Full HTTP pipeline tests
│  └─ Performance/         # Benchmark suite (11 benchmarks)
├─ phpunit.xml
├─ phpstan.neon            # Level 9
└─ composer.json
```

---

## 🏗️ v2 Architecture

### Entry Point

```php
// public/index.php — the entire entry point
<?php declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

MonkeysLegion\Framework\Application::create(
    basePath: dirname(__DIR__),
)->run();
```

### Entities (PHP 8.4 Property Hooks + Asymmetric Visibility + Casts)

```php
use MonkeysLegion\Entity\Attributes\Entity;
use MonkeysLegion\Entity\Attributes\Field;
use MonkeysLegion\Entity\Attributes\Id;
use MonkeysLegion\Entity\Attributes\Timestamps;
use MonkeysLegion\Entity\Casts\CastManager;
use MonkeysLegion\Auth\Contract\AuthenticatableInterface;

#[Entity(table: 'users')]
#[Timestamps]
final class User implements AuthenticatableInterface
{
    #[Id]
    #[Field(type: 'unsignedBigInt', autoIncrement: true)]
    public private(set) int $id;

    #[Field(type: 'string', length: 255, unique: true)]
    public string $email {
        set(string $value) { $this->email = strtolower(trim($value)); }
    }

    #[Field(type: 'string', length: 100)]
    public string $name {
        set(string $value) {
            if (strlen($value) === 0) {
                throw new \InvalidArgumentException('Name cannot be empty');
            }
            $this->name = $value;
        }
    }

    #[Field(type: 'string', length: 255)]
    public string $password_hash;

    #[Field(type: 'datetime', nullable: true)]
    public ?\DateTimeImmutable $email_verified_at = null;

    #[Field(type: 'integer')]
    public int $token_version = 1;

    // Computed properties — no backing field, no DB column
    public string $displayName {
        get => "{$this->name} <{$this->email}>";
    }

    public bool $isVerified {
        get => $this->email_verified_at !== null;
    }
}
```

**Entity Casts (v2.1):**

```php
use MonkeysLegion\Entity\Casts\{JsonCast, BooleanCast, DatetimeCast, EnumCast};

// In your entity:
#[Field(type: 'json')]
#[Cast(JsonCast::class)]
public array $metadata = [];

#[Field(type: 'boolean')]
#[Cast(BooleanCast::class)]
public bool $active = true;

#[Field(type: 'string')]
#[Cast(EnumCast::class, enum: UserRole::class)]
public UserRole $role = UserRole::User;
```

### Services (`#[Singleton]` + PSR-14 Events)

```php
use MonkeysLegion\DI\Attributes\Singleton;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

#[Singleton]
final class UserService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EventDispatcherInterface $events,
        private readonly LoggerInterface $logger,
    ) {}

    public function createUser(CreateUserRequest $dto): User
    {
        $user = new User();
        $user->email = $dto->email;
        $user->name = $dto->name;
        $user->password_hash = password_hash($dto->password, PASSWORD_DEFAULT);

        $this->users->persist($user);

        $this->events->dispatch(new UserCreated($user));
        $this->logger->info('User created', ['email' => $user->email]);

        return $user;
    }
}
```

### Controllers (Attribute Routing + Authorization)

```php
use MonkeysLegion\Router\Attributes\Route;
use MonkeysLegion\Router\Attributes\RoutePrefix;
use MonkeysLegion\Router\Attributes\Middleware;
use MonkeysLegion\Router\Attributes\ApiVersion;
use MonkeysLegion\Router\Attributes\Deprecated;
use MonkeysLegion\Auth\Attribute\Authenticated;
use MonkeysLegion\Auth\Attribute\RequiresRole;
use MonkeysLegion\Http\Message\Response;

#[RoutePrefix('/api/v2/users')]
#[Middleware(['cors', 'throttle:60,1'])]
#[ApiVersion('2')]
final class UserController
{
    #[Route('GET', '/', name: 'users.index', summary: 'List users', tags: ['Users'])]
    public function index(ServerRequestInterface $request): Response
    {
        return UserResource::collection($this->users->findActiveUsers());
    }

    #[Route('POST', '/', name: 'users.create')]
    #[Authenticated]
    #[RequiresRole('admin')]
    public function create(CreateUserRequest $dto): Response
    {
        $user = $this->service->createUser($dto);
        return UserResource::make($user, 201);
    }

    #[Route('DELETE', '/{id:\d+}', name: 'users.destroy')]
    #[Authenticated]
    #[RequiresRole('admin')]
    #[Deprecated(sunset: '2026-12-31', link: '/docs/api/v3')]
    public function destroy(string $id): Response
    {
        $this->service->deleteUser((int) $id);
        return Response::noContent();
    }
}
```

### OAuth Social Login (v2.1)

```php
use MonkeysLegion\Auth\OAuth\OAuthManager;

#[Route('GET', '/oauth/{provider}', name: 'oauth.redirect')]
public function redirect(string $provider, OAuthManager $oauth): Response
{
    return $oauth->provider($provider)->redirect();
}

#[Route('GET', '/oauth/{provider}/callback', name: 'oauth.callback')]
public function callback(string $provider, OAuthManager $oauth): Response
{
    $user = $oauth->provider($provider)->user();
    $localUser = $this->userProvider->findOrCreateFromOAuth($provider, $user);
    // Generate JWT or session...
    return Response::redirect('/dashboard');
}
```

**Supported providers:** Google, GitHub, GitLab, Facebook, X (Twitter), Microsoft

### Inertia.js + Vite (v2.1)

```php
use MonkeysLegion\Inertia\Inertia;

// In a controller — returns an Inertia response
return Inertia::render('Users/Index', [
    'users' => $users,
    'filters' => $request->getQueryParams(),
]);

// Lazy props (only loaded when needed)
return Inertia::render('Dashboard', [
    'stats' => Inertia::lazy(fn() => $this->stats->compute()),
]);

// SSR is automatic when enabled in config/inertia.mlc
```

```php
{{-- In templates --}}
@vite(['resources/css/app.css', 'resources/js/app.tsx'])
```

### Feature Flags (v2.1)

```php
use MonkeysLegion\FeatureFlags\FeatureManager;

if ($flags->isEnabled('new_checkout_flow')) {
    return $this->renderer->render('checkout.v2');
}
return $this->renderer->render('checkout.v1');

// Route-level middleware
#[Route('GET', '/beta', name: 'beta')]
#[Middleware(['feature:new_checkout_flow'])]
public function beta(): Response { }
```

### Notifications (v2.1)

```php
use MonkeysLegion\Notifications\NotificationDispatcher;
use MonkeysLegion\Notifications\Messages\SlackMessage;

$notifier->send('alerts', new SlackMessage(
    channel: '#alerts',
    text: 'Deploy completed successfully',
));
```

### Webhooks (v2.1)

```php
use MonkeysLegion\Webhooks\WebhookManager;

$webhooks->dispatch('order.created', [
    'order_id' => $order->id,
    'total'    => $order->total,
]);
// HMAC-signed, retried with exponential backoff
```

### Markdown (v2.1)

```php
use MonkeysLegion\Markdown\MarkdownRenderer;

$html = $renderer->render('# Hello **World**');
```

### Search (v2.1)

```php
use MonkeysLegion\Search\SearchManager;

$results = $search->index('posts')->search('monkeyslegion', limit: 10);
```

---

## ⚙️ Configuration (.mlc)

All framework config uses the `.mlc` format with environment variable interpolation:

```mlc
# config/database.mlc
database {
    driver = mysql
    host   = ${DB_HOST:127.0.0.1}
    port   = ${DB_PORT:3306}
    name   = ${DB_NAME:monkeyslegion}
    user   = ${DB_USER:root}
    pass   = ${DB_PASS:}
}
```

```mlc
# config/feature-flags.mlc
feature_flags {
    driver = ${FEATURE_FLAGS_DRIVER:memory}
    table  = "feature_flags"
}
```

```mlc
# config/inertia.mlc
inertia {
    root_view = "layouts.inertia-app"
    ssr {
        enabled = ${INERTIA_SSR:false}
        url     = "http://localhost:13714"
    }
}
```

The only PHP config file is `config/app.php` — reserved exclusively for DI container bindings.

---

## 📦 Package Ecosystem

The Skeleton requires the full `monkeyscloud/monkeyslegion` framework package:

```json
{
    "require": {
        "monkeyscloud/monkeyslegion": "^2.5"
    }
}
```

Packages are versioned independently. Run `composer show "monkeyscloud/*"` to see installed versions and `composer outdated "monkeyscloud/*"` to check for newer releases. Composer can select a newer compatible release than the minimum shown in `composer.json`.

### Core Packages

| Package | Purpose |
|---------|---------|
| `monkeyslegion` | Full framework, including the standard package integrations |
| `monkeyslegion-core` | Kernel, Application builder, GDPR, health checks, OPcache |
| `monkeyslegion-di` | PSR-11 DI container with `#[Singleton]`, `#[Provider]` |
| `monkeyslegion-mlc` | `.mlc` config parser |
| `monkeyslegion-contracts` | Shared interfaces |
| `monkeyslegion-env` | Environment loader |

### HTTP & Routing

| Package | Purpose |
|---------|---------|
| `monkeyslegion-http` | PSR-7 messages + 12 middleware (CSP, Compression, etc.) |
| `monkeyslegion-router` | Attribute routing, `#[ApiVersion]`, `#[Deprecated]` |
| `monkeyslegion-session` | Session management, CSRF |
| `monkeyslegion-validation` | DTO validation, `#[NotPwned]` HIBP check |

### Database & ORM

| Package | Purpose |
|---------|---------|
| `monkeyslegion-database` | PDO MySQL, factories, nested transactions |
| `monkeyslegion-query` | Query builder, `whereHas`, `load()`, SQL safety |
| `monkeyslegion-entity` | Entity mapper, casts (JSON, Enum, DateTime, etc.) |
| `monkeyslegion-migration` | Schema diff + migration runner |

### Auth & Security

| Package | Purpose |
|---------|---------|
| `monkeyslegion-auth` | JWT, RBAC, 2FA, OAuth (6 providers), API keys, audit |
| `monkeyslegion-permissions` | Fine-grained permission system |
| `monkeyslegion-encryption` | Encryption utilities |

### Frontend

| Package | Purpose |
|---------|---------|
| `monkeyslegion-inertia` | Inertia.js adapter with SSR |
| `monkeyslegion-vite` | Vite asset pipeline, `@vite` directive, route exporter |
| `monkeyslegion-template` | MLView Blade-like template engine |

### Optional Capabilities

| Package | Purpose |
|---------|---------|
| `monkeyslegion-feature-flags` | Memory/Database/Redis feature flag drivers |
| `monkeyslegion-webhooks` | HMAC signing, retry, delivery tracking |
| `monkeyslegion-markdown` | Pure PHP Markdown renderer |
| `monkeyslegion-search` | Null/Database/Meilisearch search engines |
| `monkeyslegion-notifications` | Mail/Slack/Teams/Webhook channels |
| `monkeyslegion-testing` | HTTP testing DSL, fakes, snapshots |

### Infrastructure

| Package | Purpose |
|---------|---------|
| `monkeyslegion-cli` | 35+ commands, React/Vue presets, TypeScript generator |
| `monkeyslegion-cache` | PSR-16 cache (File, Redis, Memcached) |
| `monkeyslegion-queue` | Background job processing |
| `monkeyslegion-schedule` | Task scheduling + health monitor |
| `monkeyslegion-mail` | SMTP, DKIM, queued mail |
| `monkeyslegion-files` | Multi-driver storage, image processing |
| `monkeyslegion-events` | PSR-14 event dispatcher |
| `monkeyslegion-i18n` | Internationalization |
| `monkeyslegion-telemetry` | Prometheus, OTLP tracing, structured logging |
| `monkeyslegion-devtools` | Debug toolbar with 8 panels |
| `monkeyslegion-openapi` | OpenAPI 3.1 + Swagger UI + versioning |
| `monkeyslegion-resources` | JSON:API resources + TypeScript generator |

---

## 🔧 Helper Functions

```php
// Path helpers
base_path('config/app.mlc');
app_path('Entity');
config_path('auth.mlc');
storage_path('logs/app.log');

// Asset helpers (versioned URLs)
asset('css/app.css');

// Translation helpers
trans('messages.welcome');
trans('messages.greeting', ['name' => 'Jorge']);

// CSRF helpers
csrf_token();
csrf_field();

// Auth helpers
auth_user_id();
auth_check();
```

---

## 🧪 Testing

```bash
composer test                    # All tests
composer test:unit               # Unit tests only
composer test:feature            # Feature tests only
composer test:integration        # Integration tests only
composer test:performance        # Benchmarks
composer test:coverage           # Coverage report
```

### Testing Toolkit (v2.1)

```php
use MonkeysLegion\Testing\TestCase;
use MonkeysLegion\Testing\Concerns\RefreshDatabase;

final class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_user(): void
    {
        $response = $this->post('/api/users', [
            'name' => 'Bob',
            'email' => 'bob@example.com',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.name', 'Bob');
    }
}
```

**Available fakes:** `QueueFake`, `MailFake`, `EventFake` — all with assertion methods.

---

## 🚀 Performance

### Benchmarks (PHP 8.5, Apple Silicon)

| Operation | Ops/sec |
|-----------|---------|
| Entity creation | **6.3M** |
| DTO construction | **10.9M** |
| Property hooks (email normalize) | **11.1M** |
| Computed properties (displayName) | **41M** |
| Enum operations | **8.7M** |
| Resource serialization (50-item) | **43.8K** |
| **Peak memory** | **4 MB** |

```bash
php tests/Performance/benchmark_detailed.php
```

---

## 📋 Requirements

- **PHP 8.4+** — Required for property hooks and asymmetric visibility
- **MySQL 8.4** — Recommended database
- **Composer 2.x** — Dependency management
- **Node.js 22.12+ (or 20.19+ on the Node 20 line)** — For Vite + Inertia.js (optional, frontend only)

### Recommended PHP Extensions

| Extension | Purpose |
|-----------|---------|
| `pdo_mysql` | Database connectivity |
| `redis` | Caching, rate limiting, sessions, feature flags |
| `mbstring` | Multi-byte string handling |
| `gd` or `imagick` | Image processing |
| `intl` | Advanced I18n formatting |

---

## 📋 Code Standards

- **PHP 8.4+** with `declare(strict_types=1)` on every file
- **4-space indentation**, LF line endings, UTF-8
- **`final` classes** by default
- **Property hooks** for validation/formatting — no getters/setters
- **`public private(set)`** for auto-incremented IDs
- **`final readonly`** for events, DTOs
- **PSR-14** for events, **PSR-15** for middleware, **PSR-7** for messages
- **PHPStan Level 9** enforced
- **PHPUnit 11** with attributes

---

## 🤝 Contributing

1. Fork 🍴
2. Create a feature branch 🌱
3. Submit a PR 🚀

Happy hacking with **MonKeysLegion**! 🎉

---

## 📝 License

MIT License — see [LICENSE](LICENSE) for details.

---

## Contributors

<table>
  <tr>
    <td>
      <a href="https://github.com/yorchperaza">
        <img src="https://github.com/yorchperaza.png" width="100px;" alt="Jorge Peraza"/><br />
        <sub><b>Jorge Peraza</b></sub>
      </a>
    </td>
    <td>
      <a href="https://github.com/Amanar-Marouane">
        <img src="https://github.com/Amanar-Marouane.png" width="100px;" alt="Amanar Marouane"/><br />
        <sub><b>Amanar Marouane</b></sub>
      </a>
    </td>
  </tr>
</table>

## Optional SQS, CSV, SMS, and push

- **SQS:** Install `aws/aws-sdk-php`, set `QUEUE_DEFAULT=sqs`, and configure `queue.stores.sqs` in `config/queue.mlc`. Prefer IAM role credentials. Create one standard SQS queue per application queue and one for failed jobs (by default `ml_queue-default` and `ml_queue-failed`). Set `QUEUE_VISIBILITY_TIMEOUT` higher than the worker timeout. See the [Queue guide](https://github.com/MonkeysCloud/MonkeysLegion-Queue#amazon-sqs).
- **CSV:** Inject `MonkeysLegion\Serializer\Serializer` and call `toCsv()` or `fromCsv()`. Configure the delimiter, BOM, and formula escaping in `config/serializer.mlc`. Formula escaping is enabled in this template; any apostrophe it adds remains when the CSV is read back.
- **SMS and push:** Add `"sms"` or `"push"` to `notifications.channels` in `config/notifications.mlc`. Leave credential fields `null` to read your provider’s credentials from the environment. Enable `ext-curl` (with HTTP/2 for APNs) and `ext-openssl` for push, and define `routeNotificationForSms()` or `routeNotificationForPush()` on the recipient. See the [Notifications guide](https://github.com/MonkeysCloud/MonkeysLegion-Notifications).

The default queue and notification channels are unchanged. Never commit provider credentials.

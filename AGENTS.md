# MonkeysLegion Skeleton — agent guide

## Project-specific entry points

Start with [controllers](docs/guides/controllers.md), [routing](docs/guides/routing.md), or [templates](docs/guides/templates.md). The default web UI uses `.ml.php` views in `resources/views/`; follow the nearest controller before adding a frontend dependency.

## Before editing

1. Confirm the PHP and package constraints in `composer.json`; use `composer.lock` or `composer show <package>` for installed versions. Do not assume an API from a newer guide exists here.
2. Read the closest controller, service, or test before generating code. Open only the guide relevant to the change; use [the documentation index](docs/index.md) to find it. For remote help, start with the [versioned `llms.txt` index](https://monkeyscloud.github.io/MonkeysLegion-Skeleton/llms.txt), not the combined download. Match the docs to the installed version.
3. Keep edits local to the owning layer. Fix reusable framework behavior in the owning package, not `vendor/`. Never read or print `.env` secrets for routine development; use `.env.example` for configuration names.

## Implementation rules

- PHP 8.4+: use `declare(strict_types=1)`, typed signatures, and constructor injection. Follow the surrounding code's naming and response format.
- Routes use PHP attributes in `app/Controller/`. Keep controllers thin: validate via request DTOs, apply existing authorization, put business rules in services, and use repositories for queries. Preserve HTTP status and response contracts.
- Use `config/*.mlc` for settings and `config/app.php` for DI overrides. Keep `public/index.php` unchanged. Check HTTP and CLI when changing shared configuration or wiring.
- Preserve authentication, authorization, CSRF, and rate limits. Server-side validation is authoritative. Use fixtures instead of real provider credentials or sends in tests.
- Avoid extra dependencies, queries inside per-row loops, and unbounded reads. Keep existing cache and queue behavior unless the task requires a change.

## Verify

- Run a focused test first: `vendor/bin/phpunit tests/Path/To/Test.php` (replace with the actual path). Use `composer test` for the full PHP suite or `composer check` for the repository checks.
- Run `php ml list` when changing boot or discovery. For HTTP or shared config changes, run `bash tests/smoke-runtime.sh` from a fresh, configured install. Report tests not run and why.
